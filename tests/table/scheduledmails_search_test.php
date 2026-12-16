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
 * Tests for the fulltext search of the scheduled mails table.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use advanced_testcase;
use cache_helper;
use context_system;
use core\task\manager;
use DateTime;
use DateTimeZone;
use mod_booking\output\scheduledmails;
use mod_booking\table\scheduledmails_table;
use mod_booking_generator;
use tool_mocktesttime\time_mock;

/**
 * Tests for the fulltext search of the scheduled mails table.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scheduledmails_search_test extends advanced_testcase {
    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        time_mock::init();
        time_mock::set_mock_time(strtotime('now'));
        $this->preventResetByRollback();
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        // The search text is read from the request, so it must not leak into other tests.
        unset($_GET['wbtsearch']);
        parent::tearDown();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * Creates a rule that schedules one mail per booking option, and two booking options.
     *
     * @return void
     */
    private function create_two_scheduled_mails(): void {
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = $this->getDataGenerator()->create_user(['firstname' => 'Selma', 'lastname' => 'Searchable']);
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Sportprogramm Winter',
            'course' => $course->id,
            'bookingmanager' => $student->username,
        ]);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');

        $actiondata = '{"sendical":0,"sendicalcreateorcancel":"",'
            . '"subject":"Reminder subject","template":"Reminder body","templateformat":"1"}';
        $plugingenerator->create_rule([
            'name' => 'Reminder rule',
            'conditionname' => 'select_users',
            'contextid' => 1,
            'conditiondata' => '{"userids":["' . $student->id . '"]}',
            'actionname' => 'send_mail',
            'actiondata' => $actiondata,
            'rulename' => 'rule_daysbefore',
            'ruledata' => '{"days":"2","datefield":"coursestarttime","cancelrules":[]}',
        ]);

        $titles = [
            ['text' => 'Yoga for beginners', 'titleprefix' => 'A101'],
            ['text' => 'Climbing course', 'titleprefix' => 'B202'],
        ];
        foreach ($titles as $title) {
            $option = $plugingenerator->create_option((object)array_merge($title, [
                'bookingid' => $booking->id,
                'courseid' => $course->id,
                'description' => 'Test option',
                'chooseorcreatecourse' => 1,
                'optiondateid_0' => "0",
                'daystonotify_0' => "0",
                'coursestarttime_0' => strtotime('+5 days', time()),
                'courseendtime_0' => strtotime('+6 days', time()),
            ]));
            singleton_service::destroy_booking_option_singleton($option->id);
        }

        $tasks = manager::get_adhoc_tasks('\mod_booking\task\send_mail_by_rule_adhoc');
        $this->assertCount(2, $tasks, 'One mail per booking option should be scheduled.');
    }

    /**
     * Returns the cells of the column "booking option" the table shows for a search text.
     *
     * @param string $searchtext empty for no search
     * @return array plain text of the cells, sorted
     */
    private function search(string $searchtext): array {
        cache_helper::purge_by_definition('mod_booking', 'scheduledmailscache');

        // The table reads the search text from the request, like the web service load_data does.
        unset($_GET['wbtsearch']);
        if ($searchtext !== '') {
            $_GET['wbtsearch'] = $searchtext;
        }

        $scheduledmails = new scheduledmails(context_system::instance()->id);
        $table = $scheduledmails->return_table();

        $titles = [];
        foreach ($table->formatedrows as $row) {
            $titles[] = trim(strip_tags((string)$row['optionid']));
        }
        sort($titles);
        return $titles;
    }

    /**
     * The search no longer fails with a database error and finds what the table shows.
     *
     * @covers \mod_booking\local\scheduledmails::get_sql
     * @covers \mod_booking\output\scheduledmails::__construct
     *
     * @param string $searchtext
     * @param array $expected titles of the booking options that are found
     *
     * @dataProvider search_provider
     */
    public function test_search(string $searchtext, array $expected): void {
        $this->create_two_scheduled_mails();

        $this->assertSame($expected, $this->search($searchtext));
    }

    /**
     * Data provider for test_search.
     *
     * @return array
     */
    public static function search_provider(): array {
        $yoga = 'A101 - Yoga for beginners';
        $climbing = 'B202 - Climbing course';
        return [
            'no search' => ['', [$yoga, $climbing]],
            'title of the booking option' => ['Yoga', [$yoga]],
            'title, other case, several words' => ['climbing COURSE', [$climbing]],
            'title prefix' => ['B202', [$climbing]],
            'prefix and title as shown' => ['A101 - Yoga', [$yoga]],
            'name of the booking instance' => ['Sportprogramm', [$yoga, $climbing]],
            'name of the rule' => ['Reminder rule', [$yoga, $climbing]],
            'subject of the mail' => ['Reminder subject', [$yoga, $climbing]],
            'name of the user' => ['Selma Searchable', [$yoga, $climbing]],
            'nothing found' => ['Pilates', []],
        ];
    }

    /**
     * The time of the next run shows hours and minutes in the timezone of the user.
     *
     * It was formatted with date('d.m.Y h:s'): hours and seconds (in 12 hours, without am/pm)
     * in the timezone of the server.
     *
     * @covers \mod_booking\table\scheduledmails_table::col_nextruntime
     */
    public function test_nextruntime_is_shown_in_the_timezone_of_the_user(): void {
        $this->setAdminUser();
        // The server is in another timezone than the user.
        $this->setTimezone('UTC');
        $user = $this->getDataGenerator()->create_user(['timezone' => 'Europe/Vienna']);
        $this->setUser($user);

        // A fixed timestamp is fine here, the test only formats it: 14:37:05 in Vienna.
        $timestamp = (new DateTime('2026-12-03 14:37:05', new DateTimeZone('Europe/Vienna')))->getTimestamp();

        $table = new scheduledmails_table('scheduledmails_unittest', context_system::instance()->id);

        $this->assertSame('3 Dec 2026, 14:37', $table->col_nextruntime((object)['nextruntime' => $timestamp]));
        $this->assertSame('', $table->col_nextruntime((object)['nextruntime' => 0]));

        $table->is_downloading('csv');
        $this->assertSame('2026-12-03 14:37', $table->col_nextruntime((object)['nextruntime' => $timestamp]));
    }

    /**
     * The check before deleting a single scheduled mail uses the same SQL and still works.
     *
     * @covers \mod_booking\table\scheduledmails_table::action_deleteitem
     */
    public function test_delete_still_finds_its_mail(): void {
        global $DB;

        $this->create_two_scheduled_mails();

        $scheduledmails = new scheduledmails(context_system::instance()->id);
        $table = $scheduledmails->return_table();
        $taskid = (int)array_key_first($table->formatedrows);

        $result = $table->action_deleteitem($taskid);

        $this->assertEquals(1, $result['success']);
        $this->assertFalse($DB->record_exists('task_adhoc', ['id' => $taskid]));
    }
}
