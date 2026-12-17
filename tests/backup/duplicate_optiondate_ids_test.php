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
 * Tests how the restore links the data of the dates to the restored dates.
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
use restore_controller;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * The restore keeps the new id of each date in memory, not in the temporary backup_ids_temp table.
 *
 * The table cost two queries per date, which made duplicating big booking instances very slow,
 * see MUSI-953. The data of the dates (custom fields, entities) must still find their new date.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \restore_booking_activity_structure_step::process_booking_optiondate
 * @covers \restore_booking_activity_structure_step::process_booking_customfield
 *
 * @runTestsInSeparateProcesses
 */
final class duplicate_optiondate_ids_test extends booking_advanced_testcase {
    /** @var stdClass the course of the booking instances */
    private stdClass $course;

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->setAdminUser();
        set_config('duplicationrestorebookings', 1, 'booking');
        $this->course = $this->getDataGenerator()->create_course();
    }

    /**
     * Creates a booking instance with one option and some dates.
     *
     * @param int $numberofdates
     * @return stdClass the booking instance
     */
    private function create_booking_with_dates(int $numberofdates): stdClass {
        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Booking with ' . $numberofdates . ' dates',
            'course' => $this->course->id,
            'eventtype' => 'Test event',
        ]);
        $record = (object)[
            'bookingid' => $booking->id,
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
        $plugingenerator->create_option($record);
        return $booking;
    }

    /**
     * Backs up a booking instance like a duplication does.
     *
     * @param int $cmid
     * @return string the backup id
     */
    private function backup_instance(int $cmid): string {
        global $USER;

        $bc = new backup_controller(
            backup::TYPE_1ACTIVITY,
            $cmid,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        return $backupid;
    }

    /**
     * Restores a backup like a duplication does, into a new empty course: so the restore does not depend on
     * the booking instances already restored before (Moodle reads all of them again when it rebuilds the course).
     *
     * @param string $backupid
     * @return int the number of database queries of the restore
     */
    private function restore_instance(string $backupid): int {
        global $CFG, $DB, $USER;

        $target = $this->getDataGenerator()->create_course();
        $before = $DB->perf_get_queries();
        $rc = new restore_controller(
            $backupid,
            $target->id,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id,
            backup::TARGET_CURRENT_ADDING
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();
        $queries = $DB->perf_get_queries() - $before;
        fulldelete($CFG->tempdir . '/backup/' . $backupid);
        return $queries;
    }

    /**
     * Each further date costs the restore one query: the insert of the date. Nothing else.
     */
    public function test_restore_needs_one_query_per_date(): void {
        $onedate = $this->create_booking_with_dates(1);
        $sixdates = $this->create_booking_with_dates(6);
        $backups = [
            $this->backup_instance((int)$onedate->cmid),
            $this->backup_instance((int)$onedate->cmid),
            $this->backup_instance((int)$sixdates->cmid),
        ];

        // A first restore fills the caches, so that both measured restores start the same way.
        $this->restore_instance($backups[0]);
        $onedatequeries = $this->restore_instance($backups[1]);
        $sixdatesqueries = $this->restore_instance($backups[2]);

        $this->assertSame(
            5,
            $sixdatesqueries - $onedatequeries,
            'One date: ' . $onedatequeries . ' queries, six dates: ' . $sixdatesqueries
        );
    }

    /**
     * The custom fields of the dates of a duplicated booking instance belong to the new dates.
     */
    public function test_duplicate_keeps_customfields_of_dates(): void {
        global $DB;

        $booking = $this->create_booking_with_dates(3);
        $optionid = (int)$DB->get_field('booking_options', 'id', ['bookingid' => $booking->id], MUST_EXIST);
        $dates = array_values($DB->get_records('booking_optiondates', ['optionid' => $optionid], 'coursestarttime'));
        foreach ($dates as $i => $date) {
            $DB->insert_record('booking_customfields', (object)[
                'bookingid' => $booking->id,
                'optionid' => $optionid,
                'optiondateid' => $date->id,
                'cfgname' => 'Room',
                'value' => 'Room ' . ($i + 1),
            ]);
        }

        $cm = get_fast_modinfo($this->course)->get_cm($booking->cmid);
        // Moodle 5.2 deprecated duplicate_module() (MDL-86858); 4.5-5.1 have no cmactions::duplicate() yet.
        $newcm = method_exists(\core_courseformat\local\cmactions::class, 'duplicate')
            ? \core_courseformat\formatactions::cm($this->course->id)->duplicate($cm->id)
            : duplicate_module($this->course, $cm);
        $this->assertNotNull($newcm);
        cache_helper::purge_all();
        singleton_service::destroy_instance();

        $values = $DB->get_fieldset_sql(
            "SELECT bcf.value
               FROM {booking_optiondates} bod
               JOIN {booking_customfields} bcf ON bcf.optiondateid = bod.id AND bcf.optionid = bod.optionid
              WHERE bod.bookingid = :bookingid
           ORDER BY bod.coursestarttime",
            ['bookingid' => $newcm->instance]
        );
        $this->assertSame(['Room 1', 'Room 2', 'Room 3'], $values);
        $this->assertSame(3, $DB->count_records('booking_customfields', ['bookingid' => $newcm->instance]));
    }
}
