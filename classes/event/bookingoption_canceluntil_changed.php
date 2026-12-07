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

namespace mod_booking\event;

/**
 * The effective cancellation deadline or the first start of a booking option changed (#2640).
 *
 * Fired by \mod_booking\local\canceluntil_tracker, whatever caused the change (option, dates, instance settings).
 *
 * @property-read array $other {
 *      - int oldcanceluntil: former cancellation deadline, 0 if none
 *      - int canceluntil: new cancellation deadline, 0 if none
 *      - int oldfirststart: former start of the first date, 0 if none
 *      - int firststart: new start of the first date, 0 if none
 *      - int[] answerids: ids of the active bookings of the option
 * }
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bookingoption_canceluntil_changed extends \core\event\base {
    /**
     * Init.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'booking_options';
    }

    /**
     * Name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('bookingoptioncanceluntilchanged', 'mod_booking');
    }

    /**
     * Description.
     *
     * @return string
     */
    public function get_description() {
        return "The cancellation deadline of the booking option with id {$this->objectid} changed from "
            . "{$this->other['oldcanceluntil']} to {$this->other['canceluntil']}, its first start from "
            . "{$this->other['oldfirststart']} to {$this->other['firststart']}.";
    }

    /**
     * Url.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/booking/optionview.php', ['optionid' => $this->objectid, 'cmid' => $this->contextinstanceid]);
    }

    /**
     * Validation.
     *
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['oldcanceluntil', 'canceluntil', 'oldfirststart', 'firststart', 'answerids'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '$key' value must be set in other.");
            }
        }
    }

    /**
     * Mapping for backup and restore.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'booking_options', 'restore' => 'booking_option'];
    }

    /**
     * Other fields hold no ids that need mapping except answerids, which are not restored.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
