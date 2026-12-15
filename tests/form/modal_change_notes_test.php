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
 * Tests for the notes bulk modal of the bookings tracker.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\form\optiondates\modal_change_notes;
use mod_booking\local\bookingstracker\optiondate_level;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use moodle_exception;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("$CFG->dirroot/mod/booking/lib.php");

/**
 * The modal changes the notes of the checked booked users - in the option
 * scope (stored in booking_answers.notes) and per session in the optiondate
 * scope (stored in booking_optiondates_answers). Both are gated by
 * mod/booking:managebookedusers.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class modal_change_notes_test extends booking_advanced_testcase {
    /**
     * Option scope: checkedids are booking_answers ids; the notes of all
     * checked users are written to booking_answers.notes.
     *
     * @covers \mod_booking\form\optiondates\modal_change_notes::process_dynamic_submission
     */
    public function test_option_scope_sets_notes(): void {
        global $DB;

        $this->setAdminUser();
        [$settings, $answerids] = $this->create_booked_option_with_session();

        $this->submit_modal([
            'cmid' => (int)$settings->cmid,
            'optionid' => (int)$settings->id,
            'scope' => 'option',
            'checkedids' => implode(',', $answerids),
            'notes' => 'Bulk note from tracker',
        ]);

        foreach ($answerids as $answerid) {
            $this->assertEquals(
                'Bulk note from tracker',
                $DB->get_field('booking_answers', 'notes', ['id' => $answerid]),
                "The notes of answer $answerid must be updated."
            );
        }
    }

    /**
     * Optiondate scope: checkedids have the format optionid-optiondateid-userid;
     * the notes are stored per session in booking_optiondates_answers.
     *
     * @covers \mod_booking\form\optiondates\modal_change_notes::process_dynamic_submission
     */
    public function test_optiondate_scope_sets_notes_per_session(): void {
        global $DB;

        $this->setAdminUser();
        [$settings, , $optiondateid, $students] = $this->create_booked_option_with_session();

        $checkedids = [];
        foreach ($students as $student) {
            $checkedids[] = $settings->id . '-' . $optiondateid . '-' . $student->id;
        }

        $this->submit_modal([
            'cmid' => (int)$settings->cmid,
            'optionid' => (int)$settings->id,
            'optiondateid' => $optiondateid,
            'scope' => 'optiondate',
            'checkedids' => implode(',', $checkedids),
            'notes' => 'Session note from tracker',
        ]);

        foreach ($students as $student) {
            $record = $DB->get_record('booking_optiondates_answers', [
                'optionid' => $settings->id,
                'optiondateid' => $optiondateid,
                'userid' => $student->id,
            ]);
            $this->assertNotEmpty($record, "A session answer for user {$student->id} must exist.");
            $this->assertEquals('Session note from tracker', $record->notes);
        }
    }

    /**
     * Option scope, bulk action with "append": every user keeps the own note, the text is added below.
     * A user without a note gets just the text. Without "append", the notes are replaced.
     *
     * @covers \mod_booking\form\optiondates\modal_change_notes::process_dynamic_submission
     * @covers \mod_booking\booking_option::edit_notes
     * @covers \mod_booking\booking_option::append_note
     */
    public function test_option_scope_appends_notes(): void {
        global $DB;

        $this->setAdminUser();
        [$settings, $answerids] = $this->create_booked_option_with_session();
        $DB->set_field('booking_answers', 'notes', 'Individual note', ['id' => $answerids[0]]);

        $ajaxargs = [
            'cmid' => (int)$settings->cmid,
            'optionid' => (int)$settings->id,
            'scope' => 'option',
            'checkedids' => implode(',', $answerids),
            'notes' => 'Bulk addition',
            'appendnotes' => 1,
        ];
        $this->submit_modal($ajaxargs);

        $this->assertEquals(
            "Individual note\nBulk addition",
            $DB->get_field('booking_answers', 'notes', ['id' => $answerids[0]])
        );
        $this->assertEquals('Bulk addition', $DB->get_field('booking_answers', 'notes', ['id' => $answerids[1]]));

        // An empty text does not change anything when appending.
        $this->submit_modal(array_merge($ajaxargs, ['notes' => '']));
        $this->assertEquals(
            "Individual note\nBulk addition",
            $DB->get_field('booking_answers', 'notes', ['id' => $answerids[0]])
        );

        // Without "append", the notes of all selected users are replaced.
        $this->submit_modal(array_merge($ajaxargs, ['notes' => 'Replaced', 'appendnotes' => 0]));
        foreach ($answerids as $answerid) {
            $this->assertEquals('Replaced', $DB->get_field('booking_answers', 'notes', ['id' => $answerid]));
        }
    }

    /**
     * Optiondate scope, bulk action with "append": the notes of the session are kept, the text is added below.
     *
     * @covers \mod_booking\form\optiondates\modal_change_notes::process_dynamic_submission
     */
    public function test_optiondate_scope_appends_notes(): void {
        global $DB;

        $this->setAdminUser();
        [$settings, , $optiondateid, $students] = $this->create_booked_option_with_session();

        $checkedids = [];
        foreach ($students as $student) {
            $checkedids[] = $settings->id . '-' . $optiondateid . '-' . $student->id;
        }
        $ajaxargs = [
            'cmid' => (int)$settings->cmid,
            'optionid' => (int)$settings->id,
            'optiondateid' => $optiondateid,
            'scope' => 'optiondate',
        ];

        // Only the first student has a note for the session.
        $this->submit_modal(array_merge($ajaxargs, ['checkedids' => $checkedids[0], 'notes' => 'Individual note']));

        $this->submit_modal(array_merge($ajaxargs, [
            'checkedids' => implode(',', $checkedids),
            'notes' => 'Bulk addition',
            'appendnotes' => 1,
        ]));

        $conditions = ['optionid' => $settings->id, 'optiondateid' => $optiondateid];
        $this->assertEquals(
            "Individual note\nBulk addition",
            $DB->get_field('booking_optiondates_answers', 'notes', $conditions + ['userid' => $students[0]->id])
        );
        $this->assertEquals(
            'Bulk addition',
            $DB->get_field('booking_optiondates_answers', 'notes', $conditions + ['userid' => $students[1]->id])
        );
    }

    /**
     * A single selected row opens with its stored note, so the note is edited instead of rewritten.
     * With several selected rows, the field starts empty and "append" is offered.
     *
     * @covers \mod_booking\form\optiondates\modal_change_notes::set_data_for_dynamic_submission
     * @covers \mod_booking\form\optiondates\modal_change_notes::definition
     */
    public function test_single_selection_is_prefilled(): void {
        global $DB;

        $this->setAdminUser();
        [$settings, $answerids] = $this->create_booked_option_with_session();
        $DB->set_field('booking_answers', 'notes', 'Individual note', ['id' => $answerids[0]]);

        $ajaxargs = [
            'cmid' => (int)$settings->cmid,
            'optionid' => (int)$settings->id,
            'scope' => 'option',
        ];

        $form = new modal_change_notes(null, null, 'post', '', [], true, $ajaxargs + ['checkedids' => (string) $answerids[0]]);
        $form->set_data_for_dynamic_submission();
        $html = $form->render();
        $this->assertStringContainsString('Individual note', $html);
        $this->assertStringNotContainsString('appendnotes', $html);

        $form = new modal_change_notes(null, null, 'post', '', [], true, $ajaxargs + ['checkedids' => implode(',', $answerids)]);
        $form->set_data_for_dynamic_submission();
        $html = $form->render();
        $this->assertStringNotContainsString('Individual note', $html);
        $this->assertStringContainsString('appendnotes', $html);
    }

    /**
     * The modal is gated by managebookedusers: non-editing teachers (read-only
     * in the tracker) are rejected on construction already.
     *
     * @covers \mod_booking\form\optiondates\modal_change_notes::check_access_for_dynamic_submission
     */
    public function test_check_access_requires_managebookedusers(): void {
        $this->setAdminUser();
        [$settings, $answerids, , , $course] = $this->create_booked_option_with_session();

        $courseteacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($courseteacher->id, $course->id, 'teacher');
        $this->setUser($courseteacher);

        $this->expectException(moodle_exception::class);
        $this->submit_modal([
            'cmid' => (int)$settings->cmid,
            'optionid' => (int)$settings->id,
            'scope' => 'option',
            'checkedids' => implode(',', $answerids),
            'notes' => 'Should not be saved',
        ]);
    }

    /**
     * Without the level of a date in the Bookings tracker (site setting), the notes of a single date
     * cannot be changed - not even with a hand-made request. The option scope keeps working.
     *
     * @covers \mod_booking\form\optiondates\modal_change_notes::check_access_for_dynamic_submission
     */
    public function test_optiondate_scope_is_rejected_without_the_optiondate_level(): void {
        global $DB;

        $this->setAdminUser();
        [$settings, $answerids, $optiondateid, $students] = $this->create_booked_option_with_session();
        set_config(optiondate_level::SETTING, 1, 'booking');

        // Option scope: still allowed.
        $this->submit_modal([
            'cmid' => (int)$settings->cmid,
            'optionid' => (int)$settings->id,
            'scope' => 'option',
            'checkedids' => implode(',', $answerids),
            'notes' => 'Should not be saved',
        ]);

        // Optiondate scope: rejected, nothing is stored for the date.
        try {
            $this->submit_modal([
                'cmid' => (int)$settings->cmid,
                'optionid' => (int)$settings->id,
                'optiondateid' => $optiondateid,
                'scope' => 'optiondate',
                'checkedids' => $settings->id . '-' . $optiondateid . '-' . $students[0]->id,
                'notes' => 'Should not be saved',
            ]);
            $this->fail('The optiondate scope must be rejected while the level of a date is switched off.');
        } catch (moodle_exception $e) {
            $this->assertSame('bookingstrackeroptiondateleveldisabled', $e->errorcode);
        }
        $this->assertFalse($DB->record_exists('booking_optiondates_answers', ['optiondateid' => $optiondateid]));
    }

    /**
     * Helper: submit the dynamic form with mocked ajax data.
     *
     * @param array $ajaxargs
     * @return void
     */
    private function submit_modal(array $ajaxargs): void {
        $submitdata = modal_change_notes::mock_ajax_submit($ajaxargs);
        $form = new modal_change_notes(null, null, 'post', '', [], true, $submitdata, true);
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
    }

    /**
     * Helper: booking option with one session (optiondate) and two booked students.
     *
     * @return array{0: \mod_booking\booking_option_settings, 1: int[], 2: int, 3: stdClass[], 4: stdClass}
     */
    private function create_booked_option_with_session(): array {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $bookingmanager = $this->getDataGenerator()->create_user();
        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Notes modal test booking',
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
            'course' => $course->id,
            'bookingmanager' => $bookingmanager->username,
        ]);

        $student1 = $this->getDataGenerator()->create_user();
        $student2 = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student1->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($student2->id, $course->id, 'student');

        $record = new stdClass();
        $record->importing = 1;
        $record->bookingid = $booking->id;
        $record->text = 'Option for notes modal';
        $record->useprice = 0;
        $record->maxanswers = 5;
        $record->optiondateid_1 = "0";
        $record->daystonotify_1 = "0";
        $record->coursestarttime_1 = strtotime('20 May 2050 15:00');
        $record->courseendtime_1 = strtotime('20 May 2050 16:00');

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option($record);

        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        booking_bookit::bookit('option', $settings->id, $student1->id);
        booking_bookit::bookit('option', $settings->id, $student1->id);
        booking_bookit::bookit('option', $settings->id, $student2->id);
        booking_bookit::bookit('option', $settings->id, $student2->id);

        $answerids = array_keys($DB->get_records('booking_answers', ['optionid' => $option->id], '', 'id'));
        $this->assertCount(2, $answerids, 'Precondition: both students must be booked.');

        $optiondateid = (int)$DB->get_field('booking_optiondates', 'id', ['optionid' => $option->id], MUST_EXIST);

        return [$settings, $answerids, $optiondateid, [$student1, $student2], $course];
    }
}
