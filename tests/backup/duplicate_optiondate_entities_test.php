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
 * Tests the entities (places) of the dates of a duplicated booking option.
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
use DOMDocument;
use DOMXPath;
use local_entities\entitiesrelation_handler;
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
 * The entities of all optiondates of a booking instance are backed up as one list, read with one query.
 *
 * Before, they were backed up inside each optiondate, with one query per date, which made duplicating big
 * booking instances very slow, see MUSI-953. Backups with the old layout are still restored.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \backup_booking_activity_structure_step
 * @covers \restore_booking_activity_structure_step::process_booking_optiondates_entities_relation
 * @covers \restore_booking_activity_structure_step::process_booking_optiondate_entity
 *
 * @runTestsInSeparateProcesses
 */
final class duplicate_optiondate_entities_test extends booking_advanced_testcase {
    /** @var stdClass the course of the booking instances */
    private stdClass $course;

    /** @var int[] two entities (places) */
    private array $entityids = [];

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        if (!class_exists(entitiesrelation_handler::class)) {
            $this->markTestSkipped('local_entities is not installed.');
        }
        $this->setAdminUser();
        set_config('duplicationrestorebookings', 1, 'booking');
        set_config('duplicationrestoreentities', 1, 'booking');

        $this->course = $this->getDataGenerator()->create_course();
        /** @var \local_entities_generator $entitiesgenerator */
        $entitiesgenerator = $this->getDataGenerator()->get_plugin_generator('local_entities');
        foreach (['Room A', 'Room B'] as $name) {
            $this->entityids[] = $entitiesgenerator->create_entities([
                'name' => $name,
                'shortname' => strtolower(str_replace(' ', '', $name)),
            ]);
        }
    }

    /**
     * Creates a booking instance with one option. Its dates take place in Room A, Room B, Room A, ...
     *
     * @param int $numberofdates
     * @return stdClass the booking instance
     */
    private function create_booking_with_dates(int $numberofdates): stdClass {
        global $DB;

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
        $option = $plugingenerator->create_option($record);

        $handler = new entitiesrelation_handler('mod_booking', 'optiondate');
        $dates = $DB->get_records('booking_optiondates', ['optionid' => $option->id], 'coursestarttime');
        $i = 0;
        foreach ($dates as $date) {
            $handler->save_entity_relation($date->id, $this->entityids[$i % 2]);
            $i++;
        }
        $this->assertSame($numberofdates, count($this->places_of_dates((int)$booking->id)));
        return $booking;
    }

    /**
     * The entity ids of the dates of a booking instance, sorted by date.
     *
     * @param int $bookingid
     * @return int[]
     */
    private function places_of_dates(int $bookingid): array {
        global $DB;

        $entityids = $DB->get_fieldset_sql(
            "SELECT er.entityid
               FROM {booking_optiondates} bod
               JOIN {local_entities_relations} er
                    ON er.instanceid = bod.id AND er.component = 'mod_booking' AND er.area = 'optiondate'
              WHERE bod.bookingid = :bookingid
           ORDER BY bod.coursestarttime, er.id",
            ['bookingid' => $bookingid]
        );
        return array_map('intval', $entityids);
    }

    /**
     * Backs up a booking instance like a duplication does.
     *
     * @param int $cmid
     * @return string the backup id, which is the name of the backup folder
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
     * Restores a backup into the course, like a duplication does, and returns the id of the new booking instance.
     *
     * @param string $backupid
     * @return int
     */
    private function restore_instance(string $backupid): int {
        global $DB, $USER;

        $bookingidsbefore = $DB->get_fieldset_select('booking', 'id', 'course = ?', [$this->course->id]);
        $rc = new restore_controller(
            $backupid,
            $this->course->id,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id,
            backup::TARGET_CURRENT_ADDING
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();
        cache_helper::purge_all();
        singleton_service::destroy_instance();

        $newbookingids = array_diff(
            $DB->get_fieldset_select('booking', 'id', 'course = ?', [$this->course->id]),
            $bookingidsbefore
        );
        $this->assertCount(1, $newbookingids);
        return (int)reset($newbookingids);
    }

    /**
     * The backup needs the same number of queries, no matter how many dates the booking instance has.
     */
    public function test_backup_queries_do_not_grow_with_the_number_of_dates(): void {
        global $CFG, $DB;

        $onedate = $this->create_booking_with_dates(1);
        $sixdates = $this->create_booking_with_dates(6);

        // A first backup fills the caches, so that both measured backups start the same way.
        fulldelete($CFG->tempdir . '/backup/' . $this->backup_instance((int)$onedate->cmid));

        $queries = [];
        foreach ([$onedate, $sixdates] as $booking) {
            $before = $DB->perf_get_queries();
            $backupid = $this->backup_instance((int)$booking->cmid);
            $queries[] = $DB->perf_get_queries() - $before;
            fulldelete($CFG->tempdir . '/backup/' . $backupid);
        }

        $this->assertSame($queries[0], $queries[1], 'One date: ' . $queries[0] . ' queries, six dates: ' . $queries[1]);
    }

    /**
     * The dates of a duplicated booking instance take place where the original dates take place.
     */
    public function test_duplicate_keeps_places_of_dates(): void {
        $booking = $this->create_booking_with_dates(3);
        $expected = [$this->entityids[0], $this->entityids[1], $this->entityids[0]];
        $this->assertSame($expected, $this->places_of_dates((int)$booking->id));

        $cm = get_fast_modinfo($this->course)->get_cm($booking->cmid);
        // Moodle 5.2 deprecated duplicate_module() (MDL-86858); 4.5-5.1 have no cmactions::duplicate() yet.
        $newcm = method_exists(\core_courseformat\local\cmactions::class, 'duplicate')
            ? \core_courseformat\formatactions::cm($this->course->id)->duplicate($cm->id)
            : duplicate_module($this->course, $cm);
        $this->assertNotNull($newcm);

        $this->assertSame($expected, $this->places_of_dates((int)$newcm->instance));
        // The original keeps its places.
        $this->assertSame($expected, $this->places_of_dates((int)$booking->id));
    }

    /**
     * A backup made before MUSI-953 has the entities inside each optiondate. Its dates keep their places.
     */
    public function test_restore_of_old_backup_layout_keeps_places_of_dates(): void {
        global $CFG;

        $booking = $this->create_booking_with_dates(3);
        $expected = [$this->entityids[0], $this->entityids[1], $this->entityids[0]];
        $backupid = $this->backup_instance((int)$booking->cmid);

        // Turn the backup into the old layout: move each entities relation into its optiondate.
        $xmlfile = $CFG->tempdir . '/backup/' . $backupid . '/activities/booking_' . $booking->cmid . '/booking.xml';
        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = false;
        $dom->load($xmlfile);
        $xpath = new DOMXPath($dom);
        $list = $xpath->query('/activity/booking/optiondatesentitiesrelations')->item(0);
        $relations = $list ? $xpath->query('optiondatesentitiesrelation', $list) : [];
        $this->assertCount(3, $relations);
        foreach ($relations as $relation) {
            $optiondateid = $xpath->query('instanceid', $relation)->item(0)->textContent;
            $optiondate = $xpath->query('/activity/booking/optiondates/optiondate[@id="' . $optiondateid . '"]')->item(0);
            $container = $dom->createElement('entitiesrelationsforoptiondates');
            $oldrelation = $dom->createElement('entitiesrelationforoptiondate');
            $oldrelation->setAttribute('id', $relation->getAttribute('id'));
            foreach ($relation->childNodes as $field) {
                $oldrelation->appendChild($field->cloneNode(true));
            }
            $container->appendChild($oldrelation);
            $optiondate->appendChild($container);
        }
        $list->parentNode->removeChild($list);
        $dom->save($xmlfile);

        $newbookingid = $this->restore_instance($backupid);

        $this->assertSame($expected, $this->places_of_dates($newbookingid));
    }
}
