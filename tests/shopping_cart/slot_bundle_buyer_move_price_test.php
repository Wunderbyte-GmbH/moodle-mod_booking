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
 * The buyer of a paid bundle whose places a booking form element handed on moves it to a slot with another price.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use local_shopping_cart\external\increase_number_of_item;
use local_shopping_cart\shopping_cart;
use local_shopping_cart\shopping_cart_credits;
use mod_booking\fixtures\customformelement_fixture_users;
use mod_booking\local\customform\customformelements;
use mod_booking\local\mobile\customformstore;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\slotbooking\slot_rule_manager;
use mod_booking\local\slotbooking\slot_update_service;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once(__DIR__ . '/../fixtures/customformelement_fixture_users.php');

/**
 * PHPUnit tests for a move of a paid bundle to a slot with another price.
 *
 * @covers \mod_booking\local\slotbooking\slot_update_service
 * @covers \mod_booking\shopping_cart\service_provider
 */
final class slot_bundle_buyer_move_price_test extends booking_advanced_testcase {
    /** @var int price of one slot for one place */
    private const SLOTPRICE = 10;

    /** @var int surcharge of the price rule on the expensive day, per place */
    private const SURCHARGE = 15;

    /** @var string answer key of the fixture element in the options of these tests */
    private const IDENTIFIER = 'customform_fixturechildren_1';

    /** @var int start of the slot on the cheap day */
    private int $cheap = 0;

    /** @var int start of the slot on the expensive day */
    private int $expensive = 0;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        $this->cheap = strtotime('2050-01-08 09:00:00 UTC');
        $this->expensive = strtotime('2050-01-09 09:00:00 UTC');
        customformelements::reset();
        customformelements::register_for_testing(customformelement_fixture_users::class);
        // The cart forbids the cancellation by users by default (cancelationfee = -1).
        set_config('cancelationfee', 0, 'local_shopping_cart');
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
     * The buyer of two places cannot move them to a dearer slot: the hold of the move reserves
     * one place only. Nobody moves and nobody pays.
     *
     * @runInSeparateProcess
     * @return void
     */
    public function test_move_to_a_dearer_slot_is_refused_for_the_bundle(): void {
        [$optionid, $buyer, $first, $second] = $this->create_option_with_price_rule();
        $baid = $this->buy($optionid, $buyer, [$first, $second], $this->cheap, 2 * self::SLOTPRICE);

        $plan = slot_update_service::plan($optionid, $baid, (int)$buyer->id, [$this->key($this->expensive)]);
        $this->assertContains('slot_update_bundle_costs_more', $plan['errors']);
        $this->assertEqualsWithDelta(2 * self::SURCHARGE, (float)$plan['netdelta'], 0.001);

        try {
            slot_update_service::apply($optionid, $baid, (int)$buyer->id, [$this->key($this->expensive)]);
            $this->fail('The move to a dearer slot must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('slot_update_bundle_costs_more', $e->errorcode);
        }
        $this->reset_state($optionid);

        foreach ([$first, $second] as $user) {
            $this->assertSame($this->cheap, $this->slot_start($optionid, $user));
        }
        $this->assertEquals(100 - 2 * self::SLOTPRICE, $this->credit($buyer));
        $this->assertSame(2, slot_availability::count_bookings($optionid, $this->cheap, $this->cheap + HOURSECS));
        $this->assertSame(0, slot_availability::count_bookings($optionid, $this->expensive, $this->expensive + HOURSECS));
    }

    /**
     * The buyer of two places moves them to a cheaper slot: both users move and the buyer gets
     * the difference back for every place.
     *
     * @runInSeparateProcess
     * @return void
     */
    public function test_move_to_a_cheaper_slot_refunds_every_place(): void {
        [$optionid, $buyer, $first, $second] = $this->create_option_with_price_rule();
        $paid = 2 * (self::SLOTPRICE + self::SURCHARGE);
        $baid = $this->buy($optionid, $buyer, [$first, $second], $this->expensive, $paid);

        $outcome = slot_update_service::apply($optionid, $baid, (int)$buyer->id, [$this->key($this->cheap)]);
        $this->reset_state($optionid);

        $this->assertSame('refund', $outcome['mode']);
        foreach ([$first, $second] as $user) {
            $this->assertSame($this->cheap, $this->slot_start($optionid, $user));
        }
        $this->assertEquals(100 - $paid + 2 * self::SURCHARGE, $this->credit($buyer));
        $this->assertSame(2, slot_availability::count_bookings($optionid, $this->cheap, $this->cheap + HOURSECS));
        $this->assertSame(0, slot_availability::count_bookings($optionid, $this->expensive, $this->expensive + HOURSECS));
    }

    /**
     * The places of an element that names the users follow the chosen users: the cart cannot
     * change their number, the reservation keeps its two places.
     *
     * @runInSeparateProcess
     * @return void
     */
    public function test_places_of_named_users_cannot_be_changed_in_the_cart(): void {
        global $DB;

        [$optionid, $buyer, $first, $second] = $this->create_option_with_price_rule();
        $this->setUser($buyer);
        $this->fill_in_booking_form($optionid, $buyer, [$first, $second], $this->cheap);
        shopping_cart::delete_all_items_from_cart($buyer->id);
        $added = shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, 0);
        $this->assertEquals(2 * self::SLOTPRICE, (float)$added['price']);

        $result = increase_number_of_item::execute('mod_booking', 'option', $optionid, (int)$buyer->id);
        $this->assertEquals(0, (int)$result['success']);
        $this->reset_state($optionid);

        $places = $DB->get_field('booking_answers', 'places', [
            'optionid' => $optionid,
            'userid' => $buyer->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_RESERVED,
        ], MUST_EXIST);
        $this->assertSame(2, (int)$places);
    }

