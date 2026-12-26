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
 * This class contains a webservice function related to the Booking Module by Wunderbyte.
 *
 * @package    mod_booking
 * @copyright  2022 Georg Maißer <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace mod_booking\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use core_external\external_warnings;
use mod_booking\booking_option;
use mod_booking\output\bookingoption_description;
use mod_booking\permissions;
use mod_booking\singleton_service;
use moodle_exception;

/**
 * External Service for get booking option description.
 *
 * @package   mod_booking
 * @copyright 2022 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author    Georg Maißer
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_booking_option_description extends external_api {
    /**
     * Describes the parameters for get_booking_option_description.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'optionid' => new external_value(PARAM_INT, 'Option id'),
            'userid' => new external_value(PARAM_INT, 'userid'),
            ]);
    }

    /**
     * Webservice for get_booking_option_description.
     *
     * @param int $optionid
     * @param int $userid
     *
     * @return array
     */
    public static function execute(int $optionid, int $userid): array {
        global $USER;

        $params = self::validate_parameters(
            self::execute_parameters(),
            ['optionid' => $optionid, 'userid' => $userid]
        );

        // The user needs access to the booking instance the option belongs to.
        // Users with mod/booking:choose may see the description without course access (e.g. via shortcode lists).
        $settings = singleton_service::get_instance_of_booking_option_settings($params['optionid']);
        permissions::validate_context_for_booking((int)($settings->cmid ?? 0));
        // Requesting the description rendered for another user (incl. their booking
        // status) needs the book for others (or cashier) rights.
        \mod_booking\form\condition\customform_form::require_userid_access($params['userid'], $params['optionid']);

        if (!booking_option::is_shown_to_user($params['optionid'], isguestuser() ? 0 : (int)$USER->id)) {
            throw new moodle_exception('optionnotshown', 'mod_booking');
        }

        $booking = singleton_service::get_instance_of_booking_by_optionid($optionid);

        if ($userid > 0) {
            $user = singleton_service::get_instance_of_user($userid);
        } else {
            $user = null;
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $bookinganswer = singleton_service::get_instance_of_booking_answers($settings);

        // Check if user is booked.
        $forbookeduser = $bookinganswer->user_status($userid) == MOD_BOOKING_STATUSPARAM_BOOKED ? true : false;

        $data = new bookingoption_description($optionid, null, MOD_BOOKING_DESCRIPTION_WEBSITE, true, $forbookeduser, $user);

        // Fix invisible attribute, by converting to bool.
        if (isset($data->invisible) && $data->invisible == MOD_BOOKING_OPTION_INVISIBLE) {
            $data->invisible = true;
        } else {
            $data->invisible = false;
        }

        return [
            'content' => json_encode($data),
            'template' => 'mod_booking/bookingoption_description',
        ];
    }

    /**
     * Returns description of method result value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'content' => new external_value(PARAM_RAW, 'json object as string'),
            'template' => new external_value(PARAM_TEXT, 'the template to render the content'),
            ]);
    }
}
