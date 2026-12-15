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
 * Tests for "For each option date create a new option": splitting a booking option into one option per date.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\table\bookingoptions_wbtable;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use stdClass;
use tool_mocktesttime\time_mock;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once("$CFG->dirroot/mod/booking/lib.php");

/**
 * Tests for "For each option date create a new option": splitting a booking option into one option per date.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\booking_option::create_booking_options_from_optiondates
 * @covers \mod_booking\booking_option::can_be_split_into_optiondates
 */
final class create_options_from_optiondates_test extends booking_advanced_testcase {
    /** @var stdClass the course of the booking instance */
    private stdClass $course;

    /** @var stdClass the booking instance */
    private stdClass $booking;

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        time_mock::set_mock_time(strtotime('2026-10-01 08:00'));
        singleton_service::destroy_instance();

        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Split test booking',
            'eventtype' => 'Test event',
            'course' => $this->course->id,
            'bookingmanager' => 'admin',
            'bookedtext' => ['text' => 'text'],
            'waitingtext' => ['text' => 'text'],
            'notifyemail' => ['text' => 'text'],
            'statuschangetext' => ['text' => 'text'],
            'deletedtext' => ['text' => 'text'],
            'pollurltext' => ['text' => 'text'],
            'pollurlteacherstext' => ['text' => 'text'],
            'notificationtext' => ['text' => 'text'],
            'userleave' => ['text' => 'text'],
            'tags' => '',
        ]);
    }

    /**
     * An option with three dates becomes three options with one date each. The option keeps
     * its id, its first date (with the same optiondate id) and its bookings. The new options are
     * copies with their own identifier: title, description, Moodle course, price and teacher.
     *
     * @return void
     */
    public function test_option_with_three_dates_becomes_three_options(): void {
        global $DB;

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->create_pricecategory((object)[
            'ordernum' => 1,
            'name' => 'Default',
            'identifier' => 'default',
            'defaultvalue' => 10,
            'pricecatsortorder' => 1,
        ]);
        $teacher = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $this->course->id);

        $dates = $this->dates(3);
        $option = $this->create_option_with_dates($dates, [
            'description' => 'Split description',
            'chooseorcreatecourse' => 1,
            'courseid' => $this->course->id,
            'useprice' => 1,
            'default' => 25,
            'teacheremail' => $teacher->email,
        ]);
        $plugingenerator->create_answer(['optionid' => $option->id, 'userid' => $student->id]);
        $firstdateid = (int)$DB->get_field('booking_optiondates', 'id', [
            'optionid' => $option->id,
            'coursestarttime' => $dates[0][0],
        ]);

        $courses = $DB->count_records('course');

        $newoptionids = $this->split((int)$option->id);

        $this->assertCount(2, $newoptionids);
        $this->assertEquals($courses, $DB->count_records('course'), 'No Moodle course was created.');
        $this->assertCount(3, $DB->get_records('booking_options', ['bookingid' => $this->booking->id]));

        // The option keeps its id, its first date with the same optiondate id and its booking.
        $original = $DB->get_record('booking_options', ['id' => $option->id], '*', MUST_EXIST);
        $this->assertSame([$dates[0]], $this->get_dates((int)$option->id));
        $this->assertTrue($DB->record_exists('booking_optiondates', ['id' => $firstdateid, 'optionid' => $option->id]));
        $this->assertEquals(1, $DB->count_records('booking_answers', ['optionid' => $option->id]));
        $this->assert_copied_settings((int)$option->id, (int)$teacher->id);

        $identifiers = [$original->identifier];
        foreach ($newoptionids as $i => $newoptionid) {
            $newoption = $DB->get_record('booking_options', ['id' => $newoptionid], '*', MUST_EXIST);
            $this->assertEquals($this->booking->id, $newoption->bookingid);
            $this->assertSame([$dates[$i + 1]], $this->get_dates($newoptionid), "Option $i has the next date.");
            $this->assertEquals(0, $DB->count_records('booking_answers', ['optionid' => $newoptionid]));
            $this->assertEquals('Split description', $newoption->description);
            $this->assertEquals($this->course->id, $newoption->courseid, 'The same Moodle course, no copy.');
            $this->assert_copied_settings($newoptionid, (int)$teacher->id);
            $identifiers[] = $newoption->identifier;
        }
        $this->assertCount(3, array_unique(array_filter($identifiers)), 'Every option has its own identifier.');
    }

    /**
     * An option with one date and an option without dates are not split.
     *
     * @return void
     */
    public function test_option_with_less_than_two_dates_is_not_split(): void {
        global $DB;

        $onedate = $this->create_option_with_dates($this->dates(1));
        $nodate = $this->create_option_with_dates([]);

        $this->assertFalse(booking_option::can_be_split_into_optiondates(
            singleton_service::get_instance_of_booking_option_settings($onedate->id)
        ));
        $this->assertSame([], $this->split((int)$onedate->id));
        $this->assertSame([], $this->split((int)$nodate->id));

        $this->assertCount(2, $DB->get_records('booking_options', ['bookingid' => $this->booking->id]));
        $this->assertSame($this->dates(1), $this->get_dates((int)$onedate->id));
        $this->assertSame([], $this->get_dates((int)$nodate->id));
    }

    /**
     * The options of a weekly date series are no series any more: each of them has one date
     * and no dayofweektime, so the series cannot come back when the option is saved again.
     *
     * @return void
     */
    public function test_options_of_a_date_series_are_no_series_any_more(): void {
        global $DB;

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $semester = $plugingenerator->create_semester((object)[
            'identifier' => 'splitsemester',
            'name' => 'Split semester',
            'startdate' => strtotime('2026-11-01 00:00'),
            'enddate' => strtotime('2026-11-30 23:59'),
        ]);
        $DB->set_field('booking', 'semesterid', $semester->id, ['id' => $this->booking->id]);
        $option = $plugingenerator->create_option((object)[
            'importing' => 1,
            'bookingid' => $this->booking->id,
            'text' => 'Series',
            'chooseorcreatecourse' => 0,
            'useprice' => 0,
            'dayofweektime' => 'Thursday, 08:00 - 09:20',
            'semesterid' => $semester->id,
        ]);
        $seriesdates = $this->get_dates((int)$option->id);
        $this->assertCount(4, $seriesdates, 'Four Thursdays in November 2026.');

        $newoptionids = $this->split((int)$option->id);

        $this->assertCount(3, $newoptionids);
        $optionids = array_merge([(int)$option->id], $newoptionids);
        foreach ($optionids as $i => $optionid) {
            $this->assertSame([$seriesdates[$i]], $this->get_dates($optionid));
            $this->assertSame('', (string)$DB->get_field('booking_options', 'dayofweektime', ['id' => $optionid]));
        }
    }

    /**
     * The custom fields of a date (e.g. a room) move with their date to the new option.
     *
     * @return void
     */
    public function test_custom_fields_of_a_date_move_with_the_date(): void {
        global $DB;

        $dates = $this->dates(2);
        $option = $this->create_option_with_dates($dates);
        foreach ($DB->get_records('booking_optiondates', ['optionid' => $option->id], 'coursestarttime') as $date) {
            $DB->insert_record('booking_customfields', (object)[
                'bookingid' => $this->booking->id,
                'optionid' => $option->id,
                'optiondateid' => $date->id,
                'cfgname' => 'Room',
                'value' => 'Room ' . userdate($date->coursestarttime, '%d'),
            ]);
        }
        booking_option::purge_cache_for_option((int)$option->id);

        [$newoptionid] = $this->split((int)$option->id);

        $this->assertSame(['Room 21'], $this->get_date_customfield_values((int)$option->id));
        $this->assertSame(['Room 22'], $this->get_date_customfield_values($newoptionid));
        $this->assertEquals(2, $DB->count_records('booking_customfields', ['cfgname' => 'Room']));
    }

    /**
     * The options menu shows the entry only for options that can be split.
     *
     * @covers \mod_booking\table\bookingoptions_wbtable::col_action
     * @return void
     */
    public function test_menu_entry_only_for_options_with_two_dates(): void {
        global $PAGE;

        $PAGE->set_url('/mod/booking/view.php');
        $twodates = $this->create_option_with_dates($this->dates(2));
        $onedate = $this->create_option_with_dates($this->dates(1));

        $table = new bookingoptions_wbtable('splitmenu');
        $this->assertStringContainsString(
            'createfromoptiondates=1',
            $table->col_action((object)['id' => (int)$twodates->id, 'status' => 0])
        );
        $this->assertStringNotContainsString(
            'createfromoptiondates=1',
            $table->col_action((object)['id' => (int)$onedate->id, 'status' => 0])
        );
    }

    /**
     * Start and end of the given number of dates: one hour on consecutive days from 21 May 2050.
     *
     * @param int $count
     * @return array[] [start, end] per date, sorted by start
     */
    private function dates(int $count): array {
        $dates = [];
        for ($i = 0; $i < $count; $i++) {
            $start = strtotime('2050-05-21 10:00') + $i * DAYSECS;
            $dates[] = [$start, $start + HOURSECS];
        }
        return $dates;
    }

    /**
     * Creates an option of the booking instance with the given dates.
     *
     * @param array[] $dates [start, end] per date
     * @param array $settings more settings of the option
     * @return stdClass the option record
     */
    private function create_option_with_dates(array $dates, array $settings = []): stdClass {
        $record = (object)($settings + [
            'importing' => 1,
            'bookingid' => $this->booking->id,
            'text' => 'Split me',
            'chooseorcreatecourse' => 0,
            'useprice' => 0,
        ]);
        foreach ($dates as $i => [$start, $end]) {
            $index = $i + 1;
            $record->{'optiondateid_' . $index} = 0;
            $record->{'daystonotify_' . $index} = 0;
            $record->{'coursestarttime_' . $index} = $start;
            $record->{'courseendtime_' . $index} = $end;
        }
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option($record);
        singleton_service::destroy_instance();
        return $option;
    }

    /**
     * Splits the option like the confirmed page does.
     *
     * @param int $optionid
     * @return int[] the ids of the new options
     */
    private function split(int $optionid): array {
        singleton_service::destroy_instance();
        $option = singleton_service::get_instance_of_booking_option((int)$this->booking->cmid, $optionid);
        $newoptionids = $option->create_booking_options_from_optiondates();
        singleton_service::destroy_instance();
        return $newoptionids;
    }

    /**
     * The stored dates of an option.
     *
     * @param int $optionid
     * @return array[] [start, end] per date, sorted by start
     */
    private function get_dates(int $optionid): array {
        global $DB;
        $records = $DB->get_records('booking_optiondates', ['optionid' => $optionid], 'coursestarttime');
        return array_values(array_map(
            fn($date) => [(int)$date->coursestarttime, (int)$date->courseendtime],
            $records
        ));
    }

    /**
     * The values of the custom fields of the dates of an option.
     *
     * @param int $optionid
     * @return string[]
     */
    private function get_date_customfield_values(int $optionid): array {
        global $DB;
        $sql = "SELECT cf.id, cf.value
                  FROM {booking_customfields} cf
                  JOIN {booking_optiondates} bod ON bod.id = cf.optiondateid
                 WHERE bod.optionid = :optionid
              ORDER BY bod.coursestarttime";
        return array_values($DB->get_records_sql_menu($sql, ['optionid' => $optionid]));
    }

    /**
     * The title, the price and the teacher of the option are the ones of the split option.
     *
     * @param int $optionid
     * @param int $teacherid
     * @return void
     */
    private function assert_copied_settings(int $optionid, int $teacherid): void {
        global $DB;
        $this->assertEquals('Split me', $DB->get_field('booking_options', 'text', ['id' => $optionid]));
        $this->assertEquals(
            25,
            (float)$DB->get_field('booking_prices', 'price', [
                'area' => 'option',
                'itemid' => $optionid,
                'pricecategoryidentifier' => 'default',
            ]),
            "Option $optionid has the price."
        );
        $this->assertTrue(
            $DB->record_exists('booking_teachers', ['optionid' => $optionid, 'userid' => $teacherid]),
            "Option $optionid has the teacher."
        );
    }
}
