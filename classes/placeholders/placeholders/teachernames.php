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
 * Placeholder for the names of all teachers of a booking option.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\placeholders\placeholders;

use mod_booking\singleton_service;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * The names of all teachers of the option, separated by commas, without a heading.
 *
 * {teachers} renders a block with the heading "Teachers" (a language string used in many places),
 * so a site that calls them counsellors or coaches can write its own heading in front of this one,
 * e.g. "Your counsellors: {teachernames}".
 */
class teachernames extends \mod_booking\placeholders\placeholder_base {
    /**
     * Return the names of the teachers, e.g. "Anna Zimmer, Carl Adler", in their order.
     *
     * @param int $cmid course module id
     * @param int $optionid option id
     * @param int $userid user id
     * @param int $installmentnr installment number
     * @param int $duedate due date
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
        $classname = substr(strrchr(get_called_class(), '\\'), 1);

        if (empty($optionid)) {
            return get_string('sthwentwrongwithplaceholder', 'mod_booking', $classname);
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $names = array_map(
            fn($teacher) => "$teacher->firstname $teacher->lastname",
            array_values($settings->teachers ?? [])
        );

        return implode(', ', $names);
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
