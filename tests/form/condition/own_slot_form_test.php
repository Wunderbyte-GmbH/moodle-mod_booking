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
 * Tests for editing an own user-defined slot booking from the day timeline.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use cache;
use mod_booking\form\condition\own_slot_form;
use mod_booking\form\condition\slotbooking_form;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\tests\booking_advanced_testcase;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Own booking dialog of the user-defined slot calendar.
 *
 * @covers \mod_booking\form\condition\own_slot_form
 * @covers \mod_booking\form\condition\slotbooking_form::validate_userdefined_range
 */
final class own_slot_form_test extends booking_advanced_testcase {
    /** @var \DateTimeZone */
    private \DateTimeZone $tz;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');
        $this->tz = new \DateTimeZone('Europe/Vienna');
    }

    /**
     * The own booked range in the day data carries the slot key, the answer and what the user may
     * do with it; the booking of another user does not.
     *
     * @return void
     */
    public function test_own_range_carries_edit_actions(): void {
        [$optionid, $bookingid, $student, $other] = $this->create_option();
        $baid = $this->book($optionid, $bookingid, $student, $this->ts('2050-06-08 10:00'), $this->ts('2050-06-08 14:00'));
        $this->book($optionid, $bookingid, $other, $this->ts('2050-06-08 16:00'), $this->ts('2050-06-08 18:00'));
        $this->setUser($student);

        $method = new \ReflectionMethod(slotbooking_form::class, 'get_custom_open_days');
        $days = $method->invoke(null, $optionid, $student);
        $ranges = [];
        foreach ($days as $day) {
            if ((int)$day['start'] === $this->ts('2050-06-08 00:00')) {
                $ranges = $day['bookedranges'];
            }
        }
        $this->assertCount(2, $ranges);
        foreach ($ranges as $range) {
            if (!empty($range['mine'])) {
                $this->assertSame($this->ts('2050-06-08 10:00') . ':' . $this->ts('2050-06-08 14:00'), $range['slotkey']);
                $this->assertSame($baid, $range['baid']);
                $this->assertTrue($range['canedit']);
                $this->assertTrue($range['candelete']);
            } else {
                $this->assertArrayNotHasKey('slotkey', $range);
                $this->assertArrayNotHasKey('baid', $range);
            }
        }
    }

    /**
     * Extending and moving the own booking through the dialog commit the new range.
     *
     * @return void
     */
    public function test_extend_and_move(): void {
        global $DB;

        [$optionid, $bookingid, $student] = $this->create_option();
        $baid = $this->book($optionid, $bookingid, $student, $this->ts('2050-06-08 10:00'), $this->ts('2050-06-08 14:00'));
        $this->setUser($student);

        // Extend 4 h -> 6 h.
        $outcome = $this->submit(
            $optionid,
            $baid,
            $this->ts('2050-06-08 10:00') . ':' . $this->ts('2050-06-08 14:00'),
            '2050-06-08',
            '10:00',
            6 * HOURSECS
        );
        $this->assertSame('committed', $outcome['status']);
        $this->assertSame([$this->ts('2050-06-08 10:00'), $this->ts('2050-06-08 16:00')], $this->stored_slot($baid));

        // Move to the next day, same duration.
        $outcome = $this->submit(
            $optionid,
            $baid,
            $this->ts('2050-06-08 10:00') . ':' . $this->ts('2050-06-08 16:00'),
            '2050-06-09',
            '12:00',
            6 * HOURSECS
        );
        $this->assertSame('committed', $outcome['status']);
        $this->assertSame([$this->ts('2050-06-09 12:00'), $this->ts('2050-06-09 18:00')], $this->stored_slot($baid));
        $this->assertTrue($DB->record_exists('booking_answers', ['id' => $baid, 'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED]));
    }

    /**
     * An extension into the booking of another user is refused and the booking stays as it is.
     *
     * @return void
     */
    public function test_overlap_is_refused(): void {
        [$optionid, $bookingid, $student, $other] = $this->create_option();
        $baid = $this->book($optionid, $bookingid, $student, $this->ts('2050-06-08 10:00'), $this->ts('2050-06-08 14:00'));
        $this->book($optionid, $bookingid, $other, $this->ts('2050-06-08 15:00'), $this->ts('2050-06-08 17:00'));
        $this->setUser($student);

        $form = $this->form(
            $optionid,
            $baid,
            $this->ts('2050-06-08 10:00') . ':' . $this->ts('2050-06-08 14:00'),
            '2050-06-08',
            '10:00',
            6 * HOURSECS
        );
        $this->assertNull($form->get_data());
        $this->assertSame([$this->ts('2050-06-08 10:00'), $this->ts('2050-06-08 14:00')], $this->stored_slot($baid));
    }

    /**
     * Nobody can open the dialog for the booking of another user.
     *
     * @return void
     */
    public function test_booking_of_another_user_is_refused(): void {
        [$optionid, $bookingid, $student, $other] = $this->create_option();
        $baid = $this->book($optionid, $bookingid, $student, $this->ts('2050-06-08 10:00'), $this->ts('2050-06-08 14:00'));
        $this->setUser($other);

        // The dynamic form checks access when it is built for a submission.
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('slot_rebook_not_allowed', 'mod_booking'));
        $this->form(
            $optionid,
            $baid,
            $this->ts('2050-06-08 10:00') . ':' . $this->ts('2050-06-08 14:00'),
            '2050-06-08',
            '10:00',
            6 * HOURSECS
        );
    }

    /**
     * The shape check of a user-defined range: offered duration, aligned start, inside the openings.
     *
     * @return void
     */
    public function test_validate_userdefined_range(): void {
        [$optionid] = $this->create_option();
        $start = $this->ts('2050-06-08 10:00');

        $this->assertSame('', slotbooking_form::validate_userdefined_range($optionid, $start, 4 * HOURSECS));
        $this->assertSame('', slotbooking_form::validate_userdefined_range($optionid, $this->ts('2050-06-08 22:00'), DAYSECS));
        $this->assertSame('slot_error_selection_required', slotbooking_form::validate_userdefined_range($optionid, $start, 123));
        // No start chosen (the day timeline preselects none).
        $this->assertSame('slot_error_start_required', slotbooking_form::validate_userdefined_range($optionid, 0, 4 * HOURSECS));
        $this->assertSame(
            'slot_error_selected_unavailable',
            slotbooking_form::validate_userdefined_range($optionid, $start + 10 * MINSECS, 4 * HOURSECS)
        );
        $this->assertSame(
            'slot_error_selected_unavailable',
            slotbooking_form::validate_userdefined_range($optionid, $this->ts('2050-06-30 10:00'), 4 * HOURSECS)
        );
    }

    /**
     * Build the dialog form as the page submits it.
     *
     * @param int $optionid
     * @param int $baid
     * @param string $slotkey
     * @param string $date Y-m-d
     * @param string $time H:i
     * @param int $duration seconds
     * @return own_slot_form
     */
    private function form(int $optionid, int $baid, string $slotkey, string $date, string $time, int $duration): own_slot_form {
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        $submitted = [
            'id' => $optionid,
            'baid' => $baid,
            'slotkey' => $slotkey,
            'slotlabel' => '',
            'slotdate' => ['day' => $day, 'month' => $month, 'year' => $year],
            'slottime' => $time,
            'slotduration' => $duration,
        ];
        return new own_slot_form(null, null, 'post', '', [], true, own_slot_form::mock_ajax_submit($submitted), true);
    }

    /**
     * Submit the dialog and commit the change.
     *
     * @param int $optionid
     * @param int $baid
     * @param string $slotkey
     * @param string $date Y-m-d
     * @param string $time H:i
     * @param int $duration seconds
     * @return array the outcome of process_dynamic_submission()
     */
    private function submit(int $optionid, int $baid, string $slotkey, string $date, string $time, int $duration): array {
        $form = $this->form($optionid, $baid, $slotkey, $date, $time, $duration);
        $this->assertNotNull($form->get_data(), 'The change passes validation.');
        return $form->process_dynamic_submission();
    }

    /**
     * The single stored slot of an answer.
     *
     * @param int $baid
     * @return array{0:int,1:int}
     */
    private function stored_slot(int $baid): array {
        global $DB;
        $slots = slot_answer::get_slot_data($DB->get_record('booking_answers', ['id' => $baid], '*', MUST_EXIST))['slots'];
        $this->assertCount(1, $slots);
        return [(int)$slots[0]['start'], (int)$slots[0]['end']];
    }

    /**
     * Timestamp of a local Vienna time.
     *
     * @param string $time Y-m-d H:i
     * @return int
     */
    private function ts(string $time): int {
        return (new \DateTimeImmutable($time, $this->tz))->getTimestamp();
    }

    /**
     * Book one slot for the user (one BOOKED answer).
     *
     * @param int $optionid
     * @param int $bookingid
     * @param int $userid
     * @param int $start
     * @param int $end
     * @return int baid
     */
    private function book(int $optionid, int $bookingid, int $userid, int $start, int $end): int {
        global $DB;
        $answer = (object) [
            'bookingid' => $bookingid,
            'optionid' => $optionid,
            'userid' => $userid,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
            'places' => 1,
            'timecreated' => time(),
            'timemodified' => time(),
            'startdate' => $start,
            'enddate' => $end,
            'json' => '',
        ];
        slot_answer::set_slot_data($answer, ['slots' => [['start' => $start, 'end' => $end]], 'teachers' => []]);
        $baid = (int) $DB->insert_record('booking_answers', $answer);
        cache::make('mod_booking', 'bookingoptionsanswers')->delete($optionid);
        singleton_service::destroy_instance();
        return $baid;
    }

    /**
     * A self-rebookable user-defined option, open around the clock, 1 hour to 2 days, one booking
     * at a time, and two enrolled students.
     *
     * @return array{0:int,1:int,2:int,3:int} [optionid, bookingid, studentid, otherstudentid]
     */
    private function create_option(): array {
        global $DB;

        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $student = self::getDataGenerator()->create_user();
        $other = self::getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($other->id, $course->id, 'student');

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Car ' . uniqid('', true),
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => 'userdefined',
            'slot_duration_minutes' => 48 * 60,
            'slot_interval_minutes' => 60,
            'slot_custom_max_duration' => 2 * DAYSECS,
            'slot_custom_min_duration' => HOURSECS,
            'slot_custom_max_days' => 2 * DAYSECS,
            'slot_custom_start_interval_minutes' => 30,
            'slot_opening_time' => '00:00',
            'slot_closing_time' => '24:00',
            'slot_valid_from' => $this->ts('2050-06-06 00:00'),
            'slot_valid_until' => $this->ts('2050-06-20 00:00'),
            'slot_max_participants_per_slot' => 1,
            'slot_max_slots_per_user' => 1,
            'slot_booking_view_mode' => 'list',
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
            'slot_allow_self_rebooking' => 1,
            'slot_change_deadline_minutes' => '',
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }

        $option = $plugingenerator->create_option((object) $record);
        $optionid = (int) $option->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $bookingid = (int) $settings->bookingid;

        // Releasing a slot needs an instance that allows cancelling (see slot_update_service_test).
        $DB->set_field('booking', 'cancancelbook', 1, ['id' => $bookingid]);
        cache::make('mod_booking', 'cachedbookinginstances')->delete((int) $settings->cmid);
        singleton_service::destroy_instance();

        return [$optionid, $bookingid, (int) $student->id, (int) $other->id];
    }
}
