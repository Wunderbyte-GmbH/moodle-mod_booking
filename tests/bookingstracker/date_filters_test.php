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
 * Tests for the date filters of the Bookings tracker.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use cache;
use cache_helper;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\booking_answers\booking_answers;
use mod_booking\booking_answers\scope_base;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use stdClass;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Every date column of every scope of the Bookings tracker has a "from - to" date filter.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\booking_answers\scope_base::add_date_filters
 * @covers \mod_booking\booking_answers\scope_base::date_filter_columns
 * @covers \mod_booking\booking_answers\scopes\system
 * @covers \mod_booking\booking_answers\scopes\course
 * @covers \mod_booking\booking_answers\scopes\instance
 * @covers \mod_booking\booking_answers\scopes\systemanswers
 * @covers \mod_booking\booking_answers\scopes\courseanswers
 * @covers \mod_booking\booking_answers\scopes\instanceanswers
 * @covers \mod_booking\booking_answers\scopes\option
 * @covers \mod_booking\booking_answers\scopes\optiondate
 */
final class date_filters_test extends booking_advanced_testcase {
    /** @var string[] The date columns of the answers views, in the order they are shown. */
    private const ANSWERCOLUMNS = ['coursestarttime', 'courseendtime', 'timebooked', 'timecreated', 'timemodified'];

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
        $_GET = [];
        $_POST = [];
    }

    /**
     * The scopes that list several booking options, with the date columns they show.
     *
     * @return array
     */
    public static function scope_provider(): array {
        return [
            'system' => ['system', ['coursestarttime', 'courseendtime']],
            'course' => ['course', ['coursestarttime', 'courseendtime']],
            'instance' => ['instance', ['coursestarttime', 'courseendtime']],
            'system, answers view' => ['systemanswers', self::ANSWERCOLUMNS],
            'course, answers view' => ['courseanswers', self::ANSWERCOLUMNS],
            'instance, answers view' => ['instanceanswers', self::ANSWERCOLUMNS],
        ];
    }

    /**
     * Every date column of the scope has a filter for a period ("within" is the only operation),
     * in the order of the columns, the filters are shown, and there is no filter for another date.
     *
     * @dataProvider scope_provider
     * @param string $scope
     * @param string[] $datecolumns
     */
    public function test_every_date_column_has_a_filter(string $scope, array $datecolumns): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, $booking, $student] = $this->create_instance();
        $option = $this->create_option($booking, 'Option', $student, time() + 10 * DAYSECS);
        $scopeid = $this->scopeid($scope, $option, $course);

        $table = $this->build_table($scope, $scopeid, MOD_BOOKING_STATUSPARAM_BOOKED);

        // All date columns the table shows are the ones we expect, so none is left without a filter.
        $shown = array_values(array_intersect(array_keys($table->columns), array_keys(scope_base::date_filter_columns())));
        $this->assertSame($datecolumns, $shown);
        $this->assert_date_filters($table, $datecolumns);
    }

    /**
     * The filters of start and end of the booking option find the booking options (aggregated views)
     * and the bookings (answers views) of a period. A booking option without dates is in no period.
     *
     * @dataProvider scope_provider
     * @param string $scope
     */
    public function test_filter_by_start_and_end(string $scope): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, $booking, $student] = $this->create_instance();

        // Each option takes two hours.
        $day = fn(int $number) => time() + $number * DAYSECS;
        $early = $this->create_option($booking, 'Early option', $student, $day(10));
        $late = $this->create_option($booking, 'Late option', $student, $day(20));
        $this->create_option($booking, 'Option without dates', $student, 0);
        $scopeid = $this->scopeid($scope, $early, $course);

        $labels = [
            'coursestarttime' => get_string('coursestarttime', 'mod_booking'),
            'courseendtime' => get_string('courseendtime', 'mod_booking'),
        ];
        $around = fn(int $time) => ['>=' => $time - HOURSECS, '<=' => $time + HOURSECS];
        $cases = [
            'starts around day 10' => [['coursestarttime' => $around($day(10))], [$early->id]],
            'starts around day 20' => [['coursestarttime' => $around($day(20))], [$late->id]],
            'ends around the end of day 20' => [['courseendtime' => $around($day(20) + 2 * HOURSECS)], [$late->id]],
            'starts between day 5 and day 25' => [
                ['coursestarttime' => ['>=' => $day(5), '<=' => $day(25)]],
                [$early->id, $late->id],
            ],
            'both ends are included' => [
                ['coursestarttime' => ['>=' => $day(10), '<=' => $day(20)]],
                [$early->id, $late->id],
            ],
            'starts after day 5 and ends before day 15' => [
                ['coursestarttime' => ['>=' => $day(5), '<=' => $day(30)], 'courseendtime' => ['>=' => $day(5), '<=' => $day(15)]],
                [$early->id],
            ],
            'nothing on day 15' => [['coursestarttime' => $around($day(15))], []],
        ];

        foreach ($cases as $name => [$periods, $expected]) {
            // The filter as the browser sends it: {column: {name of the filter: {operator: timestamp}}}.
            $filter = [];
            foreach ($periods as $column => $period) {
                $filter[$column] = [$labels[$column] => $period];
            }
            $actual = $this->optionids($scope, $scopeid, MOD_BOOKING_STATUSPARAM_BOOKED, json_encode($filter));
            $expected = array_map('intval', $expected);
            sort($expected);
            $this->assertSame($expected, $actual, $name);
        }
        // Without a filter, all three booking options are listed.
        $this->assertCount(3, $this->optionids($scope, $scopeid, MOD_BOOKING_STATUSPARAM_BOOKED));
    }

    /**
     * The scope of a booking option shows the columns chosen in the instance settings: it has a filter
     * for each date column among them and for the ones a status adds, and none without date columns.
     */
    public function test_option_scope(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        [, $booking, $student] = $this->create_instance();
        $option = $this->create_option($booking, 'Option', $student, time() + 10 * DAYSECS);
        $optionid = (int)$option->id;

        // The default columns of a booking instance contain the time created as only date column.
        $table = $this->build_table('option', $optionid, MOD_BOOKING_STATUSPARAM_BOOKED);
        $this->assert_date_filters($table, ['timecreated']);
        // The table of the deleted bookings always shows when a booking was deleted.
        $table = $this->build_table('option', $optionid, MOD_BOOKING_STATUSPARAM_BOOKED_DELETED);
        $this->assert_date_filters($table, ['timecreated', 'timemodified']);
        // The table of the previously booked users always shows the booking date.
        $table = $this->build_table('option', $optionid, MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED);
        $this->assert_date_filters($table, ['timecreated', 'timebooked']);

        // Without a date column, the table gets no date filter.
        $DB->set_field('booking', 'responsesfields', 'fullname,email', ['id' => $booking->id]);
        $this->purge();
        $table = $this->build_table('option', $optionid, MOD_BOOKING_STATUSPARAM_BOOKED);
        $this->assert_date_filters($table, []);

        // Date columns chosen in the instance settings.
        $DB->set_field('booking', 'responsesfields', 'fullname,timebooked,completeddate,timecreated', ['id' => $booking->id]);
        $this->purge();
        $table = $this->build_table('option', $optionid, MOD_BOOKING_STATUSPARAM_BOOKED);
        $this->assert_date_filters($table, ['timebooked', 'completeddate', 'timecreated']);

        // The filters work: the booking was made now and is not completed.
        $now = time();
        $period = fn(int $from, int $to) => ['>=' => $from, '<=' => $to];
        $booked = get_string('bookingdate', 'mod_booking');
        $completed = get_string('completeddate', 'mod_booking');
        $cases = [
            'booked today' => [['timebooked' => [$booked => $period($now - DAYSECS, $now + DAYSECS)]], 1],
            'booked last year' => [['timebooked' => [$booked => $period($now - 400 * DAYSECS, $now - 300 * DAYSECS)]], 0],
            'completed today' => [['completeddate' => [$completed => $period($now - DAYSECS, $now + DAYSECS)]], 0],
        ];
        foreach ($cases as $name => [$filter, $count]) {
            $ids = $this->optionids('option', $optionid, MOD_BOOKING_STATUSPARAM_BOOKED, json_encode($filter));
            $this->assertCount($count, $ids, $name);
        }

        // After the completion, the filter of the completion date finds the booking.
        $DB->set_field('booking_answers', 'completeddate', $now, ['optionid' => $optionid, 'userid' => $student->id]);
        $this->purge();
        $filter = ['completeddate' => [$completed => $period($now - DAYSECS, $now + DAYSECS)]];
        $ids = $this->optionids('option', $optionid, MOD_BOOKING_STATUSPARAM_BOOKED, json_encode($filter));
        $this->assertSame([$optionid], $ids);
    }

    /**
     * The scope of a single date shows no date column, so it gets no date filter.
     */
    public function test_optiondate_scope(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        [, $booking, $student] = $this->create_instance();
        $option = $this->create_option($booking, 'Option', $student, time() + 10 * DAYSECS);
        $optiondateid = (int)$DB->get_field('booking_optiondates', 'id', ['optionid' => $option->id]);

        $table = $this->build_table('optiondate', $optiondateid, MOD_BOOKING_STATUSPARAM_BOOKED);
        $this->assert_date_filters($table, []);
    }

    /**
     * Asserts that the table has exactly these date filters, in this order, each for a period only.
     *
     * @param wunderbyte_table $table
     * @param string[] $expected the keys of the columns
     */
    private function assert_date_filters(wunderbyte_table $table, array $expected): void {
        $datafields = $table->subcolumns['datafields'] ?? [];
        $actual = array_keys(array_filter($datafields, fn($filter) => isset($filter['datepicker'])));
        $this->assertSame($expected, $actual);

        $headers = array_combine(array_keys($table->columns), $table->headers);
        foreach ($expected as $column) {
            // The filter has the name of its column.
            $this->assertSame([$headers[$column]], array_keys($datafields[$column]['datepicker']), $column);
            $options = reset($datafields[$column]['datepicker']);
            // Both ends of the period apply to the column itself.
            $this->assertSame($column, $options['columntimestart'], $column);
            $this->assertSame($column, $options['columntimeend'], $column);
            $this->assertSame(['within'], $options['possibleoperations'], $column);
        }
        if (!empty($expected)) {
            // The filters are shown above the table.
            $this->assertTrue($table->showfilterontop);
        }
    }

    /**
     * Helper: the ids of the booking options of the rows of a table, sorted.
     *
     * @param string $scope
     * @param int $scopeid
     * @param int $statusparam
     * @param string $filter the filter as json, as sent by the browser
     * @return int[]
     */
    private function optionids(string $scope, int $scopeid, int $statusparam, string $filter = ''): array {
        static $counter = 0;

        // The table copies the filter to $_POST when it applies it, so both have to be reset.
        $_POST = [];
        $_GET = empty($filter) ? [] : ['wbtfilter' => $filter];
        // Every query gets a table of its own, so nothing is taken from the caches of the table.
        $table = $this->build_table($scope, $scopeid, $statusparam, 'datefilters' . $counter++);
        $table->return_encoded_table();
        $table->setup();
        $table->query_db_cached(100, true);
        $_GET = [];
        $_POST = [];

        $this->assertSame('', $table->errormessage);
        $ids = array_map(fn($row) => (int)$row->optionid, array_values($table->rawdata));
        sort($ids);
        return $ids;
    }

    /**
     * Helper: the table of a scope with its columns.
     *
     * @param string $scope
     * @param int $scopeid
     * @param int $statusparam
     * @param string $prefix unique table name prefix
     * @return wunderbyte_table
     */
    private function build_table(string $scope, int $scopeid, int $statusparam, string $prefix = 'datefilters'): wunderbyte_table {
        $scopeclass = (new booking_answers())->return_class_for_scope($scope);
        $columns = $scopeclass->return_cols_for_tables($statusparam, $scopeid);
        return $scopeclass->return_users_table(
            $scope,
            $scopeid,
            $statusparam,
            $prefix,
            array_keys($columns),
            array_values($columns)
        );
    }

    /**
     * Helper: the id a scope refers to.
     *
     * @param string $scope
     * @param \mod_booking\booking_option_settings $option
     * @param stdClass $course
     * @return int
     */
    private function scopeid(string $scope, $option, stdClass $course): int {
        return match ($scope) {
            'system', 'systemanswers' => 0,
            'course', 'courseanswers' => (int)$course->id,
            'instance', 'instanceanswers' => (int)$option->cmid,
        };
    }

    /**
     * Helper: purges the caches of booking options, answers and tables.
     */
    private function purge(): void {
        cache_helper::purge_by_event('setbackoptionsanswers');
        cache_helper::purge_by_event('setbackbookedusertable');
        cache::make('mod_booking', 'cachedbookinginstances')->purge();
        singleton_service::destroy_instance();
    }

    /**
     * Helper: a course with a booking instance and an enrolled student.
     *
     * @return array{0: stdClass, 1: stdClass, 2: stdClass}
     */
    private function create_instance(): array {
        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Date filters test booking',
            'course' => $course->id,
            'bookingmanager' => 'admin',
        ]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        return [$course, $booking, $student];
    }

    /**
     * Helper: a booking option with one date of two hours (or without dates), booked by the student.
     * The start lies in the future: a booking option that has already started can no longer be booked.
     *
     * @param stdClass $booking
     * @param string $title
     * @param stdClass $student
     * @param int $start start of the date, 0 for a booking option without dates
     * @return \mod_booking\booking_option_settings
     */
    private function create_option(stdClass $booking, string $title, stdClass $student, int $start) {
        $record = new stdClass();
        $record->importing = 1;
        $record->bookingid = $booking->id;
        $record->text = $title;
        $record->useprice = 0;
        $record->maxanswers = 5;
        if (!empty($start)) {
            $record->optiondateid_0 = '0';
            $record->daystonotify_0 = '0';
            $record->coursestarttime_0 = $start;
            $record->courseendtime_0 = $start + 2 * HOURSECS;
        }

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option($record);
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);

        $this->setUser($student);
        booking_bookit::bookit('option', $settings->id, $student->id);
        booking_bookit::bookit('option', $settings->id, $student->id);
        $this->setAdminUser();
        // The booking is what every test here builds on, so make sure it exists.
        $this->assertTrue(
            $GLOBALS['DB']->record_exists('booking_answers', ['optionid' => $option->id, 'userid' => $student->id]),
            "The student could not book '$title'."
        );

        $this->purge();

        return singleton_service::get_instance_of_booking_option_settings($option->id);
    }
}
