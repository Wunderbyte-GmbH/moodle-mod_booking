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
 * Webservice returning the selectable slots and picker meta for a booking option.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace mod_booking\external;

use context_module;
use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_booking\booking_option;
use mod_booking\local\slotbooking\slot_dto;
use mod_booking\permissions;
use mod_booking\singleton_service;

/**
 * External service: load the picker slots and meta for the slot booking calendar.
 */
class get_slots extends external_api {
    /**
     * Parameter description.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'optionid' => new external_value(PARAM_INT, 'booking option id'),
            'userid' => new external_value(PARAM_INT, 'user id', VALUE_DEFAULT, 0),
            'additionalids' => new external_value(
                PARAM_TEXT,
                'comma-separated additional option ids to merge into the slot list (multi-option sidebar)',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Return the picker slots and meta as JSON.
     *
     * $additionalids merges further options' slots into the same list as $optionid, each tagged
     * with its own optionid (see slot_dto::build_picker_slots()) - the same "primary + additional"
     * contract as booking_bookit::render_bookit_button() and slotbooking_form.php. Meta (max
     * selection, required teachers, view mode, ...) is always the primary option's only, since
     * booking still targets one option at a time regardless of how many ids are merged for display.
     *
     * @param int $optionid booking option id
     * @param int $userid user id (0 = current user)
     * @param string $additionalids comma-separated additional option ids
     * @return array{slots: string, meta: string}
     */
    public static function execute(int $optionid, int $userid = 0, string $additionalids = ''): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'optionid' => $optionid,
            'userid' => $userid,
            'additionalids' => $additionalids,
        ]);

        $userid = $params['userid'] ?: (int)$USER->id;

        $settings = singleton_service::get_instance_of_booking_option_settings($params['optionid']);
        // Users with mod/booking:choose may use the slot picker without course access (e.g. via shortcode lists).
        permissions::validate_context_for_booking((int)($settings->cmid ?? 0));
        require_capability('mod/booking:conditionforms', context_system::instance());
        // Another plugin can keep the option from being shown.
        booking_option::require_shown($params['optionid']);
        // Reading the picker state of another user needs the book for others (or cashier) rights.
        \mod_booking\form\condition\customform_form::require_userid_access($userid, $params['optionid']);

        $slots = slot_dto::build_picker_slots($params['optionid'], $userid);

        $additionaloptionids = array_values(array_unique(array_filter(
            array_map('intval', explode(',', $params['additionalids'])),
            fn($id) => $id > 0 && $id !== $params['optionid']
        )));
        foreach ($additionaloptionids as $additionaloptionid) {
            // Each merged-in option may belong to a different booking instance/course than the
            // primary one - confirm its context resolves (context_module::instance() throws on an
            // invalid cmid) before including its slots. The capability check above already applies
            // site-wide via context_system, so no further per-option capability check is needed.
            try {
                $additionalsettings = singleton_service::get_instance_of_booking_option_settings($additionaloptionid);
                if (empty($additionalsettings->id)) {
                    continue;
                }
                context_module::instance($additionalsettings->cmid);
                booking_option::require_shown($additionaloptionid);
            } catch (\Throwable $e) {
                continue;
            }
            $slots = array_merge($slots, slot_dto::build_picker_slots($additionaloptionid, $userid));
        }

        return [
            'slots' => json_encode($slots),
            'meta' => json_encode(slot_dto::build_meta($params['optionid'], $userid)),
        ];
    }

    /**
     * Return value description.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'slots' => new external_value(PARAM_RAW, 'JSON encoded list of selectable slot DTOs'),
            'meta' => new external_value(PARAM_RAW, 'JSON encoded picker configuration meta'),
        ]);
    }
}
