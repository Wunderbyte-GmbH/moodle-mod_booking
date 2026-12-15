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
 * Scope base class for non-aggregated answers view.
 *
 * @package mod_booking
 * @copyright 2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\booking_answers;

use local_wunderbyte_table\wunderbyte_table;
use mod_booking\local\bookingstracker\optiondate_level;

/**
 * Scope base class for non-aggregated answers view.
 *
 * @package mod_booking
 * @copyright 2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scope_base_answers extends scope_base {
    /**
     * Helper function to get the $selectpart for the return_sql_for_booked_users function.
     * @param string $scope
     * @param string $extraselect additional select fields, prefixed with a comma
     * @return string the select part of the sql query
     */
    public function get_selectpart(string $scope, string $extraselect = ''): string {
        // If presence counter is activated, we add that to SQL.
        $selectpresencecount = '';
        $presencecountsqlpart = '';
        if (optiondate_level::presence_counter_enabled()) {
            $selectpresencecount = 'pcnt.presencecount,';
            $presencecountsqlpart =
                "LEFT JOIN (
                    SELECT boda.optionid, boda.userid, COUNT(*) AS presencecount
                    FROM {booking_optiondates_answers} boda
                    WHERE boda.status = :statustocount
                    GROUP BY boda.optionid, boda.userid
                ) pcnt
                ON pcnt.optionid = ba.optionid AND pcnt.userid = u.id";
        }
        return
            "SELECT
                ba.id,
                u.id AS userid,
                u.username,
                u.firstname,
                u.lastname,
                u.email,
                u.institution,
                u.city,
                u.department,
                u.idnumber,
                ba.waitinglist,
                ba.status,
                ba.notes,
                $selectpresencecount
                ba.timemodified,
                ba.timecreated,
                ba.timebooked,
                ba.completed,
                ba.completeddate,
                ba.numrec,
                cm.id AS cmid,
                c.id AS courseid,
                c.fullname AS coursename,
                ba.optionid,
                bo.titleprefix,
                bo.text,
                bo.location,
                bo.coursestarttime,
                bo.courseendtime,
                b.name AS instancename,
                ba.json,
                '" . $scope . "' AS scope
                $extraselect
            FROM {booking_answers} ba
            JOIN {booking_options} bo ON ba.optionid = bo.id
            JOIN {booking} b ON b.id = bo.bookingid
            JOIN {course} c ON c.id = b.course
            JOIN {modules} m ON m.name = 'booking'
            JOIN {course_modules} cm ON cm.instance = bo.bookingid AND cm.module = m.id
            JOIN {user} u ON ba.userid = u.id
            $presencecountsqlpart";
    }

    /**
     * Helper function to get the $endpart for the return_sql_for_booked_users function.
     * @return string the end part of the sql query
     */
    public function get_endpart(): string {
        return "ORDER BY titleprefix, text, lastname, firstname, timemodified ASC";
    }

    /**
     * This functions defines the columns for each scope.
     *
     * @param int $statusparam
     * @param int $scopeid
     *
     * @return array
     *
     */
    public function return_cols_for_tables(int $statusparam, int $scopeid = 0): array {
        $columns = [
            'titleprefix' => get_string('titleprefix', 'mod_booking'),
            'text' => get_string('bookingoption', 'mod_booking'),
        ];
        // In system and course scope, show which booking instance each answer belongs to.
        // In instance scope the column would repeat the same value in every row.
        if (in_array($this->scope, ['systemanswers', 'courseanswers'])) {
            $columns['instancename'] = get_string('bookinginstance', 'mod_booking');
        }
        $columns += [
            'firstname' => get_string('firstname', 'core'),
            'lastname'  => get_string('lastname', 'core'),
            'email'     => get_string('email', 'core'),
        ];
        // All dates stand together at the end of the table: first what the row is about
        // (booking option and user), then when it takes place and when it was booked.
        return $columns + self::date_columns();
    }

    /**
     * All date columns of an answers view ([columnkey => header]) in the order they are shown, at the
     * end of the table: start and end of the booking option, then the three times of the booking answer.
     *
     * @return array
     */
    public static function date_columns(): array {
        return self::option_time_columns() + self::time_columns();
    }

    /**
     * The three time columns of a booking answer ([columnkey => header]), shown in every answers view:
     * - timebooked: when the user got the status "booked". Empty as long as the user has never been booked.
     * - timecreated: when the answer was created, i.e. the first contact of the user with the booking
     *   option. This can be before the booking (waiting list, reservation, notification list).
     * - timemodified: the last change of the answer (booking, moving up from the waiting list,
     *   cancellation, completion...).
     * The booking date comes first, as it is the time users look for most often.
     *
     * @return array
     */
    public static function time_columns(): array {
        return [
            'timebooked' => get_string('bookingdate', 'mod_booking'),
            'timecreated' => get_string('timecreated', 'mod_booking'),
            'timemodified' => get_string('timemodified', 'mod_booking'),
        ];
    }
}
