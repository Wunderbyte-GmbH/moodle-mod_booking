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

namespace mod_booking\hook;

/**
 * Tells that a user has booked after accepting terms added with {@see booking_policy}.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Tells plugins which of their terms a user accepted with a booking.')]
#[\core\attribute\tags('mod_booking')]
final class booking_policy_accepted {
    /**
     * Constructor.
     *
     * @param string $reference Reference of the accepted terms, as given in {@see booking_policy}.
     * @param int $optionid Booking option id.
     * @param int $answerid Id of the booking (booking_answers).
     * @param int $userid User who booked.
     * @param int $timeaccepted When the user ticked the box.
     */
    public function __construct(
        /** @var string Reference of the accepted terms. */
        public readonly string $reference,
        /** @var int Booking option id. */
        public readonly int $optionid,
        /** @var int Id of the booking. */
        public readonly int $answerid,
        /** @var int User who booked. */
        public readonly int $userid,
        /** @var int When the user ticked the box. */
        public readonly int $timeaccepted
    ) {
    }
}
