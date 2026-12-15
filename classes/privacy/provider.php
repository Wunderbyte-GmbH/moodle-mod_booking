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
 * Privacy provider implementation for mod_booking.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH
 * @author Michael Pollak <moodle@michaelpollak.org>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\privacy;

use cache_helper;
use coding_exception;
use context;
use context_module;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use dml_exception;
use mod_booking\booking;
use mod_booking\local\ticket\ticket_manager;
use mod_booking\teachers_handler;
use stdClass;

/**
 * Class privacy provider implementation for mod_booking.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH
 * @author Michael Pollak <moodle@michaelpollak.org>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Return the fields which contain personal data.
     *
     * @param collection $collection a reference to the collection to use to store the metadata.
     * @return collection the updated collection of metadata items.
     */
    public static function get_metadata(collection $collection): collection {

        $collection->add_database_table(
            'booking_answers',
            [
                'userid' => 'privacy:metadata:bookinganswers:userid',
                'bookingid' => 'privacy:metadata:bookinganswers:bookingid',
                'optionid' => 'privacy:metadata:bookinganswers:optionid',
                'completed' => 'privacy:metadata:bookinganswers:completed',
                'timemodified' => 'privacy:metadata:bookinganswers:timemodified',
                'timecreated' => 'privacy:metadata:bookinganswers:timecreated',
                'waitinglist' => 'privacy:metadata:bookinganswers:waitinglist',
                'frombookingid' => 'privacy:metadata:bookinganswers:frombookingid',
                'numrec' => 'privacy:metadata:bookinganswers:numrec',
                'status' => 'privacy:metadata:bookinganswers:status',
                'notes' => 'privacy:metadata:bookinganswers:notes',
            ],
            'privacy:metadata:bookinganswers'
        );

        $collection->add_database_table(
            'booking_history',
            [
                'userid' => 'privacy:metadata:bookinghistory:userid',
                'status' => 'privacy:metadata:bookinghistory:status',
                'json' => 'privacy:metadata:bookinghistory:json',
            ],
            'privacy:metadata:bookinghistory'
        );

        $collection->add_database_table(
            'booking_waitlist_offers',
            [
                'userid' => 'privacy:metadata:bookingwaitlistoffers:userid',
                'optionid' => 'privacy:metadata:bookingwaitlistoffers:optionid',
                'status' => 'privacy:metadata:bookingwaitlistoffers:status',
                'offeredat' => 'privacy:metadata:bookingwaitlistoffers:offeredat',
                'expiresat' => 'privacy:metadata:bookingwaitlistoffers:expiresat',
                'timecreated' => 'privacy:metadata:bookingwaitlistoffers:timecreated',
            ],
            'privacy:metadata:bookingwaitlistoffers'
        );

        $collection->add_database_table(
            'booking_waitlist_declines',
            [
                'userid' => 'privacy:metadata:bookingwaitlistdeclines:userid',
                'optionid' => 'privacy:metadata:bookingwaitlistdeclines:optionid',
                'reason' => 'privacy:metadata:bookingwaitlistdeclines:reason',
                'timecreated' => 'privacy:metadata:bookingwaitlistdeclines:timecreated',
            ],
            'privacy:metadata:bookingwaitlistdeclines'
        );

        $collection->add_database_table(
            'booking_bulk_check',
            [
                'userid' => 'privacy:metadata:booking_bulk_check:userid',
                'ruleid' => 'privacy:metadata:booking_bulk_check:ruleid',
                'optionid' => 'privacy:metadata:booking_bulk_check:optionid',
                'status' => 'privacy:metadata:booking_bulk_check:status',
                'scheduledtime' => 'privacy:metadata:booking_bulk_check:scheduledtime',
            ],
            'privacy:metadata:booking_bulk_check'
        );

        $collection->add_database_table(
            'booking_ratings',
            [
                'userid' => 'privacy:metadata:bookingratings:userid',
                'optionid' => 'privacy:metadata:bookingratings:optionid',
                'rate' => 'privacy:metadata:bookingratings:rate',
            ],
            'privacy:metadata:bookingratings'
        );

        $collection->add_database_table(
            'booking_teachers',
            [
                'bookingid' => 'privacy:metadata:bookingteachers:bookingid',
                'userid' => 'privacy:metadata:bookingteachers:userid',
                'optionid' => 'privacy:metadata:bookingteachers:optionid',
                'completed' => 'privacy:metadata:bookingteachers:completed',
                'calendarid' => 'privacy:metadata:bookingteachers:calendarid',
            ],
            'privacy:metadata:bookingteachers'
        );

        $collection->add_database_table(
            'booking_icalsequence',
            [
                'userid' => 'privacy:metadata:bookingicalsequence:userid',
                'optionid' => 'privacy:metadata:bookingicalsequence:optionid',
                'sequencevalue' => 'privacy:metadata:bookingicalsequence:sequencevalue',
            ],
            'privacy:metadata:bookingicalsequence'
        );

        $collection->add_database_table(
            'booking_userevents',
            [
                'userid' => 'privacy:metadata:bookinguserevents:userid',
                'optionid' => 'privacy:metadata:bookinguserevents:optionid',
                'optiondateid' => 'privacy:metadata:bookinguserevents:optiondateid',
                'eventid' => 'privacy:metadata:bookinguserevents:eventid',
            ],
            'privacy:metadata:bookinguserevents'
        );

        $collection->add_database_table(
            'booking_optiondates_teachers',
            [
                'optiondateid' => 'privacy:metadata:bookingoptiondatesteachers:optiondateid',
                'userid' => 'privacy:metadata:bookingoptiondatesteachers:userid',
            ],
            'privacy:metadata:bookingoptiondatesteachers'
        );

        $collection->add_database_table(
            'booking_subbooking_answers',
            [
                'itemid' => 'privacy:metadata:bookingsubbookinganswers:itemid',
                'optionid' => 'privacy:metadata:bookingsubbookinganswers:optionid',
                'sboptionid' => 'privacy:metadata:bookingsubbookinganswers:sboptionid',
                'userid' => 'privacy:metadata:bookingsubbookinganswers:userid',
                'usermodified' => 'privacy:metadata:bookingsubbookinganswers:usermodified',
                'json' => 'privacy:metadata:bookingsubbookinganswers:json',
                'timestart' => 'privacy:metadata:bookingsubbookinganswers:timestart',
                'timeend' => 'privacy:metadata:bookingsubbookinganswers:timeend',
                'status' => 'privacy:metadata:bookingsubbookinganswers:status',
                'timecreated' => 'privacy:metadata:bookingsubbookinganswers:timecreated',
                'timemodified' => 'privacy:metadata:bookingsubbookinganswers:timemodified',
            ],
            'privacy:metadata:bookingsubbookinganswers'
        );

        $collection->add_database_table(
            'booking_odt_deductions',
            [
                'optiondateid' => 'privacy:metadata:bookingodtdeductions:optiondateid',
                'userid' => 'privacy:metadata:bookingodtdeductions:userid',
                'reason' => 'privacy:metadata:bookingodtdeductions:reason',
                'usermodified' => 'privacy:metadata:bookingodtdeductions:usermodified',
                'timecreated' => 'privacy:metadata:bookingodtdeductions:timecreated',
                'timemodified' => 'privacy:metadata:bookingodtdeductions:timemodified',
            ],
            'privacy:metadata:bookingodtdeductions'
        );

        $collection->add_database_table(
            'booking_enrollink_bundles',
            [
                'courseid' => 'privacy:metadata:bookingenrollinkbundles:courseid',
                'userid' => 'privacy:metadata:bookingenrollinkbundles:userid',
                'timecreated' => 'privacy:metadata:bookingenrollinkbundles:timecreated',
                'places' => 'privacy:metadata:bookingenrollinkbundles:places',
                'erlid' => 'privacy:metadata:bookingenrollinkbundles:erlid',
                'timemodified' => 'privacy:metadata:bookingenrollinkbundles:timemodified',
                'usermodified' => 'privacy:metadata:bookingenrollinkbundles:usermodified',
                'baid' => 'privacy:metadata:bookingenrollinkbundles:baid',
                'optionid' => 'privacy:metadata:bookingenrollinkbundles:optionid',
            ],
            'privacy:metadata:bookingenrollinkbundles'
        );

        $collection->add_database_table(
            'booking_enrollink_items',
            [
                'erlid' => 'privacy:metadata:bookingenrollinkitems:erlid',
                'userid' => 'privacy:metadata:bookingenrollinkitems:userid',
                'consumed' => 'privacy:metadata:bookingenrollinkitems:consumed',
                'timecreated' => 'privacy:metadata:bookingenrollinkitems:timecreated',
                'timemodified' => 'privacy:metadata:bookingenrollinkitems:timemodified',
            ],
            'privacy:metadata:bookingenrollinkitems'
        );

        $collection->add_database_table(
            'booking_optiondates_answers',
            [
                'optiondateid' => 'privacy:metadata:bookingoptiondatesanswers:optiondateid',
                'optionid' => 'privacy:metadata:bookingoptiondatesanswers:optionid',
                'userid' => 'privacy:metadata:bookingoptiondatesanswers:userid',
                'status' => 'privacy:metadata:bookingoptiondatesanswers:status',
                'json' => 'privacy:metadata:bookingoptiondatesanswers:json',
                'notes' => 'privacy:metadata:bookingoptiondatesanswers:notes',
                'usermodified' => 'privacy:metadata:bookingoptiondatesanswers:usermodified',
                'timecreated' => 'privacy:metadata:bookingoptiondatesanswers:timecreated',
                'timemodified' => 'privacy:metadata:bookingoptiondatesanswers:timemodified',
            ],
            'privacy:metadata:bookingoptiondatesanswers'
        );

        $collection->add_database_table(
            'booking_slot_moves',
            [
                'optionid' => 'privacy:metadata:bookingslotmoves:optionid',
                'baid' => 'privacy:metadata:bookingslotmoves:baid',
                'userid' => 'privacy:metadata:bookingslotmoves:userid',
                'newslots' => 'privacy:metadata:bookingslotmoves:newslots',
                'oldslots' => 'privacy:metadata:bookingslotmoves:oldslots',
                'pricedelta' => 'privacy:metadata:bookingslotmoves:pricedelta',
                'status' => 'privacy:metadata:bookingslotmoves:status',
                'expiry' => 'privacy:metadata:bookingslotmoves:expiry',
                'identifier' => 'privacy:metadata:bookingslotmoves:identifier',
                'timecreated' => 'privacy:metadata:bookingslotmoves:timecreated',
                'timemodified' => 'privacy:metadata:bookingslotmoves:timemodified',
            ],
            'privacy:metadata:bookingslotmoves'
        );

        $collection->add_database_table(
            'booking_pending_data',
            [
                'userid' => 'privacy:metadata:bookingpendingdata:userid',
                'optionid' => 'privacy:metadata:bookingpendingdata:optionid',
                'area' => 'privacy:metadata:bookingpendingdata:area',
                'json' => 'privacy:metadata:bookingpendingdata:json',
                'timecreated' => 'privacy:metadata:bookingpendingdata:timecreated',
            ],
            'privacy:metadata:bookingpendingdata'
        );

        $collection->add_database_table(
            'booking_slot_student_teacher',
            [
                'optionid' => 'privacy:metadata:bookingslotstudentteacher:optionid',
                'userid' => 'privacy:metadata:bookingslotstudentteacher:userid',
                'teacherid' => 'privacy:metadata:bookingslotstudentteacher:teacherid',
                'timecreated' => 'privacy:metadata:bookingslotstudentteacher:timecreated',
                'timemodified' => 'privacy:metadata:bookingslotstudentteacher:timemodified',
            ],
            'privacy:metadata:bookingslotstudentteacher'
        );

        $collection->add_database_table(
            'booking_sync_attempts',
            [
                'syncruleid' => 'privacy:metadata:bookingsyncattempts:syncruleid',
                'bookingoptionid' => 'privacy:metadata:bookingsyncattempts:bookingoptionid',
                'userid' => 'privacy:metadata:bookingsyncattempts:userid',
                'action' => 'privacy:metadata:bookingsyncattempts:action',
                'reasoncode' => 'privacy:metadata:bookingsyncattempts:reasoncode',
                'reasonmessage' => 'privacy:metadata:bookingsyncattempts:reasonmessage',
                'timecreated' => 'privacy:metadata:bookingsyncattempts:timecreated',
            ],
            'privacy:metadata:bookingsyncattempts'
        );

        $collection->add_database_table(
            'booking_teacher_unavailability',
            [
                'optionid' => 'privacy:metadata:bookingteacherunavailability:optionid',
                'teacherid' => 'privacy:metadata:bookingteacherunavailability:teacherid',
                'unavailable_from' => 'privacy:metadata:bookingteacherunavailability:unavailablefrom',
                'unavailable_until' => 'privacy:metadata:bookingteacherunavailability:unavailableuntil',
                'reason' => 'privacy:metadata:bookingteacherunavailability:reason',
                'timecreated' => 'privacy:metadata:bookingteacherunavailability:timecreated',
            ],
            'privacy:metadata:bookingteacherunavailability'
        );

        $collection->add_database_table(
            'booking_tickets',
            [
                'optionid' => 'privacy:metadata:bookingtickets:optionid',
                'userid' => 'privacy:metadata:bookingtickets:userid',
                'answerid' => 'privacy:metadata:bookingtickets:answerid',
                'code' => 'privacy:metadata:bookingtickets:code',
                'status' => 'privacy:metadata:bookingtickets:status',
                'personalized' => 'privacy:metadata:bookingtickets:personalized',
                'timecreated' => 'privacy:metadata:bookingtickets:timecreated',
                'timemodified' => 'privacy:metadata:bookingtickets:timemodified',
                'timerevoked' => 'privacy:metadata:bookingtickets:timerevoked',
                'json' => 'privacy:metadata:bookingtickets:json',
            ],
            'privacy:metadata:bookingtickets'
        );

        // The booking action "Execute REST script" (bo_actions\action_types\executerestscript)
        // is the only place where this plugin transmits data to an external system. Nothing is
        // sent unless a trainer/admin explicitly configures such an action on a booking option;
        // the target endpoint is defined in that configuration, so no fixed third party can be
        // named here. Depending on the configuration, the request contains the booking user's
        // profile data, their custom booking form answers and any placeholder values used in
        // the configured JSON body.
        $collection->add_external_location_link(
            'restscript',
            [
                'firstname' => 'privacy:metadata:restscript:firstname',
                'lastname' => 'privacy:metadata:restscript:lastname',
                'email' => 'privacy:metadata:restscript:email',
                'username' => 'privacy:metadata:restscript:username',
                'customform' => 'privacy:metadata:restscript:customform',
                'placeholders' => 'privacy:metadata:restscript:placeholders',
            ],
            'privacy:metadata:restscript'
        );

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid the userid.
     * @return contextlist the list of contexts containing user info for the user.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {

        // Add if the user booked an event.
        $sql = "SELECT c.id
            FROM {context} c
            INNER JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
            INNER JOIN {modules} m ON m.id = cm.module AND m.name = :modname
            INNER JOIN {booking} boo ON boo.id = cm.instance
            INNER JOIN {booking_answers} ans ON ans.bookingid = boo.id
            WHERE ans.userid = :userid";
        $sql2 = "SELECT c.id
            FROM {context} c
            INNER JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
            INNER JOIN {modules} m ON m.id = cm.module AND m.name = :modname
            INNER JOIN {booking} boo ON boo.id = cm.instance
            INNER JOIN {booking_teachers} tea ON tea.bookingid = boo.id
            WHERE tea.userid = :userid";
        $sql3 = "SELECT c.id
            FROM {context} c
            INNER JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
            INNER JOIN {modules} m ON m.id = cm.module AND m.name = :modname
            INNER JOIN {booking} boo ON boo.id = cm.instance
            INNER JOIN {booking_options} opt ON opt.bookingid = boo.id
            INNER JOIN {booking_tickets} tic ON tic.optionid = opt.id
            WHERE tic.userid = :userid";

        $params = [
            'modname' => 'booking',
            'contextlevel' => CONTEXT_MODULE,
            'userid' => $userid,
        ];

        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, $params);
        $contextlist->add_from_sql($sql2, $params);
        $contextlist->add_from_sql($sql3, $params);

        return $contextlist;
    }

    /**
     * Export personal data for the given approved_contextlist.
     * User and context information is contained within the contextlist.
     * @param approved_contextlist $contextlist a list of contexts approved for export.
     * @throws coding_exception
     * @throws dml_exception
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        if (!$contextlist->count()) {
            return;
        }

        $user = $contextlist->get_user();

        [$contextsql, $contextparams] = $DB->get_in_or_equal($contextlist->get_contextids(), SQL_PARAMS_NAMED);

        $sql = "SELECT  ans.id,
                        cm.id AS cmid,
                        boo.id AS bookingid,
                        boo.name AS bookingname,
                        cm.course AS courseid,
                        ans.optionid AS bookedoption,
                        ans.timecreated AS bookingcreated,
                        ans.timemodified AS bookingmodified,
                        ans.waitinglist AS waitinglist,
                        ans.status AS status,
                        ans.notes AS notes,
                        opt.text AS bookedoptiontext,
                        opt.coursestarttime AS coursestart,
                        opt.courseendtime AS courseend,
                        rat.rate AS rating
                  FROM {context} c
            INNER JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
            INNER JOIN {modules} m ON m.id = cm.module AND m.name = :modname
            INNER JOIN {booking} boo ON boo.id = cm.instance
            INNER JOIN {booking_answers} ans ON ans.bookingid = boo.id
            INNER JOIN {booking_options} opt ON opt.id = ans.optionid
             LEFT JOIN {booking_ratings} rat ON rat.optionid = opt.id AND rat.userid = ans.userid
                 WHERE c.id {$contextsql}
                       AND ans.userid = :userid
              ORDER BY cm.id, ans.id";

        $params = ['modname' => 'booking', 'contextlevel' => CONTEXT_MODULE, 'userid' => $user->id] + $contextparams;

        // Reference to the instance seen in the last iteration of the loop. By comparing this with the current record, and
        // because we know the results are ordered, we know when we've moved to the subscription for a new instance and therefore
        // when we can export the complete data for the last instance. Used this idea from mod_choice, thank you.
        $lastcmid = null;
        $bookingdata = [];
        $possiblehistorystatuses = booking::get_array_of_possible_booking_history_statuses();

        $bookinganswers = $DB->get_recordset_sql($sql, $params);
        foreach ($bookinganswers as $bookinganswer) {
            // If we've moved to a new instance, then write the last bookingdata and reinit the bookingdata array.
            if ($lastcmid != $bookinganswer->cmid) {
                if (!empty($bookingdata)) {
                    $context = context_module::instance($lastcmid);
                    self::export_booking($bookingdata, $context, $user);
                }
                // The complete booking history of the user in this instance, not only the history of one answer.
                $historydata = $DB->get_records(
                    'booking_history',
                    ['userid' => $user->id, 'bookingid' => $bookinganswer->bookingid],
                    'id'
                );
                foreach ($historydata as $history) {
                    $history->status = $possiblehistorystatuses[$history->status] ?? $history->status;
                }
                $bookingdata = [
                    'bookingname' => $bookinganswer->bookingname,
                    'bookedoptions' => [],
                    'historydata' => $historydata,
                ];
            }
            // One entry per answer of the user, only for the options the user actually booked.
            $bookingdata['bookedoptions'][] = [
                'option' => $bookinganswer->bookedoptiontext,
                'coursestart' => \core_privacy\local\request\transform::datetime($bookinganswer->coursestart),
                'courseend' => \core_privacy\local\request\transform::datetime($bookinganswer->courseend),
                'timebooked' => \core_privacy\local\request\transform::datetime($bookinganswer->bookingcreated),
                'timelastmodified' => \core_privacy\local\request\transform::datetime($bookinganswer->bookingmodified),
                'waitinglist' => $bookinganswer->waitinglist,
                'status' => $bookinganswer->status,
                'notes' => $bookinganswer->notes,
                'rating' => $bookinganswer->rating,
            ];
            $lastcmid = $bookinganswer->cmid;
        }
        $bookinganswers->close();

        // The data for the last activity won't have been written yet, so make sure to write it now!
        if (!empty($bookingdata)) {
            $context = context_module::instance($lastcmid);
            self::export_booking($bookingdata, $context, $user);
        }

        // Export the user's entry tickets, grouped per booking instance.
        $sql = "SELECT tic.id,
                       cm.id AS cmid,
                       opt.text AS optionname,
                       tic.code,
                       tic.status,
                       tic.personalized,
                       tic.timecreated,
                       tic.timerevoked
                  FROM {context} c
            INNER JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
            INNER JOIN {modules} m ON m.id = cm.module AND m.name = :modname
            INNER JOIN {booking} boo ON boo.id = cm.instance
            INNER JOIN {booking_options} opt ON opt.bookingid = boo.id
            INNER JOIN {booking_tickets} tic ON tic.optionid = opt.id
                 WHERE c.id {$contextsql}
                       AND tic.userid = :userid
              ORDER BY cm.id, tic.id";

        $ticketspercm = [];
        foreach ($DB->get_records_sql($sql, $params) as $ticket) {
            $ticketspercm[$ticket->cmid][] = [
                'option' => $ticket->optionname,
                'code' => $ticket->code,
                'status' => $ticket->status,
                'personalized' => \core_privacy\local\request\transform::yesno($ticket->personalized),
                'timecreated' => \core_privacy\local\request\transform::datetime($ticket->timecreated),
                'timerevoked' => $ticket->timerevoked
                    ? \core_privacy\local\request\transform::datetime($ticket->timerevoked)
                    : '',
            ];
        }
        foreach ($ticketspercm as $cmid => $tickets) {
            writer::with_context(context_module::instance($cmid))->export_data(
                [get_string('mytickets', 'mod_booking')],
                (object) ['tickets' => $tickets]
            );
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param context $context the context to delete in.
     * @throws coding_exception
     * @throws dml_exception
     */
    public static function delete_data_for_all_users_in_context(context $context) {
        global $DB;
        if (!$context instanceof context_module) {
            return;
        }
        if ($cm = get_coursemodule_from_id('booking', $context->instanceid)) {
            // Delete all entry tickets (rows and PDF files) within the instance first,
            // while the option -> cm resolution for the file area still works.
            ticket_manager::delete_tickets_for_booking($cm->instance);
            // Delete all booking answers within the instance.
            $DB->delete_records('booking_answers', ['bookingid' => $cm->instance]);
            $DB->delete_records('booking_history', ['bookingid' => $cm->instance]);
            // Delete all teachers within the instance.
            $DB->delete_records('booking_teachers', ['bookingid' => $cm->instance]);

            // Also delete all entries for booking_optiondates_teachers in context.
            teachers_handler::delete_booking_optiondates_teachers_by_bookingid($cm->instance);

            // Find all ratings within the instance.
            $ratingswhere = 'id IN (SELECT id
                FROM {booking_ratings} br
                INNER JOIN {booking_options} bo
                ON br.optionid = bo.id
                WHERE bo.bookingid = :bookingid)';
            // Delete all ratings within the instance.
            $DB->delete_records_select('booking_ratings', $ratingswhere, ['bookingid' => $cm->instance]);

            // Find all icalsequence records within the instance.
            $icalsequencewhere = 'id IN (SELECT id
                FROM {booking_icalsequence} bi
                INNER JOIN {booking_options} bo
                ON bi.optionid = bo.id
                WHERE bo.bookingid = :bookingid)';
            // Delete all icalsequence records within the instance.
            $DB->delete_records_select('booking_icalsequence', $icalsequencewhere, ['bookingid' => $cm->instance]);

            // Find all entries in booking_userevents within the instance and delete the associated events from {event}.
            $eventswhere = 'id IN (SELECT eventid
                FROM {booking_userevents} bue
                INNER JOIN {booking_options} bo
                ON bue.optionid = bo.id
                WHERE bo.bookingid = :bookingid)';
            // Delete all entries in booking_userevents within the instance.
            $DB->delete_records_select('event', $eventswhere, ['bookingid' => $cm->instance]);

            // Now, find all entries in booking_userevents within the instance.
            $usereventswhere = 'id IN (SELECT id
                FROM {booking_userevents} bue
                INNER JOIN {booking_options} bo
                ON bue.optionid = bo.id
                WHERE bo.bookingid = :bookingid)';
            // Now we can delete all entries in booking_userevents within the instance.
            $DB->delete_records_select('booking_userevents', $usereventswhere, ['bookingid' => $cm->instance]);
            $DB->delete_records('booking_history', ['bookingid' => $cm->instance]);

            // Slot booking and sync data is keyed by option, so delete via the options of the instance.
            $optionswhere = 'optionid IN (SELECT id FROM {booking_options} WHERE bookingid = :bookingid)';
            $DB->delete_records_select('booking_bulk_check', $optionswhere, ['bookingid' => $cm->instance]);
            $DB->delete_records_select('booking_pending_data', $optionswhere, ['bookingid' => $cm->instance]);
            $DB->delete_records_select('booking_slot_moves', $optionswhere, ['bookingid' => $cm->instance]);
            $DB->delete_records_select('booking_slot_student_teacher', $optionswhere, ['bookingid' => $cm->instance]);
            $DB->delete_records_select('booking_teacher_unavailability', $optionswhere, ['bookingid' => $cm->instance]);
            $DB->delete_records_select(
                'booking_sync_attempts',
                'bookingoptionid IN (SELECT id FROM {booking_options} WHERE bookingid = :bookingid)',
                ['bookingid' => $cm->instance]
            );
        }
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist a list of contexts approved for deletion.
     * @throws dml_exception
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof context_module) {
                continue;
            }
            $instanceid = $DB->get_field('course_modules', 'instance', ['id' => $context->instanceid], MUST_EXIST);
            // Entry tickets (rows and PDF files) of this user within the instance.
            ticket_manager::delete_tickets_for_booking((int) $instanceid, [$userid]);
            $DB->delete_records('booking_answers', ['bookingid' => $instanceid, 'userid' => $userid]);
            $DB->delete_records('booking_history', ['bookingid' => $instanceid, 'userid' => $userid]);
            $DB->delete_records('booking_teachers', ['bookingid' => $instanceid, 'userid' => $userid]);
            // Also delete all entries for booking_optiondates_teachers in context for the user.
            teachers_handler::delete_booking_optiondates_teachers_by_bookingid($instanceid, $userid);
            // Queued or parked rule mails of the bulk send check for options of this instance.
            $DB->delete_records_select(
                'booking_bulk_check',
                'userid = :userid AND optionid IN (SELECT id FROM {booking_options} WHERE bookingid = :bookingid)',
                ['userid' => $userid, 'bookingid' => $instanceid]
            );
        }

        // Ratings, icalsequence and userevents do not have a booking id and will therefore be deleted independent of contexts.
        $DB->delete_records('booking_ratings', ['userid' => $userid]);
        $DB->delete_records('booking_icalsequence', ['userid' => $userid]);

        // Before deleting from booking_userevents, we first have to delete the associated events in table {event}.
        $eventswhere = 'id IN (SELECT eventid
                FROM {booking_userevents}
                WHERE userid = :userid)';
        $DB->delete_records_select('event', $eventswhere, ['userid' => $userid]);

        // Now, we can delete the records in booking_userevents.
        $DB->delete_records('booking_userevents', ['userid' => $userid]);

        // Slot booking and sync data (keyed by option, not by booking id) is deleted independent of contexts too.
        $DB->delete_records('booking_slot_moves', ['userid' => $userid]);
        $DB->delete_records('booking_pending_data', ['userid' => $userid]);
        $DB->delete_records('booking_sync_attempts', ['userid' => $userid]);
        $DB->delete_records('booking_slot_student_teacher', ['userid' => $userid]);
        // Where the user is the assigned teacher, the row is primarily the student's booking
        // data, so only remove the reference to the teacher instead of deleting the row.
        $DB->set_field('booking_slot_student_teacher', 'teacherid', 0, ['teacherid' => $userid]);
        $DB->delete_records('booking_teacher_unavailability', ['teacherid' => $userid]);
    }

    /**
     * Export the supplied personal data for a booking instance, along with any generic data or area files.
     *
     * @param array $bookingdata the personal data to export for the subscription.
     * @param context_module $context the context of the subscription.
     * @param stdClass $user the user record
     */
    protected static function export_booking(array $bookingdata, context_module $context, stdClass $user) {
        // Fetch the generic module data.
        $contextdata = helper::get_context_data($context, $user);

        // Merge with bookingdata and write it.
        $contextdata = (object)array_merge((array)$contextdata, $bookingdata);
        writer::with_context($context)->export_data([], $contextdata);

        // Write generic module intro files.
        helper::export_context_files($context, $user);
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param   userlist    $userlist   The userlist containing the list of users who have data in this context/plugin combination.
     */
    public static function get_users_in_context(userlist $userlist) {

        $context = $userlist->get_context();

        if (!$context instanceof \context_module) {
            return;
        }

        // Add all users with booking_answers.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_answers}", []);

        // Add teachers of booking options.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_teachers}", []);

        // Add teachers of specific sessions.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_optiondates_teachers}", []);

        // Add users with user events.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_userevents}", []);

        // Add users with ratings.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_ratings}", []);

        // Add users with entries in ical sequence table.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_icalsequence}", []);

        // Add users with booking_subbooking_answers.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_subbooking_answers}", []);

        // Add users holding entry tickets.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_tickets}", []);

        // Add users with booking_odt_deductions.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_odt_deductions}", []);

        // Add users with booking_optiondates_answers.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_optiondates_answers}", []);

        // Add users with booking_history.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_history}", []);

        // Add users with slot moves.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_slot_moves}", []);

        // Add users with data kept for cart reservations.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_pending_data}", []);

        // Add users with enrolment sync attempts.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_sync_attempts}", []);

        // Add users with queued or parked rule mails of the bulk send check.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_bulk_check}", []);

        // Add students and teachers of slot teacher assignments.
        $userlist->add_from_sql('userid', "SELECT userid FROM {booking_slot_student_teacher}", []);
        $userlist->add_from_sql('userid', "SELECT teacherid FROM {booking_slot_student_teacher}", []);

        // Add teachers with unavailability periods.
        $userlist->add_from_sql('userid', "SELECT teacherid FROM {booking_teacher_unavailability}", []);
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist The approved context and user information to delete information for.
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public static function delete_data_for_users(approved_userlist $userlist) {

        global $DB;

        $context = $userlist->get_context();

        if (!$context instanceof \context_module) {
            return;
        }

        $cm = get_coursemodule_from_id('booking', $context->instanceid);

        if (!$cm) {
            return;
        }

        $userids = $userlist->get_userids();
        [$usersql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $select = "userid $usersql";

        // Entry tickets (rows and PDF files) of the selected users within the instance.
        ticket_manager::delete_tickets_for_booking((int) $cm->instance, $userids);

        // Now delete everything related to the selected userids.
        $DB->delete_records_select('booking_answers', $select, $params);
        $DB->delete_records_select('booking_bulk_check', $select, $params);
        $DB->delete_records_select('booking_history', $select, $params);
        $DB->delete_records_select('booking_teachers', $select, $params);
        $DB->delete_records_select('booking_optiondates_teachers', $select, $params);
        cache_helper::purge_by_event('setbackcachedteachersjournal');
        $DB->delete_records_select('booking_userevents', $select, $params);
        $DB->delete_records_select('booking_ratings', $select, $params);
        $DB->delete_records_select('booking_icalsequence', $select, $params);
        $DB->delete_records_select('booking_subbooking_answers', $select, $params);
        $DB->delete_records_select('booking_odt_deductions', $select, $params);
        $DB->delete_records_select('booking_icalsequence', $select, $params);
        $DB->delete_records_select('booking_optiondates_answers', $select, $params);
        $DB->delete_records_select('booking_slot_moves', $select, $params);
        $DB->delete_records_select('booking_pending_data', $select, $params);
        $DB->delete_records_select('booking_sync_attempts', $select, $params);
        $DB->delete_records_select('booking_slot_student_teacher', $select, $params);
        // Where a deleted user is the assigned teacher, keep the student's row but drop the reference.
        $DB->set_field_select('booking_slot_student_teacher', 'teacherid', 0, "teacherid $usersql", $params);
        $DB->delete_records_select('booking_teacher_unavailability', "teacherid $usersql", $params);
    }
}
