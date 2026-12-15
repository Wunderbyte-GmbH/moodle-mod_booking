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
 * Modal dynamic form to send a custom message to all booked users of a booking option.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\form;

/**
 * Modal dynamic form to send a custom message to all booked users of a booking option in report2.php.
 *
 * Works like modal_send_custom_message and uses the same recipient pool (the
 * booked users of the option), but the recipients are fixed: the button promises
 * a message to "all" booked users, so the form lists them and offers no way to
 * remove single users. To write to some booked users only, use the action button
 * "Send custom email" of the booked users table.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class modal_send_message_to_bookedusers extends modal_send_custom_message {
    /**
     * The message always goes to all booked users of the booking option.
     *
     * @return bool
     */
    protected function recipients_are_fixed(): bool {
        return true;
    }
}
