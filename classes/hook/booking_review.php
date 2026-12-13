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
 * Rows of the "Review booking" step of a slot booking.
 *
 * mod_booking fills start, end, duration, the booking option, the location and its own price.
 * Plugins add what only they know, e.g. a price from their own tariff or their cancellation terms.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Lets plugins add rows (e.g. price, cancellation terms) to "Review booking" of slot bookings.')]
#[\core\attribute\tags('mod_booking', 'slotbooking')]
final class booking_review {
    /** @var array<int, array{label: string, value: string, total: bool, warning: bool}> */
    private array $rows = [];

    /**
     * Constructor.
     *
     * @param int $optionid booking option
     * @param int $userid user who books
     * @param array $ranges selected time ranges, each ['start' => int, 'end' => int], sorted, contiguous slots merged
     */
    public function __construct(
        /** @var int booking option */
        public readonly int $optionid,
        /** @var int user who books */
        public readonly int $userid,
        /** @var array selected time ranges */
        public readonly array $ranges,
    ) {
    }

    /**
     * Add a row.
     *
     * @param string $label shown on the left
     * @param string $value shown on the right (plain text, escaped by the template)
     * @param bool $total emphasise the row (e.g. the amount to pay)
     * @param bool $warning show the value as a warning (e.g. a cancellation fee applies already)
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

    /**
     * Total booked seconds of all ranges.
     *
     * @return int
     */
    public function get_duration(): int {
        return array_sum(array_map(static fn($r) => (int)$r['end'] - (int)$r['start'], $this->ranges));
    }

    /**
     * Start of the first range (0 without a selection).
     *
     * @return int
     */
    public function get_start(): int {
        return $this->ranges ? (int)$this->ranges[0]['start'] : 0;
    }
}
