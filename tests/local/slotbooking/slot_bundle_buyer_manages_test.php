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
 * The buyer of a bundle whose places a booking form element handed on cancels and moves the slots for all users.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\fixtures\customformelement_fixture_users;
use mod_booking\local\credits\user_credits;
use mod_booking\local\customform\customformelements;
use mod_booking\local\mobile\customformstore;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\slotbooking\slot_mover;
use mod_booking\local\slotbooking\slot_update_service;
use mod_booking\tests\booking_advanced_testcase;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once(__DIR__ . '/../../fixtures/customformelement_fixture_users.php');

/**
 * PHPUnit tests for the buyer who manages the slots of the users of a bundle.
 *
 * @covers \mod_booking\enrollink
 * @covers \mod_booking\local\slotbooking\slot_mover
 * @covers \mod_booking\local\slotbooking\slot_update_service
 * @covers \mod_booking\booking_option
 */
final class slot_bundle_buyer_manages_test extends booking_advanced_testcase {
    /** @var string answer key of the fixture element in the options of these tests */
    private const IDENTIFIER = 'customform_fixturechildren_1';

    /** @var string[] keys of three slots after each other on the same day: A, B and C */
    private array $keys = [];

    /** @var \stdClass the course the option enrols its users in */
    private \stdClass $connectedcourse;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // The cascades run in an own transaction, which the reset by rollback would hide.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $start = strtotime('2050-01-07 09:00:00 UTC');
        foreach ([0, 1, 2] as $i) {
            $this->keys[] = ($start + $i * HOURSECS) . ':' . ($start + ($i + 1) * HOURSECS);
        }
        customformelements::reset();
        customformelements::register_for_testing(customformelement_fixture_users::class);
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        enrollink::destroy_instances();
        customformelements::reset();
    }

    /**
     * The buyer moves the slot: every user of the bundle moves with it and keeps the examiner.
     *
     * @return void
     */
    public function test_buyer_moves_the_slot_for_all_users(): void {
        $examiner = self::getDataGenerator()->create_user();
        [$optionid, $cmid, [$buyer, $first, $second]] = $this->create_slot_option(3, 3, [
            'slot_add_examiners' => 1,
            'slot_teacher_pool' => [(int)$examiner->id],
            'slot_teachers_required' => 1,
        ]);
        $this->buy_for($optionid, $cmid, $buyer, [$first, $second], [$this->keys[0]], [(int)$examiner->id]);

        $this->setUser($buyer);
        $buyeranswer = $this->answer($optionid, $buyer);
        $result = slot_update_service::apply($optionid, (int)$buyeranswer->id, (int)$buyer->id, [$this->keys[2]]);
        $this->reset_state($optionid);

        $this->assertSame('direct', $result['mode']);
        foreach ([$buyer, $first, $second] as $user) {
            $answer = $this->answer($optionid, $user);
            $this->assertSame([$this->keys[2]], $this->slot_keys($answer));
            $this->assertSame([(int)$examiner->id], array_map('intval', slot_answer::get_slot_data($answer)['teachers']));
        }
        $this->assertSame(0, $this->occupancy($optionid, $this->keys[0]));
        $this->assertSame(2, $this->occupancy($optionid, $this->keys[2]));
    }

    /**
     * The target slot has a seat for one user of the bundle, not for both: the change is refused
     * with a message before anything is saved, and nobody moves.
     *
     * @return void
     */
    public function test_move_without_seats_for_all_users_moves_nobody(): void {
        [$optionid, $cmid, [$buyer, $first, $second, $stranger]] = $this->create_slot_option(2, 4);
        $this->buy_for($optionid, $cmid, $stranger, [$stranger], [$this->keys[2]]);
        $this->buy_for($optionid, $cmid, $buyer, [$first, $second], [$this->keys[0]]);

        $this->setUser($buyer);
        $baid = (int)$this->answer($optionid, $buyer)->id;
        $plan = slot_update_service::plan($optionid, $baid, (int)$buyer->id, [$this->keys[2]]);
        $this->assertContains('slot_update_unavailable', $plan['errors']);

        try {
            slot_update_service::apply($optionid, $baid, (int)$buyer->id, [$this->keys[2]]);
            $this->fail('The change must be refused.');
        } catch (moodle_exception $e) {
            $this->assertSame('slot_update_unavailable', $e->errorcode);
        }

        // Without the check before: the move of the second user fails, and the moves of the buyer
        // and of the first user are rolled back with it.
        try {
            slot_mover::move_self($optionid, $baid, [$this->keys[2]]);
            $this->fail('The move must fail.');
        } catch (moodle_exception $e) {
            $this->assertSame('slot_move_select', $e->errorcode);
        }
        $this->reset_state($optionid);

        foreach ([$buyer, $first, $second] as $user) {
            $this->assertSame([$this->keys[0]], $this->slot_keys($this->answer($optionid, $user)));
        }
        $this->assertSame(2, $this->occupancy($optionid, $this->keys[0]));
        $this->assertSame(1, $this->occupancy($optionid, $this->keys[2]));
    }

    /**
     * The buyer cancels one of two slots: it is cancelled for every user of the bundle, its seats
     * are free again, the other slot stays booked for all.
     *
     * @return void
     */
    public function test_buyer_cancels_one_slot_for_all_users(): void {
        [$optionid, $cmid, [$buyer, $first, $second]] = $this->create_slot_option(2, 3);
        $this->buy_for($optionid, $cmid, $buyer, [$first, $second], [$this->keys[0], $this->keys[1]]);

        $this->setUser($buyer);
        $result = slot_mover::release_self($optionid, (int)$this->answer($optionid, $buyer)->id, [$this->keys[0]]);
        $this->reset_state($optionid);

        $this->assertFalse($result['cancelled']);
        foreach ([$buyer, $first, $second] as $user) {
            $answer = $this->answer($optionid, $user);
            $this->assertSame((int)MOD_BOOKING_STATUSPARAM_BOOKED, (int)$answer->waitinglist);
            $this->assertSame([$this->keys[1]], $this->slot_keys($answer));
        }
        $this->assertSame(0, $this->occupancy($optionid, $this->keys[0]));
        $this->assertSame(2, $this->occupancy($optionid, $this->keys[1]));
    }

    /**
     * The buyer cancels the booking: the bookings of all users of the bundle are cancelled, they
     * are unenrolled from the course, and the seats are free again.
     *
     * @return void
     */
    public function test_buyer_cancels_the_booking_for_all_users(): void {
        [$optionid, $cmid, [$buyer, $first, $second]] = $this->create_slot_option(2, 3);
        $this->buy_for($optionid, $cmid, $buyer, [$first, $second], [$this->keys[0]]);

        $this->setUser($buyer);
        $this->assertFalse(
            enrollink::cancellation_blocked((int)$buyer->id, $optionid),
            'The buyer of a bundle whose places were handed on directly can cancel.'
        );
        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $option->user_delete_response((int)$buyer->id);
        $this->reset_state($optionid);

        foreach ([$buyer, $first, $second] as $user) {
            $this->assertFalse($this->is_booked($optionid, $user));
        }
        $this->assertFalse($this->is_enrolled($first));
        $this->assertFalse($this->is_enrolled($second));
        $this->assertSame(0, $this->occupancy($optionid, $this->keys[0]));
    }

    /**
     * The users of the bundle can neither cancel nor move their slots; the buyer can.
     *
     * @return void
     */
    public function test_users_cannot_cancel_or_move_their_slots(): void {
        [$optionid, $cmid, [$buyer, $first, $second]] = $this->create_slot_option(2, 3);
        $this->buy_for($optionid, $cmid, $buyer, [$first, $second], [$this->keys[0], $this->keys[1]]);

        $this->setUser($first);
        $this->assertTrue(enrollink::cancellation_blocked((int)$first->id, $optionid));
        $this->assertNull(slot_mover::get_self_rebookable_answer($optionid, (int)$first->id));
        $this->assertFalse(slot_mover::per_slot_release_available($optionid, (int)$first->id));
        $baid = (int)$this->answer($optionid, $first)->id;
        foreach (
            [
                fn() => slot_mover::release_self($optionid, $baid, [$this->keys[0]]),
                fn() => slot_mover::move_self($optionid, $baid, [$this->keys[2], $this->keys[1]]),
                fn() => slot_update_service::plan($optionid, $baid, (int)$first->id, [$this->keys[1]]),
            ] as $change
        ) {
            try {
                $change();
                $this->fail('A user of the bundle must not change the slots.');
            } catch (moodle_exception $e) {
                $this->assertSame('slot_rebook_not_allowed', $e->errorcode);
            }
        }
        $this->reset_state($optionid);
        $this->assertSame([$this->keys[0], $this->keys[1]], $this->slot_keys($this->answer($optionid, $first)));

        $this->setUser($buyer);
        $this->assertNotNull(slot_mover::get_self_rebookable_answer($optionid, (int)$buyer->id));
        $this->assertTrue(slot_mover::per_slot_release_available($optionid, (int)$buyer->id));
    }

    /**
     * Paid with credits (one slot = 2 credits on the answer of the buyer): the cancelled slot gives
     * its credits back to the buyer once, the users of the bundle get nothing.
     *
     * @return void
     */
    public function test_cancelled_slot_gives_the_credits_back_to_the_buyer(): void {
        global $DB;

        $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text',
            'shortname' => 'credit',
            'name' => 'Credit',
            'visible' => PROFILE_VISIBLE_NONE,
        ]);
        set_config('bookwithcreditsactive', 1, 'booking');
        set_config('bookwithcreditsprofilefield', 'credit', 'booking');

        [$optionid, $cmid, [$buyer, $first, $second]] = $this->create_slot_option(2, 3);
        $this->buy_for($optionid, $cmid, $buyer, [$first, $second], [$this->keys[0], $this->keys[1]]);
        // What a payment with credits writes on the answer of the buyer (see user_credits::add_payment_to_answer()).
        $buyeranswer = $this->answer($optionid, $buyer);
        $json = json_decode($buyeranswer->json);
        $json->paidwithcredits = 1;
        $json->creditsperslot = 2;
        $json->creditspaid = 4;
        $DB->set_field('booking_answers', 'json', json_encode($json), ['id' => $buyeranswer->id]);
        user_credits::set_user_credits((int)$buyer->id, 1);

        $this->setUser($buyer);
        slot_mover::release_self($optionid, (int)$buyeranswer->id, [$this->keys[0]]);

        $this->assertEquals(3, user_credits::get_user_credits((int)$buyer->id));
        $this->assertEquals(0, user_credits::get_user_credits((int)$first->id));
        $this->assertEquals(0, user_credits::get_user_credits((int)$second->id));
    }

    /**
     * The slots of the answer, as keys.
     *
     * @param \stdClass $answer
     * @return string[]
     */
    private function slot_keys(\stdClass $answer): array {
        return array_map(
            static fn(array $slot): string => $slot['start'] . ':' . $slot['end'],
            slot_answer::get_slot_data($answer)['slots'] ?? []
        );
    }

    /**
     * Whether the user is enrolled in the connected course.
     *
     * @param \stdClass $user
     * @return bool
     */
    private function is_enrolled(\stdClass $user): bool {
        return is_enrolled(\context_course::instance($this->connectedcourse->id), (int)$user->id);
    }

    /**
     * Whether the user holds an active booking of the option.
     *
     * @param int $optionid
     * @param \stdClass $user
     * @return bool
     */
    private function is_booked(int $optionid, \stdClass $user): bool {
        global $DB;

        return $DB->record_exists('booking_answers', [
            'optionid' => $optionid,
            'userid' => $user->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
        ]);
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
     * Number of seats taken on the given slot.
     *
     * @param int $optionid
     * @param string $key
     * @return int
     */
    private function occupancy(int $optionid, string $key): int {
        $this->reset_state($optionid);
        [$start, $end] = array_map('intval', explode(':', $key));
        return slot_availability::count_bookings($optionid, $start, $end);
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
     * The buyer books the given slots for the given users.
     *
     * @param int $optionid
     * @param int $cmid
     * @param \stdClass $buyer
     * @param \stdClass[] $users
     * @param string[] $keys slots
     * @param int[] $examiners examiners the buyer chooses for every slot
     * @return void
     */
    private function buy_for(
        int $optionid,
        int $cmid,
        \stdClass $buyer,
        array $users,
        array $keys,
        array $examiners = []
    ): void {
        $this->setUser($buyer);
        $customformstore = new customformstore((int)$buyer->id, $optionid);
        $customformstore->set_customform_data((object)[
            'id' => $optionid,
            'userid' => $buyer->id,
            self::IDENTIFIER => implode(',', array_map(fn($user) => (int)$user->id, $users)),
        ]);
        $teachers = [];
        foreach ($keys as $key) {
            if (!empty($examiners)) {
                $teachers[$key] = $examiners;
            }
        }
        $store = new slotbookingstore((int)$buyer->id, $optionid);
        $store->set_slotbooking_data((object)[
            'slot_selection' => implode(',', $keys),
            'slot_teacher_selection' => json_encode($teachers),
        ]);

        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $this->assertTrue($option->user_submit_response($buyer, 0, 0, 0, MOD_BOOKING_VERIFIED));
        $this->reset_state($optionid);
    }

    /**
     * Create a fixed slot booking option whose booking form names the users, with self-service
     * changes of the slots, and a connected course.
     *
     * @param int $seats participants per slot
     * @param int $students number of students to create
     * @param array $overrides settings of the option that differ from the defaults of this test
     * @return array [optionid, cmid, students]
     */
    private function create_slot_option(int $seats, int $students, array $overrides = []): array {
        $course = self::getDataGenerator()->create_course();
        $this->connectedcourse = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id, 'autoenrol' => 1, 'cancancelbook' => 1]);

        $users = [];
        for ($i = 0; $i < $students; $i++) {
            $user = self::getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
            $users[] = $user;
        }

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Bundle buyer slot test option ' . uniqid('', true),
            'chooseorcreatecourse' => 1,
            'courseid' => $this->connectedcourse->id,
            'enrolmentstatus' => 2,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => 'fixed',
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'slot_custom_max_duration' => 60 * MINSECS,
            'slot_custom_min_duration' => 60 * MINSECS,
            'slot_custom_max_days' => DAYSECS,
            'slot_custom_start_interval_minutes' => 60,
            'slot_opening_time' => '08:00',
            'slot_closing_time' => '18:00',
            'slot_valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'slot_valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'slot_max_participants_per_slot' => $seats,
            'slot_max_slots_per_user' => 2,
            'slot_booking_view_mode' => 'list',
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
            'slot_allow_self_rebooking' => 1,
            'slot_change_deadline_minutes' => '',
            'bo_cond_customform_restrict' => 1,
            'bo_cond_customform_select_1_1' => 'fixturechildren',
            'bo_cond_customform_label_1_1' => 'For whom',
            'bo_cond_customform_value_1_1' => '',
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }

        $option = $plugingenerator->create_option((object)array_merge($record, $overrides));
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $cmid = (int)$settings->cmid;
        singleton_service::destroy_instance();

        return [(int)$option->id, $cmid, $users];
    }
}
