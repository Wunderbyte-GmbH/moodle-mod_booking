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
 * Event observers.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Andraž Prinčič <atletek@gmail.com>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\event\base;
use core\event\course_module_updated;
use local_shopping_cart\event\item_added;
use local_wunderbyte_table\event\template_switched;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\bo_availability\conditions\selectusers;
use mod_booking\booking;
use mod_booking\booking_option;
use mod_booking\booking_rules\local\userprofilefield_change;
use mod_booking\booking_rules\rules_info;
use mod_booking\calendar;
use mod_booking\elective;
use mod_booking\event\booking_debug;
use mod_booking\event\bookinganswer_presencechanged;
use mod_booking\event\bookinganswer_notesedited;
use mod_booking\local\autocreateoption;
use mod_booking\local\calendar\calendar_helper;
use mod_booking\local\canceluntil_tracker;
use mod_booking\local\certificateclass;
use mod_booking\local\certificate_conditions\certificate_conditions;
use mod_booking\local\ticket\ticket_manager;
use mod_booking\local\user_course_state;
use mod_booking\local\checkanswers\checkanswers;
use mod_booking\local\mobile\customformstore;
use mod_booking\local\search\reindex;
use mod_booking\local\sync\completionsync;
use mod_booking\local\sync\enrolmentsync;
use mod_booking\local\slotbooking\slot_calendar;
use mod_booking\option\fields\certificate;
use mod_booking\output\view;
use mod_booking\singleton_service;

