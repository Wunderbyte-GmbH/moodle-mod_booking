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
 * Scope base class.
 * @package mod_booking
 * @copyright 2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer, Bernhard Fischer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\booking_answers;

use context_system;
use core\exception\moodle_exception;
use local_wunderbyte_table\filters\types\datepicker;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\booking_option_settings;
use mod_booking\customfield\booking_handler;
use mod_booking\local\bookingworkflow\answersrestriction;
use moodle_url;

/**
 * Scope base class.
 * @package mod_booking
 * @copyright 2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer, Bernhard Fischer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scope_base {
    /**
     * Returns the sql to fetch booked users with a certain status.
     * Orderd by timemodified, to be able to sort them.
     * @param string $scope option | instance | course | system
     * @param int $scopeid optionid | cmid | courseid | 0
     * @param int $statusparam
     * @return array
     */
    public function return_sql_for_booked_users(string $scope, int $scopeid, int $statusparam): array {
        // Actual implementation in subclasses.
        return [];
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
        // Actual implementation in subclasses.
        return [];
    }

    /**
     * Start and end of a booking option ([columnkey => header]), shown for every row in the scopes
     * that list several booking options (system, course and instance scope, both views):
     * - coursestarttime: the start of the first date of the booking option.
     * - courseendtime: the end of the last date of the booking option.
     * Both are empty for booking options without dates (e.g. self-paced courses).
     *
     * @return array
     */
    public static function option_time_columns(): array {
        return [
            'coursestarttime' => get_string('coursestarttime', 'mod_booking'),
            'courseendtime' => get_string('courseendtime', 'mod_booking'),
        ];
    }

    /**
     * All columns of the Bookings tracker that hold a moment and can be filtered by a period
     * ([columnkey => header]). Every one of them is a timestamp in the query of the scopes that show it.
     * Not part of it: start and end of a booked slot and date fields of the user profile, which are
     * read from a JSON or a text and therefore cannot be compared in the database.
     *
     * @return array
     */
    public static function date_filter_columns(): array {
        return self::option_time_columns() + [
            'timebooked' => get_string('bookingdate', 'mod_booking'),
            'timecreated' => get_string('timecreated', 'mod_booking'),
            'timemodified' => get_string('timemodified', 'mod_booking'),
            'completeddate' => get_string('completeddate', 'mod_booking'),
        ];
    }

    /**
     * Adds a "from - to" date filter for every date column the table shows, in the order of the
     * columns, so a (potentially very long) table can be narrowed down to a period. Tables without
     * a date column stay as they are.
     *
     * The datepicker filter of local_wunderbyte_table compares two columns with a time span. We name the
     * same column twice, so both ends of the span apply to it; with "within" as the only operation this
     * is: column >= start AND column <= end. Rows without a value in the column (e.g. no booking date
     * on the waiting list, a booking option without dates) are not part of any period.
     *
     * The second column must not be left out: the JavaScript of the filter then clears all other
     * filters of the table whenever the span changes, so two date filters could not be combined.
     *
     * @param wunderbyte_table $table
     * @param array $columns the keys of the columns of the table
     * @param array $headers the headers of these columns, in the same order; they name the filters
     * @return void
     */
    protected function add_date_filters(wunderbyte_table $table, array $columns, array $headers = []): void {
        $columns = array_values($columns);
        $headers = array_values($headers);
        $datecolumns = self::date_filter_columns();

        $added = false;
        foreach ($columns as $index => $column) {
            if (!isset($datecolumns[$column])) {
                continue;
            }
            // The filter has the name of its column, so users find it under the header they see.
            $label = (string)($headers[$index] ?? $datecolumns[$column]);
            $datepicker = new datepicker($column, $label, $column, $label);
            $datepicker->add_options(
                'in between',
                '<',
                get_string('apply_filter', 'local_wunderbyte_table'),
                'now - 1 month',
                'now',
                ['within']
            );
            $table->add_filter($datepicker);
            $added = true;
        }
        if ($added) {
            $table->showfilterontop = true;
        }
    }

    /**
     * This functions defines the columns for the table download of each scope.
     * By default, the download uses the same columns as the displayed table.
     * Scopes supporting the per-instance setting reportfields override this.
     *
     * @param int $statusparam
     * @param int $scopeid
     *
     * @return array
     *
     */
    public function return_cols_for_download(int $statusparam, int $scopeid = 0): array {
        return $this->return_cols_for_tables($statusparam, $scopeid);
    }

    /**
     * Resolves the cmid of the booking instance for the given scopeid.
     * Returns 0 if the scope cannot be resolved to a single booking instance
     * (e.g. course or system scope).
     *
     * @param int $scopeid
     * @return int
     */
    public function get_cmid_for_scopeid(int $scopeid): int {
        return 0;
    }

    /**
     * Each scope can decide under which circumstances it actually adds the downloadbutton.
     *
     * @param wunderbyte_table $table
     * @param string $scope
     * @param int $scopeid
     * @param int $statusparam
     *
     * @return [type]
     *
     */
    public function show_download_button(wunderbyte_table &$table, string $scope, int $scopeid, int $statusparam) {
        $ba = new booking_answers();
        /** @var \mod_booking\booking_answers\scope_base $class */
        $class = $ba->return_class_for_scope($scope);
        // Same capability that gated the table export on the old report.php.
        if ($class->has_capability_in_scope($scopeid, 'mod/booking:downloadresponses')) {
            $baseurl = new moodle_url(
                '/mod/booking/download_report2.php',
                [
                    'scope' => $scope,
                    'statusparam' => $statusparam,
                    'scopeid' => $scopeid,
                ]
            );
            $table->define_baseurl($baseurl);

            // We currently support download for booked users only.
            if ($statusparam == 0) {
                $table->showdownloadbutton = true;
            }
        }
    }

    /**
     * Render users table based on status param
     *
     * @param string $scope
     * @param int $scopeid
     * @param int $statusparam
     * @param string $tablenameprefix
     * @param array $columns
     * @param array $headers
     * @param bool $sortable
     * @param bool $paginate
     * @param array $customfields
     * @return wunderbyte_table|null
     */
    public function return_users_table(
        string $scope,
        int $scopeid,
        int $statusparam,
        string $tablenameprefix,
        array $columns,
        array $headers = [],
        bool $sortable = false,
        bool $paginate = false,
        array $customfields = []
    ) {
        return null; // Actual implementation in subclasses.
    }

    /**
     * Return classname.
     *
     * @return string
     *
     */
    public static function return_classname(): string {
        $classnamewith = static::class;
        $classparts = explode('\\', $classnamewith);
        $classname = end($classparts);
        return $classname;
    }

    /**
     * Helper function to check capability for logged-in user in provided scope.
     * @param int $scopeid
     * @param string $capability
     */
    public function has_capability_in_scope($scopeid, $capability) {
        return has_capability($capability, context_system::instance());
    }

    /**
     * Whether the current user may load the table with the booked users of this scope.
     * This is the rule of the pages that show the table. The default is the capability to
     * manage booked users in the context of the scope.
     *
     * @param int $scopeid optionid | optiondateid | cmid | courseid | 0
     * @return bool
     */
    public function user_can_load_users_table(int $scopeid): bool {
        return (bool)$this->has_capability_in_scope($scopeid, 'mod/booking:managebookedusers');
    }

    /**
     * Declares on the table who may load it. The table is cached and reloaded by its hash
     * (paging, filters, lazy loading), so the table itself has to know its audience.
     *
     * @param wunderbyte_table $table
     * @param int $scopeid optionid | optiondateid | cmid | courseid | 0
     * @return void
     */
    public function declare_users_table_access(wunderbyte_table $table, int $scopeid): void {
        $access = $this->get_users_table_access($scopeid);
        $table->declare_access_by_callback($access['callback'], $access['args']);
    }

    /**
     * The audience of the tables of this scope, built for the current user.
     *
     * @param int $scopeid optionid | optiondateid | cmid | courseid | 0
     * @return array with the keys callback and args, for wunderbyte_table::declare_access_by_callback()
     */
    public function get_users_table_access(int $scopeid): array {
        return [
            'callback' => [self::class, 'users_table_access_callback'],
            'args' => [
                'scope' => static::return_classname(),
                'scopeid' => $scopeid,
                // The rows can be limited to the users the current user may see (e.g. the own team).
                // A table is only delivered to users with the same limit as the user it was built for.
                'restriction' => $this->get_answers_restriction_fingerprint($scopeid),
            ],
        ];
    }

    /**
     * Access check of the tables with the booked users, called by the table for the current user.
     *
     * @param wunderbyte_table $table
     * @param array $args scope, scopeid and restriction, see declare_users_table_access()
     * @return bool
     */
    public static function users_table_access_callback(wunderbyte_table $table, array $args): bool {
        $class = __NAMESPACE__ . '\\scopes\\' . (string)($args['scope'] ?? '');
        if (!class_exists($class) || !is_subclass_of($class, self::class)) {
            return false;
        }
        $scopeid = (int)($args['scopeid'] ?? 0);

        try {
            /** @var scope_base $scopeclass */
            $scopeclass = new $class();
            if (!$scopeclass->user_can_load_users_table($scopeid)) {
                return false;
            }
            return hash_equals(
                (string)($args['restriction'] ?? ''),
                $scopeclass->get_answers_restriction_fingerprint($scopeid)
            );
        } catch (\Throwable $e) {
            // The option, instance or course of the table does not exist any more.
            return false;
        }
    }

    /**
     * Identifies the limit of the visible booking answers for the current user, see
     * get_answers_restriction_sql(). Empty when the current user is not restricted.
     *
     * @param int $scopeid optionid | optiondateid | cmid | courseid | 0
     * @return string
     */
    public function get_answers_restriction_fingerprint(int $scopeid): string {
        $userids = answersrestriction::get_visible_user_ids($this, $scopeid);
        if ($userids === null) {
            return '';
        }
        sort($userids);
        return sha1(implode(',', $userids));
    }

    /**
     * Returns the sql restricting the visible booking answers to the users a booking
     * extension allows the current user to see (e.g. a supervisor and their team).
     *
     * Returns an empty string if no extension restricts the current user, so the scopes
     * can simply append the result to their where clause. New params are merged into the
     * provided params array, they are prefixed with "teamuid" to avoid collisions.
     *
     * @param string $useridcolumn the column holding the userid of the booking answer
     * @param int $scopeid optionid | optiondateid | cmid | courseid | 0
     * @param array $params
     * @return string
     */
    public function get_answers_restriction_sql(string $useridcolumn, int $scopeid, array &$params): string {
        global $DB;

        $userids = answersrestriction::get_visible_user_ids($this, $scopeid);

        if ($userids === null) {
            // The current user is not restricted at all.
            return '';
        }

        if (empty($userids)) {
            // The current user is restricted, but there is nobody to show.
            return " AND 1 = 0 ";
        }

        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'teamuid');
        $params = array_merge($params, $inparams);

        return " AND $useridcolumn $insql ";
    }

    /**
     * Helper function to get the $wherepart for the return_sql_for_booked_users function.
     * @param int $statusparam
     * @return string the where part of the sql query
     */
    public function get_wherepart(int $statusparam): string {
        $wherepart = '';
        // For the booked users section, we want to show all booking options, even if they have no answers.
        if ($statusparam === 0) {
            $wherepart = "WHERE
                m.name = 'booking'
                AND (ba.waitinglist = 0 OR ba.waitinglist IS NULL)";
        } else {
            // This is the default case for all other sections.
            $wherepart = "WHERE
                m.name = 'booking'
                AND ba.waitinglist = :statusparam";
        }
        return $wherepart;
    }
    /**
     * Joins Customfields.
     *
     * @param string $fields
     * @param string $from
     * @param string $where
     * @param array $params
     * @param array $customfields
     *
     * @return array
     *
     */
    public function join_customfields(string $fields, string $from, string $where, array $params, array $customfields = []) {
        global $DB;
        $filterarray = [];
        [$select1, $from1, $filter1, $params1] =
        booking_option_settings::return_sql_for_customfield(
            $filterarray,
            $customfields,
            's1.optionid'
        );
        $fields .= !empty($select1) ? ", $select1 " : '';
        $from   .= " $from1 ";
        $where  .= " $filter1 ";

        foreach ($filterarray as $key => $value) {
            // Ensure the key is lowercased.
            $paramsvaluekey = "param";
            while (isset($params[$paramsvaluekey])) {
                $paramsvaluekey .= $counter;
                $counter++;
            }

            if (gettype($value) == 'integer') {
                $filter .= " AND $key = $value";
            } else {
                $filter .= " AND " . $DB->sql_like("$key", ":$paramsvaluekey", false);
                $params[$paramsvaluekey] = $value;
            }
        }

        $params = array_merge($params, $params1);

        return [$fields, $from, $where ?? '', $params];
    }

    /**
     * Defines the sortable columns of a users table, using the headers as localized labels.
     *
     * Action columns are only created by a col_ function on rendering, they have no counterpart in the sql.
     * Sorting by them would end up in "ORDER BY action_..." and break the query, so we exclude them.
     *
     * @param wunderbyte_table $table
     * @param array $columns
     * @param array $headers
     *
     * @return void
     *
     */
    public function define_sortablecolumns_from_columns(wunderbyte_table $table, array $columns, array $headers = []) {

        $sortablecolumns = [];
        foreach ($columns as $index => $columnkey) {
            if (str_starts_with($columnkey, 'action_')) {
                // Make sure sorting is not possible, even if the column is requested via the tsort param.
                $table->no_sorting($columnkey);
                continue;
            }
            $sortablecolumns[$columnkey] = $headers[$index] ?? $columnkey;
        }
        $table->define_sortablecolumns($sortablecolumns);
    }
}
