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
 * Tests which teachers of a booking option are restored from a backup.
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
use tool_mocktesttime\time_mock;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * A restored teacher always is a user of the site the backup is restored on.
 *
 * The user id stored in a backup is only meaningful on the site the backup was made on. On another site
 * it is the id of nobody or of somebody else, so a teacher is only restored there when the backup contains
 * the user and the restore could map it.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \restore_booking_activity_structure_step::process_booking_teacher
 * @covers \restore_booking_activity_structure_step::get_teacher_userid
 * @covers \backup_booking_activity_structure_step
 *
 * @runTestsInSeparateProcesses
 */
final class restore_teachers_test extends booking_advanced_testcase {
    /** @var stdClass the course that is backed up */
    private stdClass $source;

    /** @var stdClass the course the backup is restored into */
    private stdClass $target;

    /** @var stdClass the teacher of the option, not enrolled in any course */
    private stdClass $teacher;

    /** @var stdClass the booking option of the source course */
    private stdClass $option;

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        time_mock::set_mock_time(strtotime('now'));
        singleton_service::destroy_instance();
        $this->setAdminUser();

        set_config('duplicationrestoreteachers', 1, 'booking');

        $this->source = $this->getDataGenerator()->create_course();
        $this->target = $this->getDataGenerator()->create_course();
        $this->teacher = $this->getDataGenerator()->create_user();

        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Booking with teacher',
            'course' => $this->source->id,
            'eventtype' => 'Test event',
        ]);

        $record = new stdClass();
        $record->bookingid = $booking->id;
        $record->text = 'Option with teacher';
        $record->teachersforoption = $this->teacher->username;
        $record->importing = 1;

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $this->option = $plugingenerator->create_option($record);
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        singleton_service::destroy_instance();
    }

    /**
     * Backs up the source course, restores it into the target course and returns the teachers of the restored option.
     *
     * @param bool $othersite true to restore as if the backup came from another site: is_samesite() compares the
     *                        site identifier stored in the backup with the one of the restoring site
     * @param bool $withusers true to include the users in backup and restore
     * @return int[] the user ids stored as teachers of the restored option
     */
    private function backup_and_restore(bool $othersite, bool $withusers): array {
        global $DB, $USER;

        $bc = new backup_controller(
            backup::TYPE_1COURSE,
            $this->source->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_YES,
            backup::MODE_IMPORT,
            $USER->id
        );
        if ($withusers) {
            $bc->get_plan()->get_setting('users')->set_status(backup_setting::NOT_LOCKED);
            $bc->get_plan()->get_setting('users')->set_value(true);
            $bc->get_plan()->get_setting('anonymize')->set_value(false);
        }
        $bc->finish_ui();
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        if ($othersite) {
            set_config('siteidentifier', 'a-completely-different-site');
        }

        $rc = new restore_controller(
            $backupid,
            $this->target->id,
            backup::INTERACTIVE_YES,
            backup::MODE_IMPORT,
            $USER->id,
            backup::TARGET_CURRENT_ADDING
        );
        $this->assertSame(!$othersite, $rc->is_samesite());
        if ($withusers) {
            $rc->get_plan()->get_setting('users')->set_status(backup_setting::NOT_LOCKED);
            $rc->get_plan()->get_setting('users')->set_value(true);
        }
        $rc->finish_ui();
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        cache_helper::purge_all();
        singleton_service::destroy_instance();

        get_fast_modinfo($this->target->id, 0, true);
        $restored = get_fast_modinfo($this->target->id)->get_instances_of('booking');
        $this->assertCount(1, $restored);
        $restored = reset($restored);
        $optionid = $DB->get_field('booking_options', 'id', ['bookingid' => $restored->instance], MUST_EXIST);

        $userids = $DB->get_fieldset_select('booking_teachers', 'userid', 'optionid = :optionid', ['optionid' => $optionid]);
        return array_map('intval', $userids);
    }

    /**
     * Same site, backup without users (like duplicating the instance): the teacher is kept with the same id.
     */
    public function test_same_site_without_users_keeps_teacher(): void {
        $this->assertSame([(int)$this->teacher->id], $this->backup_and_restore(false, false));
    }

    /**
     * Same site, but the stored teacher is an entry without an existing user: it is not restored.
     */
    public function test_same_site_does_not_restore_teacher_without_user(): void {
        global $DB;

        $missingid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {user}') + 1000;
        $DB->set_field('booking_teachers', 'userid', $missingid, ['optionid' => $this->option->id]);

        $this->assertSame([], $this->backup_and_restore(false, false));
    }

    /**
     * Other site, backup without users: the stored id would be the id of nobody or of somebody else.
     * (In this test it is the id of the very same user, which a restore on another site can not know.)
     */
    public function test_other_site_without_users_does_not_restore_teacher(): void {
        $this->assertSame([], $this->backup_and_restore(true, false));
    }

    /**
     * Other site, backup with users: the teacher is part of the backup although the user is not enrolled in
     * the course, and the restore maps it to the user of the site (same username and e-mail).
     */
    public function test_other_site_with_users_restores_mapped_teacher(): void {
        $this->assertSame([(int)$this->teacher->id], $this->backup_and_restore(true, true));
    }
}
