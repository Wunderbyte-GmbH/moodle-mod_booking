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
 * Credits and minimum notice of a slot booking that the buyer makes for several users.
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
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\slotbooking\slot_mover;
use mod_booking\local\slotbooking\slot_update_service;
use mod_booking\tests\booking_advanced_testcase;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');
require_once(__DIR__ . '/../../fixtures/customformelement_fixture_users.php');

/**
 * PHPUnit tests for credits and minimum notice of a bundle.
 *
 * @covers \mod_booking\local\credits\user_credits
 * @covers \mod_booking\local\slotbooking\slot_notice_policy
 */
final class slot_bundle_credits_notice_test extends booking_advanced_testcase {
    /** @var string answer key of the fixture element in the options of these tests */
    private const IDENTIFIER = 'customform_fixturechildren_1';

    /** @var \stdClass the course the option enrols its users in */
    private \stdClass $connectedcourse;

    /**
     * Setup: book with credits on, credits in the profile field "credit".
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // The users are booked in an own transaction, which the reset by rollback would hide.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text',
            'shortname' => 'credit',
            'name' => 'Credit',
            'visible' => PROFILE_VISIBLE_NONE,
        ]);
        set_config('bookwithcreditsactive', 1, 'booking');
        set_config('bookwithcreditsprofilefield', 'credit', 'booking');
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
     * Two slots for two users at 2 credits per slot cost 8 credits. A slot the buyer cancels gives
     * back its credits for both users, the cancelled booking all of them. Before the fix the
     * booking cost 4 credits, the credits of one place.
     *
     * @return void
     */
    public function test_credits_are_paid_per_slot_and_place(): void {
        [$optionid, $cmid, [$first, $second]] = $this->create_slot_option(2);
        $buyer = $this->create_user_with_credits(10);
        $poor = $this->create_user_with_credits(5);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $slots = [
            $this->slot_after($optionid, (int)$first->id, time() + 3 * DAYSECS),
            $this->slot_after($optionid, (int)$first->id, time() + 4 * DAYSECS),
        ];

        $this->fill_in($optionid, $poor, [$first, $second], $slots);
        $this->assertEquals(8, user_credits::get_required_credits($settings, (int)$poor->id));
        $this->assertNotNull(user_credits::get_not_enough_credits_message($settings, (int)$poor->id, 2));

        $this->fill_in($optionid, $buyer, [$first, $second], $slots);
        $this->assertEquals(8, user_credits::get_required_credits($settings, (int)$buyer->id));
        user_credits::confirm_payment((int)$buyer->id, $settings);
        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $this->assertTrue($option->user_submit_response($buyer, 0, 0, 0, MOD_BOOKING_VERIFIED));
        $this->reset_state($optionid);

        $buyeranswer = $this->answer($optionid, $buyer);
        $json = json_decode($buyeranswer->json);
        $this->assertEquals(4, $json->creditsperslot);
        $this->assertEquals(8, $json->creditspaid);
        $this->assertEquals(2, user_credits::get_user_credits((int)$buyer->id));
        foreach ([$first, $second] as $user) {
            $this->assertFalse(user_credits::answer_paid_with_credits($this->answer($optionid, $user)));
        }

        $this->setUser($buyer);
        slot_mover::release_self($optionid, (int)$buyeranswer->id, [$slots[0][0] . ':' . $slots[0][1]]);
        $this->assertEquals(6, user_credits::get_user_credits((int)$buyer->id));

        $this->reset_state($optionid);
        singleton_service::get_instance_of_booking_option($cmid, $optionid)->user_delete_response((int)$buyer->id);
        $this->assertEquals(10, user_credits::get_user_credits((int)$buyer->id));
        foreach ([$first, $second] as $user) {
            $this->assertEquals(0, user_credits::get_user_credits((int)$user->id));
        }
    }

