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
 * A booking form element that names the users of a booking books them directly with the places of the bundle.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\bo_availability\conditions\customform;
use mod_booking\fixtures\customformelement_fixture_users;
use mod_booking\local\customform\customformelements;
use mod_booking\local\mobile\customformstore;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once(__DIR__ . '/../../fixtures/customformelement_fixture_users.php');

/**
 * PHPUnit tests for booking the users an element names with the places of the bundle.
 *
 * @covers \mod_booking\enrollink
 * @covers \mod_booking\local\customform\customform_places
 */
final class slot_enrol_users_test extends booking_advanced_testcase {
    /** @var string answer key of the fixture element in the options of these tests */
    private const IDENTIFIER = 'customform_fixturechildren_1';

    /** @var int start of the slot all tests book */
    private int $start = 0;

    /** @var int end of the slot all tests book */
    private int $end = 0;

    /** @var \stdClass the course the option enrols its users in */
    private \stdClass $connectedcourse;

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // The bookings of the users run in an own transaction, which the reset by rollback would hide.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $this->start = strtotime('2050-01-07 09:00:00 UTC');
        $this->end = $this->start + (60 * MINSECS);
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
     * The buyer books for two other users: both get an own booking with the slot and a course
     * enrolment, the buyer holds no place and is not enrolled in the course.
     *
     * @return void
     */
    public function test_buyer_books_two_other_users(): void {
        global $DB;

        [$optionid, $cmid, [$buyer, $first, $second]] = $this->create_slot_option(2, 3);

        $erlid = $this->buy_for($optionid, $cmid, $buyer, [$first, $second]);

        foreach ([$first, $second] as $user) {
            $answer = $this->answer($optionid, $user);
            $this->assertSame((int)MOD_BOOKING_STATUSPARAM_BOOKED, (int)$answer->waitinglist);
            $this->assertSame(1, (int)$answer->places);
            $this->assertSame(
                [['start' => $this->start, 'end' => $this->end]],
                slot_answer::get_slot_data($answer)['slots']
            );
            $this->assertTrue($this->is_enrolled($user), 'Each user is enrolled in the course.');
        }
        $this->assertSame(0, (int)$this->answer($optionid, $buyer)->places);
        $this->assertFalse($this->is_enrolled($buyer), 'The buyer is not one of the users.');
        $this->assertSame(2, $this->occupancy($optionid));
        $this->assertSame(2, $DB->count_records('booking_enrollink_items', ['erlid' => $erlid, 'consumed' => 1]));
    }

    /**
     * The column of the element in the booking lists shows the names of the users, not their ids.
     * The names are read through the singleton: once the users are loaded, no further query runs.
     *
     * @covers \mod_booking\bo_availability\conditions\customform::get_customform_field_value
     * @return void
     */
    public function test_column_of_the_element_shows_the_names_of_the_users(): void {
        global $DB;

        [$optionid, $cmid, [$buyer, $first, $second]] = $this->create_slot_option(2, 3);
        $this->buy_for($optionid, $cmid, $buyer, [$first, $second]);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $buyeranswer = $this->answer($optionid, $buyer);

        $value = customform::get_customform_field_value($settings, $buyeranswer, 1);
        $this->assertSame(fullname($first) . ', ' . fullname($second), $value);

        $queries = $DB->perf_get_queries();
        customform::get_customform_field_value($settings, $buyeranswer, 1);
        $this->assertSame($queries, $DB->perf_get_queries(), 'The names come from the singleton.');
    }

    /**
     * On a slot with an examiner the users share the examiner of the buyer: booking the first user
     * does not make the examiner busy for the second one.
     *
     * @return void
     */
    public function test_users_share_the_examiner_of_the_buyer(): void {
        $examiner = self::getDataGenerator()->create_user();
        [$optionid, $cmid, [$buyer, $first, $second]] = $this->create_slot_option(3, 3, [
            'slot_add_examiners' => 1,
            'slot_teacher_pool' => [(int)$examiner->id],
            'slot_teachers_required' => 1,
        ]);

        $this->buy_for($optionid, $cmid, $buyer, [$first, $second], [(int)$examiner->id]);

        foreach ([$first, $second] as $user) {
            $answer = $this->answer($optionid, $user);
            $this->assertSame((int)MOD_BOOKING_STATUSPARAM_BOOKED, (int)$answer->waitinglist);
            $this->assertSame([(int)$examiner->id], array_map('intval', slot_answer::get_slot_data($answer)['teachers']));
            $this->assertTrue($this->is_enrolled($user));
        }
        $this->assertSame(0, (int)$this->answer($optionid, $buyer)->places);
    }

