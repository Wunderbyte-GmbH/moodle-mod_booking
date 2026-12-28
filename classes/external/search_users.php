<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_booking\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use context_module;
use context_system;
use mod_booking\bo_availability\conditions\selectusers;
use mod_booking\booking;
use mod_booking\permissions;
use mod_booking\singleton_service;

/**
 * Provides the mod_booking_search_users external function.
 *
 * @package     mod_booking
 * @category    external
 * @copyright   2023 Georg Maißer <georg.maisser@wunderbyt.at>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class search_users extends external_api {
    /**
     * Describes the external function parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {

        return new external_function_parameters([
            'query' => new external_value(PARAM_TEXT, 'The search query', VALUE_REQUIRED),
            'excludebookedoptionid' => new external_value(
                PARAM_INT,
                'Id of a booking option: users who are booked or on the waiting list of it are left out',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Finds entities with the name matching the given query.
     *
     * @param string $query The search request.
     * @param int $excludebookedoptionid Leave out users who are booked or on the waiting list of this option.
     * @return array
     */
    public static function execute(string $query, int $excludebookedoptionid = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'query' => $query,
            'excludebookedoptionid' => $excludebookedoptionid,
        ]);

        // We can't know for which context the user is searching for users,
        // So we check if they have one of the capabilities to update bookings anywhere in the system.
        self::validate_context(context_system::instance());
        permissions::require_any_booking_editing_capability();

        [$excludesql, $excludeparams] = self::booked_users_sql($params['excludebookedoptionid']);

        return booking::load_users($params['query'], '', [], $excludesql, $excludeparams);
    }

    /**
     * The SQL that leaves out the users who already hold a place in the given option.
     *
     * A filtered result tells who has booked: comparing it with the unfiltered one gives the list.
     * So the filter is only applied for users who may edit options of the booking instance the option
     * belongs to. For everyone else, and for an unknown option, the search stays unfiltered.
     *
     * @param int $optionid
     * @return array SQL and its params, an empty SQL when nothing is filtered
     */
    private static function booked_users_sql(int $optionid): array {
        if ($optionid <= 0) {
            return ['', []];
        }
        $cmid = singleton_service::get_instance_of_booking_option_settings($optionid)->cmid ?? 0;
        if (
            empty($cmid)
            || !permissions::has_booking_editing_capability_in_context(context_module::instance($cmid))
        ) {
            return ['', []];
        }
        return selectusers::booked_users_sql($optionid);
    }

    /**
     * Describes the external function result value.
     *
     * @return \core_external\external_single_structure
     */
    public static function execute_returns(): \core_external\external_single_structure {

        return new \core_external\external_single_structure([
            'list' => new \core_external\external_multiple_structure(
                new \core_external\external_single_structure([
                    'id' => new \core_external\external_value(\core_user::get_property_type('id'), 'ID of the user'),
                    'firstname' => new \core_external\external_value(PARAM_TEXT, 'Firstname of the user'),
                    'lastname' => new \core_external\external_value(PARAM_TEXT, 'Lastname of the user', VALUE_OPTIONAL),
                    'email' => new \core_external\external_value(PARAM_TEXT, 'Email of the user', VALUE_OPTIONAL),
                ])
            ),
            'warnings' => new \core_external\external_value(PARAM_TEXT, 'Warnings'),
        ]);
    }
}
