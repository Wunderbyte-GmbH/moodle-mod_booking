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
 * Util class for adding events to calendar.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Andraž Prinčič, David Bogner
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use calendar_event;
use Exception;
use mod_booking\local\calendar\calendar_helper;
use mod_booking\option\fields\description;
use mod_booking\output\description\description_calendarevent;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/calendar/lib.php');

/**
 * Class for adding events to calendar.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Andraž Prinčič, David Bogner
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class calendar {
    // We removed this because we now save ANY date as optiondate!
    // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
    /* const MOD_BOOKING_TYPEOPTION = 1; */

    /**
     * MOD_BOOKING_TYPEUSER
     *
     * @var int
     */
    public const MOD_BOOKING_TYPEUSER = 2;

    /**
     * MOD_BOOKING_TYPETEACHERADD
     *
     * @var int
     */
    public const MOD_BOOKING_TYPETEACHERADD = 3;

    /**
     * MOD_BOOKING_TYPETEACHERREMOVE
     *
     * @var int
     */
    public const MOD_BOOKING_TYPETEACHERREMOVE = 4;

    /**
     * MOD_BOOKING_TYPETEACHERUPDATE
     *
     * @var int
     */
    public const MOD_BOOKING_TYPETEACHERUPDATE = 5;

    /**
     * MOD_BOOKING_TYPEOPTIONDATE
     *
     * @var int
     */
    public const MOD_BOOKING_TYPEOPTIONDATE = 6;

    /**
     * Value of booking_options.addtocalendar: no instance-wide calendar event.
     * (User events for booked users and teachers are created regardless.)
     *
     * @var int
     */
    public const ADDTOCALENDAR_NONE = 0;

    /**
     * Value of booking_options.addtocalendar: course event (eventtype 'course'),
     * visible to users enrolled in the course of the booking instance.
     *
     * @var int
     */
    public const ADDTOCALENDAR_COURSE = 1;

    /**
     * Value of booking_options.addtocalendar: site event (eventtype 'site', courseid SITEID),
     * visible to every user of the site. Setting this value requires the capability
     * mod/booking:createcalendarsiteevents.
     *
     * @var int
     */
    public const ADDTOCALENDAR_SITE = 2;

    /**
     * Class constructor.
     *
     * @param int $cmid
     * @param int $optionid
     * @param int $userid
     * @param mixed $type
     * @param int $optiondateid
     * @param int $justbooked
     */
    public function __construct($cmid, $optionid, $userid, $type, $optiondateid = 0, $justbooked = 0) {
        global $DB;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $newcalendarid = 0;

        switch ($type) {
            case $this::MOD_BOOKING_TYPEOPTIONDATE:
                if ($justbooked && !empty($optiondateid)) {
                    // A user has just booked. The events will be created as USER events.
                    if ($optiondate = $DB->get_record("booking_optiondates", ["id" => $optiondateid])) {
                        $newcalendarid = self::create_user_event_for_optiondate(
                            (int)$cmid,
                            (int)$optionid,
                            $optiondate,
                            (int)$userid
                        );
                    }
                } else if (self::instance_eventtype((int)$settings->addtocalendar) !== null) {
                    if ($optiondate = $DB->get_record("booking_optiondates", ["id" => $optiondateid])) {
                        $newcalendarid = self::booking_optiondate_add_to_cal(
                            $cmid,
                            $optionid,
                            $optiondate,
                            $settings->calendarid,
                            0,
                            (int)$settings->addtocalendar
                        );
                    }
                }
                break;

            case $this::MOD_BOOKING_TYPEUSER:
                break;

            case $this::MOD_BOOKING_TYPETEACHERADD:
                $newcalendarid = self::booking_option_add_to_cal($cmid, $optionid, 0, $userid);
                if ($newcalendarid) {
                    $DB->set_field(
                        "booking_teachers",
                        'calendarid',
                        $newcalendarid,
                        ['userid' => $userid, 'optionid' => $optionid]
                    );
                }
                break;

            case $this::MOD_BOOKING_TYPETEACHERUPDATE:
                $calendarid = $DB->get_field(
                    'booking_teachers',
                    'calendarid',
                    ['userid' => $userid, 'optionid' => $optionid]
                );
                $newcalendarid = self::booking_option_add_to_cal($cmid, $optionid, $calendarid, $userid);
                $DB->set_field(
                    "booking_teachers",
                    'calendarid',
                    $newcalendarid,
                    ['userid' => $userid, 'optionid' => $optionid]
                );
                break;

            case $this::MOD_BOOKING_TYPETEACHERREMOVE:
                // We want to delete all user events for this teacher for this option.
                $params = ['optionid' => $optionid, 'userid' => $userid];

                $sql1 = "DELETE FROM {event}
                        WHERE id IN
                        (
                            SELECT eventid
                            FROM {booking_userevents}
                            WHERE optionid = :optionid
                            AND userid = :userid
                        )
                ";
                $DB->execute($sql1, $params);

                $sql2 = "DELETE FROM {booking_userevents}
                        WHERE optionid = :optionid
                        AND userid = :userid";
                $DB->execute($sql2, $params);
                break;
        }
    }

    /**
     * Create the personal calendar event of one booked user for one session (optiondate) of a booking option.
     *
     * This is the code path of a live booking (constructor with MOD_BOOKING_TYPEOPTIONDATE and $justbooked):
     * the event is created via booking_optiondate_add_to_cal() as a USER event and tracked in
     * {booking_userevents}. If a tracking row for this user, option and session already exists, the event it
     * points to is deleted and the row is pointed at the new event.
     *
     * The backfill task (see \mod_booking\task\backfill_user_calendar_events_adhoc) uses the very same method,
     * so live and backfilled events cannot drift apart. It triggers no mod_booking event.
     *
     * @param int $cmid
     * @param int $optionid
     * @param stdClass $optiondate full record of {booking_optiondates}
     * @param int $userid
     * @param bool $hideoptionuserevents run the legacy hiding of option-level user events (rows with
     *                                   optiondateid NULL) after an insert; callers that process many events
     *                                   of one option can pass false and run booking_hide_option_userevents()
     *                                   once themselves, the result is identical
     * @return int id of the new calendar event, 0 if none was created (e.g. session without start or end time)
     */
    public static function create_user_event_for_optiondate(
        int $cmid,
        int $optionid,
        stdClass $optiondate,
        int $userid,
        bool $hideoptionuserevents = true
    ): int {
        global $DB;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $newcalendarid = (int)self::booking_optiondate_add_to_cal(
            $cmid,
            $optionid,
            $optiondate,
            (int)$settings->calendarid,
            $userid
        );
        if (!$newcalendarid) {
            return 0;
        }

        $userevent = $DB->get_record(
            'booking_userevents',
            [
                'userid' => $userid,
                'optionid' => $optionid,
                'optiondateid' => $optiondate->id,
            ]
        );
        if (!$userevent) {
            // If it's a new user event, then insert.
            $data = new stdClass();
            $data->userid = $userid;
            $data->optionid = $optionid;
            $data->eventid = $newcalendarid;
            $data->optiondateid = $optiondate->id;
            $DB->insert_record('booking_userevents', $data);

            if ($hideoptionuserevents) {
                // Delete old option events because we use multisession.
                $bu = new booking_utils();
                $bu->booking_hide_option_userevents($optionid);
            }
        } else {
            // If the user event already exists, then update.
            $DB->delete_records('event', ['id' => $userevent->eventid]);
            $userevent->eventid = $newcalendarid;
            $DB->update_record('booking_userevents', $userevent);
        }

        return $newcalendarid;
    }

    /**
     * Add the booking option to the calendar.
     *
     * @param int $cmid
     * @param int $optionid
     * @param int $calendareventid
     * @param int $userid
     * @param int $addtocalendar 0 = do not add, 1 = add as course event, 2 = add as site event
     *
     * @return int calendarid
     * @throws \coding_exception
     * @throws \dml_exception
     */
    private static function booking_option_add_to_cal(
        int $cmid,
        int $optionid,
        int $calendareventid,
        int $userid = 0,
        int $addtocalendar = 1
    ) {

        global $DB;

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        if ($settings->courseendtime == 0 || $settings->coursestarttime == 0) {
            return 0;
        }
        // A cancelled option has no calendar events.
        if (calendar_helper::option_is_cancelled($optionid)) {
            return 0;
        }
        // Do not add booking option to calendar, if there are multiple sessions.
        if (count($settings->sessions) > 1) {
            return 0;
        }

        if ($userid > 0) {
            // Add to user calendar.
            $courseid = 0;
            $instance = 0;
            if ($settings->invisible == 0) {
                $visible = 1;
            } else {
                $visible = 0;
            }
            $descriptioncalendar = new description_calendarevent($optionid, false, $userid);
            $fulldescription = $descriptioncalendar->render();
        } else {
            // Event calendar.
            $courseid = !empty($bookingsettings->course) ? $bookingsettings->course : 0;
            $instance = $settings->bookingid;
            if ($settings->invisible == 0) {
                $visible = instance_is_visible('booking', $bookingsettings);
            } else {
                $visible = 0;
            }
            $descriptioncalendar = new description_calendarevent($optionid, false);
            $fulldescription = $descriptioncalendar->render();
        }

        $event = new stdClass();
        $event->type = CALENDAR_EVENT_TYPE_STANDARD;
        $event->component = 'mod_booking';
        // IMPORTANT: ONLY course events are allowed to have a modulename.
        $event->modulename = '';
        $event->id = $calendareventid;
        $event->name = $settings->text;
        $event->description = $fulldescription;
        $event->format = FORMAT_HTML;

        // First, check if it is no USER event.
        if ($userid == 0 && self::instance_eventtype($addtocalendar) !== null) {
            // Instance-wide event (course or site event).
            self::apply_instance_event_type($event, $addtocalendar, $courseid, (int)$instance);
            $event->userid = 0;
            $event->groupid = 0;
            /* For instance-wide events, we store optionid and optiondateid as uuid, so we can delete all of them at once,
            if we create a new date series, for example. For events without optiondate we add "-0". */
            $event->uuid = "$optionid-0";
        } else {
            // User event.
            $event->eventtype = 'user';
            $event->courseid = 0;
            $event->userid = (int) $userid;
            $event->groupid = 0;
            $event->instance = $instance;
        }

        $event->timestart = $settings->coursestarttime;
        $event->visible = $visible;
        $event->timeduration = $settings->courseendtime - $settings->coursestarttime;
        $event->timesort = $settings->coursestarttime;

        if ($userid == 0 && $calendareventid > 0 && $DB->record_exists("event", ['id' => $event->id])) {
            $calendarevent = calendar_event::load($event->id);
            // Important: Second param needs to be false in order to fix "nopermissiontoupdatecalendar" bug.
            $calendarevent->update($event, false);
            return $event->id;
        } else {
            unset($event->id);
            // Important: Second param needs to be false in order to fix "nopermissiontoupdatecalendar" bug.
            $tmpevent = calendar_event::create($event, false);
            return $tmpevent->id;
        }
    }

    /**
     * Add a booking option date (session) to the calendar.
     *
     * @param int $cmid
     * @param int $optionid
     * @param stdClass $optiondate
     * @param int $calendareventid
     * @param int $userid
     * @param int $addtocalendar 0 = do not add, 1 = add as course event, 2 = add as site event
     *
     * @return int calendarid
     */
    public static function booking_optiondate_add_to_cal(
        int $cmid,
        int $optionid,
        stdClass $optiondate,
        int $calendareventid,
        int $userid = 0,
        int $addtocalendar = 1
    ) {
        global $DB, $SESSION;

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $fulldescription = '';

        if ($optiondate->courseendtime == 0 || $optiondate->coursestarttime == 0) {
            return 0;
        }

        // A cancelled option has no calendar events (they are deleted when it is cancelled). Every event of a
        // date is created here, so this is the one place that keeps them from coming back when the cancelled
        // option is saved, gets a new date or a new teacher.
        if (calendar_helper::option_is_cancelled($optionid)) {
            return 0;
        }

        if ($userid > 0) {
            // Add to user calendar.
            $courseid = 0;
            $instance = 0;

            // Get the user language to make sure, calendar entries are set in the right language.
            $user = singleton_service::get_instance_of_user($userid);
            $currentlang = force_current_language($user->lang);

            // The course module comes from the option, as callers can pass on the one of another instance.
            $bookingoption = singleton_service::get_instance_of_booking_option((int)($settings->cmid ?: $cmid), $optionid);
            // If the user is booked, we have a different kind of description.
            $bookedusers = $bookingoption->get_all_users_booked();
            $forbookeduser = isset($bookedusers[$userid]);
            $descriptioncalendar = new description_calendarevent($optionid, $forbookeduser, $userid);
            $fulldescription = $descriptioncalendar->render();
            // Reset to system language.
            force_current_language($currentlang);
        } else {
            // Event calendar.
            $courseid = !empty($bookingsettings->course) ? $bookingsettings->course : 0;
            $instance = $settings->bookingid;
            $descriptioncalendar = new description_calendarevent($optionid, false);
            $fulldescription = $descriptioncalendar->render();
        }

        // If the optiondate is visible, we still need to check the visibility of the whole booking instance.
        if ($settings->invisible == 0) {
            $visible = instance_is_visible('booking', $bookingsettings);
        } else {
            $visible = 0;
        }

        $event = new stdClass();
        $event->type = CALENDAR_EVENT_TYPE_STANDARD;
        $event->component = 'mod_booking';
        // ONLY course events are allowed to have a modulename.
        $event->modulename = '';
        $event->id = $calendareventid;
        $event->name = $settings->text;
        $event->description = $fulldescription;
        $event->format = FORMAT_HTML;

        if ($userid == 0 && self::instance_eventtype($addtocalendar) !== null) {
            // Instance-wide event (course or site event).
            self::apply_instance_event_type($event, $addtocalendar, $courseid, (int)$instance);
            $event->userid = 0;
            $event->groupid = 0;
            /* For instance-wide events, we store optionid and optiondateid as uuid, so we can delete all of them at once,
            if we create a new date series, for example. */
            $event->uuid = "$optionid-{$optiondate->id}";
        } else {
            // User event.
            $event->eventtype = 'user';
            $event->courseid = 0;
            $event->userid = (int) $userid;
            $event->groupid = 0;
            $event->instance = $instance;
        }

        $event->timestart = $optiondate->coursestarttime;
        $event->visible = $visible;
        $event->timeduration = $optiondate->courseendtime - $optiondate->coursestarttime;
        $event->timesort = $optiondate->coursestarttime;

        // Update if the record already exists.
        if ($userid == 0 && $calendareventid > 0 && $DB->record_exists("event", ['id' => $optiondate->eventid])) {
            $calendarevent = calendar_event::load($optiondate->eventid);
            // Important: Second param needs to be false in order to fix "nopermissiontoupdatecalendar" bug.
            $calendarevent->update($event, false);
            return $optiondate->eventid;
        } else {
            // Create the calendar event.
            unset($event->id);
            // Important: Second param needs to be false in order to fix "nopermissiontoupdatecalendar" bug.
            $tmpevent = calendar_event::create($event, false);

            // Set the eventid in table booking_optiondates so the event can be identified later.
            $optiondate->eventid = $tmpevent->id;
            if (!empty($optiondate->eventid) && !$userid) {
                $DB->update_record('booking_optiondates', $optiondate);
            }
            return $tmpevent->id;
        }
    }

    /**
     * Returns the Moodle calendar eventtype of the instance-wide event for a given
     * addtocalendar value, or null if no instance-wide event is to be created.
     *
     * @param int $addtocalendar one of the ADDTOCALENDAR_* constants
     * @return string|null 'course', 'site' or null
     */
    public static function instance_eventtype(int $addtocalendar): ?string {
        switch ($addtocalendar) {
            case self::ADDTOCALENDAR_COURSE:
                return 'course';
            case self::ADDTOCALENDAR_SITE:
                return 'site';
            default:
                return null;
        }
    }

    /**
     * Sets the type-dependent properties of an instance-wide (course or site) calendar event.
     * This is the single place where eventtype, courseid, modulename and instance are decided.
     *
     * IMPORTANT: Site events must NOT carry a modulename/instance. Core's event container
     * (calendar/classes/local/event/container.php) filters every event with a modulename by
     * course module visibility AND enrolment, which would hide the event again for users
     * who are not enrolled in the course of the booking instance.
     *
     * @param stdClass $event the event object (modified by reference)
     * @param int $addtocalendar ADDTOCALENDAR_COURSE or ADDTOCALENDAR_SITE
     * @param int $courseid id of the course of the booking instance (used for course events)
     * @param int $bookingid id of the booking instance (used for course events)
     * @return void
     */
    private static function apply_instance_event_type(stdClass $event, int $addtocalendar, int $courseid, int $bookingid): void {
        if ($addtocalendar === self::ADDTOCALENDAR_SITE) {
            $event->eventtype = 'site';
            $event->courseid = SITEID;
            $event->modulename = '';
            $event->instance = 0;
        } else {
            $event->eventtype = 'course';
            $event->courseid = $courseid; // Only include course id in course events.
            $event->modulename = 'booking'; // ONLY course events are allowed to have a modulename.
            $event->instance = $bookingid;
        }
    }

    /**
     * Converts an existing instance-wide calendar event in place to the type matching
     * the given addtocalendar value (course event <-> site event). The event id and
     * therefore booking_optiondates.eventid stay stable.
     *
     * @param int $eventid id of the record in table {event}
     * @param int $addtocalendar ADDTOCALENDAR_COURSE or ADDTOCALENDAR_SITE
     * @param int $courseid id of the course of the booking instance
     * @param int $bookingid id of the booking instance
     * @return bool true if the event was converted, false if nothing had to be done or the event does not exist
     */
    public static function convert_instance_event(int $eventid, int $addtocalendar, int $courseid, int $bookingid): bool {
        global $DB;

        $expectedtype = self::instance_eventtype($addtocalendar);
        if ($expectedtype === null || empty($eventid)) {
            return false;
        }
        if (!$record = $DB->get_record('event', ['id' => $eventid])) {
            return false;
        }
        if (
            $record->eventtype === $expectedtype
            && ($expectedtype !== 'site' || (int)$record->courseid === SITEID)
            && ($expectedtype !== 'course' || (int)$record->courseid === $courseid)
        ) {
            return false;
        }

        self::apply_instance_event_type($record, $addtocalendar, $courseid, $bookingid);
        $calendarevent = calendar_event::load($eventid);
        // Important: Second param needs to be false in order to fix "nopermissiontoupdatecalendar" bug.
        $calendarevent->update($record, false);
        return true;
    }

    /**
     * Delete user events. This function is needed if an option gets deleted or cancelled.
     * @param int $optionid
     * @param int $userid
     */
    public static function delete_booking_userevents_for_option(int $optionid, int $userid) {
        global $DB;

        $optioniduserid =
            "optionid = :optionid
            AND userid = :userid";

        $sqlusereventids =
            "SELECT eventid
            FROM {booking_userevents}
            WHERE $optioniduserid";

        $params = [
            'optionid' => $optionid,
            'userid' => $userid,
        ];
        try {
             // At first delete events themselves.
            $DB->delete_records_select('event', "id IN ( $sqlusereventids )", $params);

            // Now we can delete the booking user event entries.
            $DB->delete_records_select('booking_userevents', $optioniduserid, $params);
        } catch (Exception $e) {
            debugging('there seems to be a problem with deleting the user events.', DEBUG_NORMAL);
        }
    }
}