    /**
     * The buyer books for themselves and one other user: the buyer keeps one place and is enrolled.
     *
     * @return void
     */
    public function test_buyer_books_for_themselves_and_one_other_user(): void {
        [$optionid, $cmid, [$buyer, $other]] = $this->create_slot_option(2, 2);

        $this->buy_for($optionid, $cmid, $buyer, [$buyer, $other]);

        $this->assertSame(1, (int)$this->answer($optionid, $buyer)->places);
        $this->assertTrue($this->is_enrolled($buyer));
        $this->assertSame((int)MOD_BOOKING_STATUSPARAM_BOOKED, (int)$this->answer($optionid, $other)->waitinglist);
        $this->assertTrue($this->is_enrolled($other));
        $this->assertSame(2, $this->occupancy($optionid));
    }

    /**
     * One of the users cannot be booked: nobody is booked, and the buyer keeps all places.
     *
     * @return void
     */
    public function test_failed_booking_of_one_user_books_nobody(): void {
        global $DB;

        [$optionid, $cmid, [$buyer, $first]] = $this->create_slot_option(2, 2);
        $missing = (object)['id' => (int)$DB->get_field_sql('SELECT MAX(id) FROM {user}') + 1000];

        $erlid = $this->buy_for($optionid, $cmid, $buyer, [$first, $missing]);

        $this->assert_not_booked($optionid, $first);
        $this->assertSame(2, (int)$this->answer($optionid, $buyer)->places);
        $this->assertSame(0, $DB->count_records('booking_enrollink_items', ['erlid' => $erlid, 'consumed' => 1]));
        $this->assertSame(2, $this->occupancy($optionid));
        $this->assertFalse($this->is_enrolled($first));
    }

    /**
     * A user who is booked already is refused before anything is written.
     *
     * @return void
     */
    public function test_user_who_is_booked_already_is_refused(): void {
        global $DB;

        [$optionid, $cmid, [$buyer, $first, $second]] = $this->create_slot_option(3, 3);
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->create_answer(['optionid' => $optionid, 'userid' => $second->id, 'status' => 'force']);
        $this->reset_state($optionid);
        $this->assertTrue($DB->record_exists('booking_answers', ['optionid' => $optionid, 'userid' => $second->id]));

        $erlid = $this->buy_for($optionid, $cmid, $buyer, [$first, $second]);

        $this->assert_not_booked($optionid, $first);
        $this->assertSame(2, (int)$this->answer($optionid, $buyer)->places);
        $this->assertSame(0, $DB->count_records('booking_enrollink_items', ['erlid' => $erlid, 'consumed' => 1]));
    }

    /**
     * Whether the user is enrolled in the course of the option.
     *
     * @param \stdClass $user
     * @return bool
     */
    private function is_enrolled(\stdClass $user): bool {
        return is_enrolled(\context_course::instance($this->connectedcourse->id), (int)$user->id);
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
     * The buyer books the slot of this test for the given users and returns the id of the enrol link.
     *
     * @param int $optionid
     * @param int $cmid
     * @param \stdClass $buyer
     * @param \stdClass[] $users
     * @param int[] $examiners examiners the buyer chooses for the slot
     * @return string
     */
    private function buy_for(int $optionid, int $cmid, \stdClass $buyer, array $users, array $examiners = []): string {
        global $DB;

        $this->setUser($buyer);
        $customformstore = new customformstore((int)$buyer->id, $optionid);
        $customformstore->set_customform_data((object)[
            'id' => $optionid,
            'userid' => $buyer->id,
            self::IDENTIFIER => implode(',', array_map(fn($user) => (int)$user->id, $users)),
        ]);
        $key = $this->start . ':' . $this->end;
        $store = new slotbookingstore((int)$buyer->id, $optionid);
        $store->set_slotbooking_data((object)[
            'slot_selection' => $key,
            'slot_teacher_selection' => json_encode(empty($examiners) ? [] : [$key => $examiners]),
        ]);

        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $this->assertTrue($option->user_submit_response($buyer, 0, 0, 0, MOD_BOOKING_VERIFIED));
        $this->reset_state($optionid);

        return $DB->get_field('booking_enrollink_bundles', 'erlid', ['optionid' => $optionid], MUST_EXIST);
    }

    /**
     * Create a fixed slot booking option whose booking form names the users, and a connected course.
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
        $booking = $plugingenerator->create_instance(['course' => $course->id, 'autoenrol' => 1]);

        $users = [];
        for ($i = 0; $i < $students; $i++) {
            $user = self::getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
            $users[] = $user;
        }

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Enrol users slot test option ' . uniqid('', true),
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
