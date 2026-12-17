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
 * Tests adding a teacher to the dates of a booking option.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use stdClass;

/**
 * teachers_handler::subscribe_teacher_to_all_optiondates() adds a teacher to the dates of an option with a fixed
 * number of queries, no matter how many dates the option has.
 *
 * It ran two queries per date before, which made duplicating big booking instances very slow, see MUSI-953.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\teachers_handler::subscribe_teacher_to_all_optiondates
 */
final class teachers_subscribe_to_optiondates_test extends booking_advanced_testcase {
    /** @var stdClass the booking instance */
    private stdClass $booking;

    /** @var stdClass the teacher who is added */
    private stdClass $teacher;

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->teacher = $this->getDataGenerator()->create_user();
        $this->booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Booking',
            'course' => $course->id,
            'eventtype' => 'Test event',
        ]);
    }

    /**
     * Creates an option with one date per week, starting next week, and without any teacher at its dates.
     *
     * @param int $numberofdates
     * @return int[] the ids of the dates, sorted by date
     */
    private function create_option_with_dates(int $numberofdates): array {
        global $DB;

        $record = (object)[
            'bookingid' => $this->booking->id,
            'text' => 'Option with ' . $numberofdates . ' dates',
            'importing' => 1,
        ];
        for ($i = 1; $i <= $numberofdates; $i++) {
            $record->{'optiondateid_' . $i} = '0';
            $record->{'daystonotify_' . $i} = '0';
            $record->{'coursestarttime_' . $i} = strtotime('+' . $i . ' weeks', time());
            $record->{'courseendtime_' . $i} = strtotime('+' . $i . ' weeks', time()) + HOURSECS;
        }
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option($record);

        $dateids = array_map(
            'intval',
            $DB->get_fieldset_select('booking_optiondates', 'id', 'optionid = ? ORDER BY coursestarttime', [$option->id])
        );
        $this->assertCount($numberofdates, $dateids);
        [$insql, $params] = $DB->get_in_or_equal($dateids);
        $DB->delete_records_select('booking_optiondates_teachers', "optiondateid $insql", $params);
        return $dateids;
    }

    /**
     * The teachers of the given dates, as "dateid:userid" sorted by date and user.
     *
     * @param int[] $dateids
     * @return string[]
     */
    private function teachers_of_dates(array $dateids): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal($dateids);
        $records = $DB->get_records_select(
            'booking_optiondates_teachers',
            "optiondateid $insql",
            $params,
            'optiondateid, userid',
            'id, optiondateid, userid'
        );
        return array_values(array_map(fn($r) => $r->optiondateid . ':' . $r->userid, $records));
    }

    /**
     * Adding a teacher to an option with six dates costs as many queries as to an option with one date.
     */
    public function test_queries_do_not_grow_with_the_number_of_dates(): void {
        global $DB;

        $onedate = $this->create_option_with_dates(1);
        $sixdates = $this->create_option_with_dates(6);
        $onedateoptionid = (int)$DB->get_field('booking_optiondates', 'optionid', ['id' => $onedate[0]]);
        $sixdatesoptionid = (int)$DB->get_field('booking_optiondates', 'optionid', ['id' => $sixdates[0]]);

        // A first call fills the caches (e.g. the columns of the table), so that both measured calls start the same way.
        $warmup = $this->create_option_with_dates(1);
        $warmupoptionid = (int)$DB->get_field('booking_optiondates', 'optionid', ['id' => $warmup[0]]);
        teachers_handler::subscribe_teacher_to_all_optiondates($warmupoptionid, (int)$this->teacher->id);

        $before = $DB->perf_get_queries();
        teachers_handler::subscribe_teacher_to_all_optiondates($onedateoptionid, (int)$this->teacher->id);
        $onedatequeries = $DB->perf_get_queries() - $before;

        $before = $DB->perf_get_queries();
        teachers_handler::subscribe_teacher_to_all_optiondates($sixdatesoptionid, (int)$this->teacher->id);
        $sixdatesqueries = $DB->perf_get_queries() - $before;

        $this->assertSame($onedatequeries, $sixdatesqueries, 'One date: ' . $onedatequeries . ' queries, six dates: '
            . $sixdatesqueries);
        $this->assertCount(1, $this->teachers_of_dates($onedate));
        $this->assertCount(6, $this->teachers_of_dates($sixdates));
    }

    /**
     * The teacher is added once to every date. Dates which already have the teacher are not changed,
     * other teachers stay.
     */
    public function test_adds_teacher_once_to_every_date(): void {
        global $DB;

        $dateids = $this->create_option_with_dates(3);
        $optionid = (int)$DB->get_field('booking_optiondates', 'optionid', ['id' => $dateids[0]]);
        $otherteacher = $this->getDataGenerator()->create_user();
        $DB->insert_record('booking_optiondates_teachers', ['optiondateid' => $dateids[0], 'userid' => $otherteacher->id]);
        $DB->insert_record('booking_optiondates_teachers', ['optiondateid' => $dateids[1], 'userid' => $this->teacher->id]);

        teachers_handler::subscribe_teacher_to_all_optiondates($optionid, (int)$this->teacher->id);
        // A second call adds nothing.
        teachers_handler::subscribe_teacher_to_all_optiondates($optionid, (int)$this->teacher->id);

        $expected = [
            $dateids[0] . ':' . $this->teacher->id,
            $dateids[0] . ':' . $otherteacher->id,
            $dateids[1] . ':' . $this->teacher->id,
            $dateids[2] . ':' . $this->teacher->id,
        ];
        sort($expected);
        $actual = $this->teachers_of_dates($dateids);
        sort($actual);
        $this->assertSame($expected, $actual);
    }

    /**
     * With a timestamp, the teacher is only added to the dates which start at or after it.
     */
    public function test_timestamp_adds_teacher_only_to_later_dates(): void {
        global $DB;

        $dateids = $this->create_option_with_dates(3);
        $optionid = (int)$DB->get_field('booking_optiondates', 'optionid', ['id' => $dateids[0]]);
        $secondstart = (int)$DB->get_field('booking_optiondates', 'coursestarttime', ['id' => $dateids[1]]);

        teachers_handler::subscribe_teacher_to_all_optiondates($optionid, (int)$this->teacher->id, $secondstart);

        $this->assertSame(
            [$dateids[1] . ':' . $this->teacher->id, $dateids[2] . ':' . $this->teacher->id],
            $this->teachers_of_dates($dateids)
        );
    }
}
