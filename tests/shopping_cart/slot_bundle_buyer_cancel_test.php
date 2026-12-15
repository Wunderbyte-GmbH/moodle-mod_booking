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
 * The buyer of a paid bundle whose places a booking form element handed on cancels it through the cart.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use local_shopping_cart\shopping_cart;
use local_shopping_cart\shopping_cart_credits;
use mod_booking\fixtures\customformelement_fixture_users;
use mod_booking\local\customform\customformelements;
use mod_booking\local\mobile\customformstore;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\slotbooking\slot_update_service;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once(__DIR__ . '/../fixtures/customformelement_fixture_users.php');

/**
 * PHPUnit tests for the cancellation of a paid bundle by its buyer.
 *
 * @covers \mod_booking\booking_option
 * @covers \mod_booking\enrollink
 * @covers \mod_booking\local\slotbooking\slot_update_service
 */
final class slot_bundle_buyer_cancel_test extends booking_advanced_testcase {
    /** @var int price of one slot for one place */
    private const SLOTPRICE = 10;

    /** @var string answer key of the fixture element in the options of these tests */
    private const IDENTIFIER = 'customform_fixturechildren_1';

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
        $this->preventResetByRollback();
        $this->setAdminUser();
        $this->start = strtotime('2050-01-08 09:00:00 UTC');
        $this->end = $this->start + HOURSECS;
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
     * The buyer pays two places with credits and cancels the booking: the cart cancels the
     * purchase and gives the whole price back, the bookings of both users are cancelled and the
     * seats are free again.
     *
     * @runInSeparateProcess
     * @return void
     */
    public function test_buyer_cancels_the_paid_booking_for_all_users(): void {
        global $DB;

        [$optionid, $buyer, $first, $second] = $this->create_priced_slot_option();
        shopping_cart_credits::add_credit((int)$buyer->id, 100.0, 'EUR');
        // The cart forbids the cancellation by users by default (cancelationfee = -1).
        set_config('cancelationfee', 0, 'local_shopping_cart');

        $this->setUser($buyer);
        $customformstore = new customformstore((int)$buyer->id, $optionid);
        $customformstore->set_customform_data((object)[
            'id' => $optionid,
            'userid' => $buyer->id,
            self::IDENTIFIER => $first->id . ',' . $second->id,
        ]);
        $store = new slotbookingstore((int)$buyer->id, $optionid);
        $store->set_slotbooking_data((object)[
            'slot_selection' => $this->start . ':' . $this->end,
            'slot_teacher_selection' => json_encode([]),
        ]);
        shopping_cart::delete_all_items_from_cart($buyer->id);
        $added = shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, 0);
        $this->assertEquals(2 * self::SLOTPRICE, (float)$added['price']);
        $result = shopping_cart::confirm_payment($buyer->id, LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS);
        $this->assertEquals(1, (int)$result['status']);
        $this->reset_state($optionid);

        $this->assertTrue($this->is_booked($optionid, $first));
        $this->assertTrue($this->is_booked($optionid, $second));
        $this->assertEquals(100 - 2 * self::SLOTPRICE, $this->credit($buyer));
        $this->assertSame(2, slot_availability::count_bookings($optionid, $this->start, $this->end));

        $baid = (int)$DB->get_field('booking_answers', 'id', [
            'optionid' => $optionid,
            'userid' => $buyer->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
        ], MUST_EXIST);
        $outcome = slot_update_service::apply($optionid, $baid, (int)$buyer->id, []);
        $this->reset_state($optionid);

        $this->assertSame('cancel', $outcome['mode']);
        foreach ([$buyer, $first, $second] as $user) {
            $this->assertFalse($this->is_booked($optionid, $user));
        }
        $this->assertEquals(100, $this->credit($buyer));
        $this->assertSame(0, slot_availability::count_bookings($optionid, $this->start, $this->end));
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
     * The credit balance of the user in the cart.
     *
     * @param \stdClass $user
     * @return float
     */
    private function credit(\stdClass $user): float {
        [$balance] = shopping_cart_credits::get_balance((int)$user->id);
        return (float)$balance;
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
     * Create a priced fixed slot option whose booking form names the users, a buyer and two users.
     *
     * @return array [optionid, buyer, first, second]
     */
    private function create_priced_slot_option(): array {
        $course = $this->getDataGenerator()->create_course();
        $connectedcourse = $this->getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id, 'autoenrol' => 1, 'cancancelbook' => 1]);
        $users = [];
        for ($i = 0; $i < 3; $i++) {
            $user = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
            $users[] = $user;
        }

        $plugingenerator->create_pricecategory((object)[
            'ordernum' => 1,
            'name' => 'default',
            'identifier' => 'default',
            'defaultvalue' => (float)self::SLOTPRICE,
            'pricecatsortorder' => 1,
        ]);

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Slot bundle cancel option',
            'course' => $course->id,
            'chooseorcreatecourse' => 1,
            'courseid' => $connectedcourse->id,
            'enrolmentstatus' => 2,
            'importing' => 1,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'useprice' => 1,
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
            'slot_valid_until' => strtotime('2050-01-14 23:59:59 UTC'),
            'slot_max_participants_per_slot' => 2,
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
        singleton_service::destroy_instance();

        return [(int)$option->id, $users[0], $users[1], $users[2]];
    }
}
