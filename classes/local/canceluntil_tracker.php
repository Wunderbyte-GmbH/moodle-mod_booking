<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_booking\local;

use context_module;
use mod_booking\booking_option;
use mod_booking\event\bookingoption_canceluntil_changed;
use mod_booking\singleton_service;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Detects changes of the effective cancellation deadline and the first start of booking options (#2640).
 *
 * The deadline is derived (option value, else instance settings relative to a date of the option or the semester),
 * so it can change without the option being saved. The last known values are kept in booking_canceluntil;
 * after option saves, instance setting changes and nightly, they are recomputed and
 * bookingoption_canceluntil_changed is fired if one of them changed. The first check of an option only stores them.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class canceluntil_tracker {
    /** @var string Table with the last known values. */
    public const TABLE = 'booking_canceluntil';

    /**
     * Recomputes the values of an option and fires the event if they changed.
     *
     * @param int $optionid
     * @return bool Whether the event was fired.
     */
    public static function check(int $optionid): bool {
        global $DB;

        singleton_service::destroy_booking_option_singleton($optionid);
        if (!$DB->record_exists('booking_options', ['id' => $optionid])) {
            return false;
        }
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (empty($settings->cmid)) {
            return false;
        }
        try {
            $canceluntil = (int)booking_option::return_cancel_until_date($optionid);
        } catch (\moodle_exception $e) {
            // E.g. dependent on a semester that cannot be found: keep the last known values.
            return false;
        }
        $firststart = (int)$settings->coursestarttime;

        $record = $DB->get_record(self::TABLE, ['optionid' => $optionid]);
        if (!$record) {
            $DB->insert_record(self::TABLE, (object)[
                'optionid' => $optionid,
                'canceluntil' => $canceluntil,
                'firststart' => $firststart,
                'timemodified' => time(),
            ]);
            return false;
        }
        if ((int)$record->canceluntil === $canceluntil && (int)$record->firststart === $firststart) {
            return false;
        }

        $DB->update_record(self::TABLE, (object)[
            'id' => $record->id,
            'canceluntil' => $canceluntil,
            'firststart' => $firststart,
            'timemodified' => time(),
        ]);

        bookingoption_canceluntil_changed::create([
            'context' => context_module::instance((int)$settings->cmid),
            'objectid' => $optionid,
            'other' => [
                'oldcanceluntil' => (int)$record->canceluntil,
                'canceluntil' => $canceluntil,
                'oldfirststart' => (int)$record->firststart,
                'firststart' => $firststart,
                'answerids' => array_map('intval', array_values($DB->get_fieldset_select(
                    'booking_answers',
                    'id',
                    'optionid = :optionid AND waitinglist = :booked',
                    ['optionid' => $optionid, 'booked' => MOD_BOOKING_STATUSPARAM_BOOKED]
                ))),
            ],
        ])->trigger();
        return true;
    }

    /**
     * Checks all options of a booking instance, e.g. after its settings changed.
     *
     * @param int $bookingid
     * @return int Number of events fired.
     */
    public static function check_instance(int $bookingid): int {
        global $DB;
        $fired = 0;
        foreach ($DB->get_fieldset_select('booking_options', 'id', 'bookingid = :bookingid', ['bookingid' => $bookingid]) as $id) {
            $fired += (int)self::check((int)$id);
        }
        return $fired;
    }

    /**
     * Checks all options that have not ended yet and forgets deleted options. Run nightly.
     *
     * @return int Number of events fired.
     */
    public static function check_all(): int {
        global $DB;
        $DB->delete_records_select(
            self::TABLE,
            'NOT EXISTS (SELECT 1 FROM {booking_options} bo WHERE bo.id = {' . self::TABLE . '}.optionid)'
        );
        $fired = 0;
        $ids = $DB->get_fieldset_select('booking_options', 'id', 'courseendtime = 0 OR courseendtime > :now', ['now' => time()]);
        foreach ($ids as $id) {
            $fired += (int)self::check((int)$id);
        }
        return $fired;
    }
}
