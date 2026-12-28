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
 * Standard base class for mod_booking
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\local\bookingstracker\responses_url;
use cache_helper;
use context_module;
use core\di;
use core\hook\manager as hook_manager;
use course_modinfo;
use html_writer;
use local_entities\local\entities\entitydate;
use mod_booking\bo_availability\bo_info;
use mod_booking\customfield\booking_handler;
use mod_booking\hook\restrict_options;
use mod_booking\local\autocreateoption;
use mod_booking\local\modechecker;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\teachers_handler;
use mod_booking\utils\wb_payment;
use local_wunderbyte_table\wunderbyte_table;
use stdClass;
use moodle_url;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once($CFG->dirroot . '/mod/booking/locallib.php');

/**
 * Standard base class for mod_booking.
 *
 * Module was originally programmed for 1.9 but further adjustments should be made with new
 * Moodle 2.X coding style using this base class.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author David Bogner {@link http://www.edulabs.org}
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class booking {
    /**
     * Preset of the instance setting "Priority of the search results" in the form of a new booking instance.
     *
     * @var string[]
     */
    public const DEFAULT_SEARCHPRIORITYCOLUMNS = ['titleprefix', 'text'];

    /**
     * Other names users may write for a column of the booking options table, e.g. in the shortcode arguments
     * priority and fulltextsearchcolumns: alias => column. See split_fulltextsearchcolumns().
     *
     * @var string[]
     */
    public const FULLTEXTSEARCHCOLUMN_ALIASES = [
        'teacher' => 'teachernames',
        'teachers' => 'teachernames',
    ];

    /** @var int id booking id  */
    public $id = 0;

    /** @var int $cmid course module id  */
    public $cmid = 0;

    /** @var \context the context of the course module for this booking instance (or just the course) */
    public $context = null;

    /** @var stdClass the course this booking instance belongs to */
    public $course = null;

    /** @var stdClass the course module for this assign instance */
    public $cm = null;

    /** @var array of user objects who have capability to book. object contains only id */
    public $canbookusers = [];

    /** @var array users who are members of the current users group */
    public $groupmembers = [];

    /** @var stdClass settings of the booking instance */
    public $settings = null;

    /** @var array $alloptions option objects indexed by optionid */
    protected $alloptions = [];

    /** @var array of ids */
    protected $optionids = [];

    /** @var int number of bookings a user has made */
    protected $userbookings = null;

    /**
     * Constructor for the booking class
     *
     * @param int $cmid
     * @param course_modinfo|null $cm
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function __construct(int $cmid, ?course_modinfo $cm = null) {
        global $DB;

        $this->cmid = $cmid;
        if (!$cm || ($cmid != $cm->id)) {
            $this->cm = get_coursemodule_from_id('booking', $cmid);
        } else {
            $this->cm = $cm;
        }

        if (!$this->cm) {
            // ERROR: The instance does not exist.
            // But we do not want our site to crash, so we simply return.
            return;
        }

        // In the constructur, we call the booking_settings, where we get the values from db or cache.
        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);

        $this->settings = $bookingsettings->return_settings_as_stdclass();
        $this->id = $this->settings->id;

        $this->course = get_course($this->cm->course);
        $this->context = context_module::instance($cmid);

        // If the course has groups and I do not have the capability to see all groups, show only
        // users of my groups.
        // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
        // TODO: Move this potentially expensive function to settings and, with its own cache.
        // It needs to use the live information from cm & context and be invalidated by group change events in this course.
        if (
            groups_get_activity_groupmode($this->cm) == SEPARATEGROUPS &&
                !has_capability('moodle/site:accessallgroups', $this->context)
        ) {
            [$sql, $params] = $this::booking_get_groupmembers_sql($this->course->id);
            $this->groupmembers = $DB->execute($sql, $params);
        }
    }
    /**
     * Get context.
     *
     * @return \context
     */
    public function get_context() {
        return $this->context;
    }

    /**
     * Apply tags
     *
     * @return void
     *
     */
    public function apply_tags() {
        if (empty($this->cm->course)) {
            return;
        }
        $tags = new booking_tags($this->cm->course);
        $this->settings = $tags->booking_replace($this->settings);
    }

    /**
     * Get url params.
     */
    public function get_url_params() {
        $bu = new booking_utils();
        $params = $bu->generate_params($this->settings);
        $this->settings->pollurl = $bu->get_body($this->settings, 'pollurl', $params);
        $this->settings->pollurlteachers = $bu->get_body($this->settings, 'pollurlteachers', $params);
    }

    /**
     * Returm number of displayed rows of options per page for pagination (or given default)
     * @return int
     */
    public function get_pagination_setting(): int {
        $paginationnum = (int) $this->settings->paginationnum > 0 ? (int) $this->settings->paginationnum :
            MOD_BOOKING_PAGINATIONDEF;
        return $paginationnum;
    }

    /**
     * Function to lazyload userlist for autocomplete.
     *
     * @param string $query
     * @param string $restrictsql Optional SQL restricting the user ids, e.g. from get_enrolled_sql(),
     *                            applied as "u.id IN ($restrictsql)" so the 100 rows limit only counts matches.
     * @param array $restrictparams Params of $restrictsql.
     * @param string $excludesql Optional SQL returning user ids to leave out, applied as "u.id NOT IN ($excludesql)".
     *                           Like $restrictsql it is part of the query, so the 100 rows limit only counts matches.
     * @param array $excludeparams Params of $excludesql (named, and not named "paramN").
     * @return array
     */
    public static function load_users(
        string $query,
        string $restrictsql = '',
        array $restrictparams = [],
        string $excludesql = '',
        array $excludeparams = []
    ) {
        global $DB;

        $values = explode(' ', $query);

        $fullsql = $DB->sql_concat(
            '\' \'',
            'u.id',
            '\' \'',
            'u.firstname',
            '\' \'',
            'u.lastname',
            '\' \'',
            'u.email',
            '\' \''
        );

        // We do not load any deleted, suspended or unconfirmed users.
        $restrict = $restrictsql !== '' ? " AND u.id IN ($restrictsql)" : '';
        $restrict .= $excludesql !== '' ? " AND u.id NOT IN ($excludesql)" : '';
        $sql = "SELECT * FROM (
                    SELECT u.id, u.firstname, u.lastname, u.email, $fullsql AS fulltextstring
                      FROM {user} u
                     WHERE u.deleted = 0
                       AND u.suspended = 0
                       AND u.confirmed = 1
                       $restrict
                ) AS fulltexttable";

        $params = array_merge($restrictparams, $excludeparams);
        if (!empty($query)) {
            // We search for every word extra to get better results.
            $firstrun = true;
            $counter = 1;
            foreach ($values as $value) {
                $sql .= $firstrun ? ' WHERE ' : ' AND ';
                $sql .= " " . $DB->sql_like('fulltextstring', ':param' . $counter, false) . " ";
                // If it's numeric, we search for the full number - so we need to add blanks.
                $params['param' . $counter] = is_numeric($value) ? "% $value %" : "%$value%";
                $firstrun = false;
                $counter++;
            }
        }

        // We don't return more than 100 records, so we don't need to fetch more from db.
        $sql .= " limit 102";

        $rs = $DB->get_recordset_sql($sql, $params);
        $count = 0;
        $list = [];

        foreach ($rs as $record) {
            $user = (object)[
                    'id' => $record->id,
                    'firstname' => $record->firstname,
                    'lastname' => $record->lastname,
                    'email' => $record->email,
            ];

            $count++;
            $list[$record->id] = $user;
        }

        $rs->close();

        return [
                'warnings' => count($list) > 100 ? get_string('toomanyuserstoshow', 'core', '> 100') : '',
                'list' => count($list) > 100 ? [] : $list,
        ];
    }

    /**
     * Function to lazyload courses list for autocomplete.
     *
     * @param string $query
     * @return array
     */
    public static function load_courses(string $query) {
        global $DB, $USER;

        // Users with this capability may pick ANY course as a duplication source, including
        // courses they cannot otherwise see or access. For everyone else we restrict the list
        // to the courses in which they may manually enrol. Hidden courses are included: the
        // booking enrols through enrol_manual, which does not depend on the course visibility,
        // and the links to a hidden course are only shown to users who may see it
        // (see connectedcourse::can_user_see_connected_course).
        $canduplicateany = has_capability('mod/booking:duplicateanycourse', \context_system::instance());

        $values = explode(' ', $query);

        $fullsql = $DB->sql_concat('\' \'', 'c.id', '\' \'', 'c.shortname', '\' \'', 'c.fullname', '\' \'');

        $params = [];
        $innerwhere = '';
        if (!$canduplicateany) {
            // Returns false when the user may not enrol anywhere. The site course is listed as well.
            $courses = get_user_capability_course('enrol/manual:enrol', $USER->id, true) ?: [];
            $courseids = array_diff(array_column($courses, 'id'), [SITEID]);
            if (empty($courseids)) {
                return [
                    'warnings' => '',
                    'list' => [0 => self::no_course_selected_entry()],
                ];
            }
            [$incourseids, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'inparam');
            $innerwhere = "WHERE c.id $incourseids";
        }

        $sql = "SELECT * FROM (
                    SELECT c.id, c.shortname, c.fullname, c.visible, $fullsql AS fulltextstring
                    FROM {course} c
                    $innerwhere
                ) AS fulltexttable";
        if (!empty($query)) {
            // We search for every word extra to get better results.
            $firstrun = true;
            $counter = 1;
            foreach ($values as $value) {
                $sql .= $firstrun ? ' WHERE ' : ' AND ';
                $sql .= " " . $DB->sql_like('fulltextstring', ':param' . $counter, false) . " ";
                // If it's numeric, we search for the full number - so we need to add blanks.
                $params['param' . $counter] = is_numeric($value) ? "% $value %" : "%$value%";
                $firstrun = false;
                $counter++;
            }
        }

        // We don't return more than 100 records, so we don't need to fetch more from db.
        $sql .= " limit 102";

        $rs = $DB->get_recordset_sql($sql, $params);
        $count = 0;
        $coursearray = [];

        foreach ($rs as $record) {
            $course = (object)[
                    'id' => $record->id,
                    'shortname' => $record->shortname,
                    'fullname' => $record->fullname,
                    'visible' => (int)$record->visible,
            ];

            $count++;
            $coursearray[$record->id] = $course;
        }

        // 0 ... No course has been selected.
        $coursearray[0] = self::no_course_selected_entry();

        $rs->close();

        return [
                'warnings' => count($coursearray) > 100 ? get_string('toomanytoshow', 'mod_booking') : '',
                'list' => count($coursearray) > 100 ? [] : $coursearray,
        ];
    }

    /**
     * The "no course selected" entry of the course autocomplete.
     *
     * @return object
     */
    private static function no_course_selected_entry(): object {
        return (object)[
            'id' => 0,
            'shortname' => get_string('nocourseselected', 'mod_booking'),
            'fullname' => get_string('nocourseselected', 'mod_booking'),
            'visible' => 1,
        ];
    }

    /**
     * Function to lazyload teacher list for autocomplete.
     *
     * @param string $query
     * @return array
     */
    public static function load_teachers_for_webservice(string $query) {
        global $DB;

        $values = explode(' ', $query);

        $params = [];

        $fullsql = $DB->sql_concat(
            '\' \'',
            'u.id',
            '\' \'',
            'u.firstname',
            '\' \'',
            'u.lastname',
            '\' \'',
            'u.email',
            '\' \''
        );

        // By default, all active (not deleted, not suspended) users can be selected as teachers.
        $sql = "SELECT * FROM (
                SELECT DISTINCT u.id, u.firstname, u.lastname, u.email, $fullsql AS fulltextstring
                FROM {user} u
                WHERE u.deleted = 0
                AND u.suspended = 0
            ) AS fulltexttable";

        /*
        If the setting 'selectteacherswithprofilefieldonly' is on, then only teachers
        with a certain profile field value can be selected.
        This can be defined in config settings.
        */
        if (get_config('booking', 'selectteacherswithprofilefieldonly')) {
            $selectteacherswithprofilefieldonlyfield = get_config('booking', 'selectteacherswithprofilefieldonlyfield');
            $selectteacherswithprofilefieldonlyvalue = get_config('booking', 'selectteacherswithprofilefieldonlyvalue');
            if (!empty($selectteacherswithprofilefieldonlyfield) && !empty($selectteacherswithprofilefieldonlyvalue)) {
                $fieldvalues = array_map('trim', explode(',', $selectteacherswithprofilefieldonlyvalue));
                // Only in this case, we overwrite the SQL.
                [$inorequal, $inparams] = $DB->get_in_or_equal($fieldvalues, SQL_PARAMS_NAMED, 'profilefieldvalue');
                $sql =
                    "SELECT * FROM (
                        SELECT DISTINCT u.id, u.firstname, u.lastname, u.email, $fullsql AS fulltextstring
                        FROM {user} u
                        JOIN {user_info_data} uid ON uid.userid = u.id
                        JOIN {user_info_field} uif ON uif.id = uid.fieldid
                        WHERE u.deleted = 0
                        AND u.suspended = 0
                        AND uif.shortname = :profilefieldname
                        AND TRIM(uid.data) $inorequal
                    ) AS fulltexttable";

                $params['profilefieldname'] = trim($selectteacherswithprofilefieldonlyfield);
                $params = array_merge($params, $inparams);
            }
        }

        // Check for u.deleted = 0 and u.suspended = 0 is important, so we do not load any deleted or suspended users!
        if (!empty($query)) {
            // We search for every word extra to get better results.
            $firstrun = true;
            $counter = 1;
            foreach ($values as $value) {
                $sql .= $firstrun ? ' WHERE ' : ' AND ';
                $sql .= " " . $DB->sql_like('fulltextstring', ':param' . $counter, false) . " ";
                $params['param' . $counter] = "%$value%";
                $firstrun = false;
                $counter++;
            }
        }

        // We don't return more than 100 records, so we don't need to fetch more from db.
        $sql .= " limit 102";

        $rs = $DB->get_recordset_sql($sql, $params);
        $count = 0;
        $list = [];

        foreach ($rs as $record) {
            $user = (object)[
                    'id' => $record->id,
                    'firstname' => $record->firstname,
                    'lastname' => $record->lastname,
                    'email' => $record->email,
            ];

            $count++;
            $list[$record->id] = $user;
        }

        $rs->close();

        return [
                'warnings' => count($list) > 100 ? get_string('toomanyuserstoshow', 'core', '> 100') : '',
                'list' => count($list) > 100 ? [] : $list,
        ];
    }

    /**
     * get all the user ids who are allowed to book capability mod/booking:choose available in
     * $this->canbookusers
     */
    public function get_canbook_userids() {

        $this->canbookusers = get_enrolled_users($this->context, 'mod/booking:choose', 0, 'u.id');

        // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
        // Todo check if course has guest access if not get all enrolled users and check with...
        // ...has_capability if user has right to book.
        // CODEBEGIN $this->canbookusers = get_users_by_capability($this->context, 'mod/booking:choose', CODEEND.
        // CODEBEGIN 'u.id', 'u.lastname ASC, u.firstname ASC', '', '', '', CODEEND.
        // CODEBEGIN '', true, true); CODEEND.
    }

    /**
     * get sql for all group member ids of $USER (of all groups $USER belongs to a course)
     *
     * @param int $courseid
     * @return array: all members of all groups $USER belongs to
     */
    public static function booking_get_groupmembers_sql($courseid) {
        global $DB, $USER;
        $mygroups = groups_get_all_groups($courseid, $USER->id);
        $mygroupids = array_keys($mygroups);
        [$insql, $params] = $DB->get_in_or_equal($mygroupids, SQL_PARAMS_NAMED, 'book_', true, -1);
        $groupsql = "SELECT DISTINCT u.id
                       FROM {user} u, {groups_members} gm
                      WHERE u.deleted = 0
                        AND u.id = gm.userid AND gm.groupid $insql";
        return [$groupsql, $params];
    }

    /**
     * Function to $params and $sqlquery for searching booking option.
     *
     * @param string $searchtext
     * @return array
     */
    private function searchparameters($searchtext = '') {
        global $DB;
        $search = '';
        $params = [];

        if (!empty($searchtext)) {
            $searchtext = $DB->sql_like_escape($searchtext);
            $search = " AND ({$DB->sql_like('LOWER(bo.text)', 'LOWER(:text)', false)}" .
            " OR {$DB->sql_like('LOWER(bo.location)', 'LOWER(:location)', false)}" .
            " OR {$DB->sql_like('LOWER(bo.institution)', 'LOWER(:institution)', false)})";
            $params['text'] = "%{$searchtext}%";
            $params['location'] = "%{$searchtext}%";
            $params['institution'] = "%{$searchtext}%";
        }

        return ['params' => $params, 'query' => $search];
    }

    /**
     * Get all booking options as an array of objects indexed by optionid
     *
     * @param int $limitfrom
     * @param int $limitnum
     * @param string $searchtext
     * @param string $fields
     *
     * @return array of booking options records
     *
     */
    public function get_all_options($limitfrom = 0, $limitnum = 0, $searchtext = '', $fields = "*") {

        global $DB;

        [$fields, $from, $where, $params, $filter] = $this->get_all_options_sql(
            $limitfrom,
            $limitnum,
            $searchtext,
            $fields,
            $this->context
        );

        return $DB->get_records_sql(
            "SELECT $fields FROM $from WHERE $where $filter",
            $params
        );
    }

    /**
     * Get all options count
     *
     * @param string $searchtext
     *
     * @return int
     */
    public function get_all_options_count($searchtext = '') {
        global $DB;

        $search = '';
        $params = [];

        $rsearch = $this->searchparameters($searchtext);

        $search = $rsearch['query'];
        $params = array_merge(['bookingid' => $this->id], $rsearch['params']);

        return $DB->count_records_sql(
            "SELECT COUNT(*) FROM {booking_options} bo WHERE bo.bookingid = :bookingid {$search}",
            $params
        );
    }

    /**
     * Get all booking option ids as an array of numbers.
     *
     * @param int $bookingid
     * @return array of ids
     */
    public static function get_all_optionids($bookingid) {
        global $DB;
        return $DB->get_fieldset_select('booking_options', 'id', "bookingid = {$bookingid}");
    }

    /**
     * Get active booking option ids as an array of numbers.
     *
     * @param mixed $bookingid
     * @param int $limitfrom
     * @param int $limitnum
     * @param string $searchtext
     *
     * @return array of ids
     *
     */
    public function get_active_optionids($bookingid, $limitfrom = 0, $limitnum = 0, $searchtext = '') {
        global $DB;

        $limit = '';
        $rsearch = $this->searchparameters($searchtext);
        $search = $rsearch['query'];
        $params = array_merge(['bookingid' => $this->id, 'time' => time()], $rsearch['params']);

        if ($limitnum != 0) {
            $limit = " LIMIT {$limitfrom},{$limitnum}";
        }

        return $DB->get_records_sql(
            "SELECT bo.id FROM {booking_options} bo " .
            "WHERE bo.bookingid = :bookingid AND (COALESCE(bo.courseendtime, 0) = 0 OR bo.courseendtime > :time)" .
            " {$search} {$limit}",
            $params
        );
    }

    /**
     * Get active optionids count
     *
     * @param mixed $bookingid
     * @param string $searchtext
     *
     * @return int
     */
    public function get_active_optionids_count($bookingid, $searchtext = '') {
        global $DB;

        $search = '';
        $params = [];

        $rsearch = $this->searchparameters($searchtext);

        $search = $rsearch['query'];
        $params = array_merge(['bookingid' => $this->id, 'time' => time()], $rsearch['params']);

        return $DB->count_records_sql(
            "SELECT COUNT(*) FROM {booking_options} bo " .
            "WHERE bo.bookingid = :bookingid AND (COALESCE(bo.courseendtime, 0) = 0 OR bo.courseendtime > :time)" .
            " {$search}",
            $params
        );
    }

    /**
     * Get all booking option ids as an array of numbers - only where is teacher.
     *
     * @param int $bookingid
     * @return array of ids
     */
    public static function get_all_optionids_of_teacher($bookingid) {
        global $DB, $USER;

        return $DB->get_fieldset_select(
            'booking_teachers',
            'optionid',
            "userid = :userid AND bookingid = :bookingid",
            [
                'userid' => $USER->id,
                'bookingid' => $bookingid,
            ]
        );
    }

    /**
     * Get all user booking option ids as an array of numbers.
     *
     * @param int $limitfrom
     * @param int $limitnum
     * @param string $searchtext
     *
     * @return array of ids
     *
     */
    public function get_my_bookingids($limitfrom = 0, $limitnum = 0, $searchtext = '') {
        global $DB, $USER;

        $limit = '';
        $rsearch = $this->searchparameters($searchtext);
        $search = $rsearch['query'];
        $params = array_merge(['bookingid' => $this->id, 'userid' => $USER->id], $rsearch['params']);

        if ($limitnum != 0) {
            $limit = " LIMIT {$limitfrom},{$limitnum}";
        }

        return $DB->get_records_sql(
            "SELECT ba.optionid id FROM {booking_options} bo LEFT JOIN {booking_answers} ba ON ba.optionid = bo.id WHERE" .
            " ba.bookingid = :bookingid AND ba.userid = :userid {$search} {$limit}",
            $params
        );
    }

    /**
     * Get my bookingids count
     *
     * @param string $searchstring
     *
     * @return int
     *
     */
    public function get_my_bookingids_count($searchstring = '') {
        global $DB, $USER;

        $search = '';
        $params = [];

        $rsearch = $this->searchparameters($searchstring);

        $search = $rsearch['query'];
        $params = array_merge(['bookingid' => $this->id, 'userid' => $USER->id], $rsearch['params']);

        return $DB->count_records_sql(
            "SELECT COUNT(*) FROM {booking_options} bo LEFT JOIN {booking_answers} ba ON ba.optionid = bo.id" .
            " WHERE ba.bookingid = :bookingid AND ba.userid = :userid {$search}",
            $params
        );
    }

    /**
     * Display a message about the maximum nubmer of bookings this user is allowed to make.
     *
     * @param stdClass $user
     * @return string
     */
    public function show_maxperuser($user) {
        global $USER;

        $warning = '';

        if (!empty($this->settings->banusernames)) {
            $disabledusernames = explode(',', $this->settings->banusernames);

            foreach ($disabledusernames as $value) {
                if (strpos($USER->username, trim($value)) !== false) {
                    $warning = html_writer::tag('p', get_string('banusernameswarning', 'mod_booking'));
                }
            }
        }

        if (!$this->settings->maxperuser) {
            return $warning; // No per-user limits.
        }

        $outdata = new stdClass();
        $outdata->limit = $this->settings->maxperuser;
        $outdata->count = $this->get_user_booking_count($user);
        $outdata->eventtype = $this->settings->eventtype;

        $warning .= html_writer::tag(
            'div',
            get_string('maxperuserwarning', 'mod_booking', $outdata),
            ['class' => 'alert alert-warning']
        );
        return $warning;
    }

    /**
     * Determins the number of bookings that a single user has already made in all booking options
     *
     * @param stdClass $user
     * @return int of bookings made by user
     */
    public function get_user_booking_count($user): int {
        global $DB;
        if (!empty($this->userbookings)) {
            return $this->userbookings;
        }

        $activebookingcount = $DB->count_records_sql(
            "SELECT COUNT(*)
            FROM {booking_answers} ba
            LEFT JOIN {booking_options} bo ON bo.id = ba.optionid
            WHERE ba.bookingid = ?
            AND ba.userid = ?
            AND ba.waitinglist <= ?
            AND (COALESCE(bo.courseendtime, 0) = 0 OR bo.courseendtime > ?)",
            [$this->id, $user->id, MOD_BOOKING_STATUSPARAM_BOOKED, time()]
        );

        return (int)$activebookingcount;
    }

    /**
     * Get array of option names, to which user is booked.
     *
     * @param stdClass $user
     * @return array of option names
     */
    public function get_user_booking($user) {
        global $DB;

        $sql = 'SELECT bo.id, bo.text
                FROM {booking_answers} ba
                LEFT JOIN {booking_options} bo
                ON bo.id = ba.optionid
                WHERE bo.bookingid = :bookingid
                AND ba.userid = :userid
                AND ba.waitinglist = 0'; // Important: Check for waitinglist = 0 (booked).

        $params = [
            'bookingid' => $this->settings->id,
            'userid' => $user->id,
        ];

        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Get fields for download of booking options.
     * @param bool $download true for download, else for page
     * @return array an array of headers and columns
     */
    public function get_bookingoptions_fields(bool $download = false) {

        if ($download) {
            $fields = explode(',', $this->settings->optionsdownloadfields ?? MOD_BOOKING_BOOKINGOPTION_DEFAULTFIELDS);
        } else {
            $fields = explode(',', $this->settings->optionsfields ?? MOD_BOOKING_BOOKINGOPTION_DEFAULTFIELDS);
        }

        $columns = [];
        $headers = [];

        foreach ($fields as $value) {
            switch ($value) {
                case 'identifier':
                    $headers[] = get_string('optionidentifier', 'mod_booking');
                    $columns[] = 'identifier';
                    break;
                case 'titleprefix':
                    $headers[] = get_string('titleprefix', 'mod_booking');
                    $columns[] = 'titleprefix';
                    break;
                case 'text':
                    $headers[] = get_string('bookingoption', 'mod_booking');
                    $columns[] = 'text';
                    break;
                case 'description':
                    $headers[] = get_string('description', 'mod_booking');
                    $columns[] = 'description';
                    break;
                case 'teacher':
                    $headers[] = get_string('teachers', 'mod_booking');
                    $columns[] = 'teacher';
                    break;
                case 'responsiblecontact':
                    $headers[] = get_string('responsiblecontact', 'mod_booking');
                    $columns[] = 'responsiblecontact';
                    break;
                case 'attachment':
                    $headers[] = get_string('bookingattachment', 'mod_booking');
                    $columns[] = 'attachment';
                    break;
                case 'showdates':
                    $headers[] = get_string('dates', 'mod_booking');
                    $columns[] = 'showdates';
                    break;
                case 'dayofweektime':
                    $headers[] = get_string('dayofweektime', 'mod_booking');
                    $columns[] = 'dayofweektime';
                    break;
                case 'location':
                    $headers[] = get_string('location', 'mod_booking');
                    $columns[] = 'location';
                    break;
                case 'institution':
                    $headers[] = get_string('institution', 'mod_booking');
                    $columns[] = 'institution';
                    break;
                case 'course':
                    $headers[] = get_string('course', 'core');
                    $columns[] = 'course';
                    break;
                case 'courseshortname':
                    $headers[] = get_string('courseshortname', 'mod_booking');
                    $columns[] = 'courseshortname';
                    break;
                case 'minanswers':
                    $headers[] = get_string('minanswers', 'mod_booking');
                    $columns[] = 'minanswers';
                    break;
                case 'bookings':
                    $headers[] = get_string('bookings', 'mod_booking');
                    $columns[] = 'bookings';
                    break;
                case 'bookingopeningtime':
                    $headers[] = get_string('bookingopeningtime', 'mod_booking');
                    $columns[] = 'bookingopeningtime';
                    break;
                case 'bookingclosingtime':
                    $headers[] = get_string('bookingclosingtime', 'mod_booking');
                    $columns[] = 'bookingclosingtime';
                    break;
                case 'invisible':
                        $columns[] = 'invisible';
                        $headers[] = get_string('visibilitystatus', 'mod_booking');
                    break;
                case 'price': // This is only possible, if local shoppingcart is installed.
                    if (class_exists('local_shopping_cart\shopping_cart')) {
                        $columns[] = 'price';
                        $headers[] = get_string('price', 'mod_booking');
                    }
                    break;
                default:
                    $customfields = booking_handler::get_customfields();
                    foreach ($customfields as $customfield) {
                        if ($value !== $customfield->shortname) {
                            continue;
                        }
                        $headers[] = format_string($customfield->name);
                        $columns[] = $value;
                    }
                    break;
            }
        }
        return [$headers, $columns];
    }

    /**
     * Get extra fields to display in report.php.
     *
     * @return string[][]|array[]
     */
    public function get_manage_responses_fields() {
        global $DB;
        $reportfields = explode(',', $this->settings->reportfields);
        [$addquoted, $addquotedparams] = $DB->get_in_or_equal($reportfields);

        $userprofilefields = $DB->get_records_select(
            'user_info_field',
            'id > 0 AND shortname ' . $addquoted,
            $addquotedparams,
            'id',
            'id, shortname, name'
        );

        $columns = [];
        $headers = [];

        foreach ($reportfields as $value) {
            switch ($value) {
                case 'optionid':
                    $columns[] = 'optionid';
                    $headers[] = get_string("optionid", "booking");
                    break;
                case 'booking':
                    $columns[] = 'booking';
                    $headers[] = get_string("bookingoptionname", "booking");
                    break;
                case 'institution':
                    if (has_capability('moodle/site:viewuseridentity', $this->context)) {
                        $columns[] = 'institution';
                        $headers[] = get_string("institution", "booking");
                    }
                    break;
                case 'location':
                    $columns[] = 'location';
                    $headers[] = get_string("location", "booking");
                    break;
                case 'coursestarttime':
                    $columns[] = 'coursestarttime';
                    $headers[] = get_string("coursestarttime", "booking");
                    break;
                case 'courseendtime':
                    $columns[] = 'courseendtime';
                    $headers[] = get_string("courseendtime", "booking");
                    break;
                case 'numrec':
                    if ($this->settings->numgenerator) {
                        $columns[] = 'numrec';
                        $headers[] = get_string("numrec", "booking");
                    }
                    break;
                case 'userid':
                    $columns[] = 'userid';
                    $headers[] = get_string("userid", "booking");
                    break;
                case 'username':
                    $columns[] = 'username';
                    $headers[] = get_string("username");
                    break;
                case 'firstname':
                    $columns[] = 'firstname';
                    $headers[] = get_string("firstname");
                    break;
                case 'lastname':
                    $columns[] = 'lastname';
                    $headers[] = get_string("lastname");
                    break;
                case 'email':
                    $columns[] = 'email';
                    $headers[] = get_string("email");
                    break;
                case 'city':
                    $columns[] = 'city';
                    $headers[] = get_string("city");
                    break;
                case 'department':
                    $columns[] = 'department';
                    $headers[] = get_string("department");
                    break;
                case 'completed':
                    $columns[] = 'completed';
                    $headers[] = get_string("completed", "booking");
                    break;
                case 'waitinglist':
                    $columns[] = 'waitinglist';
                    $headers[] = get_string("waitinglist", "booking");
                    break;
                case 'status':
                    $columns[] = 'status';
                    $headers[] = get_string('presence', 'mod_booking');
                    break;
                case 'groups':
                    $columns[] = 'groups';
                    $headers[] = get_string("group");
                    break;
                case 'notes':
                    $columns[] = 'notes';
                    $headers[] = get_string('notes', 'mod_booking');
                    break;
                case 'idnumber':
                    if (
                        $DB->count_records_select('user', ' idnumber <> \'\'') > 0 &&
                            has_capability('moodle/site:viewuseridentity', $this->context)
                    ) {
                        $columns[] = 'idnumber';
                        $headers[] = get_string("idnumber");
                    }
                    break;
                case 'price': // This is only possible, if local shoppingcart is installed.
                    $columns[] = 'price';
                    $headers[] = get_string('price', 'mod_booking');
                    $columns[] = 'currency';
                    $headers[] = get_string('currency', 'local_shopping_cart');
                    break;
                case 'timecreated':
                    $columns[] = 'timecreated';
                    $headers[] = get_string('timecreated', 'mod_booking');
                    break;
                case 'timebooked':
                    $columns[] = 'timebooked';
                    $headers[] = get_string('timebooked', 'mod_booking');
                    break;
                case 'certificate':
                        $headers[] = get_string('certificate', 'mod_booking');
                        $columns[] = 'certificate';
                    break;
            }
        }
        return [$columns, $headers, $userprofilefields];
    }

    /**
     * Check, if auto create of option is enabled and do the logic.
     *
     * @return void
     */
    public function checkautocreate() {
        global $USER, $DB;

        if (
            $this->settings->autcractive && !empty($this->settings->autcrprofile)
            && !empty($this->settings->autcrvalue) && !empty($this->settings->autcrtemplate)
        ) {
            $customfields = profile_user_record($USER->id);

            if (
                isset($customfields->{$this->settings->autcrprofile}) &&
                $customfields->{$this->settings->autcrprofile} == $this->settings->autcrvalue
            ) {
                $nrec = $DB->count_records('booking_teachers', ['userid' => $USER->id, 'bookingid' => $this->id]);

                if ($nrec === 0) {
                    $bookingoption = $DB->get_record('booking_options', ['id' => $this->settings->autcrtemplate]);
                    $bookingoption->text = '';
                    if (!empty($USER->institution)) {
                        $bookingoption->text .= "{$USER->institution} - ";
                    } else {
                        $bookingoption->text .= "[AUTO] ";
                    }
                    $bookingoption->text .= "{$USER->firstname} {$USER->lastname}";
                    $bookingoption->bookingid = $this->id;
                    $bookingoption->description = (empty($bookingoption->description) ? '' : $bookingoption->description);
                    unset($bookingoption->id);

                    $nrecid = $DB->insert_record('booking_options', $bookingoption, true, false);

                    $newteacher = new stdClass();
                    $newteacher->bookingid = $this->id;
                    $newteacher->userid = $USER->id;
                    $newteacher->optionid = $nrecid;
                    $newteacher->completed = 0;

                    $DB->insert_record('booking_teachers', $newteacher, false, false);

                    // When inserting a new teacher, we also need to insert the teacher for each optiondate.
                    teachers_handler::subscribe_teacher_to_all_optiondates($newteacher->optionid, $newteacher->userid);

                    $url = responses_url::for_option((int) $this->cm->id, (int) $nrecid);

                    redirect($url);
                }
            }
        }
    }

    // New functions beneath.

    /**
     * Is elective.
     *
     * @return bool
     */
    public function is_elective() {
        if (isset($this->settings->iselective) && $this->settings->iselective == 1) {
            return true;
        }
        return false;
    }

    /**
     * Function to check booking settings if we should use credits function
     * Part of elective functinoality
     * @return bool
     */
    public function uses_credits() {
        if (
            isset($this->settings->iselective) && $this->settings->iselective == 1
                && isset($this->settings->maxcredits) && $this->settings->maxcredits > 0
        ) {
            return true;
        }
        return false;
    }

    /**
     * Genereate SQL and params array to fetch all options.
     * No prefixes for the columns we retrieve, so *, id, etc.
     * If we don't pass on the context object, invisible options are excluded.
     *
     * @param int $limitfrom
     * @param int $limitnum
     * @param string $searchtext
     * @param ?string $fields
     * @param ?object $context
     * @return array
     */
    public function get_all_options_sql(
        $limitfrom = 0,
        $limitnum = 0,
        $searchtext = '',
        ?string $fields = null,
        ?object $context = null
    ) {
        global $DB;

        return self::get_options_filter_sql(
            $limitfrom,
            $limitnum,
            $searchtext,
            $fields,
            $context,
            [],
            ['bookingid' => (int)$this->id]
        );
    }


    /**
     * This function is our central way of getting the whole sql calling the standard table as well as the filtered one.
     * We have the simple searchtext also, which will be used from now on as fulltext search.
     * The filterarray should be used for temporary filtering all records, opposed to where. Its a subset of all records.
     * Where means that it restricts the number of total records.
     * This distinction is important for the automatic filter generation of Wunderbyte Table.
     *
     * @param int $limitfrom
     * @param int $limitnum
     * @param string $searchtext
     * @param ?string $fields
     * @param ?object $context
     * @param array $filterarray
     * @param array $wherearray
     * @param ?int $userid
     * @param array $bookingparams
     * @param string $additionalwhere
     * @param string $innerfrom
     * @param ?wunderbyte_table $tableinstance
     * @param int $visibilityoverridemode One of MOD_BOOKING_VISIBILITY_OVERRIDE_* constants.
     * @param int $teacherid the viewing user, if the list shows the options (s)he teaches. The options (s)he is
     *                       assigned to as a teacher bypass the availability SQL filter (usesqlfilteravailability).
     *
     * @return array
     */
    public static function get_options_filter_sql(
        $limitfrom = 0,
        $limitnum = 0,
        $searchtext = '',
        $fields = null,
        $context = null,
        $filterarray = [],
        $wherearray = [],
        $userid = null,
        $bookingparams = [MOD_BOOKING_STATUSPARAM_BOOKED],
        $additionalwhere = '',
        $innerfrom = '',
        $tableinstance = null,
        $visibilityoverridemode = MOD_BOOKING_VISIBILITY_OVERRIDE_DEFAULT,
        int $teacherid = 0
    ) {

        global $DB, $USER;

        $columns = $DB->get_columns('booking_options', true);

        $offieldsarray = array_map(fn($a) => "bo.$a->name", $columns);

        if (empty($fields)) {
            $fields = " s1.*";
        }

        $where = '';

        $filter = '';

        $params = [];

        $offields = " " . implode(", ", $offieldsarray) . " ";

        $outerfrom = "(
                        SELECT $offields ";

        // A custom innerfrom (e.g. fieldofstudy) may deliver a derived table instead of {booking_options}.
        $hascustominnerfrom = !empty($innerfrom);
        $innerfrom = $hascustominnerfrom ? $innerfrom : "FROM {booking_options} bo";

        // If the user does not have the capability to see invisible options...
        if (!$context || !has_capability('mod/booking:canseeinvisibleoptions', $context)) {
            // If we have a direct link, we only hide totally invisible options.
            // Also, if the user has already booked and looks at her table, she should see it.
            if (isset($wherearray['id'])) {
                // If we get one precise settings object, we always fetch it.
                // Accessibilities need to be handled elsewhere.
                // This is necessary to make sure we get the object for connected availability conditions.
                $where = " 1 = 1 ";
            } else if (!empty($userid)) {
                $where = " invisible <> 1 ";
            } else if (!empty($visibilityoverridemode)) {
                // For the moment, this is used for the teacher page, where we want to show invisible options based on the settings.
                // Teacher-page visibility override: allow assigned teachers to see non-public options
                // based on the visibility override mode.
                // The teacher assignment check is handled by caller-side where conditions.
                if ($visibilityoverridemode === MOD_BOOKING_VISIBILITY_OVERRIDE_FULLYINVISIBLE) {
                    // Mode 1: Show fully invisible options (invisible = 1) only.
                    $where = "invisible IN (0, 1) ";
                } else if ($visibilityoverridemode === MOD_BOOKING_VISIBILITY_OVERRIDE_DIRECTLINKONLY) {
                    // Mode 2: Show direct-link-only options (invisible = 2) only.
                    $where = "invisible IN (0, 2) ";
                } else if ($visibilityoverridemode === MOD_BOOKING_VISIBILITY_OVERRIDE_BOTH) {
                    // Mode 3: Show both fully invisible and direct-link-only options.
                    $where = " 1 = 1 ";
                } else {
                    // Default or unknown mode: fall back to showing only public options.
                    $where = "invisible = 0 ";
                }
            } else {
                // ... then only show visible options.
                $where = "invisible = 0 ";
            }
        } else {
            // The "Where"-clause is always added so we have to have something here for the sql to work.
            $where = "1=1 ";
        }

        // Add where condition for searchtext.
        if (!empty($searchtext)) {
            $where .= " AND " . $DB->sql_like("text", ":searchtext", false);
            $params['searchtext'] = $searchtext;
        }
        // Add where condition for userid.
        if ($userid !== null) {
            [$inorequal, $inparams] = $DB->get_in_or_equal($bookingparams, SQL_PARAMS_NAMED);

            $innerfrom .= " JOIN {booking_answers} ba
                          ON ba.optionid=bo.id ";

            $outerfrom .= ", ba.waitinglist, ba.userid as bookeduserid, ba.completed ";
            $where .= " AND waitinglist $inorequal
                        AND bookeduserid=:bookeduserid ";

            $params['bookeduserid'] = $userid;

            $params = array_merge($params, $inparams);
        }

        // Checks if we need to select custom fields.
        $requiredcustomfields = self::check_required_custom_fields(
            $searchtext,
            $fields,
            $context,
            $filterarray,
            $wherearray,
            $userid,
            $bookingparams,
            $additionalwhere,
            $innerfrom,
            $tableinstance
        );

        if (empty($requiredcustomfields)) {
            [$select1, $from1, $filter1, $params1] = ["", "", "", []];
        } else {
            [$select1, $from1, $filter1, $params1] =
                booking_option_settings::return_sql_for_customfield($filterarray, $requiredcustomfields);
        }
        // Instead of "where" we return "filter". This is to support the filter functionality of wunderbyte table.
        [$select2, $from2, $filter2, $params2] = booking_option_settings::return_sql_for_teachers();
        [$select3, $from3, $filter3, $params3] = booking_option_settings::return_sql_for_imagefiles();

        // When we actually ask for one specific record, we always need to return it and don't apply where conditions.
        // This is important because of the connected availability conditions.
        if (empty($wherearray['id'])) {
            [$select4, $from4, $filter4, $params4, $conditionsql] =
                bo_info::return_sql_from_conditions($userid ?? 0, $teacherid);
        }

        // The $outerfrom takes all the select from the supplementary selects.
        $outerfrom .= !empty($select1) ? ", $select1 " : '';
        $outerfrom .= !empty($select2) ? ", $select2 " : '';
        $outerfrom .= !empty($select3) ? ", $select3 " : '';

        // The innerfrom takes all the froms from the supplementary froms.
        $innerfrom .= " $from1 ";
        $innerfrom .= " $from2 ";
        $innerfrom .= " $from3 ";

        // The outer select is normally NOT grouped: the teachers are already aggregated to one row per option
        // inside their subquery (see return_sql_for_teachers) and all other joins (customfields, image file)
        // return at most one row per booking option. Grouping by all columns of {booking_options} (including
        // several TEXT columns) made MySQL 8 fail with "Out of sort memory" (error 1038).
        // We only need a GROUP BY when the option rows can actually be multiplied:
        // - by the join on the booking answers of a user (a user can have several answers for one option),
        // - by a custom innerfrom (derived table), which may return the same option more than once.
        $groupby = '';
        if ($userid !== null || $hascustominnerfrom) {
            // With the real {booking_options} table, bo.id is enough (functional dependency on the primary key).
            // A derived table has no primary key, so there we have to list all columns.
            $groupbyarray = $hascustominnerfrom ? $offieldsarray : ['bo.id'];
            if ($userid !== null) {
                $groupbyarray = array_merge($groupbyarray, ['ba.waitinglist', 'ba.userid', 'ba.completed']);
            }
            // All non-aggregated columns of the supplementary selects have to be part of the GROUP BY.
            $pattern = '/as.*?,/';
            $addgroupby = preg_replace($pattern, ',', $select1 . "," . $select2 . "," . $select3 . ",");
            foreach (explode(',', $addgroupby) as $value) {
                if (!empty(trim($value))) {
                    $groupbyarray[] = trim($value);
                }
            }
            $groupby = "GROUP BY " . implode(" , ", $groupbyarray);
        }

        // Now we merge all the params arrays.
        $params = array_merge($params, $params1, $params2, $params3, $params4 ?? []);

        // We build everything together.
        $from = $outerfrom;
        $from .= $innerfrom;

        // Finally, we close the subselect (with the outer group by, if needed).
        $from .= " $groupby
                    ) s1";

        // Add the where at the right place.
        $filter .= " $filter1 ";
        $filter .= " $filter2 ";
        $filter .= " $filter3 ";

        $counter = 1;
        foreach ($filterarray as $key => $value) {
            // Be sure to have a lower key string.
            $paramsvaluekey = "param";
            while (isset($params[$paramsvaluekey])) {
                $paramsvaluekey .= $counter;
                $counter++;
            }

            if (gettype($value) == 'integer') {
                $filter .= " AND   $key = $value";
            } else {
                $filter .= " AND " . $DB->sql_like("$key", ":$paramsvaluekey", false);
                $params[$paramsvaluekey] = $value;
            }
        }

        self::apply_wherearray($where, $wherearray, $params, $counter);

        // We add sql from conditions, if there is any.
        if (!empty($conditionsql)) {
            $where .= " AND " . $conditionsql;
        }

        // We add additional conditions to $where, if there are any.
        if (!empty($additionalwhere)) {
            $where .= " AND " . $additionalwhere;
        }

        // Other plugins can restrict which options are listed. Not for one precise record (see above) and not for the
        // options a user has booked: these stay visible to her.
        if (empty($wherearray['id']) && $userid === null) {
            [$restriction, $restrictionparams] = self::get_options_restriction((int)$USER->id);
            if ($restriction !== '') {
                $where .= " AND " . $restriction;
                $params = array_merge($params, $restrictionparams);
            }
        }

        return [$fields, $from, $where, $params, $filter];
    }

    /**
     * Which booking options may be shown to a user, asked through the hook restrict_options.
     *
     * @param int $userid User who looks at the options, 0 for a visitor who is not logged in.
     * @return array Condition on the columns of {booking_options} (empty if nothing is restricted) and its parameters.
     */
    public static function get_options_restriction(int $userid): array {
        $hook = new restrict_options($userid);
        di::get(hook_manager::class)->dispatch($hook);
        return [$hook->get_sql(), $hook->get_params()];
    }

    /**
     * Apply wherearray to wherestring.
     *
     * @param string $where
     * @param array $wherearray
     * @param array $params
     * @param int $counter
     *
     * @return void
     *
     */
    public static function apply_wherearray(string &$where, array &$wherearray, array &$params, int $counter) {
        global $DB;
        foreach ($wherearray as $key => $value) {
            // Be sure to have a lower key string.
            $paramsvaluekey = "param";
            while (isset($params[$paramsvaluekey])) {
                $paramsvaluekey .= $counter;
                $counter++;
            }

            if (gettype($value) == 'array') {
                // An empty array yields no condition at all. Opening the bracket here would
                // produce "AND (  )", which is a syntax error in every supported database.
                if (empty($value)) {
                    continue;
                }
                $orstring = [];
                // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
                // TODO: This could be replaced with in or equal, but not sure of if its worth it.
                foreach ($value as $arrayvalue) {
                    if (is_numeric($arrayvalue)) {
                        $number = (float)$arrayvalue;
                        $orstring[] = " $key = $number ";
                    } else {
                        // Be sure to have a lower key string.
                        $paramsvaluekey = "param";
                        while (isset($params[$paramsvaluekey])) {
                            $paramsvaluekey .= $counter;
                            $counter++;
                        }
                        $orstring[] = " " . $DB->sql_like("$key", ":$paramsvaluekey", false) . " ";
                        $params[$paramsvaluekey] = $arrayvalue;
                    }
                }
                // Defensive: if every value was filtered out, we must not emit an empty bracket.
                if (empty($orstring)) {
                    continue;
                }
                $where .= " AND ( ";
                $where .= implode(' OR ', $orstring);
                $where .= " ) ";
            } else if (gettype($value) == 'integer') {
                $where .= " AND   $key = $value";
            } else {
                $where .= " AND " . $DB->sql_like("$key", ":$paramsvaluekey", false);
                $params[$paramsvaluekey] = $value;
            }
        }
    }

    /**
     * Function to return all bookings for teacher.
     *
     * @param int $teacherid
     * @param int $bookingid booking instance id - not cmid!
     * @return array
     */
    public static function get_all_options_of_teacher_sql(int $teacherid, int $bookingid) {
        global $USER;

        $options = [
            'teacherobjects' => '%"id":' . $teacherid . ',%',
        ];

        $context = null;
        if (!empty($bookingid)) {
            $options['bookingid'] = $bookingid;
            // Pass the instance context so that mod/booking:canseeinvisibleoptions is respected.
            // Without a context, get_options_filter_sql() always hides invisible options.
            $booking = singleton_service::get_instance_of_booking_by_bookingid($bookingid);
            $context = $booking->context ?? null;
        }

        // A teacher looking at the own list sees the options (s)he teaches even if the availability SQL filter
        // (usesqlfilteravailability) would hide them.
        $bypassteacherid = (isloggedin() && !isguestuser() && (int)$USER->id === $teacherid) ? $teacherid : 0;

        return self::get_options_filter_sql(
            0,
            0,
            '',
            '*',
            $context,
            [],
            $options,
            null,
            [MOD_BOOKING_STATUSPARAM_BOOKED],
            '',
            '',
            null,
            MOD_BOOKING_VISIBILITY_OVERRIDE_DEFAULT,
            $bypassteacherid
        );
    }

    /**
     * Helper function to encode a moodle_url with base64.
     * This can be used in combination with bookingredirect.php.
     * @param object $moodleurl
     */
    public static function encode_moodle_url($moodleurl) {

        global $CFG;

        // See github issue: https://github.com/Wunderbyte-GmbH/moodle-mod_booking/issues/305.
        // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
        // Todo: We currently encode the whole URL, but we should only encode the params.
        // Encoding the whole URL makes migration to a new WWWROOT impossible.

        $encodedurl = base64_encode($moodleurl->out(false));
        $encodedmoodleurl = new moodle_url($CFG->wwwroot . '/mod/booking/bookingredirect.php', [
            'encodedurl' => $encodedurl,
        ]);

        $encodedlink = $encodedmoodleurl->out(false);

        return $encodedlink;
    }

    /**
     * Returns the target of a link created with encode_moodle_url(), for bookingredirect.php.
     * The value comes from the request, so only pages of this site are accepted as target:
     * encode_moodle_url() never encodes anything else.
     *
     * @param string $encodedurl the base64 encoded url from the request
     * @return string the url to redirect to, empty if the value is no page of this site
     */
    public static function decode_redirect_url(string $encodedurl): string {
        global $CFG;

        $link = (string)base64_decode($encodedurl);

        if (
            $link === ''
            || !str_starts_with($link, $CFG->wwwroot . '/')
            || clean_param($link, PARAM_LOCALURL) !== $link
        ) {
            return '';
        }
        return $link;
    }

    /**
     * This function is called by the entities callback service_provider class.
     * It's used to return all the booking dates of the given IDs in a special format.
     *
     * @param array $areas
     * @param int $entityid the entity the dates are requested for, 0 if local_entities does not pass it
     * @return array
     */
    public static function return_array_of_entity_dates(array $areas, int $entityid = 0): array {

        // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
        // Todo: Now that the SQL has been changed, we need to fix this function!

        global $DB;

        // Get the SQL to retrieve all the right IDs.
        $sql = self::return_sql_for_options_dates();
        $params = [];

        if (!empty($areas['option'])) {
            [$inoptionsql, $optionparams] = $DB->get_in_or_equal($areas['option'], SQL_PARAMS_NAMED);
            // We only select options with an odcount of NULL meaning there are no optiondates.
            // If there are optiondates, we are only interested in them and ignore the option itself.
            $sql .= " WHERE (
                        s1.area = 'option'
                        AND s2.odcount IS NULL
                        AND s1.coursestarttime <> 0 AND s1.courseendtime <> 0
                        AND s1.instanceid $inoptionsql)";
            $params = array_merge($params, $optionparams);
        }

        if (!empty($areas['optiondate'])) {
            // Do we need WHERE or OR?
            $sql .= empty($inoptionsql) ? " WHERE " : " OR ";

            [$inoptiondatesql, $optiondateparams] = $DB->get_in_or_equal($areas['optiondate'], SQL_PARAMS_NAMED);

            $sql .= "(s1.area = 'optiondate' AND s1.instanceid $inoptiondatesql)";
            $params = array_merge($params, $optiondateparams);
        }

        // If neither one is true, we can just skip the whole request.
        if (!isset($inoptiondatesql) && !isset($inoptionsql)) {
            return [];
        }

        // We ignore the records for slotbooking options, because their occupancy is defined by the
        // individually booked slots (stored in booking_answers), not by the option's own start/end.
        if (empty($inoptionsql) && empty($inoptiondatesql)) {
            $sql .= " WHERE s1.type <> :slotbookingtype";
        } else {
            $sql .= " AND s1.type <> :slotbookingtype";
        }
        $params['slotbookingtype'] = MOD_BOOKING_OPTIONTYPE_SLOTBOOKING;

        // Now we make an SQL call to return all the relevant dates.
        $records = $DB->get_records_sql($sql, $params);

        $returnarray = [];

        // Determine which of the requested option-level items are slotbooking options. Their
        // occupancy is defined by the individually booked slots (stored in booking_answers), not by
        // the option's own start/end, so those are skipped below and the booked slots added instead.
        $slotoptionids = [];
        if (!empty($areas['option'])) {
            foreach ($areas['option'] as $candidateoptionid) {
                $candidatesettings = singleton_service::get_instance_of_booking_option_settings((int)$candidateoptionid);
                if (!empty($candidatesettings) && !empty($candidatesettings->slotconfig)) {
                    $slotoptionids[] = (int)$candidateoptionid;
                }
            }
        }

        // Bring the result in the correct form.
        foreach ($records as $record) {
            // Slot options expose their occupancy via booked slots (added after this loop), not
            // via the option-level start/end, so skip the option-level row here.
            if ($record->area === 'option' && in_array((int)$record->instanceid, $slotoptionids, true)) {
                continue;
            }

            $optionsettings = singleton_service::get_instance_of_booking_option_settings($record->optionid);
            if (empty($optionsettings)) {
                continue;
            }

            $returnarray[] = self::entitydate_for_option(
                $optionsettings,
                (int)$record->instanceid,
                $record->area,
                (int)$record->coursestarttime,
                (int)$record->courseendtime,
                (int)($record->status ?? 0)
            );
        }

        // Fallback: an entity linked at OPTION level occupies ALL of its option's session times.
        // The query above only returns the option-level row for options WITHOUT optiondates; for
        // options WITH optiondates we emit each session's time here, so an option-level entity
        // (e.g. equipment, or a room linked once for the whole option) applies to every session.
        // Optiondates that carry their OWN relation (already requested via $areas['optiondate'])
        // override and are skipped, implementing the optiondate-overrides-option fallback rule.
        // A date that takes place in ANOTHER location overrides the location of its option as well:
        // $areas['optiondate'] only lists the dates linked to the entity being queried, so those dates
        // are looked up separately. Equipment linked to the option is not affected by the location of
        // a date, so this only applies when the queried entity is a location.
        if (!empty($areas['option'])) {
            $explicitoptiondates = array_flip(array_map('intval', $areas['optiondate'] ?? []));
            $queriedislocation = $entityid > 0
                && ($DB->get_field('local_entities', 'entitytype', ['id' => $entityid]) ?: 'location') !== 'equipment';
            foreach ($areas['option'] as $optionlevelid) {
                $optionlevelid = (int)$optionlevelid;
                if (in_array($optionlevelid, $slotoptionids, true)) {
                    continue; // Slot options expose occupancy via booked slots, handled below.
                }

                $optiondates = $DB->get_records(
                    'booking_optiondates',
                    ['optionid' => $optionlevelid],
                    '',
                    'id, coursestarttime, courseendtime'
                );
                if (empty($optiondates)) {
                    continue; // No optiondates → the option-level row was already returned above.
                }

                $otherlocationdates = [];
                if ($queriedislocation) {
                    [$indatesql, $indateparams] = $DB->get_in_or_equal(array_keys($optiondates), SQL_PARAMS_NAMED);
                    $otherlocationdates = $DB->get_records_sql_menu(
                        "SELECT r.instanceid, r.entityid
                           FROM {local_entities_relations} r
                           JOIN {local_entities} e ON e.id = r.entityid
                          WHERE r.component = :component
                                AND r.area = :area
                                AND r.instanceid $indatesql
                                AND r.entityid <> :entityid
                                AND (e.entitytype <> 'equipment' OR e.entitytype IS NULL)",
                        ['component' => 'mod_booking', 'area' => 'optiondate', 'entityid' => $entityid] + $indateparams
                    );
                }

                $optionsettings = singleton_service::get_instance_of_booking_option_settings($optionlevelid);
                if (empty($optionsettings)) {
                    continue;
                }

                foreach ($optiondates as $optiondate) {
                    if (isset($explicitoptiondates[(int)$optiondate->id]) || isset($otherlocationdates[(int)$optiondate->id])) {
                        continue; // Optiondate overrides with its own entity relation.
                    }
                    if (empty($optiondate->coursestarttime) || empty($optiondate->courseendtime)) {
                        continue;
                    }
                    $returnarray[] = self::entitydate_for_option(
                        $optionsettings,
                        $optionlevelid,
                        'option',
                        (int)$optiondate->coursestarttime,
                        (int)$optiondate->courseendtime
                    );
                }
            }
        }

        // Append the actually booked slots of slotbooking options as occupancy dates, so they
        // block overlapping dates/slots of other options that share the same entity.
        foreach ($slotoptionids as $slotoptionid) {
            $bookedranges = slot_availability::get_booked_slot_ranges_for_option($slotoptionid);
            if (empty($bookedranges)) {
                continue;
            }

            $optionsettings = singleton_service::get_instance_of_booking_option_settings($slotoptionid);
            if (empty($optionsettings)) {
                continue;
            }

            foreach ($bookedranges as $range) {
                $returnarray[] = self::entitydate_for_option(
                    $optionsettings,
                    (int)$optionsettings->id,
                    'slot',
                    (int)$range['start'],
                    (int)$range['end']
                );
            }
        }

        return $returnarray;
    }

    /**
     * Builds the entity occupancy date of a booking option for local_entities.
     *
     * The result is cached by local_entities across users (entitydates cache) and also feeds the
     * occupancy checks, so it must not depend on the current user: invisible options are returned
     * like any other - they occupy their room - and only flagged, together with the capability
     * that reveals them. local_entities decides per viewer whether the calendar shows the date.
     * For the same reason the link carries no userid and no return url; optionview.php falls back
     * to the session user.
     *
     * @param booking_option_settings $optionsettings
     * @param int $itemid the option id, optiondate id or (for booked slots) option id
     * @param string $area 'option', 'optiondate' or 'slot'
     * @param int $starttime
     * @param int $endtime
     * @param int $status
     * @return entitydate
     */
    private static function entitydate_for_option(
        booking_option_settings $optionsettings,
        int $itemid,
        string $area,
        int $starttime,
        int $endtime,
        int $status = 0
    ): entitydate {
        $link = new moodle_url('/mod/booking/optionview.php', [
            'optionid' => (int)$optionsettings->id,
            'cmid' => (int)$optionsettings->cmid,
        ]);

        $date = new entitydate(
            $itemid,
            'mod_booking',
            $area,
            $optionsettings->get_title_with_prefix(),
            $starttime,
            $endtime,
            $status,
            $link,
            '#4285F4'
        );

        if (!empty($optionsettings->invisible)) {
            $date->set_invisible(
                'mod/booking:canseeinvisibleoptions',
                context_module::instance($optionsettings->cmid)->id
            );
        }

        return $date;
    }

    /**
     * SQL to return all the booked and reserved dates.
     * The Where clause has to be added, to either go on s1.id (for optiondates) or bo.id (for options)
     *
     * @return string
     */
    private static function return_sql_for_options_dates(): string {

        global $DB;

        $sql = "SELECT s1.*, s2.odcount FROM
                (
                    SELECT " .
                        $DB->sql_concat("'optiondate-'", "bod.id") . " uniqueid, " .
                        "bod.id instanceid,
                        'optiondate' area,
                        bo.id optionid,
                        bo.text,
                        bo.status,
                        bod.coursestarttime,
                        bod.courseendtime,
                        bo.type
                    FROM {booking_optiondates} bod
                    JOIN (
                        SELECT id, text, status, type
                        FROM {booking_options}
                    ) bo
                    ON bod.optionid = bo.id
                UNION
                    SELECT " .
                    $DB->sql_concat("'option-'", "id") . " uniqueid, " .
                    "id instanceid,
                    'option' area,
                    id optionid,
                    text,
                    status,
                    coursestarttime,
                    courseendtime,
                    type
                    FROM {booking_options}
            ) s1
            LEFT JOIN (
                SELECT optionid, count(id) odcount
                FROM {booking_optiondates}
                GROUP BY optionid
            ) s2
            ON s1.optionid = s2.optionid";

        return $sql;
    }

    /**
     * As the needed json operators are not cross db compatibile and there is no support in Moodle...
     * ... we have to create it ourselves.
     *
     * @param string $dbname
     * @param array $courses
     * @return string|void
     */
    public static function get_sql_for_fieldofstudy(string $dbname, array $courses) {

        switch ($dbname) {
            case 'pgsql_native_moodle_database':
                return "
                    FROM (SELECT bos2.*
                    FROM (
                    SELECT bos1.*, json_array_elements_text(bos1.availability1 -> 'courseids')::int bocourseid
                    FROM (
                    SELECT *, json_array_elements(availability::json) availability1
                    FROM {booking_options}) bos1
                    WHERE bos1.availability1 ->>'id' = '" . MOD_BOOKING_BO_COND_JSON_ENROLLEDINCOURSE . "'
                    ) bos2
                    LEFT JOIN {enrol} e
                    ON e.courseid = bos2.bocourseid
                    LEFT JOIN {cohort} c
                    ON e.customint1 = c.id
                    WHERE e.enrol = 'cohort'
                    AND bocourseid IN (" . implode(', ', $courses) . ")
                    ) bo
                ";

            case 'mariadb_native_moodle_database':
                $where = "";
                $wherearray = [];

                foreach ($courses as $courseid) {
                    $wherearray[] = " JSON_SEARCH(bos1.boscourseids, 'one', '" . $courseid . "') IS NOT NULL ";
                }

                if (count($courses) > 0) {
                    $where = " AND ( ( " . implode(" ) OR ( ", $wherearray) . ") ) ";
                }

                return "
                    FROM (
                        SELECT bos1.*
                        FROM (
                            SELECT *, JSON_EXTRACT(
                                JSON_UNQUOTE(
                                    JSON_EXTRACT(availability, '$[*].id')), '$[0]') AS boavailid,
                                        JSON_EXTRACT(JSON_UNQUOTE(
                                            JSON_EXTRACT(availability, '$[*].courseids')), '$[0]'
                            ) AS boscourseids
                            FROM {booking_options}
                        ) bos1
                        WHERE bos1.boavailid = '" . MOD_BOOKING_BO_COND_JSON_ENROLLEDINCOURSE . "'"
                    . $where . " ) bo";
        }
    }

    /**
     * Return the sql for the event logs of booking component.
     *
     * @param string $component
     * @param array $eventnames
     * @param int $objectid
     * @param int $timecreatedfrom only include log entries created at or after this timestamp, 0 for no limit
     *
     * @return array
     *
     */
    public static function return_sql_for_event_logs(
        string $component = 'mod_booking',
        array $eventnames = [],
        int $objectid = 0,
        int $timecreatedfrom = 0
    ) {
        global $DB;

        $select = "*";

        $params = [];

        // The time condition goes inside the derived table, so the DB can use
        // the timecreated index even if it materializes the subquery.
        $timewhere = '';
        if (!empty($timecreatedfrom)) {
            $timewhere = "WHERE lsl.timecreated >= :timecreatedfrom";
        }

        $from = "(
                    SELECT
                    lsl.*
                    FROM {logstore_standard_log} lsl
                    $timewhere
                ) as s1";

        $where = 'component = :component ';

        if (!empty($eventnames)) {
            [$inorequal, $params] = $DB->get_in_or_equal($eventnames, SQL_PARAMS_NAMED);

            $where .= " AND eventname " . $inorequal;
        }

        if (!empty($timecreatedfrom)) {
            $params['timecreatedfrom'] = $timecreatedfrom;
        }

        if (!empty($objectid)) {
            $where .= " AND objectid = :objectid ";
            $params['objectid'] = $objectid;
        }

        $filter = '';

        $params['component'] = $component;

        return [$select, $from, $where, $filter, $params];
    }

    /**
     * A helper class to add data to the json of a booking instance.
     *
     * @param stdClass $data reference to a data object containing the json key
     * @param string $key - for example: "disablecancel", "viewparam"...
     * @param int|string|stdClass|array|null $value - for example: 1
     */
    public static function add_data_to_json(stdClass &$data, string $key, $value) {
        booking_option::add_data_to_json($data, $key, $value);
    }

    /**
     * A helper class to remove a data field from the json of a booking instance.
     *
     * @param stdClass $data reference to a data object containing the json key to remove
     * @param string $key - the key to remove, for example: "disablecancel"
     */
    public static function remove_key_from_json(stdClass &$data, string $key) {
        booking_option::remove_key_from_json($data, $key);
    }

    /**
     * A helper class to get the value of a certain key stored in the json DB field of a booking instance.
     *
     * @param int $bookingid booking instance id - do not confuse with cmid!
     * @param string $key - the key to remove, for example: "disablecancel", "viewparam"...
     * @return mixed|null the value found, false if nothing found
     */
    public static function get_value_of_json_by_key(int $bookingid, string $key) {
        if (!empty($bookingid)) {
            $settings = singleton_service::get_instance_of_booking_settings_by_bookingid($bookingid);
            $json = $settings->json;
            if (!empty($json)) {
                $jsonobject = json_decode($json);
                if (isset($jsonobject->{$key})) {
                    return $jsonobject->{$key};
                }
            }
        }
        return null;
    }

    /**
     * Helper function to return an array containing all relevant instance update changes.
     *
     * @param stdClass $oldoption the original booking option object
     * @param stdClass $newoption the new booking option object
     * @return array an array containing the changes that have been made
     */
    public static function booking_instance_get_changes($oldoption, $newoption) {

        $keystoexclude = [
            'introformat',
            'timemodified',
            'json', // Changes in JSON are currently not supported.
        ];

        $keyslocalization = [
            'name' => get_string('bookingname', 'mod_booking'),
            'defaultoptionsort' => get_string('sortby'),
            'defaultsortorder' => get_string('sortorder', 'mod_booking'),
            'optionsfield' => get_string('optionsfield', 'mod_booking'),
        ];

        $returnarry = [];

        foreach ($newoption as $key => $value) {
            if (in_array($key, $keystoexclude)) {
                continue;
            }

            if (
                isset($oldoption->{$key})
                && $oldoption->{$key} != $value
            ) {
                switch ($key) {
                    case 'name':
                        $fieldname = 'bookingname';
                        break;
                    case 'duration':
                        $fieldname = 'bookingduration';
                        break;
                    case 'points':
                        $fieldname = 'bookingpoints';
                        break;
                    case 'intro':
                        $fieldname = 'description';
                        break;
                    case 'defaultsortorder':
                        $fieldname = 'sortorder';
                        break;
                    default:
                        $fieldname = $key;
                        break;
                }

                $returnarry[] = [
                    'fieldname' => $fieldname,
                    'oldvalue' => $oldoption->{$key},
                    'newvalue' => $value,
                ];
            }
        }

        if (count($returnarry) > 0) {
            return $returnarry;
        } else {
            return [];
        }
    }

    /**
     * Purge the cached event log tables (cache mod_booking/eventlogtable) after events were triggered.
     *
     * The standard log store buffers the events it writes (setting logstore_standard | buffersize) and
     * commits them to the database only when the buffer is full or at process shutdown. A purge issued
     * directly after $event->trigger() therefore runs before the log row exists: a request that loads
     * an event log table in between re-fills the cache without the new row, and nothing purges it again
     * (in cron the window lasts until the whole run ends). So the log stores are flushed first, and the
     * cache is purged only once the rows are committed.
     *
     * @return void
     */
    public static function purge_eventlog_cache(): void {
        foreach (get_log_manager()->get_readers() as $store) {
            // The reader instances are the very store objects that buffer the writes.
            if (method_exists($store, 'flush')) {
                $store->flush();
            }
        }
        cache_helper::purge_by_event('setbackeventlogtable');
    }

    /**
     * Helper function to purge all caches for a booking instance.
     * @param int $cmid
     * @param bool $withsemesters
     * @param bool $withencodedtables
     * @param bool $destroysingleton
     */
    public static function purge_cache_for_booking_instance_by_cmid(
        int $cmid,
        bool $withsemesters = true,
        bool $withencodedtables = true,
        bool $destroysingleton = true
    ) {
        cache_helper::invalidate_by_event('setbackbookinginstances', [$cmid]);
        // The category => instances map of the option auto-creation is a single key, so it is dropped explicitly.
        autocreateoption::purge_map();
        cache_helper::purge_by_event('setbackoptionsettings');
        cache_helper::purge_by_event('setbackoptionstable');
        self::purge_eventlog_cache();
        if ($withsemesters) {
            cache_helper::purge_by_event('setbacksemesters');
        }
        if ($withencodedtables) {
            // Wunderbyte table cache.
            cache_helper::purge_by_event('setbackencodedtables');
        }
        if ($destroysingleton) {
            // Make sure, we destroy singletons too.
            singleton_service::destroy_booking_singleton_by_cmid($cmid);
        }
    }

    /**
     * Helper function to shorten long texts and add 3 dots "..." at the end.
     * @param string $text input text to be shortened
     * @param int $length maximum length after which the "..." should be added
     * @return string the return string, e.g. "Lorem ipsum..."
     */
    public static function shorten_text($text, $length = 20) {
        return (strlen($text) > $length) ? substr($text, 0, $length) . "..." : $text;
    }

    /**
     * Helper function to get an array of all available booking cmids.
     * @return array all cmids of booking instances
     */
    public static function get_all_cmids() {
        global $DB;
        $sql = "SELECT cm.id AS cmid
                  FROM {course_modules} cm
                  JOIN {modules} m
                    ON m.id = cm.module
                   AND m.name = 'booking'
              ORDER BY cm.id DESC";
        return $DB->get_fieldset_sql($sql);
    }

    /**
     * Helper function to get the right array of possible presence statuses.
     * @param bool $withempty if true, the array will start with an empty value
     * @return array of possible presence statuses
     */
    public static function get_possible_presences(bool $withempty = true) {
        $allpossiblepresences = self::get_array_of_possible_presence_statuses();
        if ($withempty) {
            $presences[0] = '';
        }
        if (wb_payment::pro_version_is_activated()) {
            $storedpresences = explode(',', get_config('booking', 'presenceoptions'));
            if (
                empty($storedpresences)
                || (count($storedpresences) == 1 && empty($storedpresences[0]))
            ) {
                // Fallback: If no presences were set at all, use all possible presences.
                foreach ($allpossiblepresences as $key => $value) {
                    $presences[$key] = $value;
                }
            } else {
                foreach ($storedpresences as $id) {
                    $presences[$id] = $allpossiblepresences[$id];
                }
            }
        } else {
            // Without PRO version, use all possible presences.
            foreach ($allpossiblepresences as $key => $value) {
                $presences[$key] = $value;
            }
        }
        return $presences;
    }

    /**
     * Helper function to get an array of possible views.
     * @return array of possible views
     */
    public static function get_array_of_possible_views(): array {
        $allviews = self::get_array_of_all_views();
        // Additional views like cards view are a PRO feature.
        if (wb_payment::pro_version_is_activated()) {
            return $allviews;
        }
        // List view is always possible.
        return [MOD_BOOKING_VIEW_PARAM_LIST => $allviews[MOD_BOOKING_VIEW_PARAM_LIST]];
    }

    /**
     * All views a booking instance knows, regardless of the license (the views beyond the list view need PRO).
     *
     * @param string|null $lang Language of the labels (null = current language).
     * @return array view id => localized label
     */
    public static function get_array_of_all_views(?string $lang = null): array {
        $keys = [
            MOD_BOOKING_VIEW_PARAM_LIST => 'viewparam:list',
            MOD_BOOKING_VIEW_PARAM_CARDS => 'viewparam:cards',
            MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT => 'viewparam:listimgleft',
            MOD_BOOKING_VIEW_PARAM_LIST_IMG_RIGHT => 'viewparam:listimgright',
            MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT_HALF => 'viewparam:listimglefthalf',
        ];
        $views = [];
        foreach ($keys as $id => $key) {
            $views[$id] = $lang === null
                ? get_string($key, 'mod_booking')
                : get_string_manager()->get_string($key, 'mod_booking', null, $lang);
        }
        return $views;
    }

    /**
     * Helper function to get an array of possible presence statuses.
     * @return array of possible presence statuses
     */
    public static function get_array_of_possible_presence_statuses(): array {
        return [
            MOD_BOOKING_PRESENCE_STATUS_NOTSET => get_string('statusnotset', 'mod_booking'),
            MOD_BOOKING_PRESENCE_STATUS_UNKNOWN => get_string('statusunknown', 'mod_booking'),
            MOD_BOOKING_PRESENCE_STATUS_ATTENDING => get_string('statusattending', 'mod_booking'),
            MOD_BOOKING_PRESENCE_STATUS_COMPLETE => get_string('statuscomplete', 'mod_booking'),
            MOD_BOOKING_PRESENCE_STATUS_INCOMPLETE => get_string('statusincomplete', 'mod_booking'),
            MOD_BOOKING_PRESENCE_STATUS_NOSHOW => get_string('statusnoshow', 'mod_booking'),
            MOD_BOOKING_PRESENCE_STATUS_FAILED => get_string('statusfailed', 'mod_booking'),
            MOD_BOOKING_PRESENCE_STATUS_EXCUSED => get_string('statusexcused', 'mod_booking'),
            MOD_BOOKING_PRESENCE_STATUS_CHECKEDIN => get_string('statuscheckedin', 'mod_booking'),
        ];
    }

    /**
     * Helper function to get an array of possible booking history statuses.
     * @return array of possible booking history statuses
     */
    public static function get_array_of_possible_booking_history_statuses(): array {
        return [
            MOD_BOOKING_STATUSPARAM_BOOKED => get_string('booked', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_WAITINGLIST => get_string('waitinglist', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_RESERVED => get_string('vuebookingstatsreserved', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_NOTIFYMELIST => get_string('bocondnotifymelist', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_NOTBOOKED => get_string('notbooked', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_DELETED => get_string('deleted', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_BOOKED_DELETED => get_string('bookeddeleted', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_WAITINGLIST_DELETED => get_string('waitinglistdeleted', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_WAITINGLIST_CONFIRMED => get_string('waitinglistconfirmed', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_RESERVED_DELETED => get_string('reserveddeleted', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_NOTIFYMELIST_DELETED => get_string('notifymelistdeleted', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_PRESENCE_CHANGED => get_string('presencechanged', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_BOOKINGOPTION_MOVED => get_string('optionmoved', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_NOTES_EDITED => get_string('notesedited', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_COMPLETION_CHANGED => get_string('completionchanged', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_CONFIRMATION_DELETED => get_string('confirmationdeleted', 'mod_booking'),
            MOD_BOOKING_STATUSPARAM_CUSTOMFORM_EDITED => get_string('customformedited', 'mod_booking'),
        ];
    }

    /**
     * Helper function to get an array of days before and after for a select.
     * @param int $start if you want to start with 30 days before, set this to -30
     * @param int $end number of days after
     * @return array of days before and after
     */
    public static function get_array_of_days_before_and_after(int $start, int $end): array {
        $numberofdaysbefore = [];
        for ($i = $start; $i <= $end; $i++) {
            if (($i >= -10 && $i <= 10) || ($i % 5 == 0)) {
                if ($i < 0) {
                    $int = $i * -1;
                    $numberofdaysbefore[$i] = get_string('daysafter', 'mod_booking', $int);
                } else if ($i > 0) {
                    $numberofdaysbefore[$i] = get_string('daysbefore', 'mod_booking', $i);
                } else if ($i == 0) {
                    $numberofdaysbefore[$i] = get_string('sameday', 'mod_booking', $i);
                }
            }
        }
        return $numberofdaysbefore;
    }

    /**
     * Helper function to convert all prices in provided array
     * into strings with 2 fixed decimals.
     *
     * @param array $data reference to the data array.
     */
    public static function convert_prices_to_number_format(array &$data) {
        // Render all prices to 2 fixed decimals.
        if (!empty($data['price'])) {
            $data['price'] = format_float(round((float) $data['price'], 2), 2);
        }
        if (!empty($data['initialtotal'])) {
            $data['initialtotal'] = format_float(round((float) $data['initialtotal'], 2), 2);
        }
        if (!empty($data['initialtotal_net'])) {
            $data['initialtotal_net'] = format_float(round((float) $data['initialtotal_net'], 2), 2);
        }
        if (!empty($data['discount'])) {
            $data['discount'] = format_float(round((float) $data['discount'], 2), 2);
        }
        if (!empty($data['deductible'])) {
            $data['deductible'] = format_float(round((float) $data['deductible'], 2), 2);
        }
        if (!empty($data['credit'])) {
            $data['credit'] = format_float(round((float) $data['credit'], 2), 2);
        }
        if (!empty($data['remainingcredit'])) {
            $data['remainingcredit'] = format_float(round((float) $data['remainingcredit'], 2), 2);
        }
        if (!empty($data['price_net'])) {
            $data['price_net'] = format_float(round((float) $data['price_net'], 2), 2);
        }
        if (!empty($data['price_gross'])) {
            $data['price_gross'] = format_float(round((float) $data['price_gross'], 2), 2);
        }
        // Also convert prices for each item.
        if (!empty($data['items'])) {
            foreach ($data['items'] as &$item) {
                $item['price'] = format_float(round((float) $item['price'], 2), 2);
                if (!empty($item['price_net'])) {
                    $item['price_net'] = format_float(round((float) $item['price_net'], 2), 2);
                }
                if (!empty($item['price_gross'])) {
                    $item['price_gross'] = format_float(round((float) $item['price_gross'], 2), 2);
                }
            }
            unset($item); // Important: Break the reference after the loop!
            $data['items'] = array_values($data['items']);
        }
        // Also convert prices for each history item.
        if (!empty($data['historyitems'])) {
            foreach ($data['historyitems'] as &$hitem) {
                $hitem['price'] = format_float(round((float) $hitem['price'], 2), 2);
                if (!empty($hitem['price_net'])) {
                    $hitem['price_net'] = format_float(round((float) $hitem['price_net'], 2), 2);
                }
                if (!empty($hitem['price_gross'])) {
                    $hitem['price_gross'] = format_float(round((float) $hitem['price_gross'], 2), 2);
                }
            }
            unset($hitem); // Important: Break the reference after the loop!
            $data['historyitems'] = array_values($data['historyitems']);
        }
    }

    /**
     * Helper function to check if cmid belongs to
     * still existing booking instance.
     *
     * @param int $cmid the course module id to check
     */
    public static function is_valid_booking_cmid(int $cmid): bool {
        global $DB;
        $sql = "SELECT cm.id
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id=cm.module
                 WHERE m.name='booking'
                   AND deletioninprogress=0
                   AND cm.id=:cmid";
        $params = ['cmid' => $cmid];
        return !empty($DB->get_records_sql($sql, $params));
    }

    /**
     * This function checks if we need to select custom fields.
     *
     * We need to select custom fields when any of the following conditions are met:
     * - If a custom field is present in the $searchtext, $fields, $additionalwhere, or $innerfrom strings.
     * - If a custom field is present in the $filterarray or $wherearray arrays.
     * - If a custom field is selected as a sortable column.
     *
     * @param string $searchtext
     * @param ?string $fields
     * @param ?object $context
     * @param array $filterarray
     * @param array $wherearray
     * @param ?int $userid
     * @param array $bookingparams
     * @param string $additionalwhere
     * @param string $innerfrom
     * @param ?wunderbyte_table $tableinstance
     * @return array a list of custom field shortnames that are required.
     */
    protected static function check_required_custom_fields(
        $searchtext = '',
        $fields = null,
        $context = null,
        $filterarray = [],
        $wherearray = [],
        $userid = null,
        $bookingparams = [MOD_BOOKING_STATUSPARAM_BOOKED],
        $additionalwhere = '',
        $innerfrom = '',
        $tableinstance = null
    ): array {
        $requiredcustomfields = [];

        // Get all booking custom fields.
        $customfields = array_map(
            fn($item) => $item->shortname,
            booking_handler::get_customfields()
        );

        // Prepare string-like variables for easier checking.
        $stringinputs = [];
        foreach ([$searchtext, $fields, $additionalwhere, $innerfrom] as $value) {
            // Normalize arrays or objects into strings for search purposes.
            if (is_array($value)) {
                $stringinputs[] = json_encode($value);
            } else if (is_object($value)) {
                $stringinputs[] = json_encode((array)$value);
            } else if (is_string($value)) {
                $stringinputs[] = $value;
            }
        }

        // Prepare array-like inputs for easier checking.
        $arrayinputs = array_merge($filterarray, $wherearray);

        foreach ($customfields as $customfield) {
            // 1. Check if any custom field name appears in string-like inputs.
            foreach ($stringinputs as $stringinput) {
                if (!empty($stringinput) && stripos($stringinput, $customfield) !== false) {
                    $requiredcustomfields[] = $customfield;
                    continue 2; // Move to next custom field once matched.
                }
            }

            // 2. Check if any custom field is used in filter or where arrays.
            foreach ($arrayinputs as $key => $value) {
                if (is_string($key) && stripos($key, $customfield) !== false) {
                    $requiredcustomfields[] = $customfield;
                    continue 2;
                }
            }

            // 3. Check sortable columns if there are any custom fields.
            $sortablecolumns = empty($tableinstance) ? [] : array_keys($tableinstance->sortablecolumns);
            if (in_array($customfield, $sortablecolumns, true)) {
                $requiredcustomfields[] = $customfield;
            }

            // 4. Check columns if there are any custom fields.
            $columns = empty($tableinstance) ? [] : array_keys($tableinstance->columns);
            if (in_array($customfield, $columns, true)) {
                $requiredcustomfields[] = $customfield;
            }

            // 5. Check full text search columns if there are any custom fields.
            $columns = empty($tableinstance) ? [] : $tableinstance->fulltextsearchcolumns;
            if (in_array($customfield, $columns, true)) {
                $requiredcustomfields[] = $customfield;
            }

            // 6. Check priority columns of the search (shortcode argument priority) if there are any custom fields.
            $columns = empty($tableinstance) ? [] : ($tableinstance->prioritycolumns ?? []);
            if (in_array($customfield, $columns, true)) {
                $requiredcustomfields[] = $customfield;
            }
        }

        return array_values(array_unique($requiredcustomfields));
    }

    /**
     * Returns those of the given columns that may be added to the full text search of a booking options table.
     *
     * The names come from user input (shortcode arguments fulltextsearchcolumns and priority, instance setting)
     * and end up unescaped in the SQL of the table, so only known names are accepted: columns of the table
     * booking_options, the names of the teachers (teachernames, also written teacher or teachers) and shortnames
     * of booking customfields. Anything else is ignored with a debugging message
     * for developers.
     *
     * Public API: also used by other plugins that build their own booking options tables (e.g. local_musi).
     *
     * @param array $columns column names, e.g. the exploded value of the shortcode argument
     * @param string $argumentname name of the shortcode argument, for the debugging message
     * @return array list of valid column names without duplicates
     */
    public static function get_valid_fulltextsearchcolumns(
        array $columns,
        string $argumentname = 'fulltextsearchcolumns'
    ): array {
        [$validcolumns, $invalidcolumns] = self::split_fulltextsearchcolumns($columns);
        foreach ($invalidcolumns as $column) {
            debugging(
                "Invalid column '$column' in $argumentname shortcode argument was ignored.",
                DEBUG_DEVELOPER
            );
        }
        return $validcolumns;
    }

    /**
     * Splits column names into those that may be used in the SQL of a booking options table and all others.
     *
     * Valid are the columns of the table booking_options, the names of the teachers (teachernames) and the
     * shortnames of booking customfields, see get_valid_fulltextsearchcolumns(). Use this function where
     * invalid names are reported to the user (form validation) instead of being ignored with a debugging message.
     *
     * The aliases "teacher" and "teachers" are returned as "teachernames" (see FULLTEXTSEARCHCOLUMN_ALIASES),
     * unless a booking customfield has that shortname: an existing customfield always wins.
     *
     * @param array $columns column names
     * @return array [valid column names, invalid column names], both without duplicates and empty names
     */
    public static function split_fulltextsearchcolumns(array $columns): array {
        global $DB;

        if (empty($columns)) {
            return [[], []];
        }

        $optioncolumns = array_keys($DB->get_columns('booking_options', true));
        // Columns that only exist in the SQL of the booking options table, see get_options_filter_sql().
        $optioncolumns[] = 'teachernames';
        $customfieldshortnames = array_map(
            fn($field) => $field->shortname,
            booking_handler::get_customfields()
        );

        $validcolumns = [];
        $invalidcolumns = [];
        foreach ($columns as $column) {
            $column = clean_param(trim((string)$column), PARAM_ALPHANUMEXT);
            if (
                isset(self::FULLTEXTSEARCHCOLUMN_ALIASES[$column])
                && !in_array($column, $customfieldshortnames, true)
            ) {
                $column = self::FULLTEXTSEARCHCOLUMN_ALIASES[$column];
            }
            if (in_array($column, $optioncolumns, true) || in_array($column, $customfieldshortnames, true)) {
                $validcolumns[] = $column;
            } else if (!empty($column)) {
                $invalidcolumns[] = $column;
            }
        }
        return [array_values(array_unique($validcolumns)), array_values(array_unique($invalidcolumns))];
    }

    /**
     * Returns the columns of the instance setting "Priority of the search results" as a clean list.
     *
     * The setting comes as a comma separated string from the form of the booking instance
     * (e.g. "titleprefix,text") or as an array from code. The order of the columns is the priority.
     *
     * @param array|string|null $columns the submitted value
     * @return array list of valid column names in their order
     */
    public static function prepare_searchprioritycolumns($columns): array {
        if (!is_array($columns)) {
            $columns = explode(',', (string)$columns);
        }
        return self::get_valid_fulltextsearchcolumns($columns, 'searchprioritycolumns');
    }
}
