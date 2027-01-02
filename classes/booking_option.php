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
 * Managing a single booking option
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author 2014 David Bogner
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use cache_helper;
use coding_exception;
use completion_info;
use context_course;
use context_module;
use context_system;
use context;
use core\task\manager;
use dml_exception;
use Exception;
use html_writer;
use invalid_parameter_exception;
use local_entities\entitiesrelation_handler;
use mod_booking\local\autocreateoption;
use mod_booking\local\entities_compat;
use mod_booking\bo_availability\conditions\bookingpolicy;
use mod_booking\bo_availability\conditions\customform;
use mod_booking\bo_availability\conditions\slotbooking;
use mod_booking\local\waitinglist\waitinglist_sync_status;
use mod_booking\local\waitlist\db_waitlist_offer_repository;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\sync\enrolmentsync;
use mod_booking\event\booking_debug;
use mod_booking\event\booking_rulesexecutionfailed;
use mod_booking\event\bookinganswer_movedupfromwaitinglist;
use mod_booking\event\bookinganswer_removedfromwaitinglist;
use mod_booking\event\bookinganswer_presencechanged;
use mod_booking\event\bookinganswer_notesedited;
use mod_booking\event\bookinganswer_waitingforconfirmation;
use mod_booking\event\bookingoption_bookedviaautoenrol;
use mod_booking\local\calendar\calendar_helper;
use mod_booking\local\certificateclass;
use mod_booking\local\confirmationworkflow\confirmation;
use mod_booking\local\credits\user_credits;
use mod_booking\option\dates_handler;
use mod_booking\bo_actions\actions_info;
use mod_booking\bo_availability\bo_info;
use mod_booking\booking_rules\rules_info;
use mod_booking\option\fields\canceluntil;
use mod_booking\option\fields\certificate;
use mod_booking\option\fields\sharedplaces;
use mod_booking\option\fields\competencies;
use mod_booking\task\assign_competency;
use stdClass;
use moodle_url;
use mod_booking\booking_utils;
use mod_booking\calendar;
use mod_booking\teachers_handler;
use mod_booking\customfield\booking_handler;
use mod_booking\event\booking_afteractionsfailed;
use mod_booking\event\bookinganswer_cancelled;
use mod_booking\event\bookinganswer_slotbooked;
use mod_booking\event\bookinganswer_slotcancelled;
use mod_booking\event\bookingoption_freetobookagain;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\message_controller;
use mod_booking\option\fields\credits;
use mod_booking\option\fields\multiplebookings;
use mod_booking\option\fields_info;
use mod_booking\placeholders\placeholders_info;
use mod_booking\subbookings\subbookings_info;
use mod_booking\task\send_completion_mails;
use mod_booking\booking_answers\booking_answers;
use moodle_exception;
use Throwable;

