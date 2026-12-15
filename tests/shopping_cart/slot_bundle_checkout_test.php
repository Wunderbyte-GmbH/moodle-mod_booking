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
 * Paid checkout of a slot booking option that sells several places per booking.
 *
 * Turning the cart reservation into a booking replaced the json of the answer with the slot data
 * alone. The form data was gone, so no enrol link was created for the places that were paid for.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\shopping_cart;

use local_shopping_cart\external\increase_number_of_item;
use local_shopping_cart\local\cartstore;
use local_shopping_cart\shopping_cart;
use local_shopping_cart\shopping_cart_credits;
use mod_booking\booking_option;
use mod_booking\enrollink;
use mod_booking\form\condition\customform_form;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\singleton_service;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once($CFG->dirroot . '/local/shopping_cart/lib.php');

/**
 * PHPUnit tests for the paid checkout of slot options with several places.
 *
 * @covers \mod_booking\bo_availability\conditions\slotbooking::add_json_to_booking_answer
 * @covers \mod_booking\shopping_cart\service_provider::adjust_number_of_items
 */
final class slot_bundle_checkout_test extends booking_advanced_testcase {
    /** @var int price of one slot for one place */
    private const SLOTPRICE = 10;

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
        unset($_GET['_buyforuser_']);
        $this->start = strtotime('2050-01-08 09:00:00 UTC');
        $this->end = $this->start + HOURSECS;
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        unset($_GET['_buyforuser_']);
        $_POST = [];
        parent::tearDown();
        enrollink::destroy_instances();
    }

    /**
     * A cashier takes the payment: the booking keeps its form data, the enrol link exists, and a
     * second user is booked on the slot through it.
     *
     * @runInSeparateProcess
     * @return void
     */
    public function test_checkout_by_cashier_creates_the_enrol_link(): void {
        global $DB;

        [$optionid, $buyer, $guest, $cashier] = $this->create_priced_slot_option(2);

        $this->setUser($cashier);
        $this->fill_in_booking_form($optionid, $buyer, 2);
        shopping_cart::delete_all_items_from_cart($buyer->id);
        shopping_cart::buy_for_user($buyer->id);
        $added = shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, -1);
        $this->assertEquals(1, (int)$added['success']);
        $this->assertEquals(2 * self::SLOTPRICE, (float)$added['price']);

        $result = shopping_cart::confirm_payment($buyer->id, LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CASH);
        $this->assertEquals(1, (int)$result['status']);

        $this->assert_bundle_can_be_handed_on($optionid, $buyer, $guest);
    }

    /**
     * The buyer pays with their own credits: same result, and the credits are used up by the
     * price of both places.
     *
     * @runInSeparateProcess
     * @return void
     */
    public function test_checkout_with_credits_creates_the_enrol_link(): void {
        [$optionid, $buyer, $guest] = $this->create_priced_slot_option(2);
        shopping_cart_credits::add_credit((int)$buyer->id, 100.0, 'EUR');

        $this->setUser($buyer);
        $this->fill_in_booking_form($optionid, $buyer, 2);
        shopping_cart::delete_all_items_from_cart($buyer->id);
        $added = shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, 0);
        $this->assertEquals(1, (int)$added['success']);

        $result = shopping_cart::confirm_payment($buyer->id, LOCAL_SHOPPING_CART_PAYMENT_METHOD_CREDITS);
        $this->assertEquals(1, (int)$result['status']);
        [$balance] = shopping_cart_credits::get_balance((int)$buyer->id);
        $this->assertEquals(100 - 2 * self::SLOTPRICE, (float)$balance);

        $this->assert_bundle_can_be_handed_on($optionid, $buyer, $guest);
    }

    /**
     * A price rule of the slots prices one place, and every place of the booking is paid, like the
     * price of an option without slots. The rule used to be applied after the multiplication by
     * the places, so a second child on the slot paid only the base price.
     *
     * @runInSeparateProcess
     * @return void
     */
    public function test_slot_price_of_a_price_rule_is_paid_per_place(): void {
        global $DB;

        [$optionid, $buyer] = $this->create_priced_slot_option(3);
        $ruleid = (int)$DB->insert_record('booking_slot_rule', (object)[
            'optionid' => $optionid,
            'ruletype' => 'price',
            'priority' => 1,
            'activefrom' => 0,
            'activeuntil' => 0,
            'weekdays' => '',
            'timerangestart' => '08:00',
            'timerangeend' => '18:00',
            'timecreated' => time(),
        ]);
        $DB->insert_record('booking_slot_rule_price', (object)[
            'ruleid' => $ruleid,
            'pricecategoryidentifier' => 'default',
            'mode' => 'delta',
            'value' => 15,
            'currency' => 'EUR',
        ]);
        $this->reset_state($optionid);

        $this->setUser($buyer);
        $this->fill_in_booking_form($optionid, $buyer, 2);
        shopping_cart::delete_all_items_from_cart($buyer->id);
        $added = shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, 0);
        $this->assertEquals(1, (int)$added['success']);

        // The rule prices one place: both places pay base price and rule.
        $expected = 2 * (self::SLOTPRICE + 15);
        $answer = $DB->get_record('booking_answers', ['optionid' => $optionid, 'userid' => $buyer->id], '*', MUST_EXIST);
        $this->assertEqualsWithDelta($expected, (float)slot_answer::get_slot_data($answer)['price'], 0.001);
        $this->assertEqualsWithDelta($expected, (float)$added['price'], 0.001);
    }

    /**
     * The number of places cannot be raised above the seats of the reserved slot in the cart.
     * The refused click leaves cart and reservation as they were.
     *
     * @runInSeparateProcess
     * @return void
     */
    public function test_places_in_the_cart_are_limited_by_the_seats_of_the_slot(): void {
        [$optionid, $buyer] = $this->create_priced_slot_option(3);

        $this->setUser($buyer);
        $this->fill_in_booking_form($optionid, $buyer, 2);
        shopping_cart::delete_all_items_from_cart($buyer->id);
        shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, 0);

        // The third seat is free.
        $result = increase_number_of_item::execute('mod_booking', 'option', $optionid, (int)$buyer->id);
        $this->assertEquals(1, (int)$result['success']);
        $this->assert_reserved_places($optionid, $buyer, 3);

        // There is no fourth one.
        $result = increase_number_of_item::execute('mod_booking', 'option', $optionid, (int)$buyer->id);
        $this->assertEquals(0, (int)$result['success']);
        $this->assert_reserved_places($optionid, $buyer, 3);
    }

    /**
     * Cart item and reservation of the buyer hold the given number of places.
     *
     * @param int $optionid
     * @param \stdClass $buyer
     * @param int $places
     * @return void
     */
    private function assert_reserved_places(int $optionid, \stdClass $buyer, int $places): void {
        global $DB;

        $nritems = null;
        foreach (cartstore::instance((int)$buyer->id)->get_items() as $item) {
            if (($item['componentname'] ?? '') === 'mod_booking') {
                $nritems = (int)$item['nritems'];
            }
        }
        $this->assertSame($places, $nritems);

        $answer = $DB->get_record('booking_answers', [
            'optionid' => $optionid,
            'userid' => $buyer->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_RESERVED,
        ], '*', MUST_EXIST);
        $this->assertSame($places, (int)$answer->places);
    }

    /**
     * After the checkout the booking of the buyer still knows its two places and its slot, the
     * enrol link bundle exists, and the link books the guest on the slot of the buyer.
     *
     * @param int $optionid
     * @param \stdClass $buyer
     * @param \stdClass $guest
     * @return void
     */
    private function assert_bundle_can_be_handed_on(int $optionid, \stdClass $buyer, \stdClass $guest): void {
        global $DB;

        $this->reset_state($optionid);
        $answer = $DB->get_record('booking_answers', ['optionid' => $optionid, 'userid' => $buyer->id], '*', MUST_EXIST);
        $this->assertSame((int)MOD_BOOKING_STATUSPARAM_BOOKED, (int)$answer->waitinglist);
        $this->assertSame(2, (int)$answer->places);
        $this->assertSame(2, enrollink::return_number_of_booked_licenses_from_booking_answer($answer));
        $this->assertSame(
            [['start' => $this->start, 'end' => $this->end]],
            slot_answer::get_slot_data($answer)['slots']
        );

        $bundle = $DB->get_record('booking_enrollink_bundles', ['optionid' => $optionid], '*', MUST_EXIST);
        $this->assertSame(2, (int)$bundle->places);
        $this->assertSame((int)$answer->id, (int)$bundle->baid);

        $this->setUser($guest);
        $status = enrollink::get_instance($bundle->erlid)->enrol_user((int)$guest->id);
        $this->assertSame(MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, (int)$status);
        $this->reset_state($optionid);

        $guestanswer = $DB->get_record('booking_answers', ['optionid' => $optionid, 'userid' => $guest->id], '*', MUST_EXIST);
        $this->assertSame((int)MOD_BOOKING_STATUSPARAM_BOOKED, (int)$guestanswer->waitinglist);
        $this->assertSame(1, (int)$DB->get_field('booking_answers', 'places', ['id' => $answer->id]));
        $this->assertSame(2, slot_availability::count_bookings($optionid, $this->start, $this->end));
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
     * Select the slot of this test for the buyer and submit the booking form with the number of
     * places, none of them for the buyer.
     *
     * @param int $optionid
     * @param \stdClass $buyer
     * @param int $places
     * @return void
     */
    private function fill_in_booking_form(int $optionid, \stdClass $buyer, int $places): void {
        $store = new slotbookingstore((int)$buyer->id, $optionid);
        $store->set_slotbooking_data((object)[
            'slot_selection' => $this->start . ':' . $this->end,
            'slot_teacher_selection' => json_encode([]),
        ]);

        $_POST = [
            'id' => (string)$optionid,
            'userid' => (string)$buyer->id,
            'customform_enrolusersaction_1' => (string)$places,
            'customform_enroluserwhobookedcheckbox_enrolusersaction_1' => '0',
            'sesskey' => sesskey(),
            '_qf__mod_booking_form_condition_customform_form' => '1',
        ];
        $form = new customform_form(null, null, 'post', '', [], true, $_POST, true);
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
        $_POST = [];
    }

    /**
     * Create a priced fixed slot option that sells several places per booking, a buyer, a second
     * student and a cashier.
     *
     * @param int $seats participants per slot
     * @return array [optionid, buyer, guest, cashier]
     */
    private function create_priced_slot_option(int $seats): array {
        $course = $this->getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $buyer = $this->getDataGenerator()->create_user();
        $guest = $this->getDataGenerator()->create_user();
        foreach ([$buyer, $guest] as $user) {
            $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        }

        $cashier = $this->getDataGenerator()->create_user();
        $systemcontext = \context_system::instance();
        $roleid = create_role('Cashier', 'cashierrole', 'Cashier role');
        assign_capability('local/shopping_cart:cashier', CAP_ALLOW, $roleid, $systemcontext->id);
        assign_capability('mod/booking:conditionforms', CAP_ALLOW, $roleid, $systemcontext->id);
        assign_capability('mod/booking:choose', CAP_ALLOW, $roleid, $systemcontext->id);
        role_assign($roleid, $cashier->id, $systemcontext->id);

        $plugingenerator->create_pricecategory((object)[
            'ordernum' => 1,
            'name' => 'default',
            'identifier' => 'default',
            'defaultvalue' => (float)self::SLOTPRICE,
            'pricecatsortorder' => 1,
        ]);

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Slot bundle checkout option',
            'course' => $course->id,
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
            'slot_max_participants_per_slot' => $seats,
            'slot_max_slots_per_user' => 5,
            'slot_booking_view_mode' => 'list',
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
            'slot_allow_self_rebooking' => 0,
            'slot_change_deadline_minutes' => '',
            'bo_cond_customform_restrict' => 1,
            'bo_cond_customform_select_1_1' => 'enrolusersaction',
            'bo_cond_customform_label_1_1' => 'Number of users',
            'bo_cond_customform_value_1_1' => 1,
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }

        $option = $plugingenerator->create_option((object)$record);
        singleton_service::destroy_instance();

        return [(int)$option->id, $buyer, $guest, $cashier];
    }
}
