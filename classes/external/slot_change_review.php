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

declare(strict_types=1);

namespace mod_booking\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_booking\local\slotbooking\slot_change;
use mod_booking\permissions;
use mod_booking\singleton_service;

/**
 * External service: "Review change" of an own booked user-defined slot (before / after, costs of the plugins).
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class slot_change_review extends external_api {
    /**
     * Parameter description.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'optionid' => new external_value(PARAM_INT, 'booking option id'),
            'baid' => new external_value(PARAM_INT, 'booking answer id'),
            'oldkey' => new external_value(PARAM_RAW_TRIMMED, 'booked slot "start:end"'),
            'newstart' => new external_value(PARAM_INT, 'new start'),
            'newend' => new external_value(PARAM_INT, 'new end'),
        ]);
    }

    /**
     * The review, or why the change is not possible.
     *
     * @param int $optionid
     * @param int $baid
     * @param string $oldkey
     * @param int $newstart
     * @param int $newend
     * @return array
     */
    public static function execute(int $optionid, int $baid, string $oldkey, int $newstart, int $newend): array {
        global $OUTPUT, $PAGE, $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'optionid' => $optionid, 'baid' => $baid, 'oldkey' => $oldkey, 'newstart' => $newstart, 'newend' => $newend,
        ]);
        $settings = singleton_service::get_instance_of_booking_option_settings($params['optionid']);
        permissions::validate_context_for_booking((int)($settings->cmid ?? 0));
        $PAGE->set_context(\context_module::instance((int)$settings->cmid));
        slot_change::require_own_answer($params['optionid'], $params['baid'], (int)$USER->id);

        $error = slot_change::check(
            $params['optionid'],
            $params['baid'],
            (int)$USER->id,
            $params['oldkey'],
            $params['newstart'],
            $params['newend']
        );
        if ($error !== '') {
            return ['ok' => false, 'error' => slot_change::error_message($error), 'html' => '', 'title' => ''];
        }
        $context = slot_change::export_for_template(
            $params['optionid'],
            $params['baid'],
            (int)$USER->id,
            $params['oldkey'],
            $params['newstart'],
            $params['newend']
        );
        return [
            'ok' => true,
            'error' => '',
            'html' => $OUTPUT->render_from_template('mod_booking/slotbooking/booking_change', $context),
            'title' => get_string('slot_change_review_title', 'mod_booking'),
        ];
    }

    /**
     * Return value description.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'whether the change is possible'),
            'error' => new external_value(PARAM_TEXT, 'why not'),
            'html' => new external_value(PARAM_RAW, 'the review'),
            'title' => new external_value(PARAM_TEXT, 'title of the review'),
        ]);
    }
}
