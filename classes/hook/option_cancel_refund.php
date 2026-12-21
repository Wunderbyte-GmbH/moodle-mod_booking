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
 * Asks whether a plugin refunds the buyers itself when a booking option is cancelled.
 *
 * Such a plugin has to react to the event bookingoption_cancelled. The option is then cancelled with the dialog of
 * mod_booking and not with the dialog of the shopping cart, which needs the cashier capability and a cancellation fee.
 * Without a callback the shopping cart handles options with a price, as before.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to refund the buyers of a cancelled booking option themselves.')]
#[\core\attribute\tags('mod_booking')]
final class option_cancel_refund {
    /** @var bool Whether a plugin refunds the buyers. */
    private bool $handled = false;

    /**
     * Constructor.
     *
     * @param int $optionid Booking option id.
     * @param \context $context Context of the booking option (module context).
     */
    public function __construct(
        /** @var int Booking option id. */
        public readonly int $optionid,
        /** @var \context Context of the booking option. */
        public readonly \context $context
    ) {
    }

    /**
     * Asks the callbacks about one booking option.
     *
     * @param int $optionid
     * @param \context $context Module context of the booking option.
     * @return bool True if a plugin refunds the buyers.
     */
    public static function is_handled_for(int $optionid, \context $context): bool {
        $hook = new self($optionid, $context);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook->is_handled();
    }

    /**
     * The calling plugin refunds the buyers when the option is cancelled.
     */
    public function set_handled(): void {
        $this->handled = true;
    }

    /**
     * Whether a plugin refunds the buyers.
     *
     * @return bool
     */
    public function is_handled(): bool {
        return $this->handled;
    }
}
