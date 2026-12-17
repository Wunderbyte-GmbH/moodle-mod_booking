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

namespace mod_booking\local\slotbooking;

use context_module;
use mod_booking\form\condition\slotbooking_form;
use mod_booking\hook\booking_change_review;
use mod_booking\singleton_service;
use moodle_exception;
use stdClass;

/**
 * Change of one booked user-defined slot in the booking calendar: move it, make it longer or shorter,
 * or (while it runs) end it later.
 *
 * The booking calendar is loaded in its change mode (slotbooking_form with editbaid / editslotkey):
 * the same picker as for booking. This class checks the new range, builds "Review change" (before
 * and after, plus the rows of the plugins through the hook booking_change_review) and commits it
 * through slot_update_service, which keeps enforcing ownership, availability and the deadline.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class slot_change {
    /**
     * The booking answer, when it is an active booking of the user and the user may change own slots.
     *
     * @param int $optionid
     * @param int $baid
     * @param int $userid
     * @return stdClass the booking answer
     * @throws moodle_exception
     */
    public static function require_own_answer(int $optionid, int $baid, int $userid): stdClass {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/booking/lib.php');
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (empty($settings->id) || (string)($settings->slotconfig->slot_type ?? '') !== 'userdefined') {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }
        require_capability('mod/booking:moveslotsself', context_module::instance((int)$settings->cmid));
        $answer = $DB->get_record('booking_answers', ['id' => $baid, 'optionid' => $optionid]);
        if (!$answer || (int)$answer->userid !== $userid || (int)$answer->waitinglist !== MOD_BOOKING_STATUSPARAM_BOOKED) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }
        return $answer;
    }

    /**
     * The booked slot that is changed: the given key, or the only slot of the booking (the calendar
     * may have been drawn before the booking changed).
     *
     * @param int $optionid
     * @param int $baid
     * @param string $slotkey "start:end"
     * @return int[] [start, end]
     * @throws moodle_exception
     */
    public static function current_slot(int $optionid, int $baid, string $slotkey): array {
        $keys = slot_mover::get_move_context($optionid, $baid)['currentslotkeys'];
        if (!in_array($slotkey, $keys, true)) {
            if (count($keys) !== 1) {
                throw new moodle_exception('slot_own_changed', 'mod_booking');
            }
            $slotkey = (string)reset($keys);
        }
        return array_map('intval', explode(':', $slotkey, 2));
    }

    /**
     * What is wrong with the new range, as a language string identifier of mod_booking or a message;
     * '' when it can be committed.
     *
     * @param int $optionid
     * @param int $baid
     * @param int $userid
     * @param string $oldkey
     * @param int $newstart
     * @param int $newend
     * @param int|null $now
     * @return string
     */
    public static function check(
        int $optionid,
        int $baid,
        int $userid,
        string $oldkey,
        int $newstart,
        int $newend,
        ?int $now = null
    ): string {
        $now = $now ?? time();
        [$oldstart, $oldend] = self::current_slot($optionid, $baid, $oldkey);
        if ($newstart === $oldstart && $newend === $oldend) {
            return 'slot_change_nochange';
        }
        if ($newend <= $newstart) {
            return 'slot_error_selected_unavailable';
        }
        if ($oldstart <= $now) {
            // A running booking keeps its start and can only end later.
            if ($newstart !== $oldstart || $newend <= $oldend) {
                return 'slot_change_running_later_only';
            }
        } else {
            $rangeerror = slotbooking_form::validate_userdefined_range($optionid, $newstart, $newend - $newstart);
            if ($rangeerror !== '') {
                return $rangeerror;
            }
        }
        try {
            $plan = slot_update_service::plan(
                $optionid,
                $baid,
                $userid,
                self::replace_key($optionid, $baid, $oldstart . ':' . $oldend, $newstart . ':' . $newend)
            );
        } catch (moodle_exception $e) {
            return $e->getMessage();
        }
        return empty($plan['errors']) ? '' : (string)reset($plan['errors']);
    }

    /**
     * The message of a check() result.
     *
     * @param string $error
     * @return string
     */
    public static function error_message(string $error): string {
        return get_string_manager()->string_exists($error, 'mod_booking') ? get_string($error, 'mod_booking') : $error;
    }

    /**
     * "Review change": before and after, the durations and the rows of the plugins.
     *
     * @param int $optionid
     * @param int $baid
     * @param int $userid
     * @param string $oldkey
     * @param int $newstart
     * @param int $newend
     * @param int|null $now
     * @return array template context of mod_booking/slotbooking/booking_change
     */
    public static function export_for_template(
        int $optionid,
        int $baid,
        int $userid,
        string $oldkey,
        int $newstart,
        int $newend,
        ?int $now = null
    ): array {
        $now = $now ?? time();
        [$oldstart, $oldend] = self::current_slot($optionid, $baid, $oldkey);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;

        $rows = [
            ['label' => get_string('slot_change_duration_before', 'mod_booking'),
                'value' => self::duration_label($oldend - $oldstart, $config), 'total' => false, 'warning' => false],
            ['label' => get_string('slot_change_duration_after', 'mod_booking'),
                'value' => self::duration_label($newend - $newstart, $config), 'total' => false, 'warning' => false],
        ];
        $hook = new booking_change_review($optionid, $userid, $oldstart, $oldend, $newstart, $newend, $now);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);

        return [
            'optionid' => $optionid,
            'baid' => $baid,
            'oldkey' => $oldstart . ':' . $oldend,
            'newkey' => $newstart . ':' . $newend,
            'running' => $oldstart <= $now,
            'old' => self::range($oldstart, $oldend),
            'new' => self::range($newstart, $newend),
            'rows' => array_merge($rows, $hook->get_rows()),
        ];
    }

    /**
     * Commit the change.
     *
     * @param int $optionid
     * @param int $baid
     * @param int $userid
     * @param string $oldkey
     * @param int $newstart
     * @param int $newend
     * @return array{label: string, newkey: string} the new range as text and key
     * @throws moodle_exception
     */
    public static function apply(int $optionid, int $baid, int $userid, string $oldkey, int $newstart, int $newend): array {
        $error = self::check($optionid, $baid, $userid, $oldkey, $newstart, $newend);
        if ($error !== '') {
            throw new moodle_exception('slot_change_failed', 'mod_booking', '', self::error_message($error));
        }
        [$oldstart, $oldend] = self::current_slot($optionid, $baid, $oldkey);
        slot_update_service::apply(
            $optionid,
            $baid,
            $userid,
            self::replace_key($optionid, $baid, $oldstart . ':' . $oldend, $newstart . ':' . $newend)
        );
        $range = self::range($newstart, $newend);
        return ['label' => $range['label'], 'newkey' => $newstart . ':' . $newend];
    }

    /**
     * The booking's slot keys with one slot swapped for the new one; the other slots stay.
     *
     * @param int $optionid
     * @param int $baid
     * @param string $oldkey
     * @param string $newkey
     * @return string[]
     * @throws moodle_exception
     */
    public static function replace_key(int $optionid, int $baid, string $oldkey, string $newkey): array {
        $keys = slot_mover::get_move_context($optionid, $baid)['currentslotkeys'];
        if (!in_array($oldkey, $keys, true)) {
            throw new moodle_exception('slot_own_changed', 'mod_booking');
        }
        return array_values(array_map(static fn(string $key): string => $key === $oldkey ? $newkey : $key, $keys));
    }

    /**
     * A range for the template: start and end (date, time) and one line of text.
     *
     * @param int $start
     * @param int $end
     * @return array
     */
    private static function range(int $start, int $end): array {
        $from = self::point($start, false);
        $to = self::point($end, true);
        $label = $from['date'] . ', ' . $from['time'] . ' – ' . ($to['date'] === $from['date'] ? '' : $to['date'] . ', ')
            . $to['time'];
        return ['start' => $from, 'end' => $to, 'label' => $label];
    }

    /**
     * Date and time of a point; an end at midnight is 24:00 of the day before.
     *
     * @param int $timestamp
     * @param bool $isend
     * @return array{date: string, time: string}
     */
    private static function point(int $timestamp, bool $isend): array {
        $time = userdate($timestamp, get_string('strftimetime24', 'langconfig'));
        if ($isend && $time === '00:00') {
            return ['date' => userdate($timestamp - 1, get_string('strftimedayshort', 'langconfig')), 'time' => '24:00'];
        }
        return ['date' => userdate($timestamp, get_string('strftimedayshort', 'langconfig')), 'time' => $time];
    }

    /**
     * Duration as offered in the booking form ("2 hours 15 minutes").
     *
     * @param int $seconds
     * @param object|null $config
     * @return string
     */
    private static function duration_label(int $seconds, ?object $config): string {
        $options = slotbooking_form::get_custom_duration_options($config);
        return (string)($options[$seconds] ?? format_time($seconds));
    }
}
