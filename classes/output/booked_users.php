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
 * This file contains the definition for the renderable classes for booked users.
 *
 * It is used to display a configurable list of booked users for a given context.
 *
 * @package     mod_booking
 * @copyright   2024 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author      Bernhard Fischer
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\output;

use context_system;
use local_wunderbyte_table\filters\types\datepicker;
use local_wunderbyte_table\filters\types\standardfilter;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\booking;
use mod_booking\booking_answers\booking_answers;
use mod_booking\booking_answers\scope_base;
use mod_booking\customfield\booking_handler;
use mod_booking\local\bookingstracker\cashier_column;
use mod_booking\local\bookingstracker\report2_access;
use mod_booking\singleton_service;
use mod_booking\table\booking_history_table;
use moodle_exception;
use renderer_base;
use renderable;
use templatable;
use tool_certificate\certificate;

/**
 * This file contains the definition for the renderable classes for booked users.
 *
 * It is used to display a configurable list of booked users for a given context.
 *
 * @package     mod_booking
 * @copyright   2024 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author      Bernhard Fischer
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class booked_users implements renderable, templatable {
    /** @var string $bookedusers rendered table of bookedusers */
    public $bookedusers;

    /** @var string $waitinglist rendered table of waitinglist */
    public $waitinglist;

    /** @var string $reservedusers rendered table of reservedusers */
    public $reservedusers;

    /** @var string $userstonotify rendered table of userstonotify */
    public $userstonotify;

    /** @var string $deletedusers rendered table of deletedusers */
    public $deletedusers;

    /** @var string $bookinghistory rendered table of bookinghistory */
    public $bookinghistory;

    /** @var string $sentmessages rendered table of sent messages */
    public $sentmessages;

    /** @var string $previouslybooked rendered table of previouslybooked */
    public $previouslybooked;

    /** @var string $optionstoconfirm rendered table of options to confirm */
    public $optionstoconfirm;

    /** @var array $deputydisplay rendered additional texts for the table of options to confirm */
    public $deputydisplay;

    /** @var string $deputyselect rendered additional texts for the table of options to confirm */
    public $deputyselect;

    /** @var array $labels Labels of the tables */
    public $labels;

    /** @var int $reduced Reduced status */
    public $reduced;

    /** @var int $perpage Number of rows per page for the users tables */
    private $perpage;

    /** @var bool $lazyload Render the users tables as lazy loaded (AJAX) tables */
    private $lazyload;

    /** @var bool $futureonly Only show answers of booking options which have not ended yet (if the scope supports it) */
    private $futureonly;

    /** @var array $customfieldexclude Hide answers of booking options with these customfield values (shortname => value) */
    private $customfieldexclude;

    /** @var bool $cashiercolumn Add the column with the link to the cashier's desk of local_shopping_cart */
    private $cashiercolumn;

    /**
     * Constructor
     *
     * @param string $scope can be system, course, instance or option
     * @param int $scopeid id matching the scope, e.g. optionid for scope 'option'
     * @param bool $showbooked
     * @param bool $showwaiting
     * @param bool $showreserved
     * @param bool $showtonotify
     * @param bool $showdeleted
     * @param bool $showbookinghistory
     * @param bool $showoptionstoconfirm
     * @param bool $showpreviouslybooked
     * @param int $cmid optional course module id of booking instance
     * @param bool $showreducedbuttons
     * @param array $customfields
     * @param bool $showsentmessages
     * @param int $perpage number of rows per page for the users tables
     * @param bool $lazyload render the users tables lazily via AJAX instead of inline
     * @param bool $futureonly only show answers of booking options which have not ended yet (supervisorteam scopes)
     * @param array $customfieldexclude hide answers of booking options having these customfield values, as
     *     shortname => value (supervisorteam scopes)
     * @param bool $cashiercolumn add a column with a link to the cashier's desk of local_shopping_cart next to
     *     the last name, if the plugin is installed and the user is a cashier (Bookings tracker)
     */
    public function __construct(
        string $scope = 'system',
        int $scopeid = 0,
        bool $showbooked = false,
        bool $showwaiting = false,
        bool $showreserved = false,
        bool $showtonotify = false,
        bool $showdeleted = false,
        bool $showbookinghistory = false,
        bool $showoptionstoconfirm = false,
        bool $showpreviouslybooked = false,
        int $cmid = 0,
        bool $showreducedbuttons = false,
        array $customfields = [],
        bool $showsentmessages = false,
        int $perpage = 100,
        bool $lazyload = false,
        bool $futureonly = false,
        array $customfieldexclude = [],
        bool $cashiercolumn = false
    ) {
        $this->perpage = $perpage > 0 ? $perpage : 100;
        $this->lazyload = $lazyload;
        $this->futureonly = $futureonly;
        $this->customfieldexclude = $customfieldexclude;
        // Checked once for all tables of the page, not once per table.
        $this->cashiercolumn = $cashiercolumn && cashier_column::is_available();

        $ba = new booking_answers();
        /** @var scope_base $class */
        $class = $ba->return_class_for_scope($scope);

        $defalutlabels = self::default_tables_labels();
        // Get the custom labels of the tables from the scope class.
        if (method_exists($class, 'get_lables_of_tables')) {
            $this->labels = $class->get_lables_of_tables($defalutlabels);
        } else {
            $this->labels = $defalutlabels;
        }

        // Verify that all customfields are actually there.
        $existingcustomfields = booking_handler::get_customfields($customfields);
        $customfields = array_values(array_map(fn($a) => $a->shortname, $existingcustomfields));

        // Resolving the columns can be expensive (e.g. the certificate column checks
        // the issued certificates), so it is only done for tables that are shown.
        if ($showbooked) {
            $columns = $this->columns_for_table($class, MOD_BOOKING_STATUSPARAM_BOOKED, $scopeid);
        }
        $this->bookedusers = $showbooked ?
            $this->render_users_table(
                $scope,
                $scopeid,
                MOD_BOOKING_STATUSPARAM_BOOKED,
                'booked',
                array_keys($columns),
                array_values($columns),
                false,
                true,
                $customfields
            ) : null;

        // For optiondate scope, we only show booked users.
        if (
            $scope != 'optiondate'
            || $scope != 'supervisorteamreduced'
        ) {
            if ($showwaiting) {
                $columns = $this->columns_for_table($class, MOD_BOOKING_STATUSPARAM_WAITINGLIST, $scopeid);
            }
            $this->waitinglist = $showwaiting ? $this->render_users_table(
                $scope,
                $scopeid,
                MOD_BOOKING_STATUSPARAM_WAITINGLIST,
                'waitinglist',
                array_keys($columns),
                array_values($columns),
                // Sorting of waiting list only possible if setting to show place is enabled.
                self::waitinglist_rows_sortable($scope),
                true,
                $customfields
            ) : null;

            if ($showreserved) {
                $columns = $this->columns_for_table($class, MOD_BOOKING_STATUSPARAM_RESERVED, $scopeid);
            }
            $this->reservedusers = $showreserved ? $this->render_users_table(
                $scope,
                $scopeid,
                MOD_BOOKING_STATUSPARAM_RESERVED,
                'reserved',
                array_keys($columns),
                array_values($columns),
            ) : null;

            if ($showtonotify) {
                $columns = $this->columns_for_table($class, MOD_BOOKING_STATUSPARAM_NOTIFYMELIST, $scopeid);
            }
            $this->userstonotify = $showtonotify ? $this->render_users_table(
                $scope,
                $scopeid,
                MOD_BOOKING_STATUSPARAM_NOTIFYMELIST,
                'notifymelist',
                array_keys($columns),
                array_values($columns),
            ) : null;

            if ($showdeleted) {
                $columns = $this->columns_for_table($class, MOD_BOOKING_STATUSPARAM_DELETED, $scopeid);
            }
            $this->deletedusers = $showdeleted ? $this->render_users_table(
                $scope,
                $scopeid,
                MOD_BOOKING_STATUSPARAM_DELETED,
                'deleted',
                array_keys($columns),
                array_values($columns),
                false,
                true
            ) : null;

            if ($showoptionstoconfirm) {
                $columns = $this->columns_for_table($class, MOD_BOOKING_STATUSPARAM_WAITINGLIST, $scopeid);
            }
            $this->optionstoconfirm = $showoptionstoconfirm ? $this->render_users_table(
                $scope,
                $scopeid,
                MOD_BOOKING_STATUSPARAM_WAITINGLIST,
                'optionstoconfirm',
                array_keys($columns),
                array_values($columns),
                // Sorting of waiting list only possible if setting to show place is enabled.
                self::waitinglist_rows_sortable($scope),
                true,
                $customfields,
            ) : null;

            if ($showpreviouslybooked) {
                $columns = $this->columns_for_table($class, MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED, $scopeid);
            }
            $this->previouslybooked = $showpreviouslybooked ? $this->render_users_table(
                $scope,
                $scopeid,
                MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED,
                'previouslybooked',
                array_keys($columns),
                array_values($columns),
                false
            ) : null;

            // Booking history table.
            $this->bookinghistory = $showbookinghistory ? $this->render_bookinghistory_table($scope, $scopeid) : null;

            // Sent messages table (message_sent events, like "Show messages" on report.php).
            $this->sentmessages = $showsentmessages ? $this->render_sentmessages_table($scope, $scopeid) : null;
        }
    }

    /**
     * The columns of a displayed users table: the columns of the scope, plus the cashier column
     * when it was requested. The download does not use this function (see download_report2.php),
     * so the cashier column never ends up in a downloaded file.
     *
     * @param scope_base $class
     * @param int $statusparam
     * @param int $scopeid
     * @return array [columnkey => header]
     */
    private function columns_for_table(scope_base $class, int $statusparam, int $scopeid): array {
        $columns = $class->return_cols_for_tables($statusparam, $scopeid);
        return $this->cashiercolumn ? cashier_column::add_to_columns($columns) : $columns;
    }

    /**
     * Whether the rows of the waiting list can be put into a new order by hand in a scope.
     *
     * The order of a waiting list is the order of the times of its booking answers. In scopes
     * that list the answers of more than one booking option, a new order of the rows changes
     * the places on the waiting lists of the single options. A site can therefore limit the
     * manual order to the scope of a single booking option.
     *
     * @param string $scope
     * @return bool
     */
    public static function waitinglist_rows_sortable(string $scope): bool {
        if (empty(get_config('booking', 'waitinglistshowplaceonwaitinglist'))) {
            return false;
        }
        if (!empty(get_config('booking', 'waitinglistsortonlyinoption'))) {
            return $scope === 'option';
        }
        return true;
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
     * @return ?string
     */
    private function render_users_table(
        string $scope,
        int $scopeid,
        int $statusparam,
        string $tablenameprefix,
        array $columns,
        array $headers = [],
        bool $sortable = false,
        bool $paginate = false,
        array $customfields = []
    ): ?string {
        $ba = new booking_answers();
        /** @var scope_base $class */
        $class = $ba->return_class_for_scope($scope);
        if ($this->futureonly && property_exists($class, 'futureonly')) {
            $class->futureonly = true;
        }
        if (!empty($this->customfieldexclude) && property_exists($class, 'customfieldexclude')) {
            $class->customfieldexclude = $this->customfieldexclude;
        }
        $table = $class->return_users_table(
            $scope,
            $scopeid,
            $statusparam,
            $tablenameprefix,
            $columns,
            $headers,
            $sortable,
            $paginate,
            $customfields
        );
        // Important: If there is no table, we return null right away.
        if (empty($table)) {
            return null;
        }
        // The table is reloaded via web service (paging, filters, lazy loading), which validates the
        // context of the table with require_login(). See booking_report_validation_context().
        $table->context = booking_report_validation_context($table->context);
        $table->cardsort = true; // Activate sorting dropdown.
        $table->showcountlabel = true;
        $table->showdownloadbutton = true;
        $table->showdownloadbuttonatbottom = true;
        $table->showreloadbutton = true;
        $table->showrowcountselect = true;

        if ($this->lazyload) {
            global $DB;
            // The table is only shown if there is at least one record.
            // An existence check (limited to one row by the DML layer) is much cheaper
            // than counting or rendering the rows synchronously.
            $exists = $DB->record_exists_sql(
                "SELECT 1 FROM {$table->sql->from} WHERE {$table->sql->where}",
                $table->sql->params
            );
            if (!$exists) {
                return null;
            }
            [$idstring, $tablecachehash, $html] = $table->lazyouthtml($this->perpage, false);
            return $html;
        }

        $html = $table->outhtml($this->perpage, false);
        return count($table->rawdata) > 0 ? $html : null;
    }

    /**
     * Returns an instance of wunderbyte table for testing purposes.
     * This function is only accessible from PHPunit tests.
     * @param string $scope
     * @param int $scopeid
     * @param int $statusparam
     * @return ?wunderbyte_table
     */
    public function return_raw_table(
        string $scope,
        int $scopeid,
        int $statusparam
    ): ?wunderbyte_table {

        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            return null;
        }

        $ba = new booking_answers();
        /** @var scope_base $class */
        $class = $ba->return_class_for_scope($scope);
        if ($this->futureonly && property_exists($class, 'futureonly')) {
            $class->futureonly = true;
        }
        if (!empty($this->customfieldexclude) && property_exists($class, 'customfieldexclude')) {
            $class->customfieldexclude = $this->customfieldexclude;
        }
        $columns = $class->return_cols_for_tables($statusparam, $scopeid);
        $table = $class->return_users_table(
            $scope,
            $scopeid,
            $statusparam,
            $scope,
            array_keys($columns),
            array_values($columns),
            false,
            false
        );

        // Some scopes don't provide a table for every status param
        // (e.g. optiondate only has booked users).
        if ($table === null) {
            return null;
        }

        $table->outhtml(20000, false);

        return $table;
    }

    /**
     * Helper function to get a booking history table for the provided scope and id.
     * @param string $scope can be system, option, instance, user
     * @param int $scopeid 0 for system, optionid for option, cmid for instance, userid for user
     * @return string|null the rendered booking history table
     */
    private function render_bookinghistory_table(string $scope = 'system', int $scopeid = 0): ?string {
        // The booking history has a capability of its own, checked in addition to the access to the scope.
        if (!report2_access::can_view_booking_history($scope, $scopeid)) {
            return null;
        }

        $table = new booking_history_table("bookinghistorytable_{$scope}_{$scopeid}");
        $table->tabletemplate = 'local_wunderbyte_table/twtable_list';

        switch ($scope) {
            case 'system':
            case 'systemanswers':
                $wherepart = '';
                $params = [];
                break;
            case 'option':
                $optionid = $scopeid;
                $wherepart = "WHERE bh.optionid = :optionid";
                $params = ['optionid' => $optionid];
                break;
            case 'optiondate':
                global $DB;
                $optiondateid = $scopeid;
                $optionid = $DB->get_field('booking_optiondates', 'optionid', ['id' => $optiondateid]);
                $wherepart = "WHERE bh.optionid = :optionid";
                $params = ['optionid' => $optionid];
                break;
            case 'instance':
            case 'instanceanswers':
                $cmid = $scopeid; // Cmid - not bookingid!
                $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);
                $bookingid = $bookingsettings->id;
                $wherepart = "WHERE bh.bookingid = :bookingid";
                $params = ['bookingid' => $bookingid];
                break;
            case 'course':
            case 'courseanswers':
                $courseid = $scopeid;
                $wherepart = "WHERE c.id = :courseid";
                $params = ['courseid' => $courseid];
                break;
            default:
                throw new moodle_exception('Invalid scope for booking history table.');
        }

        $fields = "s1.*";
        $from = "(
            SELECT
                bh.id,
                c.id AS courseid,
                bh.bookingid,
                cm.id AS cmid,
                bh.optionid,
                bh.userid,
                c.fullname AS coursename,
                b.name AS instancename,
                bo.titleprefix,
                bo.text,
                u.firstname,
                u.lastname,
                u.email,
                bh.status,
                bh.usermodified,
                bh.timecreated,
                bh.json
            FROM {booking_history} bh
            LEFT JOIN {booking} b ON b.id = bh.bookingid
            LEFT JOIN {user} u ON u.id = bh.userid
            LEFT JOIN {booking_options} bo ON bo.id = bh.optionid
            LEFT JOIN {course} c ON c.id = b.course
            JOIN {course_modules} cm ON cm.instance = bh.bookingid
            JOIN {modules} m ON m.name = 'booking' AND m.id = cm.module
            $wherepart
            ORDER BY bh.id DESC
        ) s1";
        $where = "1=1";

        // A booking extension can limit the answers the current user may see (e.g. their team).
        // The history of an answer must never show more than the answer itself.
        $ba = new booking_answers();
        $scopeclass = $ba->return_class_for_scope($scope);
        $where .= $scopeclass->get_answers_restriction_sql('userid', $scopeid, $params);

        $table->set_sql($fields, $from, $where, $params);
        $table->define_cache('mod_booking', 'bookinghistorytable');
        // The table is reloaded via web service (paging, filters, lazy loading), which validates the
        // context of the table with require_login(). See booking_report_validation_context().
        $table->context = booking_report_validation_context($table->context);
        // The history is for the users who may see the booked users of the scope and have the capability
        // of the history. The login is validated in the context above, the access on every request.
        $table->declare_access_by_callback(
            [report2_access::class, 'scope_table_access_booking_history'],
            $scopeclass->get_users_table_access($scopeid)['args'],
            $table->context
        );
        $table->use_pages = true;

        $columns1 = [];
        $headers1 = [];
        if (in_array($scope, ['system', 'course', 'instance'])) {
            $columns1 = [
                'titleprefix',
                'text',
            ];
            $headers1 = [
                get_string('titleprefix', 'mod_booking'),
                get_string('bookingoption', 'mod_booking'),
            ];
        }

        $columns2 = [
            'firstname',
            'lastname',
            'email',
            'status',
            'usermodified',
            'timecreated',
            'json',
        ];

        $headers2 = [
            get_string('firstname'),
            get_string('lastname'),
            get_string('email'),
            get_string('status'),
            get_string('usermodified', 'mod_booking'),
            get_string('timecreated'),
            get_string('details', 'mod_booking'), // JSON.
        ];

        $columns = array_merge($columns1, $columns2);
        $headers = array_merge($headers1, $headers2);

        $table->define_columns($columns);
        $table->define_headers($headers);

        // Add filters.
        $statusfilter = new standardfilter('status', get_string('status'));
        $statusfilter->add_options(booking::get_array_of_possible_booking_history_statuses());
        $table->add_filter($statusfilter);

        $firstnamefilter = new standardfilter('firstname', get_string('firstname'));
        $table->add_filter($firstnamefilter);

        $lastnamefilter = new standardfilter('lastname', get_string('lastname'));
        $table->add_filter($lastnamefilter);

        // A "from - to" filter like the date filters of the other tables of the tracker
        // (see scope_base::add_date_filters()): the column is named twice, so both ends of the
        // period apply to it, and "within" is the only operation.
        $datepicker = new datepicker(
            'timecreated',
            get_string('timecreated', 'mod_booking'),
            'timecreated',
            get_string('timecreated', 'mod_booking')
        );
        $datepicker->add_options(
            'in between',
            '<',
            get_string('apply_filter', 'local_wunderbyte_table'),
            'now - 1 month',
            'now',
            ['within']
        );
        $table->add_filter($datepicker);
        $table->showfilterontop = true;

        $sortablecolumns1 = [];
        if (in_array($scope, ['system', 'course', 'instance'])) {
            $sortablecolumns1 = [
                'titleprefix' => get_string('titleprefix', 'mod_booking'),
                'text' => get_string('bookingoption', 'mod_booking'),
            ];
        }

        $sortablecolumns2 = [
            'firstname' => get_string('firstname'),
            'lastname' => get_string('lastname'),
            'email' => get_string('email'),
            'status' => get_string('status'),
            'timecreated' => get_string('timecreated', 'mod_booking'),
        ];
        $sortablecolumns = array_merge($sortablecolumns1, $sortablecolumns2);
        $table->define_sortablecolumns($sortablecolumns);
        $table->sort_default_column = 'timecreated';
        $table->sort_default_order = SORT_DESC;
        $table->showrowcountselect = true;

        // Activate sorting dropdown.
        $table->cardsort = true;

        $table->define_fulltextsearchcolumns([
            'firstname',
            'lastname',
            'email',
            'titleprefix',
            'text',
            'coursename',
            'instancename',
        ]);

        [$idstring, $tablecachehash, $html] = $table->lazyouthtml(100, true);
        return $html;
    }

    /**
     * Helper function to get the sent messages table (message_sent events) for the provided scope,
     * like the "Show messages" section on report.php.
     * The message_sent events are triggered with system context, so all scopes have to be
     * resolved via the objectid (which holds the optionid).
     *
     * @param string $scope can be system, course, instance, option or optiondate (incl. answers variants)
     * @param int $scopeid id matching the scope
     * @return ?string the rendered table, null if the scope is not supported
     */
    private function render_sentmessages_table(string $scope = 'system', int $scopeid = 0): ?string {
        global $DB;

        // The sent messages have a capability of their own, checked in addition to the access to the scope.
        if (!report2_access::can_view_sent_messages($scope, $scopeid)) {
            return null;
        }

        $optionid = 0;
        $extrawhere = '';
        $extraparams = [];
        switch ($scope) {
            case 'system':
            case 'systemanswers':
                break;
            case 'option':
                $optionid = $scopeid;
                break;
            case 'optiondate':
                $optionid = (int)$DB->get_field('booking_optiondates', 'optionid', ['id' => $scopeid]);
                break;
            case 'instance':
            case 'instanceanswers':
                $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($scopeid);
                $extrawhere = " AND objectid IN (
                    SELECT id FROM {booking_options} WHERE bookingid = :sentmsgbookingid) ";
                $extraparams['sentmsgbookingid'] = $bookingsettings->id ?? 0;
                break;
            case 'course':
            case 'courseanswers':
                $extrawhere = " AND objectid IN (
                    SELECT bo.id
                    FROM {booking_options} bo
                    JOIN {booking} b ON b.id = bo.bookingid
                    WHERE b.course = :sentmsgcourseid) ";
                $extraparams['sentmsgcourseid'] = $scopeid;
                break;
            default:
                return null;
        }

        // A booking extension can limit the answers the current user may see (e.g. their team).
        // Messages are restricted by their recipient, so no message to a user outside of the
        // team of a supervisor is shown.
        $ba = new booking_answers();
        $scopeclass = $ba->return_class_for_scope($scope);
        $extrawhere .= $scopeclass->get_answers_restriction_sql(
            'relateduserid',
            $scopeid,
            $extraparams
        );

        // Like on report.php, show the recipient (relateduserid) instead of the generic "user"
        // column, so it is unambiguous who each message was sent to (the sender is in the description).
        $messagecolumns = [
            'relateduserid' => get_string('messagerecipient', 'mod_booking'),
            'eventname' => get_string('eventname', 'core'),
            'description' => get_string('description', 'core'),
            'timecreated' => get_string('timecreated', 'core'),
        ];
        $eventslist = new eventslist(
            $optionid,
            ['\mod_booking\event\message_sent'],
            'messagescountlabel',
            $messagecolumns,
            0,
            $extrawhere,
            $extraparams,
            // The messages are for the users who may see the booked users of the scope and have the
            // capability of the sent messages.
            [
                'callback' => [report2_access::class, 'scope_table_access_sent_messages'],
                'args' => $scopeclass->get_users_table_access($scopeid)['args'],
            ]
        );

        return $eventslist->eventstable;
    }

    /**
     * Export for template.
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        return array_filter([
            'bookedusers' => $this->bookedusers ?? null,
            'waitinglist' => $this->waitinglist ?? null,
            'reservedusers' => $this->reservedusers ?? null,
            'userstonotify' => $this->userstonotify ?? null,
            'deletedusers' => $this->deletedusers ?? null,
            'bookinghistory' => $this->bookinghistory ?? null,
            'sentmessages' => $this->sentmessages ?? null,
            'optionstoconfirm' => $this->optionstoconfirm ?? null,
            'deputydisplay' => $this->deputydisplay ?? null,
            'previouslybooked' => $this->previouslybooked ?? null,
            'deputyselect' => $this->deputyselect ?? null,
            'labels' => array_values($this->labels) ?? null,
            'reduced' => $this->reduced ?? null,
        ]);
    }

    /**
     * Description for create_delete_button
     * @param string $labelkey
     * @param string $icon
     * @param string $formname
     * @param array $data
     * @param string $css
     * @return array
     */
    public static function create_action_button(
        string $labelkey,
        string $icon,
        string $formname,
        array $data,
        string $css = 'btn btn-primary btn-sm me-2'
    ): array {
        return [
            'label' => get_string($labelkey, 'mod_booking'),
            'class' => $css,
            'href' => '#',
            'iclass' => $icon,
            'formname' => $formname,
            'nomodal' => false,
            'id' => -1,
            'selectionmandatory' => true,
            'data' => $data,
        ];
    }

    /**
     * Function to create the "Toggle completion status" button.
     *
     * @param string $label custom button label, falls back to the default string
     * @return array
     *
     */
    public static function create_completion_button(string $label = ''): array {
        return [
            'iclass' => 'fa fa-check-square fa-fw',
            'label' => !empty($label) ? $label : get_string('confirmoptioncompletion', 'mod_booking'),
            'class' => 'btn btn-primary btn-sm me-2',
            'href' => '#',
            'methodname' => 'toggle_completion_booking_answers',
            'nomodal' => false,
            'selectionmandatory' => true,
            'id' => -1,
            'data' => [
                'id' => 'id',
                'titlestring' => 'confirmoptioncompletion',
                'bodystring' => 'confirmoptioncompletionbody',
                'submitbuttonstring' => 'apply',
                'component' => 'mod_booking',
            ],
        ];
    }

    /**
     * Function to create the "Enrol users in the course" button.
     *
     * Migrated from the old report.php bulk action subscribetocourse: enrols
     * the checked users manually into the course connected to the option.
     *
     * @return array
     *
     */
    public static function create_enrol_button(): array {
        return [
            'iclass' => 'fa fa-graduation-cap fa-fw',
            'label' => get_string('subscribetocourse', 'mod_booking'),
            'class' => 'btn btn-primary btn-sm me-2',
            'href' => '#',
            'methodname' => 'enrol_checked_booking_answers',
            'nomodal' => false,
            'selectionmandatory' => true,
            'id' => -1,
            'data' => [
                'id' => 'id',
                'titlestring' => 'subscribetocourse',
                'bodystring' => 'subscribetocoursebody',
                'submitbuttonstring' => 'apply',
                'component' => 'mod_booking',
            ],
        ];
    }

    /**
     * Function to create delete button.
     *
     * @return array
     *
     */
    public static function create_delete_button(): array {
        return [
            'iclass' => 'fa fa-trash fa-fw',
            'label' => get_string('bookingstrackerdelete', 'mod_booking'),
            'class' => 'btn btn-danger btn-sm me-2',
            'href' => '#',
            'methodname' => 'delete_checked_booking_answers',
            'nomodal' => false,
            'selectionmandatory' => true,
            'id' => -1,
            'data' => [
                'id' => 'id',
                'titlestring' => 'delete',
                'bodystring' => 'deletecheckedanswersbody',
                'submitbuttonstring' => 'delete',
                'component' => 'mod_booking',
            ],
        ];
    }

    /**
     * Function to create delete button.
     *
     * @return array
     *
     */
    public static function create_certificate_button(): array {
        global $USER;
        if (!get_config('booking', 'certificateon') || !has_capability('tool/certificate:manage', context_system::instance())) {
            return [];
        }
        return [
            'iclass' => 'fa fa-fw fa-certificate',
            'label' => get_string('bookingstrackertriggercertificate', 'mod_booking'),
            'class' => 'btn btn-primary btn-sm me-2',
            'href' => '#',
            'methodname' => 'trigger_certificate_booking_answers',
            'nomodal' => false,
            'selectionmandatory' => true,
            'id' => -1,
            'data' => [
                'id' => 'id',
                'titlestring' => 'issuecertificate',
                'bodystring' => 'issuecertificatebody',
                'submitbuttonstring' => 'apply',
                'component' => 'mod_booking',
            ],
        ];
    }

    /**
     * Return an array of the default labels of the tables.
     * @return array
     */
    public static function default_tables_labels(): array {
        return [
            'bookings' => get_string('bookings', 'mod_booking'),
            'waitinglist' => get_string('waitinglist', 'mod_booking'),
            'reservedusers' => get_string('reservedusers', 'mod_booking'),
            'userstonotify' => get_string('userstonotify', 'mod_booking'),
            'deletedbookings' => get_string('deletedbookings', 'mod_booking'),
            'bookinghistory' => get_string('bookinghistory', 'mod_booking'),
            'optionstoconfirm' => get_string('optionstoconfirm', 'mod_booking'),
            'previouslybooked' => get_string('previouslybooked', 'mod_booking'),
        ];
    }
}
