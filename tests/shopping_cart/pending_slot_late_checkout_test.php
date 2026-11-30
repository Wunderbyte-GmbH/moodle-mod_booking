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
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\shopping_cart\service_provider;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * The slot selection survives an expired cart reservation (Wunderbyte-GmbH/Wunderbyte-GmbH#2918).
 *
 * The selected slot only lives in a cache until the user is booked. When the caches are purged (e.g. by a
 * deployment) while the payment is still open and the reservation expires, a payment confirmed afterwards
 * must still book the selected slot.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @author     Georg Maißer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\bo_availability\conditions\slotbooking::add_json_to_booking_answer
 * @covers     \mod_booking\shopping_cart\service_provider::successful_checkout
 */
final class pending_slot_late_checkout_test extends booking_advanced_testcase {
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
     * The reservation expires, the caches are purged, the payment is confirmed afterwards:
     * the user is booked on the selected slot.
     */
    public function test_slot_selection_survives_expired_reservation_and_cache_purge(): void {
        global $DB;
        [$optionid, $userid] = $this->create_slot_option();
        $start = strtotime('2050-01-07 10:00:00 UTC');
        $end = $start + HOURSECS;

        (new slotbookingstore($userid, $optionid))->set_slotbooking_data((object) [
            'slot_selection' => $start . ':' . $end,
            'slot_teacher_selection' => json_encode([]),
        ]);
        shopping_cart::buy_for_user($userid);
        $added = shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, -1);
        $this->assertEquals(1, (int) $added['success'], 'The option must be addable to the cart.');
        $this->refresh($optionid);

        shopping_cart::buy_for_user($userid);
        shopping_cart::delete_item_from_cart('mod_booking', 'option', $optionid, $userid);
        $this->refresh($optionid);
        // The caches are purged (e.g. by a deployment) while the payment is open.
        \cache::make('mod_booking', 'customformuserdata')->purge();

        $this->assertTrue(service_provider::successful_checkout('option', $optionid, 0, $userid));
        $this->refresh($optionid);

        $answer = $DB->get_record('booking_answers', [
            'optionid' => $optionid,
            'userid' => $userid,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
        ], '*', MUST_EXIST);
        $this->assertSame($start, (int) $answer->startdate);
        $this->assertSame($end, (int) $answer->enddate);
        $this->assertSame(0, $DB->count_records('booking_pending_data', ['optionid' => $optionid, 'userid' => $userid]));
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
     * A priced fixed-slot booking option and a student.
     *
     * @return array [optionid, userid]
     */
    private function create_slot_option(): array {
        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $student = self::getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $plugingenerator->create_pricecategory((object) [
            'ordernum' => 1,
            'name' => 'default',
            'identifier' => 'default',
            'defaultvalue' => 10.0,
            'pricecatsortorder' => 1,
        ]);

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Slot option',
            'course' => $course->id,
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
            'slot_custom_start_interval_minutes' => 30,
            'slot_opening_time' => '08:00',
            'slot_closing_time' => '18:00',
            'slot_valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'slot_valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'slot_max_participants_per_slot' => 5,
            'slot_max_slots_per_user' => 1,
            'slot_booking_view_mode' => 'list',
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
            'slot_allow_self_rebooking' => 0,
            'slot_change_deadline_minutes' => '',
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }

        $option = $plugingenerator->create_option((object) $record);
        singleton_service::destroy_instance();

        return [(int) $option->id, (int) $student->id];
    }
}
