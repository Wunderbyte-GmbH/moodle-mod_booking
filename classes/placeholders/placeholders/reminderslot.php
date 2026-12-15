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

/**
 * Placeholder for the booked slot a reminder is about.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\placeholders\placeholders;

use mod_booking\local\slotbooking\slot_rule_times;
use mod_booking\option\dates_handler;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * The booked slot a reminder is about: date, start and end.
 *
 * A reminder of a rule with the date field "Start of every booked slot" stores the start of its
 * slot as due date. The placeholder looks up the user's booked slot that starts then.
 */
class reminderslot extends \mod_booking\placeholders\placeholder_base {
    /**
     * Return the slot of the reminder, e.g. "Monday, 1 December 2026, 10:00 AM - 11:00 AM".
     *
     * @param int $cmid course module id
     * @param int $optionid option id
     * @param int $userid user id
     * @param int $installmentnr installment number
     * @param int $duedate the date the reminder counts from: the start of its slot
     * @param float $price price
     * @param string $text text
     * @param array $params params
     * @param int $descriptionparam description param
     * @return string
     */
    public static function return_value(
        int $cmid = 0,
        int $optionid = 0,
        int $userid = 0,
        int $installmentnr = 0,
        int $duedate = 0,
        float $price = 0,
        string &$text = '',
        array &$params = [],
        int $descriptionparam = MOD_BOOKING_DESCRIPTION_WEBSITE
    ) {
        $slot = slot_rule_times::find_booked_slot($optionid, $userid, $duedate);
        if (empty($slot)) {
            return '';
        }

        return dates_handler::prettify_optiondates_start_end(
            $slot->coursestarttime,
            $slot->courseendtime,
            current_language()
        );
    }

    /**
     * Function determine if placeholder class should be called at all.
     *
     * @return bool
     */
    public static function is_applicable(): bool {
        return true;
    }
}
