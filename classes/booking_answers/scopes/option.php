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
 * Booking answers scope: option.
 *
 * @package mod_booking
 * @copyright 2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\booking_answers\scopes;

use context_system;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\booking_answers\scope_base;
use mod_booking\form\option\modal_change_customform;
use mod_booking\local\bookingstracker\columns_helper;
use mod_booking\local\bookingstracker\report2_access;
use mod_booking\output\booked_users;
use mod_booking\singleton_service;
use mod_booking\utils\wb_payment;
use context_module;
use mod_booking\table\manageusers_table;
use moodle_url;
use mod_booking\local\bookingstracker\optiondate_level;

/**
 * Booking answers scope: option.
 *
 * @package mod_booking
 * @copyright 2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class option extends scope_base {
    /**
     * Scope name.
     * @var string
     */
    public $scope = 'option';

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
        [$fields, $from, $where, $params] = $this->return_sql_for_booked_users($scope, $scopeid, $statusparam);

        $tablename = "{$tablenameprefix}_{$scope}_{$scopeid}";
        $table = new manageusers_table($tablename);

        $table->define_cache('mod_booking', "bookedusertable");
        $table->define_columns($columns);
        $table->define_headers($headers);

        if ($sortable) {
            $table->sortablerows = true;
        }

        if ($paginate) {
            $table->use_pages = true;
        }

        $table->set_sql($fields, $from, $where, $params);

        $this->show_download_button($table, $scope, $scopeid, $statusparam);

        // Only in option.
        $optionid = $scopeid;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $cmid = $settings->cmid;

        $table->define_fulltextsearchcolumns(['firstname', 'lastname', 'email']);
        switch ($statusparam) {
            case MOD_BOOKING_STATUSPARAM_DELETED:
                $sortablecolumns = [
                    'firstname' => get_string('firstname'),
                    'lastname' => get_string('lastname'),
                    'email' => get_string('email'),
                    'timemodified' => get_string('timemodified', 'mod_booking'),
                ];
                $table->sort_default_column = 'timemodified';
                $table->sort_default_order = SORT_DESC;
                break;
            case MOD_BOOKING_STATUSPARAM_BOOKED:
                $sortablecolumns = [
                    'firstname' => get_string('firstname'),
                    'lastname' => get_string('lastname'),
                    'email' => get_string('email'),
                    'status' => get_string('presence', 'mod_booking'),
                    'presencecount' => get_string('presencecount', 'mod_booking'),
                ];
                $sortablecolumns['timecreated'] = get_string('timecreated', 'mod_booking');
                // Keep participant lists alphabetical; timecreated remains available
                // as an explicit sort when it is selected in responsesfields.
                $table->sort_default_column = 'lastname';
                $table->sort_default_order = SORT_ASC;
                break;
            case MOD_BOOKING_STATUSPARAM_WAITINGLIST:
                if (
                    get_config('booking', 'waitinglistshowplaceonwaitinglist')
                    && $scope === 'option'
                ) {
                    $sortablecolumns = [];
                    $table->sort_default_column = 'userrank';
                    $table->sort_default_order = SORT_ASC;
                } else {
                    $sortablecolumns = [
                        'firstname' => get_string('firstname'),
                        'lastname' => get_string('lastname'),
                        'email' => get_string('email'),
                    ];
                    // Preserve the legacy alphabetical order when manual waiting-list ranking is disabled.
                    $table->sort_default_column = 'lastname';
                    $table->sort_default_order = SORT_ASC;
                }
                break;
            case MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED:
                $sortablecolumns = [
                    'firstname' => get_string('firstname'),
                    'lastname' => get_string('lastname'),
                    'email' => get_string('email'),
                    'timebooked' => get_string('bookingdate', 'mod_booking'),
                ];
                $table->sort_default_column = 'timebooked';
                $table->sort_default_order = SORT_DESC;

                break;
            default:
                $sortablecolumns = [
                    'firstname' => get_string('firstname'),
                    'lastname' => get_string('lastname'),
                    'email' => get_string('email'),
                ];
                $table->sort_default_column = 'lastname';
                $table->sort_default_order = SORT_ASC;
                break;
        }

        $table->define_sortablecolumns($sortablecolumns);

        // A date filter for every date column chosen in the instance settings (e.g. booking date,
        // completion date) and for the ones a status adds (time modified of deleted bookings).
        $this->add_date_filters($table, $columns, $headers);

        $responsesfields = [];
        if (
            $statusparam == MOD_BOOKING_STATUSPARAM_BOOKED
            && !empty($cmid)
            && !empty($optionid)
        ) {
            $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);
            $responsesfields = columns_helper::responsesfields($cmid);
            if (empty($responsesfields)) {
                // Without configured fields the tables fall back to their default columns
                // (incl. status & notes), so the matching action buttons stay available.
                $responsesfields = ['status', 'notes'];
            }

            // Managebookedusers (or managebookingsownoption for teachers of the option)
            // is the general edit gate of the tracker: users without it (e.g. non-editing
            // teachers) can read the report but must not change any booking data, even if
            // their role carries the action-specific capability by default.
            $canmanagebookedusers = report2_access::can_manage_option_answers(
                context_module::instance($cmid),
                (int)$optionid
            );

            // Like on report.php, the "Toggle completion status" button is only shown
            // if the completed column is configured in the responsesfields setting.
            if (in_array('completed', $responsesfields) && $canmanagebookedusers) {
                $table->actionbuttons[] = booked_users::create_completion_button(
                    $bookingsettings->btncacname ?? ''
                );
            }

            if (in_array('status', $responsesfields) && $canmanagebookedusers) {
                $table->actionbuttons[] = booked_users::create_action_button(
                    'presence',
                    'fa fa-user-o fa-fw',
                    'mod_booking\\form\\optiondates\\modal_change_status',
                    [
                        'scope' => 'option',
                        'titlestring' => 'changepresencestatus',
                        'submitbuttonstring' => 'save',
                        'component' => 'mod_booking',
                        'cmid' => $cmid,
                        'optionid' => $optionid ?? 0,
                    ],
                    'btn btn-primary btn-sm me-2'
                );
            }

            if (in_array('notes', $responsesfields) && $canmanagebookedusers) {
                $table->actionbuttons[] = booked_users::create_action_button(
                    'notes',
                    'fa fa-pencil fa-fw',
                    'mod_booking\\form\\optiondates\\modal_change_notes',
                    [
                        'scope' => 'option',
                        'titlestring' => 'notes',
                        'submitbuttonstring' => 'save',
                        'component' => 'mod_booking',
                        'cmid' => $cmid,
                        'optionid' => $optionid ?? 0,
                    ],
                    'btn btn-primary btn-sm me-2'
                );
            }

            if (has_capability('mod/booking:communicate', context_module::instance($cmid))) {
                $table->actionbuttons[] = booked_users::create_action_button(
                    'sendcustommsg',
                    'fa fa-envelope fa-fw',
                    'mod_booking\\form\\modal_send_custom_message',
                    [
                        'titlestring' => 'sendcustommsg',
                        'submitbuttonstring' => 'sendmessage',
                        'component' => 'mod_booking',
                        'cmid' => $cmid,
                        'optionid' => $optionid ?? 0,
                    ],
                    'btn btn-primary btn-sm me-2'
                );
            }

            if (has_capability('mod/booking:subscribeusers', context_module::instance($cmid))) {
                $table->actionbuttons[] = booked_users::create_action_button(
                    'transferusers',
                    'fa fa-exchange fa-fw',
                    'mod_booking\\form\\modal_transfer_users',
                    [
                        'titlestring' => 'transferusers',
                        'submitbuttonstring' => 'transfer',
                        'component' => 'mod_booking',
                        'cmid' => $cmid,
                        'optionid' => $optionid ?? 0,
                    ],
                    'btn btn-primary btn-sm me-2'
                );
            }

            // Rate users (migrated from report.php): only if the rating column is
            // configured, ratings are enabled on the instance (assessed) and the
            // user may actually rate. Visibility checks the plugin permission
            // mod/booking:rate (which booking_rate enforces on submit) instead of
            // moodle/rating:rate, which almost every role has by default.
            if (
                in_array('rating', $responsesfields)
                && !empty($bookingsettings->assessed)
                && (
                    booking_check_if_teacher($optionid)
                    || has_capability('mod/booking:rate', context_module::instance($cmid))
                )
            ) {
                $table->actionbuttons[] = booked_users::create_action_button(
                    'bookingstrackersetrating',
                    'fa fa-star-half-o fa-fw',
                    'mod_booking\\form\\modal_set_rating',
                    [
                        'titlestring' => 'bookingstrackersetrating',
                        'submitbuttonstring' => 'save',
                        'component' => 'mod_booking',
                        'cmid' => $cmid,
                        'optionid' => $optionid ?? 0,
                    ],
                    'btn btn-primary btn-sm me-2'
                );
            }

            // Enrol users in the course (migrated from report.php): only useful
            // when the instance does not auto-enrol anyway and the option has a
            // connected course. Gated by subscribeusers - the plugin capability
            // for putting other users into bookings/courses (the old report.php
            // button was gated by communicate, which is a messaging capability
            // and had nothing to do with enrolment).
            $optionsettings = singleton_service::get_instance_of_booking_option_settings($optionid);
            if (
                empty($bookingsettings->autoenrol)
                && (int)($optionsettings->courseid ?? 0) > 0
                && has_capability('mod/booking:subscribeusers', context_module::instance($cmid))
            ) {
                $table->actionbuttons[] = booked_users::create_enrol_button();
            }
        }

        // Edit the customform values of a single booking answer (PRO feature):
        // the formfield_* columns exist on the booked and waiting list tables.
        // Gated by its own capability (default: manager only); the modal
        // enforces capability and PRO gate on the server side again.
        if (
            in_array($statusparam, [MOD_BOOKING_STATUSPARAM_BOOKED, MOD_BOOKING_STATUSPARAM_WAITINGLIST])
            && !empty($cmid)
            && !empty($optionid)
            && wb_payment::pro_version_is_activated()
            && has_capability('mod/booking:changecustomformofotherusers', context_module::instance($cmid))
            && !empty(modal_change_customform::editable_formelements($settings))
        ) {
            $table->actionbuttons[] = booked_users::create_action_button(
                'editcustomformvalues',
                'fa fa-pencil-square-o fa-fw',
                'mod_booking\\form\\option\\modal_change_customform',
                [
                    'scope' => 'option',
                    'titlestring' => 'editcustomformvalues',
                    'submitbuttonstring' => 'save',
                    'component' => 'mod_booking',
                    'cmid' => $cmid,
                    'optionid' => $optionid ?? 0,
                ],
                'btn btn-primary btn-sm me-2'
            );
        }

        if (
            $statusparam == MOD_BOOKING_STATUSPARAM_BOOKED
            && !empty($certificatebutton = booked_users::create_certificate_button())
            && (
                in_array('certificate', $responsesfields)
                || in_array('allusercertificates', $responsesfields)
            )
        ) {
            $table->actionbuttons[] = $certificatebutton;
        }

        if ($statusparam != MOD_BOOKING_STATUSPARAM_DELETED) {
            $table->addcheckboxes = true;

            // Only show delete button if user has capability to delete responses.
            if (
                $this->has_capability_in_scope($scopeid, 'mod/booking:deleteresponses')
            ) {
                $table->actionbuttons[] = booked_users::create_delete_button();
            }
        }

        $this->declare_users_table_access($table, $scopeid);

        return $table;
    }

    /**
     * Whether the current user may load the table with the booked users of the option.
     *
     * @param int $scopeid optionid
     * @return bool
     */
    public function user_can_load_users_table(int $scopeid): bool {
        if (empty($scopeid)) {
            return parent::user_can_load_users_table($scopeid);
        }
        $cmid = (int)singleton_service::get_instance_of_booking_option_settings($scopeid)->cmid;
        if (empty($cmid)) {
            return false;
        }
        return report2_access::can_load_option_users_tables($cmid, $scopeid);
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

        // Columns configured in the instance setting "Manage Responses Page & Bookings Tracker" (responsesfields).
        $columns = columns_helper::display_columns($this->get_cmid_for_scopeid($scopeid), $scopeid);
        $configured = !empty($columns);
        if (!$configured) {
            $columns = [
                'firstname' => get_string('firstname', 'core'),
                'lastname'  => get_string('lastname', 'core'),
                'email'     => get_string('email', 'core'),
            ];
        }

        // Columns for the fields of the customform availability condition, like on report.php.
        $columns = array_merge($columns, columns_helper::customform_columns($scopeid, true));

        // Slot columns for slotbooking options, like on report.php.
        $columns = array_merge($columns, columns_helper::slot_columns($scopeid));

        // The persons of the additional person subbookings, like on report.php.
        $columns = array_merge($columns, self::additional_persons_columns($statusparam, $scopeid));

        // Status-specific columns: the confirm/delete action columns stay automatic,
        // but status (presence) and notes strictly follow the responsesfields setting -
        // only the unconfigured fallback shows them by default.
        switch ($statusparam) {
            case MOD_BOOKING_STATUSPARAM_BOOKED:
                if (
                    optiondate_level::presence_counter_enabled()
                    && !isset($columns['presencecount'])
                ) {
                    $columns['presencecount'] = get_string('presencecount', 'mod_booking');
                }
                if (!$configured) {
                    $columns['status'] = get_string('presence', 'mod_booking');
                    $columns['notes'] = get_string('notes', 'mod_booking');
                }
                break;
            case MOD_BOOKING_STATUSPARAM_WAITINGLIST:
                $columns['action_confirm_delete'] = get_string('actionsonbookinganswer', 'mod_booking');
                if (get_config('booking', 'waitinglistshowplaceonwaitinglist')) {
                    // Use array_merge to add the user rank at the first place.
                    $columns = array_merge(
                        ['userrank' => get_string('userrank', 'mod_booking')],
                        $columns
                    );
                }
                break;
            case MOD_BOOKING_STATUSPARAM_RESERVED:
            case MOD_BOOKING_STATUSPARAM_NOTIFYMELIST:
                $columns['action_delete'] = get_string('bookingstrackerdelete', 'mod_booking');
                break;
            case MOD_BOOKING_STATUSPARAM_NOTBOOKED:
                break;
            case MOD_BOOKING_STATUSPARAM_BOOKED_DELETED:
                if (!isset($columns['timemodified'])) {
                    $columns['timemodified'] = get_string('timemodified', 'mod_booking');
                }
                break;
            case MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED:
                if (!isset($columns['timebooked'])) {
                    $columns['timebooked'] = get_string('bookingdate', 'mod_booking');
                }
                break;
        }

        // If the option supports enrolling multiple users (customform enrolusersaction field),
        // we always show the enrollink columns.
        if (
            !empty($scopeid)
            && in_array($statusparam, [MOD_BOOKING_STATUSPARAM_BOOKED, MOD_BOOKING_STATUSPARAM_WAITINGLIST])
            && columns_helper::has_enrolusersaction($scopeid)
        ) {
            $columns = self::add_enrollink_columns($columns);
        }

        // Fixed order of the first columns, all others follow in their existing order.
        // The confirm/delete action column (waiting list) is always rendered at the very first place,
        // followed by the user rank.
        $orderedcolumns = [];
        $fixedorder = [
            'userrank',
            'action_confirm_delete',
            'userpic',
            'firstname',
            'lastname',
            'email',
            'completed',
            'status',
            'notes',
            'places',
        ];
        foreach ($fixedorder as $key) {
            if (isset($columns[$key])) {
                $orderedcolumns[$key] = $columns[$key];
                unset($columns[$key]);
            }
        }
        $columns = array_merge($orderedcolumns, $columns);

        return $columns;
    }

    /**
     * The column of the additional persons, only in the tables of the answers which still count
     * (booked, waiting list, reserved): the persons of deleted answers are not shown any more.
     *
     * @param int $statusparam
     * @param int $scopeid
     * @return array
     */
    private static function additional_persons_columns(int $statusparam, int $scopeid): array {
        $activestatus = [
            MOD_BOOKING_STATUSPARAM_BOOKED,
            MOD_BOOKING_STATUSPARAM_WAITINGLIST,
            MOD_BOOKING_STATUSPARAM_RESERVED,
        ];
        if (!in_array($statusparam, $activestatus)) {
            return [];
        }
        return columns_helper::additional_persons_columns($scopeid);
    }

    /**
     * Adds the enrollink columns. If an enrollink column already exists (customform mapping),
     * "received from" is inserted right after it, otherwise both are appended.
     *
     * @param array $columns
     * @return array
     */
    private static function add_enrollink_columns(array $columns): array {
        if (!isset($columns['enrollink'])) {
            $columns['enrollink'] = get_string('enrollink', 'mod_booking');
            $columns['enrollinkreceivedfrom'] = get_string('enrollinkreceivedfrom', 'mod_booking');
            return $columns;
        }
        $newcolumns = [];
        foreach ($columns as $key => $value) {
            $newcolumns[$key] = $value;
            if ($key === 'enrollink') {
                $newcolumns['enrollinkreceivedfrom'] = get_string('enrollinkreceivedfrom', 'mod_booking');
            }
        }
        return $newcolumns;
    }

    /**
     * This functions defines the columns for the table download.
     *
     * @param int $statusparam
     * @param int $scopeid
     *
     * @return array
     *
     */
    public function return_cols_for_download(int $statusparam, int $scopeid = 0): array {

        // Columns configured in the instance setting "Manage responses - Download" (reportfields).
        $columns = columns_helper::download_columns($this->get_cmid_for_scopeid($scopeid), $scopeid);
        if (empty($columns)) {
            return $this->return_cols_for_tables($statusparam, $scopeid);
        }

        // Columns for the fields of the customform availability condition, like on report.php.
        $columns = array_merge($columns, columns_helper::customform_columns($scopeid));

        // Slot columns for slotbooking options, like on report.php.
        $columns = array_merge($columns, columns_helper::slot_columns($scopeid));

        // The persons of the additional person subbookings, like on report.php.
        $columns = array_merge($columns, self::additional_persons_columns($statusparam, $scopeid));

        if (
            $statusparam == MOD_BOOKING_STATUSPARAM_WAITINGLIST
            && get_config('booking', 'waitinglistshowplaceonwaitinglist')
            && !isset($columns['userrank'])
        ) {
            $columns = array_merge(
                ['userrank' => get_string('userrank', 'mod_booking')],
                $columns
            );
        }

        // If the option supports enrolling multiple users (customform enrolusersaction field),
        // we always add the enrollink columns (as in the display table).
        if (
            !empty($scopeid)
            && in_array($statusparam, [MOD_BOOKING_STATUSPARAM_BOOKED, MOD_BOOKING_STATUSPARAM_WAITINGLIST])
            && columns_helper::has_enrolusersaction($scopeid)
        ) {
            $columns = self::add_enrollink_columns($columns);
        }

        return $columns;
    }

    /**
     * Resolves the cmid of the booking instance for the given scopeid (optionid).
     *
     * @param int $scopeid
     * @return int
     */
    public function get_cmid_for_scopeid(int $scopeid): int {
        if (empty($scopeid)) {
            return 0;
        }
        return singleton_service::get_instance_of_booking_option_settings($scopeid)->cmid ?? 0;
    }

    /**
     * Returns the sql to fetch booked users with a certain status.
     * Orderd by timemodified, to be able to sort them.
     * @param string $scope option | instance | course | system
     * @param int $scopeid optionid | cmid | courseid | 0
     * @param int $statusparam
     * @return array
     */
    public function return_sql_for_booked_users(string $scope, int $scopeid, int $statusparam): array {

        $optionid = $scopeid;
        $where = " 1 = 1 ";

        $whereoptionid1 = " AND ba.optionid=:optionid ";
        $whereoptionid2 = " AND boda.optionid = :optionid2 ";
        $whereoptionid3 = " AND ba.optionid=:optionid3 ";
        $params['optionid'] = $optionid;
        $params['optionid2'] = $optionid;
        $params['optionid3'] = $optionid;

        $params['statusparam'] = $statusparam;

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
                    $whereoptionid2
                    GROUP BY boda.optionid, boda.userid
                ) pcnt
                ON pcnt.optionid = ba.optionid AND pcnt.userid = u.id";
            $params['optionid2'] = $optionid;
            $params['statustocount'] = get_config('booking', 'bookingstrackerpresencecountervaluetocount');
        }

        // Only for waiting list, we need to add the rank.
        $ranksqlpart = '';
        $orderby = ' ORDER BY lastname, firstname, timemodified ASC';
        if (
            $statusparam == MOD_BOOKING_STATUSPARAM_WAITINGLIST
            && $scope === 'option'
        ) {
            // For waiting list, we need to determine the rank order.
            $ranksqlpart = ", (
                SELECT COUNT(*)
                FROM (
                    SELECT
                        ba.id,
                        ba.timemodified
                    FROM {booking_answers} ba
                    WHERE ba.waitinglist=:statusparam2 $whereoptionid3
                ) s3
                WHERE (s3.timemodified < s2.timemodified) OR (s3.timemodified = s2.timemodified AND s3.id <= s2.id)
            ) AS userrank";
            $orderby = ' ORDER BY userrank ASC';

            // Params for rank order.
            $params['statusparam2'] = $statusparam;
        }

        $whereneedtoconfirm = '';
        $whereneedtoconfirmjoin = '';

        // Subselects for the custom user profile fields configured in the instance settings.
        [$profilefieldselect, $profilefieldparams] = columns_helper::profilefield_sql(
            $this->get_cmid_for_scopeid($optionid)
        );
        $params = array_merge($params, $profilefieldparams);

        // Additional selects/joins for configured columns (price/currency, rating).
        [$extraselect, $extrajoin, $extraparams] = columns_helper::extra_fields_sql(
            $this->get_cmid_for_scopeid($optionid),
            $optionid
        );
        $params = array_merge($params, $extraparams);

        // We need to set a limit for the query in mysqlfamily.
        $fields = 's1.*';
        $from = "
        (
            SELECT s2.* $ranksqlpart
            FROM (
                SELECT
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
                    ba.places,
                    ba.startdate,
                    ba.enddate,
                    ba.optionid,
                    ba.json,
                    bo.text,
                    bo.titleprefix,
                    bo.location,
                    bo.coursestarttime,
                    bo.courseendtime,
                    '" . $scope . "' AS scope
                    $profilefieldselect
                    $extraselect
                FROM {booking_answers} ba
                JOIN {user} u ON ba.userid = u.id
                JOIN {booking_options} bo ON bo.id = ba.optionid
                $whereneedtoconfirmjoin
                $presencecountsqlpart
                $extrajoin
                WHERE ba.waitinglist=:statusparam $whereoptionid1 $whereneedtoconfirm
                LIMIT 1000000
            ) s2
            $orderby
        ) s1";

        // A booking extension can limit the answers the current user may see (e.g. their team).
        $where .= $this->get_answers_restriction_sql('userid', $scopeid, $params);

        return [$fields, $from, $where, $params];
    }

    /**
     * Helper function to check capability for logged-in user in provided scope.
     * @param int $scopeid
     * @param string $capability
     */
    public function has_capability_in_scope($scopeid, $capability) {
        if (!empty($scopeid)) {
            $cmid = singleton_service::get_instance_of_booking_option_settings($scopeid)->cmid;
            return has_capability($capability, context_module::instance($cmid));
        } else {
            return has_capability($capability, context_system::instance());
        }
    }

    /**
     * Each scope can decide under which circumstances it actually adds the downloadbutton.
     *
     * @param wunderbyte_table $table
     * @param string $scope
     * @param int $scopeid
     * @param int $statusparam
     *
     * @return void
     *
     */
    public function show_download_button(wunderbyte_table &$table, string $scope, int $scopeid, int $statusparam) {
        if ($this->has_capability_in_scope($scopeid, 'mod/booking:downloadresponses')) {
            $baseurl = new moodle_url(
                '/mod/booking/download_report2.php',
                [
                    'scope' => self::return_classname(),
                    'statusparam' => $statusparam,
                    'scopeid' => $scopeid,
                ]
            );
            $table->define_baseurl($baseurl);

            // We currently support download for booked users only.
            if ($statusparam == 0) {
                $table->showdownloadbutton = true;
                $table->showdownloadbuttonatbottom = true;
            }
        }
    }
}
