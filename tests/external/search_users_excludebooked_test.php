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
 * Tests for the user search of "Only specific user(s) are allowed to book" (mod_booking_search_users).
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\external;

use advanced_testcase;
use mod_booking\bo_availability\conditions\selectusers;
use mod_booking\option\fields\easy_availability_selectusers;
use mod_booking\singleton_service;
use mod_booking_generator;
use MoodleQuickForm;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("$CFG->dirroot/mod/booking/lib.php");

/**
 * The user search of the list of users who are allowed to book leaves out the users
 * who are already booked or on the waiting list of the option.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\external\search_users
 * @covers \mod_booking\booking::load_users
 * @covers \mod_booking\permissions::has_booking_editing_capability_in_context
 * @covers \mod_booking\bo_availability\conditions\selectusers::booked_users_sql
 * @covers \mod_booking\bo_availability\conditions\selectusers::search_attributes
 * @covers \mod_booking\bo_availability\conditions\selectusers::add_condition_to_mform
 * @covers \mod_booking\option\fields\easy_availability_selectusers::instance_form_definition
 */
final class search_users_excludebooked_test extends advanced_testcase {
    /** @var string The last name all test users share, used as the search query. */
    private const LASTNAME = 'Excludebookedtest';

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
    }

    /**
     * Tests tear down.
     */
    public function tearDown(): void {
        parent::tearDown();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * Booked users and users on the waiting list are left out, everyone else is still suggested.
     *
     * @return void
     */
    public function test_booked_and_waiting_users_are_left_out(): void {
        $this->setAdminUser();
        [$course, $option, $otheroption] = $this->create_options();
        [$booked, $waiting, $reserved, $bookedelsewhere, $free] = $this->create_users($course, 5);

        // Two places: a booking and a reservation in the shopping cart fill them, the next booking lands on the waiting list.
        $this->book($option, $booked);
        $this->book($option, $reserved, MOD_BOOKING_BO_SUBMIT_STATUS_ADDED_TO_CART);
        $this->book($option, $waiting);
        // A booking of another option does not count, and neither does the reservation.
        $this->book($otheroption, $bookedelsewhere);

        $answers = singleton_service::get_instance_of_booking_answers(
            singleton_service::get_instance_of_booking_option_settings($option->id)
        );
        $this->assertArrayHasKey($booked->id, $answers->get_usersonlist());
        $this->assertArrayHasKey($waiting->id, $answers->get_usersonwaitinglist());
        $this->assertArrayHasKey($reserved->id, $answers->get_usersreserved());

        // Without an option the search finds all of them, as before.
        $this->assertEqualsCanonicalizing(
            $this->ids($booked, $waiting, $reserved, $bookedelsewhere, $free),
            $this->search()
        );

        // For the option, the booked user and the one on the waiting list are left out.
        $this->assertEqualsCanonicalizing(
            $this->ids($reserved, $bookedelsewhere, $free),
            $this->search((int) $option->id)
        );

        // An option that does not exist filters nothing.
        $this->assertCount(5, $this->search((int) $option->id + 1000));
    }

    /**
     * The filter would tell who has booked, so it is only applied for users who may edit options of that instance.
     *
     * @return void
     */
    public function test_filter_needs_editing_capability_in_the_instance(): void {
        $this->setAdminUser();
        [$course, $option] = $this->create_options();
        [$booked, $free] = $this->create_users($course, 2);
        $this->book($option, $booked);

        // An editing teacher of the course gets the filtered list.
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->setUser($teacher);
        $this->assertSame($this->ids($free), $this->search((int) $option->id));

        // An editing teacher of another course may use the search, but learns nothing about this option.
        $othercourse = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_module('booking', ['course' => $othercourse->id]);
        $otherteacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($otherteacher->id, $othercourse->id, 'editingteacher');
        $this->setUser($otherteacher);
        $this->assertEqualsCanonicalizing($this->ids($booked, $free), $this->search((int) $option->id));
    }

    /**
     * Both option forms hand the id of the option to the search, a new option has nothing to leave out.
     *
     * @return void
     */
    public function test_forms_pass_the_option_to_the_search(): void {
        $this->setAdminUser();
        [, $option] = $this->create_options();
        $optionid = (int) $option->id;

        $mform = new MoodleQuickForm('optionform', 'post', '');
        selectusers::instance()->add_condition_to_mform($mform, $optionid);
        $this->assertEquals(
            $optionid,
            $mform->getElement('bo_cond_selectusers_userids')->getAttribute('data-excludebookedoptionid')
        );

        $mform = new MoodleQuickForm('newoptionform', 'post', '');
        selectusers::instance()->add_condition_to_mform($mform, 0);
        $this->assertNull($mform->getElement('bo_cond_selectusers_userids')->getAttribute('data-excludebookedoptionid'));

        $formdata = ['id' => $optionid];
        $mform = new MoodleQuickForm('easyform', 'post', '');
        easy_availability_selectusers::instance_form_definition($mform, $formdata, [], [], false);
        $this->assertEquals(
            $optionid,
            $mform->getElement('bo_cond_selectusers_userids')->getAttribute('data-excludebookedoptionid')
        );

        $formdata = [];
        $mform = new MoodleQuickForm('neweasyform', 'post', '');
        easy_availability_selectusers::instance_form_definition($mform, $formdata, [], [], false);
        $this->assertNull($mform->getElement('bo_cond_selectusers_userids')->getAttribute('data-excludebookedoptionid'));
    }

    /**
     * Runs the search for the test users and returns the ids found.
     *
     * @param int $optionid the option whose booked users are left out, 0 for none
     * @return array
     */
    private function search(int $optionid = 0): array {
        $result = search_users::execute(self::LASTNAME, $optionid);
        $this->assertSame('', $result['warnings']);
        return array_values(array_map(fn($user) => (int) $user->id, $result['list']));
    }

    /**
     * The ids of the given users as integers.
     *
     * @param stdClass ...$users
     * @return array
     */
    private function ids(stdClass ...$users): array {
        return array_map(fn($user) => (int) $user->id, $users);
    }

    /**
     * Books the user into the option, as far as there are places.
     *
     * @param stdClass $option
     * @param stdClass $user
     * @param int $status one of MOD_BOOKING_BO_SUBMIT_STATUS_*
     * @return void
     */
    private function book(stdClass $option, stdClass $user, int $status = MOD_BOOKING_BO_SUBMIT_STATUS_DEFAULT): void {
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $bookingoption = singleton_service::get_instance_of_booking_option($settings->cmid, $option->id);
        $bookingoption->user_submit_response($user, 0, 0, $status, MOD_BOOKING_VERIFIED);
        singleton_service::destroy_booking_answers($option->id);
    }

    /**
     * Creates students of the course who share the last name the tests search for.
     *
     * @param stdClass $course
     * @param int $count
     * @return array
     */
    private function create_users(stdClass $course, int $count): array {
        $users = [];
        for ($i = 0; $i < $count; $i++) {
            $user = $this->getDataGenerator()->create_user(['lastname' => self::LASTNAME]);
            $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
            $users[] = $user;
        }
        return $users;
    }

    /**
     * Creates a course with a booking instance and two options with two places and one waiting list place each.
     *
     * @return array course, option, other option
     */
    private function create_options(): array {
        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $options = [];
        foreach (['Option with bookings', 'Other option'] as $name) {
            $options[] = $plugingenerator->create_option((object) [
                'bookingid' => $booking->id,
                'courseid' => $course->id,
                'text' => $name,
                'chooseorcreatecourse' => 1,
                'maxanswers' => 2,
                'maxoverbooking' => 1,
            ]);
        }
        singleton_service::destroy_instance();

        return [$course, $options[0], $options[1]];
    }
}
