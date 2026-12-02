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
 * Tests for the setting that stops participants from shortening their own user-defined slot booking.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use cache;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_update_service;
use mod_booking\tests\booking_advanced_testcase;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Setting booking/slot_allow_shortening (Wunderbyte-GmbH/moodle-mod_booking#1712).
 *
 * @covers \mod_booking\local\slotbooking\slot_update_service::plan
 * @covers \mod_booking\local\slotbooking\slot_update_service::apply
 * @covers \mod_booking\local\slotbooking\slot_update_service::shortens_userdefined
 */
final class slot_update_shortening_test extends booking_advanced_testcase {
    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Default (setting on): a shorter range is planned without the shortening error, as before.
     *
     * @return void
     */
    public function test_default_allows_shortening(): void {
        [$optionid, $bookingid, $userid] = $this->create_userdefined_option();
        [$start, $end] = $this->ten_hours();
        $baid = $this->book($optionid, $bookingid, $userid, $start, $end);
        $this->setUser($userid);

        $plan = slot_update_service::plan($optionid, $baid, $userid, [$start . ':' . ($start + 2 * HOURSECS)]);
        $this->assertNotContains('slot_update_no_shorten', $plan['errors']);
    }

    /**
     * Setting off: shorter ranges are refused, moving and extending stay possible.
     *
     * @return void
     */
    public function test_setting_off_refuses_shorter_ranges_only(): void {
        [$optionid, $bookingid, $userid] = $this->create_userdefined_option();
        [$start, $end] = $this->ten_hours();
        $baid = $this->book($optionid, $bookingid, $userid, $start, $end);
        set_config('slot_allow_shortening', 0, 'booking');
        $this->setUser($userid);

        // 10 h -> 2 h.
        $plan = slot_update_service::plan($optionid, $baid, $userid, [$start . ':' . ($start + 2 * HOURSECS)]);
        $this->assertContains('slot_update_no_shorten', $plan['errors']);

        // Later start, same end: also shorter.
        $plan = slot_update_service::plan($optionid, $baid, $userid, [($start + HOURSECS) . ':' . $end]);
        $this->assertContains('slot_update_no_shorten', $plan['errors']);

        // 10 h -> 11 h.
        $plan = slot_update_service::plan($optionid, $baid, $userid, [$start . ':' . ($end + HOURSECS)]);
        $this->assertSame([], $plan['errors']);

        // Same duration, one day later.
        $plan = slot_update_service::plan($optionid, $baid, $userid, [($start + DAYSECS) . ':' . ($end + DAYSECS)]);
        $this->assertSame([], $plan['errors']);

        // Cancelling the whole booking is not a shortening.
        $plan = slot_update_service::plan($optionid, $baid, $userid, []);
        $this->assertSame('cancel', $plan['route']);
        $this->assertNotContains('slot_update_no_shorten', $plan['errors']);
    }

    /**
     * Setting off: apply() refuses a shorter range and leaves the booking unchanged; an extension
     * is committed.
     *
     * @return void
     */
    public function test_setting_off_apply_refuses_and_keeps_booking(): void {
        global $DB;

        [$optionid, $bookingid, $userid] = $this->create_userdefined_option();
        [$start, $end] = $this->ten_hours();
        $baid = $this->book($optionid, $bookingid, $userid, $start, $end);
        set_config('slot_allow_shortening', 0, 'booking');
        $this->setUser($userid);

        try {
            slot_update_service::apply($optionid, $baid, $userid, [$start . ':' . ($start + 2 * HOURSECS)]);
            $this->fail('Shortening must be refused.');
        } catch (moodle_exception $e) {
            $this->assertSame('slot_update_no_shorten', $e->errorcode);
        }
        $slots = slot_answer::get_slot_data($DB->get_record('booking_answers', ['id' => $baid], '*', MUST_EXIST))['slots'];
        $this->assertSame([$start, $end], [(int)$slots[0]['start'], (int)$slots[0]['end']]);

        slot_update_service::apply($optionid, $baid, $userid, [$start . ':' . ($end + HOURSECS)]);
        $slots = slot_answer::get_slot_data($DB->get_record('booking_answers', ['id' => $baid], '*', MUST_EXIST))['slots'];
        $this->assertSame([$start, $end + HOURSECS], [(int)$slots[0]['start'], (int)$slots[0]['end']]);
    }

    /**
     * Setting off: a manager update may still shorten the booking.
     *
     * @return void
     */
    public function test_setting_off_does_not_restrict_managers(): void {
        [$optionid, $bookingid, $userid] = $this->create_userdefined_option();
        [$start, $end] = $this->ten_hours();
        $baid = $this->book($optionid, $bookingid, $userid, $start, $end);
        set_config('slot_allow_shortening', 0, 'booking');
        $this->setAdminUser();

        $plan = slot_update_service::plan($optionid, $baid, $userid, [$start . ':' . ($start + 2 * HOURSECS)], 'manager');
        $this->assertNotContains('slot_update_no_shorten', $plan['errors']);
    }

    /**
     * A booking of ten hours on a free day inside the validity of the fixture option.
     *
     * @return array{0:int,1:int} [start, end]
     */
    private function ten_hours(): array {
        $start = strtotime('2050-01-12 08:00:00 UTC');
        return [$start, $start + 10 * HOURSECS];
    }

    /**
     * Book one user-defined slot for the user (one BOOKED answer).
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
        return (int) $DB->insert_record('booking_answers', $answer);
    }

    /**
     * Create a self-rebookable user-defined slot option, open around the clock, 1 hour to 7 days.
     *
     * @return array{0:int,1:int,2:int} [optionid, bookingid, studentid]
     */
    private function create_userdefined_option(): array {
        global $DB;

        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $student = self::getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Car ' . uniqid('', true),
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => 'userdefined',
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'slot_custom_max_duration' => 7 * DAYSECS,
            'slot_custom_min_duration' => HOURSECS,
            'slot_custom_max_days' => 7 * DAYSECS,
            'slot_custom_start_interval_minutes' => 30,
            'slot_opening_time' => '00:00',
            'slot_closing_time' => '24:00',
            'slot_valid_from' => strtotime('2050-01-01 00:00:00 UTC'),
            'slot_valid_until' => strtotime('2050-02-28 23:59:59 UTC'),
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

        // Releasing a booking needs an instance that allows cancelling (see slot_update_service_test).
        $DB->set_field('booking', 'cancancelbook', 1, ['id' => $bookingid]);
        cache::make('mod_booking', 'cachedbookinginstances')->delete((int) $settings->cmid);
        singleton_service::destroy_instance();

        return [$optionid, $bookingid, (int) $student->id];
    }
}
