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
 * Tests for the status of the online meeting link of a date (link.php).
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * The link to the online meeting of a date is open for booked users from 15 minutes before the start
 * until the end of the date. In every other case the reason is told, so link.php can explain it.
 *
 * The users of these tests are not enrolled in the course of the booking instance: who gets the link
 * is decided by the booking alone.
 *
 * @covers \mod_booking\booking_option::get_conference_link_status
 * @covers \mod_booking\booking_option::show_conference_link
 */
final class conference_link_status_test extends booking_advanced_testcase {
    /** @var int cmid of the booking instance */
    private int $cmid;

    /** @var int id of the booking instance */
    private int $bookingid;

    /**
     * Setup: a booking instance in a course nobody is enrolled in.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        singleton_service::destroy_instance();

        $course = $this->getDataGenerator()->create_course();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $this->bookingid = (int)$booking->id;
        $this->cmid = (int)$booking->cmid;
    }

    /**
     * A booked user gets the link from 15 minutes before the start until the end of each date.
     */
    public function test_status_of_booked_user_follows_the_time_window(): void {
        $now = time();
        $dates = [
            'over' => [$now - 2 * HOURSECS, $now - HOURSECS],
            // The case of the report: the date started 5 minutes ago and still runs.
            'running' => [$now - 5 * MINSECS, $now + 55 * MINSECS],
            'soon' => [$now + 10 * MINSECS, $now + 70 * MINSECS],
            'later' => [$now + DAYSECS, $now + DAYSECS + HOURSECS],
        ];
        [$optionid, $sessionids] = $this->create_option(array_values($dates));
        $sessionids = array_combine(array_keys($dates), $sessionids);

        $student = $this->getDataGenerator()->create_user();
        $this->book($optionid, $student);

        $this->setUser($student);
        $option = singleton_service::get_instance_of_booking_option($this->cmid, $optionid);

        $this->assertSame(
            booking_option::CONFERENCELINK_OVER,
            $option->get_conference_link_status($sessionids['over'])
        );
        $this->assertNull($option->secondstostart);
        $this->assertGreaterThan(0, $option->secondspassed);
        $this->assertFalse($option->show_conference_link($sessionids['over']));

        $this->assertSame(
            booking_option::CONFERENCELINK_OPEN,
            $option->get_conference_link_status($sessionids['running'])
        );
        // Values of an earlier call do not stay.
        $this->assertNull($option->secondspassed);
        $this->assertTrue($option->show_conference_link($sessionids['running']));

        $this->assertSame(
            booking_option::CONFERENCELINK_OPEN,
            $option->get_conference_link_status($sessionids['soon'])
        );
        $this->assertTrue($option->show_conference_link($sessionids['soon']));

        $this->assertSame(
            booking_option::CONFERENCELINK_NOTOPENYET,
            $option->get_conference_link_status($sessionids['later'])
        );
        $this->assertNull($option->secondspassed);
        $this->assertGreaterThan(23 * HOURSECS, $option->secondstostart);
        $this->assertFalse($option->show_conference_link($sessionids['later']));
    }

    /**
     * Without the id of a date, the start and end of the option count. No date is no error.
     */
    public function test_status_without_date_uses_the_dates_of_the_option(): void {
        $now = time();
        [$optionid] = $this->create_option([
            [$now - 5 * MINSECS, $now + 55 * MINSECS],
        ]);
        [$nodatesoptionid] = $this->create_option([]);

        $student = $this->getDataGenerator()->create_user();
        $this->book($optionid, $student);
        $this->book($nodatesoptionid, $student);

        $this->setUser($student);
        $option = singleton_service::get_instance_of_booking_option($this->cmid, $optionid);
        $this->assertSame(booking_option::CONFERENCELINK_OPEN, $option->get_conference_link_status());
        $this->assertSame(booking_option::CONFERENCELINK_OPEN, $option->get_conference_link_status(0));

        $nodatesoption = singleton_service::get_instance_of_booking_option($this->cmid, $nodatesoptionid);
        $this->assertSame(
            booking_option::CONFERENCELINK_DATENOTFOUND,
            $nodatesoption->get_conference_link_status()
        );
        $this->assertFalse($nodatesoption->show_conference_link());
    }

