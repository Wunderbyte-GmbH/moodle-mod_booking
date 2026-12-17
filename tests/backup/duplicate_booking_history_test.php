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
 * Tests that the booking history is only backed up and restored together with the bookings.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use backup;
use backup_controller;
use backup_setting;
use cache_helper;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use restore_controller;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * The booking history describes the bookings (booking_answers), which are user data.
 *
 * Without user data the bookings are not copied, and the copied history only had entries without
 * user and booking. Copying it also cost several queries per entry, see MUSI-953.
 *
 * Backups with user data keep the history, see backup_restore_test.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \backup_booking_activity_structure_step
 * @covers \restore_booking_activity_structure_step::define_structure
 *
 * @runTestsInSeparateProcesses
 */
final class duplicate_booking_history_test extends booking_advanced_testcase {
    /** @var stdClass the course of the booking instance */
    private stdClass $course;

    /** @var stdClass the booking instance */
    private stdClass $booking;

    /**
     * Tests set up: a booking option, booked by one user, so the booking instance has a booking history.
     */
    public function setUp(): void {
        global $DB;

        parent::setUp();
        $this->setAdminUser();
        set_config('duplicationrestorebookings', 1, 'booking');

        $this->course = $this->getDataGenerator()->create_course();
        $this->booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Booking with history',
            'course' => $this->course->id,
            'eventtype' => 'Test event',
        ]);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option((object)[
            'bookingid' => $this->booking->id,
            'text' => 'Option with a booking',
            'maxanswers' => 5,
            'importing' => 1,
        ]);

        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $this->course->id, 'student');
        $plugingenerator->create_answer(['optionid' => $option->id, 'userid' => $student->id]);

        // Precondition: the booking is in the history of the booking instance.
        $this->assertNotEmpty($DB->get_records('booking_history', ['bookingid' => $this->booking->id]));
    }

    /**
     * Purges caches and returns the id of the only booking instance of a course.
     *
     * @param int $courseid
     * @param int $exceptbookingid a booking instance of the course which is not counted
     * @return int
     */
    private function restored_bookingid(int $courseid, int $exceptbookingid = 0): int {
        cache_helper::purge_all();
        singleton_service::destroy_instance();
        get_fast_modinfo($courseid, 0, true);

        $bookings = get_fast_modinfo($courseid)->get_instances_of('booking');
        $bookingids = array_values(array_filter(
            array_map(fn($cm) => (int)$cm->instance, $bookings),
            fn($id) => $id !== $exceptbookingid
        ));
        $this->assertCount(1, $bookingids);
        return $bookingids[0];
    }

    /**
     * A backup without user data (like the one of a duplication) does not contain the booking history.
     */
    public function test_backup_without_users_does_not_contain_history(): void {
        global $USER;

        $bc = new backup_controller(
            backup::TYPE_1ACTIVITY,
            $this->booking->cmid,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id
        );
        $bc->execute_plan();
        $basepath = $bc->get_plan()->get_basepath();
        $bc->destroy();

        $xml = file_get_contents($basepath . '/activities/booking_' . $this->booking->cmid . '/booking.xml');
        fulldelete($basepath);

        $this->assertSame(1, substr_count($xml, '<option id='));
        $this->assertStringNotContainsString('<historyitem', $xml);
    }

    /**
     * The duplicated booking instance has neither the bookings nor the booking history of the original.
     */
    public function test_duplicate_does_not_copy_history(): void {
        global $DB;

        $cm = get_fast_modinfo($this->course)->get_cm($this->booking->cmid);
        // Moodle 5.2 deprecated duplicate_module() (MDL-86858); 4.5-5.1 have no cmactions::duplicate() yet.
        $newcm = method_exists(\core_courseformat\local\cmactions::class, 'duplicate')
            ? \core_courseformat\formatactions::cm($this->course->id)->duplicate($cm->id)
            : duplicate_module($this->course, $cm);
        $this->assertNotNull($newcm);
        $newbookingid = $this->restored_bookingid($this->course->id, (int)$this->booking->id);

        $this->assertSame(1, $DB->count_records('booking_options', ['bookingid' => $newbookingid]));
        $this->assertSame(0, $DB->count_records('booking_answers', ['bookingid' => $newbookingid]));
        $this->assertSame(0, $DB->count_records('booking_history', ['bookingid' => $newbookingid]));
    }

    /**
     * A backup that contains the booking history (here: made with users; older backups contain it always)
     * restored without user data: the history is skipped, like the bookings.
     */
    public function test_restore_without_users_skips_history_of_backup(): void {
        global $DB, $USER;

        $bc = new backup_controller(
            backup::TYPE_1COURSE,
            $this->course->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_YES,
            backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value(true);
        $bc->get_plan()->get_setting('anonymize')->set_value(false);
        $bc->finish_ui();
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $target = $this->getDataGenerator()->create_course();
        $rc = new restore_controller(
            $backupid,
            $target->id,
            backup::INTERACTIVE_YES,
            backup::MODE_IMPORT,
            $USER->id,
            backup::TARGET_CURRENT_ADDING
        );
        $rc->get_plan()->get_setting('users')->set_status(backup_setting::NOT_LOCKED);
        $rc->get_plan()->get_setting('users')->set_value(false);
        $rc->finish_ui();
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        $newbookingid = $this->restored_bookingid($target->id);
        $this->assertSame(1, $DB->count_records('booking_options', ['bookingid' => $newbookingid]));
        $this->assertSame(0, $DB->count_records('booking_answers', ['bookingid' => $newbookingid]));
        $this->assertSame(0, $DB->count_records('booking_history', ['bookingid' => $newbookingid]));
    }
}
