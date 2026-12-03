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
 * Tests for teacher entries of a booking option whose user does not exist or is deleted.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use advanced_testcase;
use context_course;
use mod_booking\event\teacher_removed;
use mod_booking_generator;
use stdClass;

/**
 * A booking option with an orphaned teacher entry can be saved, and saving it removes the entry.
 *
 * @package mod_booking
 * @category test
 * @covers \mod_booking\teachers_handler::save_from_form
 * @covers \mod_booking\teachers_handler::subscribe_teacher_to_booking_option
 * @covers \mod_booking\teachers_handler::get_existing_userids
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class teachers_orphaned_test extends advanced_testcase {
    /** @var int the role of the site setting definedteacherrole */
    private int $teacherroleid;

    /** @var stdClass the course of the booking instance */
    private stdClass $course;

    /** @var stdClass the booking instance */
    private stdClass $booking;

    /** @var stdClass a teacher with a regular user account */
    private stdClass $teacher;

    /**
     * Tests set up.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        singleton_service::destroy_instance();
        $this->setAdminUser();

        // The setting that makes every teacher of an option get a role in the course of the booking instance.
        $this->teacherroleid = (int)$DB->get_field('role', 'id', ['shortname' => 'teacher'], MUST_EXIST);
        set_config('definedteacherrole', $this->teacherroleid, 'booking');

        $this->course = $this->getDataGenerator()->create_course();
        $bookingmanager = $this->getDataGenerator()->create_user();
        $this->booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Orphaned teachers booking',
            'eventtype' => 'Test event',
            'course' => $this->course->id,
            'bookingmanager' => $bookingmanager->username,
        ]);
        $this->teacher = $this->getDataGenerator()->create_user();
    }

    /**
     * Mandatory clean-up after each test.
     */
    protected function tearDown(): void {
        parent::tearDown();
        singleton_service::destroy_instance();
    }

    /**
     * Creates a booking option with one date and the regular teacher.
     *
     * @return stdClass the record, with id and cmid set for later updates
     */
    private function create_option(): stdClass {
        $record = new stdClass();
        $record->bookingid = $this->booking->id;
        $record->text = 'Option with an orphaned teacher';
        $record->teachersforoption = $this->teacher->username;
        $record->optiondateid_0 = "0";
        $record->daystonotify_0 = "0";
        $record->coursestarttime_0 = strtotime('now + 3 days');
        $record->courseendtime_0 = strtotime('now + 4 days');

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option($record);

        $record->id = $option->id;
        $record->cmid = singleton_service::get_instance_of_booking_option_settings($option->id)->cmid;
        return $record;
    }

    /**
     * Adds a teacher entry to the option whose user does not exist or is deleted, as the form would find it.
     *
     * The rows are written directly: the ways that lead to such entries (a restore from another site, users
     * deleted before the user_deleted observer existed) are not available to a test.
     *
     * @param stdClass $record the option
     * @param string $kind "missing" for an id without user record, "deleted" for a user marked as deleted
     * @return int the user id of the orphaned entry
     */
    private function add_orphaned_teacher(stdClass $record, string $kind): int {
        global $DB;

        if ($kind === 'deleted') {
            $userid = (int)$this->getDataGenerator()->create_user()->id;
            // Not delete_user(): its event makes the observer of mod_booking remove the entries.
            $DB->set_field('user', 'deleted', 1, ['id' => $userid]);
        } else {
            $userid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {user}') + 1000;
        }

        $DB->insert_record('booking_teachers', (object)[
            'bookingid' => $this->booking->id,
            'optionid' => $record->id,
            'userid' => $userid,
        ]);
        foreach ($DB->get_records('booking_optiondates', ['optionid' => $record->id]) as $optiondate) {
            $DB->insert_record('booking_optiondates_teachers', (object)[
                'optiondateid' => $optiondate->id,
                'userid' => $userid,
            ]);
        }

        // The teachers are part of the cached settings of the option.
        booking_option::purge_cache_for_option($record->id);
        singleton_service::destroy_booking_option_singleton($record->id);

        return $userid;
    }

    /**
     * The user ids stored as teachers of the option.
     *
     * @param int $optionid
     * @return int[]
     */
    private function get_teacherids(int $optionid): array {
        global $DB;
        $userids = $DB->get_fieldset_select('booking_teachers', 'userid', 'optionid = :optionid', ['optionid' => $optionid]);
        $userids = array_map('intval', $userids);
        sort($userids);
        return $userids;
    }

    /**
     * Data provider: the two kinds of orphaned teacher entries.
     *
     * @return array
     */
    public static function orphaned_teacher_provider(): array {
        return [
            'user does not exist' => ['missing'],
            'user is deleted' => ['deleted'],
        ];
    }

    /**
     * Saving the option form without changes works, although the form submits the orphaned teacher again.
     * The orphaned entry is removed, the regular teacher stays and has the defined role.
     *
     * @param string $kind
     * @dataProvider orphaned_teacher_provider
     */
    public function test_option_with_orphaned_teacher_can_be_saved(string $kind): void {
        global $DB;

        $record = $this->create_option();
        $orphanid = $this->add_orphaned_teacher($record, $kind);

        // The form loads the teachers of the option, the orphaned entry included.
        $settings = singleton_service::get_instance_of_booking_option_settings($record->id);
        $loadedteacherids = array_map('intval', array_keys($settings->teachers));
        $this->assertContains($orphanid, $loadedteacherids);

        $sink = $this->redirectEvents();
        $record->teachersforoption = $loadedteacherids;
        booking_option::update($record);
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame([(int)$this->teacher->id], $this->get_teacherids($record->id));
        $this->assertFalse($DB->record_exists('booking_optiondates_teachers', ['userid' => $orphanid]));
        $this->assertTrue($DB->record_exists('booking_optiondates_teachers', ['userid' => $this->teacher->id]));

        // The cleanup is no change of the teachers: nobody has to be informed about it.
        $this->assertEmpty(array_filter($events, fn($event) => $event instanceof teacher_removed));

        $coursecontext = context_course::instance($this->course->id);
        $this->assertTrue(user_has_role_assignment($this->teacher->id, $this->teacherroleid, $coursecontext->id));

        // The option is read without the orphaned entry afterwards.
        singleton_service::destroy_booking_option_singleton($record->id);
        $settings = singleton_service::get_instance_of_booking_option_settings($record->id);
        $this->assertSame([(int)$this->teacher->id], array_map('intval', array_keys($settings->teachers)));
    }

    /**
     * An orphaned entry is also removed when the form no longer submits it (it was removed from the field).
     *
     * @param string $kind
     * @dataProvider orphaned_teacher_provider
     */
    public function test_orphaned_teacher_removed_in_form_is_cleaned_up(string $kind): void {
        global $DB;

        $record = $this->create_option();
        $orphanid = $this->add_orphaned_teacher($record, $kind);

        $sink = $this->redirectEvents();
        $record->teachersforoption = [(int)$this->teacher->id];
        booking_option::update($record);
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame([(int)$this->teacher->id], $this->get_teacherids($record->id));
        $this->assertFalse($DB->record_exists('booking_optiondates_teachers', ['userid' => $orphanid]));
        $this->assertEmpty(array_filter($events, fn($event) => $event instanceof teacher_removed));
    }

    /**
     * A user that does not exist or is deleted is not subscribed as teacher: no exception, no entry.
     *
     * @param string $kind
     * @dataProvider orphaned_teacher_provider
     */
    public function test_subscribe_refuses_user_without_account(string $kind): void {
        global $DB;

        $record = $this->create_option();
        if ($kind === 'deleted') {
            $userid = (int)$this->getDataGenerator()->create_user()->id;
            $DB->set_field('user', 'deleted', 1, ['id' => $userid]);
        } else {
            $userid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {user}') + 1000;
        }

        $handler = new teachers_handler($record->id);
        $this->assertFalse($handler->subscribe_teacher_to_booking_option($userid, $record->id, $record->cmid));
        $this->assertSame([(int)$this->teacher->id], $this->get_teacherids($record->id));

        // A regular user is still subscribed and gets the defined role.
        $newteacher = $this->getDataGenerator()->create_user();
        $this->assertNotEmpty($handler->subscribe_teacher_to_booking_option($newteacher->id, $record->id, $record->cmid));
        $coursecontext = context_course::instance($this->course->id);
        $this->assertTrue(user_has_role_assignment($newteacher->id, $this->teacherroleid, $coursecontext->id));
    }

    /**
     * Only ids of existing users that are not deleted are returned.
     */
    public function test_get_existing_userids(): void {
        global $DB;

        $deleted = $this->getDataGenerator()->create_user();
        $DB->set_field('user', 'deleted', 1, ['id' => $deleted->id]);
        $missingid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {user}') + 1000;

        $userids = [$this->teacher->id, (string)$this->teacher->id, $deleted->id, $missingid, 0];
        $existing = teachers_handler::get_existing_userids($userids);
        $this->assertSame([(int)$this->teacher->id], $existing);
        $this->assertSame([], teachers_handler::get_existing_userids([]));
    }
}
