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
 * The enrol link of the "enrol multiple users" form element on slot booking options.
 *
 * The buyer chooses the slot, the user who opens the link does not. The link therefore hands the
 * slots of the buyer on, together with one of the places the buyer holds on them.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\bo_availability\conditions\customform;
use mod_booking\local\mobile\customformstore;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * PHPUnit tests for enrol links on slot booking options.
 *
 * @covers \mod_booking\enrollink
 * @covers \mod_booking\local\slotbooking\slot_availability
 * @covers \mod_booking\local\mobile\customformstore
 */
final class slot_enrollink_test extends booking_advanced_testcase {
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
     * A slot with a single seat is handed on: the user who opens the link gets the slot and the
     * place of the buyer, and the seat stays taken for everybody else.
     *
     * @return void
     */
    public function test_link_books_the_user_on_a_slot_with_a_single_seat(): void {
        global $DB;

        [$optionid, $cmid, $users] = $this->create_slot_option(1, 3);
        [$buyer, $guest, $other] = $users;

        $erlid = $this->buy_places($optionid, $cmid, $buyer, 1);
        $this->assertSame(1, $this->occupancy($optionid));

        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, $this->open_link($optionid, $erlid, $guest));

        $guestanswer = $this->answer($optionid, $guest);
        $this->assertSame((int)MOD_BOOKING_STATUSPARAM_BOOKED, (int)$guestanswer->waitinglist);
        $this->assertSame(1, (int)$guestanswer->places);
        $this->assertSame(
            [['start' => $this->start, 'end' => $this->end]],
            slot_answer::get_slot_data($guestanswer)['slots']
        );
        $this->assertSame(0, (int)$this->answer($optionid, $buyer)->places);
        $this->assertSame(1, $this->occupancy($optionid));

