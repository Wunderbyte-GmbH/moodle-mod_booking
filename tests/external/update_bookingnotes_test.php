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
 * Tests for the update_bookingnotes external service.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\external\update_bookingnotes;
use mod_booking\output\report_edit_bookingnotes;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use stdClass;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * PHPUnit tests for the update_bookingnotes webservice, which is called by the inline
 * editor of the notes column on report.php (mod_booking/edit_note).
 *
 * @covers \mod_booking\external\update_bookingnotes
 */
final class update_bookingnotes_test extends booking_advanced_testcase {
    /**
     * Creates a course with a booking option and one booked student.
     *
     * @return array [$course, $answerid]
     */
    private function create_booked_answer(): array {
        global $DB;

        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $bookingmanager = $this->getDataGenerator()->create_user();

        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Notes webservice test booking',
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

        $record = new stdClass();
        $record->importing = 1;
        $record->bookingid = $booking->id;
        $record->text = 'Option for notes webservice';
        $record->useprice = 0;
        $record->maxanswers = 5;

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option($record);

        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        booking_bookit::bookit('option', $settings->id, $student->id);
        booking_bookit::bookit('option', $settings->id, $student->id);

        $answerid = (int)$DB->get_field('booking_answers', 'id', ['optionid' => $option->id], MUST_EXIST);

        return [$course, $answerid];
    }

    /**
     * A note is saved, changed and removed again. The answer of the webservice keeps the note editable,
     * as the inline editor renders it again with the template edit_bookingnotes.
     */
    public function test_note_is_saved_and_can_be_emptied(): void {
        global $DB;

        [, $answerid] = $this->create_booked_answer();

        $result = update_bookingnotes::execute($answerid, "First line\nSecond line");
        $result = \core_external\external_api::clean_returnvalue(update_bookingnotes::execute_returns(), $result);
        $this->assertTrue($result['status']);
        $this->assertTrue($result['editable']);
        $this->assertEquals("First line\nSecond line", $result['note']);
        $this->assertEquals("First line\nSecond line", $DB->get_field('booking_answers', 'notes', ['id' => $answerid]));

        $result = update_bookingnotes::execute($answerid, '');
        $result = \core_external\external_api::clean_returnvalue(update_bookingnotes::execute_returns(), $result);
        $this->assertTrue($result['status']);
        $this->assertTrue($result['editable']);
        $this->assertSame('', $result['note']);
        $this->assertEmpty($DB->get_field('booking_answers', 'notes', ['id' => $answerid]));
    }

    /**
     * Without the capability mod/booking:updatenotes nothing is saved.
     */
    public function test_note_is_not_saved_without_capability(): void {
        global $DB;

        [$course, $answerid] = $this->create_booked_answer();

        $otherstudent = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($otherstudent->id, $course->id, 'student');
        $this->setUser($otherstudent);

        $result = update_bookingnotes::execute($answerid, 'Not allowed');
        $this->assertFalse($result['status']);
        $this->assertNotEmpty($result['warnings']);
        $this->assertEmpty($DB->get_field('booking_answers', 'notes', ['id' => $answerid]));
    }

    /**
     * On report.php, a cell without a note is rendered with the inline editor and a placeholder to add a note.
     *
     * @covers \mod_booking\output\report_edit_bookingnotes
     */
    public function test_empty_note_is_rendered_editable(): void {
        global $PAGE;

        [, $answerid] = $this->create_booked_answer();

        $renderer = $PAGE->get_renderer('mod_booking');

        $html = $renderer->render(new report_edit_bookingnotes(['baid' => $answerid, 'note' => null, 'editable' => true]));
        $this->assertStringContainsString('data-inplaceeditable="1"', $html);
        $this->assertStringContainsString('data-baid="' . $answerid . '"', $html);
        $this->assertStringContainsString(get_string('addnote', 'mod_booking'), $html);
        // The editor only starts on a click if the note is not marked as being edited already.
        $this->assertStringNotContainsString('inplaceeditingon', $html);

        $html = $renderer->render(new report_edit_bookingnotes(['baid' => $answerid, 'note' => 'My note', 'editable' => true]));
        $this->assertStringContainsString('<span class="bookingnote">My note</span>', $html);
        $this->assertStringNotContainsString(get_string('addnote', 'mod_booking'), $html);
    }
}