/**
 * Class to handle event observer for mod_booking.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Andraž Prinčič <atletek@gmail.com>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_booking_observer {
    /**
     * Observer for the user_created event
     *
     * @param \core\event\user_created $event
     */
    public static function user_created(\core\event\user_created $event) {

        $userid = $event->relateduserid;

        // Check if any booking rules apply for this new user.
        rules_info::execute_rules_for_user($userid);

        // Rules can react on changes of custom user profile fields. An adhoc task remembers the values new users start with.
        userprofilefield_change::queue_missing_baselines();
    }

    /**
     * Observer for the user_updated event
     *
     * @param \core\event\user_updated $event
     */
    public static function user_updated(\core\event\user_updated $event) {

        // Prices can be depend on the user profile field. Therefore, we need to update caching of prices.
        cache_helper::purge_by_event('setbackprices');

        $userid = $event->relateduserid;

        // Check if any booking rules apply for this new user.
        rules_info::execute_rules_for_user($userid);

        // Rules can react on the change of a custom user profile field of a user who is booked or on a waiting list.
        // Only the check for a relevant change happens here, the events are triggered by an adhoc task.
        userprofilefield_change::queue_events_for_user((int) $userid);
    }

    /**
     * Observer for the user_deleted event
     *
     * @param \core\event\user_deleted $event
     */
    public static function user_deleted(\core\event\user_deleted $event) {
        global $DB;

        $params = ['userid' => $event->relateduserid];

        $DB->delete_records_select('booking_answers', 'userid = :userid', $params);
        $DB->delete_records_select('booking_history', 'userid = :userid', $params);
        $DB->delete_records_select('booking_teachers', 'userid = :userid', $params);
        $DB->delete_records_select('booking_optiondates_teachers', 'userid = :userid', $params);
        cache_helper::purge_by_event('setbackcachedteachersjournal');
        $DB->delete_records_select('booking_userevents', 'userid = :userid', $params);
        $DB->delete_records_select('booking_icalsequence', 'userid = :userid', $params);
    }

    /**
     * Triggered via user_enrolment_deleted event.
     *
     * @param \core\event\user_enrolment_deleted $event
     */
    public static function user_enrolment_deleted(\core\event\user_enrolment_deleted $event) {
        self::user_course_state_changed($event);
        $cp = (object) $event->other['userenrolment'];

        // Removing the user's responses is heavy (waitlist sync, mails, unenrolments from
        // connected courses), so it runs in an adhoc task. The task re-checks the
        // enrolment at execution time, so a quick re-enrolment is not destroyed.
        if ($cp->lastenrol) {
            $task = new \mod_booking\task\remove_responses_on_unenrol_adhoc();
            $task->set_custom_data([
                'courseid' => $cp->courseid,
                'userid' => $cp->userid,
            ]);
            // Run the task as the user who performed the unenrolment, so the
            // cancellation messages keep the correct "cancelled by" semantics.
            if (!empty($event->userid) && $event->userid > 0) {
                $task->set_userid($event->userid);
            }
            \core\task\manager::queue_adhoc_task($task, true);
        }

        // When a user is unenrolled from a course, check if we need to delete her answer.
        $userid = $event->relateduserid; // The user who was unenrolled.
        $courseid = $event->courseid;

        $context = context_course::instance($courseid) ?? context_system::instance();

        checkanswers::create_bookinganswers_check_tasks(
            $context->id, // System context, so everywhere.
            checkanswers::CHECK_COURSE_ENROLLMENT,
            checkanswers::ACTION_DELETE,
            $userid
        );
    }


    /**
     * Function to execute when a booking option has been created.
     * @param \mod_booking\event\bookingoption_created $event
     * @throws dml_exception
     */
    public static function bookingoption_created(\mod_booking\event\bookingoption_created $event) {
        // We do not create a calendar event here, because this is handled by bookingoption_updated event.
        // Remember the cancellation deadline, so later changes are detected (#2640).
        canceluntil_tracker::check((int)$event->objectid);
    }


    /**
     * Booking answer cancelled.
     *
     * @param \mod_booking\event\bookinganswer_cancelled $event
     * @throws dml_exception
     */
    public static function bookinganswer_cancelled(\mod_booking\event\bookinganswer_cancelled $event) {

        rules_info::$eventstoexecute[] = function () use ($event) {

            global $DB;

            $userid = $event->relateduserid;
            $optionid = $event->objectid;

            // If a user is removed from a booking option, we also have to delete his/her user events.
            $records = $DB->get_records('booking_userevents', ['userid' => $userid, 'optionid' => $optionid]);
            foreach ($records as $record) {
                $DB->delete_records('event', ['id' => $record->eventid]);
                $DB->delete_records('booking_userevents', ['id' => $record->id]);
            }

            // A user can hold more than one booking of a slot option. The events of the bookings that
            // are still active were just deleted as well, so they are created again.
            slot_calendar::sync_user_events((int)$optionid, (int)$userid);
        };

        $optionid = $event->objectid;
        cache_helper::invalidate_by_event('setbackoptionsanswers', [$optionid]);

        // Cancel any entry ticket the cancelled user holds for this option.
        // Not gated on is_enabled() so tickets created earlier are still invalidated after the feature is turned off.
        // cancel_ticket() is a safe no-op when the user holds no valid ticket.
        ticket_manager::cancel_ticket((int) $event->objectid, (int) $event->relateduserid);
    }

    /**
     * Slots of a booking were booked, moved or released: rebuild the user's calendar events of the slot option.
     *
     * The booked times of a slot option live in its booking answers, so every change of them has to reach
     * the user's calendar. All three slot events carry the option (other['optionid']) and the booked user.
     * A moved slot also needs its reminders (rules with the date field "Start of every booked slot") at the
     * new time, so the time-based rules run again for this user. The reminder of the old time is not sent,
     * because the rule checks again before sending. Booking runs the rules anyway, releasing needs no new one.
     *
     * @param \core\event\base $event bookinganswer_slotbooked, bookinganswer_slotmoved or bookinganswer_slotcancelled
     * @return void
     */
    public static function bookinganswer_slots_changed(\core\event\base $event) {
        $optionid = (int)($event->other['optionid'] ?? 0);
        slot_calendar::sync_user_events($optionid, (int)$event->relateduserid);

        if ($event instanceof \mod_booking\event\bookinganswer_slotmoved && !empty($optionid)) {
            rules_info::execute_rules_for_option($optionid, (int)$event->relateduserid);
        }
    }

    /**
     * Booking option booked: create the entry ticket for the booked user.
     *
     * @param \mod_booking\event\bookingoption_booked $event
     */
    public static function bookingoption_booked(\mod_booking\event\bookingoption_booked $event) {
        // Idempotent: create_ticket() no-ops when ticketing is off or the option has no ticket template.
        ticket_manager::create_ticket((int) $event->objectid, (int) $event->relateduserid);
        // No-op unless the site removes booked users from "Only specific user(s) are allowed to book".
        selectusers::remove_booked_user((int) $event->objectid, (int) $event->relateduserid);
    }

    /**
     * Checkout completed event.
     *
     * @param \local_shopping_cart\event\checkout_completed $event
     * @throws dml_exception
     */
    public static function checkout_completed(\local_shopping_cart\event\checkout_completed $event) {
        // We need this to correctly update receipts for installment payments.
        if (
            ($event->other['componentname'] ?? '') == 'mod_booking'
            && $event->other['area'] == 'option'
        ) {
            cache_helper::invalidate_by_event('setbackoptionsanswers', [$event->other['itemid']]);
        }
    }

    /**
     * Booking option cancelled.
     *
     * @param \mod_booking\event\bookingoption_cancelled $event
     * @throws dml_exception
     */
    public static function bookingoption_cancelled(\mod_booking\event\bookingoption_cancelled $event) {
        // The settings singleton has to know that the option is cancelled before anything else happens.
        booking_option::purge_cache_for_option($event->objectid);

        // A cancelled option does not take place, so it has no business in any calendar: we delete the
        // instance-wide events (course or site events) and the user events of booked users and teachers.
        // This happens right away and not in the deferred function below, which only runs with the booking rules.
        calendar_helper::option_delete_all_calendar_events($event->objectid);

        rules_info::$eventstoexecute[] = function () use ($event) {
            $optionid = $event->objectid;
            $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

            // We don't test.
            if (PHPUNIT_TEST && empty($settings->cmid)) {
                return;
            }
            $bookingoption = singleton_service::get_instance_of_booking_option($settings->cmid, $optionid);
            $bookinganswer = singleton_service::get_instance_of_booking_answers($settings);

            foreach ($bookinganswer->get_users() as $user) {
                /* Third param $bookingoptioncancel = true is important,
                so we do not trigger bookinganswer_cancelled
                and send no extra cancellation mails to each user.
                Instead we want to use our new bookingoption_cancelled rule here. */
                $bookingoption->user_delete_response($user->id, false, true);

                // Also delete user events.
                calendar::delete_booking_userevents_for_option($optionid, $user->id);
            }
        };
        $optionid = $event->objectid;
        booking_option::purge_cache_for_option($optionid);
    }

    /**
     * Updates calendar entry for teachers when a booking option is updated.
     *
     * @param \mod_booking\event\bookingoption_updated $event
     * @throws dml_exception
     */
    public static function bookingoption_updated(\mod_booking\event\bookingoption_updated $event) {
        global $DB;

        $optionid = $event->objectid;
        $cmid = $event->contextinstanceid;

        $optiondates = $DB->get_records('booking_optiondates', ['optionid' => $optionid]);
        if (!empty($optiondates)) {
            foreach ($optiondates as $optiondate) {
                // Create or update the sessions.
                calendar_helper::option_optiondate_update_event($optionid, $cmid, $optiondate);
            }
        }

        $allteachers = $DB->get_fieldset_select(
            'booking_teachers',
            'userid',
            'optionid = :optionid AND calendarid > 0',
            [ 'optionid' => $event->objectid]
        );
        foreach ($allteachers as $key => $value) {
            new calendar($event->contextinstanceid, $event->objectid, $value, calendar::MOD_BOOKING_TYPETEACHERUPDATE);
        }
        // Important: Tests will fail if this cache purge is removed!
        booking_option::purge_cache_for_option($optionid);

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        // If the bookingoption was set to invisible, we hide all associated calendar events.
        if ($settings->invisible == MOD_BOOKING_OPTION_INVISIBLE) {
            calendar_helper::option_set_visibility_for_all_calendar_events($optionid, 0); // 0 = hide.
        } else {
            calendar_helper::option_set_visibility_for_all_calendar_events($optionid, 1); // 1 = show.
        }

        // At the very last moment, when everything is done, we invalidate the cache again.
        booking_option::purge_cache_for_option($optionid);

        // Dates or cancellation settings may have changed (#2640).
        canceluntil_tracker::check((int)$optionid);
    }

    /**
     * When a new booking option date is created, we insert a new calendar entry for the session
     * and hide the old booking option calendar entry.
     *
     * @param \mod_booking\event\bookingoptiondate_created $event
     */
    public static function bookingoptiondate_created(\mod_booking\event\bookingoptiondate_created $event) {

        $optionid = $event->other['optionid'];
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        if (empty($optionid)) {
            return;
        }

        new calendar(
            $event->contextinstanceid,
            $optionid,
            0,
            calendar::MOD_BOOKING_TYPEOPTIONDATE,
            $event->objectid
        );

        // The event can come from the context of another instance (e.g. while an option is moved),
        // so the course module comes from the option.
        $cmid = (int)($settings->cmid ?: $event->contextinstanceid);
        $bookingoption = singleton_service::get_instance_of_booking_option($cmid, (int)$optionid);

        $users = $bookingoption->get_all_users_booked();
        foreach ($users as $user) {
            new calendar(
                $event->contextinstanceid,
                $optionid,
                $user->userid,
                calendar::MOD_BOOKING_TYPEOPTIONDATE,
                $event->objectid,
                1
            );
        }
        // Also create calendar events for teachers.
        foreach ($settings->teacherids as $teacherid) {
            new calendar(
                $event->contextinstanceid,
                $optionid,
                $teacherid,
                calendar::MOD_BOOKING_TYPEOPTIONDATE,
                $event->objectid,
                1
            );
        }
    }

    /**
     * Booking option date deleted.
     *
     * @param \mod_booking\event\bookingoptiondate_deleted $event
     */
    public static function bookingoptiondate_deleted(\mod_booking\event\bookingoptiondate_deleted $event) {
        // Implement if necessary.
    }

    /**
     * When a booking option is completed, we send a mail to the user (as long as sendmail is activated).
     *
     * @param \mod_booking\event\bookingoption_completed $event
     */
    public static function bookingoption_completed(\mod_booking\event\bookingoption_completed $event) {

        global $CFG;
        require_once($CFG->dirroot . '/mod/booking/lib.php');

        $optionid = $event->objectid;
        $cmid = $event->other['cmid'];

        $bookingoption = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $selecteduserid = $event->relateduserid;

        // Here, we check if the activity has to be completed for the concerned users.
        booking_activitycompletion(
            [$selecteduserid],
            $bookingoption->booking->settings,
            $cmid,
            $optionid
        );

        if (empty(get_config('booking', 'certificatemanualtrigger'))) {
            // Evaluate and execute certificate conditions for the completed option.
            certificate_conditions::evaluate_certificate_conditions(
                $event,
                $selecteduserid,
                $optionid
            );
        }
        if (
            empty($bookingoption->booking->settings->sendmail)
            || !get_config('booking', 'uselegacymailtemplates')
        ) {
            // If sendmail is not set or not active, we don't do anything.
            return;
        }

        try {
            // Send a message to the user who has completed the booking option (or who has been marked for completion).
            $bookingoption->sendmessage_completed($selecteduserid);
        } catch (coding_exception | dml_exception $e) {
            debugging('Booking option completion message could not be sent. ' .
                'Exception in function observer.php/bookingoption_completed.');
        }
    }

    /**
     * When a booking option is uncompleted, we also call booking_activitycompletion.
     *
     * @param \mod_booking\event\bookingoption_uncompleted $event
     */
    public static function bookingoption_uncompleted(\mod_booking\event\bookingoption_uncompleted $event) {

        global $CFG;
        require_once($CFG->dirroot . '/mod/booking/lib.php');

        $optionid = $event->objectid;
        $cmid = $event->other['cmid'];

        $bookingoption = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $selecteduserid = $event->relateduserid;

        // Here, we check if the activity has to be uncompleted for the concerned users.
        booking_activitycompletion(
            [$selecteduserid],
            $bookingoption->booking->settings,
            $cmid,
            $optionid
        );
    }

    /**
     * Change calendar entry when custom field is changed.
     *
     * @param \mod_booking\event\custom_field_changed $event
     */
    public static function custom_field_changed(\mod_booking\event\custom_field_changed $event) {
        // Updating teacher calendar entries for all options is heavy, so move it to an adhoc task.
        // The second parameter deduplicates: repeated form saves queue the task only once.
        $task = new \mod_booking\task\update_teacher_calendar_entries_adhoc();
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * When a price category identifier was changed
     * we need to update the identifiers of all associated prices.
     *
     * @param \mod_booking\event\pricecategory_changed $event
     */
    public static function pricecategory_changed(\mod_booking\event\pricecategory_changed $event) {
        global $DB;
        $oldidentifier = $event->other['oldidentifier'];
        $newidentifier = $event->other['newidentifier'];
        $pricestochange = $DB->get_records('booking_prices', ['pricecategoryidentifier' => $oldidentifier]);
        foreach ($pricestochange as $price) {
            $price->pricecategoryidentifier = $newidentifier;
            $DB->update_record('booking_prices', $price);
        }
    }

    /**
     * This is triggered on any event. Depending on the rule, the execution is triggered.
     *
     * @param \core\event\base $event
     * @return void
     */
    public static function execute_rule(\core\event\base $event) {

        rules_info::collect_rules_for_execution($event);
        if (PHPUNIT_TEST) {
            // Process after every event when unit testing.
            // To avoid infinite loops, we need a counter.
            $counter = 0;
            while (
                (count(rules_info::$rulestoexecute) > 0
                || count(rules_info::$eventstoexecute) > 0)
                && $counter < 10
            ) {
                rules_info::filter_rules_and_execute();

                rules_info::events_to_execute();
                $counter++;
            }
        }
    }

    /**
     * A user's enrolments or course completions changed: drop the cached course state the
     * availability conditions read (see {@see user_course_state}).
     *
     * Bound to user_enrolment_created / _updated / _deleted, course_completed and
     * course_completion_updated. The affected user is relateduserid; course_completion_updated
     * (a course's completion settings were edited) carries no user, so every entry is dropped.
     *
     * @param \core\event\base $event
     * @return void
     */
    public static function user_course_state_changed(\core\event\base $event): void {
        user_course_state::invalidate((int)($event->relateduserid ?? 0));
    }

    /**
     * When a course is completed, check if the user needs to be enrolled in the next course.
     *
     * @param \core\event\course_completed $event
     * @throws coding_exception
     * @throws dml_exception
     * @throws moodle_exception
     */
    public static function course_completed(\core\event\course_completed $event) {
        global $DB, $CFG;

        self::user_course_state_changed($event);

        // Booking instances that link the course's category with the completion sync on: the booking in the option
        // of the course is completed with the completion date of the course. Runs before the site-wide setting
        // below, which would complete the same answer with the current date.
        $timecompleted = (int)$DB->get_field('course_completions', 'timecompleted', ['id' => $event->objectid]);
        $syncedanswerids = completionsync::handle_course_completed(
            (int) $event->courseid,
            (int) $event->relateduserid,
            $timecompleted
        );

        // Check if there is an associated booking_answer with status 'booked' for the userid and courseid.
        $sql = 'SELECT ba.id, ba.userid, bo.courseid, ba.optionid, ba.completed
                FROM {booking_answers} ba
                JOIN {booking_options} bo
                ON ba.optionid = bo.id
                WHERE ba.userid = :userid AND ba.waitinglist = 0 AND bo.courseid = :courseid';
        $params = ['userid' => $event->relateduserid, 'courseid' => $event->courseid];
        if (get_config('booking', 'bookingdebugmode')) {
            $event = booking_debug::create([
                'objectid' => $event->courseid,
                'context' => context_system::instance(),
                'relateduserid' => $event->relateduserid,
                'other' => [
                    'eventparams' => json_encode($event),
                ],
            ]);
            $event->trigger();
        }
        // Only execute if there are associated booking_answers.
        if ($bookedanswers = $DB->get_records_sql($sql, $params)) {
            // Call the enrolment function.
            elective::enrol_booked_users_to_course();
        }
        if (get_config('booking', 'bookingdebugmode')) {
            $event = booking_debug::create([
                'objectid' => $event->courseid,
                'context' => context_system::instance(),
                'relateduserid' => $event->relateduserid,
                'other' => [
                    'bookedanswers' => json_encode($bookedanswers),
                ],
            ]);
            $event->trigger();
        }
        if (!empty($bookedanswers) && get_config('booking', 'automaticbookingoptioncompletion')) {
            require_once($CFG->dirroot . '/mod/booking/lib.php');
            foreach ($bookedanswers as $bookedanswer) {
                if (in_array((int) $bookedanswer->id, $syncedanswerids, true)) {
                    continue;
                }
                $settings = singleton_service::get_instance_of_booking_option_settings($bookedanswer->optionid);
                $bookingoption = singleton_service::get_instance_of_booking_option($settings->cmid, $settings->id);
                if (empty($bookedanswer->completed)) {
                    $bookingoption->toggle_user_completion($bookedanswer->userid);
                }
            }
        }
    }

    /**
     * React on update of course module and purge singleton & caches.
     *
     * @param course_module_updated $event
     *
     * @return void
     *
     */
    public static function course_module_updated(course_module_updated $event) {

        if (!empty($event->objectid)) {
            $cm = get_coursemodule_from_id('booking', $event->objectid);
            if (!empty($cm->id)) {
                booking::purge_cache_for_booking_instance_by_cmid($cm->id);
            }
        }
    }

    /**
     * React on removal of group members and purge singleton & caches.
     *
     * @param base $event
     *
     * @return void
     *
     */
    public static function group_membership_changed(base $event) {

        // Now we check this booking instance to see if users lost their access.
        $context = context_course::instance($event->courseid);
        checkanswers::create_bookinganswers_check_tasks(
            $context->id,
            checkanswers::CHECK_CM_VISIBILITY,
            checkanswers::ACTION_DELETE,
            $event->relateduserid
        );

        // Sync group membership to booking enrolments.
        $membershipadded = ($event->eventname === '\\core\\event\\group_member_added');
        \mod_booking\local\sync\booking_enrolment::queue_source_membership_sync(
            'group',
            (int)$event->objectid,
            (int)$event->relateduserid,
            $membershipadded
        );
    }

    /**
     * React on cohort_member_added and cohort_member_removed events.
     *
     * @param base $event
     * @return void
     */
    public static function cohort_membership_changed(base $event) {
        $membershipadded = ($event->eventname === '\\core\\event\\cohort_member_added');
        \mod_booking\local\sync\booking_enrolment::queue_source_membership_sync(
            'cohort',
            (int)$event->objectid,
            (int)$event->relateduserid,
            $membershipadded
        );
    }

    /**
     * React on template_switched which is triggered by template switcher.
     *
     * @param template_switched $event
     */
    public static function template_switched(template_switched $event) {
        // Nothing to do. The choice is stored for the user by the table itself, and the columns are
        // arranged for the chosen view on every request, see bookingoptions_wbtable::apply_template_layout().
        // The cached table definition is shared by all users and must not be changed here.
    }

    /**
     * React on the bookinganswer_presencechanged event.
     * @param bookinganswer_presencechanged $event
     * @return void
     */
    public static function bookinganswer_presencechanged(bookinganswer_presencechanged $event) {
        $data = $event->get_data();
        if ($data['other']['presencenew'] == $data['other']['presenceold']) {
            return;
        }
        if (
            $data['other']['presencenew'] == get_config('booking', 'presencestatustoissuecertificate')
            && get_config('booking', 'certificateon')
            && empty(get_config('booking', 'certificatemanualtrigger'))
        ) {
            $certificateid = booking_option::get_value_of_json_by_key((int)$data['objectid'], 'certificate') ?? 0;
            if (!empty($certificateid)) {
                certificateclass::issue_certificate($data['objectid'], $data['relateduserid'], 0, (int)$certificateid);
            }
        }
    }

    /**
     * React on the bookinganswer_notesedited event.
     * @param bookinganswer_notesedited $event
     * @return void
     */
    public static function bookinganswer_notesedited(bookinganswer_notesedited $event) {
        // In the future, we might want to do something here.
        // For now, we just return.
        return;
    }

    /**
     * React on the item added event from local shoppingcart.
     * @param item_added $event
     * @return void
     */
    public static function shoppingcart_item_added(item_added $event) {
        $eventdata = $event->get_data();
        if (
            empty($eventdata)
            || ($eventdata['other']['component'] ?? null) !== 'mod_booking'
        ) {
            return;
        }
        // Any data that is stored in a form is deleted from the cache if an item is added to the shoppingcart.
        // The form data is keyed by the buyer (relateduserid), not by the cashier who triggered the event.
        $buyerid = $eventdata['relateduserid'] ?? $eventdata['userid'];
        $customformstore = new customformstore($buyerid, $eventdata['other']['itemid']);
        $customformstore->delete_customform_data();
        return;
    }

    /**
     * Observer for the competency_updated event.
     *
     * @param \core\event\competency_updated $event
     */
    public static function competency_updated(\core\event\competency_updated $event): void {
        $competencyid = (int)$event->objectid;
        cache_helper::invalidate_by_event('setbackcompetenciesshortnamescache', [$competencyid]);
    }

    /**
     * Observer for the competency_deleted event.
     *
     * @param \core\event\competency_deleted $event
     */
    public static function competency_deleted(\core\event\competency_deleted $event): void {
        cache_helper::purge_by_event('setbackusercompetenciescache');
    }

    /**
     * Observer for the competency_user_competency_rated event.
     *
     * @param \core\event\competency_user_competency_rated $event
     */
    public static function competency_user_competency_rated(\core\event\competency_user_competency_rated $event): void {
        $userid = (int)$event->relateduserid;
        cache_helper::invalidate_by_event('setbackusercompetenciescache', [$userid]);
    }

    /**
     * Observer for the competency_user_competency_rated_in_plan event.
     *
     * @param \core\event\competency_user_competency_rated_in_plan $event
     */
    public static function competency_user_competency_rated_in_plan(
        \core\event\competency_user_competency_rated_in_plan $event
    ): void {
        $userid = (int)$event->relateduserid;
        cache_helper::invalidate_by_event('setbackusercompetenciescache', [$userid]);
    }

    /**
     * Observer for the competency_user_competency_rated_in_course event.
     *
     * @param \core\event\competency_user_competency_rated_in_course $event
     */
    public static function competency_user_competency_rated_in_course(
        \core\event\competency_user_competency_rated_in_course $event
    ): void {
        $userid = (int)$event->relateduserid;
        cache_helper::invalidate_by_event('setbackusercompetenciescache', [$userid]);
    }

    /**
     * Observer for the following events:
     *
     * - core_customfield\event\field_created
     * - core_customfield\event\field_updated
     * - core_customfield\event\field_deleted
     *
     * @param core\event\base $event
     * @return void
     */
    public static function customfield_created_updated_deleted(base $event): void {
        // Invalidating with an empty key list would be a no-op, the whole cache needs to be purged.
        cache_helper::purge_by_event('setbackcustomfields');

        // A changed field definition changes the display values of many booking options at once.
        reindex::request_full_reindex();
    }

    /**
     * Observer for the teacher_added and teacher_removed events.
     *
     * The names of the teachers are part of the search document of the booking option, but a
     * teacher change does not touch the option record.
     *
     * @param base $event
     * @return void
     */
    public static function teacher_of_option_changed(base $event): void {
        reindex::mark_option_modified((int) $event->objectid);
    }

    /**
     * Observer for the course_updated event.
     *
     * The full name of the connected course is part of the search document of a booking option.
     *
     * @param \core\event\course_updated $event
     * @return void
     */
    public static function course_updated(\core\event\course_updated $event): void {
        reindex::mark_options_of_connected_course_modified((int) $event->objectid);
    }

    /**
     * Observer for the course_created event.
     *
     * A booking instance can link a course category: every course created there gets a booking option. The
     * observer only checks a cached map and queues an adhoc task, see \mod_booking\local\autocreateoption.
     *
     * @param \core\event\course_created $event
     * @return void
     */
    public static function course_created(\core\event\course_created $event): void {
        autocreateoption::handle_new_course((int) $event->objectid);
    }

    /**
     * Observer for the course_restored event.
     *
     * Restoring, duplicating and copying into a new course does not fire course_created, only this event.
     * Restores into an existing course (e.g. the upload course tool) are ignored.
     *
     * @param \core\event\course_restored $event
     * @return void
     */
    public static function course_restored(\core\event\course_restored $event): void {
        global $CFG;

        if (!class_exists('backup')) {
            require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        }
        if ((int) ($event->other['target'] ?? -1) !== backup::TARGET_NEW_COURSE) {
            return;
        }
        $iscopy = (int) ($event->other['mode'] ?? -1) === backup::MODE_COPY;
        autocreateoption::handle_new_course(
            (int) $event->objectid,
            (int) ($event->other['originalcourseid'] ?? 0),
            $iscopy
        );
    }

    /**
     * Observer for the user_enrolment_created, _updated and _deleted events.
     *
     * Users enrolled in a course are booked into the option that was auto-created for it, and removed again when
     * they have no enrolment left. The observer only checks a cached set of courses and queues one task per
     * course, see \mod_booking\local\sync\enrolmentsync.
     *
     * @param \core\event\base $event
     * @return void
     */
    public static function course_enrolment_sync(\core\event\base $event): void {
        enrolmentsync::handle_enrolment_event((int) $event->courseid);
    }
}
