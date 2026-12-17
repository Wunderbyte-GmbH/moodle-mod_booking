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
 * Tests the identifiers of duplicated booking options.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use xmldb_index;
use xmldb_table;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * The restore searches the identifier of every option it restores, so booking_options.identifier has an index.
 *
 * Without it, every search read the whole table, which made duplicating big booking instances slow, see MUSI-953.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \restore_booking_activity_structure_step::process_booking_option
 * @covers \mod_booking\booking_option::create_truly_unique_option_identifier
 *
 * @runTestsInSeparateProcesses
 */
final class duplicate_option_identifier_test extends booking_advanced_testcase {
    /**
     * The identifier of the booking options has an index (not unique).
     */
    public function test_identifier_has_index(): void {
        global $DB;

        $dbman = $DB->get_manager();
        $table = new xmldb_table('booking_options');
        $this->assertTrue($dbman->index_exists($table, new xmldb_index('identifier', XMLDB_INDEX_NOTUNIQUE, ['identifier'])));
    }

    /**
     * The options of a duplicated booking instance get new identifiers, different from each other and from the originals.
     */
    public function test_duplicate_gives_options_new_identifiers(): void {
        global $DB;

        $this->setAdminUser();
        set_config('duplicationrestorebookings', 1, 'booking');
        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Booking with identifiers',
            'course' => $course->id,
            'eventtype' => 'Test event',
        ]);
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        foreach (['Option 1', 'Option 2', 'Option 3'] as $text) {
            $plugingenerator->create_option((object)['bookingid' => $booking->id, 'text' => $text, 'importing' => 1]);
        }
        $originals = $DB->get_records_menu('booking_options', ['bookingid' => $booking->id], 'text', 'text, identifier');
        $this->assertCount(3, array_unique(array_filter($originals)));

        $cm = get_fast_modinfo($course)->get_cm($booking->cmid);
        // Moodle 5.2 deprecated duplicate_module() (MDL-86858); 4.5-5.1 have no cmactions::duplicate() yet.
        $newcm = method_exists(\core_courseformat\local\cmactions::class, 'duplicate')
            ? \core_courseformat\formatactions::cm($course->id)->duplicate($cm->id)
            : duplicate_module($course, $cm);
        $this->assertNotNull($newcm);

        $copies = $DB->get_records_menu('booking_options', ['bookingid' => $newcm->instance], 'text', 'text, identifier');
        $this->assertSame(array_keys($originals), array_keys($copies));
        $this->assertCount(3, array_unique(array_filter($copies)));
        $this->assertEmpty(array_intersect($originals, $copies));
        // Every identifier exists once on the site.
        foreach (array_merge(array_values($originals), array_values($copies)) as $identifier) {
            $this->assertSame(1, $DB->count_records('booking_options', ['identifier' => $identifier]));
        }
    }
}
