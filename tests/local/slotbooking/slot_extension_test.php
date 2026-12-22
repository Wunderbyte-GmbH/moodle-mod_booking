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

use cache;
use mod_booking\form\condition\extend_slot_form;
use mod_booking\form\condition\slotbooking_form;
use mod_booking\hook\booking_extension_review;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_change_policy;
use mod_booking\local\slotbooking\slot_extension;
use mod_booking\local\slotbooking\slot_update_service;
use mod_booking\tests\booking_advanced_testcase;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Extending an own user-defined slot booking, also while it is running.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\local\slotbooking\slot_extension
 * @covers     \mod_booking\local\slotbooking\slot_change_policy::extensions
 * @covers     \mod_booking\local\slotbooking\slot_change_policy::is_pure_extension
 * @covers     \mod_booking\local\slotbooking\slot_update_service::plan
 * @covers     \mod_booking\form\condition\extend_slot_form
 */
final class slot_extension_test extends booking_advanced_testcase {
    /** @var int Start of the running booking (half an hour boundary, two hours ago). */
    private int $start;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');
        $this->start = (int)(floor(time() / (30 * MINSECS)) * 30 * MINSECS) - 2 * HOURSECS;
    }

    /**
     * Pairs of same start and later end are extensions; a move or a shorter end is not.
     *
     * @return void
     */
    public function test_extensions(): void {
        $now = 1000;
        $this->assertSame(['100:2000' => '100:3000'], slot_change_policy::extensions(['100:2000'], ['100:3000'], $now));
        $this->assertTrue(slot_change_policy::is_pure_extension(['100:2000'], ['100:3000'], $now));
        $this->assertFalse(slot_change_policy::is_pure_extension(['100:2000'], ['200:3000'], $now), 'Moved start.');
        $this->assertFalse(slot_change_policy::is_pure_extension(['100:2000'], ['100:1500'], $now), 'Shorter.');
        $this->assertFalse(slot_change_policy::is_pure_extension(['100:900'], ['100:3000'], $now), 'Already ended.');
        $this->assertFalse(slot_change_policy::is_pure_extension(['100:2000'], ['100:2000'], $now), 'No change.');
    }

    /**
     * A running booking cannot be edited, but it can be extended up to the next booking.
     *
     * @return void
     */
    public function test_running_booking_is_extended(): void {
        [$optionid, $bookingid, $student, $other] = $this->create_option();
        $end = $this->start + 4 * HOURSECS;
        $baid = $this->book($optionid, $bookingid, $student, $this->start, $end);
        $nextstart = $end + 2 * HOURSECS;
        $this->book($optionid, $bookingid, $other, $nextstart, $nextstart + 2 * HOURSECS);
        $this->setUser($student);

        $own = $this->own_range($optionid, $student);
        $this->assertFalse($own['canedit'], 'A running booking cannot be moved.');
        $this->assertTrue($own['canextend']);

        $answer = $this->answer($baid);
        $ends = array_column(slot_extension::get_options($optionid, $answer, $this->start, $end), 'end');
        $this->assertSame($end + 30 * MINSECS, $ends[0], 'Steps of the option (30 minutes).');
        $this->assertSame($nextstart, end($ends), 'Up to the next booking, not into it.');

        $this->redirectHook(booking_extension_review::class, function (booking_extension_review $hook) {
            $hook->add_row('Extra cost', '+' . (($hook->newend - $hook->oldend) / HOURSECS) . ' EUR', true);
        });
        $data = slot_extension::export_for_template($optionid, $answer, $this->start, $end);
        $this->assertTrue($data['taken']);
        // An end at midnight is shown as "24:00" of the day before, so the expected text depends on when the test runs.
        $freeuntil = userdate($nextstart, get_string('strftimetime24', 'langconfig'));
        $freeuntil = $freeuntil === '00:00' ? '24:00' : $freeuntil;
        $this->assertSame($freeuntil, explode(',', $data['freeuntil'])[0]);
        $this->assertSame('+30 min', $data['choices'][0]['step']);
        $this->assertSame('+0.5 EUR', end($data['choices'][0]['rows'])['value']);

        $form = $this->form($optionid, $baid, $this->start . ':' . $end, $end + HOURSECS);
        $this->assertNotNull($form->get_data());
        $outcome = $form->process_dynamic_submission();
        $this->assertSame('committed', $outcome['status']);
        $this->assertSame([$this->start, $end + HOURSECS], $this->stored_slot($baid));
    }

    /**
     * Fine steps (here 30 minutes) only for the first two added hours, then full hours up to the maximum.
     *
     * @return void
     */
    public function test_fine_steps_then_full_hours(): void {
        [$optionid, $bookingid, $student] = $this->create_option();
        $end = $this->start + 4 * HOURSECS;
        $baid = $this->book($optionid, $bookingid, $student, $this->start, $end);
        $this->setUser($student);

        $added = array_column(slot_extension::get_options($optionid, $this->answer($baid), $this->start, $end), 'added');
        $this->assertSame([30, 60, 90, 120, 180, 240], array_map(static fn($a) => $a / MINSECS, array_slice($added, 0, 6)));
        foreach ($added as $seconds) {
            $this->assertTrue($seconds <= 2 * HOURSECS || $seconds % HOURSECS === 0);
        }
        $this->assertSame(44 * HOURSECS, end($added), 'Up to the longest duration (2 days).');
    }

    /**
     * An end that runs into another booking is refused; the booking stays.
     *
     * @return void
     */
    public function test_extension_into_another_booking_is_refused(): void {
        [$optionid, $bookingid, $student, $other] = $this->create_option();
        $end = $this->start + 4 * HOURSECS;
        $baid = $this->book($optionid, $bookingid, $student, $this->start, $end);
        $this->book($optionid, $bookingid, $other, $end + HOURSECS, $end + 3 * HOURSECS);
        $this->setUser($student);

        $form = $this->form($optionid, $baid, $this->start . ':' . $end, $end + 2 * HOURSECS);
        $this->assertNull($form->get_data());
        $this->assertSame([$this->start, $end], $this->stored_slot($baid));
    }

    /**
     * While running, the booking can neither be moved nor shortened, only extended.
     *
     * @return void
     */
    public function test_running_booking_cannot_be_moved_or_shortened(): void {
        [$optionid, $bookingid, $student] = $this->create_option();
        $end = $this->start + 4 * HOURSECS;
        $baid = $this->book($optionid, $bookingid, $student, $this->start, $end);
        $this->setUser($student);

        $plan = slot_update_service::plan($optionid, $baid, $student, [$this->start . ':' . ($end + HOURSECS)]);
        $this->assertSame([], $plan['errors']);

        foreach ([$this->start . ':' . ($end - HOURSECS), ($this->start + HOURSECS) . ':' . ($end + HOURSECS)] as $key) {
            try {
                slot_update_service::plan($optionid, $baid, $student, [$key]);
                $this->fail('A running booking must not change but by a later end: ' . $key);
            } catch (moodle_exception $e) {
                $this->assertSame('slot_rebook_not_allowed', $e->errorcode);
            }
        }
    }

    /**
     * The notice before a booking does not apply to an extension: the resource is already in use.
     *
     * @return void
     */
    public function test_notice_does_not_block_an_extension(): void {
        [$optionid, $bookingid, $student] = $this->create_option();
        set_config('slot_booking_notice_minutes', 24 * 60, 'booking');
        singleton_service::destroy_instance();
        $end = $this->start + 4 * HOURSECS;
        $baid = $this->book($optionid, $bookingid, $student, $this->start, $end);
        $this->setUser($student);

        $this->assertNotEmpty(slot_extension::get_options($optionid, $this->answer($baid), $this->start, $end));
    }

    /**
     * A booking that has ended cannot be extended.
     *
     * @return void
     */
    public function test_ended_booking_is_not_extended(): void {
        [$optionid, $bookingid, $student] = $this->create_option();
        $end = $this->start + HOURSECS;
        $baid = $this->book($optionid, $bookingid, $student, $this->start, $end);
        $this->setUser($student);

        $this->assertFalse(slot_extension::can_extend($optionid, $this->answer($baid), $end));
        $this->assertSame([], slot_extension::get_options($optionid, $this->answer($baid), $this->start, $end));
    }

    /**
     * The extension dialog as the page submits it.
     *
     * @param int $optionid
     * @param int $baid
     * @param string $slotkey
     * @param int $newend
     * @return extend_slot_form
     */
    private function form(int $optionid, int $baid, string $slotkey, int $newend): extend_slot_form {
        $submitted = ['id' => $optionid, 'baid' => $baid, 'slotkey' => $slotkey, 'newend' => $newend];
        return new extend_slot_form(null, null, 'post', '', [], true, extend_slot_form::mock_ajax_submit($submitted), true);
    }

    /**
     * The user's own range of today's day entry of the calendar.
     *
     * @param int $optionid
     * @param int $userid
     * @return array
     */
    private function own_range(int $optionid, int $userid): array {
        $method = new \ReflectionMethod(slotbooking_form::class, 'get_custom_open_days');
        foreach ($method->invoke(null, $optionid, $userid) as $day) {
            foreach ($day['bookedranges'] as $range) {
                if (!empty($range['mine'])) {
                    return $range;
                }
            }
        }
        $this->fail('The own booking is in the calendar.');
    }

    /**
     * The answer record.
     *
     * @param int $baid
     * @return \stdClass
     */
    private function answer(int $baid): \stdClass {
        global $DB;
        return $DB->get_record('booking_answers', ['id' => $baid], '*', MUST_EXIST);
    }

    /**
     * The single stored slot of an answer.
     *
     * @param int $baid
     * @return array{0:int,1:int}
     */
    private function stored_slot(int $baid): array {
        $slots = slot_answer::get_slot_data($this->answer($baid))['slots'];
        $this->assertCount(1, $slots);
        return [(int)$slots[0]['start'], (int)$slots[0]['end']];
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
     * A self-rebookable user-defined option, open around the clock, 1 hour to 2 days in steps of
     * 30 minutes, one booking at a time, and two enrolled students.
     *
     * @return array{0:int,1:int,2:int,3:int} [optionid, bookingid, studentid, otherstudentid]
     */
    private function create_option(): array {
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
            'slot_custom_duration_step_minutes' => 30,
            'slot_custom_max_duration' => 2 * DAYSECS,
            'slot_custom_min_duration' => HOURSECS,
            'slot_custom_max_days' => 2 * DAYSECS,
            'slot_custom_start_interval_minutes' => 30,
            'slot_opening_time' => '00:00',
            'slot_closing_time' => '24:00',
            'slot_valid_from' => $this->start - 2 * DAYSECS,
            'slot_valid_until' => $this->start + 14 * DAYSECS,
            'slot_max_participants_per_slot' => 1,
            'slot_max_slots_per_user' => 1,
            'slot_booking_view_mode' => 'calendar',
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
        singleton_service::destroy_instance();

        return [$optionid, (int) $settings->bookingid, (int) $student->id, (int) $other->id];
    }
}
