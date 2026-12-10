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

namespace mod_booking;

use mod_booking\booking_rules\rules\templates\ruletemplate_slotmovedparticipant;
use mod_booking\booking_rules\rules\templates\ruletemplate_slotmovedteacher;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_dto;
use mod_booking\local\slotbooking\slot_mover;
use mod_booking\local\templaterule;
use mod_booking\tests\booking_advanced_testcase;
use stdClass;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Moving a slot sends mails only through booking rules; templates exist for participant and teachers (GH-1738).
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\local\slotbooking\slot_mover
 * @covers     \mod_booking\booking_rules\rules\templates\ruletemplate_slotmovedparticipant
 * @covers     \mod_booking\booking_rules\rules\templates\ruletemplate_slotmovedteacher
 * @covers     \mod_booking\placeholders\placeholders\slotmovereason
 */
final class rules_slot_moved_templates_test extends booking_advanced_testcase {
    /** @var stdClass participant */
    private stdClass $student;

    /** @var stdClass teacher of the option */
    private stdClass $teacher;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Without a booking rule, moving a slot sends no mail at all.
     *
     * @return void
     */
    public function test_move_without_rules_sends_no_mail(): void {
        [$optionid, $baid, $slots] = $this->book_slot();

        $mailsink = $this->redirectEmails();
        $messagesink = $this->redirectMessages();
        slot_mover::move($optionid, $baid, [$slots[1]['key']], 'Room not available');
        $this->runAdhocTasks();
        $this->assertSame(0, $mailsink->count(), 'No built-in mail on a slot move.');
        $this->assertSame(0, $messagesink->count(), 'No message without a rule.');
        $mailsink->close();
        $messagesink->close();
    }

    /**
     * Provider: template class and who has to get the mail.
     *
     * @return array
     */
    public static function template_provider(): array {
        return [
            'participant' => [ruletemplate_slotmovedparticipant::class, 'student'],
            'teacher' => [ruletemplate_slotmovedteacher::class, 'teacher'],
        ];
    }

    /**
     * A rule made from the template mails its recipient on a staff move, with old and new slot and the reason.
     *
     * @dataProvider template_provider
     * @param string $templateclass template class
     * @param string $recipient property name of the expected recipient
     * @return void
     */
    public function test_template_mails_the_recipient(string $templateclass, string $recipient): void {
        global $DB;

        set_config('bookingruletemplatesactive', 1, 'booking');
        $this->assertArrayHasKey(-$templateclass::$templateid, templaterule::get_template_rules());

        [$optionid, $baid, $slots] = $this->book_slot();

        // Save the template as a rule, like "use template" in the rules form.
        $template = templaterule::get_template_record_by_id(-$templateclass::$templateid);
        $rule = (object)[
            'rulename' => $template->rulename,
            'rulejson' => $template->rulejson,
            'eventname' => $template->eventname,
            'contextid' => 1,
            'useastemplate' => 0,
            'isactive' => 1,
        ];
        $DB->insert_record('booking_rules', $rule);
        booking_rules\rules_info::destroy_singletons();
        booking_rules\booking_rules::$rules = [];

        $messagesink = $this->redirectMessages();
        slot_mover::move($optionid, $baid, [$slots[1]['key']], 'Room not available');
        $this->expectOutputRegex('/mail successfully sent/');
        $this->runAdhocTasks('\mod_booking\task\send_mail_by_rule_adhoc');
        $messages = $messagesink->get_messages();
        $messagesink->close();

        $this->assertCount(1, $messages);
        $this->assertSame((int)$this->{$recipient}->id, (int)$messages[0]->useridto);
        $text = $messages[0]->fullmessagehtml . $messages[0]->fullmessage;
        $this->assertStringContainsString('Room not available', $text, 'The reason of the move.');
        $this->assertStringContainsString(
            $this->slot_text($slots[1]),
            $text,
            'The new slot.'
        );
        $this->assertStringContainsString($this->slot_text($slots[0]), $text, 'The old slot.');
    }

    /**
     * A slot option with a teacher and a participant holding the first slot.
     *
     * @return array{0:int, 1:int, 2:array} optionid, booking answer id, picker slots sorted by start
     */
    private function book_slot(): array {
        global $DB;

        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $this->student = $generator->create_user();
        $this->teacher = $generator->create_user();
        $generator->enrol_user($this->student->id, $course->id, 'student');
        $generator->enrol_user($this->teacher->id, $course->id, 'editingteacher');

        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = $generator->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $record = [
            'bookingid' => $booking->id,
            'text' => 'GH1738 slots',
            'course' => $course->id,
            'teachersforoption' => $this->teacher->username,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => 'fixed',
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'slot_opening_time' => '09:00',
            'slot_closing_time' => '12:00',
            'slot_valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'slot_valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'slot_max_participants_per_slot' => 3,
            'slot_max_slots_per_user' => 4,
            'slot_booking_view_mode' => 'list',
            'slot_allow_self_rebooking' => 1,
            'slot_change_deadline_minutes' => '',
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }
        $option = $plugingenerator->create_option((object)$record);
        $optionid = (int)$option->id;

        $slots = slot_dto::build_picker_slots($optionid, (int)$this->student->id);
        usort($slots, static fn($a, $b) => (int)$a['start'] <=> (int)$b['start']);

        $range = ['start' => (int)$slots[0]['start'], 'end' => (int)$slots[0]['end']];
        $answer = (object)[
            'bookingid' => $booking->id,
            'optionid' => $optionid,
            'userid' => $this->student->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
            'places' => 1,
            'timecreated' => time(),
            'timemodified' => time(),
            'startdate' => $range['start'],
            'enddate' => $range['end'],
            'json' => '',
        ];
        slot_answer::set_slot_data($answer, [
            'slots' => [$range],
            'num_slots' => 1,
            'teachers_per_slot' => [$range + ['teachers' => []]],
            'teachers' => [],
        ]);
        $baid = (int)$DB->insert_record('booking_answers', $answer);
        booking_option::purge_cache_for_answers($optionid);
        singleton_service::destroy_instance();

        return [$optionid, $baid, $slots];
    }

    /**
     * The text of one slot as the slot placeholders render it.
     *
     * @param array $slot picker slot with start and end
     * @return string
     */
    private function slot_text(array $slot): string {
        return \mod_booking\option\dates_handler::prettify_optiondates_start_end(
            (int)$slot['start'],
            (int)$slot['end'],
            current_language()
        );
    }
}
