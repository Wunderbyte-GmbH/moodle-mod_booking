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
 * Meta course enrolment plugin event handler definition.
 *
 * @package mod_booking
 * @category event
 * @copyright 2014 David Bogner
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\local_wunderbyte_table\event\template_switched',
        'callback' => 'mod_booking_observer::template_switched',
    ],
    [
        'eventname' => '\core\event\user_created',
        'callback' => 'mod_booking_observer::user_created',
    ],
    [
        'eventname' => '\core\event\user_updated',
        'callback' => 'mod_booking_observer::user_updated',
    ],
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => 'mod_booking_observer::user_deleted',
    ],
    [
        'eventname' => '\core\event\user_enrolment_deleted',
        'callback' => 'mod_booking_observer::user_enrolment_deleted',
    ],
    [
        'eventname' => '\core\event\user_enrolment_created',
        'callback' => 'mod_booking_observer::user_course_state_changed',
    ],
    [
        'eventname' => '\core\event\user_enrolment_updated',
        'callback' => 'mod_booking_observer::user_course_state_changed',
    ],
    [
        'eventname' => '\core\event\course_completion_updated',
        'callback' => 'mod_booking_observer::user_course_state_changed',
    ],
    [
        'eventname' => '\mod_booking\event\bookingoption_created',
        'callback' => 'mod_booking_observer::bookingoption_created',
    ],
    [
        'eventname' => '\mod_booking\event\bookingoption_updated',
        'callback' => 'mod_booking_observer::bookingoption_updated',
    ],
    [
        'eventname' => '\mod_booking\event\bookingoption_cancelled',
        'callback' => 'mod_booking_observer::bookingoption_cancelled',
    ],
    [
        'eventname' => '\mod_booking\event\bookingoptiondate_created',
        'callback' => 'mod_booking_observer::bookingoptiondate_created',
    ],
    [
        'eventname' => '\mod_booking\event\bookingoptiondate_deleted',
        'callback' => 'mod_booking_observer::bookingoptiondate_deleted',
    ],
    [
        'eventname' => '\mod_booking\event\custom_field_changed',
        'callback' => 'mod_booking_observer::custom_field_changed',
    ],
    [
        'eventname' => '\mod_booking\event\bookinganswer_cancelled',
        'callback' => 'mod_booking_observer::bookinganswer_cancelled',
    ],
    [
        // Slot bookings: keep the personal calendar events in line with the booked slots.
        'eventname' => '\mod_booking\event\bookinganswer_slotbooked',
        'callback' => 'mod_booking_observer::bookinganswer_slots_changed',
    ],
    [
        'eventname' => '\mod_booking\event\bookinganswer_slotmoved',
        'callback' => 'mod_booking_observer::bookinganswer_slots_changed',
    ],
    [
        'eventname' => '\mod_booking\event\bookinganswer_slotcancelled',
        'callback' => 'mod_booking_observer::bookinganswer_slots_changed',
    ],
    [
        // Entry tickets: issue an entry ticket certificate when a booking succeeds.
        'eventname' => '\mod_booking\event\bookingoption_booked',
        'callback' => 'mod_booking_observer::bookingoption_booked',
    ],
    [
        'eventname' => '\mod_booking\event\bookingoption_completed',
        'callback' => 'mod_booking_observer::bookingoption_completed',
    ],
    [
        'eventname' => '\mod_booking\event\bookingoption_uncompleted',
        'callback' => 'mod_booking_observer::bookingoption_uncompleted',
    ],
    [
        'eventname' => '\mod_booking\event\pricecategory_changed',
        'callback' => 'mod_booking_observer::pricecategory_changed',
    ],
    [
        'eventname' => '\core\event\course_completed',
        'callback' => 'mod_booking_observer::course_completed',
    ],
    [
        'eventname' => '\core\event\course_module_updated',
        'callback' => 'mod_booking_observer::course_module_updated',
    ],
    [
        'eventname' => '\core\event\group_member_added',
        'callback' => 'mod_booking_observer::group_membership_changed',
    ],
    [
        'eventname' => '\core\event\group_member_removed',
        'callback' => 'mod_booking_observer::group_membership_changed',
    ],
    [
        'eventname' => '\core\event\cohort_member_added',
        'callback' => 'mod_booking_observer::cohort_membership_changed',
    ],
    [
        'eventname' => '\core\event\cohort_member_removed',
        'callback' => 'mod_booking_observer::cohort_membership_changed',
    ],
    [
        'eventname' => '*',
        'callback' => 'mod_booking_observer::execute_rule',
    ],
    [
        'eventname' => '\mod_booking\event\bookinganswer_presencechanged',
        'callback' => 'mod_booking_observer::bookinganswer_presencechanged',
    ],
    [
        'eventname' => '\mod_booking\event\bookinganswer_notesedited',
        'callback' => 'mod_booking_observer::bookinganswer_notesedited',
    ],
    [
        'eventname' => '\local_shopping_cart\event\item_added',
        'callback' => 'mod_booking_observer::shoppingcart_item_added',
    ],
    [
        'eventname' => '\core\event\competency_updated',
        'callback' => 'mod_booking_observer::competency_updated',
    ],
    [
        'eventname' => '\core\event\competency_deleted',
        'callback' => 'mod_booking_observer::competency_deleted',
    ],
    [
        'eventname' => '\core\event\competency_user_competency_rated',
        'callback' => 'mod_booking_observer::competency_user_competency_rated',
    ],
    [
        'eventname' => '\core\event\competency_user_competency_rated_in_plan',
        'callback' => 'mod_booking_observer::competency_user_competency_rated_in_plan',
    ],
    [
        'eventname' => '\core\event\competency_user_competency_rated_in_course',
        'callback' => 'mod_booking_observer::competency_user_competency_rated_in_course',
    ],
    [
        'eventname' => '\core_customfield\event\field_created',
        'callback' => 'mod_booking_observer::customfield_created_updated_deleted',
    ],
    [
        'eventname' => '\core_customfield\event\field_updated',
        'callback' => 'mod_booking_observer::customfield_created_updated_deleted',
    ],
    [
        'eventname' => '\core_customfield\event\field_deleted',
        'callback' => 'mod_booking_observer::customfield_created_updated_deleted',
    ],
    // Global search: keep the documents of the booking options in sync with related data.
    [
        'eventname' => '\mod_booking\event\teacher_added',
        'callback' => 'mod_booking_observer::teacher_of_option_changed',
    ],
    [
        'eventname' => '\mod_booking\event\teacher_removed',
        'callback' => 'mod_booking_observer::teacher_of_option_changed',
    ],
    [
        'eventname' => '\mod_booking\event\optiondates_teacher_added',
        'callback' => 'mod_booking_observer::teacher_of_option_changed',
    ],
    [
        'eventname' => '\mod_booking\event\optiondates_teacher_deleted',
        'callback' => 'mod_booking_observer::teacher_of_option_changed',
    ],
    [
        'eventname' => '\core\event\course_updated',
        'callback' => 'mod_booking_observer::course_updated',
    ],
    // Course => booking option auto-creation for linked course categories. Not internal, so the observers only
    // run once the transaction of the course creation has been committed.
    [
        'eventname' => '\core\event\course_created',
        'callback' => 'mod_booking_observer::course_created',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\course_restored',
        'callback' => 'mod_booking_observer::course_restored',
        'internal' => false,
    ],
    // Course enrolment => booking option sync. Not internal, so the enrolment is committed when the task reads it.
    [
        'eventname' => '\core\event\user_enrolment_created',
        'callback' => 'mod_booking_observer::course_enrolment_sync',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_enrolment_updated',
        'callback' => 'mod_booking_observer::course_enrolment_sync',
        'internal' => false,
    ],
    [
        'eventname' => '\core\event\user_enrolment_deleted',
        'callback' => 'mod_booking_observer::course_enrolment_sync',
        'internal' => false,
    ],
];

if (class_exists('\local_shopping_cart\event\checkout_completed')) {
    $observers[] = [
        'eventname' => '\local_shopping_cart\event\checkout_completed',
        'callback' => 'mod_booking_observer::checkout_completed',
    ];
}