    /**
     * The buyer fills in the booking form for the users, puts the option into the cart and pays
     * with the credit of the cart.
     *
     * @param int $optionid
     * @param \stdClass $buyer
     * @param array $users
     * @param int $start start of the slot
     * @param float $price expected price of the cart item
     * @return int id of the booking answer of the buyer
     */
    private function buy(int $optionid, \stdClass $buyer, array $users, int $start, float $price): int {
        global $DB;

        shopping_cart_credits::add_credit((int)$buyer->id, 100.0, 'EUR');
        $this->setUser($buyer);
        $this->fill_in_booking_form($optionid, $buyer, $users, $start);
        shopping_cart::delete_all_items_from_cart($buyer->id);
        $added = shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, 0);
        $this->assertEqualsWithDelta($price, (float)$added['price'], 0.001);
        $result = shopping_cart::confirm_payment($buyer->id, LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS);
        $this->assertEquals(1, (int)$result['status']);
        $this->reset_state($optionid);

        foreach ($users as $user) {
            $this->assertSame($start, $this->slot_start($optionid, $user));
        }
        return (int)$DB->get_field('booking_answers', 'id', [
            'optionid' => $optionid,
            'userid' => $buyer->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
        ], MUST_EXIST);
    }

    /**
     * Store the booking form with the users and the slot selection of the buyer.
     *
     * @param int $optionid
     * @param \stdClass $buyer
     * @param array $users
     * @param int $start start of the slot
     * @return void
     */
    private function fill_in_booking_form(int $optionid, \stdClass $buyer, array $users, int $start): void {
        $customformstore = new customformstore((int)$buyer->id, $optionid);
        $customformstore->set_customform_data((object)[
            'id' => $optionid,
            'userid' => $buyer->id,
            self::IDENTIFIER => implode(',', array_map(fn(\stdClass $user): int => (int)$user->id, $users)),
        ]);
        $store = new slotbookingstore((int)$buyer->id, $optionid);
        $store->set_slotbooking_data((object)[
            'slot_selection' => $this->key($start),
            'slot_teacher_selection' => json_encode([]),
        ]);
    }

    /**
     * The slot key of the one hour slot that starts at the given time.
     *
     * @param int $start
     * @return string
     */
    private function key(int $start): string {
        return $start . ':' . ($start + HOURSECS);
    }

    /**
     * The start of the first slot of the active booking of the user.
     *
     * @param int $optionid
     * @param \stdClass $user
     * @return int
     */
    private function slot_start(int $optionid, \stdClass $user): int {
        global $DB;

        $answer = $DB->get_record('booking_answers', [
            'optionid' => $optionid,
            'userid' => $user->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
        ], '*', MUST_EXIST);
        return (int)slot_answer::get_slot_data($answer)['slots'][0]['start'];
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
     * Create a priced fixed slot option whose booking form names the users, with a price rule
     * that makes the slots of the second day dearer, a buyer and two users.
     *
     * @return array [optionid, buyer, first, second]
     */
    private function create_option_with_price_rule(): array {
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
            'text' => 'Slot bundle move price option',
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
            'slot_max_slots_per_user' => 1,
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
        $optionid = (int)$option->id;

        // The slots of the second day cost a surcharge per place.
        $dayofexpensive = strtotime('2050-01-09 00:00:00 UTC');
        $ruleid = slot_rule_manager::save_rule((object)[
            'optionid' => $optionid,
            'ruletype' => slot_rule_manager::RULETYPE_PRICE,
            'priority' => 1,
            'activefrom' => $dayofexpensive,
            'activeuntil' => $dayofexpensive,
        ]);
        slot_rule_manager::save_rule_price((object)[
            'ruleid' => $ruleid,
            'pricecategoryidentifier' => 'default',
            'mode' => slot_rule_manager::PRICEMODE_DELTA,
            'value' => self::SURCHARGE,
            'currency' => 'EUR',
        ]);
        singleton_service::destroy_instance();

        return [$optionid, $users[0], $users[1], $users[2]];
    }
}