    /**
     * A link of a mail may point to a date that was deleted since: this is told, not "the event has ended".
     */
    public function test_status_of_a_date_that_does_not_exist(): void {
        $now = time();
        [$optionid, $sessionids] = $this->create_option([
            [$now - 5 * MINSECS, $now + 55 * MINSECS],
        ]);

        $student = $this->getDataGenerator()->create_user();
        $this->book($optionid, $student);

        $this->setUser($student);
        $option = singleton_service::get_instance_of_booking_option($this->cmid, $optionid);

        $this->assertSame(
            booking_option::CONFERENCELINK_DATENOTFOUND,
            $option->get_conference_link_status(max($sessionids) + 1000)
        );
        $this->assertNull($option->secondstostart);
        $this->assertNull($option->secondspassed);
    }

    /**
     * Users who are not booked never get the link and learn nothing about the dates, whatever the time.
     */
    public function test_status_of_users_who_are_not_booked(): void {
        $now = time();
        // One place and a waiting list: the second user ends up on the waiting list.
        [$optionid, $sessionids] = $this->create_option([
            [$now - 5 * MINSECS, $now + 55 * MINSECS],
            [$now - 2 * HOURSECS, $now - HOURSECS],
        ], ['maxanswers' => 1, 'maxoverbooking' => 1]);

        $booked = $this->getDataGenerator()->create_user();
        $waiting = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->book($optionid, $booked);
        $this->book($optionid, $waiting);

        $answers = singleton_service::get_instance_of_booking_answers(
            singleton_service::get_instance_of_booking_option_settings($optionid)
        );
        $this->assertSame(MOD_BOOKING_STATUSPARAM_WAITINGLIST, $answers->user_status($waiting->id));

        $option = singleton_service::get_instance_of_booking_option($this->cmid, $optionid);
        foreach ([$waiting, $other] as $user) {
            $this->setUser($user);
            foreach ([$sessionids[0], $sessionids[1], max($sessionids) + 1000, 0] as $sessionid) {
                $this->assertSame(
                    booking_option::CONFERENCELINK_NOTBOOKED,
                    $option->get_conference_link_status($sessionid)
                );
                $this->assertFalse($option->show_conference_link($sessionid));
            }
            $this->assertNull($option->secondstostart);
            $this->assertNull($option->secondspassed);
        }
    }

    /**
     * Creates a booking option with the given dates.
     *
     * @param array $dates list of [start, end], ordered by start
     * @param array $record further values of the option
     * @return array{0:int, 1:int[]} option id, ids of the dates in the given order
     */
    private function create_option(array $dates, array $record = []): array {
        global $DB;

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');

        $record += [
            'bookingid' => $this->bookingid,
            'text' => 'Online option ' . random_string(5),
            'courseid' => 0,
            'maxanswers' => 5,
        ];
        foreach ($dates as $i => [$start, $end]) {
            $record['optiondateid_' . $i] = 0;
            $record['daystonotify_' . $i] = 0;
            $record['coursestarttime_' . $i] = $start;
            $record['courseendtime_' . $i] = $end;
        }
        $option = $plugingenerator->create_option((object)$record);

        $sessionids = [];
        foreach ($dates as [$start, $end]) {
            $sessionids[] = (int)$DB->get_field(
                'booking_optiondates',
                'id',
                ['optionid' => $option->id, 'coursestarttime' => $start, 'courseendtime' => $end],
                MUST_EXIST
            );
        }

        return [(int)$option->id, $sessionids];
    }

    /**
     * Books a user on an option, as the admin.
     *
     * @param int $optionid
     * @param \stdClass $user
     * @return void
     */
    private function book(int $optionid, \stdClass $user): void {
        $this->setAdminUser();
        $option = singleton_service::get_instance_of_booking_option($this->cmid, $optionid);
        $option->user_submit_response($user, 0, 0, 0, MOD_BOOKING_VERIFIED);
        booking_option::purge_cache_for_option($optionid);
        singleton_service::destroy_instance();
    }
}
