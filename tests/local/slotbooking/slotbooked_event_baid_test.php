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

use mod_booking\event\bookinganswer_slotbooked;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * The slot booked event carries the id of the booking answer (GH-1737).
 *
 * The answer of the booking routine comes from the users on the list, whose id is the user id.
 * The event used that id as objectid and baid.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\booking_option::after_successful_booking_routine
 * @covers     \mod_booking\event\bookinganswer_slotbooked
 */
final class slotbooked_event_baid_test extends booking_advanced_testcase {
    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Booking a slot triggers the slot booked event with the answer id as objectid and baid.
     *
     * @return void
     */
    public function test_slotbooked_event_carries_answer_id(): void {
        global $DB;

        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $student = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        // Answers created before make answer ids and user ids differ.
        for ($i = 0; $i < 3; $i++) {
            $DB->insert_record('booking_answers', (object)[
                'bookingid' => $booking->id, 'optionid' => 0, 'userid' => 0, 'waitinglist' => 0,
                'timecreated' => time(), 'timemodified' => time(), 'json' => '',
            ]);
        }

        $record = [
            'bookingid' => $booking->id,
            'text' => 'GH1737 slots',
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => 'fixed',
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'slot_opening_time' => '09:00',
            'slot_closing_time' => '12:00',
            'slot_valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'slot_valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'slot_max_participants_per_slot' => 3,
            'slot_max_slots_per_user' => 2,
            'slot_booking_view_mode' => 'list',
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
            'slot_allow_self_rebooking' => 1,
            'slot_change_deadline_minutes' => '',
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }
        $option = $plugingenerator->create_option((object)$record);
        singleton_service::destroy_instance();
        $optionid = (int)$option->id;
        $userid = (int)$student->id;

        $openslot = null;
        foreach (slot_availability::get_slots_with_status($optionid, $userid) as $slot) {
            if (($slot['status'] ?? '') === 'open') {
                $openslot = $slot;
                break;
            }
        }
        $this->assertNotNull($openslot);

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $bookingoption = singleton_service::get_instance_of_booking_option($settings->cmid, $optionid);
        (new slotbookingstore($userid, $optionid))->set_slotbooking_data((object)[
            'slot_selection' => $openslot['start'] . ':' . $openslot['end'],
            'slot_teacher_selection' => '{}',
        ]);

        $sink = $this->redirectEvents();
        $result = $bookingoption->user_submit_response(
            singleton_service::get_instance_of_user($userid),
            0,
            0,
            0,
            MOD_BOOKING_VERIFIED
        );
        $events = $sink->get_events();
        $sink->close();
        $this->assertNotFalse($result);

        $baid = (int)$DB->get_field('booking_answers', 'id', ['optionid' => $optionid, 'userid' => $userid], MUST_EXIST);
        $this->assertNotSame($userid, $baid, 'Sanity check: answer id and user id must differ.');

        $slotevents = array_values(array_filter($events, fn($e) => $e instanceof bookinganswer_slotbooked));
        $this->assertCount(1, $slotevents);
        $this->assertSame($baid, (int)$slotevents[0]->objectid);
        $this->assertSame($baid, (int)$slotevents[0]->other['baid']);
        $this->assertSame($userid, (int)$slotevents[0]->relateduserid);
    }
}