use function get_config;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/calendar/lib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Class to managing a single booking option
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author 2014 David Bogner
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class booking_option {
    /** @var ?int $cmid course module id */
    public ?int $cmid = null;

    /** @var ?int id of the booking option in table booking_options */
    public ?int $id = null;

    /** @var ?int id of the booking option in table booking_options */
    public ?int $optionid = null;

    /** @var ?int id of the booking instance */
    public $bookingid = null;

    /** @var ?booking object  */
    public ?booking $booking = null;

    /** @var array of the users booked for this option key userid */
    public array $bookedusers = [];

    /** @var array of booked users visible to the current user (group members) */
    public array $bookedvisibleusers = [];

    /** @var array of users subscribeable to booking option if groups enabled, members of groups user has access to */
    public array $potentialusers = [];

    /** @var ?stdClass option config object */
    public ?stdClass $option = null;

    /** @var array booking option teachers defined in booking_teachers table */
    public array $teachers = [];

    /** @var ?int number of answers */
    public ?int $numberofanswers = null;

    /** @var array of all user objects (waitinglist and regular) - filtered */
    public array $users = [];

    /** @var array filter and other url params */
    public array $urlparams;

    /** @var string $times course start time - course end time or session times separated with a comma */
    public string $optiontimes = '';

    /** @var bool if I'm booked */
    public $iambooked = 0;

    /** @var bool if I'm on waiting list */
    public $onwaitinglist = 0;

    /** @var bool if I completed? */
    public $completed = 0;

    /** @var int user on waiting list */
    public int $waiting = 0;

    /** @var int booked users */
    public int $booked = 0;

    /** @var ?booking_option_settings $settings */
    public ?booking_option_settings $settings = null;

    /** @var string The conference link is open: the user is booked and the date runs or starts soon. */
    public const CONFERENCELINK_OPEN = 'open';

    /** @var string No conference link: the user is not booked (also waiting list, reservation, other slot). */
    public const CONFERENCELINK_NOTBOOKED = 'notbooked';

    /** @var string No conference link yet: the date starts later than CONFERENCELINK_MINUTESBEFORE from now. */
    public const CONFERENCELINK_NOTOPENYET = 'notopenyet';

    /** @var string No conference link anymore: the date is over. */
    public const CONFERENCELINK_OVER = 'over';

    /** @var string No conference link: the date of the link does not exist (anymore). */
    public const CONFERENCELINK_DATENOTFOUND = 'datenotfound';

    /** @var int Minutes before the start of a date from which on its conference link is open. */
    public const CONFERENCELINK_MINUTESBEFORE = 15;

    /** @var string Key in the json of a booking answer: 1 when booking made the course enrolment, 0 when it existed before. */
    public const JSONKEY_ENROLMENTBYBOOKING = 'enrolmentbybooking';

    /** @var ?int Seconds */
    public ?int $secondstostart = null;

    /** @var ?int Seconds passed since start */
    public ?int $secondspassed = null;

    /**
     * Booking options should always be created via singleton service.
     * The only usage of this constructor should therefore be in singleton service.
     *
     * @param int $cmid
     * @param int $optionid
     */
    public function __construct(int $cmid, int $optionid) {

        // An option is never built with the course module of another booking instance, also not by
        // code that does not go through the singleton service.
        singleton_service::require_option_of_cm($cmid, $optionid);

        $this->cmid = $cmid;

        $this->optionid = $optionid;
        $this->id = $optionid; // Store it in id AND in optionid.

        $this->settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $this->booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        if (empty($this->settings->id)) {
            $message = "ERROR: Option $optionid, cmid $cmid could not be created. Most probably, the option was deleted from DB.";
            if (get_config('booking', 'bookingdebugmode')) {
                global $USER;
                $event = booking_debug::create([
                    'objectid' => $optionid,
                    'context' => context_system::instance(),
                    'relateduserid' => $USER->id,
                    'other' => [
                        'message' => $message,
                    ],
                ]);
                $event->trigger();
            }

            debugging(
                $message,
                DEBUG_DEVELOPER
            );
            return;
        }

        $this->bookingid = $this->booking->id;

        // In the future, we will get rid of the stdClass - right now, it's still used very often.
        $this->option = $this->settings->return_settings_as_stdclass();

        // Get cached sessions from booking settings class.
        if (!empty($this->settings->sessions)) {
            foreach ($this->settings->sessions as $time) {
                $this->optiontimes .= $time->coursestarttime . " - " . $time->courseendtime . ",";
            }
            trim($this->optiontimes, ",");
        } else {
            $this->optiontimes = '';
        }
    }

    /**
     * Returns a booking_option object when optionid is passed along.
     * Saves db query when booking id is given as well, but uses already cached settings.
     *
     * @param int $optionid
     * @param ?int $bookingid booking id
     *
     * @return ?booking_option
     * @throws coding_exception
     * @throws dml_exception
     */
    public static function create_option_from_optionid(int $optionid, ?int $bookingid = null): ?booking_option {
        global $DB;

        if (empty($bookingid)) {
            if ($settings = singleton_service::get_instance_of_booking_option_settings($optionid)) {
                $bookingid = $settings->bookingid;
            } else {
                $bookingid = $DB->get_field('booking_options', 'bookingid', ['id' => $optionid]);
            }
        }

        // If we could not retrieve it, we have to return null.
        if (empty($bookingid)) {
            return null;
        }

        $cm = get_coursemodule_from_instance('booking', $bookingid);

        return singleton_service::get_instance_of_booking_option($cm->id, $optionid);
    }

    /**
     * Trigger the bookingoption_updated event with fieldname if given.
     *
     * @param context $context
     * @param int $optionid
     * @param int $userid
     * @param int $relateduserid
     * @param string $fieldname
     * @param array $detailedchanges
     *
     * @return void
     *
     */
    public static function trigger_updated_event(
        context $context,
        int $optionid,
        int $userid,
        int $relateduserid,
        string $fieldname = "",
        array $detailedchanges = []
    ) {

        $data = [
            'context' => $context,
            'objectid' => $optionid,
            'userid' => $userid,
            'relateduserid' => $relateduserid,
        ];
        if (!empty($detailedchanges)) {
            $data['other'] = ['changes' => $detailedchanges];
        } else if (!empty($fieldname)) {
            $data['other'] = [
                'changes' => [
                    (object)[
                        'fieldname' => $fieldname,
                    ],
                ],
            ];
        }
        $event = \mod_booking\event\bookingoption_updated::create($data);
        $event->trigger();
        booking::purge_eventlog_cache();
    }

    /**
     * This calculates number of users that can be booked to the connected booking option
     * Looks for max participant in the connected booking given the optionid
     *
     * @param int $optionid
     * @return int
     */
    public function calculate_how_many_can_book_to_other(int $optionid): int {
        global $DB;

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);

        if (isset($optionid) && $optionid > 0) {
            $alreadybooked = 0;

            $result = $DB->get_records_sql(
                'SELECT answers.userid FROM {booking_answers} answers
                    INNER JOIN {booking_answers} parent on parent.userid = answers.userid
                    WHERE answers.optionid = ? AND parent.optionid = ?',
                [$this->optionid, $optionid]
            );

            $alreadybooked = count($result);

            $keys = [];

            foreach ($result as $value) {
                $keys[] = $value->userid;
            }

            foreach ($this->get_all_users_on_waitinglist() as $user) {
                if (in_array($user->userid, $keys)) {
                    $user->bookedtootherbooking = 1;
                } else {
                    $user->bookedtootherbooking = 0;
                }
            }

            foreach ($this->get_all_users_booked() as $user) {
                if (in_array($user->userid, $keys)) {
                    $user->usersonlist = 1;
                } else {
                    $user->usersonlist = 0;
                }
            }

            $connectedbooking = $DB->get_record(
                "booking",
                ['conectedbooking' => $bookingsettings->id],
                'id',
                IGNORE_MULTIPLE
            );

            if ($connectedbooking) {
                $nolimits = $DB->get_records_sql(
                    "SELECT bo.*, b.text
                        FROM {booking_other} bo
                        LEFT JOIN {booking_options} b ON b.id = bo.optionid
                        WHERE b.bookingid = ?",
                    [$connectedbooking->id]
                );

                if (!$nolimits) {
                    $howmanynum = $this->option->howmanyusers;
                } else {
                    $howmany = $DB->get_record_sql(
                        "SELECT userslimit FROM {booking_other} WHERE optionid = ? AND otheroptionid = ?",
                        [$optionid, $this->optionid]
                    );

                    $howmanynum = 0;
                    if ($howmany) {
                        $howmanynum = $howmany->userslimit;
                    }
                }
            }

            if ($howmanynum == 0) {
                $howmanynum = 999999;
            }

            return (int) $howmanynum - (int) $alreadybooked;
        } else {
            return 0;
        }
    }

    /**
     *
     * {@inheritdoc}
     *
     * @see booking::apply_tags()
     */
    public function apply_tags() {
        $this->booking->apply_tags();
        $tags = new booking_tags($this->booking->cm->course);
        $this->option = $tags->option_replace($this->option);
    }

    /**
     * Get url params
     *
     * @return void
     *
     */
    public function get_url_params() {
        $bu = new booking_utils();
        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);
        $bookingsettings = $bookingsettings->return_settings_as_stdclass();
        $params = $bu->generate_params($bookingsettings, $this->option);
        $this->option->pollurl = $bu->get_body($params, 'pollurl', $params, true);
        $this->option->pollurlteachers = $bu->get_body($params, 'pollurlteachers', $params, true);
    }

    /**
     * Get teachers from booking_teachers if not set
     */
    public function get_teachers() {
        global $DB;
        if (empty($this->teachers)) {
            $this->teachers = $DB->get_records_sql(
                'SELECT DISTINCT t.userid, u.firstname, u.lastname, u.email, u.institution, t.sortorder
                            FROM {booking_teachers} t
                       LEFT JOIN {user} u ON t.userid = u.id
                           WHERE t.optionid = :optionid
                        ORDER BY ' . teachers_handler::get_order_sql('t', 'u'),
                ['optionid' => $this->optionid]
            );
        }
        return $this->teachers;
    }

    /**
     * Get all users (from booking answers object using singleton_service).
     *
     * @return array of objects
     * @throws dml_exception
     */
    public function get_all_users() {
        $bookinganswers = singleton_service::get_instance_of_booking_answers($this->settings);
        return $bookinganswers->get_users();
    }

    /**
     * Get all users on waitinglist as an array of objects.
     *
     * @return array users on waiting list as an array of objects
     */
    public function get_all_users_on_waitinglist(): array {
        $bookinganswers = singleton_service::get_instance_of_booking_answers($this->settings);
        return $bookinganswers->get_usersonwaitinglist();
    }

    /**
     * Get all users booked who booked (not on waiting list) as an array of objects
     *
     * @return array users who booked as an array of objects
     */
    public function get_all_users_booked() {
        $bookinganswers = singleton_service::get_instance_of_booking_answers($this->settings);
        return $bookinganswers->get_usersonlist();
    }

    /**
     * Central access rule for the booking option detail page (optionview.php).
     *
     * The same rule decides in optionview.php whether the page may be shown and in
     * bookingoptions_wbtable::col_text whether the title links to the page at all.
     *
     * @param int $optionid
     * @param int $userid user to check for, 0 means the current user
     * @return bool true if the user may see the detail page of this option
     */
    public static function can_view_option_details(int $optionid, int $userid = 0): bool {
        global $USER;

        // Site is configured to show booking details to everyone, even logged out users.
        if (get_config('booking', 'showbookingdetailstoall')) {
            return true;
        }

        if (!isloggedin() || isguestuser()) {
            return false;
        }

        if (empty($userid)) {
            $userid = (int)$USER->id;
        }

        // Users with an active booking (booked, waiting list or reserved) can always see
        // the details of their own booking, even without the view capability.
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (empty($settings->id)) {
            return false;
        }
        $bookinganswers = singleton_service::get_instance_of_booking_answers($settings);
        if ($bookinganswers->user_status($userid) <= MOD_BOOKING_STATUSPARAM_RESERVED) {
            return true;
        }

        // If booking is only possible on the details page, the page has to stay reachable.
        if (get_config('booking', 'bookonlyondetailspage')) {
            return true;
        }

        if (empty($settings->cmid)) {
            return false;
        }
        return has_capability('mod/booking:view', context_module::instance($settings->cmid), $userid);
    }

    /**
     * Whether a booking option may be shown to a user at all, see the hook restrict_options.
     *
     * This is the rule of the lists for a single option. Who has booked it (also waiting list and reservation) can
     * always see it. The other access rules, like {@see self::can_view_option_details()}, apply in addition.
     *
     * @param int $optionid
     * @param int $userid User who looks at the option, 0 for a visitor who is not logged in.
     * @return bool
     */
    public static function is_shown_to_user(int $optionid, int $userid): bool {
        global $DB;
        [$restriction, $params] = booking::get_options_restriction($userid);
        if ($restriction === '') {
            return true;
        }
        $sql = "SELECT 1 FROM {booking_options} WHERE id = :restrictedoptionid AND $restriction";
        if ($DB->record_exists_sql($sql, $params + ['restrictedoptionid' => $optionid])) {
            return true;
        }
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if ($userid <= 0 || empty($settings->id)) {
            return false;
        }
        $answers = singleton_service::get_instance_of_booking_answers($settings);
        return $answers->user_status($userid) <= MOD_BOOKING_STATUSPARAM_RESERVED;
    }

    /**
     * Stops when a booking option may not be shown to the current user, see {@see self::is_shown_to_user()}.
     *
     * @param int $optionid
     * @throws moodle_exception
     */
    public static function require_shown(int $optionid): void {
        global $USER;
        if (!self::is_shown_to_user($optionid, isguestuser() ? 0 : (int)$USER->id)) {
            throw new moodle_exception('optionnotshown', 'mod_booking');
        }
    }

    /**
     * Return if user can rate.
     *
     * @return bool
     */
    public function can_rate() {
        global $USER;

        $bookinganswers = booking_answers::get_instance_from_optionid($this->optionid);
        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);

        if ($bookingsettings->ratings == 0) {
            return false;
        }

        if ($bookingsettings->ratings == 1) {
            return true;
        }

        if ($bookingsettings->ratings == 2) {
            if (
                in_array(
                    $bookinganswers->user_status($USER->id),
                    [MOD_BOOKING_STATUSPARAM_BOOKED, MOD_BOOKING_STATUSPARAM_WAITINGLIST]
                )
            ) {
                return true;
            } else {
                return false;
            }
        }

        if ($bookingsettings->ratings == 3) {
            if ($bookinganswers->is_activity_completed($USER->id)) {
                return true;
            } else {
                return false;
            }
        }

        return false;
    }

    /**
     * Get option text depending on status of users booking.
     *
     * @param booking_answers $bookinganswers
     * @param ?int $userid optional userid
     * @return string
     */
    public function get_text_depending_on_status(booking_answers $bookinganswers, ?int $userid = null) {
        global $USER, $PAGE;

        // Notice: For performance reasons, we stopped supporting placeholders here!

        // With shortcodes & webservice we might not have a valid context object.
        booking_context_helper::fix_booking_page_context($PAGE, $this->cmid);
        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);

        $userid = $userid ?? $USER->id;

        // If there is no user, just return empty string.
        if (empty($userid)) {
            return '';
        }

        $text = "";

        if (
            in_array(
                $bookinganswers->user_status($userid),
                [MOD_BOOKING_STATUSPARAM_BOOKED, MOD_BOOKING_STATUSPARAM_WAITINGLIST]
            )
        ) {
            $ac = $bookinganswers->is_activity_completed($userid);
            if ($ac == 1) {
                if (!empty($this->settings->aftercompletedtext)) {
                    $text = $this->settings->aftercompletedtext;
                } else if (!empty($bookingsettings->aftercompletedtext)) {
                    $text = $bookingsettings->aftercompletedtext;
                }
            } else {
                if (!empty($this->settings->beforecompletedtext)) {
                    $text = $this->settings->beforecompletedtext;
                } else if (!empty($bookingsettings->beforecompletedtext)) {
                    $text = $bookingsettings->beforecompletedtext;
                }
            }
        } else {
            if (!empty($this->settings->beforebookedtext)) {
                $text = $this->settings->beforebookedtext;
            } else if (!empty($bookingsettings->beforebookedtext)) {
                $text = $bookingsettings->beforebookedtext;
            }
        }
        try {
            $text = placeholders_info::render_text($text, $this->settings->cmid, $this->settings->id, $userid);
        } catch (moodle_exception $e) {
            $text = $e->getMessage();
        }
        return format_text($text);
    }

    /**
     * Updates canbookusers and bookedusers does not check the status (booked or waitinglist)
     * Just gets the registered booking from database
     * Calculates the potential users (bookers able to book, but not yet booked)
     */
    public function update_booked_users() {
        global $CFG, $DB, $USER;

        $bookanyone = get_user_preferences('bookanyone', '0');

        if (empty($this->booking->canbookusers)) {
            $this->booking->get_canbook_userids();
        }

        $mainuserfields = \core_user\fields::for_name()->with_userpic()->get_sql('u')->selects;
        // The $mainuserfields variable already includes a comma in the beginning, so trim it first.
        $mainuserfields = trim($mainuserfields, ', ');

        $sql = "SELECT $mainuserfields, ba.id AS answerid, ba.optionid, ba.bookingid
                  FROM {booking_answers} ba, {user} u
                 WHERE ba.userid = u.id
                   AND u.deleted = 0
                   AND ba.optionid = :optionid
                   AND ba.waitinglist = 0
              ORDER BY ba.timemodified ASC, ba.id ASC";

        $params = ["optionid" => $this->optionid];

        // Note: mod/booking:choose may have been revoked after the user has booked: not count them as booked.
        $recordset = $DB->get_recordset_sql($sql, $params);
        $allanswers = [];
        foreach ($recordset as $record) {
            if (!isset($allanswers[$record->id])) {
                $allanswers[$record->id] = $record; // The $record->id is the u.id .
            }
        }
        $recordset->close();

        // If $bookanyone is true, we do not check for enrolment.
        $this->bookedusers = $bookanyone ? $allanswers : array_intersect_key($allanswers, $this->booking->canbookusers);

        // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
        // TODO: Offer users with according caps to delete excluded users from booking option.
        $this->numberofanswers = count($this->bookedusers);
        if (
            groups_get_activity_groupmode($this->booking->cm) == SEPARATEGROUPS &&
                 !has_capability(
                     'moodle/site:accessallgroups',
                     context_course::instance($this->booking->course->id)
                 )
        ) {
            $mygroups = groups_get_all_groups($this->booking->course->id, $USER->id);
            $mygroupids = array_keys($mygroups);
            [$insql, $inparams] = $DB->get_in_or_equal($mygroupids, SQL_PARAMS_NAMED, 'grp', true, -1);

            $sql = "SELECT $mainuserfields, ba.id AS answerid, ba.optionid, ba.bookingid
                      FROM {booking_answers} ba, {user} u, {groups_members} gm
                     WHERE ba.userid = u.id
                       AND u.deleted = 0
                       AND ba.optionid = :optionid
                       AND ba.waitinglist = 0
                       AND u.id = gm.userid
                       AND gm.groupid $insql
                  GROUP BY u.id
                  ORDER BY ba.timemodified ASC, ba.id ASC";
            $groupmembers = $DB->get_records_sql($sql, array_merge($params, $inparams));
            $this->bookedusers = array_intersect_key($groupmembers, $this->booking->canbookusers);
            $this->bookedvisibleusers = $this->bookedusers;
        } else {
            $this->bookedvisibleusers = $allanswers;
        }
        $this->potentialusers = array_diff_key($this->booking->canbookusers, $this->bookedvisibleusers);
        $this->sort_answers();
    }

    /**
     * Add booked/waitinglist info to each userobject of users.
     */
    public function sort_answers() {

        $maxoverbooking = $this->option->maxoverbooking ?? 0;

        if (!empty($this->bookedusers) && null != $this->option) {
            foreach ($this->bookedusers as $rank => $userobject) {
                $userobject->bookingcmid = $this->cmid;
                if (!$this->option->limitanswers) {
                    $userobject->booked = 'booked';
                }
                // Rank starts at 0 so add + 1 to corespond to max answer settings.
                if (
                    $this->option->maxanswers < ($rank + 1) &&
                         $rank + 1 <= ($this->option->maxanswers + $maxoverbooking)
                ) {
                    $userobject->booked = 'waitinglist';
                } else if ($rank + 1 <= $this->option->maxanswers) {
                    $userobject->booked = 'booked';
                }
            }
        }
    }

    /**
     * Mass delete all users with activity completion.
     *
     * @return array
     * @throws dml_exception
     */
    public function delete_responses_activitycompletion() {
        global $DB;

        $booking = singleton_service::get_instance_of_booking_by_bookingid($this->bookingid);

        $todelete = [];
        $options = $booking->get_all_options();
        foreach ($options as $option) {
            $answers = booking_answers::get_instance_from_optionid($option->id);
            $answersusers = $answers->get_users();
            if (!empty($answersusers)) {
                foreach ($answersusers as $user) {
                    if ((int)$user->completed === 1) {
                        $todelete[] = $user->id;
                    }
                }
            }
        }

        $results = [];
        foreach ($todelete as $userid) {
            $results[$userid] = $this->user_delete_response($userid, false, false, true, true);
        }

        return $results;
    }

    /**
     * Mass delete all responses
     *
     * @param array $users array of users
     * @return array
     */
    public function delete_responses($users = []) {
        $results = [];
        if (!is_array($users) || empty($users)) {
            return $results;
        }
        foreach ($users as $userid) {
            $results[$userid] = $this->user_delete_response($userid, false, false, true, true);
        }
        return $results;
    }

    /**
     * Deletes a single booking of a user if user cancels the booking, sends mail to bookingmanager.
     * If there is a limit book other user and send mail to the user.
     *
     * @param int $userid
     * @param bool $cancelreservation
     * @param bool $bookingoptioncancel indicates if the function was called
     *     after the whole booking option was cancelled, false by default
     * @param bool $syncwaitinglist set this to false, if you do not want to sync_waiting_list here (avoid recursions)
     * @param bool $deleteall set this to true if you want to delete a complete answers too
     * @param bool $openruleexecution saves a timestamp as a flag in the record that there might still be a...
     * Corresponding rule not executed (because this was triggered by a service provider and rules had no time to be executed yet)
     * @param bool $suppresscancelledevent set this to true if the caller triggers its own
     *     bookinganswer_cancelled event for this deletion (e.g. sync_waiting_list trimming the
     *     waiting list adds an extrainfo payload), so the user does not get the event twice
     * @param int $onlybaid restrict the deletion to this ONE booking_answers row. A user can hold
     *     several active answers on one slot option (book again); cancelling one of them (e.g.
     *     releasing its last slot) must not delete the others. 0 (default) keeps the historic
     *     behaviour of deleting every active answer of the user on this option.
     * @return bool true if booking was deleted successfully, otherwise false
     */
    public function user_delete_response(
        $userid,
        $cancelreservation = false,
        $bookingoptioncancel = false,
        $syncwaitinglist = true,
        $deleteall = false,
        $openruleexecution = false,
        $suppresscancelledevent = false,
        int $onlybaid = 0
    ) {
        global $USER, $DB;

        // The buyer of a bundle who manages its bookings cancels them with the own booking, all or none.
        if (
            !$cancelreservation
            && !$DB->is_transaction_started()
            && enrollink::user_manages_bundle((int)$userid, (int)$this->optionid)
        ) {
            $transaction = $DB->start_delegated_transaction();
            try {
                $result = $this->user_delete_response(
                    $userid,
                    $cancelreservation,
                    $bookingoptioncancel,
                    $syncwaitinglist,
                    $deleteall,
                    $openruleexecution,
                    $suppresscancelledevent,
                    $onlybaid
                );
                $transaction->allow_commit();
                return $result;
            } catch (\Throwable $e) {
                self::purge_cache_for_answers($this->optionid);
                $transaction->rollback($e);
            }
        }

        $optionsettings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);
        $ba = singleton_service::get_instance_of_booking_answers($optionsettings);

        // We need to check if we were, before deleting, fully booked.
        if ($ba->is_fully_booked()) {
            $fullybooked = true;
        } else {
            $fullybooked = false;
        }

        // Delete all booked options including completed.
        $conditions = ['userid' => $userid, 'optionid' => $this->optionid];
        if ($deleteall === false) {
            // Delete only incompleted booked options.
            $conditions['completed'] = 0;
        }
        if (!empty($onlybaid)) {
            // Scope the cancellation to one answer row - see the $onlybaid parameter doc.
            $conditions['id'] = $onlybaid;
        }
        $results = $DB->get_records('booking_answers', $conditions);

        if (count($results) == 0) {
            return false;
        }

        $deletedbookinganswer = false;
        $deletedbaid = 0;
        $deletedbaids = [];

        if ($cancelreservation) {
            $ba = singleton_service::get_instance_of_booking_answers($optionsettings);
            // All answers, fetch for user.

            // Make sure to log this operation into the booking_history table.
            // self::booking_history_insert($result->waitinglist, $result->id, $result->optionid, $result->booking, $userid);.
            $reservedconditions = [
                'userid' => $userid,
                'optionid' => $this->optionid,
                'completed' => 0,
                'waitinglist' => MOD_BOOKING_STATUSPARAM_RESERVED,
            ];
            $reservedanswers = $DB->get_records('booking_answers', $reservedconditions);
            // The payment of a removed reservation can still be confirmed (e.g. an open payment session after the
            // cart expired): keep the values the user entered for it, so that booking gets them.
            foreach ($reservedanswers as $reservedanswer) {
                customform::keep_values_of_removed_reservation($reservedanswer);
            }
            $DB->delete_records('booking_answers', $reservedconditions);
            // Only a removed reservation gives back what it took: the answers it demoted to previously booked
            // (book again). Without a removed reservation (e.g. cart cleanup after checkout) nothing is reactivated.
            $demotedanswerids = [];
            $legacyreservation = false;
            foreach ($reservedanswers as $reservedanswer) {
                $ids = self::get_data_from_json($reservedanswer, 'demotedanswerids');
                if (is_array($ids)) {
                    $demotedanswerids = array_merge($demotedanswerids, $ids);
                } else {
                    $legacyreservation = true;
                }
            }
            if (!empty($demotedanswerids)) {
                $ba->reactivate_previouslybooked_answers((int) $userid, $demotedanswerids);
            } else if ($legacyreservation) {
                // Reservations written before the demoted answers were recorded keep the old behaviour.
                $ba->reactivate_latest_previouslybooked($userid);
            }
        } else {
            // Normally, we will have only one record which is not deleted or previously booked.
            // But we still fetch an array to make sure of it.
            // We skip all the records which are already deleted or previously booked.
            // And then we update the records with status param deleted which are not yet deleted or previously booked.
            foreach ($results as $result) {
                if (
                    !in_array($result->waitinglist, [MOD_BOOKING_STATUSPARAM_DELETED, MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED])
                ) {
                    $slotcancelother = self::build_slot_event_other_from_answer((object)$result, (int)$this->optionid);

                    $reactivatepreviouslybooked =
                        !$deletedbookinganswer
                        && !empty($optionsettings->jsonobject->multiplebookings ?? 0);

                    if ($ba->delete_answer_record($result, $openruleexecution, $reactivatepreviouslybooked)) {
                        $deletedbookinganswer = true;
                        // Remember the baid of the answer we just (soft-)deleted, so the
                        // on-cancel after-actions can address exactly this purchase.
                        $deletedbaid = (int)$result->id;
                        $deletedbaids[] = $deletedbaid;
                        // A slot booking paid with credits gets the credits of its slots back.
                        user_credits::refund_removed_slots((int)$result->id);
                    }

                    if (!empty($slotcancelother['bookedslots'])) {
                        $slotcancelevent = bookinganswer_slotcancelled::create([
                            'objectid' => (int)$result->id,
                            'context' => context_module::instance($this->cmid),
                            'userid' => $USER->id,
                            'relateduserid' => (int)$result->userid,
                            'other' => $slotcancelother,
                        ]);
                        $slotcancelevent->trigger();
                    }

                    // Also delete corresponding entries in booking_optiondates_answers table.
                    $DB->delete_records(
                        'booking_optiondates_answers',
                        ['userid' => $result->userid, 'optionid' => $result->optionid]
                    );
                    $ba = singleton_service::get_instance_of_booking_answers($optionsettings);
                    $answersusers = $ba->get_users();
                    $useranswer = $answersusers[$userid];
                    $status = self::status_bookinganswer_deleted($useranswer);
                    // Make sure to log this operation into the booking_history table.
                    self::booking_history_insert($status, $result->id, $result->optionid, $result->bookingid, $userid);
                }
            }

            // The bookings of the users of a bundle whose buyer manages them are cancelled with the booking of the buyer.
            foreach ($deletedbaids as $buyerbaid) {
                $bundle = enrollink::get_managed_bundle_of_answer($buyerbaid);
                if ($bundle === null) {
                    continue;
                }
                foreach (enrollink::get_member_answers($bundle) as $member) {
                    $this->user_delete_response(
                        (int)$member->userid,
                        false,
                        $bookingoptioncancel,
                        $syncwaitinglist,
                        $deleteall,
                        $openruleexecution,
                        $suppresscancelledevent,
                        (int)$member->id
                    );
                }
            }
        }

        // K7 "permanent until re-registration": once the person no longer waits on this option (no
        // waiting-list or reserved answer left), their waitlist locks - declined and expired alike -
        // have no function any more. Lift them, so a later re-join is a normal fresh start. Checked
        // against the DB because the answers singleton is stale here. A person who is still on the
        // list, e.g. when only a cart reservation was unloaded, keeps the lock.
        if (
            !$DB->record_exists_select(
                'booking_answers',
                'optionid = :optionid AND userid = :userid AND waitinglist IN (:waitinglist, :reserved)',
                [
                    'optionid' => $this->optionid,
                    'userid' => $userid,
                    'waitinglist' => MOD_BOOKING_STATUSPARAM_WAITINGLIST,
                    'reserved' => MOD_BOOKING_STATUSPARAM_RESERVED,
                ]
            )
        ) {
            \mod_booking\event\observer\answer_removed_waitlist_adapter::skip((int) $this->optionid, (int) $userid);
            (new db_waitlist_offer_repository())->lift_locks((int) $this->optionid, (int) $userid);
        }

        // Purge caches BEFORE sync_waiting_list.
        self::purge_cache_for_answers($this->optionid);

        // If the whole option was cancelled, there is no need to sync anymore.
        if ($syncwaitinglist && !$bookingoptioncancel) {
            // Sync the waiting list and send status change mails.
            $this->sync_waiting_list();
        }

        // We also have to trigger unenrolement of corresponding subbookings - but only when the booking is
        // cancelled. Removing a reservation (cart item) deletes no booked answer: the reserved subbookings
        // are removed from the cart on their own. The clean-up of the cart also runs after the checkout,
        // and it deleted the subbookings the user had just paid for, while the booking itself stayed.
        if (!$cancelreservation) {
            $subbookings = subbookings_info::return_array_of_subbookings($this->optionid);

            foreach ($subbookings as $subbooking) {
                // We delete this subbooking option.
                subbookings_info::save_response($subbooking->area, $subbooking->itemid, MOD_BOOKING_STATUSPARAM_DELETED, $userid);
            }
        }

        if ($cancelreservation) {
            return true;
        }

        if ($userid == $USER->id) {
            $user = $USER;
        } else {
            $user = $DB->get_record('user', ['id' => $userid]);
        }

        /* NOTE FOR THE FUTURE: Currently we have no rule condition to select affected users of an event.
        In the future, we need to figure out a way, so we can react to this event
        (when a user gets cancelled or cancels by himself) and send mails by rules.
        BUT: We do not want to send mails twice if a booking option gets cancelled. */

        // Log cancellation of user. Skipped when the caller fires its own richer
        // bookinganswer_cancelled event for this deletion - a duplicate event would
        // make every rule listening to it (e.g. cancellation mails) run twice.
        if (!$suppresscancelledevent) {
            $event = bookinganswer_cancelled::create([
                'objectid' => $this->optionid,
                'context' => context_module::instance($this->cmid),
                'userid' => $USER->id, // The user who did cancel.
                'relateduserid' => $userid, // Affected user - the user who was cancelled.
            ]);
            $event->trigger(); // This will trigger the observer function and delete calendar events.
        }
        $this->unenrol_user($user->id);

        // Fire after-actions flagged to run on cancellation, but ONLY on a genuine
        // delete (a booked answer transitioned to the deleted state). Reservation
        // cancels return earlier and never reach this point.
        if ($deletedbookinganswer) {
            actions_info::apply_actions($optionsettings, $userid, 'cancel', $deletedbaid);
        }

        // We only send messages for booking answers for individual cancellations!
        // If a whole booking option was cancelled, we can use the new global booking rules...
        // ...and react to the event bookingoption_cancelled instead.
        // Removals by the course enrolment sync send no cancellation mail either, the booking rules still run.
        if (!$bookingoptioncancel && !enrolmentsync::$insync) {
            if ($userid == $USER->id) {
                // Participant cancelled the booking herself.
                $msgparam = MOD_BOOKING_MSGPARAM_CANCELLED_BY_PARTICIPANT;

                // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
                // TODO: Trigger event.
            } else {
                // An admin user cancelled the booking.
                $msgparam = MOD_BOOKING_MSGPARAM_CANCELLED_BY_TEACHER_OR_SYSTEM;
            }

            // Before sending an e-mail, we make sure that caches are purged.
            self::purge_cache_for_answers($this->optionid);

            // Let's send the cancel e-mails by using adhoc tasks.
            $messagecontroller = new message_controller(
                MOD_BOOKING_MSGCONTRPARAM_QUEUE_ADHOC,
                $msgparam,
                $this->cmid,
                $this->optionid,
                $userid,
                $this->bookingid
            );
            $messagecontroller->send_or_queue();
        }

        // Remove activity completion.
        $course = $DB->get_record('course', ['id' => $bookingsettings->course]);
        $completion = new completion_info($course);

        $countcompleted = $DB->count_records(
            'booking_answers',
            ['bookingid' => $bookingsettings->id, 'userid' => $user->id, 'completed' => '1']
        );

        if ($completion->is_enabled($this->booking->cm) && $bookingsettings->enablecompletion < $countcompleted) {
            $completion->update_state($this->booking->cm, COMPLETION_INCOMPLETE, $userid);
        }

        self::check_if_free_to_book_again($optionsettings, $user->id, $fullybooked);

        return true;
    }

    /**
     * Type 4 (waitlistrecycling=3): removes a user from the waiting list after their waiting list
     * offer expired.
     *
     * Deliberately not user_delete_response(): that treats the removal as a cancellation - it fires
     * bookinganswer_cancelled, queues the legacy cancellation mails, runs the "cancel" after-actions
     * and touches enrolment and completion, none of which applies to someone who never got a seat.
     * bookinganswer_removedfromwaitinglist is fired instead, so booking rules can notify the user.
     *
     * An item already reserved in the user's shopping cart is removed as well (hard expiry, K4):
     * unloading it deletes the reserved answer via service_provider::unload_cartitem(), which keeps
     * the cart and the booking answers in sync.
     *
     * @param int $userid
     * @return bool true if the user was on the waiting list or had a reservation, false otherwise
     */
    public function remove_from_waitinglist_after_offer_expiry(int $userid): bool {
        global $DB, $USER;

        $removed = false;

        if (
            class_exists('local_shopping_cart\shopping_cart')
            && $DB->record_exists('booking_answers', [
                'optionid' => $this->optionid,
                'userid' => $userid,
                'waitinglist' => MOD_BOOKING_STATUSPARAM_RESERVED,
            ])
        ) {
            \local_shopping_cart\shopping_cart::delete_item_from_cart('mod_booking', 'option', $this->optionid, $userid);
            $removed = true;
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
        $ba = singleton_service::get_instance_of_booking_answers($settings);
        $answers = $DB->get_records('booking_answers', [
            'optionid' => $this->optionid,
            'userid' => $userid,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_WAITINGLIST,
        ]);
        foreach ($answers as $answer) {
            if ($ba->delete_answer_record($answer)) {
                self::booking_history_insert(
                    MOD_BOOKING_STATUSPARAM_WAITINGLIST_DELETED,
                    $answer->id,
                    $answer->optionid,
                    $answer->bookingid,
                    $userid
                );
                $removed = true;
            }
        }

        if (!$removed) {
            return false;
        }

        self::purge_cache_for_answers($this->optionid);

        $event = bookinganswer_removedfromwaitinglist::create([
            'objectid' => $this->optionid,
            'context' => context_module::instance($this->cmid),
            'userid' => $USER->id,
            'relateduserid' => $userid,
        ]);
        $event->trigger();

        return true;
    }

    /**
     * Unsubscribes given users from this booking option and subscribes them to the newoption
     *
     * @param int $newoption
     * @param array $userids of numbers
     * @return stdClass transferred->success = true/false, transferred->no[] errored users,
     *         $transferred->yes transferred users
     */
    public function transfer_users_to_otheroption(int $newoption, array $userids) {
        global $CFG, $DB;
        $transferred = new stdClass();
        $transferred->yes = []; // Successfully transferred users.
        $transferred->no = []; // Errored users.
        $transferred->success = false;
        // Resolve the target option's own course module id, so transfers into a different
        // booking instance (different cmid) work as well.
        $targetsettings = singleton_service::get_instance_of_booking_option_settings($newoption);
        $targetcmid = (int) ($targetsettings->cmid ?? $this->cmid);
        $otheroption = singleton_service::get_instance_of_booking_option($targetcmid, $newoption);
        if (
            !empty($userids) && (has_capability('mod/booking:subscribeusers', $this->booking->get_context()) ||
                booking_check_if_teacher($otheroption->option))
        ) {
            $transferred->success = true;
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, "limit_");

            // This only works in Moodle 3.11 and later.
            $mainuserfields = \core_user\fields::for_name()->get_sql('u')->selects;
            $mainuserfields = trim($mainuserfields, ', ');

            $sql = 'SELECT ba.userid AS id,
                ba.timecreated,
                ' . $mainuserfields . ', ' .
                     $DB->sql_fullname('u.firstname', 'u.lastname') . ' AS fullname
                FROM {booking_answers} ba
                LEFT JOIN {user} u ON ba.userid = u.id
                WHERE ' . 'ba.userid ' . $insql . '
                AND ba.optionid = ' . $this->optionid . '
                ORDER BY ba.timecreated ASC';
            $users = $DB->get_records_sql($sql, $inparams);
            foreach ($users as $user) {
                if ($otheroption->user_submit_response($user, 0, 1, 0, MOD_BOOKING_VERIFIED)) {
                    $transferred->yes[] = $user;
                } else {
                    $transferred->no[] = $user;
                    $transferred->success = false;
                }
            }
        }
        if (!empty($transferred->yes)) {
            foreach ($transferred->yes as $user) {
                if (is_object($user) && isset($user->id)) {
                    $userid = (int)$user->id;
                    $this->user_delete_response($userid);
                } else {
                    // Should never happen.
                    throw new moodle_exception('Unexpected data structure in transferred users.');
                }
            }
        }

        return $transferred;
    }

    /**
     * Human readable label for a booking option type.
     *
     * @param int $type One of the MOD_BOOKING_OPTIONTYPE_* constants.
     * @return string
     */
    public static function get_optiontype_label(int $type): string {
        switch ($type) {
            case MOD_BOOKING_OPTIONTYPE_SELFLEARNINGCOURSE:
                return get_string('selflearningcourse', 'mod_booking');
            case MOD_BOOKING_OPTIONTYPE_SLOTBOOKING:
                return get_string('optiontype_slotbooking', 'mod_booking');
            default:
                return get_string('transferoptiontypedefault', 'mod_booking');
        }
    }

    /**
     * Build the list of warnings for transferring the given users from a source to a target option.
     *
     * A warning is added when: the target option is of a different type; at least one of the
     * selected users filled out a custom form on the source option (data would be lost); or the
     * target option has a different price for at least one of the selected users.
     *
     * @param int $sourceoptionid
     * @param int $targetoptionid
     * @param array $userids
     * @return array<string> List of human readable warning strings (empty if none).
     */
    public static function get_transfer_warnings(int $sourceoptionid, int $targetoptionid, array $userids): array {
        global $DB;

        $warnings = [];

        if (empty($targetoptionid) || $targetoptionid === $sourceoptionid) {
            return $warnings;
        }

        $sourcesettings = singleton_service::get_instance_of_booking_option_settings($sourceoptionid);
        $targetsettings = singleton_service::get_instance_of_booking_option_settings($targetoptionid);

        // 1. Type mismatch.
        $sourcetype = (int) ($sourcesettings->type ?? MOD_BOOKING_OPTIONTYPE_DEFAULT);
        $targettype = (int) ($targetsettings->type ?? MOD_BOOKING_OPTIONTYPE_DEFAULT);
        if ($sourcetype !== $targettype) {
            $warnings[] = get_string('transferwarningtype', 'mod_booking', (object) [
                'sourcetype' => self::get_optiontype_label($sourcetype),
                'targettype' => self::get_optiontype_label($targettype),
            ]);
        }

        // 2. Custom form data loss: any selected user with condition_customform data on the source answer.
        if (!empty($userids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $inparams['optionid'] = $sourceoptionid;
            $answers = $DB->get_fieldset_select(
                'booking_answers',
                'json',
                "optionid = :optionid AND userid $insql",
                $inparams
            );
            foreach ($answers as $json) {
                if (empty($json)) {
                    continue;
                }
                $decoded = json_decode($json);
                if (!empty($decoded->condition_customform)) {
                    $warnings[] = get_string('transferwarningcustomform', 'mod_booking');
                    break;
                }
            }
        }

        // 3. Price difference (aggregated: warn if any selected user's price would change).
        $pricediffers = false;
        $targetpricelabel = '';
        foreach ($userids as $userid) {
            $user = singleton_service::get_instance_of_user((int) $userid);
            $sourceprice = price::get_price('option', $sourceoptionid, $user);
            $targetprice = price::get_price('option', $targetoptionid, $user);

            $sourceval = isset($sourceprice['price']) ? (float) $sourceprice['price'] : null;
            $targetval = isset($targetprice['price']) ? (float) $targetprice['price'] : null;
            $sourcecur = $sourceprice['currency'] ?? '';
            $targetcur = $targetprice['currency'] ?? '';

            if ($sourceval !== $targetval || $sourcecur !== $targetcur) {
                $pricediffers = true;
                if ($targetval !== null) {
                    $targetpricelabel = trim($targetprice['price'] . ' ' . $targetcur);
                }
                break;
            }
        }
        if ($pricediffers) {
            $warnings[] = get_string('transferwarningprice', 'mod_booking', $targetpricelabel);
        }

        return $warnings;
    }

    /**
     * "Sync" users on waiting list, based on edited option - if has limit or not.
     * @param bool $syncshared
     * @param bool $optionupdated
     *
     * @return bool
     *
     */
    public function sync_waiting_list($syncshared = false, $optionupdated = false) {
        global $USER;

        $context = context_module::instance(($this->cmid));
        $settings = singleton_service::get_instance_of_booking_option_settings($this->optionid);

        $result = false;

        // Global/instance gates (turnoffwaitinglist, after-start switch, optionhasstarted).
        // The predicates live in waitinglist_sync_status so the diagnosis reports the exact
        // same gate that blocks here.
        if (waitinglist_sync_status::first_blocking_global_gate($settings) !== null) {
            // ... we return right away.
            return false;
        }

        // With the waiting list turned off globally, an option that books only after confirmation
        // still moves up the users whose booking was already confirmed - and does nothing else.
        $confirmedonly = waitinglist_sync_status::only_confirmed_users_move_up($settings);

        // Here, we check if we need to sync another option than the present one.
        // It's a feature of the sharedplaces functionality...
        // ... here we count booked places over multiple options.
        // One of these options can have priority. If so, we don't sync this option, but the other one.

        if ($result = sharedplaces::sync_sharedplaces_options($settings->id, true)) {
            return $result;
        }

        $ba = singleton_service::get_instance_of_booking_answers($settings);

        // If there is no waiting list, we do not do anything!
        if ($settings->limitanswers && !empty($settings->maxanswers)) {
            // 1. Update, enrol and inform users who have switched from the waiting list to status "booked".
            $usersonwaitinglist = array_replace([], $ba->get_usersonwaitinglist());
            $noofuserstobook =
                $settings->maxanswers
                - booking_answers::count_places($ba->get_usersonlist())
                - booking_answers::count_places($ba->get_usersreserved());

            // We want to enrol people who have been waiting longer first. Tie-break on the
            // answer id (ascending), mirroring select_student_in_bo.php's SQL sort - a bare
            // "< ? -1 : 1" comparator lies about equal elements (returns 1 instead of 0),
            // which can reorder genuinely tied waiting-list entries (see O2 in
            // WAITLIST_REFACTOR_REQUIREMENTS_2026-08-04.md).
            usort(
                $usersonwaitinglist,
                fn($a, $b) => ($a->timemodified <=> $b->timemodified) ?: ($a->baid <=> $b->baid)
            );
            if ($noofuserstobook > 0 && !empty($ba->get_usersonwaitinglist())) {
                // We delete the booking answers cache - because settings (limits, etc.) could be changed!
                self::purge_cache_for_answers($this->optionid);

                // Hold the option's capacity lock ONCE for the whole promotion. This makes the batch
                // atomic against concurrent direct bookings and avoids re-acquiring the lock + re-reading
                // the DB per promoted user (the inner user_submit_response() calls run with $lockheld).
                // Refresh once here so the first promotion sees committed state; the deferbroadcastpurge
                // branch inside user_submit_response keeps it fresh for every following iteration. If the
                // lock can't be acquired we fall back to per-call locking ($lockheld stays false).
                $synclock = \core\lock\lock_config::get_lock_factory('mod_booking')
                    ->get_lock('bookingoption_capacity_' . (int) $this->optionid, 10);
                if ($synclock) {
                    self::refresh_answers_for_option((int) $this->optionid);
                }
                try {
                    while ($noofuserstobook > 0) {
                        $noofuserstobook--; // Decrement.
                        $currentanswer = array_shift($usersonwaitinglist);
                        if (empty($currentanswer->userid)) {
                            continue;
                        }

                        if (!empty($settings->waitforconfirmation)) {
                            // If we wait for confirmation, we do not book users from waiting list automatically.
                            $confirmationcount = confirmation::get_required_confirmation_count($settings->id);
                            $jsonobject = empty($currentanswer->json) ? (object)[] : json_decode($currentanswer->json);
                            $userconfirmationcount = $jsonobject->confirmationcount ?? 0;
                            // Without a workflow that requires confirmations, the count above is 0.
                            // A request that was never confirmed must not move up automatically,
                            // whatever triggered the sync (e.g. the manual deletion of another user).
                            if ($userconfirmationcount < max(1, $confirmationcount)) {
                                continue;
                            }
                        }

                        $user = singleton_service::get_instance_of_user($currentanswer->userid);

                        // If the booking option has a price, we don't sync waitinglist.
                        if (waitinglist_sync_status::paid_option_skips_user($settings, $user)) {
                            continue;
                        }

                        // The user_submit_response() call refreshes this option's answers cache itself, and
                        // enrol_user_coursestart() does not touch booking answers, so no explicit
                        // purge is needed around this call. We defer the system-wide broadcasts: the
                        // submit only refreshes this option per iteration and we broadcast once after
                        // the loop, instead of invalidating every user's caches per promoted user.
                        $result = $this->user_submit_response(
                            $user,
                            0,
                            0,
                            0,
                            MOD_BOOKING_VERIFIED,
                            deferbroadcastpurge: true,
                            lockheld: ($synclock !== false),
                        );
                        $this->enrol_user_coursestart($currentanswer->userid);

                        $messagecontroller = new message_controller(
                            MOD_BOOKING_MSGCONTRPARAM_QUEUE_ADHOC,
                            MOD_BOOKING_MSGPARAM_STATUS_CHANGED,
                            $this->cmid,
                            $this->optionid,
                            $currentanswer->userid,
                            $this->bookingid
                        );
                        $messagecontroller->send_or_queue();
                    }
                } finally {
                    // Release the batch-wide capacity lock once the whole waiting list is processed.
                    if ($synclock) {
                        $synclock->release();
                    }
                }
                // The promotions above deferred their broadcasts; issue a single one for the batch.
                self::broadcast_answer_caches();
            }
            if (!$syncshared) {
                sharedplaces::sync_sharedplaces_options($settings->id, false);
            }

            if (!$confirmedonly && waitinglist_sync_status::reduction_gate_open($optionupdated, $context)) {
                // 2. Update and inform users who have been put on the waiting list because of changed limits.
                $usersonlist = array_merge($ba->get_usersonlist(), $ba->get_usersreserved());
                // Same tie-break fix as phase 1 above (O2): compare by baid when tied instead
                // of silently reordering equal-timemodified entries.
                usort(
                    $usersonlist,
                    fn($a, $b) => ($a->timemodified <=> $b->timemodified) ?: ($a->baid <=> $b->baid)
                );
                // We delete the booking answers cache - because settings (limits, etc.) could be changed!
                self::purge_cache_for_answers($this->optionid);

                while (booking_answers::count_places($usersonlist) > $settings->maxanswers) {
                    $currentanswer = array_pop($usersonlist);

                    $user = singleton_service::get_instance_of_user($currentanswer->userid);

                    // If the booking option has a price, we don't sync waitinglist: the user
                    // keeps the booked seat. The answer must NOT be added to the local waiting
                    // list array either - the trim loop below pops from that array and would
                    // otherwise DELETE the paid user's booking through the back door.
                    if (waitinglist_sync_status::paid_option_skips_user($settings, $user)) {
                        continue;
                    }

                    array_push($usersonwaitinglist, $currentanswer);

                    // We delete the booking answers cache - because settings (limits, etc.) could be changed!
                    self::purge_cache_for_answers($this->optionid);

                    $this->user_submit_response($user, 0, 0, 0, MOD_BOOKING_VERIFIED);
                    $this->unenrol_user($currentanswer->userid);

                    // Before sending, we delete the booking answers cache again.
                    self::purge_cache_for_answers($this->optionid);
                    $messagecontroller = new message_controller(
                        MOD_BOOKING_MSGCONTRPARAM_QUEUE_ADHOC,
                        MOD_BOOKING_MSGPARAM_STATUS_CHANGED,
                        $this->cmid,
                        $this->optionid,
                        $currentanswer->userid,
                        $this->bookingid
                    );
                    $messagecontroller->send_or_queue();
                }

                // 3. If users drop out of the waiting list because of changed limits, delete and inform them.
                // Important: Keep in mind that maxoverbooking "-1" means unlimited waiting list.
                // So only if maxoverbooking (waiting list) is >= 0, this makes sense.
                while (
                    ((int) $settings->maxoverbooking) >= 0
                    && booking_answers::count_places($usersonwaitinglist) > (int) $settings->maxoverbooking
                ) {
                    $currentanswer = array_pop($usersonwaitinglist);
                    // The fourth param needs to be false here, so we do not run into a recursion.
                    // The generic cancelled event is suppressed because we trigger our own richer
                    // one (with extrainfo) right below - otherwise the user would get it twice.
                    $this->user_delete_response($currentanswer->userid, false, false, false, suppresscancelledevent: true);

                    $event = bookinganswer_cancelled::create([
                        'objectid' => $this->optionid,
                        'context' => $context,
                        'userid' => $USER->id, // The user who did cancel.
                        'relateduserid' => $currentanswer->userid, // Affected user - the user who was cancelled.
                        'other' => [
                            'extrainfo' => 'Answer deleted by sync_waiting_list.',
                        ],
                    ]);
                    $event->trigger();

                    // Before sending, we delete the booking answers cache!
                    self::purge_cache_for_answers($this->optionid);
                    $messagecontroller = new message_controller(
                        MOD_BOOKING_MSGCONTRPARAM_QUEUE_ADHOC,
                        MOD_BOOKING_MSGPARAM_CANCELLED_BY_TEACHER_OR_SYSTEM,
                        $this->cmid,
                        $this->optionid,
                        $currentanswer->userid,
                        $this->bookingid
                    );
                    $messagecontroller->send_or_queue();
                }
            }
        } else if (!$confirmedonly) {
            // If option was set to unlimited, we book all users that have been on the waiting list and inform them.
            foreach ($ba->get_usersonwaitinglist() as $currentanswer) {
                $user = singleton_service::get_instance_of_user($currentanswer->userid);

                // If the booking option has a price, we don't sync waitinglist.
                if (waitinglist_sync_status::paid_option_skips_user($settings, $user)) {
                    continue;
                }

                // We delete the booking answers cache - because settings (limits, etc.) could be changed!
                self::purge_cache_for_answers($this->optionid);

                $this->user_submit_response($user, 0, 0, 0, MOD_BOOKING_VERIFIED);
                $this->enrol_user_coursestart($currentanswer->userid);

                // Before sending, we delete the booking answers cache again.
                self::purge_cache_for_answers($this->optionid);
                $messagecontroller = new message_controller(
                    MOD_BOOKING_MSGCONTRPARAM_QUEUE_ADHOC,
                    MOD_BOOKING_MSGPARAM_STATUS_CHANGED,
                    $this->cmid,
                    $this->optionid,
                    $currentanswer->userid,
                    $this->bookingid
                );
                $messagecontroller->send_or_queue();
            }
        }
        // We need the return value only in a specific context.
        return $result;
    }

    /**
     * Enrol users only if either course has already started or booking option is set to immediately enrol users.
     *
     * @param int $userid
     * @throws \moodle_exception
     */
    public function enrol_user_coursestart($userid) {
        if (
            $this->option->enrolmentstatus == 2 ||
            ($this->option->enrolmentstatus < 2 && $this->option->coursestarttime < time())
        ) {
            // This is a new elective function. We only allow booking in the right order.
            if ($this->booking->is_elective()) {
                if (!elective::check_if_allowed_to_inscribe($this, $userid)) {
                    // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
                    /* mtrace("The user with the userid {$userid} has to finish courses of other booking options first."); */
                    return;
                }
            }
            $this->enrol_user($userid);
        }
    }

    /**
     * Subscribe a user to a booking option
     *
     * @param stdClass $user
     * @param int $frombookingid
     * @param int $subtractfromlimit this is used for transferring users from one option to
     *        another
     *        The number of bookings for the user has to be decreased by one, because, the user will
     *        be unsubscribed
     *        from the old booking option afterwards (which is not yet taken into account).
     * @param int $status 1 added to shopping cart, 2 for confirmation. See MOD_BOOKING_BO_SUBMIT_STATUS_*
     * @param int $verified 0 for unverified, 1 for pending and 2 for verified.
     * @param string $erlid the identifier of the enrollink, if given
     * @param int $timebooked the timestamp when the booking was made
     * @param bool $updateansweronimport if set to true, the function will update existing bookinganswer on imports.
     * @param int $syncruleid if given, this implicated that the user was enroled via a syncronisation rule with the given id.
     * @param bool $deferbroadcastpurge if true, only refresh this option's answers cache and skip the
     *                                  system-wide broadcast purges (caller must broadcast once afterwards).
     * @param bool $lockheld if true, the caller already holds this option's capacity lock (e.g.
     *                       sync_waiting_list promotes the whole waiting list under one lock), so we
     *                       skip the per-call lock acquire + DB refresh to avoid redundant lock churn
     *                       and one DB read per promoted user. Capacity stays correct because the
     *                       caller refreshes once before the loop and the $deferbroadcastpurge branch
     *                       below refreshes this option per iteration.
     * @param bool $skipuserlimitcheck if true, the maxperuser limit of the booking instance is not
     *                       enforced - eg. because an agent explicitly confirmed to exceed it on the
     *                       "book other users" page. The capacity of the option is still respected.
     * @return bool true if booking was possible, false if meanwhile the booking got full
     */
    public function user_submit_response(
        $user,
        $frombookingid = 0,
        $subtractfromlimit = 0,
        $status = MOD_BOOKING_BO_SUBMIT_STATUS_DEFAULT,
        $verified = MOD_BOOKING_UNVERIFIED,
        $erlid = "",
        $timebooked = 0,
        $updateansweronimport = false,
        int $syncruleid = 0,
        bool $deferbroadcastpurge = false,
        bool $lockheld = false,
        bool $skipuserlimitcheck = false,
    ) {

        global $DB, $USER;

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);

        // First check, we only accept verified submissions.
        // This function always needs to be called with the verified param.
        if (!$verified) {
            return false;
        }

        if (empty($this->option)) {
            return false;
        }

        // Serialize the capacity check + write per option with a real cross-process lock
        // (\core\lock -> MariaDB GET_LOCK here) to close the overbooking race when many users hit
        // the same option at once. The write is a plain insert/update (no enclosing transaction on
        // the concurrent web paths - direct bookit and the real-time payment gateways), so it is
        // committed before the lock releases and the next waiter's refresh sees it. The one path
        // that wraps delivery in a transaction (core bank-transfer gateway) is admin/cron-confirmed
        // and serial, so it carries no concurrent overbooking risk.
        // Refresh the answers from the DB inside the lock so the limit check sees committed state.
        // When the caller already holds the lock ($lockheld, e.g. sync_waiting_list promoting the
        // whole waiting list under one lock) we skip this per-call acquire + refresh to avoid the
        // redundant lock churn and one extra DB read per promoted user.
        $rwlock = null;
        if (!$lockheld) {
            $rwlock = \core\lock\lock_config::get_lock_factory('mod_booking')
                ->get_lock('bookingoption_capacity_' . (int) $this->optionid, 10);
            if (!$rwlock) {
                return false;
            }
            self::refresh_answers_for_option((int) $this->optionid);
        }
        try {
            bo_info::set_enrollink_context(!empty($erlid));
            $isavailable = self::option_allows_booking_for_user($this->optionid, $user->id);
            bo_info::set_enrollink_context(false);
            switch ($status) {
                case MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_FORCE:
                    $waitinglist = MOD_BOOKING_STATUSPARAM_BOOKED;
                    break;
                case MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_CONDITIONS_BLOCKING:
                    // Return if any condition is blocking.
                    if (!$isavailable) {
                        return false;
                    };
                    $waitinglist = MOD_BOOKING_STATUSPARAM_BOOKED;
                    break;
                default:
                    // We check if we can still book the user.
                    // False means, that it can't be booked.
                    // 0 means, that we can book right away
                    // 1 means, that there is only a place on the waiting list.
                    // With the second param, we check if overbooking is allowed.
                    $waitinglist = $this->check_if_limit(
                        $user->id,
                        $isavailable,
                        $status
                    );
            }

            // Under some circumstances, waitinglist can be false here.
            if ($waitinglist === false && $status != MOD_BOOKING_BO_SUBMIT_STATUS_CONFIRMATION) {
                // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
                /* echo "Couldn't subscribe user $user->id because of full waitinglist <br>";*/
                return false;
            }

            // For enrollink bookings, check_if_limit() only respects $isavailable when the option is full.
            // When slots are free it always returns BOOKED, bypassing hard-blocking conditions like selectusers.
            // If a real condition blocks (i.e. not just the book-it-button or price), we must enforce that here.
            // Conditions flagged for enrollink skip (dashboard flag or legacy enrollinkskipconditions) are already
            // excluded via exclude_conditions(), so they will not affect $isavailable and the booking proceeds.
            if (!empty($erlid) && !$isavailable) {
                return false;
            }

            switch ($status) {
                case MOD_BOOKING_BO_SUBMIT_STATUS_ADDED_TO_CART: // Means reserve.
                    $waitinglist = MOD_BOOKING_STATUSPARAM_RESERVED;
                    break;
                case MOD_BOOKING_BO_SUBMIT_STATUS_CONFIRMATION: // Means confirm on waitinglist.
                case MOD_BOOKING_BO_SUBMIT_STATUS_UN_CONFIRM: // Means unconfirm on waitinglist.
                    $waitinglist = MOD_BOOKING_STATUSPARAM_WAITINGLIST;
                    break;
                case MOD_BOOKING_BO_SUBMIT_STATUS_AUTOENROL:
                case MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_CONDITIONS_BLOCKING:
                case MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_NOOVERBOOKING:
                case MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_FORCE:
                    $waitinglist = MOD_BOOKING_STATUSPARAM_BOOKED;
                    break;
            }

            // Only if maxperuser is set, the part after the OR is executed.
            $underlimit = ($bookingsettings->maxperuser == 0);
            $underlimit = $underlimit ||
                (($this->booking->get_user_booking_count($user) - $subtractfromlimit) < $bookingsettings->maxperuser);
            if (!$underlimit && !$skipuserlimitcheck) {
                // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
                /* mtrace("Couldn't subscribe user $user->id because of maxperuser setting <br>"); */
                return false;
            }

            $bookinganswers = singleton_service::get_instance_of_booking_answers($this->settings);
            $answersusers = $bookinganswers->get_users();

            $currentanswerid = null;
            $timecreated = null;
            $demotedanswerids = [];

            // Handling of waitinglist.
            if (isset($answersusers[$user->id]) && ($currentanswer = $answersusers[$user->id])) {
                $currentanswerid = $currentanswer->baid;
                $timecreated = $currentanswer->timecreated;

                switch ($currentanswer->waitinglist) {
                    case MOD_BOOKING_STATUSPARAM_DELETED:
                        break;
                    case MOD_BOOKING_STATUSPARAM_BOOKED:
                        // Check if multiple bookings are enabled.
                        $ismultipbookingsoptionenable = self::get_value_of_json_by_key($this->id, 'multiplebookings');
                        // Slot booking lets a user buy several separate slots for the same option
                        // (up to its own max_slots_per_user), independently of the generic
                        // multiplebookings setting above. Without this, the branch below never
                        // resets $currentanswerid, so write_user_answer_to_db() UPDATES the user's
                        // existing (first) answer in place instead of inserting a new one for the
                        // additional slot - silently overwriting/losing the first slot's data.
                        $hasslotcapacity = !empty($this->settings->slotconfig)
                            && slot_availability::has_remaining_slot_capacity($this->id, $user->id);

                        // If we come from sync_waiting_list it might be possible that someone is moved from booked to waiting list.
                        // If we are already booked and multiple bookings is not enabled, we don't do anything.
                        if (
                            !$updateansweronimport
                            && $waitinglist == MOD_BOOKING_STATUSPARAM_BOOKED
                            && (
                            !$ismultipbookingsoptionenable
                            || $currentanswer->timemodified == $timebooked
                            )
                            && !$hasslotcapacity
                        ) {
                            return true;
                        }
                        // Else, we might move from booked to waitinglist, we just continue.

                        if ($hasslotcapacity) {
                            // Capacity-based additional slot purchase takes priority over (and is
                            // fully independent of) multiplebookings: it is always additive - never
                            // replacing/demoting the user's existing answer(s) - and must not be
                            // blocked by an unrelated, not-yet-due multiplebookings gate below.
                            $currentanswerid = null;
                        } else if ($ismultipbookingsoptionenable) {
                            // When the multiple booking option is enabled, we need to check if the
                            // book-again gate (fixed wait time, or the last booked slot having ended)
                            // is satisfied. If it is not yet due, we don't allow the user to book again.
                            if (!multiplebookings::book_again_due($this->id, $currentanswer)) {
                                return true;
                            }

                            // When the multiple booking option is enabled, we need to update the waitinglist column value
                            // of previously booked records from MOD_BOOKING_STATUSPARAM_BOOKED
                            // to MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED, and then insert a new record.
                            // A live booking (no explicit $timebooked) is always the newest one, even when it
                            // lands in the same second as the previous booking. Only an explicitly passed
                            // OLDER timestamp (import of historic data) is stored as PREVIOUSLYBOOKED itself.
                            // Comparing against time() with a strict "<" lost bookings on slow servers
                            // (GH-1550): the new answer was written as PREVIOUSLYBOOKED and the next booking
                            // then updated that row in place instead of inserting a new one.
                            $comparingtime = empty($timebooked) ? time() : $timebooked;
                            if (empty($timebooked) || $currentanswer->timebooked <= $comparingtime) {
                                $timecreated = $comparingtime;
                                // Remember the demoted answers, so removing a reservation from the cart can restore them.
                                $demotedanswerids = $DB->get_fieldset_select(
                                    'booking_answers',
                                    'id',
                                    'optionid = :optionid AND userid = :userid AND waitinglist = :booked',
                                    [
                                        'optionid' => $this->optionid,
                                        'userid' => $user->id,
                                        'booked' => MOD_BOOKING_STATUSPARAM_BOOKED,
                                    ]
                                );
                                self::change_booking_answer_waitinglist_status(
                                    MOD_BOOKING_STATUSPARAM_BOOKED,
                                    MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED,
                                    $user->id,
                                    $this->optionid
                                );
                            } else {
                                $waitinglist = MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED;
                            }

                            // If user is rebooking the option, we need to insert a new record.
                            // So to prevent any record update in booking_answerts table, we need to set record id to null.
                            $currentanswerid = null;
                        }
                        break;
                    case MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED:
                        // A previously booked answer is history and must never be updated in place.
                        // Always insert a fresh answer (GH-1550).
                        $currentanswerid = null;
                        $timecreated = null;
                        break;
                    case MOD_BOOKING_STATUSPARAM_RESERVED:
                        // If the old and the new value is reserved, we just return true, we don't need to do anything.
                        if ($waitinglist == MOD_BOOKING_STATUSPARAM_RESERVED) {
                            return true;
                        }
                        // Else, we might move from reserved to booked, we just continue.
                        break;
                    case MOD_BOOKING_STATUSPARAM_NOTIFYMELIST:
                        // If we are not yet booked and we need manual confirmation...
                        // ... We switch booking param to waitinglist.
                        if (!empty($this->settings->waitforconfirmation)) {
                            $waitinglist = MOD_BOOKING_STATUSPARAM_WAITINGLIST;
                        }
                        break;
                }
            }

            if (!empty($timebooked)) {
                $timecreated = $timebooked;
            }

            // Should users who want to book be parked in the waitinglist waiting for confirmation.
            if (
                $waitinglist === MOD_BOOKING_STATUSPARAM_BOOKED
                && (
                $status != MOD_BOOKING_BO_SUBMIT_STATUS_AUTOENROL
                && ($this->settings->waitforconfirmation == 1
                || ($this->settings->waitforconfirmation == 2 && !empty($bookinganswers->get_usersonwaitinglist())))
                )
                || (
                ($status === MOD_BOOKING_BO_SUBMIT_STATUS_AUTOENROL)
                && enrollink::enrolmentstatus_waitinglist($this->settings)
                )
            ) {
                $waitinglist = MOD_BOOKING_STATUSPARAM_WAITINGLIST;

                // When admin confirms a user user in waiting list, this condition will be met.
                if (!is_null($currentanswerid)) {
                    $waitinglist = MOD_BOOKING_STATUSPARAM_BOOKED;
                } else {
                    $event = bookinganswer_waitingforconfirmation::create([
                    'objectid' => $this->optionid,
                    'context' => context_module::instance($this->cmid),
                    'userid' => $USER->id, // The user triggered the action.
                    'relateduserid' => $user->id, // Affected user - the user who is waiting for confirmation.
                    ]);
                    $event->trigger(); // This will trigger the observer function.
                }
            } else if (
                // The option is full, so the user lands on the real waiting list. When the option
                // requires confirmation, such a user is waiting for confirmation just like a parked
                // user (sync_waiting_list never promotes unconfirmed users), so the same event has
                // to fire. Only for new answers: confirm/unconfirm rewrites of an existing answer
                // must not retrigger it. Autoenrol keeps its own confirmation flow via enrollink.
                $waitinglist === MOD_BOOKING_STATUSPARAM_WAITINGLIST
                && !empty($this->settings->waitforconfirmation)
                && is_null($currentanswerid)
                && !in_array(
                    $status,
                    [
                        MOD_BOOKING_BO_SUBMIT_STATUS_CONFIRMATION,
                        MOD_BOOKING_BO_SUBMIT_STATUS_UN_CONFIRM,
                        MOD_BOOKING_BO_SUBMIT_STATUS_AUTOENROL,
                    ],
                    true
                )
            ) {
                $event = bookinganswer_waitingforconfirmation::create([
                    'objectid' => $this->optionid,
                    'context' => context_module::instance($this->cmid),
                    'userid' => $USER->id, // The user triggered the action.
                    'relateduserid' => $user->id, // Affected user - the user who is waiting for confirmation.
                ]);
                $event->trigger(); // This will trigger the observer function.
            }

            // Use the waitinglist as status for booking history.
            if (
                $status === MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_CONDITIONS_BLOCKING
                || $status === MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_FORCE
                || $status === MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_NOOVERBOOKING
            ) {
                $historystatus = MOD_BOOKING_STATUSPARAM_BOOKOTHEROPTIONS;
            }

            // Check the current waiting list status of the answer.
            // If it is currently on the waiting list and the new status is booked,
            // trigger the moveupfromwaitinglist event.
            $answersonwaitinglist = $bookinganswers->get_usersonwaitinglist();
            if (!empty($answersonwaitinglist[$user->id]) && $waitinglist == MOD_BOOKING_STATUSPARAM_BOOKED) {
                $other = [];
                $other['baid'] = $answersonwaitinglist[$user->id]->baid ?? 0;
                $other['json'] = $answersonwaitinglist[$user->id]->json ?? '';
                $event = bookinganswer_movedupfromwaitinglist::create(
                    ['objectid' => $this->optionid,
                    'context' => context_module::instance($this->cmid),
                    'userid' => $USER->id,
                    'relateduserid' => $user->id,
                    'other' => $other,
                    ]
                );
                $event->trigger();
            }

            if (
                $waitinglist == MOD_BOOKING_STATUSPARAM_BOOKED
                && (
                    !empty($answersonwaitinglist[$user->id])
                    || !empty($bookinganswers->get_usersreserved()[$user->id])
                )
            ) {
                // Waitlist-progression refactoring (Phase 3): the person just completed their
                // booking from the waiting list - accept their open offer, if the new mechanism
                // has one for them. Must also cover the standard shopping_cart 2-step flow
                // (WAITINGLIST -> RESERVED -> BOOKED): by the time this final BOOKED write
                // happens, the candidate has already left the "usersonwaitinglist" bucket for
                // "usersreserved" - checking only the former silently left their
                // booking_waitlist_offers row stuck at "offered" forever, permanently
                // undercounting capacity_calculator::free_capacity() for this option (found
                // 2026-08-26 while rewriting booking_waitinglist_confirmation_test.php for the
                // new architecture).
                \mod_booking\event\observer\booking_accepted_waitlist_adapter::accept($this->optionid, $user->id);
            }

            $baid = self::write_user_answer_to_db(
                $this->booking->id,
                $frombookingid,
                $user->id,
                $this->optionid,
                $waitinglist,
                $currentanswerid,
                $timecreated,
                $status,
                $erlid,
                $historystatus ?? 0,
                $syncruleid,
                !empty($timebooked) ? $timebooked : null,
                $deferbroadcastpurge,
                array_map('intval', $demotedanswerids)
            );
        } finally {
            // Release the per-option capacity lock as soon as the answer is written and
            // committed. Everything below (enrolment, notifications, after-booking actions,
            // cache purge) does not affect capacity and runs unlocked. The next waiter
            // refreshes from the DB, so it sees this committed write regardless of the purge.
            // When $lockheld, the caller owns the lock and releases it after the whole batch.
            if ($rwlock) {
                $rwlock->release();
            }
        }

        if (
            $status === MOD_BOOKING_BO_SUBMIT_STATUS_AUTOENROL
            && $waitinglist === MOD_BOOKING_STATUSPARAM_BOOKED
        ) {
            global $DB;
            // Reinstanciate the enrollink class.
            // Check if the enrolment worked.
            // We need the erlid in the bookinganswer.
            if (empty($erlid)) {
                // Param $erlid might be empty if this is a booking confirmation. In this case, we fetch it from the answer.
                $bajson = $DB->get_field('booking_answers', 'json', ['id' => $baid]);
                $data = json_decode($bajson ?: '');
                if (!empty($data->erlid)) {
                    $erlid = $data->erlid;
                }
            }
            if (!empty($erlid)) {
                $enrollink = enrollink::get_instance($erlid);
                if ($enrollink->add_consumed_item($user->id)) {
                    $event = bookingoption_bookedviaautoenrol::create([
                        'objectid' => $this->optionid,
                        'context' => context_module::instance($this->cmid),
                        'userid' => $USER->id, // The user triggered the action.
                        'relateduserid' => $user->id, // Affected user - the user who is waiting for confirmation.
                    ]);
                    $event->trigger(); // This will trigger the observer function.
                }
            }
        }

        /* Manual unconfirm on waiting list should trigger the next WL task immediately.
        We keep this here (not in write_user_answer_to_db) to avoid retrigger loops
        from automatic UN_CONFIRM updates during task processing. */
        if ($status === MOD_BOOKING_BO_SUBMIT_STATUS_UN_CONFIRM) {
            \mod_booking\event\observer\unconfirm_waitlist_adapter::decline($this->optionid, $user->id);

            self::check_if_free_to_book_again($this->settings, $user->id, true);

            // Unconfirm only rewrites an existing waiting-list answer: the person does not land on
            // the waiting list anew, so the booking routine (waitinglist_booked event and its
            // rules, calendar, book actions, legacy mail) must not run again.
            return true;
        }

        // The answers cache was already invalidated by write_user_answer_to_db() above (which
        // honours $deferbroadcastpurge: option-scoped refresh during a bulk sync, full broadcast
        // otherwise). Nothing between that write and here mutates this option's booking answers -
        // the AUTOENROL branch only touches booking_enrollink_items and the UN_CONFIRM branch's
        // check_if_free_to_book_again() purges on its own - so we must not purge a second time
        // (that produced a redundant global broadcast on every single booking).

        // To avoid a problem with the payment process, we catch any error that might occur.
        try {
            $this->after_successful_booking_routine($user, $waitinglist, $timebooked, $baid);
            return true;
        } catch (Exception $e) {
            // We do not want this to fail if there was an exception.
            // So we still return true.

            $message = $e->getMessage();
            // Log cancellation of user.
            $event = booking_afteractionsfailed::create([
                'objectid' => $this->optionid,
                'context' => context_module::instance($this->cmid),
                'userid' => $USER->id, // The user triggered the action.
                'relateduserid' => $user->id, // Affected user - the user for whom the booking failed..
                'other' => [
                    'error' => $message,
                ],
            ]);
            $event->trigger(); // This will trigger the observer function.

            return true;
        }
    }

    /**
     * Handles the actual writing or updating. Returns ID.
     *
     * @param int $bookingid
     * @param int $frombookingid
     * @param int $userid
     * @param int $optionid
     * @param int $waitinglist
     * @param ?int $currentanswerid
     * @param ?int $timecreated
     * @param int $confirmwaitinglist
     * @param string $erlid
     * @param int $historystatus
     * @param int $syncruleid
     * @param ?int $timebooked explicit booking timestamp; when null, current time() is used.
     *                         Pass a value only for data imports or when shopping_cart provides
     *                         an exact payment timestamp. Without shopping_cart (agnostic mode)
     *                         the default null causes time() to be used, which equals the actual
     *                         moment of booking confirmation.
     * @param bool $deferbroadcastpurge if true, only refresh this option's answers cache and skip the
     *                                  system-wide broadcast purges of the derived caches (booked-user
     *                                  table, my-options table, session answers). The caller is then
     *                                  responsible for one broadcast_answer_caches() afterwards. Used by
     *                                  bulk operations (e.g. waiting-list promotion) so the global purge
     *                                  happens once for the batch instead of once per written answer.
     * @param array $demotedanswerids ids of the answers this answer demoted to previously booked (book again);
     *                                 stored on reservations, so removing them from the cart restores exactly these
     * @return int
     */
    public static function write_user_answer_to_db(
        int $bookingid,
        int $frombookingid,
        int $userid,
        int $optionid,
        int $waitinglist,
        ?int $currentanswerid = null,
        ?int $timecreated = null,
        int $confirmwaitinglist = 0,
        string $erlid = "",
        int $historystatus = 0,
        int $syncruleid = 0,
        ?int $timebooked = null,
        bool $deferbroadcastpurge = false,
        array $demotedanswerids = []
    ) {

        global $DB, $USER;
        $now = time();

        // For book with credits, we need to delete the cache.
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $newanswer = new stdClass();
        $newanswer->bookingid = $bookingid;
        $newanswer->frombookingid = $frombookingid;
        $newanswer->userid = $userid;
        $newanswer->optionid = $optionid;
        $newanswer->timemodified = $now;
        $newanswer->timecreated = $timecreated ?? $now;
        $newanswer->waitinglist = $waitinglist;
        $newanswer->pricecategory = singleton_service::get_pricecategory_for_user($USER) ?? '';

        // Store the real booking time in the bookinganswers table.
        // The real booking time is the moment when the user's booking process is finished.
        // To determine this moment, we can check the value of the waitinglist column
        // when it is set to MOD_BOOKING_STATUSPARAM_BOOKED.
        // We deliberately do NOT copy $timecreated here: for records that transitioned from
        // a notify/waiting-list status, $timecreated reflects the original record creation
        // time, NOT the actual booking time. $timebooked must always be the current moment
        // (or an explicit value provided by the caller, e.g. for imports or shopping_cart).
        if (
            in_array(
                $waitinglist,
                [
                    MOD_BOOKING_STATUSPARAM_BOOKED,
                    MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED,
                ]
            )
        ) {
            $newanswer->timebooked = $timebooked ?? $now;
        }

        // When a user submits a userform, we need to save this as well.
        customform::add_json_to_booking_answer($newanswer, $userid);

        // For slot-enabled options we persist selected slot metadata into booking_answers.
        // On updates, exclude the current answer from capacity checks to avoid self-collisions.
        slotbooking::add_json_to_booking_answer($newanswer, $userid, (int)($currentanswerid ?? 0));

        // When a user submits a userform, we need to save this as well.
        credits::add_json_to_booking_answer($newanswer, $userid);

        if ($waitinglist == MOD_BOOKING_STATUSPARAM_RESERVED) {
            // Always recorded on reservations (also empty), so a removal knows it is not a legacy reservation.
            self::add_data_to_json($newanswer, 'demotedanswerids', array_values($demotedanswerids));
        }

        if (
            !empty($settings->selflearningcourse)
            && empty($currentanswerid) // We don't override on checkout.
        ) {
            $now = time();
            $duration = $settings->duration ?? 0;
            $end = empty($duration) ? 0 : $now + $duration;
            self::add_data_to_json($newanswer, 'selflearningendofsubscription', $end);
        }

        $answer = null; // Exisitng answer.
        $ba = singleton_service::get_instance_of_booking_answers($settings);
        $users = $ba->get_usersonwaitinglist();
        if ($answer = $users[$userid] ?? false) {
            // Prepare value for the key (confirmationcount).
            $count = self::get_data_from_json($answer, 'confirmationcount');
            if (!empty($count) && is_numeric($count)) {
                $confirmationcount = $count;
                $confirmationcount++; // Increase confirmation count.
            } else {
                $confirmationcount = 1;
            }

            // Prepare value for the key (confirmwaitinglist_modifieduserid).
            $muid = self::get_data_from_json($answer, 'confirmwaitinglist_modifieduserid');
            if (is_array($muid)) {
                // If it is an array, we just add new suer to it.
                $modifieduserid = $muid;
                $modifieduserid[] = $USER->id;
            } else if (is_numeric($muid)) {
                // If it is a number we chnaged it to array of number and then we add new value.
                $modifieduserid = [(int) $muid];
                $modifieduserid[] = $USER->id;
            } else {
                $modifieduserid = [];
                $modifieduserid[] = $USER->id;
            }

            // Prepare value for the key (confirmwaitinglist_timemodified).
            $tm = self::get_data_from_json($answer, 'confirmwaitinglist_timemodified');
            if (is_array($tm)) {
                // If it is an array, we just add new time to it.
                $timemodified = $tm;
                $timemodified[] = time();
            } else if (is_numeric($tm)) {
                // If it is a number we chnaged it to array of number and then we add new value.
                $timemodified = [(int) $tm];
                $timemodified[] = time();
            } else {
                $timemodified = [];
                $timemodified[] = time();
            }
        } else {
            $confirmationcount = 1;
            $modifieduserid[] = $USER->id;
            $timemodified[] = time();
        }

        // Confirm/un-confirm writes only change the answer json. They must never bump
        // timemodified: it is the sort key of the waitinglist queue, so bumping it would
        // reorder the waitinglist on every confirmation (and, in exclusive mode, flatten
        // the whole queue via the un-confirm loop over all other waitinglist users).
        if (
            !empty($answer)
            && $waitinglist === MOD_BOOKING_STATUSPARAM_WAITINGLIST
            && in_array(
                $confirmwaitinglist,
                [MOD_BOOKING_BO_SUBMIT_STATUS_CONFIRMATION, MOD_BOOKING_BO_SUBMIT_STATUS_UN_CONFIRM],
                true
            )
        ) {
            $newanswer->timemodified = $answer->timemodified;
        }

        // The confirmation on the waitinglist is saved here.
        if (
            $confirmwaitinglist === MOD_BOOKING_BO_SUBMIT_STATUS_CONFIRMATION
            ||
            (
                !empty($answer)
                && $answer->waitinglist == MOD_BOOKING_STATUSPARAM_WAITINGLIST // Ensures we save keys on next confirmations.
                && $confirmwaitinglist == MOD_BOOKING_STATUSPARAM_BOOKED
                && $settings->waitforconfirmation > 0 // Ensures we dont save the keys when option has no confirmation
                // in the case an answer will be directly moves to booked from waiting list when a new free place is available.
            )
        ) {
            self::add_data_to_json($newanswer, 'confirmwaitinglist', 1);
            self::add_data_to_json($newanswer, 'confirmwaitinglist_modifieduserid', $modifieduserid);
            self::add_data_to_json($newanswer, 'confirmwaitinglist_timemodified', $timemodified);
            self::add_data_to_json($newanswer, 'confirmationcount', $confirmationcount);
        } else if ($confirmwaitinglist === MOD_BOOKING_BO_SUBMIT_STATUS_UN_CONFIRM) {
            // We only remove the key if we are still on waitinglist.
            self::remove_key_from_json($newanswer, 'confirmwaitinglist');
            self::remove_key_from_json($newanswer, 'confirmwaitinglist_modifieduserid');
            self::remove_key_from_json($newanswer, 'confirmwaitinglist_timemodified');
            self::remove_key_from_json($newanswer, 'confirmationcount');
        }
        if (!empty($erlid)) {
            self::add_data_to_json($newanswer, 'erlid', $erlid);
        }

        if (isset($currentanswerid)) {
            $newanswer->id = $currentanswerid;
            // Preserve existing syncruleid when the caller did not explicitly set one.
            if ($syncruleid === 0) {
                $existingsyncruleid = $DB->get_field('booking_answers', 'syncruleid', ['id' => $currentanswerid]);
                $newanswer->syncruleid = (int)($existingsyncruleid ?? 0);
            } else {
                $newanswer->syncruleid = $syncruleid;
            }
            if (!$DB->update_record('booking_answers', $newanswer)) {
                new moodle_exception("dmlwriteexception");
            }
        } else {
            // When we insert a record, we want timemodified to be the same as time created.
            // This is necessary if we import old bookings.
            // It should not ever else play any role.
            $newanswer->timemodified = $newanswer->timecreated;
            $newanswer->syncruleid = $syncruleid;

            if (!$newanswer->id = $DB->insert_record('booking_answers', $newanswer)) {
                new moodle_exception("dmlwriteexception");
            }
        }

        // Book with credits: the credits are taken only now that the booking is saved.
        user_credits::charge_answer($newanswer);

        $status = empty($historystatus) ? $newanswer->waitinglist : $historystatus;
        $addtionalinfos = [];
        // We log pricecategory also in the history as it may be changed when answer is updated.
        if (!empty($newanswer->pricecategory)) {
            $addtionalinfos['pricecategory'] = $newanswer->pricecategory;
        }
        self::booking_history_insert(
            $status,
            $newanswer->id,
            $newanswer->optionid,
            $newanswer->bookingid,
            $userid,
            $addtionalinfos
        );

        // After writing an answer, cache has to be invalidated. During a bulk operation
        // ($deferbroadcastpurge) only refresh this option's answers cache; the caller issues a
        // single broadcast_answer_caches() for the whole batch instead of one global purge per
        // written answer.
        if ($deferbroadcastpurge) {
            self::refresh_answers_for_option($optionid);
        } else {
            self::purge_cache_for_answers($optionid);
        }
        return $newanswer->id;
    }


    /**
     * Function to move user from reserved to booked status in DB.
     *
     * @param stdClass $user
     * @return bool
     */
    public function user_confirm_response(stdClass $user): bool {

        global $DB, $USER;

        $ba = singleton_service::get_instance_of_booking_answers($this->settings);

        // We have to get all the records of the user, there might be more than one.
        $currentanswers = null;
        foreach ($ba->get_answers() as $answer) {
            if (
                $answer->optionid == $this->settings->id
                    && $answer->userid == $user->id
                    && $answer->waitinglist == MOD_BOOKING_STATUSPARAM_RESERVED
            ) {
                $currentanswers[] = $answer;
            }
        }

        if (!$currentanswers) {
            return false;
        }

        $counter = 0;
        $baid = 0;
        foreach ($currentanswers as $currentanswer) {
            // This should never happen, but if we have more than one reservation, we just confirm the first and delete the rest.
            if ($counter > 0) {
                $DB->delete_records(
                    'booking_answers',
                    ['id' => $currentanswer->id, 'waitinglist' => MOD_BOOKING_STATUSPARAM_RESERVED]
                );
            } else {
                // When it's the first reserveration, we just confirm it.
                $currentanswer->timemodified = time();
                $currentanswer->waitinglist = MOD_BOOKING_STATUSPARAM_BOOKED;

                $baid = self::write_user_answer_to_db(
                    $this->settings->bookingid,
                    $currentanswer->frombookingid ?? 0,
                    $currentanswer->userid,
                    $currentanswer->optionid,
                    $currentanswer->waitinglist,
                    $currentanswer->baid,
                    $currentanswer->timecreated
                );

                // Waitlist-progression refactoring (Phase 3): this is the RESERVED -> BOOKED
                // transition used by the standard shopping_cart checkout flow (reserve on
                // add-to-cart, confirm here on payment) - it never goes through
                // user_submit_response(), so the equivalent accept-adapter call has to live here
                // too. A no-op if the user has no open offer under the new mechanism. Without
                // this, a real, paid waitlist booking completed via the cart left its
                // booking_waitlist_offers row stuck at "offered" forever, permanently
                // undercounting capacity_calculator::free_capacity() for this option (found
                // 2026-08-26 while rewriting booking_waitinglist_confirmation_test.php for the
                // new architecture).
                \mod_booking\event\observer\booking_accepted_waitlist_adapter::accept(
                    $currentanswer->optionid,
                    $currentanswer->userid
                );

                $counter++;
            }
        }

        if ($counter > 0) {
            try {
                $this->after_successful_booking_routine($user, MOD_BOOKING_STATUSPARAM_BOOKED, 0, $baid);
                return true;
            } catch (Exception $e) {
                // We do not want this to fail if there was an exception.
                // So we still return true.

                $message = $e->getMessage();
                // Log cancellation of user.
                $event = booking_afteractionsfailed::create([
                    'objectid' => $this->optionid,
                    'context' => context_module::instance($this->cmid),
                    'userid' => $USER->id, // The user triggered the action.
                    'relateduserid' => $user->id, // Affected user - the user for whom the booking failed..
                    'other' => [
                        'error' => $message,
                    ],
                ]);
                $event->trigger(); // This will trigger the observer function.

                return true;
            }
        } else {
            return false;
        }
    }

    /**
     * Once we introduced the booking answer to DB, we need to clean cache, notify etc.
     *
     * @param stdClass $user
     * @param int $waitinglist
     * @param int $timebooked
     * @param int $baid
     * @return bool
     */
    public function after_successful_booking_routine(stdClass $user, int $waitinglist, int $timebooked = 0, int $baid = 0) {

        global $DB, $USER;

        // If we have only put the option in the shopping card (reserved) we will skip the rest of the fucntion here.
        // Also, when we just confirm the waitinglist.
        if (
            $waitinglist == MOD_BOOKING_STATUSPARAM_RESERVED
            || $waitinglist == MOD_BOOKING_STATUSPARAM_NOTIFYMELIST
        ) {
            return true;
        }

        // Other plugins keep which of their terms were accepted with this booking.
        bookingpolicy::report_acceptance((int)$this->optionid, (int)$user->id, $baid);

        // At this point, we trigger the after booking actions.
        // Depending on the status, we have different ways of continueing.
        if (actions_info::apply_actions($this->settings, $user->id, 'book', $baid) == 1) {
            return true;
        }

        $other = [];
        $ba = singleton_service::get_instance_of_booking_answers($this->settings);

        if (empty($timebooked)) {
            $usersonlist = $ba->get_usersonlist();
            if (isset($usersonlist[$user->id])) {
                $answer = $usersonlist[$user->id];
            }
        } else {
            $answer = $DB->get_record(
                'booking_answers',
                [
                    'timebooked' => $timebooked,
                    'userid' => $user->id,
                    'optionid' => $this->optionid,
                ]
            );
            $answer->baid = $answer->id;
        }

        if (!empty($answer)) {
            $other['baid'] = $answer->baid ?? 0;
            $other['json'] = $answer->json ?? '';
        }

        $answers = $ba->get_answers();

        if (
            !empty($ba)
            && !empty($answer->baid)
            && isset($answers[$answer->baid])
            && enrollink::enroluseraction_allows_enrolment($ba, $answer->baid)
        ) {
            $this->enrol_user_coursestart($user->id);
        }

        if ($waitinglist == MOD_BOOKING_STATUSPARAM_WAITINGLIST) {
            // Booked on waitinglist -> trigger corresponding event.
            $event = event\bookingoptionwaitinglist_booked::create(
                ['objectid' => $this->optionid,
                    'context' => context_module::instance($this->cmid),
                    'userid' => $USER->id,
                    'relateduserid' => $user->id,
                    'other' => $other,
                ]
            );
            $event->trigger();
            // T5: reconcile immediately in case capacity happens to already be free right now
            // (waitforconfirmation routes everyone onto the waitinglist unconditionally). Without
            // this, only waitlist_heartbeat_task (T7, up to ~15 min delay) would pick it up.
            \mod_booking\event\observer\latejoiner_waitlist_adapter::reconcile($this->optionid);
        } else {
            $event = event\bookingoption_booked::create(
                ['objectid' => $this->optionid,
                    'context' => context_module::instance($this->cmid),
                    'userid' => $USER->id,
                    'relateduserid' => $user->id,
                    'other' => $other,
                ]
            );
            $event->trigger();

            $slotanswer = !empty($answer) ? (object)$answer : null;
            if (!empty($slotanswer)) {
                $sloteventother = self::build_slot_event_other_from_answer($slotanswer, (int)$this->optionid);
                if (!empty($sloteventother['bookedslots'])) {
                    $slotevent = bookinganswer_slotbooked::create([
                        'objectid' => (int)($sloteventother['baid'] ?? 0),
                        'context' => context_module::instance($this->cmid),
                        'userid' => $USER->id,
                        'relateduserid' => $user->id,
                        'other' => $sloteventother,
                    ]);
                    $slotevent->trigger();
                }
            }

            enrollink::trigger_enrolbot_actions(
                $this->optionid,
                $user->id,
                $this->settings,
                $ba,
                $other['baid']
            );
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
        // Check if the option is a multidates session.
        if (!$optiondates = $settings->sessions) {
            $optiondates = false;
        }

        $dontusepersonalevents = get_config('booking', 'dontaddpersonalevents');

        // Slot options get one event per booked slot instead, from the observer of the slot events
        // (slot_calendar). Here, the slot type "session" would get an event for every session.
        $isslotoption = (int)($settings->type ?? MOD_BOOKING_OPTIONTYPE_DEFAULT) === MOD_BOOKING_OPTIONTYPE_SLOTBOOKING;

        if ($dontusepersonalevents != 1 && !$isslotoption) {
            // If the option has optiondates, then add the optiondate events to the user's calendar.
            if ($optiondates) {
                foreach ($optiondates as $optiondate) {
                    new calendar($this->cmid, $this->optionid, $user->id, 6, $optiondate->id, 1);
                }
            } else {
                // Else add the booking option event to the user's calendar.
                new calendar($this->cmid, $this->optionid, $user->id, 1, 0, 1);
            }
        }

        // Now check, if there are rules to execute.
        rules_info::execute_rules_for_option($this->optionid, $user->id);

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);
        // Bookings made by the course enrolment sync send no confirmation mail, the booking rules still run.
        if ($bookingsettings->sendmail && !enrolmentsync::$insync) {
            $this->send_confirm_message($user);
        }
        return true;
    }

    /**
     * Build event payload for slot-based booking events.
     *
     * @param object $answer booking answer row
     * @param int $optionid booking option id
     * @return array<string, mixed>
     */
    private static function build_slot_event_other_from_answer(object $answer, int $optionid): array {
        $slots = self::extract_event_slots_from_answer($answer);

        return [
            'optionid' => $optionid,
            // Answers from the users on the list carry the answer id in baid, their id is the user id (GH-1737).
            'baid' => (int)($answer->baid ?? $answer->id ?? 0),
            'bookedslots' => $slots,
            'slotcount' => count($slots),
        ];
    }

    /**
     * Extract slot fragments for event payloads.
     *
     * @param object $answer booking answer row
     * @return array<int, array{start:int,end:int}>
     */
    private static function extract_event_slots_from_answer(object $answer): array {
        $slots = [];
        $slotdata = slot_answer::get_slot_data($answer);

        if (!empty($slotdata['teachers_per_slot']) && is_array($slotdata['teachers_per_slot'])) {
            foreach ($slotdata['teachers_per_slot'] as $entry) {
                if (!is_array($entry)) {
                    continue;
                }

                $start = (int)($entry['start'] ?? 0);
                $end = (int)($entry['end'] ?? 0);
                if ($start <= 0 || $end <= $start) {
                    continue;
                }

                $slots[$start . ':' . $end] = [
                    'start' => $start,
                    'end' => $end,
                ];
            }
        }

        if (empty($slots) && !empty($slotdata['slots']) && is_array($slotdata['slots'])) {
            foreach ($slotdata['slots'] as $entry) {
                if (!is_array($entry)) {
                    continue;
                }

                $start = (int)($entry['start'] ?? 0);
                $end = (int)($entry['end'] ?? 0);
                if ($start <= 0 || $end <= $start) {
                    continue;
                }

                $slots[$start . ':' . $end] = [
                    'start' => $start,
                    'end' => $end,
                ];
            }
        }

        return array_values($slots);
    }

    /**
     * Event that sends confirmation notification after user successfully booked.
     *
     * With the second param "optionchanged" set to true, this will send a notification mail to the user,
     * informing him/her that the option event has changed and will include the updated ical.
     *
     * @param stdClass $user user object
     * @param bool $optionchanged optional param used to inform the user of updates on the option
     * @param ?array $changes a string containing changes to be replaced in the update message
     * @return bool
     */
    public function send_confirm_message(stdClass $user, bool $optionchanged = false, ?array $changes = null) {

        if (!get_config('booking', 'uselegacymailtemplates')) {
            // Check if this deprecated method should really still be used.
            return false;
        }

        global $DB;

        $user = $DB->get_record('user', ['id' => $user->id]);

        /* Status can be MOD_BOOKING_STATUSPARAM_BOOKED (0), MOD_BOOKING_STATUSPARAM_NOTBOOKED (4),
        MOD_BOOKING_STATUSPARAM_WAITINGLIST (1). */
        $ba = singleton_service::get_instance_of_booking_answers($this->settings);
        $status = $ba->user_status($user->id);

        if ($optionchanged) {
            // Change notification.
            $msgparam = MOD_BOOKING_MSGPARAM_CHANGE_NOTIFICATION;
        } else if ($status == MOD_BOOKING_STATUSPARAM_BOOKED) {
            // Booking confirmation.
            $msgparam = MOD_BOOKING_MSGPARAM_CONFIRMATION;
        } else if ($status == MOD_BOOKING_STATUSPARAM_WAITINGLIST) {
            // Waiting list confirmation.
            $msgparam = MOD_BOOKING_MSGPARAM_WAITINGLIST;
        } else {
            // Error: No message can be sent.
            return false;
        }

        // Use message controller to send the message.
        $messagecontroller = new message_controller(
            MOD_BOOKING_MSGCONTRPARAM_QUEUE_ADHOC,
            $msgparam,
            $this->cmid,
            $this->optionid,
            $user->id,
            $this->bookingid,
            null,
            $changes
        );
        $messagecontroller->send_or_queue();

        return true;
    }

    /**
     * Automatically enrol the user in the relevant course, if that setting is on and a course has been specified.
     * Added option, to manualy enrol user, with a click of button.
     *
     * @param int $userid
     * @param bool $manual
     * @param int $roleid
     * @param bool $isteacher true for teacher enrolments
     * @param int $courseid can override given courseid.
     * @param bool $enrolwithoutba Enrol a user event if there is no corresponding booking answer
     */
    public function enrol_user(
        int $userid,
        bool $manual = false,
        int $roleid = 0,
        bool $isteacher = false,
        int $courseid = 0,
        bool $enrolwithoutba = false
    ) {
        global $DB;

        if (!$isteacher) {
            // Second check to make sure the user is really no teacher of this option.
            $isteacher = booking_check_if_teacher($this->optionid, $userid);
        }

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);

        if (!$manual) {
            if (
                !$bookingsettings->autoenrol
                && !$bookingsettings->addtogroupofcurrentcourse
            ) {
                return; // Autoenrol not enabled.
            }
        }
        // First check if enrolment to group of current course if active.
        if (
            isset($bookingsettings->addtogroupofcurrentcourse)
            && !empty($bookingsettings->addtogroupofcurrentcourse)
        ) {
            // Global COURSE is not a reliable source here, so we fetch the courseid via the booking.
            $booking = singleton_service::get_instance_of_booking_by_cmid($bookingsettings->cmid);
            $coursegroups = groups_get_all_groups($booking->course->id);
            foreach ($bookingsettings->addtogroupofcurrentcourse as $groupid) {
                if ($groupid == MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION) {
                    $newoptionstd = $this->settings->return_settings_as_stdclass();
                    if ($gid = $this->create_group($newoptionstd, false, $booking->course->id)) {
                        groups_add_member($gid, $userid);
                    }
                    // Check for group of current bookingoption.
                } else if (isset($coursegroups[$groupid])) {
                    groups_add_member($groupid, $userid);
                }
            }
        }

        $courseid = empty($courseid) ? $this->option->courseid : $courseid;
        if (empty($courseid)) {
            return; // No course specified.
        }

        if (!enrol_is_enabled('manual')) {
            return; // Manual enrolment not enabled.
        }

        if (!$enrol = enrol_get_plugin('manual')) {
            return; // No manual enrolment plugin.
        }
        if (
            !$instances = $DB->get_records(
                'enrol',
                ['enrol' => 'manual', 'courseid' => $courseid, 'status' => ENROL_INSTANCE_ENABLED],
                'sortorder,id ASC'
            )
        ) {
            return; // No manual enrolment instance on this course.
        }

        $bookinganswers = booking_answers::get_instance_from_optionid($this->optionid);

        $instance = reset($instances); // Use the first manual enrolment plugin in the course.
        if (
            $bookinganswers->user_status($userid) == MOD_BOOKING_STATUSPARAM_BOOKED
            || $isteacher
            || $enrolwithoutba
        ) {
            // A user booked because of an enrolment in this course (course enrolment sync), directly or via a group
            // rule, is enrolled already. A second, manual enrolment would keep the user in the course after the real
            // one was removed.
            $issyncedanswer = !$isteacher
                && enrolmentsync::answer_is_course_synced((int)$this->optionid, $userid, (int)$courseid);

            // Remember for the cancellation whether this enrolment is made by booking, see unenrol_user().
            if (!$isteacher && (int)$courseid === (int)$this->option->courseid) {
                $this->remember_enrolment_origin($userid, (int)$courseid, (int)$instance->id, $issyncedanswer);
            }

            // The course enrolment sync ignores the enrolments booking makes itself.
            enrolmentsync::$bookingisenrolling = true;
            try {
                if ($issyncedanswer) {
                    // Nothing to enrol, the groups below are still handled. A self-learning course still limits the
                    // access to its duration: the end is set on the enrolment the user already has.
                    if (!empty($this->settings->selflearningcourse)) {
                        $this->limit_synced_enrolment_to_duration($userid, $courseid, $bookinganswers);
                    }
                } else if (!empty($this->settings->selflearningcourse) && !$isteacher) {
                    // For self-learning courses, users will be enrolled from the time booked...
                    // ...until the duration of the self-learning course has passed #684.
                    // Use booking_check_if_teacher here instead of $isteacher to make this independent of the call.
                    // The inscription time is always from the time the user was actually booked.
                    if ($ba = $bookinganswers->user_get_last_active_booking($userid)) {
                        // Timecreated is not a perfect solution, because users could have been on the waitinglist.
                        $now = $ba->timecreated;
                    } else {
                        $now = time();
                    }

                    $duration = $this->settings->duration ?? 0;
                    $end = empty($duration) ? 0 : $now + $duration;
                    // Enrol using the default role from now until now + duration.
                    $enrol->enrol_user(
                        $instance,
                        $userid,
                        ($roleid > 0 ? $roleid : $instance->roleid),
                        $now,
                        $end
                    );
                } else if (
                    empty($this->settings->semesterid)
                    || $isteacher
                    // Setting defaults to on: only an explicitly saved "0" disables the semester limit.
                    || get_config('booking', 'enrollimitbysemester') === '0'
                ) {
                    // Enrol using the default role.
                    $enrol->enrol_user($instance, $userid, ($roleid > 0 ? $roleid : $instance->roleid));
                } else {
                    // If a semester is set for the booking option...
                    // ...then we only want to enrol from semester startdate to semester enddate.
                    if ($semesterobj = $DB->get_record('booking_semesters', ['id' => $this->settings->semesterid])) {
                        // Enrol using the default role from semester start until semester end.
                        $enrol->enrol_user(
                            $instance,
                            $userid,
                            ($roleid > 0 ? $roleid : $instance->roleid),
                            $semesterobj->startdate,
                            $semesterobj->enddate
                        );
                    } else {
                        // Enrol using the default role.
                        $enrol->enrol_user($instance, $userid, ($roleid > 0 ? $roleid : $instance->roleid));
                    }
                }
            } finally {
                enrolmentsync::$bookingisenrolling = false;
            }

            // Enrol into group of related (linked) Course.
            if ($bookingsettings->addtogroup == 1) {
                $groups = groups_get_all_groups($courseid);
                if (
                    !is_null($this->option->groupid) && ($this->option->groupid > 0)
                    && in_array($this->option->groupid, array_keys($groups))
                ) {
                    groups_add_member($this->option->groupid, $userid);
                } else {
                    $newoptionstd = $this->settings->return_settings_as_stdclass();
                    $newoptionstd->courseid = $courseid;
                    if ($groupid = $this->create_group($newoptionstd)) {
                        groups_add_member($groupid, $userid);
                    } else {
                        throw new moodle_exception('groupexists', 'booking');
                    }
                }
            } else if (!empty($this->settings->jsonobject->addtogroupsofconnectedcourse)) {
                // Group(s) of the connected course selected manually in the booking option.
                $groups = groups_get_all_groups($courseid);
                foreach ($this->settings->jsonobject->addtogroupsofconnectedcourse as $groupid) {
                    if (isset($groups[$groupid])) {
                        groups_add_member($groupid, $userid);
                    }
                }
            }
        }
    }

    /**
     * Sets the end of the self-learning duration on the enrolments a course-synced user already has.
     *
     * A user booked by the course enrolment sync was enrolled by somebody else, usually without an end. For a
     * self-learning course the access ends after the duration, counted from the booking like for a self-booked user
     * (see enrol_user()). The end is set on every enrolment of the user in the course whose method lets booking
     * edit it (manual, self). Methods that own their enrolments (cohort, meta, database, ...) are left alone. An
     * end that is earlier already is kept, the access is never extended.
     *
     * @param int $userid
     * @param int $courseid
     * @param booking_answers $bookinganswers
     * @return void
     */
    private function limit_synced_enrolment_to_duration(int $userid, int $courseid, booking_answers $bookinganswers): void {
        global $DB;

        $duration = (int)($this->settings->duration ?? 0);
        if ($duration <= 0) {
            return;
        }
        $ba = $bookinganswers->user_get_last_active_booking($userid);
        $end = ($ba ? (int)$ba->timecreated : time()) + $duration;

        // All enrolment methods of the course, disabled ones included: their enrolments keep the user as well.
        foreach (enrol_get_instances($courseid, false) as $instance) {
            $plugin = enrol_get_plugin($instance->enrol);
            if (!$plugin || !$plugin->allow_manage($instance)) {
                continue;
            }
            $ue = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
            if (!$ue || (!empty($ue->timeend) && $ue->timeend <= $end)) {
                continue;
            }
            $plugin->update_user_enrol($instance, $userid, null, null, $end);
        }
    }

    /**
     * Undo what the booking of this option did in the connected course: group memberships and course enrolment.
     *
     * Two separate decisions:
     * 1. Groups: the user leaves exactly the groups this option added (group of the option or the groups
     *    selected in the option), unless another active booking of the user adds the same group. This never
     *    relies on the unenrolment: core only drops the group memberships with the LAST enrolment of a user.
     * 2. Course enrolment (only with autoenrol): the user is unenrolled when booking made the enrolment
     *    (see remember_enrolment_origin()), no other active booking needs it and the user is member of no
     *    other group of the course.
     *
     * @param int $userid
     */
    public function unenrol_user($userid) {
        global $DB;
        $userid = (int)$userid;

        // Trigger given unenrolactions.
        $this->sourcecoursegroup_unenrol_actions($userid);

        $courseid = (int)($this->option->courseid ?? 0);
        if (empty($courseid)) {
            return; // No course specified.
        }

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);
        $otherbookings = $this->get_other_bookings_with_connected_course($userid, $courseid);

        // The groups come first, before any early return: the enrol button adds them without autoenrol as well.
        $keepenrolment = $this->remove_from_groups_of_connected_course($userid, $courseid, $bookingsettings, $otherbookings);

        if (!$bookingsettings->autoenrol) {
            return; // Autoenrol not enabled.
        }
        if (!enrol_is_enabled('manual')) {
            return; // Manual enrolment not enabled.
        }
        if (!$enrol = enrol_get_plugin('manual')) {
            return; // No manual enrolment plugin.
        }

        if (
            !$instances = $DB->get_records(
                'enrol',
                ['enrol' => 'manual', 'courseid' => $courseid, 'status' => ENROL_INSTANCE_ENABLED],
                'sortorder,id ASC'
            )
        ) {
            return; // No manual enrolment instance on this course.
        }
        if ($keepenrolment) {
            return; // The user is still member of other groups of the course.
        }
        if (!empty($otherbookings)) {
            return; // Another booking of the user enrols into the same course.
        }
        if (!$this->enrolment_was_made_by_booking($userid)) {
            return; // The user was enrolled before booking, this enrolment is not ours.
        }
        $instance = reset($instances); // Use the first manual enrolment plugin in the course.
        $enrol->unenrol_user($instance, $userid); // Unenrol the user.
    }

    /**
     * Removes the user from the groups of the connected course that this option added.
     *
     * The id of the group is read from the DB and checked against the existing groups: the cached settings
     * can hold the id of a group that was deleted or created in the meantime, and groups_remove_member()
     * throws an exception for a group that does not exist.
     *
     * @param int $userid
     * @param int $courseid the connected course
     * @param booking_settings $bookingsettings
     * @param array $otherbookings see get_other_bookings_with_connected_course()
     * @return bool true when the user is member of further groups, so the course enrolment has to stay
     */
    private function remove_from_groups_of_connected_course(
        int $userid,
        int $courseid,
        booking_settings $bookingsettings,
        array $otherbookings
    ): bool {
        global $DB;

        $groupsofuser = groups_get_all_groups($courseid, $userid);

        if ($bookingsettings->addtogroup == 1) {
            // One group per option, its name contains the id of the option: no other booking shares it.
            $groupid = (int)$DB->get_field('booking_options', 'groupid', ['id' => $this->optionid]);
            if ($groupid > 0 && isset($groupsofuser[$groupid]) && groups_group_exists($groupid)) {
                groups_remove_member($groupid, $userid);
            }
            unset($groupsofuser[$groupid]);
            // The user stays in the course while being member of other groups of it.
            return !empty($groupsofuser);
        }

        $selectedgroups = (array)($this->settings->jsonobject->addtogroupsofconnectedcourse ?? []);
        if (empty($selectedgroups)) {
            return false;
        }

        // Group(s) of the connected course selected manually in the booking option. Other options can select
        // the same groups: they are kept while another active booking of the user needs them.
        $stillneeded = [];
        foreach ($otherbookings as $otherbooking) {
            $otherjson = json_decode($otherbooking->optionjson ?? '');
            if (empty($otherbooking->addtogroup)) {
                foreach ((array)($otherjson->addtogroupsofconnectedcourse ?? []) as $groupid) {
                    $stillneeded[(int)$groupid] = true;
                }
            }
        }
        foreach ($selectedgroups as $groupid) {
            if (isset($groupsofuser[$groupid]) && !isset($stillneeded[(int)$groupid])) {
                groups_remove_member($groupid, $userid);
                unset($groupsofuser[$groupid]);
            }
        }
        // Like in the automatic mode: keep the course enrolment while the user is still member of other groups.
        return !empty($groupsofuser);
    }

    /**
     * The other active bookings of the user that enrol into the same connected course.
     *
     * Only booked answers in instances with autoenrol: these are the ones enrol_user() enrols for and
     * unenrol_user() will unenrol for later.
     *
     * @param int $userid
     * @param int $courseid the connected course
     * @return array booking answers (id, optionid, json) with addtogroup of the instance and optionjson
     */
    private function get_other_bookings_with_connected_course(int $userid, int $courseid): array {
        global $DB;

        $sql = "SELECT ba.id, ba.optionid, ba.json, b.addtogroup, bo.json AS optionjson
                  FROM {booking_answers} ba
                  JOIN {booking_options} bo ON bo.id = ba.optionid
                  JOIN {booking} b ON b.id = bo.bookingid
                 WHERE ba.userid = :userid
                   AND ba.optionid <> :optionid
                   AND ba.waitinglist = :booked
                   AND bo.courseid = :courseid
                   AND b.autoenrol = 1";
        return $DB->get_records_sql($sql, [
            'userid' => $userid,
            'optionid' => $this->optionid,
            'booked' => MOD_BOOKING_STATUSPARAM_BOOKED,
            'courseid' => $courseid,
        ]);
    }

    /**
     * Stores in the booking answer whether the enrolment in the connected course is made by booking.
     *
     * Booking enrols into the first manual enrolment instance of the course. A user who is enrolled there
     * already (by a teacher) must not lose this enrolment when the booking is cancelled. The enrolment counts
     * as made by booking when the user is not enrolled in the instance yet, or when it was made for another
     * active booking of the user: this booking then takes it over, as the other one can be cancelled first.
     *
     * The value is written once per answer. Later calls (enrol button, enrolment tasks) find the user
     * enrolled by this very booking and must not change it.
     *
     * @param int $userid
     * @param int $courseid the connected course
     * @param int $enrolid id of the manual enrolment instance booking enrols into
     * @param bool $issyncedanswer true when booking does not enrol at all, see enrolmentsync::answer_is_course_synced()
     * @return void
     */
    private function remember_enrolment_origin(int $userid, int $courseid, int $enrolid, bool $issyncedanswer): void {
        global $DB;

        // Read from the DB, not from the answers cache: the json is written back right away.
        $answers = $DB->get_records(
            'booking_answers',
            ['userid' => $userid, 'optionid' => $this->optionid, 'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED],
            'id DESC',
            'id, json',
            0,
            1
        );
        if (!$answer = reset($answers)) {
            return; // Enrolment without a booking answer (enrolwithoutba).
        }
        if (self::get_data_from_json($answer, self::JSONKEY_ENROLMENTBYBOOKING) !== null) {
            return;
        }

        if ($issyncedanswer) {
            $bybooking = false;
        } else if (!$DB->record_exists('user_enrolments', ['enrolid' => $enrolid, 'userid' => $userid])) {
            $bybooking = true;
        } else {
            $bybooking = false;
            foreach ($this->get_other_bookings_with_connected_course($userid, $courseid) as $otherbooking) {
                // Bookings from before this information was stored count as made by booking, like they always did.
                if (self::get_data_from_json($otherbooking, self::JSONKEY_ENROLMENTBYBOOKING) !== 0) {
                    $bybooking = true;
                    break;
                }
            }
        }

        self::add_data_to_json($answer, self::JSONKEY_ENROLMENTBYBOOKING, $bybooking ? 1 : 0);
        $DB->set_field('booking_answers', 'json', $answer->json, ['id' => $answer->id]);
    }

    /**
     * Whether the enrolment of the user in the connected course was made by booking this option.
     *
     * Reads what remember_enrolment_origin() stored in the latest answer of the user. Without this
     * information (bookings from before it was stored, users without an answer like responsible contacts)
     * the enrolment counts as made by booking, which is the behaviour these cases always had.
     *
     * @param int $userid
     * @return bool
     */
    private function enrolment_was_made_by_booking(int $userid): bool {
        global $DB;

        $answers = $DB->get_records(
            'booking_answers',
            ['userid' => $userid, 'optionid' => $this->optionid],
            'id DESC',
            'id, json',
            0,
            1
        );
        if (!$answer = reset($answers)) {
            return true;
        }
        return self::get_data_from_json($answer, self::JSONKEY_ENROLMENTBYBOOKING) !== 0;
    }

    /**
     * Create a new group for a booking option if it is not already created
     * Return the id of the group.
     * @param stdClass $newoption
     * @param bool $groupintarget
     * @param int $sourcecourseid
     * @param bool $resetgroupid false by default, when set to true, the groupid in the booking option will be recreated
     *                           => see prepare_save_field function in groupid field class
     * @return bool|number id of the group
     * @throws \moodle_exception
     */
    public function create_group(
        stdClass $newoption,
        bool $groupintarget = true,
        int $sourcecourseid = 0,
        bool $resetgroupid = false
    ) {
        global $DB;

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);
        $bookingsettings = $bookingsettings->return_settings_as_stdclass();
        $courseid = $groupintarget ? $newoption->courseid : $sourcecourseid;

        $newgroupdata = self::generate_group_data($bookingsettings, $newoption, $courseid);
        $existinggroups = groups_get_all_groups($courseid);
        $groupids = array_keys($existinggroups);

        if (!$groupintarget) {
            // Group of the option in the current course ("Enrol in specific group for each booked
            // option"): it is identified by its idnumber only - never by its name, as it shares the
            // generated name with the group of the connected course. When the connected course is
            // the course of the booking instance, a name lookup would return that group and the
            // group of the option in the current course would silently never be created.
            $searchstring = MOD_BOOKING_ENROL_GROUPTYPE_SOURCECOURSE . $this->option->id;
            foreach ($existinggroups as $existinggroup) {
                if ($existinggroup->idnumber == $searchstring) {
                    return $existinggroup->id;
                }
            }
            $newgroupdata->idnumber = $searchstring;
            return groups_create_group($newgroupdata);
        }

        // If group name already exists, do not create it a second time, it should be unique.
        // The option groups of the current course share the generated name, so they are
        // excluded here - they must never be linked as the group of the connected course.
        if ($groupid = self::get_target_group_by_name($courseid, $newgroupdata->name)) {
            return $groupid;
        } else if ($resetgroupid) {
            // If resetgroupid is true and the group does not yet exist, we need to create a new group.
            return groups_create_group($newgroupdata);
        }

        if (
            $groupid = groups_get_group_by_name($courseid, $newgroupdata->name)
            && !isset($this->option->id)
        ) {
            $url = new moodle_url('/mod/booking/view.php', ['id' => $this->cmid]);
            throw new moodle_exception('groupexists', 'booking', $url->out());
        }

        // Target group ids are stored in groupid column of option.
        if (
            $groupintarget
            && $this->option->groupid > 0
            && in_array($this->option->groupid, $groupids)
            && !$resetgroupid
        ) {
            // Group has been created but renamed.
            $newgroupdata->id = $this->option->groupid;
            groups_update_group($newgroupdata);
            return $this->option->groupid;
        } else if (
            $groupintarget
            && (($this->option->groupid > 0 && !in_array($this->option->groupid, $groupids))
            || $this->option->groupid == 0)
        ) {
            // Group has been deleted and must be created and groupid updated in DB. Or group does not yet exist.
            $data = new stdClass();
            $data->id = $this->option->id;
            $data->groupid = groups_create_group($newgroupdata);
            if ($data->groupid) {
                $DB->update_record('booking_options', $data);
                // The cached settings still hold the old group id (0 or the deleted group). Without this, the
                // next request works with a group that does not exist, e.g. the cancellation in unenrol_user().
                $this->option->groupid = $data->groupid;
                cache_helper::invalidate_by_event('setbackoptionsettings', [$this->optionid]);
                singleton_service::destroy_booking_option_singleton($this->optionid);
            }
            return $data->groupid;
        }
        return false;
    }

    /**
     * Find the group of the connected course with the given generated name in the given course.
     * The option groups of the current course (addtogroupofcurrentcourse, linked via their
     * idnumber) share the identical generated name and are therefore ignored.
     *
     * @param int $courseid id of the course to search in
     * @param string $groupname the generated group name to look for
     * @return int the group id, or 0 if there is none
     */
    public static function get_target_group_by_name(int $courseid, string $groupname): int {
        foreach (groups_get_all_groups($courseid) as $group) {
            if (
                $group->name === $groupname
                && strpos((string) $group->idnumber, MOD_BOOKING_ENROL_GROUPTYPE_SOURCECOURSE) !== 0
            ) {
                return (int) $group->id;
            }
        }
        return 0;
    }

    /**
     * Unenrol users from group in source course according to corresponding setting.
     *
     * @param int $userid
     *
     * @return void
     *
     */
    private function sourcecoursegroup_unenrol_actions(int $userid) {
        global $DB;

        // Check if json is valid.
        if (empty($this->booking->settings->json)) {
            return;
        }

        $bsettings = json_decode($this->booking->settings->json);
        if (empty($bsettings->unenrolfromgroupofcurrentcourse)) {
            return;
        }

        $groups = groups_get_all_groups($this->booking->course->id);

        // Remove the user from the group that was created for this specific booking option.
        $optiongroups = array_filter(
            $groups,
            fn ($g) => $g->idnumber == MOD_BOOKING_ENROL_GROUPTYPE_SOURCECOURSE . $this->option->id
        );
        foreach ($optiongroups as $groupid => $group) {
            groups_remove_member($groupid, $userid);
        }

        // Groups selected in the instance settings are shared between all options of this instance,
        // so the user may only be removed when no active booking within this instance is left.
        $selectedgroupids = array_filter(
            (array) ($bsettings->addtogroupofcurrentcourse ?? []),
            fn ($gid) => $gid != MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION
        );
        if (empty($selectedgroupids)) {
            return;
        }
        [$insql, $inparams] = $DB->get_in_or_equal(
            [
                MOD_BOOKING_STATUSPARAM_BOOKED,
                MOD_BOOKING_STATUSPARAM_WAITINGLIST,
                MOD_BOOKING_STATUSPARAM_WAITINGLIST_CONFIRMED,
                MOD_BOOKING_STATUSPARAM_RESERVED,
            ],
            SQL_PARAMS_NAMED
        );
        $hasotherbookings = $DB->record_exists_select(
            'booking_answers',
            "bookingid = :bookingid AND userid = :userid AND optionid <> :optionid AND waitinglist $insql",
            [
                'bookingid' => $this->bookingid,
                'userid' => $userid,
                'optionid' => $this->optionid,
            ] + $inparams
        );
        if ($hasotherbookings) {
            return;
        }
        foreach ($selectedgroupids as $groupid) {
            if (isset($groups[$groupid])) {
                groups_remove_member($groupid, $userid);
            }
        }
    }

    /**
     * Generate data for creating the group.
     *
     * @param stdClass $bookingsettings
     * @param stdClass $optionsettings
     * @param int $courseid
     * @return stdClass
     * @throws \moodle_exception
     */
    public static function generate_group_data(stdClass $bookingsettings, stdClass $optionsettings, int $courseid): stdClass {
        global $DB;

        // Replace tags with content. This alters the booking settings so cloning them.
        $newbookingsettings = clone $bookingsettings;
        $newoptionsettings = clone $optionsettings;

        $tags = new booking_tags($courseid);
        $newbookingsettings = $tags->booking_replace($newbookingsettings);
        $newoptionsettings = $tags->option_replace($newoptionsettings);

        $newgroupdata = new stdClass();
        $newgroupdata->courseid = $courseid;

        $optionname = $DB->get_field('booking_options', 'text', ['id' => $newoptionsettings->id]);
        // Before setting name, we have to resolve the id Tag.
        $newgroupdata->name = "{$newbookingsettings->name} - $optionname ({$newoptionsettings->id})";
        $newgroupdata->description = "{$newbookingsettings->name} - $optionname ({$newoptionsettings->id})";
        $newgroupdata->descriptionformat = FORMAT_HTML;

        return $newgroupdata;
    }

    /**
     *
     * Deletes a booking option and the associated user answers
     *
     * @return bool false if not successful, true on success
     * @throws coding_exception
     * @throws dml_exception
     */
    public function delete_booking_option() {
        global $DB, $USER;
        if (!$DB->record_exists("booking_options", ["id" => $this->optionid])) {
            return false;
        }

        // The option may have carried sqlfilter availability conditions.
        \mod_booking\bo_availability\sqlfilter_relevance::purge();

        // Entry tickets (rows and PDF files) must go while the option still exists,
        // so the module context of the file area can be resolved. Instance deletion
        // is covered too: booking_delete_instance() deletes option by option.
        \mod_booking\local\ticket\ticket_manager::delete_tickets_for_option($this->optionid);

        // A course enrolment sync rule of the option would only keep the enrolment observer busy.
        enrolmentsync::delete_rules_for_option((int)$this->optionid);

        $result = true;
        $answers = $this->get_all_users();
        foreach ($answers as $answer) {
            $this->unenrol_user($answer->userid); // Unenrol any users enrolled via this option.
            $this->booking_history_insert(
                MOD_BOOKING_STATUSPARAM_DELETED,
                $answer->baid,
                $this->optionid,
                $this->bookingid,
                $answer->userid
            );
        }
        if (
            !$DB->delete_records(
                "booking_answers",
                ["bookingid" => $this->booking->id, "optionid" => $this->optionid]
            )
        ) {
            $result = false;
        }

        foreach ($this->get_teachers() as $teacher) {
            $teacherhandler = new teachers_handler($this->optionid);
            $teacherhandler->unsubscribe_teacher_from_booking_option(
                $teacher->userid,
                $this->optionid,
                $this->cmid
            );
        }

        // Delete calendar entry, if any.
        $eventid = $DB->get_field('booking_options', 'calendarid', ['id' => $this->optionid]);
        $eventexists = true;
        if ($eventid > 0) {
            // Delete event if exist.
            try {
                $event = \calendar_event::load($eventid);
            } catch (Throwable $e) {
                $eventexists = false;
            }
            if ($eventexists) {
                $event->delete(true);
            }
        }

        // Delete all associated user events for option:
        // Get all the userevents.
        $sql = "SELECT e.* FROM {booking_userevents} ue
              JOIN {event} e
              ON ue.eventid = e.id
              WHERE ue.optionid = :optionid";

        $allevents = $DB->get_records_sql($sql, ['optionid' => $this->optionid]);

        // Delete all the events we found associated with a user.
        foreach ($allevents as $item) {
            $DB->delete_records('event', ['id' => $item->id]);
        }

        // Delete all the entries in booking_userevents, where we have previously linked users do optiondates and options.
        $DB->delete_records('booking_userevents', ['optionid' => $this->optionid]);

        // Delete comments.
        $DB->delete_records(
            "comments",
            ['itemid' => $this->optionid,
                            'commentarea' => 'booking_option',
                            'contextid' => $this->booking->get_context()->id,
            ]
        );

        // Delete entity relation for the booking option.
        if (class_exists('local_entities\entitiesrelation_handler')) {
            $erhandler = new entitiesrelation_handler('mod_booking', 'option');
            $erhandler->delete_relation($this->optionid);
        }

        // Get existing optiondates (a.k.a. sessions).
        if ($optiondates = $DB->get_records('booking_optiondates', ['optionid' => $this->optionid])) {
            foreach ($optiondates as $record) {
                // Delete calendar events of sessions (option dates).
                if (!$DB->delete_records('event', ['id' => $record->eventid])) {
                    $result = false;
                }

                // Delete entity relations for each optiondate.
                if (class_exists('local_entities\entitiesrelation_handler')) {
                    $erhandler = new entitiesrelation_handler('mod_booking', 'optiondate');
                    $optiondateid = $record->id;
                    $erhandler->delete_relation($optiondateid);
                }

                // We also delete the corresponding records in the optiondates_teachers table.
                if (!$DB->delete_records('booking_optiondates_teachers', ['optiondateid' => $record->id])) {
                    $result = false;
                }
                cache_helper::purge_by_event('setbackcachedteachersjournal');
            }
        }

        // Delete optiondate custom fields belonging to the option.
        if (!$DB->delete_records('booking_customfields', ['optionid' => $this->optionid])) {
            $result = false;
        }

        // Delete Moodle custom fields belonging to the option (e.g. "sports" customfield).
        $cfhandler = booking_handler::create();
        $cfhandler->delete_instance($this->optionid);

        // Delete sessions (option dates).
        if (!$DB->delete_records('booking_optiondates', ['optionid' => $this->optionid])) {
            $result = false;
        } else {
            // Also delete associated entries in booking_optiondates_teachers.
            teachers_handler::delete_booking_optiondates_teachers_by_optionid($this->optionid);
        }

        // Delete image files belonging to the option.
        $imgfilesql = "SELECT contextid, filepath, filename, userid, source, author, license
            FROM {files}
            WHERE component = 'mod_booking'
            AND filearea = 'bookingoptionimage'
            AND filesize > 0
            AND mimetype LIKE 'image%'
            AND itemid = :optionid";

        $imgfileparams = [
            'optionid' => $this->optionid,
        ];

        if ($filerecord = $DB->get_record_sql($imgfilesql, $imgfileparams)) {
            $fs = get_file_storage();
            $fileinfo = [
                'component' => 'mod_booking',
                'filearea' => 'bookingoptionimage',
                'itemid' => $this->optionid,
                'contextid' => $filerecord->contextid,
                'filepath' => $filerecord->filepath,
                'filename' => $filerecord->filename,
            ];
            // Get file.
            $file = $fs->get_file(
                $fileinfo['contextid'],
                $fileinfo['component'],
                $fileinfo['filearea'],
                $fileinfo['itemid'],
                $fileinfo['filepath'],
                $fileinfo['filename']
            );
            // Delete it if it exists.
            if ($file) {
                $file->delete();
                // Also delete remaining artifacts.
                $DB->delete_records('files', [
                    'component' => 'mod_booking',
                    'filearea' => 'bookingoptionimage',
                    'itemid' => $this->optionid,
                    'contextid' => $filerecord->contextid,
                    'filepath' => $filerecord->filepath,
                ]);
            }
        }

        if (!$DB->delete_records("booking_options", ["id" => $this->optionid])) {
            $result = false;
        }

        $event = event\bookingoption_deleted::create([
                                                    'context' => $this->booking->get_context(),
                                                    'objectid' => $this->optionid,
                                                    'userid' => $USER->id,
                                                    ]);
        $event->trigger();

        // At the very last moment, we purge caches for the option.
        self::purge_cache_for_option($this->optionid);

        return $result;
    }

    /**
     * Change presence status
     *
     * @param array $allselectedusers
     * @param int $presencestatus
     */
    public function changepresencestatus($allselectedusers, $presencestatus) {
        global $DB, $COURSE;

        foreach ($allselectedusers as $ui) {
            $userdata = $DB->get_record_sql(
                "SELECT *
                FROM {booking_answers}
                WHERE optionid = :optionid AND userid = :userid AND waitinglist < 2",
                ['optionid' => $this->optionid, 'userid' => $ui]
            );

            $status = MOD_BOOKING_STATUSPARAM_PRESENCE_CHANGED;
            $answerid = $userdata->id;
            $optionid = $userdata->optionid;
            $bookingid = $userdata->bookingid;
            $userid = $userdata->userid;
            $presenceold = $userdata->status;
            $presencechange = [
                'presence' => [
                    'presenceold' => $presenceold,
                    'presencenew' => $presencestatus,
                ],
            ];

            self::booking_history_insert($status, $answerid, $optionid, $bookingid, $userid, $presencechange);
            $userdata->status = $presencestatus;

            // Trigger the presence changed event, so we can react via rules for example.
            $coursecontext = context_course::instance($COURSE->id);
            $event = bookinganswer_presencechanged::create([
                'objectid' => $this->optionid,
                'contextid' => $coursecontext->id,
                'relateduserid' => $ui,
                'other' => [
                    'presenceold' => $presenceold,
                    'presencenew' => $presencestatus,
                ],
            ]);
            $event->trigger();

            // At last, we write to DB.
            $DB->update_record('booking_answers', $userdata);
        }

        // After updating, cache has to be invalidated.
        self::purge_cache_for_answers($this->optionid);
    }

    /**
     * Add a text on a new line below an existing note.
     *
     * @param string|null $existing the note as it is stored
     * @param string $addition the text to append
     * @return string
     */
    public static function append_note(?string $existing, string $addition): string {
        $existing = rtrim((string) $existing);
        $addition = trim($addition);
        if ($existing === '') {
            return $addition;
        }
        if ($addition === '') {
            return $existing;
        }
        return $existing . "\n" . $addition;
    }

    /**
     * Change notes for selected users.
     *
     * @param array $allselectedusers
     * @param string $notes
     * @param bool $append true: add the text below the existing note of each user instead of replacing it
     */
    public function edit_notes(array $allselectedusers, string $notes, bool $append = false): void {
        global $DB, $COURSE;

        if ($append && trim($notes) === '') {
            // Nothing to append, the existing notes stay as they are.
            return;
        }
        $notestoadd = $notes;

        foreach ($allselectedusers as $ui) {
            $userdata = $DB->get_record_sql(
                "SELECT *
                FROM {booking_answers}
                WHERE optionid = :optionid AND userid = :userid AND waitinglist < 2",
                ['optionid' => $this->optionid, 'userid' => $ui]
            );

            $historystatus = MOD_BOOKING_STATUSPARAM_NOTES_EDITED;
            $answerid = $userdata->id;
            $optionid = $userdata->optionid;
            $bookingid = $userdata->bookingid;
            $userid = $userdata->userid;
            $notesold = $userdata->notes;
            if ($append) {
                $notes = self::append_note($notesold, $notestoadd);
            }
            $noteschange = [
                'notes' => [
                    'notesold' => $notesold,
                    'notesnew' => $notes,
                ],
            ];

            self::booking_history_insert($historystatus, $answerid, $optionid, $bookingid, $userid, $noteschange);
            $userdata->notes = $notes;

            // Trigger the notes edited event, so we can react via rules for example.
            $coursecontext = context_course::instance($COURSE->id);
            $event = bookinganswer_notesedited::create([
                'objectid' => $this->optionid,
                'contextid' => $coursecontext->id,
                'relateduserid' => $ui,
                'other' => [
                    'notesold' => $notesold,
                    'notesnew' => $notes,
                ],
            ]);
            $event->trigger();

            /* In the future, we might need a notes changed event here
            (like the presence changed event in function changepresencestatus). */
            $DB->update_record('booking_answers', $userdata);
        }

        // After updating, cache has to be invalidated.
        self::purge_cache_for_answers($this->optionid);
    }

    /**
     * Returns, to which booking option user was sent to.
     *
     * @return array
     */
    public function get_other_options() {
        global $DB;
        return $result = $DB->get_records_sql(
            'SELECT obo.id, obo.text, obo.titleprefix, oba.id, oba.userid
                  FROM {booking_answers} oba
             LEFT JOIN {booking_options} obo ON obo.id = oba.optionid
                 WHERE oba.frombookingid = ?',
            [$this->optionid]
        );
    }

    /**
     * Check if user can enrol.
     *
     * Important notice: As of Booking 8, we use availability conditions to configure if a user can see
     * the book now button. If a user is entitled to book (e.g. an admin or a special user who can always book
     * - which was set with "OR" override conditions) then (s)he can even book if the option is fully booked.
     *
     * @param int $userid
     * @param bool $allowoverbooking
     * @param int $confirmstatus
     * @return mixed false if enrolement is not possible, 0 for can book, 1 for waitinglist and 2 for notification list.
     */
    public function check_if_limit(int $userid, bool $allowoverbooking = false, int $confirmstatus = 0) {

        $settings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
        $bookinganswer = singleton_service::get_instance_of_booking_answers($settings);
        $answersusers = $bookinganswer->get_users();

        // We get the booking information of a specific user.
        $bookingstatus = $bookinganswer->return_all_booking_information($userid);

        // We get different arrays from return_all_booking_information as this is used for template as well.
        // Therefore, we take the one array which actually is present.
        if ($bookingstatus = reset($bookingstatus)) {
            if (
                isset($bookingstatus['fullybooked'])
                && (!$bookingstatus['fullybooked']
                    && (
                        (    // Other users already waiting and given user not yet on list.
                            (empty($bookingstatus['waiting'])
                            || empty($settings->jsonobject->useprice)
                            )
                        ||
                            isset($answersusers[$userid])
                        )
                        || $confirmstatus == MOD_BOOKING_BO_SUBMIT_STATUS_AUTOENROL
                    )
                )
            ) {
                $status = MOD_BOOKING_STATUSPARAM_BOOKED;
            } else if (
                isset($bookingstatus['freeonwaitinglist'])
                && ($bookingstatus['freeonwaitinglist'] > 0
                    // The value -1 only means "unlimited waiting list" if the setting really is -1.
                    // A computed -1 (one more waiting than maxoverbooking allows) must not match.
                    || (
                        $bookingstatus['freeonwaitinglist'] == -1
                        && ((int) ($settings->maxoverbooking ?? 0)) === -1
                    ))
            ) {
                $status = MOD_BOOKING_STATUSPARAM_WAITINGLIST;
            } else {
                if ($allowoverbooking) {
                    $status = MOD_BOOKING_STATUSPARAM_BOOKED;
                } else {
                    $status = false;
                }
            }
        }

        return $status;
    }

    /**
     * Check if at least one user already completed the option. When yes, deleting users is not possible.
     *
     * @return bool
     * @throws dml_exception
     */
    public function user_completed_option() {
        global $DB;
        return $DB->count_records_select(
            'booking_answers',
            'optionid = :optionid AND completed = 1',
            ['optionid' => $this->optionid]
        );
    }

    /**
     * Interface to update options for a couple of users at a time.
     *
     * @param array $userids
     *
     * @return bool
     *
     */
    public function toggle_users_completion(array $userids) {
        foreach ($userids as $userid) {
            if (!$result = $this->toggle_user_completion($userid)) {
                return $result;
            }
        }
        return $result;
    }

    /**
     * Function to update the booking_answer record and trigger the completion event.
     * Also write to history.
     *
     * @param int $userid
     * @param int $timebooked // Pass on a timestamp, if we import old data.
     * @param bool $updateansweronimport  // Updates bookinganswer on import.
     * @param ?int $completiontime // The completion date to store, e.g. of the completed course; null = now (or timebooked).
     *
     * @return bool
     *
     */
    public function toggle_user_completion(
        int $userid,
        int $timebooked = 0,
        bool $updateansweronimport = false,
        ?int $completiontime = null
    ) {
        global $USER, $DB, $USER;

        $cmid = $this->cmid;
        $optionid = $this->id;

        $settings = $this->settings;
        $ba = singleton_service::get_instance_of_booking_answers($settings);

        if (empty($timebooked)) {
            $users = $ba->get_usersonlist();
            if (!$userdata = $users[$userid] ?? false) {
                return false;
            }
        } else {
            try {
                // If we pass on a timebooked, we have to see if the user has an entry for that time.
                $userdata = $DB->get_record(
                    'booking_answers',
                    ['timebooked' => $timebooked, 'userid' => $userid, 'optionid' => $optionid]
                );
                if ($userdata) {
                    $userdata->baid = $userdata->id;
                    $userdata->id = $userdata->userid;
                    // If the User is already completed and we do not update the answer on import, we return false.
                    if (empty($userdata->completed) && empty($updateansweronimport)) {
                        return false;
                    }
                }
            } catch (Throwable $e) {
                throw new moodle_exception(
                    'errorloadinguserdata',
                    'booking',
                    '',
                    null,
                    $e->getMessage() . "timebooked: $timebooked, userid: $userid, optionid: $optionid"
                );
            }
        }
        $completionold = $userdata->completed;
        // If we update the answer on import we set it automatically to one.
        // We can do this because we do not toggle completion if it isn't set to 1.
        if (!empty($updateansweronimport)) {
            $userdata->completed = '1';
        } else {
            $userdata->completed = empty($completionold) ? '1' : '0';
        }
        $userdata->timemodified = empty($timebooked) ? time() : $timebooked;
        if (empty($userdata->completed)) {
            $completeddate = null;
        } else if (!empty($completiontime)) {
            $completeddate = $completiontime;
        } else {
            $completeddate = empty($timebooked) ? time() : $timebooked;
        }

        $data = [
            'id' => $userdata->baid,
            'completed' => $userdata->completed,
            'completeddate' => $completeddate,
            'timemodified' => empty($timebooked) ? time() : $timebooked,
        ];
        $other = [
            'cmid' => $this->cmid,
        ];

        // Important: userid is the user who triggered, relateduserid is the affected user who completed.
        $DB->update_record('booking_answers', $data);

        // After activity completion, we need to purge caches for the option.
        self::purge_cache_for_answers($optionid);

        // Booking answer has been set to completed.
        if (!empty($userdata->completed)) {
            $certificateid = self::get_value_of_json_by_key((int)$this->id, 'certificate') ?? 0;
            // Create certificate.
            if (
                get_config('booking', 'certificateon')
                && !get_config('booking', 'presencestatustoissuecertificate')
                && !empty($certificateid)
                && !empty($userdata->completed)
                && certificateclass::required_options_fulfilled($this->settings, $userdata->id)
                && empty(get_config('booking', 'certificatemanualtrigger'))
            ) {
                /* If we get a timebooked value, we set the completeddate to that timebooked value, otherwise we set it to now.
                This is important for imports.*/
                $certid = certificateclass::issue_certificate($this->id, $userdata->id, $completeddate, (int)$certificateid);
            }

            if (
                isset($certid)
                && !empty($certid)
            ) {
                $other['certid'] = $certid;
            }

            // Trigger the completion event, in order to send the notification mail.
            $event = \mod_booking\event\bookingoption_completed::create(
                [
                    'context' => context_module::instance($cmid),
                    'objectid' => $optionid,
                    'userid' => $USER->id,
                    'relateduserid' => $userid,
                    'other' => $other,
                ]
            );
            $event->trigger();
        } else {
            // Trigger the uncompletion event if completion is undone.
            $event = \mod_booking\event\bookingoption_uncompleted::create(
                [
                    'context' => context_module::instance($cmid),
                    'objectid' => $optionid,
                    'userid' => $USER->id,
                    'relateduserid' => $userid,
                    'other' => $other,
                ]
            );
            $event->trigger();
        }

        $status = MOD_BOOKING_STATUSPARAM_COMPLETION_CHANGED;
        $answerid = $userdata->id;
        $optionid = $userdata->optionid;
        $bookingid = $userdata->bookingid;
        $userid = $userdata->userid;
        $completionchange = [
            'completion' => [
                'completionold' => $completionold,
                'completionnew' => $userdata->completed,
            ],
        ];
        try {
            self::booking_history_insert($status, $answerid, $optionid, $bookingid, $userid, $completionchange);
        } catch (Throwable $e) {
            $message = $e->getMessage();
            if (get_config('booking', 'bookingdebugmode')) {
                $event = booking_debug::create([
                    'objectid' => $optionid,
                    'context' => context_system::instance(),
                    'relateduserid' => $USER->id,
                    'other' => [
                        'message' => $message,
                    ],
                ]);
                $event->trigger();
            }
        }

        if (get_config('booking', 'bookingdebugmode')) {
            $event = booking_debug::create([
                'objectid' => $optionid,
                'context' => context_system::instance(),
                'relateduserid' => $USER->id,
                'other' => [
                    'userdata' => $userdata,
                    'completed' => $userdata->completed,
                    'userid' => $userid,
                    'optionid' => $optionid,
                ],
            ]);
            $event->trigger();
        }

        if (
            get_config('booking', 'usecompetencies')
            && !empty($userdata->completed)
        ) {
            // Only if we have the competency in the right context AND there is no error, we do it directly.
            $assigned = false;
            try {
                $cm = get_coursemodule_from_id(null, $settings->cmid, 0, false, MUST_EXIST);
                $coursecontext = context_course::instance($cm->course);

                if (has_capability('moodle/competency:competencygrade', $coursecontext)) {
                    // Call your static function in mod_booking.
                    competencies::assign_competencies(
                        $settings->cmid,
                        $optionid,
                        $userid
                    );
                    $assigned = true;
                }
            } catch (Throwable $e) {
                $message = $e->getMessage();
                if (get_config('booking', 'bookingdebugmode')) {
                    $event = booking_debug::create([
                        'objectid' => $optionid,
                        'context' => context_system::instance(),
                        'relateduserid' => $USER->id,
                        'other' => [
                            'message' => $message,
                        ],
                    ]);
                    $event->trigger();
                }
                $assigned = false;
            }
            if (!$assigned) {
                $task = new assign_competency();
                // We need to execute the task as admin user.
                $task->set_userid(get_admin()->id);
                $task->set_custom_data([
                    'cmid' => $cmid,
                    'optionid' => $optionid,
                    'userid' => $userid,
                ]);
                manager::queue_adhoc_task($task);
            }
        }

        return true;
    }

    /**
     * Transfer the booking option including users to another booking option of the same course.
     *
     * @param int $targetcmid
     * @return string error message, empty if no error.
     * @throws coding_exception
     * @throws dml_exception
     * @throws \moodle_exception
     * @throws invalid_parameter_exception
     */
    public function move_option_otherbookinginstance($targetcmid) {
        $error = '';
        [$targetcourse, $targetcm] = get_course_and_cm_from_cmid($targetcmid, 'booking');
        if ($this->booking->course->id !== $targetcourse->id) {
            throw new invalid_parameter_exception("Target booking instance must be in same course");
        }
        $targetbooking = singleton_service::get_instance_of_booking_by_cmid($targetcmid);
        $targetcontext = context_module::instance($targetcmid);
        // Get users of source option.
        // Check for completion errors on unsubscribe.
        if ($this->user_completed_option()) {
            $error = 'You can not move options, when at least one user has the status completed for the option.
            You have to remove the completion status before moving the booking option to another booking instance.';
            return $error;
        }
        // Create target option.
        $newoption = $this->option;
        $newoption->id = -1;
        $newoption->bookingid = $targetbooking->id;
        $newoptionid = self::update($newoption, $targetcontext);
        // Subscribe users.
        $newoption = singleton_service::get_instance_of_booking_option($targetcmid, $newoptionid);
        $users = $this->get_all_users();
        // Unsubscribe users from option.
        $failed = [];
        foreach ($users as $user) {
            $this->user_delete_response($user->userid);
            if (!$newoption->user_submit_response($user, 0, 0, 0, MOD_BOOKING_VERIFIED)) {
                $failed[$user->userid] = $user->firstname . ' ' . $user->lastname . ' (' . $user->email . ')';
            }
        }
        if (!empty($failed)) {
            $error .= 'The following users could not be registered to the new booking option:';
            $error .= html_writer::empty_tag('br');
            $error .= html_writer::alist($failed);
        }
        // Remove source option.
        $this->delete_booking_option();
        return $error;
    }

    /**
     * Retrieves the global booking settings and returns the customfields
     * string[customfieldname][value]
     * Will return the actual text for the custom field string[customfieldname][type]
     * Will return the type: for now only textfield
     *
     * @return array string[customfieldname][value|type]; empty array if no settings set
     */
    public static function get_customfield_settings() {
        $values = [];
        $bkgconfig = get_config('booking');
        $customfieldvals = \get_object_vars($bkgconfig);
        if (!empty($customfieldvals)) {
            foreach (array_keys($customfieldvals) as $customfieldname) {
                // The custom field page stores each field as customfield_<n>, with its type and options in
                // customfield_<n>type and customfield_<n>options. Other settings merely contain the word
                // (e.g. cardoptionviewcustomfields, customfieldicon_<shortname>) and are no custom fields.
                if (preg_match('/^customfield_\d+$/', $customfieldname)) {
                    $type = $customfieldname . "type";
                    $options = $customfieldname . "options";
                    $values[$customfieldname]['value'] = $bkgconfig->$customfieldname;
                    $values[$customfieldname]['type'] = $bkgconfig->$type ?? '';
                    $values[$customfieldname]['options'] = $bkgconfig->$options ?? '';
                }
            }
        }
        return $values;
    }

    /**
     * Confirm activity for selected user.
     *
     * @param ?int $userid
     */
    public function confirmactivity(?int $userid = null) {
        global $CFG, $DB;
        require_once($CFG->libdir . '/completionlib.php');
        $course = $DB->get_record('course', ['id' => $this->booking->cm->course]);
        $completion = new completion_info($course);
        $cm = get_coursemodule_from_id('booking', $this->cmid, 0, false, MUST_EXIST);

        $suser = null;

        $bookinganswers = singleton_service::get_instance_of_booking_answers($this->settings);
        $usersonlist = $bookinganswers->get_usersonlist();

        foreach ($usersonlist as $key => $value) {
            if ($value->userid == $userid) {
                $suser = $key;
                break;
            }
        }

        if (is_null($suser)) {
            return;
        }

        if ($usersonlist[$suser]->completed == 0) {
            $userdata = $DB->get_record(
                'booking_answers',
                ['optionid' => $this->optionid, 'userid' => $userid, 'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED]
            );
            $userdata->completed = '1';
            $userdata->timemodified = time();

            $DB->update_record('booking_answers', $userdata);

            $countcompleted = $DB->count_records(
                'booking_answers',
                ['bookingid' => $this->booking->id, 'userid' => $userid, 'completed' => '1']
            );

            $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($this->bookingid);
            if (
                $completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC &&
                $bookingsettings->enablecompletion <= $countcompleted
            ) {
                $completion->update_state($cm, COMPLETION_COMPLETE, $userid);
            }
        }

        // After updating, we have to invalidate cache.
        self::purge_cache_for_answers($this->optionid);
    }

    /**
     * Copy this booking option to template.
     *
     * Uses fields_info::set_data to load all field data from the source option,
     * then resets id, bookingid and identifier so that update() inserts a new
     * record that acts as a template (bookingid = 0).
     *
     * @return int The id of the newly created template option.
     */
    public function copytotemplate() {
        /* Step 1: Build a data object with the real option id so that set_data
        can load all field values from the existing option. */
        $templateoption = (object)[
            'fromtemplate' => false,
            'cmid' => $this->cmid,
            'id' => $this->id,
            'optionid' => $this->id,
            'bookingid' => $this->bookingid,
            'copyoptionid' => 0, // Do NOT set it here as we might get stuck in a loop.
            'oldcopyoptionid' => 0,
            'returnurl' => '',
        ];

        fields_info::set_data($templateoption);

        /* Step 2: Reconfigure for template creation.
        id = 0 triggers INSERT instead of UPDATE in update().
        bookingid = 0 marks the new record as a template.
        The copytotemplate flag prevents id::prepare_save_field from
        deriving bookingid from cmid, which would override our 0.
        identifier is cleared so update() generates a new unique one. */
        $templateoption->id = 0;
        $templateoption->optionid = 0;
        $templateoption->bookingid = 0;
        $templateoption->identifier = '';
        $templateoption->copytotemplate = true;
        // Templates never carry the auto-creation marker, it would be copied into every option made from them.
        autocreateoption::strip_marker($templateoption);

        // Reset all optiondateid values to 0 so they are treated as new dates
        // to be inserted rather than matched against (non-existent) sessions
        // of the new template record.
        foreach ($templateoption as $key => $value) {
            if (strpos($key, MOD_BOOKING_FORM_OPTIONDATEID) !== false) {
                $templateoption->{$key} = 0;
            }
        }

        return self::update($templateoption, context_module::instance($this->cmid));
    }

    /**
     * Whether a booking option can be split into one booking option per date
     * ("For each option date create a new option" in the options menu).
     *
     * Only options of a booking instance (no templates) with at least two dates can be split.
     * Slot booking options and self-learning courses use no normal dates, so they are never split.
     *
     * @param booking_option_settings $settings
     * @return bool
     */
    public static function can_be_split_into_optiondates(booking_option_settings $settings): bool {
        if (empty($settings->id) || empty($settings->bookingid)) {
            return false;
        }
        if (
            (int)($settings->type ?? MOD_BOOKING_OPTIONTYPE_DEFAULT) === MOD_BOOKING_OPTIONTYPE_SLOTBOOKING
            || !empty($settings->selflearningcourse)
        ) {
            return false;
        }
        // An option without stored dates reports its own start and end as a session with the id 0.
        $dates = array_filter($settings->sessions ?? [], fn($session) => !empty($session->id));
        return count($dates) > 1;
    }

    /**
     * Splits this booking option into one booking option per date.
     *
     * The option keeps its id, its first date (the one that starts first) and all of its bookings.
     * Every other date becomes a new booking option in the same booking instance: a copy of this
     * option with only this date, loaded the same way as copytotemplate() and the duplication do
     * (title, description, prices, teachers, custom fields, entities, the connected Moodle course...).
     * The new options start without bookings. Afterwards each option has exactly one date, so none
     * of them is a weekly date series (dayofweektime) any more.
     *
     * Nothing is changed if the option cannot be split, see can_be_split_into_optiondates().
     *
     * @return int[] the ids of the new booking options, empty if nothing was split
     */
    public function create_booking_options_from_optiondates(): array {
        global $DB;

        $settings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
        if (!self::can_be_split_into_optiondates($settings)) {
            return [];
        }
        $context = context_module::instance($this->cmid);
        $newoptionids = [];

        $transaction = $DB->start_delegated_transaction();
        try {
            // The indexes of the dates in the form data, the date that starts first comes first.
            $indexes = self::get_optiondate_indexes($this->get_option_data_for_split());
            $keptindex = array_shift($indexes);

            // First the copies, because they are loaded from the option while it still has all of its dates.
            foreach ($indexes as $index) {
                $newoption = $this->get_option_data_for_split();
                self::keep_only_optiondate($newoption, $index, true);
                // A new option: update() inserts a new record with a new unique identifier.
                $newoption->id = 0;
                $newoption->optionid = 0;
                $newoption->identifier = '';
                // Only the original option keeps the auto-creation marker.
                autocreateoption::strip_marker($newoption);
                $newoptionids[] = (int)self::update($newoption, $context);
            }

            // Now the option itself keeps only its first date, with the same optiondate id.
            // The date saving deletes the other dates of the option.
            $option = $this->get_option_data_for_split();
            self::keep_only_optiondate($option, $keptindex, false);
            self::update($option, $context);

            $transaction->allow_commit();
        } catch (Throwable $e) {
            // The option may already be cached with the dates it has lost in the rollback.
            self::purge_cache_for_option($this->optionid);
            $transaction->rollback($e);
        }

        return $newoptionids;
    }

    /**
     * The data of this option the way the option form loads it, ready for update().
     *
     * @return stdClass
     */
    private function get_option_data_for_split(): stdClass {
        $data = (object)[
            'fromtemplate' => false,
            'cmid' => $this->cmid,
            'id' => $this->optionid,
            'optionid' => $this->optionid,
            'bookingid' => $this->bookingid,
            // Do NOT set the copyoptionid, the option would be loaded as a duplicate (with a copy of its Moodle course).
            'copyoptionid' => 0,
            'oldcopyoptionid' => 0,
            'returnurl' => '',
        ];
        fields_info::set_data($data);
        return $data;
    }

    /**
     * The indexes of the dates in the form data of an option, sorted by the start of the dates.
     *
     * @param stdClass $data the form data of an option
     * @return int[]
     */
    private static function get_optiondate_indexes(stdClass $data): array {
        $starts = [];
        foreach (array_keys((array)$data) as $key) {
            if (preg_match('/^' . MOD_BOOKING_FORM_OPTIONDATEID . '(\d+)$/', $key, $matches)) {
                $index = (int)$matches[1];
                $starts[$index] = (int)($data->{MOD_BOOKING_FORM_COURSESTARTTIME . $index} ?? 0);
            }
        }
        // Sort by start; dates with the same start keep the order of their indexes.
        uksort($starts, fn($a, $b) => [$starts[$a], $a] <=> [$starts[$b], $b]);
        return array_keys($starts);
    }

    /**
     * Removes all dates but one from the form data of an option.
     *
     * The date keeps its index, so its entity and its custom fields stay with it.
     *
     * @param stdClass $data the form data of an option
     * @param int $keptindex the index of the date that is kept
     * @param bool $asnewdate true if the date is saved as a new date (for a new option)
     * @return void
     */
    private static function keep_only_optiondate(stdClass $data, int $keptindex, bool $asnewdate): void {
        $patterns = [
            // The date itself.
            '/^(?:optiondateid|coursestarttime|courseendtime|daystonotify)_(\d+)$/',
            // The entity of the date. The index 0 is the entity of the option itself, it is never removed.
            '/^local_entities_entity(?:id|area)_([1-9]\d*)$/',
            // The custom fields of the date.
            '/^(?:addcustomfield|customfieldid|customfieldname|customfieldvalue)_(\d+)_\d+$/',
        ];
        foreach (array_keys((array)$data) as $key) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $key, $matches) && (int)$matches[1] !== $keptindex) {
                    unset($data->{$key});
                }
            }
        }

        if ($asnewdate) {
            // The date and its custom fields are new records of the new option.
            $data->{MOD_BOOKING_FORM_OPTIONDATEID . $keptindex} = 0;
            foreach (array_keys((array)$data) as $key) {
                if (preg_match('/^customfieldid_' . $keptindex . '_\d+$/', $key)) {
                    $data->{$key} = 0;
                }
            }
        }

        $data->datescounter = 1;
        // A single date is no weekly date series.
        $data->dayofweektime = '';
    }

    /**
     * Apply filters.
     * Currently this function is not used.
     *
     * @return void
     */
    public function apply_filters() {
    }

    /**
     * Send message: Poll URL.
     *
     * @param array $userids the selected userids
     *
     * @return void
     */
    public function sendmessage_pollurl(array $userids) {
        global $DB;

        foreach ($userids as $userid) {
            // Use message controller to send the Poll URL to every selected user.
            $messagecontroller = new message_controller(
                MOD_BOOKING_MSGCONTRPARAM_SEND_NOW,
                MOD_BOOKING_MSGPARAM_POLLURL_PARTICIPANT,
                $this->cmid,
                $this->optionid,
                $userid,
                $this->bookingid
            );
            $messagecontroller->send_or_queue();
        }

        $dataobject = new stdClass();
        $dataobject->id = $this->optionid;
        $dataobject->pollsend = 1;

        $DB->update_record('booking_options', $dataobject);

        // After updating, we have to invalidate cache.
        cache_helper::invalidate_by_event('setbackoption', [$this->optionid]);
    }

    /**
     * Send message: Poll URL for teachers.
     *
     * @return void
     */
    public function sendmessage_pollurlteachers() {
        global $DB;

        $teachers = $DB->get_records(
            "booking_teachers",
            ["optionid" => $this->optionid, 'bookingid' => $this->bookingid]
        );

        foreach ($teachers as $teacher) {
            // Use message controller to send the Poll URL to teacher(s).
            $messagecontroller = new message_controller(
                MOD_BOOKING_MSGCONTRPARAM_SEND_NOW,
                MOD_BOOKING_MSGPARAM_POLLURL_TEACHER,
                $this->cmid,
                $this->optionid,
                $teacher->userid,
                $this->bookingid
            );
            $messagecontroller->send_or_queue();
        }
    }

    /**
     * Send notifications function for different types of notifications.
     * @param int $messageparam the message type
     * @param array $tousers
     * @param ?int $optiondateid optional (needed for session reminders only)
     * @throws coding_exception
     * @throws dml_exception
     */
    public function sendmessage_notification(int $messageparam, array $tousers = [], ?int $optiondateid = null) {

        $allusers = [];

        $bookingoption = singleton_service::get_instance_of_booking_option($this->cmid, $this->optionid);

        if (empty($bookingoption->id)) {
            // Abort, when we don't receive option.
            return;
        }

        $bookingoption->apply_tags(); // Do we need this here?

        if (!empty($tousers)) {
            foreach ($tousers as $currentuserid) {
                $tmpuser = new stdClass();
                $tmpuser->id = $currentuserid;
                $allusers[$currentuserid] = $tmpuser;
            }
        } else {
            // Send to all booked users if we have an empty $tousers array.
            // Also make sure that teacher reminders won't be send to booked users.
            $settings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
            $answers = singleton_service::get_instance_of_booking_answers($settings);
            $usersonlist = $answers->get_usersonlist();
            if (!empty($usersonlist) && $messageparam !== MOD_BOOKING_MSGPARAM_REMINDER_TEACHER) {
                foreach ($usersonlist as $currentuser) {
                    // Session slot options: the message about a session only goes to users who booked it.
                    if (
                        !empty($optiondateid)
                        && !slot_answer::user_booked_session($this->optionid, $optiondateid, (int)$currentuser->userid)
                    ) {
                        continue;
                    }
                    $tmpuser = new stdClass();
                    $tmpuser->id = $currentuser->userid;
                    $allusers[] = $tmpuser;
                }
            } else {
                $allusers = [];
            }
        }

        foreach ($allusers as $user) {
            $messagecontroller = new message_controller(
                MOD_BOOKING_MSGCONTRPARAM_SEND_NOW,
                $messageparam,
                $this->cmid,
                $this->optionid,
                $user->id,
                $this->bookingid,
                $optiondateid
            );
            $messagecontroller->send_or_queue();
        }
    }

    /**
     * Send a message to the user who has completed the booking option.
     * Triggered by the event bookingoption_completed and executed by the
     * function bookingoption_completed in observer.php
     *
     * @param int $userid
     * @throws coding_exception
     * @throws dml_exception
     */
    public function sendmessage_completed(int $userid) {

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($this->cmid);

        // We DO NOT send if global mail templates are activated for the instance.
        // We use the new global booking rules instead.
        if (isset($bookingsettings->mailtemplatessource) && $bookingsettings->mailtemplatessource == 1) {
            return;
        }

        $taskdata = [
            'userid' => $userid,
            'optionid' => $this->optionid,
            'cmid' => $this->cmid,
        ];

        $sendtask = new send_completion_mails();
        $sendtask->set_custom_data($taskdata);
        manager::queue_adhoc_task($sendtask);
    }

    /**
     * Get the user status as a string.
     *
     * @param int $userid userid of the user
     * @param ?int $statusparam optional statusparam if we already know it
     * @return string localized string of user status
     */
    public function get_user_status_string(int $userid, ?int $statusparam = null) {

        if ($statusparam === null) {
            $settings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
            $bookinganswers = singleton_service::get_instance_of_booking_answers($settings);
            $statusparam = $bookinganswers->user_status($userid);
        }

        switch ($statusparam) {
            case MOD_BOOKING_STATUSPARAM_BOOKED:
                $status = get_string('booked', 'booking');
                break;
            case MOD_BOOKING_STATUSPARAM_NOTBOOKED:
                $status = get_string('notbooked', 'booking');
                break;
            case MOD_BOOKING_STATUSPARAM_WAITINGLIST:
                $status = get_string('onwaitinglist', 'booking');
                break;
            default:
                $status = get_string('notbooked', 'booking');
                break;
        }

        return $status;
    }

    /**
     * Helper function for mustache template to return array with datestring and customfields
     *
     * @param object $bookingevent
     * @param int $descriptionparam
     * @param bool $withcustomfields
     * @param bool $forbookeduser
     * @param bool $ashtml
     * @param bool $removeonlinesessionlinks If this is true, then online session links
     * (like teams, zoom etc.) will be removed from the return array. This is necessary
     * when we use it in cached col_functions as the caching would destroy the logic of
     * the links anyway.
     *
     * @return array
     * @throws \dml_exception
     */
    public function return_array_of_sessions(
        $bookingevent = null,
        $descriptionparam = 0,
        $withcustomfields = false,
        $forbookeduser = false,
        $ashtml = false,
        $removeonlinesessionlinks = false
    ): array {

        // If we didn't set a $bookingevent (record from booking_optiondates) we retrieve all of them for this option.
        // Else, we check if there are sessions.
        // If not, we just use normal coursestart & endtime.
        if ($bookingevent) {
            $data = dates_handler::prettify_datetime($bookingevent->coursestarttime, $bookingevent->courseendtime);
            $data->id = $bookingevent->id;
            $sessions = [$data];
        } else {
            $sessions = dates_handler::return_dates_with_strings($this->settings, '', false, $ashtml);
        }

        $returnarray = [];

        foreach ($sessions as $date) {
            $returnsession = [
                'datestring' => $date->datestring,
            ];
            // 0 in a date id means it comes form normal course start & endtime.
            // Therefore, there can't be these customfields.
            if ($withcustomfields && $date->id !== 0) {
                // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
                // TODO: Can we cache this?
                // Filter the matching customfields.
                $returnsession['customfields'] = self::return_array_of_customfields(
                    $this->settings->sessioncustomfields,
                    $date->id,
                    $descriptionparam,
                    $forbookeduser,
                    $removeonlinesessionlinks
                );
            }
            if (
                class_exists('local_entities\entitiesrelation_handler')
                && $withcustomfields
            ) {
                $erhandler = new entitiesrelation_handler('mod_booking', 'optiondate', $date->id);
                $entity = $erhandler->get_instance_data($date->id);
                $entityid = $entity->id ?? 0;
                $entityurl = null; // Important: initialize!
                if (!empty($entityid)) {
                    $entityurl = new moodle_url('/local/entities/view.php', ['id' => $entityid]);
                }
                if (!empty($entity->parentname)) {
                    $entityfullname = "$entity->parentname ($entity->name)";
                } else if (!empty($entity->name)) {
                    $entityfullname = $entity->name;
                }
                if (!empty($entityurl) && !empty($entityfullname)) {
                    $returnsession['entitylink'] = html_writer::link(
                        $entityurl->out(false),
                        $entityfullname,
                        ['target' => '_blank']
                    );
                } else {
                    $returnsession['entitylink'] = null;
                }
            }

            if (!empty($date->htmlstring)) {
                $returnsession['htmlstring'] = $date->htmlstring;
            }

            $returnarray[] = $returnsession;
        }

        return $returnarray;
    }

    /**
     * Helper function to return array with name - value items for mustache templates
     * $fields must be records from booking_customfields
     * @param array $fields
     * @param int $sessionid
     * @param int $descriptionparam
     * @param bool $forbookeduser
     * @param bool $removeonlinesessionlinks If this is true, then online session links
     *      (like teams, zoom etc.) will be removed from the return array. This is necessary
     *      when we use it in cached col_functions as the caching would destroy the logic of
     *      the links anyway.
     * @return array
     */
    public static function return_array_of_customfields(
        $fields,
        $sessionid = 0,
        $descriptionparam = 0,
        $forbookeduser = false,
        $removeonlinesessionlinks = false
    ) {

        $returnarray = [];
        foreach ($fields as $field) {
            if ($field->optiondateid != $sessionid) {
                continue;
            }
            $settings = singleton_service::get_instance_of_booking_option_settings($field->optionid);
            $bookingoption = singleton_service::get_instance_of_booking_option($settings->cmid, $field->optionid);
            if (
                $value = $bookingoption->render_customfield_data(
                    $field,
                    $sessionid,
                    $descriptionparam,
                    $forbookeduser,
                    $removeonlinesessionlinks
                )
            ) {
                $returnarray[] = $value;
            }
        }
        return $returnarray;
    }

    /**
     * This function is meant to return the right name and value array for custom fields.
     * This is the place to return buttons etc. for special name, keys, like teams-meeting or zoom meeting.
     * @param stdClass $field
     * @param int $sessionid
     * @param int $descriptionparam
     * @param bool $forbookeduser
     * @param bool $removeonlinesessionlinks
     */
    public function render_customfield_data(
        $field,
        $sessionid = 0,
        $descriptionparam = 0,
        $forbookeduser = false,
        $removeonlinesessionlinks = false
    ) {

        // At first, we handle special meeting fields.
        // The regex will match ZoomMeeting, BigBlueButton-Meeting, Teams meeting etc.
        if (preg_match('/^((zoom)|(big.*blue.*button)|(teams)).*meeting$/i', $field->cfgname)) {
            if ($removeonlinesessionlinks) {
                // If they are turned off, we return null.
                return null;
            }
            // If the session is not yet about to begin, we show placeholder.
            return $this->render_meeting_fields($sessionid, $field, $descriptionparam, $forbookeduser);
        }

        // The value is entered by everybody who may edit the option and is put into the page as
        // html. Formatting is kept, everything that a browser would execute is removed.
        $value = clean_text((string)$field->value, FORMAT_HTML);

        switch ($field->cfgname) {
            case 'addcomment':
                return [
                    'name' => "",
                    'value' => $value,
                ];
            default:
                return [
                    'name' => "$field->cfgname: ",
                    'value' => $value,
                ];
        }
    }

    /**
     * Render meeting fields
     *
     * @param int $sessionid
     * @param stdClass $field
     * @param int $descriptionparam
     * @param bool $forbookeduser
     *
     * @return array
     */
    private function render_meeting_fields(
        int $sessionid,
        stdClass $field,
        int $descriptionparam,
        bool $forbookeduser = false
    ): array {

        global $CFG, $USER;

        $baseurl = $CFG->wwwroot;

        switch ($descriptionparam) {
            case MOD_BOOKING_DESCRIPTION_WEBSITE:
            case MOD_BOOKING_DESCRIPTION_OPTIONVIEW:
                // We don't want to show these Buttons at all if the user is not booked.
                if (
                    !$forbookeduser
                    || !slot_answer::user_booked_session($this->optionid, $sessionid, (int)$USER->id)
                ) {
                    return [
                        'name' => null,
                        'value' => get_string('onlineoptiondate', 'mod_booking'),
                    ];
                }
                // We are booked on the web site, we check if we show the real link.
                if (!$this->show_conference_link($sessionid)) {
                    // User is booked, if the user is booked, but event not yet open, we show placeholder with time to start.
                    return [
                        'name' => null,
                        'value' => get_string('linknotavailableyet', 'mod_booking'),
                    ];
                }
                // User is booked and event open, we return the button with the link to access, this is for the website.
                $label = self::get_meeting_field_label($field);
                // The stored value has to be a web address. It is entered by everybody who may edit
                // the option, so it is never put into the page as it is.
                $meetingurl = clean_param(trim((string)$field->value), PARAM_URL);
                $scheme = strtolower((string)parse_url($meetingurl, PHP_URL_SCHEME));
                if ($meetingurl === '' || !in_array($scheme, ['http', 'https'], true)) {
                    return [
                        'name' => null,
                        'value' => get_string('linknotvalid', 'mod_booking'),
                    ];
                }
                return [
                    'name' => null,
                    'value' => html_writer::link(
                        $meetingurl,
                        s($label),
                        ['class' => 'btn btn-secondary booking-meetinglink-btn']
                    ),
                ];
            case MOD_BOOKING_DESCRIPTION_CALENDAR:
                // Calendar is static, so we don't have to check for booked or not.
                // In all cases, we return the Teams-Button, going by the link.php.
                if ($forbookeduser) {
                    // User is booked, we show a button (for Moodle calendar ie).
                    $cm = $this->booking->cm;
                    $moodleurl = new moodle_url(
                        $baseurl . '/mod/booking/link.php',
                        [
                            'id' => $cm->id,
                            'optionid' => $this->optionid,
                            'action' => 'join',
                            'sessionid' => $sessionid,
                            'fieldid' => $field->id,
                        ]
                    );
                    $encodedlink = booking::encode_moodle_url($moodleurl);

                    return [
                            'name' => null,
                            'value' => html_writer::link(
                                $encodedlink,
                                s(self::get_meeting_field_label($field)),
                                ['class' => 'btn btn-secondary booking-meetinglink-btn']
                            ),
                    ];
                } else {
                    return [];
                }
            case MOD_BOOKING_DESCRIPTION_ICAL:
                // User is booked, for ical no button but link only.
                // For ical, we don't check for booked as it's always booked only.
                $cm = $this->booking->cm;
                $link = new moodle_url(
                    $baseurl . '/mod/booking/link.php',
                    ['id' => $cm->id,
                                'optionid' => $this->optionid,
                                'action' => 'join',
                                'sessionid' => $sessionid,
                                'fieldid' => $field->id,
                    ]
                );
                $link = $link->out(false);
                return [
                        'name' => null,
                        'value' => s(self::get_meeting_field_label($field)) . ": $link",
                ];
            case MOD_BOOKING_DESCRIPTION_MAIL:
                // For the mail placeholder {bookingdetails} no button but link only.
                // However, we can use HTML links in mails.
                $cm = $this->booking->cm;
                $link = new moodle_url(
                    $baseurl . '/mod/booking/link.php',
                    ['id' => $cm->id,
                        'optionid' => $this->optionid,
                        'action' => 'join',
                        'sessionid' => $sessionid,
                        'fieldid' => $field->id,
                    ]
                );
                $link = $link->out(false);
                $fieldname = self::get_meeting_field_label($field);
                return [
                    'name' => null,
                    'value' => html_writer::link($link, s($fieldname), ['target' => '_blank']),
                ];
            default:
                return [];
        }
    }

    /**
     * The label of a meeting field of an option date, the same wherever the field is shown.
     * Preset names (zoommeeting, teamsmeeting, ...) are lang string keys, free-text names are shown as entered.
     *
     * @param stdClass $field the custom field of the option date
     * @return string the label, not yet escaped
     */
    private static function get_meeting_field_label(stdClass $field): string {
        $name = (string)$field->cfgname;
        return get_string_manager()->string_exists($name, 'mod_booking')
            ? get_string($name, 'mod_booking')
            : $name;
    }

    /**
     * Returns the conference link of this option that is stored for a session.
     * The link is only looked up among the fields of this option and this session: the caller
     * checks with show_conference_link() that the user may get the links of exactly these.
     *
     * @param int $sessionid id of the option date, 0 for a link of the option itself
     * @param int $fieldid id of the field with the link; if empty, the field is found by its name
     * @param string $meetingtype name of the field with the link
     * @return string the stored link, empty if there is none for this option and session
     */
    public function get_conference_link(int $sessionid = 0, int $fieldid = 0, string $meetingtype = ''): string {
        global $DB;

        $conditions = ['optionid' => (int)$this->optionid, 'optiondateid' => $sessionid];
        if (!empty($fieldid)) {
            $conditions['id'] = $fieldid;
        } else {
            $conditions['cfgname'] = $meetingtype;
        }

        $customfields = $DB->get_records('booking_customfields', $conditions);
        $customfield = array_pop($customfields);

        return empty($customfield) ? '' : (string)$customfield->value;
    }

    /**
     * Whether the user is redirected to the conference link of this option (or of one of its dates) right now.
     * Why not is told by {@see self::get_conference_link_status()}.
     *
     * @param ?int $sessionid id of the option date, empty for the dates of the option itself
     *
     * @return bool
     */
    public function show_conference_link(?int $sessionid = null): bool {
        return $this->get_conference_link_status($sessionid) === self::CONFERENCELINK_OPEN;
    }

    /**
     * Tells whether the current user gets the conference link of this option (or of one of its dates) right
     * now, and if not, why. The link is open for booked users from 15 minutes (hardcoded) before the start
     * until the end of the date.
     *
     * The checks run from "who" to "when": a user who is not booked learns nothing about the dates.
     * For the two time related results, secondstostart or secondspassed of this instance are set.
     *
     * @param ?int $sessionid id of the option date, empty for the dates of the option itself
     *
     * @return string one of the CONFERENCELINK_ constants of this class
     */
    public function get_conference_link_status(?int $sessionid = null): string {

        global $USER;

        $this->secondstostart = null;
        $this->secondspassed = null;

        // First check if user is really booked.
        $bookinganswers = booking_answers::get_instance_from_optionid($this->optionid);

        if ($bookinganswers->user_status($USER->id) != MOD_BOOKING_STATUSPARAM_BOOKED) {
            return self::CONFERENCELINK_NOTBOOKED;
        }

        if (!$sessionid) {
            $start = (int)$this->settings->coursestarttime;
            $end = (int)$this->settings->courseendtime;
            if (empty($start) && empty($end)) {
                // An option without dates has no time at which a link could open.
                return self::CONFERENCELINK_DATENOTFOUND;
            }
        } else {
            // Links in mails and calendars are older than the page: the date may be gone by now.
            $session = $this->settings->sessions[$sessionid] ?? null;
            if (empty($session)) {
                return self::CONFERENCELINK_DATENOTFOUND;
            }
            // For session slot options, the user must have booked this very session (slot).
            if (!slot_answer::user_booked_session($this->optionid, $sessionid, (int)$USER->id)) {
                return self::CONFERENCELINK_NOTBOOKED;
            }
            $start = (int)$session->coursestarttime;
            $end = (int)$session->courseendtime;
        }

        $now = time();

        if ($end <= $now) {
            $this->secondspassed = $now - $start;
            return self::CONFERENCELINK_OVER;
        }

        if ($start >= $now + self::CONFERENCELINK_MINUTESBEFORE * MINSECS) {
            $this->secondstostart = $start - $now;
            return self::CONFERENCELINK_NOTOPENYET;
        }

        return self::CONFERENCELINK_OPEN;
    }

    /**
     * Takes the user on the notification list or off it, depending on the actual status at the moment.
     * Returns the status and error, if there is any.
     *
     * @param int $userid
     * @param int $optionid
     * @return array
     */
    public static function toggle_notify_user(int $userid, int $optionid) {

        global $USER, $DB;

        $error = '';
        $status = null;

        $booking = singleton_service::get_instance_of_booking_by_optionid($optionid);

        $context = context_module::instance($booking->cmid);

         // If the given user tries this for somebody else, the user has to have the rights of access.
        if (
            $USER->id != $userid
            && !has_capability('mod/booking:subscribeusers', $context)
        ) {
            $status = 0;
            $optionid = 0;
            $error = get_string('accessdenied', 'mod_booking');
        } else {
            // If the user does this for herself or she has the right to do it for others, we toggle the state.

            // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
            /* booking_bookit::answer_booking_option('option', $optionid, MOD_BOOKING_STATUSPARAM_NOTIFYMELIST, $userid); */
            $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
            $bookinganswer = singleton_service::get_instance_of_booking_answers($settings);

            if (!$bookinganswer->user_on_notificationlist($userid)) {
                self::write_user_answer_to_db(
                    $booking->id,
                    0,
                    $userid,
                    $optionid,
                    MOD_BOOKING_STATUSPARAM_NOTIFYMELIST
                );
                $status = 1;
            } else {
                // Should we fetch the answerid before the deletion?
                self::booking_history_insert(
                    MOD_BOOKING_STATUSPARAM_DELETED,
                    0,
                    $optionid,
                    $booking->id,
                    $userid
                );
                // As the deletion here has no further consequences, we can do it directly in DB.
                $DB->delete_records(
                    'booking_answers',
                    ['userid' => $userid,
                                    'optionid' => $optionid,
                                    'waitinglist' => MOD_BOOKING_STATUSPARAM_NOTIFYMELIST,
                    ]
                );
                // Do not forget to purge cache afterwards.
                self::purge_cache_for_answers($optionid);

                $status = 0;
            }
        }

        return [
            'status' => $status,
            'optionid' => $optionid,
            'error' => $error,
        ];
    }

    /**
     * Returns true if the given option is in the user's favorites preference.
     *
     * @param int $userid
     * @param int $optionid
     * @return bool
     */
    public static function user_has_favorite(int $userid, int $optionid): bool {
        if ($userid <= 0 || $optionid <= 0) {
            return false;
        }

        $favorites = self::get_user_favorite_optionids($userid);
        return in_array($optionid, $favorites, true);
    }

    /**
     * Takes the user on/off the favorites list (stored in user preference bookingoptionfavorites).
     * Returns current status and optional error.
     *
     * @param int $userid
     * @param int $optionid
     * @return array
     */
    public static function toggle_favorite_user(int $userid, int $optionid): array {
        global $USER;

        $error = '';
        $status = null;

        if (!isloggedin() || isguestuser()) {
            return [
                'status' => 0,
                'optionid' => 0,
                'error' => get_string('accessdenied', 'mod_booking'),
            ];
        }

        // Favorites are always user-specific. Toggling for a different user is not allowed.
        if ($USER->id != $userid || $optionid <= 0) {
            return [
                'status' => 0,
                'optionid' => 0,
                'error' => get_string('accessdenied', 'mod_booking'),
            ];
        }

        $favorites = self::get_user_favorite_optionids($userid);

        if (in_array($optionid, $favorites, true)) {
            $favorites = array_values(array_filter($favorites, fn(int $id): bool => $id !== $optionid));
            $status = 0;
        } else {
            $favorites[] = $optionid;
            $status = 1;
        }

        self::set_user_favorite_optionids($userid, $favorites);

        return [
            'status' => $status,
            'optionid' => $optionid,
            'error' => $error,
        ];
    }

    /**
     * Read and normalize favorite option ids from user preference bookingoptionfavorites.
     *
     * @param int $userid
     * @return array
     */
    public static function get_user_favorite_optionids(int $userid): array {
        $rawvalue = get_user_preferences('bookingoptionfavorites', '[]', $userid);
        if (!is_string($rawvalue) || $rawvalue === '') {
            return [];
        }

        $decoded = json_decode($rawvalue, true);
        if (!is_array($decoded)) {
            return [];
        }

        return self::normalize_favorite_optionids($decoded);
    }

    /**
     * Persist favorite option ids as JSON array in user preference bookingoptionfavorites.
     *
     * @param int $userid
     * @param array $optionids
     * @return void
     */
    private static function set_user_favorite_optionids(int $userid, array $optionids): void {
        $normalized = self::normalize_favorite_optionids($optionids);
        set_user_preference('bookingoptionfavorites', json_encode($normalized), $userid);
    }

    /**
     * Normalize favorites list to unique, positive integers and keep insertion order.
     *
     * @param array $optionids
     * @return array
     */
    private static function normalize_favorite_optionids(array $optionids): array {
        $normalized = [];

        foreach ($optionids as $optionid) {
            if (!is_numeric($optionid)) {
                continue;
            }

            $candidate = (int)$optionid;
            if ($candidate <= 0 || in_array($candidate, $normalized, true)) {
                continue;
            }

            $normalized[] = $candidate;
        }

        return $normalized;
    }

    /**
     * Function to cancel a booking option.
     * This does not delete, but only makes in unbookable and specially marked.
     *
     * @param int $optionid
     * @param string $cancelreason
     * @param bool $undo
     * @param array $userstocancel
     * @return void
     */
    public static function cancelbookingoption(
        int $optionid,
        string $cancelreason = '',
        bool $undo = false,
        array $userstocancel = []
    ) {

        global $DB, $USER;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $now = time();

        $record = $DB->get_record('booking_options', ['id' => $optionid]);

        // Add reason to internal notes.

        if (!$undo) {
            $record->status = 1;
            [$date] = explode(' - ', dates_handler::prettify_optiondates_start_end($now, 0, current_language()));
            $userstring = "$USER->firstname $USER->lastname";
            $record->annotation .= " <br> " . $date;
            $record->annotation .= " <br> " . get_string('usergavereason', 'mod_booking', $userstring);
            $record->annotation .= " <br>  " . $cancelreason . "<br>";
        } else {
            $record->status = 0;
        }

        // Update booking settings.

        $DB->update_record('booking_options', $record);

        $context = context_module::instance($settings->cmid);

        /* Fixed: We do not trigger bookingoption_updated here, because we do no want to trigger
        both change notifications and cancelling notifications at once. */

        if (!$undo) {
            $context = context_module::instance($settings->cmid);
            $eventdata = [
                'context' => $context,
                'objectid' => $optionid,
                // Userid is the user who triggered the cancellation (actor).
                'userid' => $USER->id,
                'other' => [
                    'userstotreat' => $userstocancel ?? [],
                ],
            ];
            // When exactly one user is cancelled, set relateduserid to that affected user (receiver).
            // For multi-user cancellations there is no single receiver, so relateduserid stays unset.
            if (!empty($userstocancel) && count($userstocancel) === 1) {
                $eventdata['relateduserid'] = (int) reset($userstocancel);
            }
            $event = \mod_booking\event\bookingoption_cancelled::create($eventdata);
            $event->trigger();
            // Deletion of booking answers and calendar events needs to happen in event observer.
        } else {
            // The option takes place again, so it gets back the calendar events that were deleted when it was
            // cancelled: the course or site events and the events of the teachers. The bookings were deleted with
            // the cancellation, so there are no events of booked users to restore.
            // The settings singleton has to know that the option is no longer cancelled before the events are created.
            self::purge_cache_for_option($optionid);
            calendar_helper::option_create_instance_and_teacher_calendar_events($optionid);
        }

        // At the end, we have to invalidate caches!
        self::purge_cache_for_option($optionid);
    }

    /**
     * Helper function to get the quota of consumed sessions
     * or of consumed time (for events with no sessions or with one session only).
     * For events with neither sessions nor coursestarttime nor endtime,
     * the consumed quota will always be 0.
     *
     * @param int $optionid
     * @return float $consumedquota 0.0 = nothing consumed, 0.5 half consumed, 1.0 completely consumed
     *
     */
    public static function get_consumed_quota(int $optionid) {

        $optionsettings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $now = time();
        $consumedquota = 0.0;

        if (empty($optionsettings->sessions)) {
            return $consumedquota;
        }

        if (count($optionsettings->sessions) == 1) {
            // Single-session.
            $session = reset($optionsettings->sessions);

            // If there's only one session and it's already over, then we count it as consumed.
            if ($session->courseendtime < $now) {
                $consumedquota = 1.0;
            } else if ($session->coursestarttime > $now) {
                // If it has not yet started, the quota is 0.
                $consumedquota = 0;
            } else {
                // Overall duration of the single session.
                $sessionduration = $session->courseendtime - $session->coursestarttime;
                // Consumed duration of the single session.
                $consumedduration = $now - $session->coursestarttime;
                // Now calculate consumed quota.
                $consumedquota = (float) round($consumedduration / $sessionduration, 2);
            }
        } else {
            // Multi-session.
            $sessioncount = count($optionsettings->sessions);
            // Count consumed sessions.
            $consumedsessioncount = 0;
            foreach ($optionsettings->sessions as $session) {
                if ($session->courseendtime < $now) {
                    $consumedsessioncount++;
                }
            }
            // Now calculate consumed quota.
            $consumedquota = (float) round($consumedsessioncount / $sessioncount, 2);
        }

        return $consumedquota;
    }

    /**
     * Helper function to get HTML for a progressbar showing the consumed quota.
     *
     * @param int $optionid option id
     * @param string $barcolor the bootstrap color for the progress bar, e.g. "primary", "success", "info", "danger"...
     * @param string $percentagecolor the bootstrap color for the percentage label, e.g. "primary", "success", "info", "danger"...
     * @param bool $collapsible if true the progress bar can be collapsed, default is true
     *
     * @return string $html the HTML containing the progress bar
     */
    public static function get_progressbar_html(
        int $optionid,
        string $barcolor = "primary",
        string $percentagecolor = "white",
        bool $collapsible = true
    ) {

        $html = '';
        $icon = "<i class='fa fa-hourglass' aria-hidden='true'></i>";

        $alreadypassed = get_string('alreadypassed', 'mod_booking');
        $consumedpercentage = self::get_consumed_quota($optionid) * 100;
        if ($consumedpercentage > 0 && $consumedpercentage <= 100) {
            $progressbar =
                "<div class='progress'>
                    <div class='progress-bar progress-bar-striped bg-$barcolor' role='progressbar'
                    style='width: $consumedpercentage%' aria-valuenow='$consumedpercentage'
                    aria-valuemin='0' aria-valuemax='100'>
                        <span class='text-$percentagecolor'>$consumedpercentage%</span>
                    </div>
                </div>";

            if ($collapsible) {
                // Show collapsible progressbar.
                $html .=
                    "<p class='mb-0 mt-1'>
                        $icon <a data-toggle='collapse' data-bs-toggle='collapse'
                        href='#progressbarContainer$optionid' role='button'
                        aria-expanded='false' aria-controls='progressbarContainer$optionid'>$alreadypassed: $consumedpercentage%</a>
                    </p>
                    <div class='collapse' id='progressbarContainer$optionid'>
                        $progressbar
                    </div>";
            } else {
                // Show progressbar with a label.
                $html .=
                    "<div class='progressbar-label mb-0 mt-1'>
                        $icon $alreadypassed:
                    </div>
                    $progressbar";
            }
        }

        return $html;
    }

    /**
     * Helper function to purge cache for a booking option.
     * @param int $optionid
     */
    public static function purge_cache_for_option(int $optionid) {

        cache_helper::purge_by_event('setbackoptionstable');
        cache_helper::purge_by_event('setbackmyoptionstable');
        cache_helper::invalidate_by_event('setbackoptionsettings', [$optionid]);

        // We also need to destroy outdated singletons.
        singleton_service::destroy_booking_option_singleton($optionid);

        // At the end, we re-write into singleton.
        singleton_service::get_instance_of_booking_option_settings($optionid);

        // We also purge the answers cache (which also targeted-purges the option-level entity
        // occupancy cache).
        self::purge_cache_for_answers($optionid);

        if (class_exists('local_entities\entitiesrelation_handler')) {
            global $DB;
            cache_helper::purge_by_event('purgecachedentities');

            // Normal options can link entities at optiondate level, so targeted-purge the
            // occupancy cache of each optiondate's entity as well.
            $optiondateids = $DB->get_fieldset_select('booking_optiondates', 'id', 'optionid = ?', [$optionid]);
            if (entities_compat::has_capacity_support()) {
                foreach ($optiondateids as $optiondateid) {
                    (new \local_entities\entitiesrelation_handler('mod_booking', 'optiondate', (int)$optiondateid))
                        ->purge_dates_cache();
                }
            }
        }
    }

    /**
     * Helper function to purge cache for a booking option.
     * @param int $optionid
     */
    public static function purge_cache_for_answers(int $optionid) {

        // Behaviour unchanged: the system-wide broadcasts plus the option-scoped refresh.
        // The two parts are also callable on their own (see refresh_answers_for_option()
        // and broadcast_answer_caches()) so bulk operations can refresh each option but
        // broadcast only once. The order of these independent cache clears does not affect
        // the final state; the answers rebuild inside the refresh still runs last.
        self::broadcast_answer_caches();
        self::refresh_answers_for_option($optionid);
    }

    /**
     * Invalidate and rebuild the answer caches that belong to ONE booking option.
     *
     * This is the option-scoped part of {@see self::purge_cache_for_answers()} and does
     * NOT touch the system-wide caches (session answers / booked-user table / my-options
     * table). Use it together with {@see self::broadcast_answer_caches()} when a bulk
     * operation refreshes many options but should broadcast only once.
     *
     * @param int $optionid
     */
    public static function refresh_answers_for_option(int $optionid) {

        cache_helper::invalidate_by_event('setbackoptionsanswers', [$optionid]);
        // When we set back the booking_answers...
        // ... we have to make sure it's also deleted in the singleton service.
        singleton_service::destroy_booking_answers($optionid);

        // The option list (local_wunderbyte_table) caches its rendered rows application-wide and
        // only refreshes on this explicit event - without it, a row's button/availability state
        // (e.g. "Book now" vs "Start") stays stale indefinitely, even across full page reloads.
        cache_helper::purge_by_event('changesinwunderbytetable');

        // Slot booking keeps its own per-request cache of booked ranges (populated by whatever
        // availability check ran before this write - e.g. hard_block()/is_available() during the
        // booking flow itself); it must be cleared here too, or a slot option's occupancy/count
        // stays stale for the rest of this request after a book/cancel/waitlist-promote action.
        slot_availability::clear_request_cache($optionid);

        // At the end, we re-write into singleton.
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        singleton_service::get_instance_of_booking_answers($settings);

        // Booked slots feed the entity occupancy of this option's entity, so a changed answer must
        // targeted-purge that entity's occupancy cache (resolved option -> entity by the handler).
        if (entities_compat::has_capacity_support()) {
            (new \local_entities\entitiesrelation_handler('mod_booking', 'option', $optionid))->purge_dates_cache();
        }
    }

    /**
     * Purge the system-wide caches that derive from booking answers: the session answers
     * cache, the booked-user table and the my-options table. These are not option-scoped,
     * so they only need to be purged once regardless of how many options changed.
     */
    public static function broadcast_answer_caches() {
        cache_helper::purge_by_event('setbacksessionanswers');
        singleton_service::destroy_answers_for_all_users();
        cache_helper::purge_by_event('setbackbookedusertable');
        cache_helper::purge_by_event('setbackmyoptionstable');
    }

    /**
     * Return the cancel until date for an option.
     * This is calculated by the corresponding setting in booking instance
     * and the coursestarttime.
     *
     * If the config setting booking/canceldependenton is set to "semesterstart"
     * then we use the semester start instead of coursestarttime.
     *
     * @param int $optionid
     * @return int
     */
    public static function return_cancel_until_date($optionid) {

        try {
            $optionsettings = singleton_service::get_instance_of_booking_option_settings($optionid);
            $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($optionsettings->cmid);
        } catch (Throwable $e) {
            return 0;
        }

        // If the option itself has a canceluntil date, we always use this one.
        if (!empty($optionsettings->canceluntil)) {
            return (int)$optionsettings->canceluntil;
        }

        // A fixed cancellation date of the booking instance does not depend on any date of the booking option.
        // So it is applied before the start time is looked at: booking options without dates (e.g. subscriptions)
        // have no start time and would get no cancellation date otherwise.
        if (
            isset($bookingsettings->cancelrelativedate)
            && $bookingsettings->cancelrelativedate == MOD_BOOKING_CANCANCELBOOK_ABSOLUTE
            && !empty($bookingsettings->allowupdatetimestamp)
        ) {
            return (int)$bookingsettings->allowupdatetimestamp;
        }

        $canceluntil = 0;

        // From here on the cancellation date is relative to a date of the booking option (or of the semester).
        // Default: We use the booking option coursestarttime field.
        $starttime = $optionsettings->coursestarttime;

        if (empty($starttime)) {
            return 0;
        }

        // We check on which date field it's dependent on.
        if (get_config('booking', 'canceldependenton') == "semesterstart") {
            if (!empty($bookingsettings->semesterid)) {
                $semester = new semester($bookingsettings->semesterid);
                $starttime = $semester->startdate;
                if (empty($starttime)) {
                    throw new moodle_exception("Setting 'booking/canceldependenton' is dependent on semester start " .
                        "but no semester could be found.");
                }
            } else {
                throw new moodle_exception("Setting 'booking/canceldependenton' is dependent on semester start " .
                        "but no semester could be found.");
            }
        } else if (
            get_config('booking', 'canceldependenton') == "bookingopeningtime"
            && !empty($optionsettings->bookingopeningtime)
        ) {
            $starttime = $optionsettings->bookingopeningtime;
        } else if (
            get_config('booking', 'canceldependenton') == "bookingclosingtime"
            && !empty($optionsettings->bookingclosingtime)
        ) {
            $starttime = $optionsettings->bookingclosingtime;
        } else {
            // For 'coursestarttime', which is the default, we need to make sure that self-learning courses are not affected (#684).
            // Self-learning courses use 'coursestarttime' as sorting date only. It's not used as actual start of the course.
            if (!empty($optionsettings->selflearningcourse)) {
                return 0;
            }
        }

        $allowupdatedays = $bookingsettings->allowupdatedays;
        if (
            !empty($bookingsettings->cancelrelativedate) &&
            $bookingsettings->cancelrelativedate == 1 &&
            isset($allowupdatedays) &&
            $allowupdatedays != 10000 &&
            !empty($starttime)
        ) {
            // Different string depending on plus or minus.
            if ($allowupdatedays == 0) {
                // We cancel exact until (option's) start time.
                return $starttime;
            } else if ($allowupdatedays > 0) {
                $allowupdatedays--; // Value over 0 means days before $startdays.
                $datestring = "midnight - $allowupdatedays days";
            } else {
                $allowupdatedays = abs($allowupdatedays);
                $allowupdatedays++;
                $datestring = "midnight + $allowupdatedays days"; // Midnight reduces the time to 00:00 of same day.
            }
            $canceluntil = strtotime($datestring, $starttime);
        }

        return $canceluntil;
    }

    /**
     * Helper function to check if an option allows overbooking.
     *
     * @param int $optionid
     * @param int $userid if not provided, use logged-in $USER->id
     * @return bool true if overbooking is allowed
     */
    public static function option_allows_booking_for_user(int $optionid, int $userid = 0): bool {

        if (empty($userid)) {
            global $USER;
            $userid = $USER->id;
        }

        /* If the global setting to allow overbooking is on, we still need to check
        if the current user has the capability to overbook. */
        if (
            get_config('booking', 'allowoverbooking')
            && has_capability('mod/booking:canoverbook', context_system::instance())
        ) {
            return true;
        }

        // Else we check availability conditions.
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $boinfo = new bo_info($settings);
        [$id, $isavailable, $description] = $boinfo->is_available($settings->id, $userid, true);
        if (
            // If the only thing blocking is a confirmation, the bookit button or the price, we allow overbooking.
            in_array(
                $id,
                [
                    // Whether the acting user may book for someone else is checked by the booking flow itself.
                    // Here we book on behalf of the system (eg. waiting list, enrolment sync, other options),
                    // so this condition must not block.
                    MOD_BOOKING_BO_COND_ALLOWEDTOBOOKFORUSER,
                    MOD_BOOKING_BO_COND_BOOKITBUTTON,
                    MOD_BOOKING_BO_COND_PRICEISSET,
                    MOD_BOOKING_BO_COND_CONFIRMATION,
                    MOD_BOOKING_BO_COND_CONFIRMBOOKIT,
                    MOD_BOOKING_BO_COND_ASKFORCONFIRMATION,
                    MOD_BOOKING_BO_COND_CONFIRMASKFORCONFIRMATION,
                ]
            )
            // Note, if it's fully booked then usually the MOD_BOOKING_BO_COND_FULLYBOOKED will block.
            // But for example, a user could have a setup where MOD_BOOKING_BO_COND_FULLYBOOKED is combined with an OR operator.
            // In this case, it will only block if the first condition is not met.
        ) {
            return true;
        }
        // By default, overbooking is never allowed.
        return false;
    }

    /**
     * Date range of a booking option for the suggestions of the booking option autocomplete:
     * start of the first date until end of the last date (coursestarttime - courseendtime).
     *
     * Formatted in the language and timezone of the current user. The date is shown only once
     * when start and end are on the same day. Options without dates return an empty string,
     * so the template can leave the line out.
     *
     * @param int $coursestarttime Start of the first date (0 if the option has no dates).
     * @param int $courseendtime End of the last date (0 if the option has no dates).
     * @return string
     */
    public static function get_suggestion_dates(int $coursestarttime, int $courseendtime): string {
        if (empty($coursestarttime)) {
            return '';
        }
        return dates_handler::prettify_optiondates_start_end(
            $coursestarttime,
            $courseendtime,
            current_language(),
            false
        );
    }

    /**
     * HTML of one booking option as shown in the booking option autocomplete (title with prefix, id,
     * booking instance and date range), for the 'valuehtmlcallback' of the form elements.
     *
     * It renders the same template with the same fields as the ajax suggestions built from
     * {@see self::load_booking_options_filtered()}, so a chosen option looks like its suggestion.
     *
     * @param int $optionid Id of the booking option, 0 if nothing is selected.
     * @return string
     */
    public static function get_suggestion_html(int $optionid): string {
        global $OUTPUT;

        if (empty($optionid)) {
            return get_string('choose...', 'mod_booking');
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $instancename = '';
        if (!empty($settings->cmid)) {
            $instancename = singleton_service::get_instance_of_booking_settings_by_cmid($settings->cmid)->name ?? '';
        }

        return $OUTPUT->render_from_template('mod_booking/form_booking_options_selector_suggestion', [
            'id' => $settings->id,
            'titleprefix' => $settings->titleprefix,
            'text' => $settings->text,
            'instancename' => $instancename,
            'dates' => self::get_suggestion_dates((int)$settings->coursestarttime, (int)$settings->courseendtime),
        ]);
    }

    /**
     * Function to lazyload a list of booking options for autocomplete.
     *
     * @param string $query
     * @return array
     */
    public static function load_booking_options(string $query) {
        return self::load_booking_options_filtered($query, 0, 0);
    }

    /**
     * Whether users can be transferred into this booking option.
     *
     * Cancelled booking options (status 1) and completely invisible ones are no targets. Options that
     * are visible with a direct link only (MOD_BOOKING_OPTION_VISIBLEWITHLINK) stay possible targets.
     * The same rule is applied in SQL by the $onlytransfertargets filter of
     * {@see self::load_booking_options_filtered()}; keep the two in sync.
     *
     * @param int $optionid
     * @return bool
     */
    public static function is_possible_transfer_target(int $optionid): bool {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (empty($settings->id)) {
            return false;
        }
        return (int)$settings->status !== 1
            && (int)$settings->invisible !== MOD_BOOKING_OPTION_INVISIBLE;
    }

    /**
     * Function to lazyload a list of booking options for autocomplete with optional instance filters.
     *
     * @param string $query
     * @param int $bookingid Optional booking instance id filter
     * @param int $cmid Optional course module id filter
     * @param bool $onlyfuture If true, options that have already ended are left out. Options without
     *                         dates (courseendtime 0) are kept, because they are never "in the past".
     * @param bool $onlytransfertargets If true, cancelled and completely invisible options are left out,
     *                         see {@see self::is_possible_transfer_target()}.
     * @return array
     */
    public static function load_booking_options_filtered(
        string $query,
        int $bookingid = 0,
        int $cmid = 0,
        bool $onlyfuture = false,
        bool $onlytransfertargets = false
    ) {

        global $DB;

        $values = explode(' ', $query);
        $params = [];

        if (empty($bookingid) && !empty($cmid)) {
            $cmparams = [
                'cmid' => $cmid,
                'modname' => 'booking',
            ];
            $bookingid = (int)$DB->get_field_sql(
                "SELECT b.id
                   FROM {booking} b
                   JOIN {course_modules} cm ON cm.instance = b.id
                   JOIN {modules} m ON m.id = cm.module
                  WHERE cm.id = :cmid
                    AND m.name = :modname",
                $cmparams
            );
        }

        // The nullable columns are coalesced: CONCAT (MySQL/MariaDB) and || (PostgreSQL) return NULL as soon as
        // one operand is NULL, so an option without titleprefix (imports, webservices, generator) would never
        // match the search.
        $fullsql = $DB->sql_concat(
            '\' \'',
            'bo.id',
            '\' \'',
            'COALESCE(bo.titleprefix, \'\')',
            '\' \'',
            'bo.text',
            '\' \'',
            'COALESCE(b.name, \'\')',
            '\' \''
        );

        $sql = "SELECT * FROM (
                    SELECT bo.id, bo.titleprefix, bo.text, bo.coursestarttime, bo.courseendtime, bo.status,
                           bo.invisible, b.name instancename,
                           $fullsql AS fulltextstring
                    FROM {booking_options} bo
                    LEFT JOIN {booking} b
                    ON bo.bookingid = b.id
                ) AS fulltexttable";

        // All conditions are collected first and joined with AND, so none of them has to
        // know whether it is the first one (and has to write the WHERE).
        $wheres = [];

        if (!empty($bookingid)) {
            $wheres[] = "id IN (SELECT bo2.id FROM {booking_options} bo2 WHERE bo2.bookingid = :bookingidfilter)";
            $params['bookingidfilter'] = $bookingid;
        }

        if ($onlyfuture) {
            // Same notion of "future" as the futureonly argument of the shortcodes (courseendtime > now),
            // plus options without any dates, which have courseendtime 0 (or NULL) and are never over.
            $wheres[] = "(COALESCE(courseendtime, 0) = 0 OR courseendtime > :now)";
            $params['now'] = time();
        }

        if ($onlytransfertargets) {
            // Cancelled options have status 1. Of the three visibility values only "invisible" is left
            // out; options that are visible with a direct link stay.
            $wheres[] = "status <> 1 AND invisible <> :invisiblevalue";
            $params['invisiblevalue'] = MOD_BOOKING_OPTION_INVISIBLE;
        }

        if (!empty($query)) {
            // We search for every word extra to get better results.
            $counter = 1;
            foreach ($values as $value) {
                $wheres[] = $DB->sql_like('fulltextstring', ':param' . $counter, false);
                // If it's numeric, we search for the full number - so we need to add blanks.
                $params['param' . $counter] = is_numeric($value) ? "% $value %" : "%$value%";
                $counter++;
            }
        }

        if (!empty($wheres)) {
            $sql .= " WHERE " . implode(" AND ", $wheres);
        }

        // We don't return more than 100 records, so we don't need to fetch more from db.
        $sql .= " limit 102";

        $rs = $DB->get_recordset_sql($sql, $params);
        $count = 0;
        $list = [];

        foreach ($rs as $record) {
            $optiondata = (object)[
                'id' => $record->id,
                'titleprefix' => $record->titleprefix,
                'text' => $record->text,
                'instancename' => $record->instancename,
                'dates' => self::get_suggestion_dates((int)$record->coursestarttime, (int)$record->courseendtime),
            ];

            $count++;
            $list[$record->id] = $optiondata;
        }

        $rs->close();

        return [
            'warnings' => count($list) > 100 ? get_string('toomanytoshow', 'mod_booking', '> 100') : '',
            'list' => count($list) > 100 ? [] : $list,
        ];
    }

    /**
     * Helper function to generate mailto-Link for all booked users of a booking option.
     * TO: The teacher sending the mail (logged in user by default).
     * BCC: The booked participants of the booking option.
     *
     * @param int $optionid
     * @return string the mailto link - will be empty if there are no booked users
     */
    public static function get_mailto_link_for_partipants(int $optionid): string {
        global $USER;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $answers = singleton_service::get_instance_of_booking_answers($settings);
        $bookedusers = $answers->get_usersonlist();

        // Use the booking option title as subject.
        $subject = str_replace(' ', '%20', $settings->get_title_with_prefix());

        if (empty($bookedusers)) {
            return '';
        }

        $teachersstring = '';
        if (!empty($settings->teachers)) {
            foreach ($settings->teachers as $t) {
                if (!empty($t->email) && ($t->email != $USER->email)) {
                    $teachersstring .= "$t->email;";
                }
            }
            if ($teachersstring) {
                $teachersstring = trim($teachersstring, ';');
                $teachersstring = "cc=$teachersstring&";
            }
        }

        $emailstring = '';
        foreach ($bookedusers as $bu) {
            $user = singleton_service::get_instance_of_user($bu->userid);
            if (!empty($user->email)) {
                $emailstring .= "$user->email;";
            }
        }
        $emailstring = trim($emailstring, ';');

        if (empty($emailstring)) {
            return '';
        }

        // We put all teachers in CC and all participants in BCC.
        return str_replace(
            'amp;',
            '',
            htmlspecialchars(
                "mailto:$USER->email?$teachersstring" . "bcc=$emailstring&subject=$subject",
                ENT_QUOTES
            )
        );
    }

    /**
     * Helper function to create a truly unique identifier.
     * @return string $identifier a truly unique identifier
     */
    public static function create_truly_unique_option_identifier() {
        global $DB;
        // First try.
        $temporaryidentifier = substr(str_shuffle(md5(microtime())), 0, 8);
        // Make sure it is really unique!
        while ($DB->get_records('booking_options', ['identifier' => $temporaryidentifier])) {
            $temporaryidentifier = substr(str_shuffle(md5(microtime())), 0, 8);
        }
        return $temporaryidentifier;
    }

    /**
     * A helper class to add data to the json of a booking option.
     *
     * @param stdClass $data reference to a data object containing the json key
     * @param string $key - for example: "disablecancel"
     * @param int|string|stdClass|array|null $value - for example: 1
     */
    public static function add_data_to_json(stdClass &$data, string $key, $value) {
        $jsonobject = new stdClass();
        if (!empty($data->json)) {
            $jsonobject = json_decode($data->json);
        }
        $jsonobject->{$key} = $value;
        $data->json = json_encode($jsonobject);
    }

    /**
     * A helper to get data from the json of a booking option.
     *
     * @param stdClass $data reference to a data object containing the json key
     * @param string $key - for example: "disablecancel"
     * @return int|string|stdClass|array|null
     */
    public static function get_data_from_json(stdClass &$data, string $key) {
        if (!empty($data->json)) {
            $jsonobject = json_decode($data->json);
            if (isset($jsonobject->{$key})) {
                return $jsonobject->{$key};
            }
        }
        return null;
    }

    /**
     * A helper class to remove a data field from the json of a booking option.
     *
     * @param stdClass $data reference to a data object containing the json key to remove
     * @param string $key - the key to remove, for example: "disablecancel"
     */
    public static function remove_key_from_json(stdClass &$data, string $key) {
        if (!empty($data->json)) {
            $jsonobject = json_decode($data->json);
            if (isset($jsonobject->{$key})) {
                unset($jsonobject->{$key});
                $data->json = json_encode($jsonobject);
            }
        } else {
            $data->json = "{}";
        }
    }

    /**
     * A helper class to get the value of a certain key stored in the json DB field of a booking option.
     *
     * @param int $optionid
     * @param string $key - the key to remove, for example: "disablecancel"
     * @return mixed|null the value found, false if nothing found
     */
    public static function get_value_of_json_by_key(int $optionid, string $key) {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $json = $settings->json;
        if (!empty($json)) {
            $jsonobject = json_decode($json);
            if (isset($jsonobject->{$key})) {
                return $jsonobject->{$key};
            }
        }
        return null;
    }

    /**
     * Helper function to get $cmid for $optionid.
     * @param int $optionid
     * @return int|null $cmid
     */
    public static function get_cmid_from_optionid(int $optionid) {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (!empty($settings->cmid)) {
            return (int) $settings->cmid;
        } else {
            return null;
        }
    }

    /**
     * Get $cmid for $optionid without instantiating booking_option_settings.
     *
     * Loading the option settings formats customfield values through the text filters, and a filter
     * may initialise the page theme. Page scripts that derive the course module from an option must
     * resolve it before require_login() sets the course, so they use this lookup instead.
     *
     * @param int $optionid
     * @return int 0 if the option or its booking instance does not exist.
     */
    public static function get_cmid_from_optionid_before_login(int $optionid): int {
        global $DB;

        $bookingid = $DB->get_field('booking_options', 'bookingid', ['id' => $optionid]);
        if (empty($bookingid)) {
            return 0;
        }
        $cm = get_coursemodule_from_instance('booking', $bookingid);
        return $cm ? (int) $cm->id : 0;
    }

    /**
     * Returns an array with status and a label to be displayed on the booking button.
     * @param booking_option_settings $settings
     * @param int $userid
     */
    public static function is_blocked_by_campaign(booking_option_settings $settings, int $userid): array {

        foreach ($settings->campaigns as $campaign) {
            $result = $campaign->is_blocking($settings, $userid);
            if ($result['status'] === true) {
                return $result;
            }
        }

        return [
            'status' => false,
            'label' => '',
        ];
    }

    /**
     * Helper function to check if a booking option has a price set or not.
     * @param int $optionid
     * @param int $userid
     * @return bool true if a price is set, else false
     */
    public static function has_price_set(int $optionid, int $userid) {
        $user = singleton_service::get_instance_of_user($userid);
        $optionprice = price::get_price('option', $optionid, $user);
        return !empty($optionprice);
    }

    /**
     * The only way to update a booking option.
     * When calling an update with values from form, csv or webservice...
     * ... we need to make sure to update values correctly.
     * For once, values from form or CSV may not be present.
     * We don't want to accidentally delete values in the process of updating.
     * On the other hand, connected tables and values need to be updated after an optionid is there.
     * This concerns customfields, entities, prices, optiondates etc.
     *
     * @param array|stdClass $data // New transmitted values via form, csv or webservice.
     * @param null|context $context // Context class.
     * @param int $updateparam // The update param allows for fine tuning.
     *
     * @return int
     *
     * @throws coding_exception
     * @throws dml_exception
     * @throws moodle_exception
     */
    public static function update(
        $data,
        ?context $context = null,
        int $updateparam = MOD_BOOKING_UPDATE_OPTIONS_PARAM_DEFAULT
    ) {

        global $DB, $CFG, $USER;

        // When we come here, we have the following possibilities:
        // A) Normal saving via Form of an existing option.
        // B) Normal saving via Form of a new option.
        // C) CSV update of an existing option
        // D) CSV creation of a new option
        // E) Webservice update of an existing option
        // F) Webservice creation of a new option.

        // While A) & B) will already have called set_data...
        // ... that's not the case for C to F.

        // Get the old option. We need to compare it with the new one to get the changes.
        // If no ID provided we treat record as new and set id to "0".
        $optionid = is_array($data) ? ($data['id'] ?? 0) : ($data->id ?? 0);
        $originaloption = singleton_service::get_instance_of_booking_option_settings($optionid);
        $originaloptionid = $originaloption->id ?? $originaloption->optionid ?? 0;
        $originaloptionbookingid = $originaloption->bookingid ?? 0;
        $originaloptionmaxanswers = $originaloption->maxanswers ?? 0;
        $originaloptioncmid = $originaloption->cmid ?? 0;

        $ba = singleton_service::get_instance_of_booking_answers($originaloption);
        // Check if the original option is fully booked.
        $originalfullybooked = $ba->is_fully_booked();

        // If $formdata is an array, we need to run set_data.
        if (is_array($data) || isset($data->importing)) {
            $data = (object)$data;

            $data->importing = true;

            // If we encounter an error in set data, we need to exit here.
            $errormessage = fields_info::set_data($data);
            if (!empty($errormessage)) {
                throw new moodle_exception('erroronsetdata', 'mod_booking', '', $data, $errormessage);
            }

            $errors = [];

            // This is a possibility to return validation errors to the importer.
            fields_info::validation((array)$data, [], $errors);
        }

        $newoption = new stdClass();
        $feedbackformchanges = fields_info::prepare_save_fields($data, $newoption, $updateparam);

        // The caller addressed an EXISTING option, but the fields pipeline lost the id
        // (e.g. a misconfigured option form profile without the id field): falling
        // through to the insert branch would create a junk option instead of updating.
        // Deliberate copy flows (copytotemplate, duplication) clear the id BEFORE
        // calling update(), so $originaloptionid is 0 there and they are not affected.
        if (!empty($originaloptionid) && empty($newoption->id)) {
            throw new moodle_exception('error:optionidlostinsave', 'mod_booking', '', $originaloptionid);
        }

        if (!empty($newoption->id)) {
            // Save the changes to DB.
            if (!$DB->update_record("booking_options", $newoption)) {
                throw new moodle_exception('errorupdateofoptionwentwrong', 'mod_booking');
            }
        } else {
            // Save the changes to DB.
            if (empty($newoption->identifier)) {
                $newoption->identifier = self::create_truly_unique_option_identifier();
            }
            if (!$optionid = $DB->insert_record("booking_options", $newoption)) {
                throw new moodle_exception('errorcreationofoptionwentwrong', 'mod_booking');
            }
            // Some legacy weight still left.
            $newoption->id = $optionid;
            $data->id = $optionid;
        }

        // For some changes we need the new optionid, so we have to update once the ID is known.
        $feedbackpostchanges = fields_info::save_fields_post($data, $newoption, $updateparam);
        // We have to load waitforconfirmation status in order to know if sync_waiting_list.
        $newoption->waitforconfirmation = self::get_value_of_json_by_key($newoption->id, "waitforconfirmation");

        // Only now, we can purge.
        self::purge_cache_for_option($newoption->id);

        // The deadline in effect is known only now. Does nothing unless a cashier asked for it in the form.
        canceluntil::apply_to_existing_purchases($data, (int)$newoption->id);

        $option = singleton_service::get_instance_of_booking_option($data->cmid, $optionid);

        // Sync the waiting list and send status change mails.
        if (
            !empty($originaloptionid) // If we have an old option at all.
            && !empty($originaloptionbookingid) // If it's not a template.
            && ($originaloptionmaxanswers < ($newoption->maxanswers ?? 0)) // Only then we show if we need to sync.
        ) {
            // We have more places now, so we can sync without danger.

            $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

            // Do not sync waitinglist if it is enforced.
            $option->sync_waiting_list(false, true);

            if (get_config('booking', 'bookingdebugmode')) {
                // If debug mode is enabled, we create a debug message.
                $event = booking_debug::create([
                    'objectid' => $optionid ?? 0,
                    'context' => context_system::instance(),
                    'relateduserid' => $USER->id ?? 0,
                    'other' => [
                        'originalfullybooked' => $originalfullybooked,
                        'originaloptionid' => $originaloptionid,
                        'originaloptionbookingid' => $originaloptionbookingid,
                        'originaloptionmaxanswers' => $originaloptionmaxanswers,
                        'newoptionmaxanswers' => $newoption->maxanswers ?? 0,
                    ],
                ]);
                $event->trigger();
            }

            // If it was fully booked, we need to trigger the places free again event.
            self::check_if_free_to_book_again($settings, 0, $originalfullybooked);
        } else if (
            ($originaloptionmaxanswers > ($newoption->maxanswers ?? 0))
            && !get_config('booking', 'keepusersbookedonreducingmaxanswers')
            && empty($newoption->waitforconfirmation)
        ) {
            // We have less places now, so we only sync if the setting to keep users booked is turned off.
            $option->sync_waiting_list(false, true);
        }
        try {
            // Now check, if there are rules to execute.
            rules_info::execute_rules_for_option($newoption->id);
        } catch (Exception $e) {
            if ($CFG->debug == DEBUG_DEVELOPER) {
                throw $e;
            } else {
                $message = $e->getMessage();
                // Log cancellation of user.
                $event = booking_rulesexecutionfailed::create([
                    'objectid' => $newoption->id,
                    'context' => context_system::instance(),
                    'userid' => $USER->id, // The user triggered the action.
                    'other' => [
                        'error' => $message,
                    ],
                ]);
                $event->trigger(); // This will trigger the observer function.
            }
        }

        // If there have been changes to significant fields, we react on changes.
        // Change notification will be sent (if active).
        // Action logs will be stored ("Show recent updates..." link on bottom of option form).
        $bu = new booking_utils();

        // New way of handling changes.
        $feedbackpost = array_filter($feedbackpostchanges, function ($value) {
            return !empty($value);
        });
        $changes = array_merge($feedbackpost, $feedbackformchanges);

        // Set correct cmid.
        if (empty($cmid = $originaloptioncmid)) {
            $cmid = $data->cmid ?? 0;
        }

        // Only react on changes if update is triggered via formsave (see comment at beginning of function - cases A) & B))...
        // ... since otherwise previous data is unreliable.
        if (!empty($changes) && $updateparam == MOD_BOOKING_UPDATE_OPTIONS_PARAM_DEFAULT) {
            fields_info::all_changes_collected_actions(
                $changes,
                $data,
                $newoption,
                $originaloption
            );

            // If we have no cmid, it's most possibly a template.
            if (!empty($cmid) && $newoption->bookingid != 0) {
                // We only react on changes, if a cmid exists.

                if (empty($context)) {
                    $context = context_module::instance($cmid);
                }
                $bu->react_on_changes($cmid, $context, $newoption->id, $changes);
            }
        }
        // Make sure, users are enroled to booking option when course is added after users already booked.
        // When the option was moved to another instance, $cmid still is the one of the old instance.
        $savedsettings = singleton_service::get_instance_of_booking_option_settings((int)$newoption->id);
        $bo = singleton_service::get_instance_of_booking_option((int)($savedsettings->cmid ?: $cmid), (int)$newoption->id);
        $ba = singleton_service::get_instance_of_booking_answers($bo->settings);
        foreach ($ba->get_usersonlist() as $bookeduser) {
            $bo->enrol_user_coursestart($bookeduser->id);
        }

        // Tell other plugins, e.g. to complete the custom fields they own.
        \core\di::get(\core\hook\manager::class)->dispatch(
            new \mod_booking\hook\option_saved((int)$newoption->id, empty($originaloptionid))
        );

        return $newoption->id;
    }

    /**
     * Recreate date series.
     * @param int $semesterid
     * @return void
     * @throws coding_exception
     * @throws dml_exception
     * @throws moodle_exception
     */
    public function recreate_date_series(int $semesterid) {

        // New code.
        $data = (object)[
            'cmid' => $this->cmid,
            'id' => $this->id, // In the context of option_form class, id always refers to optionid.
            'optionid' => $this->id, // Just kept on for legacy reasons.
            'bookingid' => $this->bookingid,
            'copyoptionid' => 0,
            'returnurl' => '',
        ];

        fields_info::set_data($data);

        $data->addoptiondateseries = "Create date series";
        $data->semesterid = $semesterid;
        $data->datesmarker = 1;

        fields_info::set_data($data);

        $context = context_module::instance($data->cmid);

        $this->update($data, $context);
    }

    /**
     * Helper function to render a list of attachments for a booking option.
     * @param int $optionid
     * @param string $classes optional classes for the enclosing div
     * @return string the rendered attachments as links (with paperclip icons)
     */
    public static function render_attachments(int $optionid, string $classes = ''): string {
        $ret = '';
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $attachedfiles = $settings->attachedfiles;
        if (!empty($attachedfiles)) {
            $ret .= html_writer::start_div($classes);
            foreach ($attachedfiles as $attachedfile) {
                $content = html_writer::tag(
                    'span',
                    '<i class="fa fa-fw fa-sm fa-paperclip" aria-hidden="true"></i> ',
                    ['class' => 'bold text-gray']
                ) .
                    html_writer::tag('span', $attachedfile, ['class' => 'pt-0 pb-0']);
                $ret .= html_writer::div($content, '');
            }
            $ret .= html_writer::end_div();
        }
        return $ret;
    }

    /**
     * This function checks if the free to book again event should be triggered, and triggers it.
     *
     * @param booking_option_settings $settings
     * @param int $userid
     * @param bool $fullybooked
     *
     * @return void
     *
     */
    public static function check_if_free_to_book_again(booking_option_settings $settings, int $userid, bool $fullybooked) {

        global $USER;

        if (empty($userid)) {
            $userid = $USER->id;
        }

        $optionid = $settings->id;
        // After deleting an answer, cache has to be invalidated.
        self::purge_cache_for_answers($optionid);

        // If the option was previously fully booked.
        if ($fullybooked) {
            $ba = singleton_service::get_instance_of_booking_answers($settings);
            // Check if there is, after potential syncing, still a place.
            if (!$ba->is_fully_booked()) {
                // Now we trigger the event.
                // Log cancellation of user.
                $event = bookingoption_freetobookagain::create([
                    'objectid' => $optionid,
                    'context' => context_module::instance($settings->cmid),
                    'userid' => $userid, // The user who did cancel.
                ]);
                $event->trigger();
            }
        }
        // Waitlist-progression: reconcile on every freed seat, not only when the option was fully
        // booked before. An open offer is not a booked place, so a seat freed while another seat is
        // still on offer never passed the "was fully booked" check above and stayed empty until that
        // offer was resolved. reconcile() is a no-op without free capacity or an applicable rule; the
        // event above keeps its old condition, so rules listening to it behave as before.
        if (!empty(singleton_service::get_instance_of_booking_answers($settings)->get_usersonwaitinglist())) {
            \mod_booking\event\observer\freetobookagain_waitlist_adapter::reconcile($optionid);
        }
    }


    /**
     * Create a new moodle url for bookingoptionview.
     *
     * @param int $optionid
     * @param int $cmid
     * @param string $texttodisplay
     * @param int $userid
     * @param array $linkattributes
     */
    public static function create_link_to_bookingoption(
        int $optionid,
        int $cmid,
        string $texttodisplay,
        int $userid = 0,
        array $linkattributes = []
    ) {
        $params = [
            'cmid' => $cmid,
            'optionid' => $optionid,
        ];
        if (!empty($userid)) {
            $params['userid'] = $userid;
        }
        $url = new moodle_url('/mod/booking/optionview.php', $params);

        return html_writer::link($url->out(false), $texttodisplay, $linkattributes);
    }

    /**
     * Insert a record into the booking history to make sure to log all the booking answer related activities.
     *
     * @param int $status
     * @param int $answerid
     * @param int $optionid
     * @param int $bookingid
     * @param int $userid
     * @param array $additionalinfos
     *
     * @return int The id of the record inserted.
     *
     */
    public static function booking_history_insert(
        int $status,
        int $answerid,
        int $optionid = 0,
        int $bookingid = 0,
        int $userid = 0,
        array $additionalinfos = []
    ): int {
        global $DB, $USER;
        $json = json_encode($additionalinfos, true);

        $data = (object) [
            'status' => $status,
            'userid' => $userid,
            'answerid' => $answerid,
            'optionid' => $optionid,
            'bookingid' => $bookingid,
            'timecreated' => time(),
            'usermodified' => $USER->id,
            'json' => $json,
        ];
        $idofnewrecord = $DB->insert_record('booking_history', $data);

        // Now, delete the booking history cache.
        cache_helper::purge_by_event('setbackbookinghistorytable');

        return $idofnewrecord;
    }

    /**
     * Check previous status of bookinganswer to be deleted and return updated status.
     *
     * @param object $ba
     * @return string
     *
     */
    public static function status_bookinganswer_deleted(object $ba): string {
        switch ($ba->waitinglist) {
            case MOD_BOOKING_STATUSPARAM_BOOKED:
                $status = MOD_BOOKING_STATUSPARAM_BOOKED_DELETED;
                break;
            case MOD_BOOKING_STATUSPARAM_WAITINGLIST:
                $status = MOD_BOOKING_STATUSPARAM_WAITINGLIST_DELETED;
                break;
            case MOD_BOOKING_STATUSPARAM_RESERVED:
                $status = MOD_BOOKING_STATUSPARAM_RESERVED_DELETED;
                break;
            case MOD_BOOKING_STATUSPARAM_NOTIFYMELIST:
                $status = MOD_BOOKING_STATUSPARAM_NOTIFYMELIST_DELETED;
                break;
            default:
                $status = MOD_BOOKING_STATUSPARAM_DELETED;
                break;
        }
        return $status;
    }

    /**
     * Updates the waitinglist column to the given value in the booking answers table
     * where the conditions are met.
     * @param int $currentvalue
     * @param int $newvalue
     * @param int $userid
     * @param int $optiondateid
     * @return void
     */
    public static function change_booking_answer_waitinglist_status(
        int $currentvalue,
        int $newvalue,
        int $userid,
        int $optiondateid
    ) {
        global $DB;
        // Update column waitinglist.
        $DB->set_field(
            'booking_answers',
            'waitinglist',
            $newvalue,
            [
                'optionid' => $optiondateid,
                'userid' => $userid,
                'waitinglist' => $currentvalue,
            ]
        );
    }
}
