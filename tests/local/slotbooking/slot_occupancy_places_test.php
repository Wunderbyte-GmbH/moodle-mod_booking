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
 * The occupancy of a slot is the sum of the places held by the booking answers on it.
 *
 * A booking answer can hold a number of places other than one: the "enrol multiple users" bundle
 * starts the buyer with N places and hands them on, one per enrolled user. Counting answers
 * instead of places let a buyer with zero places keep a seat, and let a buyer with several
 * unassigned places hold only one.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\local\mobile\customformstore;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * PHPUnit tests for counting places instead of answers in the slot occupancy.
 *
 * @covers \mod_booking\local\slotbooking\slot_availability
 */
final class slot_occupancy_places_test extends booking_advanced_testcase {
    /** @var int start of the slot all tests book */
    private int $start = 0;

    /** @var int end of the slot all tests book */
    private int $end = 0;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->start = strtotime('2050-01-07 09:00:00 UTC');
        $this->end = $this->start + (60 * MINSECS);
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        enrollink::destroy_instances();
    }

    /**
     * Answers that hold one place each are counted exactly as before.
     *
     * @return void
     */
    public function test_answers_with_one_place_count_once_each(): void {
        [$optionid, $cmid, $users] = $this->create_slot_option(5, false, 2);

        foreach ($users as $user) {
            $this->book_slot($optionid, $cmid, $user);
        }

        $this->assertSame(2, $this->occupancy($optionid));
    }

    /**
     * An answer with zero places holds no seat on its slot, an answer with several holds several.
     *
     * @return void
     */
    public function test_occupancy_follows_the_places_of_the_answer(): void {
        global $DB;

        [$optionid, $cmid, $users] = $this->create_slot_option(5, false, 2);
        foreach ($users as $user) {
            $this->book_slot($optionid, $cmid, $user);
        }

        $DB->set_field('booking_answers', 'places', 0, ['optionid' => $optionid, 'userid' => $users[0]->id]);
        $DB->set_field('booking_answers', 'places', 3, ['optionid' => $optionid, 'userid' => $users[1]->id]);
        $this->reset_state($optionid);

        $this->assertSame(3, $this->occupancy($optionid));
    }

    /**
     * Places bought but not yet handed on reserve their seats: a buyer with two places fills a
     * slot with two seats, so nobody else can take one of them in the meantime.
     *
     * @return void
     */
    public function test_unassigned_places_reserve_their_seats(): void {
        [$optionid, $cmid, $users] = $this->create_slot_option(2, true, 2);
        [$buyer, $other] = $users;

        $this->buy_places($optionid, $cmid, $buyer, 2);

        $this->assertSame(2, $this->occupancy($optionid));
        $evaluation = slot_availability::evaluate_slot_for_user($optionid, $this->start, $this->end, (int)$other->id);
        $this->assertSame('full', $evaluation['status']);
    }

    /**
     * Handing the places of a bundle on keeps the sum on the slot: the buyer who takes no place
     * for themselves ends with zero, each enrolled user holds one.
     *
     * @return void
     */
    public function test_handing_places_on_keeps_the_sum_on_the_slot(): void {
        global $DB;

        [$optionid, $cmid, $users] = $this->create_slot_option(5, true, 3);
        [$buyer, $first, $second] = $users;

        $this->buy_places($optionid, $cmid, $buyer, 2);
        $this->assertSame(2, $this->occupancy($optionid));

        $erlid = $DB->get_field('booking_enrollink_bundles', 'erlid', ['optionid' => $optionid], MUST_EXIST);
        foreach ([$first, $second] as $user) {
            $this->reset_state($optionid);
            $this->setUser($user);
            $this->select_slot($optionid, (int)$user->id);
            $status = enrollink::get_instance($erlid)->enrol_user((int)$user->id);
            $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, $status);
        }
        $this->reset_state($optionid);

        $buyerplaces = $DB->get_field('booking_answers', 'places', ['optionid' => $optionid, 'userid' => $buyer->id]);
        $this->assertSame(0, (int)$buyerplaces);
        $this->assertSame(2, $this->occupancy($optionid));
    }

    /**
     * A slot with a single seat can be handed on: once the buyer holds zero places, the seat is
     * free for the user it was bought for.
     *
     * @return void
     */
    public function test_single_seat_is_free_once_the_buyer_holds_no_place(): void {
        global $DB;

        [$optionid, $cmid, $users] = $this->create_slot_option(1, false, 2);
        [$buyer, $other] = $users;

        $this->book_slot($optionid, $cmid, $buyer);
        $evaluation = slot_availability::evaluate_slot_for_user($optionid, $this->start, $this->end, (int)$other->id);
        $this->assertSame('full', $evaluation['status']);

        $DB->set_field('booking_answers', 'places', 0, ['optionid' => $optionid, 'userid' => $buyer->id]);
        $this->reset_state($optionid);

        $this->assertSame(0, $this->occupancy($optionid));
        $this->book_slot($optionid, $cmid, $other);
        $this->assertSame(1, $this->occupancy($optionid));
        $this->assertTrue($DB->record_exists('booking_answers', [
            'optionid' => $optionid,
            'userid' => $other->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
        ]));
    }

    /**
     * Number of seats taken on the slot of this test.
     *
     * @param int $optionid
     * @return int
     */
    private function occupancy(int $optionid): int {
        return slot_availability::count_bookings($optionid, $this->start, $this->end);
    }

    /**
     * Drop the request caches, so the next read sees the answers as they are in the database.
     *
     * @param int $optionid
     * @return void
     */
    private function reset_state(int $optionid): void {
        singleton_service::destroy_instance();
        enrollink::destroy_instances();
        slot_availability::clear_request_cache($optionid);
        booking_option::purge_cache_for_answers($optionid);
    }

    /**
     * Put the slot of this test into the selection of the user.
     *
     * @param int $optionid
     * @param int $userid
     * @return void
     */
    private function select_slot(int $optionid, int $userid): void {
        $store = new slotbookingstore($userid, $optionid);
        $store->set_slotbooking_data((object)[
            'slot_selection' => $this->start . ':' . $this->end,
            'slot_teacher_selection' => json_encode([]),
        ]);
    }

    /**
     * Book the slot of this test for the user with one place.
     *
     * @param int $optionid
     * @param int $cmid
     * @param \stdClass $user
     * @return void
     */
    private function book_slot(int $optionid, int $cmid, \stdClass $user): void {
        $this->setUser($user);
        $this->select_slot($optionid, (int)$user->id);
        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $this->assertTrue($option->user_submit_response($user, 0, 0, 0, MOD_BOOKING_VERIFIED));
        $this->reset_state($optionid);
    }

    /**
     * Book the slot of this test as a bundle of places the buyer does not use themselves.
     *
     * @param int $optionid
     * @param int $cmid
     * @param \stdClass $buyer
     * @param int $places
     * @return void
     */
    private function buy_places(int $optionid, int $cmid, \stdClass $buyer, int $places): void {
        $this->setUser($buyer);
        $customformstore = new customformstore((int)$buyer->id, $optionid);
        $customformstore->set_customform_data((object)[
            'id' => $optionid,
            'userid' => $buyer->id,
            'customform_enrolusersaction_1' => $places,
            'customform_enroluserwhobookedcheckbox_enrolusersaction_1' => 0,
        ]);
        $this->book_slot($optionid, $cmid, $buyer);
    }

    /**
     * Create a fixed slot booking option and the given number of students.
     *
     * @param int $seats participants per slot
     * @param bool $bundle whether the option sells several places per booking
     * @param int $students number of students to create
     * @return array [optionid, cmid, students]
     */
    private function create_slot_option(int $seats, bool $bundle, int $students): array {
        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);

        $users = [];
        for ($i = 0; $i < $students; $i++) {
            $user = self::getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
            $users[] = $user;
        }

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Occupancy places test option ' . uniqid('', true),
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => 'fixed',
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'slot_custom_max_duration' => 60 * MINSECS,
            'slot_custom_min_duration' => 60 * MINSECS,
            'slot_custom_max_days' => DAYSECS,
            'slot_custom_start_interval_minutes' => 30,
            'slot_opening_time' => '08:00',
            'slot_closing_time' => '18:00',
            'slot_valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'slot_valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'slot_max_participants_per_slot' => $seats,
            'slot_max_slots_per_user' => 1,
            'slot_booking_view_mode' => 'list',
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
            'slot_allow_self_rebooking' => 0,
            'slot_change_deadline_minutes' => '',
        ];
        if ($bundle) {
            $record['bo_cond_customform_restrict'] = 1;
            $record['bo_cond_customform_select_1_1'] = 'enrolusersaction';
            $record['bo_cond_customform_label_1_1'] = 'Number of users';
            $record['bo_cond_customform_value_1_1'] = 1;
        }
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }

        $option = $plugingenerator->create_option((object)$record);
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $cmid = (int)$settings->cmid;
        singleton_service::destroy_instance();

        return [(int)$option->id, $cmid, $users];
    }
}
