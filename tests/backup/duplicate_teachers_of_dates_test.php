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
 * Tests the teachers of the dates of a duplicated booking option.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use backup;
use backup_controller;
use cache_helper;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * Which teacher teaches at which date (booking_optiondates_teachers) is not part of the backup.
 *
 * The restore builds it again: every restored teacher of an option gets all dates of the option.
 * Writing it to the backup cost one query per date and was never read, see MUSI-953.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \backup_booking_activity_structure_step
 * @covers \restore_booking_activity_structure_step::process_booking_teacher
 *
 * @runTestsInSeparateProcesses
 */
final class duplicate_teachers_of_dates_test extends booking_advanced_testcase {
    /** @var stdClass the course of the booking instance */
    private stdClass $course;

    /** @var stdClass the booking instance */
    private stdClass $booking;

    /** @var stdClass the teacher of the option */
    private stdClass $teacher;

    /** @var int the booking option with three dates */
    private int $optionid;

    /**
     * Tests set up: an option with three dates and one teacher.
     */
    public function setUp(): void {
        parent::setUp();
        $this->setAdminUser();
        set_config('duplicationrestorebookings', 1, 'booking');
        set_config('duplicationrestoreteachers', 1, 'booking');

        $this->course = $this->getDataGenerator()->create_course();
        $this->teacher = $this->getDataGenerator()->create_user();
        $this->booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Booking with dates',
            'course' => $this->course->id,
            'eventtype' => 'Test event',
        ]);

        $record = (object)[
            'bookingid' => $this->booking->id,
            'text' => 'Option with three dates',
            'teachersforoption' => $this->teacher->username,
            'importing' => 1,
        ];
        foreach ([1, 2, 3] as $i) {
            $record->{'optiondateid_' . $i} = '0';
            $record->{'daystonotify_' . $i} = '0';
            $record->{'coursestarttime_' . $i} = strtotime('+' . $i . ' weeks', time());
            $record->{'courseendtime_' . $i} = strtotime('+' . $i . ' weeks', time()) + HOURSECS;
        }
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $this->optionid = (int)$plugingenerator->create_option($record)->id;

        // Precondition: the teacher teaches at all three dates of the original option.
        $this->assertSame(
            [(int)$this->teacher->id, (int)$this->teacher->id, (int)$this->teacher->id],
            $this->teachers_of_dates($this->optionid)
        );
    }

    /**
     * The user ids which teach at the dates of an option, one entry per date and teacher, sorted by date.
     *
     * @param int $optionid
     * @return int[]
     */
    private function teachers_of_dates(int $optionid): array {
        global $DB;

        $userids = $DB->get_fieldset_sql(
            "SELECT bodt.userid
               FROM {booking_optiondates} bod
               JOIN {booking_optiondates_teachers} bodt ON bodt.optiondateid = bod.id
              WHERE bod.optionid = :optionid
           ORDER BY bod.coursestarttime, bodt.id",
            ['optionid' => $optionid]
        );
        return array_map('intval', $userids);
    }

    /**
     * The backup of the booking instance does not contain the teachers of the dates.
     */
    public function test_backup_does_not_contain_teachers_of_dates(): void {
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

        // The dates and the teacher of the option are in the backup...
        $this->assertSame(3, substr_count($xml, '<optiondate id='));
        $this->assertSame(1, substr_count($xml, '<teacher id='));
        // ...but not which teacher teaches at which date.
        $this->assertStringNotContainsString('optiondates_teacher', $xml);
    }

    /**
     * The duplicated option has its teacher at every date, like the original.
     */
    public function test_duplicated_option_has_teacher_at_every_date(): void {
        global $DB;

        $cm = get_fast_modinfo($this->course)->get_cm($this->booking->cmid);
        // Moodle 5.2 deprecated duplicate_module() (MDL-86858); 4.5-5.1 have no cmactions::duplicate() yet.
        $newcm = method_exists(\core_courseformat\local\cmactions::class, 'duplicate')
            ? \core_courseformat\formatactions::cm($this->course->id)->duplicate($cm->id)
            : duplicate_module($this->course, $cm);
        $this->assertNotNull($newcm);
        cache_helper::purge_all();
        singleton_service::destroy_instance();

        $newoptionid = (int)$DB->get_field('booking_options', 'id', ['bookingid' => $newcm->instance], MUST_EXIST);
        $this->assertNotSame($this->optionid, $newoptionid);
        $this->assertSame(3, $DB->count_records('booking_optiondates', ['optionid' => $newoptionid]));
        $this->assertSame(
            [(int)$this->teacher->id, (int)$this->teacher->id, (int)$this->teacher->id],
            $this->teachers_of_dates($newoptionid)
        );
    }
}
