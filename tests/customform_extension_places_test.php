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
 * Booking form elements of booking extensions can define the number of places.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use local_shopping_cart\local\cartstore;
use local_shopping_cart\shopping_cart;
use mod_booking\bo_availability\conditions\customform;
use mod_booking\fixtures\customformelement_fixture;
use mod_booking\fixtures\customformelement_fixture_places;
use mod_booking\form\condition\customform_form;
use mod_booking\local\bookingstracker\columns_helper;
use mod_booking\local\customform\customform_places;
use mod_booking\local\customform\customformelements;
use mod_booking\local\mobile\customformstore;
use mod_booking\shopping_cart\service_provider;
use mod_booking\tests\booking_advanced_testcase;
use stdClass;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once(__DIR__ . '/fixtures/customformelement_fixture.php');
require_once(__DIR__ . '/fixtures/customformelement_fixture_places.php');

/**
 * PHPUnit tests for the number of places defined by an element of a booking extension.
 *
 * @covers \mod_booking\local\customform\customform_places
 * @covers \mod_booking\local\mobile\customformstore
 * @covers \mod_booking\bo_availability\conditions\customform
 * @covers \mod_booking\enrollink
 * @covers \mod_booking\shopping_cart\service_provider
 * @covers \mod_booking\local\bookingstracker\columns_helper
 */
final class customform_extension_places_test extends booking_advanced_testcase {
    /** @var string answer key of the fixture element in the options of these tests */
    private const IDENTIFIER = 'customform_fixtureusers_1';

