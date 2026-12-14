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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use context_system;
use core_user;
use mod_booking\booking_option;
use mod_booking\permissions;

/**
 * Provides the mod_booking_search_booking_options external function.
 *
 * @package     mod_booking
 * @category    external
 * @copyright   2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author      Bernhard Fischer
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class search_booking_options extends external_api {
    /**
     * Describes the external function parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {

        return new external_function_parameters([
            'query' => new external_value(PARAM_TEXT, 'The search query', VALUE_REQUIRED),
            'bookingid' => new external_value(PARAM_INT, 'Optional booking instance id filter', VALUE_DEFAULT, 0),
            'cmid' => new external_value(PARAM_INT, 'Optional course module id filter', VALUE_DEFAULT, 0),
            'onlyfuture' => new external_value(
                PARAM_BOOL,
                'If true, booking options that have already ended are left out (options without dates are kept)',
                VALUE_DEFAULT,
                false
            ),
            'onlytransfertargets' => new external_value(
                PARAM_BOOL,
                'If true, cancelled and completely invisible booking options are left out',
                VALUE_DEFAULT,
                false
            ),
        ]);
    }

    /**
     * Finds booking options matching the given query.
     *
     * @param string $query The search request.
     * @param int $bookingid Optional booking instance id filter.
     * @param int $cmid Optional course module id filter.
     * @param bool $onlyfuture If true, booking options that have already ended are left out.
     * @param bool $onlytransfertargets If true, cancelled and completely invisible booking options are left out.
     * @return array
     */
    public static function execute(
        string $query,
        int $bookingid = 0,
        int $cmid = 0,
        bool $onlyfuture = false,
        bool $onlytransfertargets = false
    ): array {

        $params = self::validate_parameters(self::execute_parameters(), [
            'query' => $query,
            'bookingid' => $bookingid,
            'cmid' => $cmid,
            'onlyfuture' => $onlyfuture,
            'onlytransfertargets' => $onlytransfertargets,
        ]);

        // This autocomplete backend searches across all booking options,
        // so it is restricted to users who may edit booking options anywhere.
        self::validate_context(context_system::instance());
        permissions::require_any_booking_editing_capability();

        return booking_option::load_booking_options_filtered(
            $params['query'],
            (int)$params['bookingid'],
            (int)$params['cmid'],
            (bool)$params['onlyfuture'],
            (bool)$params['onlytransfertargets']
        );
    }

    /**
     * Describes the external function result value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {

        return new external_single_structure([
            'list' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(core_user::get_property_type('id'), 'ID of the booking option'),
                    'titleprefix' => new external_value(PARAM_TEXT, 'Prefix of the booking option name'),
                    'text' => new external_value(PARAM_TEXT, 'Name of the booking option'),
                    'instancename' => new external_value(PARAM_TEXT, 'Name of the booking instance'),
                    'dates' => new external_value(
                        PARAM_TEXT,
                        'Start of the first date until end of the last date, empty for options without dates',
                        VALUE_OPTIONAL
                    ),
                ])
            ),
            'warnings' => new external_value(PARAM_TEXT, 'Warnings'),
        ]);
    }
}
