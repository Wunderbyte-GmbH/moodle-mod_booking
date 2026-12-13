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
 * Rows of "Extend booking" for one possible new end of a booked slot.
 *
 * mod_booking shows the old and the new end and the new duration. Plugins add what only they know,
 * e.g. the extra cost from their own tariff or that the extension cannot be cancelled.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Lets plugins add rows (e.g. extra cost) to "Extend booking" of slot bookings.')]
#[\core\attribute\tags('mod_booking', 'slotbooking')]
final class booking_extension_review {
    /** @var array<int, array{label: string, value: string, total: bool, warning: bool}> */
    private array $rows = [];

    /**
     * Constructor.
     *
     * @param int $optionid booking option
     * @param int $userid user who extends
     * @param int $start start of the booked slot (unchanged)
     * @param int $oldend current end
     * @param int $newend end after the extension
     */
    public function __construct(
        /** @var int booking option */
        public readonly int $optionid,
        /** @var int user who extends */
        public readonly int $userid,
        /** @var int start of the booked slot */
        public readonly int $start,
        /** @var int current end */
        public readonly int $oldend,
        /** @var int end after the extension */
        public readonly int $newend,
    ) {
    }

    /**
     * Add a row.
     *
     * @param string $label shown on the left
     * @param string $value shown on the right (plain text, escaped by the template)
     * @param bool $total emphasise the row (e.g. the extra cost)
     * @param bool $warning show the value as a warning
     * @return void
     */
    public function add_row(string $label, string $value, bool $total = false, bool $warning = false): void {
        $this->rows[] = ['label' => $label, 'value' => $value, 'total' => $total, 'warning' => $warning];
    }

    /**
     * Rows added so far.
     *
     * @return array
     */
    public function get_rows(): array {
        return $this->rows;
    }
}