        // The seat that was handed on is not free for anybody else.
        $evaluation = slot_availability::evaluate_slot_for_user($optionid, $this->start, $this->end, (int)$other->id);
        $this->assertSame('full', $evaluation['status']);
    }

    /**
     * Several places are handed on one by one, the sum on the slot stays the same, and the link
     * stops once the places are used up.
     *
     * @return void
     */
    public function test_link_hands_on_every_place_and_then_stops(): void {
        [$optionid, $cmid, $users] = $this->create_slot_option(2, 4);
        [$buyer, $first, $second, $third] = $users;

        $erlid = $this->buy_places($optionid, $cmid, $buyer, 2);
        $this->assertSame(2, $this->occupancy($optionid));

        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, $this->open_link($optionid, $erlid, $first));
        $this->assertSame(2, $this->occupancy($optionid));
        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, $this->open_link($optionid, $erlid, $second));
        $this->assertSame(2, $this->occupancy($optionid));
        $this->assertSame(0, (int)$this->answer($optionid, $buyer)->places);

        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_NO_MORE_SEATS, $this->open_link($optionid, $erlid, $third));
        $this->assert_not_booked($optionid, $third);
        $this->assertSame(2, $this->occupancy($optionid));
    }

    /**
     * A buyer who takes one of the places keeps it, the other one is handed on.
     *
     * @return void
     */
    public function test_buyer_keeps_the_place_taken_for_themselves(): void {
        [$optionid, $cmid, $users] = $this->create_slot_option(2, 3);
        [$buyer, $first, $second] = $users;

        $erlid = $this->buy_places($optionid, $cmid, $buyer, 2, true);

        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, $this->open_link($optionid, $erlid, $first));
        $this->assertSame(1, (int)$this->answer($optionid, $buyer)->places);
        $this->assertSame(2, $this->occupancy($optionid));

        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_NO_MORE_SEATS, $this->open_link($optionid, $erlid, $second));
        $this->assert_not_booked($optionid, $second);
    }

    /**
     * The examiners the buyer chose for the slot are handed on with it.
     *
     * @return void
     */
    public function test_link_hands_on_the_examiners_of_the_slot(): void {
        $examiner = self::getDataGenerator()->create_user();
        [$optionid, $cmid, $users] = $this->create_slot_option(2, 2, [
            'slot_add_examiners' => 1,
            'slot_teacher_pool' => [(int)$examiner->id],
            'slot_teachers_required' => 1,
        ]);
        [$buyer, $guest] = $users;

        $erlid = $this->buy_places($optionid, $cmid, $buyer, 1, false, [(int)$examiner->id]);
        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, $this->open_link($optionid, $erlid, $guest));

        $slotdata = slot_answer::get_slot_data($this->answer($optionid, $guest));
        $this->assertSame([(int)$examiner->id], array_map('intval', $slotdata['teachers']));
    }

    /**
     * All places of the bundle share the examiner of the buyer: the second guest gets the slot
     * with the same examiner, the first guest does not make the examiner busy for the second.
     *
     * @return void
     */
    public function test_every_place_of_the_bundle_keeps_the_examiner_of_the_slot(): void {
        $examiner = self::getDataGenerator()->create_user();
        [$optionid, $cmid, $users] = $this->create_slot_option(3, 3, [
            'slot_add_examiners' => 1,
            'slot_teacher_pool' => [(int)$examiner->id],
            'slot_teachers_required' => 1,
        ]);
        [$buyer, $first, $second] = $users;

        $erlid = $this->buy_places($optionid, $cmid, $buyer, 2, false, [(int)$examiner->id]);
        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, $this->open_link($optionid, $erlid, $first));
        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, $this->open_link($optionid, $erlid, $second));

        foreach ([$first, $second] as $guest) {
            $slotdata = slot_answer::get_slot_data($this->answer($optionid, $guest));
            $this->assertSame([(int)$examiner->id], array_map('intval', $slotdata['teachers']));
        }
        $this->assertSame(0, (int)$this->answer($optionid, $buyer)->places);
    }

    /**
     * The number of places is limited by the free seats of the selected slot, not only by the
     * places of the option.
     *
     * @return void
     */
    public function test_number_of_places_is_limited_by_the_free_seats_of_the_slot(): void {
        [$optionid, $cmid, $users] = $this->create_slot_option(2, 2);
        [$buyer, $other] = $users;

        // One of the two seats is taken by somebody else.
        $this->setUser($other);
        $this->select_slot($optionid, (int)$other->id);
        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $this->assertTrue($option->user_submit_response($other, 0, 0, 0, MOD_BOOKING_VERIFIED));
        $this->reset_state($optionid);

        $this->setUser($buyer);
        $this->select_slot($optionid, (int)$buyer->id);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $formelements = customform::return_formelements($settings);
        $store = new customformstore((int)$buyer->id, $optionid);
        $identifier = 'customform_enrolusersaction_1';

        $errors = $store->validation($formelements, ['id' => $optionid, $identifier => 2]);
        $this->assertArrayHasKey($identifier, $errors);

        $errors = $store->validation($formelements, ['id' => $optionid, $identifier => 1]);
        $this->assertArrayNotHasKey($identifier, $errors);
    }

    /**
     * A bundle that does not know the answer it was bought with cannot hand slots on. The user is
     * not booked, nothing is deducted and no slot selection is left behind.
     *
     * @return void
     */
    public function test_bundle_without_stored_answer_does_not_book(): void {
        global $DB;

        [$optionid, $cmid, $users] = $this->create_slot_option(2, 2);
        [$buyer, $guest] = $users;

        $erlid = $this->buy_places($optionid, $cmid, $buyer, 1);
        $DB->set_field('booking_enrollink_bundles', 'baid', 0, ['erlid' => $erlid]);

        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_BLOCKED_BY_CONDITION, $this->open_link($optionid, $erlid, $guest));
        $this->assert_not_booked($optionid, $guest);
        $this->assertSame(1, (int)$this->answer($optionid, $buyer)->places);
    }

    /**
     * When the slot of the buyer cannot be booked any more, here because its examiner became
     * unavailable after the purchase, the user is not booked, the place stays with the buyer and
     * no slot selection is left behind.
     *
     * @return void
     */
    public function test_slot_that_is_not_bookable_any_more_does_not_book(): void {
        global $DB;

        $examiner = self::getDataGenerator()->create_user();
        [$optionid, $cmid, $users] = $this->create_slot_option(2, 2, [
            'slot_add_examiners' => 1,
            'slot_teacher_pool' => [(int)$examiner->id],
            'slot_teachers_required' => 1,
        ]);
        [$buyer, $guest] = $users;

        $erlid = $this->buy_places($optionid, $cmid, $buyer, 1, false, [(int)$examiner->id]);
        $DB->insert_record('booking_teacher_unavailability', (object)[
            'optionid' => $optionid,
            'teacherid' => $examiner->id,
            'unavailable_from' => $this->start,
            'unavailable_until' => $this->end,
            'timecreated' => time(),
        ]);

        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_BLOCKED_BY_CONDITION, $this->open_link($optionid, $erlid, $guest));
        $this->assert_not_booked($optionid, $guest);
        $this->assertSame(1, (int)$this->answer($optionid, $buyer)->places);
        $this->assertSame(1, $this->occupancy($optionid));
    }

    /**
     * The user holds no booking for the option and no pending slot selection.
     *
     * @param int $optionid
     * @param \stdClass $user
     * @return void
     */
    private function assert_not_booked(int $optionid, \stdClass $user): void {
        global $DB;

        $this->assertFalse($DB->record_exists('booking_answers', ['optionid' => $optionid, 'userid' => $user->id]));
        $store = new slotbookingstore((int)$user->id, $optionid);
        $this->assertEmpty($store->get_selected_ranges($store->get_slotbooking_data()));
    }

    /**
     * The booking answer of the user for the option.
     *
     * @param int $optionid
     * @param \stdClass $user
     * @return \stdClass
     */
    private function answer(int $optionid, \stdClass $user): \stdClass {
        global $DB;

        return $DB->get_record('booking_answers', ['optionid' => $optionid, 'userid' => $user->id], '*', MUST_EXIST);
    }

    /**
     * Number of seats taken on the slot of this test.
     *
     * @param int $optionid
     * @return int
     */
    private function occupancy(int $optionid): int {
        $this->reset_state($optionid);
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
     * @param int[] $examiners
     * @return void
     */
    private function select_slot(int $optionid, int $userid, array $examiners = []): void {
        $key = $this->start . ':' . $this->end;
        $store = new slotbookingstore($userid, $optionid);
        $store->set_slotbooking_data((object)[
            'slot_selection' => $key,
            'slot_teacher_selection' => json_encode(empty($examiners) ? [] : [$key => $examiners]),
        ]);
    }

    /**
     * Book the slot of this test as a bundle of places and return the id of the enrol link.
     *
     * @param int $optionid
     * @param int $cmid
     * @param \stdClass $buyer
     * @param int $places
     * @param bool $forthemselves whether the buyer takes one of the places
     * @param int[] $examiners
     * @return string
     */
    private function buy_places(
        int $optionid,
        int $cmid,
        \stdClass $buyer,
        int $places,
        bool $forthemselves = false,
        array $examiners = []
    ): string {
        global $DB;

        $this->setUser($buyer);
        $customformstore = new customformstore((int)$buyer->id, $optionid);
        $customformstore->set_customform_data((object)[
            'id' => $optionid,
            'userid' => $buyer->id,
            'customform_enrolusersaction_1' => $places,
            'customform_enroluserwhobookedcheckbox_enrolusersaction_1' => (int)$forthemselves,
        ]);
        $this->select_slot($optionid, (int)$buyer->id, $examiners);
        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $this->assertTrue($option->user_submit_response($buyer, 0, 0, 0, MOD_BOOKING_VERIFIED));
        $this->reset_state($optionid);

        return $DB->get_field('booking_enrollink_bundles', 'erlid', ['optionid' => $optionid], MUST_EXIST);
    }

    /**
     * The user opens the enrol link, as enrollink.php does.
     *
     * @param int $optionid
     * @param string $erlid
     * @param \stdClass $user
     * @return int the status the link reports
     */
    private function open_link(int $optionid, string $erlid, \stdClass $user): int {
        $this->reset_state($optionid);
        $this->setUser($user);
        $status = enrollink::get_instance($erlid)->enrol_user((int)$user->id);
        $this->reset_state($optionid);
        return (int)$status;
    }

    /**
     * Create a fixed slot booking option that sells several places per booking.
     *
     * @param int $seats participants per slot
     * @param int $students number of students to create
     * @param array $overrides option-form field overrides
     * @return array [optionid, cmid, students]
     */
    private function create_slot_option(int $seats, int $students, array $overrides = []): array {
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

        $record = array_merge([
            'bookingid' => $booking->id,
            'text' => 'Enrol link slot test option ' . uniqid('', true),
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
            'bo_cond_customform_restrict' => 1,
            'bo_cond_customform_select_1_1' => 'enrolusersaction',
            'bo_cond_customform_label_1_1' => 'Number of users',
            'bo_cond_customform_value_1_1' => 1,
        ], $overrides);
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
