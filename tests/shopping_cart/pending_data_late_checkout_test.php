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

use local_shopping_cart\shopping_cart;
use mod_booking\local\mobile\customformstore;
use mod_booking\shopping_cart\service_provider;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Data entered before booking survives an expired cart reservation (Wunderbyte-GmbH/Wunderbyte-GmbH#2918).
 *
 * Trigger case (2026-11-30): a license option with a required URL field. The cart reservation expired after the
 * configured time while the payment session stayed open, the payment was confirmed two hours later and the user was
 * booked without the URL, so the license could not be generated.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @author     Georg Maißer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\bo_availability\conditions\customform::add_json_to_booking_answer
 * @covers     \mod_booking\shopping_cart\service_provider::successful_checkout
 */
final class pending_data_late_checkout_test extends booking_advanced_testcase {
    /** @var float price of the option */
    private const PRICE = 280.0;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        if (!class_exists('local_shopping_cart\shopping_cart')) {
            $this->markTestSkipped('local_shopping_cart is not installed.');
        }
        $this->setAdminUser();
    }

    /**
     * Cleanup.
     */
    public function tearDown(): void {
        parent::tearDown();
        if (class_exists('local_shopping_cart\local\cartstore')) {
            \local_shopping_cart\local\cartstore::reset();
        }
    }

    /**
     * Guard: a first purchase with a normal checkout keeps the form data.
     */
    public function test_first_purchase_keeps_form_data(): void {
        [$optionid, $userid] = $this->create_option();

        $answerid = $this->purchase($optionid, $userid, 'https://first.example');

        $this->assertSame('https://first.example', $this->url($answerid));
    }

    /**
     * Guard: booking again via the cart demotes the old answer, both answers keep their own form data.
     */
    public function test_rebooking_keeps_form_data_on_both_answers(): void {
        [$optionid, $userid] = $this->create_option();
        $old = $this->purchase($optionid, $userid, 'https://first.example');

        $new = $this->purchase($optionid, $userid, 'https://second.example');

        $this->assertNotSame($old, $new);
        $this->assertSame(MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED, $this->answer_status($old));
        $this->assertSame('https://first.example', $this->url($old));
        $this->assertSame('https://second.example', $this->url($new));
    }

    /**
     * Trigger case: booking again, the reservation expires, the payment is confirmed afterwards.
     */
    public function test_rebooking_confirmed_after_expired_reservation_keeps_form_data(): void {
        [$optionid, $userid] = $this->create_option();
        $old = $this->purchase($optionid, $userid, 'https://first.example');
        $this->add_to_cart($optionid, $userid, 'https://second.example');
        $this->expire_cart_item($optionid, $userid);

        $new = $this->late_checkout($optionid, $userid);

        $this->assertSame('https://second.example', $this->url($new));
        $this->assertSame(MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED, $this->answer_status($old));
        $this->assertSame('https://first.example', $this->url($old));
    }

    /**
     * Trigger case without an earlier booking: the reservation expires, the payment is confirmed afterwards.
     */
    public function test_first_purchase_confirmed_after_expired_reservation_keeps_form_data(): void {
        [$optionid, $userid] = $this->create_option();
        $this->add_to_cart($optionid, $userid, 'https://first.example');
        $this->expire_cart_item($optionid, $userid);

        $answerid = $this->late_checkout($optionid, $userid);

        $this->assertSame('https://first.example', $this->url($answerid));
    }

    /**
     * The form data of an open reservation survives a purge of all caches (e.g. a deployment) until checkout.
     */
    public function test_form_data_survives_cache_purge_before_late_checkout(): void {
        [$optionid, $userid] = $this->create_option();
        $this->add_to_cart($optionid, $userid, 'https://first.example');
        $this->expire_cart_item($optionid, $userid);
        // The caches are purged (e.g. by a deployment) while the payment is open.
        \cache::make('mod_booking', 'customformuserdata')->purge();

        $answerid = $this->late_checkout($optionid, $userid);

        $this->assertSame('https://first.example', $this->url($answerid));
    }

    /**
     * Nothing is kept while the reservation exists: a normal checkout neither needs nor leaves an entry.
     */
    public function test_store_is_not_used_by_a_normal_checkout(): void {
        [$optionid, $userid] = $this->create_option();

        $this->add_to_cart($optionid, $userid, 'https://first.example');
        $this->assertSame(0, $this->kept_entries($optionid, $userid));

        shopping_cart::confirm_payment($userid, LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CASH);
        $this->refresh($optionid);
        $this->assertSame('https://first.example', $this->url($this->booked_answer($optionid, $userid)));
        $this->assertSame(0, $this->kept_entries($optionid, $userid));
    }

    /**
     * The values are kept as the reservation has them when it is removed, not as they were entered before:
     * changes made while the option is in the cart (e.g. the number of places) reach the late booking.
     */
    public function test_late_checkout_uses_values_of_reservation_at_removal(): void {
        global $DB;
        [$optionid, $userid] = $this->create_option();
        $this->add_to_cart($optionid, $userid, 'https://first.example');
        $reserved = $DB->get_record('booking_answers', [
            'optionid' => $optionid,
            'userid' => $userid,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_RESERVED,
        ], '*', MUST_EXIST);
        $json = json_decode($reserved->json);
        $json->condition_customform->customform_url_1 = 'https://changed-in-cart.example';
        $DB->set_field('booking_answers', 'json', json_encode($json), ['id' => $reserved->id]);
        $this->expire_cart_item($optionid, $userid);

        $answerid = $this->late_checkout($optionid, $userid);

        $this->assertSame('https://changed-in-cart.example', $this->url($answerid));
    }

    /**
     * Values kept from a removed reservation do not come back when the option is reserved again with new values.
     */
    public function test_new_reservation_discards_values_kept_from_removed_one(): void {
        [$optionid, $userid] = $this->create_option();
        $this->add_to_cart($optionid, $userid, 'https://first.example');
        $this->expire_cart_item($optionid, $userid);
        $this->assertSame(1, $this->kept_entries($optionid, $userid));

        $this->add_to_cart($optionid, $userid, 'https://second.example');
        $this->assertSame(0, $this->kept_entries($optionid, $userid));
        shopping_cart::confirm_payment($userid, LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CASH);
        $this->refresh($optionid);

        $this->assertSame('https://second.example', $this->url($this->booked_answer($optionid, $userid)));
    }

    /**
     * The store is emptied as well when the user is booked after the reservation expired.
     */
    public function test_store_is_removed_on_late_checkout(): void {
        [$optionid, $userid] = $this->create_option();
        $this->add_to_cart($optionid, $userid, 'https://first.example');
        $this->expire_cart_item($optionid, $userid);
        $this->assertSame(
            1,
            $this->kept_entries($optionid, $userid),
            'The cart cleanup must not remove the kept data.'
        );

        $this->late_checkout($optionid, $userid);

        $this->assertSame(0, $this->kept_entries($optionid, $userid));
    }

    /**
     * A booking without reservation (no cart) does not use the store.
     */
    public function test_booking_without_reservation_writes_nothing(): void {
        [$optionid, $userid] = $this->create_option();
        $this->fill_form($optionid, $userid, 'https://direct.example');

        $option = singleton_service::get_instance_of_booking_option(
            singleton_service::get_instance_of_booking_option_settings($optionid)->cmid,
            $optionid
        );
        $this->assertTrue($option->user_submit_response(
            singleton_service::get_instance_of_user($userid),
            0,
            0,
            0,
            MOD_BOOKING_VERIFIED
        ));
        $this->refresh($optionid);

        $this->assertSame('https://direct.example', $this->url($this->booked_answer($optionid, $userid)));
        $this->assertSame(0, $this->kept_entries($optionid, $userid));
    }

    /**
     * The scheduled task removes entries older than the lifetime and keeps the others.
     */
    public function test_cleanup_task_removes_only_expired_entries(): void {
        global $DB;
        [$optionid, $userid] = $this->create_option();
        $other = self::getDataGenerator()->create_user();
        $data = (object) ['customform_url_1' => 'https://example.com'];
        local\pending_prebooking_data::save($userid, $optionid, 'customform', $data);
        local\pending_prebooking_data::save((int) $other->id, $optionid, 'customform', $data);
        $DB->set_field('booking_pending_data', 'timecreated', time() - local\pending_prebooking_data::LIFETIME - 1, [
            'userid' => $userid,
        ]);

        ob_start();
        (new task\cleanup_pending_prebooking_data())->execute();
        ob_end_clean();

        $this->assertSame(0, $this->kept_entries($optionid, $userid));
        $this->assertSame(1, $this->kept_entries($optionid, (int) $other->id));
    }

    /**
     * Not-success path: the kept data is expired when the payment is confirmed. The user is still booked
     * (the payment must not fail), the answer just has no form data - as before this change.
     */
    public function test_late_checkout_after_lifetime_still_books_without_form_data(): void {
        global $DB;
        [$optionid, $userid] = $this->create_option();
        $this->add_to_cart($optionid, $userid, 'https://first.example');
        $this->expire_cart_item($optionid, $userid);
        $DB->set_field('booking_pending_data', 'timecreated', time() - local\pending_prebooking_data::LIFETIME - 1, [
            'userid' => $userid,
        ]);
        // The caches are purged (e.g. by a deployment) while the payment is open.
        \cache::make('mod_booking', 'customformuserdata')->purge();

        $answerid = $this->late_checkout($optionid, $userid);

        $this->assertNull($this->url($answerid));
    }

    /**
     * Number of entries kept for the user and option.
     *
     * @param int $optionid
     * @param int $userid
     * @return int
     */
    private function kept_entries(int $optionid, int $userid): int {
        global $DB;
        return $DB->count_records('booking_pending_data', ['optionid' => $optionid, 'userid' => $userid]);
    }

    /**
     * Form data of the reservation in the user's own form value of the answer json.
     *
     * @param int $answerid
     * @return string|null
     */
    private function url(int $answerid): ?string {
        global $DB;
        $json = json_decode((string) $DB->get_field('booking_answers', 'json', ['id' => $answerid]));
        return $json->condition_customform->customform_url_1 ?? null;
    }

    /**
     * Status (waitinglist) of an answer.
     *
     * @param int $answerid
     * @return int
     */
    private function answer_status(int $answerid): int {
        global $DB;
        return (int) $DB->get_field('booking_answers', 'waitinglist', ['id' => $answerid], MUST_EXIST);
    }

    /**
     * The user fills in the form of the option (what the booking form stores before the cart).
     *
     * @param int $optionid
     * @param int $userid
     * @param string $url
     */
    private function fill_form(int $optionid, int $userid, string $url): void {
        (new customformstore($userid, $optionid))->set_customform_data((object) [
            'id' => $optionid,
            'userid' => $userid,
            'customform_url_1' => $url,
        ]);
    }

    /**
     * Fill in the form and put the option into the user's cart (reservation).
     *
     * @param int $optionid
     * @param int $userid
     * @param string $url
     */
    private function add_to_cart(int $optionid, int $userid, string $url): void {
        $this->setAdminUser();
        $this->fill_form($optionid, $userid, $url);
        shopping_cart::buy_for_user($userid);
        $added = shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, -1);
        $this->assertEquals(1, (int) $added['success'], 'The option must be addable to the cart.');
        $this->refresh($optionid);
    }

    /**
     * Buy the option (cash at the cashier's office) and return the booked answer id.
     *
     * @param int $optionid
     * @param int $userid
     * @param string $url
     * @return int
     */
    private function purchase(int $optionid, int $userid, string $url): int {
        shopping_cart::delete_all_items_from_cart($userid);
        $this->add_to_cart($optionid, $userid, $url);
        $payment = shopping_cart::confirm_payment($userid, LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CASH);
        $this->assertEquals(1, (int) $payment['status'], 'The payment must be confirmed.');
        $this->refresh($optionid);
        return $this->booked_answer($optionid, $userid);
    }

    /**
     * The cart cleanup removes the expired item, as the cron does after the reservation time.
     *
     * @param int $optionid
     * @param int $userid
     */
    private function expire_cart_item(int $optionid, int $userid): void {
        global $DB;
        shopping_cart::buy_for_user($userid);
        shopping_cart::delete_item_from_cart('mod_booking', 'option', $optionid, $userid);
        $this->refresh($optionid);
        $this->assertFalse($DB->record_exists('booking_answers', [
            'optionid' => $optionid,
            'userid' => $userid,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_RESERVED,
        ]), 'The reservation must be gone after the cart cleanup.');
    }

    /**
     * The payment provider confirms the payment after the reservation is gone.
     *
     * @param int $optionid
     * @param int $userid
     * @return int the booked answer id
     */
    private function late_checkout(int $optionid, int $userid): int {
        $this->assertTrue(service_provider::successful_checkout('option', $optionid, 0, $userid));
        $this->refresh($optionid);
        return $this->booked_answer($optionid, $userid);
    }

    /**
     * Id of the user's booked answer on the option.
     *
     * @param int $optionid
     * @param int $userid
     * @return int
     */
    private function booked_answer(int $optionid, int $userid): int {
        global $DB;
        return (int) $DB->get_field('booking_answers', 'id', [
            'optionid' => $optionid,
            'userid' => $userid,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
        ], MUST_EXIST);
    }

    /**
     * Forget cached answers and settings.
     *
     * @param int $optionid
     */
    private function refresh(int $optionid): void {
        booking_option::purge_cache_for_answers($optionid);
        singleton_service::destroy_instance();
    }

    /**
     * A priced option with "book again" and a required URL field in the form, and a student.
     *
     * @return array [optionid, userid]
     */
    private function create_option(): array {
        global $DB;

        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $student = self::getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $plugingenerator->create_pricecategory([
            'ordernum' => 1,
            'identifier' => 'default',
            'name' => 'Default',
            'defaultvalue' => self::PRICE,
            'pricecatsortorder' => 1,
            'disabled' => 0,
        ]);

        $option = $plugingenerator->create_option((object) [
            'bookingid' => $booking->id,
            'text' => 'License - 1 year',
            'course' => $course->id,
            'maxanswers' => 20,
            'useprice' => 1,
            'multiplebookings' => 1,
            'importing' => 1,
            'bo_cond_customform_restrict' => 1,
            'bo_cond_customform_select_1_1' => 'url',
            'bo_cond_customform_label_1_1' => 'Website URL',
            'bo_cond_customform_notempty_1_1' => 1,
        ]);
        $optionid = (int) $option->id;

        $DB->insert_record('booking_prices', (object) [
            'itemid' => $optionid,
            'area' => 'option',
            'pricecategoryidentifier' => 'default',
            'price' => self::PRICE,
            'currency' => 'EUR',
        ]);

        purge_all_caches();

        return [$optionid, (int) $student->id];
    }
}
