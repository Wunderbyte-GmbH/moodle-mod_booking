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
 * Tests for the one date format of the Bookings tracker.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\local\bookingstracker\date_format;
use mod_booking\table\booking_history_table;
use mod_booking\table\manageusers_table;
use mod_booking\tests\booking_advanced_testcase;

/**
 * All date columns of the Bookings tracker use the same short format of the language pack.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\local\bookingstracker\date_format
 * @covers \mod_booking\table\manageusers_table
 * @covers \mod_booking\table\booking_history_table::col_timecreated
 * @covers \mod_booking\local\slotbooking\slot_answer
 */
final class date_format_test extends booking_advanced_testcase {
    /** @var int 2026-12-03 09:05:00 UTC, which is 18:05 in Tokyo and 10:05 in Vienna. */
    private const TIME = 1796288700;

    /**
     * The timezone of the server differs from the timezone of the user, to tell them apart.
     */
    protected function setUp(): void {
        global $USER;

        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->setTimezone('Europe/Vienna');
        $USER->timezone = 'Asia/Tokyo';
    }

    /**
     * Date and time, date only and download format: in the timezone of the user, with the abbreviated
     * month on the page and with a leading zero of the day in downloads. Nothing without a timestamp.
     */
    public function test_formats(): void {
        $this->assertSame('3 Dec 2026, 18:05', date_format::datetime(self::TIME));
        $this->assertSame('3 Dec 2026', date_format::date(self::TIME));
        $this->assertSame('2026-12-03 18:05', date_format::download(self::TIME));

        $this->assertSame('', date_format::datetime(0));
        $this->assertSame('', date_format::date(0));
        $this->assertSame('', date_format::download(0));
    }

    /**
     * The format is the date with the abbreviated month plus the time in 24 hours, from the language
     * pack. A day below 10 has no leading zero on the page, but keeps it in downloads.
     */
    public function test_format_of_the_language_pack(): void {
        $this->assertSame('%d %b %Y', date_format::date_only_format());
        $this->assertSame('%d %b %Y, %H:%M', date_format::datetime_format());
        $this->assertSame(
            get_string('strftimedatemonthabbr', 'langconfig') . ', ' . get_string('strftimetime24', 'langconfig'),
            date_format::datetime_format()
        );

        // 2026-01-05 03:07 UTC is 12:07 in Tokyo; 2026-01-04 20:07 UTC is 05:07 on the next day there.
        $this->assertSame('5 Jan 2026, 12:07', date_format::datetime(gmmktime(3, 7, 0, 1, 5, 2026)));
        $this->assertSame('5 Jan 2026, 05:07', date_format::datetime(gmmktime(20, 7, 0, 1, 4, 2026)));
        $this->assertSame('2026-01-05 05:07', date_format::download(gmmktime(20, 7, 0, 1, 4, 2026)));
    }

    /**
     * Every column of the tracker that shows a moment has the same format, on the page and in downloads.
     *
     * @param string $column
     * @dataProvider datetime_column_provider
     */
    public function test_datetime_columns_of_the_tracker(string $column): void {
        $values = (object)[$column => self::TIME];
        $method = "col_{$column}";

        $table = new manageusers_table('dateformatdisplay');
        $this->assertSame('3 Dec 2026, 18:05', $table->$method($values));
        $this->assertSame('', $table->$method((object)[$column => 0]));
        $this->assertSame('', $table->$method((object)[$column => null]));

        $download = new manageusers_table('dateformatdownload');
        // Mark the table as downloading without starting an export.
        $download->download = 'csv';
        $this->assertSame('2026-12-03 18:05', $download->$method($values));
        $this->assertSame('', $download->$method((object)[$column => 0]));
    }

    /**
     * Data provider for test_datetime_columns_of_the_tracker.
     *
     * @return array
     */
    public static function datetime_column_provider(): array {
        return [
            'timecreated' => ['timecreated'],
            'timebooked' => ['timebooked'],
            'timemodified' => ['timemodified'],
            'coursestarttime' => ['coursestarttime'],
            'courseendtime' => ['courseendtime'],
            'completeddate' => ['completeddate'],
        ];
    }

    /**
     * Start and end of a booked slot: from the slots of the answer, else from the dates of the answer.
     */
    public function test_slot_columns(): void {
        $table = new manageusers_table('dateformatslots');
        $download = new manageusers_table('dateformatslotsdownload');
        $download->download = 'csv';

        $withslots = (object)[
            'json' => json_encode(['slot' => ['slots' => [
                ['start' => self::TIME, 'end' => self::TIME + HOURSECS],
                ['start' => self::TIME + DAYSECS, 'end' => self::TIME + DAYSECS + HOURSECS],
            ]]]),
            'startdate' => 0,
            'enddate' => 0,
        ];
        $withdates = (object)['json' => '', 'startdate' => self::TIME, 'enddate' => self::TIME + HOURSECS];
        $without = (object)['json' => '', 'startdate' => 0, 'enddate' => 0];

        foreach ([$withslots, $withdates] as $index => $values) {
            $end = $index === 0 ? '4 Dec 2026, 19:05' : '3 Dec 2026, 19:05';
            $this->assertSame('3 Dec 2026, 18:05', $table->col_slotstarttime($values));
            $this->assertSame($end, $table->col_slotendtime($values));
            $this->assertSame('2026-12-03 18:05', $download->col_slotstarttime($values));
        }
        $this->assertSame('', $table->col_slotstarttime($without));
        $this->assertSame('', $table->col_slotendtime($without));
    }

    /**
     * A date field of the user profile is a day: it is shown without time, in the same date format.
     */
    public function test_profile_field_date(): void {
        $table = new manageusers_table('dateformatprofile');
        $values = (object)['custbirthday' => 'datetime|' . self::TIME, 'custcity' => 'text|Wien'];

        $this->assertSame('3 Dec 2026', $table->other_cols('custbirthday', $values));
        $this->assertSame('Wien', $table->other_cols('custcity', $values));
    }

    /**
     * The time of an entry of the booking history uses the format of the tracker.
     */
    public function test_booking_history(): void {
        $table = new booking_history_table('dateformathistory');
        $this->assertSame('3 Dec 2026, 18:05', $table->col_timecreated((object)['timecreated' => self::TIME]));
    }
}
