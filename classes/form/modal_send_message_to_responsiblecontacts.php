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
 * Modal dynamic form to send a custom message to the responsible contacts of a booking option.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\form;

use mod_booking\singleton_service;
use stdClass;

/**
 * Modal dynamic form to send a custom message to the responsible contacts of a booking option in report2.php.
 *
 * Works exactly like modal_send_message_to_teachers, but the recipient pool and
 * the preselection are the responsible contact(s) of the booking option instead
 * of its teachers.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class modal_send_message_to_responsiblecontacts extends modal_send_custom_message {
    /**
     * Get the responsible contacts of the booking option as autocomplete options.
     *
     * @param int $optionid Booking option ID.
     * @return array<int, string>
     */
    protected function get_possible_recipients_for_custom_message(int $optionid): array {
        if (empty($optionid)) {
            return [];
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $options = [];
        // Missing (e.g. deleted) users resolve to false, filter them out.
        foreach (array_filter($settings->responsiblecontactuser) as $contactuser) {
            $name = trim($contactuser->firstname . ' ' . $contactuser->lastname);
            $options[(int)$contactuser->id] = $name . ' (' . (int)$contactuser->id . ')';
        }

        return $options;
    }

    /**
     * Preselect all responsible contacts of the booking option (instead of the checked
     * users of the table).
     *
     * @param stdClass $data The ajax form data (optionid, checkedids, ...).
     * @return int[]
     */
    protected function get_preselected_userids(stdClass $data): array {
        return $this->get_all_possible_recipient_ids($data);
    }

    /**
     * Messages to responsible contacts never fire the custom_bulk_message_sent event:
     * its "share of booked users" semantics don't apply to the contact pool.
     *
     * @return bool
     */
    protected function should_fire_bulk_event(): bool {
        return false;
    }
}
