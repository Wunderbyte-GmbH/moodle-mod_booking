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
 * Tests for the active booking options of options without dates.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\output\mobile;
use mod_booking\output\view;
use moodle_url;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Booking options without dates store NULL in coursestarttime and courseendtime. They are never over,
 * so they belong to the active booking options, just like options with courseendtime 0 (issue #769).
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class active_options_without_dates_test extends booking_advanced_testcase {
    /** @var int[] option ids by name: nodates, zero, future, past */
    private array $optionids = [];

    /** @var int id of the booking instance */
    private int $bookingid;

    /** @var int cmid of the booking instance */
    private int $cmid;

    /** @var int id of the course of the booking instance */
    private int $courseid;

    /**
     * Tests set up: a booking instance with an option without dates, one with courseendtime 0,
     * one in the future and one in the past.
     */
    public function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        singleton_service::destroy_instance();

        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Test Booking active options',
            'eventtype' => 'Test event',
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
            'showviews' => ['mybooking,myoptions,showall,showactive,myinstitution'],
            'course' => $course->id,
        ]);
        $this->bookingid = (int)$booking->id;
        $this->cmid = (int)$booking->cmid;
        $this->courseid = (int)$course->id;

        $this->setAdminUser();

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');

        $dates = [
            'nodates' => null,
            'zero' => null,
            'future' => [strtotime('+ 10 days'), strtotime('+ 11 days')],
            'past' => [strtotime('- 11 days'), strtotime('- 10 days')],
        ];
        foreach ($dates as $name => $startend) {
            $record = [
                'bookingid' => $this->bookingid,
                'text' => 'Option ' . $name,
                'courseid' => 0,
                'maxanswers' => 5,
            ];
            if ($startend) {
                $record += [
                    'optiondateid_0' => '0',
                    'daystonotify_0' => '0',
                    'coursestarttime_0' => $startend[0],
                    'courseendtime_0' => $startend[1],
                ];
            }
            $this->optionids[$name] = (int)$plugingenerator->create_option((object)$record)->id;
        }

        // Options without dates are stored with NULL (see option/fields/optiondates.php).
        $this->assertNull($DB->get_field('booking_options', 'courseendtime', ['id' => $this->optionids['nodates']]));
        // Older options may still have 0.
        $DB->set_field('booking_options', 'coursestarttime', 0, ['id' => $this->optionids['zero']]);
        $DB->set_field('booking_options', 'courseendtime', 0, ['id' => $this->optionids['zero']]);

        singleton_service::destroy_instance();
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        singleton_service::destroy_instance();
    }

    /**
     * The active option ids and their count include options without dates.
     *
     * @covers \mod_booking\booking::get_active_optionids
     * @covers \mod_booking\booking::get_active_optionids_count
     */
    public function test_active_optionids_include_options_without_dates(): void {
        $booking = singleton_service::get_instance_of_booking_by_cmid($this->cmid);

        $expected = $this->expected_active_ids();
        $actual = array_map('intval', array_keys($booking->get_active_optionids($this->bookingid)));
        sort($actual);

        $this->assertSame($expected, $actual);
        $this->assertSame(count($expected), $booking->get_active_optionids_count($this->bookingid));
    }

    /**
     * The count of active bookings of a user includes bookings of options without dates.
     *
     * @covers \mod_booking\booking::get_user_booking_count
     */
    public function test_user_booking_count_includes_options_without_dates(): void {
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $this->courseid);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        foreach ($this->optionids as $optionid) {
            $plugingenerator->create_answer(['optionid' => $optionid, 'userid' => $student->id]);
        }
        singleton_service::destroy_instance();

        $booking = singleton_service::get_instance_of_booking_by_cmid($this->cmid);
        $this->assertSame(count($this->expected_active_ids()), $booking->get_user_booking_count($student));
    }

    /**
     * The "active booking options" condition of the mobile app includes options without dates.
     *
     * @covers \mod_booking\output\mobile::get_rendered_active_options_table
     */
    public function test_mobile_active_options_include_options_without_dates(): void {
        global $DB;
        $booking = singleton_service::get_instance_of_booking_by_cmid($this->cmid);
        $table = mobile::get_rendered_active_options_table($booking);

        $actual = $DB->get_fieldset_select(
            'booking_options',
            'id',
            'bookingid = :bookingid AND ' . $table['additionalwhere'],
            ['bookingid' => $this->bookingid, 'timenow' => time()]
        );
        $actual = array_map('intval', $actual);
        sort($actual);

        $this->assertSame($this->expected_active_ids(), $actual);
    }

    /**
     * The tab "Active booking options" of the view page lists options without dates.
     *
     * @covers \mod_booking\output\view::get_rendered_active_options_table
     */
    public function test_view_active_options_table_includes_options_without_dates(): void {
        global $PAGE;
        $PAGE->set_url(new moodle_url('/mod/booking/view.php', ['id' => $this->cmid]));

        // With 'shownothing' the constructor renders no table, so the table of the tab is rendered explicitly.
        $html = (new view($this->cmid, 'shownothing'))->get_rendered_active_options_table(false);

        foreach (['nodates', 'zero', 'future'] as $name) {
            $this->assertStringContainsString('Option ' . $name, $html, "Option '$name' is missing in the active tab.");
        }
        $this->assertStringNotContainsString('Option past', $html);
    }

    /**
     * The ids of the options that are not over, sorted.
     *
     * @return int[]
     */
    private function expected_active_ids(): array {
        $expected = [$this->optionids['nodates'], $this->optionids['zero'], $this->optionids['future']];
        sort($expected);
        return $expected;
    }
}