    /**
     * The minimum notice applies to the buyer who books for the users: a slot inside the notice
     * cannot be booked for them and is no target of a move, a slot outside it is booked for all.
     *
     * @return void
     */
    public function test_minimum_notice_applies_to_the_buyer_of_the_bundle(): void {
        global $DB;

        [$optionid, $cmid, [$first, $second]] = $this->create_slot_option(0);
        $buyer = $this->create_user_with_credits(0);
        set_config('slot_booking_notice_minutes', 1440, 'booking');
        $near = $this->slot_after($optionid, (int)$first->id, time() + HOURSECS);
        $far = $this->slot_after($optionid, (int)$first->id, time() + 2 * DAYSECS);

        $this->fill_in($optionid, $buyer, [$first, $second], [$near]);
        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        try {
            $booked = $option->user_submit_response($buyer, 0, 0, 0, MOD_BOOKING_VERIFIED);
        } catch (moodle_exception $e) {
            $this->assertStringContainsString(format_time(DAYSECS), $e->getMessage());
            $booked = false;
        }
        $this->reset_state($optionid);
        $this->assertFalse((bool)$booked, 'A slot inside the notice must not be booked.');
        $this->assertSame(0, $DB->count_records('booking_answers', ['optionid' => $optionid]));

        $this->fill_in($optionid, $buyer, [$first, $second], [$far]);
        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $this->assertTrue($option->user_submit_response($buyer, 0, 0, 0, MOD_BOOKING_VERIFIED));
        $this->reset_state($optionid);
        foreach ([$first, $second] as $user) {
            $this->assertSame((int)MOD_BOOKING_STATUSPARAM_BOOKED, (int)$this->answer($optionid, $user)->waitinglist);
        }

        $this->setUser($buyer);
        $baid = (int)$this->answer($optionid, $buyer)->id;
        $plan = slot_update_service::plan($optionid, $baid, (int)$buyer->id, [$near[0] . ':' . $near[1]]);
        $this->assertContains('slot_update_unavailable', $plan['errors']);
    }

    /**
     * The buyer fills in the booking form for the users and selects the slots.
     *
     * @param int $optionid
     * @param \stdClass $buyer
     * @param \stdClass[] $users
     * @param array $slots each [start, end]
     * @return void
     */
    private function fill_in(int $optionid, \stdClass $buyer, array $users, array $slots): void {
        $this->setUser($buyer);
        (new customformstore((int)$buyer->id, $optionid))->set_customform_data((object)[
            'id' => $optionid,
            'userid' => $buyer->id,
            self::IDENTIFIER => implode(',', array_map(fn($user) => (int)$user->id, $users)),
        ]);
        (new slotbookingstore((int)$buyer->id, $optionid))->set_slotbooking_data((object)[
            'slot_selection' => implode(',', array_map(fn(array $slot): string => $slot[0] . ':' . $slot[1], $slots)),
            'slot_teacher_selection' => json_encode([]),
        ]);
        singleton_service::destroy_instance();
    }

    /**
     * The first open slot that starts at or after the given time.
     *
     * Read by the admin for another user, so no notice applies and the near slots are listed too.
     *
     * @param int $optionid
     * @param int $userid a user who is not the admin
     * @param int $after timestamp
     * @return int[] [start, end]
     */
    private function slot_after(int $optionid, int $userid, int $after): array {
        global $USER;

        $previous = $USER;
        $this->setAdminUser();
        foreach (slot_availability::get_slots_with_status($optionid, $userid) as $slot) {
            if ((int)$slot['start'] >= $after && $slot['status'] === 'open') {
                $this->setUser($previous);
                return [(int)$slot['start'], (int)$slot['end']];
            }
        }
        $this->fail('No open slot found after ' . userdate($after));
    }

    /**
     * A user with credits, enrolled in the course of the booking instance.
     *
     * @param int $credits
     * @return \stdClass
     */
    private function create_user_with_credits(int $credits): \stdClass {
        $user = $this->getDataGenerator()->create_user(['profile_field_credit' => (string)$credits]);
        $this->getDataGenerator()->enrol_user($user->id, $this->course->id, 'student');
        return $user;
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

    /** @var \stdClass the course of the booking instance */
    private \stdClass $course;

    /**
     * A fixed slot option with hourly slots all day, whose booking form names the users.
     *
     * @param int $credits credits per slot, 0 = no credits
     * @return array [optionid, cmid, two users]
     */
    private function create_slot_option(int $credits): array {
        $this->course = self::getDataGenerator()->create_course();
        $this->connectedcourse = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $this->course->id, 'autoenrol' => 1, 'cancancelbook' => 1]);

        $users = [];
        for ($i = 0; $i < 2; $i++) {
            $user = self::getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $this->course->id, 'student');
            $users[] = $user;
        }

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Bundle credits slot option ' . uniqid('', true),
            'chooseorcreatecourse' => 1,
            'courseid' => $this->connectedcourse->id,
            'enrolmentstatus' => 2,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'credits' => $credits,
            'slot_enabled' => 1,
            'slot_type' => 'fixed',
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'slot_custom_max_duration' => 2 * HOURSECS,
            'slot_custom_min_duration' => HOURSECS,
            'slot_custom_max_days' => DAYSECS,
            'slot_custom_start_interval_minutes' => 30,
            'slot_opening_time' => '00:00',
            'slot_closing_time' => '23:59',
            'slot_valid_from' => 0,
            'slot_valid_until' => 0,
            'slot_max_participants_per_slot' => 3,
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

        $option = $plugingenerator->create_option((object)$record);
        $cmid = (int)singleton_service::get_instance_of_booking_option_settings($option->id)->cmid;
        singleton_service::destroy_instance();

        return [(int)$option->id, $cmid, $users];
    }
}
