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
 * Web service for mod booking
 *
 * @package mod_booking
 * @subpackage db
 * @since Moodle 3.4
 * @copyright 2018 David Bogner
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use mod_booking\plugininfo\bookingextension_interface;

$functions = [
    'mod_booking_bookit' => [
        'classname' => 'mod_booking\external\bookit',
        'description' => 'Book option or suboption via ajax',
        'type' => 'write',
        'capabilities' => 'mod/booking:choose',
        'ajax' => true,
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE, 'moodle_mobile_app'],
    ],
    'mod_booking_get_slots' => [
        'classname' => 'mod_booking\external\get_slots',
        'description' => 'Return the selectable slots and picker meta for a slot booking option.',
        'type' => 'read',
        'capabilities' => 'mod/booking:conditionforms',
        'ajax' => true,
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE, 'moodle_mobile_app'],
    ],
    'mod_booking_get_booked_slots' => [
        'classname' => 'mod_booking\external\get_booked_slots',
        'description' => 'Return the booked-slot report data for a slot booking option.',
        'type' => 'read',
        'capabilities' => 'mod/booking:viewreports, mod/booking:readresponses, mod/booking:updatebooking',
        'ajax' => true,
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE, 'moodle_mobile_app'],
    ],
    'mod_booking_save_slot_selection' => [
        'classname' => 'mod_booking\external\save_slot_selection',
        'description' => 'Validate and cache a user slot selection before booking.',
        'type' => 'write',
        'capabilities' => 'mod/booking:conditionforms',
        'ajax' => true,
    ],
    'mod_booking_slot_change_review' => [
        'classname' => 'mod_booking\external\slot_change_review',
        'description' => 'Review the change of an own booked user-defined slot (before / after, costs).',
        'type' => 'read',
        'capabilities' => 'mod/booking:moveslotsself',
        'ajax' => true,
    ],
    'mod_booking_slot_change_apply' => [
        'classname' => 'mod_booking\external\slot_change_apply',
        'description' => 'Change an own booked user-defined slot (move, longer, shorter, later end while running).',
        'type' => 'write',
        'capabilities' => 'mod/booking:moveslotsself',
        'ajax' => true,
    ],
    'mod_booking_release_slots' => [
        'classname' => 'mod_booking\external\release_slots',
        'description' => 'Self-service partial cancellation: release individual booked slots.',
        'type' => 'write',
        'capabilities' => 'mod/booking:moveslotsself',
        'ajax' => true,
    ],
    'mod_booking_get_submission_mobile' => [
      'classname' => 'mod_booking\external\get_submission_mobile',
      'description' => 'Checks the submission form',
      'type' => 'read',
      'capabilities' => '',
      'ajax' => 1,
      'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE, 'moodle_mobile_app'],
    ],
    'mod_booking_addbookingoption' => [ // Function will be added manually to service, only for admin use.
        'classname' => 'mod_booking\external\addbookingoption',
        'description' => 'Add Booking option',
        'type' => 'write',
        'capabilities' => 'mod/booking:updatebooking',
        'ajax' => false,
    ],
    'mod_booking_categories' => [
        'classname' => 'mod_booking\external\categories',
        'description' => 'Return categories for course id.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => '',
    ],
    'mod_booking_bookings' => [
        'classname' => 'mod_booking\external\bookings',
        'description' => 'Return bookings for course id.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => '',
    ],
    'mod_booking_instancetemplate' => [
        'classname' => 'mod_booking\external\instancetemplate',
        'description' => 'Read booking instance template.',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => true,
    ],
    'mod_booking_optiontemplate' => [
        'classname' => 'mod_booking\external\optiontemplate',
        'description' => 'Read option templatee.',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => true,
    ],
    'mod_booking_get_booking_option_description' => [
        'classname' => 'mod_booking\external\get_booking_option_description',
        'description' => 'Get booking option decription for a special option and user',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => true,
    ],
    'mod_booking_toggle_notify_user' => [
        'classname' => 'mod_booking\external\toggle_notify_user',
        'description' => 'Puts user on and off the notification list',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => true,
    ],
    'mod_booking_load_pre_booking_page' => [
        'classname' => 'mod_booking\external\load_pre_booking_page',
        'description' => 'Loads the injected pre booking page from the right bo_condition',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => true,
    ],
    'mod_booking_init_comments' => [
        'classname' => 'mod_booking\external\init_comments',
        'description' => 'Init commenting',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => true,
    ],
    'mod_booking_search_booking_instances' => [
        'classname' => 'mod_booking\external\search_booking_instances',
        'description' => 'Search a list of all booking instances',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => 1,
    ],
    'mod_booking_search_booking_options' => [
        'classname' => 'mod_booking\external\search_booking_options',
        'description' => 'Search a list of all booking options',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => 1,
    ],
    'mod_booking_search_users' => [
            'classname' => 'mod_booking\external\search_users',
            'description' => 'Search a list of all users',
            'type' => 'read',
            'capabilities' => '',
            'ajax' => 1,
    ],
    'mod_booking_search_ticketscanners' => [
        'classname'     => 'mod_booking\\external\\search_ticketscanners',
        'description'   => 'Search users who may be picked as entry staff of a booking option',
        'type'          => 'read',
        'capabilities'  => '',
        'ajax'          => 1,
    ],
    'mod_booking_search_teachers' => [
        'classname' => 'mod_booking\external\search_teachers',
        'description' => 'Search a list of booking teachers',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => 1,
    ],
    'mod_booking_search_courses' => [
        'classname' => 'mod_booking\external\search_courses',
        'description' => 'Search a list of courses',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => 1,
    ],
    'mod_booking_search_templates' => [
        'classname' => 'mod_booking\external\search_templates',
        'description' => 'Search a list of course templates',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => 1,
    ],
    'mod_booking_search_sync_sources' => [
        'classname' => 'mod_booking\external\search_sync_sources',
        'description' => 'Search cohorts or groups for sync rule creation',
        'type' => 'read',
        'capabilities' => 'mod/booking:bookforothers',
        'ajax' => 1,
    ],
    'mod_booking_allow_add_item_to_cart' => [
        'classname' => 'mod_booking\external\allow_add_item_to_cart',
        'description' => 'Check if item can be added to cart',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => 1,
    ],
    'mod_booking_get_option_field_config' => [
        'classname' => 'mod_booking\external\get_option_field_config',
        'description' => 'Returns all possible configurable fields of option form',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => 1,
    ],
    'mod_booking_get_parent_categories' => [
        'classname' => 'mod_booking\external\get_parent_categories',
        'description' => 'Returns all possible configurable fields of option form',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => 1,
    ],
    'mod_booking_set_parent_content' => [
        'classname' => 'mod_booking\external\save_option_field_config',
        'description' => 'Returns all possible configurable fields of option form',
        'type' => 'write',
        'capabilities' => 'mod/booking:editoptionformconfig',
        'ajax' => 1,
    ],
    'mod_booking_set_checked_booking_instance' => [
        'classname' => 'mod_booking\external\set_checked_booking_instance',
        'description' => 'Set booking instance config',
        'type' => 'read',
        'capabilities' => '',
        'ajax' => 1,
    ],
    'mod_booking_update_bookingnotes' => [
        'classname'     => 'mod_booking\external\update_bookingnotes',
        'description'   => 'Update the booking notes via AJAX',
        'type'          => 'write',
        'capabilities'  => 'mod/booking:readresponses',
        'ajax'          => 1,
    ],
    'mod_booking_verify_ticket' => [
        'classname'     => 'mod_booking\external\verify_ticket',
        'description'   => 'Verify an entry ticket by its QR code and check the participant in',
        'type'          => 'write',
        'capabilities'  => 'mod/booking:scanticket',
        'ajax'          => 1,
        'services'      => [MOODLE_OFFICIAL_MOBILE_SERVICE, 'moodle_mobile_app'],
    ],
    'mod_booking_reject_ticket' => [
        'classname'     => 'mod_booking\external\reject_ticket',
        'description'   => 'Record that entry staff rejected a scanned entry ticket',
        'type'          => 'write',
        'capabilities'  => 'mod/booking:scanticket',
        'ajax'          => 1,
        'services'      => [MOODLE_OFFICIAL_MOBILE_SERVICE, 'moodle_mobile_app'],
    ],
    'mod_booking_get_my_tickets' => [
        'classname'     => 'mod_booking\external\get_my_tickets',
        'description'   => 'List the entry tickets of a user',
        'type'          => 'read',
        'ajax'          => 1,
        'services'      => [MOODLE_OFFICIAL_MOBILE_SERVICE, 'moodle_mobile_app'],
    ],
    'mod_booking_submit_performance' => [
        'classname'     => 'mod_booking\external\performance',
        'description' => 'Handle performance submit',
        'type'        => 'write',
        'ajax'        => 1,
    ],
    'mod_booking_get_performance_chart' => [
        'classname'   => 'mod_booking\external\get_performance_chart',
        'methodname'  => 'execute',
        'description' => 'Get performance chart data by hash',
        'type'        => 'read',
        'ajax'        => 1,
    ],
    'mod_booking_save_measurement' => [
        'classname'   => 'mod_booking\\external\\save_measurement',
        'methodname'  => 'execute',
        'description' => 'Save performance measurement',
        'type'        => 'write',
        'ajax'        => 1,
    ],
    'mod_booking_delete_measurement' => [
        'classname'   => 'mod_booking\\external\\delete_measurement',
        'methodname'  => 'execute',
        'description' => 'Delete performance measurement',
        'type'        => 'write',
        'ajax'        => 1,
    ],
    'mod_booking_delete_booking_option' => [
        'classname'    => 'mod_booking\\external\\delete_booking_option',
        'methodname'   => 'execute',
        'description'  => 'Delete a booking option including answers, optiondates etc.',
        'type'         => 'write',
        'capabilities' => 'mod/booking:updatebooking',
        'ajax'         => 1,
    ],
    'mod_booking_import_csv_chunk' => [
        'classname'    => 'mod_booking\\external\\import_csv_chunk',
        'methodname'   => 'execute',
        'description'  => 'Import or preview the next rows of an uploaded CSV file with booking options.',
        'type'         => 'write',
        'capabilities' => 'mod/booking:importoptions, mod/booking:updatebooking',
        'ajax'         => 1,
    ],
    'mod_booking_rate_option' => [
        'classname'   => 'mod_booking\\external\\rate_option',
        'methodname'  => 'execute',
        'description' => 'Rate a booking option and return the new average rating',
        'type'        => 'write',
        'ajax'        => 1,
    ],
];

$services = [
    'Booking module API' => [ // Very important, don't rename or will break local_bookingapi plugin!!!
        'functions' => ['mod_booking_bookings', 'mod_booking_categories'],
        'restrictedusers' => 0,
        'enabled' => 1,
    ],
];
