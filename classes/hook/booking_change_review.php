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
 * Hook: "Review change" of a user-defined slot booking (move, longer, shorter, later end while running).
 *
 * Plugins that bill the bookings themselves add their rows here (cost before and after, a fee for
 * time given up late), shown before the user confirms the change.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Lets plugins add rows (e.g. cost before/after, fees) to "Review change" of slot bookings.')]
#[\core\attribute\tags('mod_booking', 'slotbooking')]
final class booking_change_review {
    /** @var array<int, array{label: string, value: string, total: bool, warning: bool}> */
    private array $rows = [];

    /**
     * Constructor.
     *
     * @param int $optionid booking option
     * @param int $userid user who changes the booking
     * @param int $oldstart current start
     * @param int $oldend current end
     * @param int $newstart start after the change
     * @param int $newend end after the change
     * @param int $now time of the change
     */
    public function __construct(
        /** @var int booking option */
        public readonly int $optionid,
        /** @var int user who changes the booking */
        public readonly int $userid,
        /** @var int current start */
        public readonly int $oldstart,
        /** @var int current end */
        public readonly int $oldend,
        /** @var int start after the change */
        public readonly int $newstart,
        /** @var int end after the change */
        public readonly int $newend,
        /** @var int time of the change */
        public readonly int $now,
    ) {
    }

    /**
     * Add a row to the review.
     *
     * @param string $label
     * @param string $value
     * @param bool $total shown emphasised (e.g. the new cost)
     * @param bool $warning shown as a warning (e.g. a fee)
     * @return void
     */
    public function add_row(string $label, string $value, bool $total = false, bool $warning = false): void {
        $this->rows[] = ['label' => $label, 'value' => $value, 'total' => $total, 'warning' => $warning];
    }

    /**
     * The rows added by the plugins.
     *
     * @return array<int, array{label: string, value: string, total: bool, warning: bool}>
     */
    public function get_rows(): array {
        return $this->rows;
    }
}
