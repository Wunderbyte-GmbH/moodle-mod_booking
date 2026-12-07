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
 * Asks whether a booking option may be booked or bought now, e.g. whether its seller may sell.
 *
 * Without a callback every option is purchasable.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to block booking a booking option, e.g. while its seller may not sell.')]
#[\core\attribute\tags('mod_booking')]
final class option_purchasable {
    /** @var bool Whether the option may be booked. */
    private bool $purchasable = true;

    /** @var string Reason shown instead of the general text, empty for the general text. */
    private string $reason = '';

    /**
     * Constructor.
     *
     * @param int $optionid Booking option id.
     * @param \context $context Context of the booking option (module context).
     * @param int $userid User who wants to book.
     */
    public function __construct(
        /** @var int Booking option id. */
        public readonly int $optionid,
        /** @var \context Context of the booking option. */
        public readonly \context $context,
        /** @var int User who wants to book. */
        public readonly int $userid
    ) {
    }

    /**
     * Blocks booking the option. The first reason given is kept.
     *
     * @param string $reason Text shown to the user instead of the general text, empty for the general text.
     */
    public function set_not_purchasable(string $reason = ''): void {
        $this->purchasable = false;
        if ($this->reason === '') {
            $this->reason = $reason;
        }
    }

    /**
     * Whether the option may be booked.
     *
     * @return bool
     */
    public function is_purchasable(): bool {
        return $this->purchasable;
    }

    /**
     * Reason shown to the user, empty for the general text.
     *
     * @return string
     */
    public function get_reason(): string {
        return $this->reason;
    }
}