    /** @var float price of one place */
    private const PRICE = 25.0;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        customformelements::reset();
        customformelements::register_for_testing(customformelement_fixture_places::class);
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        customformelements::reset();
        $_POST = [];
    }

    /**
     * The resolver finds the places of the built-in element and of an extension element, and
     * ignores elements that do not define places.
     *
     * @return void
     */
    public function test_resolver_reads_places_of_builtin_and_extension_elements(): void {
        customformelements::register_for_testing(customformelement_fixture::class);

        $this->assertSame(3, customform_places::get_places(['customform_enrolusersaction_2' => '3']));
        $this->assertSame(2, customform_places::get_places((object)[self::IDENTIFIER => '11,12']));
        // An extension element without the places interface does not define places.
        $this->assertNull(customform_places::get_places(['customform_fixturenumber_1' => '5']));
        $this->assertNull(customform_places::get_places(['customform_shorttext_1' => '5', 'id' => 7]));

        $this->assertTrue(customform_places::is_adjustable_in_cart(['customform_enrolusersaction_1' => '3']));
        $this->assertFalse(customform_places::is_adjustable_in_cart([self::IDENTIFIER => '11,12']));
    }

    /**
     * Two users in the extension element: the price is doubled, the cart shows two items and
     * refuses a change of the quantity, and the reservation holds two places.
     *
     * @return void
     */
    public function test_extension_element_sets_price_and_places_in_the_cart(): void {
        global $DB;

        if (!class_exists('local_shopping_cart\shopping_cart')) {
            $this->markTestSkipped('local_shopping_cart is not installed.');
        }

        [$settings, $buyer, $others] = $this->create_option(true, 20);
        $this->setUser($buyer);

        $this->submit_booking_form($settings, $buyer, implode(',', [$others[0]->id, $others[1]->id]));

        $store = new customformstore((int)$buyer->id, (int)$settings->id);
        $this->assertEqualsWithDelta(2 * self::PRICE, $store->modify_price(self::PRICE, 'default'), 0.001);

        shopping_cart::delete_all_items_from_cart($buyer->id);
        $cartstore = cartstore::instance($buyer->id);
        shopping_cart::add_item_to_cart('mod_booking', 'option', $settings->id, 0);

        $item = $this->get_option_item($cartstore);
        $this->assertNotNull($item, 'The option must be in the cart.');
        $this->assertEquals(2, (int)($item['nritems'] ?? 0), 'The cart item must carry the two places.');
        $this->assertEquals(0, (int)($item['multipliable'] ?? 0), 'The places come from the selection.');
        $this->assertEqualsWithDelta(2 * self::PRICE, (float)$item['price'], 0.001);

        $answer = $DB->get_record('booking_answers', [
            'optionid' => $settings->id,
            'userid' => $buyer->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_RESERVED,
        ], '*', MUST_EXIST);
        $this->assertEquals(2, (int)$answer->places);

        $this->assertFalse(
            service_provider::adjust_number_of_items('option', (int)$settings->id, 3, (int)$buyer->id),
            'The quantity of an extension element is fixed.'
        );
        $answer = $DB->get_record('booking_answers', ['id' => $answer->id], '*', MUST_EXIST);
        $this->assertEquals(2, (int)$answer->places);
        $this->assertSame(
            $others[0]->id . ',' . $others[1]->id,
            (string)json_decode($answer->json)->condition_customform->{self::IDENTIFIER},
            'The selection must not be overwritten by a number.'
        );
    }

    /**
     * A booking without price: the answer holds two places, they count for the occupancy, and the
     * enrol link bundle has two places.
     *
     * @return void
     */
    public function test_extension_element_sets_places_and_bundle_of_a_booking(): void {
        global $DB;

        [$settings, $buyer, $others] = $this->create_option(false, 20);
        $this->setUser($buyer);

        $store = new customformstore((int)$buyer->id, (int)$settings->id);
        $store->set_customform_data((object)[
            'id' => $settings->id,
            'userid' => $buyer->id,
            self::IDENTIFIER => $others[0]->id . ',' . $others[1]->id,
        ]);
        booking_bookit::bookit('option', $settings->id, (int)$buyer->id);
        booking_bookit::bookit('option', $settings->id, (int)$buyer->id);

        $answer = $DB->get_record('booking_answers', [
            'optionid' => $settings->id,
            'userid' => $buyer->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
        ], '*', MUST_EXIST);
        $this->assertEquals(2, (int)$answer->places);

        singleton_service::destroy_instance();
        $settings = singleton_service::get_instance_of_booking_option_settings($settings->id);
        $ba = singleton_service::get_instance_of_booking_answers($settings);
        $this->assertSame(2, booking_answers\booking_answers::count_places($ba->get_usersonlist()));

        $bundle = $DB->get_record('booking_enrollink_bundles', ['baid' => $answer->id], '*', MUST_EXIST);
        $this->assertEquals(2, (int)$bundle->places);
    }

    /**
     * More users than free places: a form error, not an exception.
     *
     * @return void
     */
    public function test_extension_element_cannot_exceed_the_free_places(): void {
        [$settings, $buyer, $others] = $this->create_option(false, 1);
        $this->setUser($buyer);

        $formelements = customform::return_formelements($settings);
        $store = new customformstore((int)$buyer->id, (int)$settings->id);
        $errors = $store->validation($formelements, [
            'id' => $settings->id,
            self::IDENTIFIER => $others[0]->id . ',' . $others[1]->id,
        ]);
        $this->assertArrayHasKey(self::IDENTIFIER, $errors);

        $errors = $store->validation($formelements, ['id' => $settings->id, self::IDENTIFIER => (string)$others[0]->id]);
        $this->assertSame([], $errors);
    }

    /**
     * A list value of an extension element (e.g. a multiple select) is stored comma separated, like
     * every other value as text.
     *
     * @return void
     */
    public function test_list_value_is_stored_comma_separated(): void {
        [$settings, $buyer, $others] = $this->create_option(false, 20);

        $store = new customformstore((int)$buyer->id, (int)$settings->id);
        $store->set_customform_data((object)[
            'id' => $settings->id,
            'userid' => $buyer->id,
            self::IDENTIFIER => [(string)$others[0]->id, (string)$others[1]->id],
        ]);

        $data = $store->get_customform_data();
        $this->assertSame($others[0]->id . ',' . $others[1]->id, $data->{self::IDENTIFIER});
        $this->assertSame(2, customform_places::get_places($data));
    }

    /**
     * The Bookings tracker offers the enrol link column for an option with an extension element
     * that defines places.
     *
     * @return void
     */
    public function test_tracker_knows_the_extension_element(): void {
        [$settings] = $this->create_option(false, 20);

        $this->assertTrue(columns_helper::has_enrolusersaction((int)$settings->id));
        $this->assertArrayHasKey('enrollink', columns_helper::customform_columns((int)$settings->id, true));
    }

    /**
     * Submit the booking form of the option for the buyer with the given user ids.
     *
     * @param booking_option_settings $settings
     * @param stdClass $buyer
     * @param string $userids
     * @return void
     */
    private function submit_booking_form(booking_option_settings $settings, stdClass $buyer, string $userids): void {
        $_POST = [
            'id' => (string)$settings->id,
            'userid' => (string)$buyer->id,
            self::IDENTIFIER => $userids,
            'sesskey' => sesskey(),
            '_qf__mod_booking_form_condition_customform_form' => '1',
        ];
        $form = new customform_form(null, null, 'post', '', [], true, $_POST, true);
        $this->assertTrue($form->is_validated(), 'The booking form must validate.');
        $form->process_dynamic_submission();
        $_POST = [];
    }

    /**
     * Returns the mod_booking option item from the cart or null.
     *
     * @param cartstore $cartstore
     * @return array|null
     */
    private function get_option_item(cartstore $cartstore): ?array {
        foreach ($cartstore->get_items() as $item) {
            if (($item['componentname'] ?? '') === 'mod_booking' && ($item['area'] ?? '') === 'option') {
                return $item;
            }
        }
        return null;
    }

    /**
     * Create an option whose booking form has the places fixture element, a buyer and two other users.
     *
     * @param bool $withprice
     * @param int $maxanswers
     * @return array [settings, buyer, [user, user]]
     */
    private function create_option(bool $withprice, int $maxanswers): array {
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $booking = $this->getDataGenerator()->create_module('booking', [
            'course' => $course->id,
            'bookedtext' => ['text' => 'text'],
            'waitingtext' => ['text' => 'text'],
            'notifyemail' => ['text' => 'text'],
            'statuschangetext' => ['text' => 'text'],
            'deletedtext' => ['text' => 'text'],
            'pollurltext' => ['text' => 'text'],
            'pollurlteacherstext' => ['text' => 'text'],
            'notificationtext' => ['text' => 'text'],
            'userleave' => ['text' => 'text'],
        ]);
        $buyer = $this->getDataGenerator()->create_user();
        $others = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        $this->getDataGenerator()->enrol_user($buyer->id, $course->id, 'student');

        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        if ($withprice) {
            $plugingenerator->create_pricecategory((object)[
                'ordernum' => 1,
                'name' => 'default',
                'identifier' => 'default',
                'defaultvalue' => self::PRICE,
                'pricecatsortorder' => 1,
            ]);
        }

        $option = $plugingenerator->create_option((object)[
            'bookingid' => $booking->id,
            'text' => 'Places element test option ' . uniqid('', true),
            'optiondateid_0' => '0',
            'daystonotify_0' => '0',
            'coursestarttime_0' => strtotime('20 June 2050 15:00'),
            'courseendtime_0' => strtotime('20 July 2050 14:00'),
            'importing' => 1,
            'useprice' => $withprice ? 1 : 0,
            'maxanswers' => $maxanswers,
            'bo_cond_customform_restrict' => 1,
            'bo_cond_customform_select_1_1' => 'fixtureusers',
            'bo_cond_customform_label_1_1' => 'For whom',
            'bo_cond_customform_value_1_1' => '',
        ]);
        singleton_service::destroy_instance();

        return [singleton_service::get_instance_of_booking_option_settings($option->id), $buyer, $others];
    }
}
