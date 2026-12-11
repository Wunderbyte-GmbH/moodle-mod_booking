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

namespace bookingextension_confirmation_supervisor;

use advanced_testcase;
use context_system;
use mod_booking\output\booked_users;
use mod_booking_generator;

/**
 * Tests for excluding booking options by a customfield value (shortname-not=value) in the shortcode supervisorteam.
 *
 * @package    bookingextension_confirmation_supervisor
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class supervisorteam_customfieldexclude_test extends advanced_testcase {
    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * Answers of booking options having the excluded value of a customfield are not listed in the team tables.
     * Booking options with another value or without a value are still listed.
     *
     * @covers \mod_booking\booking_answers\scopes\supervisorteam
     * @covers \mod_booking\booking_answers\scopes\supervisorteamreduced
     * @covers \mod_booking\output\booked_users
     *
     * @dataProvider scope_provider
     *
     * @param string $scope
     */
    public function test_customfieldexclude(string $scope): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/lib.php');

        $this->resetAfterTest(true);
        $this->setAdminUser();

        // The customfield of the booking options we filter by.
        $bookingcat = $this->getDataGenerator()->create_custom_field_category([
            'name' => 'BookCustomCat1',
            'component' => 'mod_booking',
            'area' => 'booking',
            'itemid' => 0,
            'contextid' => context_system::instance()->id,
        ]);
        $bookingcat->save();
        $bookingfield = $this->getDataGenerator()->create_custom_field([
            'categoryid' => $bookingcat->get('id'),
            'name' => 'Format',
            'shortname' => 'format',
            'type' => 'text',
            'configdata' => '',
        ]);
        $bookingfield->save();

        // The supervisor of a user is stored in a custom profile field.
        $categoryid = $DB->insert_record('user_info_category', (object)['name' => 'Test Category', 'sortorder' => 1]);
        $DB->insert_record('user_info_field', (object)[
            'shortname' => 'supervisor',
            'name' => 'Supervisor',
            'datatype' => 'text',
            'description' => '',
            'descriptionformat' => FORMAT_HTML,
            'categoryid' => $categoryid,
            'sortorder' => 1,
            'required' => 0,
            'locked' => 0,
            'visible' => 1,
            'forceunique' => 0,
            'signup' => 0,
            'defaultdata' => '',
            'defaultdataformat' => FORMAT_HTML,
        ]);
        set_config('supervisor', 'supervisor', 'bookingextension_confirmation_supervisor');

        $course = $this->getDataGenerator()->create_course();
        $supervisor = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($supervisor->id, $course->id, 'editingteacher');
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        profile_save_data((object)['id' => $student->id, 'profile_field_supervisor' => $supervisor->id]);

        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);

        /** @var mod_booking_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $formats = [
            'E-Learning option' => 'elearning',
            'Classroom option' => 'classroom',
            'Option without format' => null,
        ];
        foreach ($formats as $text => $format) {
            $record = (object)[
                'bookingid' => $booking->id,
                'text' => $text,
                'courseid' => $course->id,
                'chooseorcreatecourse' => 1,
            ];
            if ($format !== null) {
                $record->customfield_format = $format;
            }
            $option = $generator->create_option($record);
            $generator->create_answer(['optionid' => $option->id, 'userid' => $student->id]);
        }

        $this->setUser($supervisor);

        // Without the parameter, all the answers of the team are listed.
        $this->assertEqualsCanonicalizing(
            array_keys($formats),
            $this->get_option_names($scope, [])
        );

        // With the parameter, the booking option with the excluded value is gone.
        $this->assertEqualsCanonicalizing(
            ['Classroom option', 'Option without format'],
            $this->get_option_names($scope, ['format' => 'elearning'])
        );

        // A value no booking option has does not hide anything.
        $this->assertEqualsCanonicalizing(
            array_keys($formats),
            $this->get_option_names($scope, ['format' => 'webinar'])
        );
    }

    /**
     * Data provider for test_customfieldexclude.
     *
     * @return array
     */
    public static function scope_provider(): array {
        return [
            'supervisorteam' => ['supervisorteam'],
            'supervisorteamreduced' => ['supervisorteamreduced'],
        ];
    }

    /**
     * Returns the names of the booking options listed in the table of booked users.
     *
     * @param string $scope
     * @param array $customfieldexclude
     * @return array
     */
    private function get_option_names(string $scope, array $customfieldexclude): array {
        $bookedusers = new booked_users(
            $scope,
            0,
            false,
            false,
            false,
            false,
            false,
            false,
            false,
            false,
            0,
            false,
            [],
            false,
            100,
            false,
            false,
            $customfieldexclude
        );
        $table = $bookedusers->return_raw_table($scope, 0, MOD_BOOKING_STATUSPARAM_BOOKED);
        return array_values(array_map(fn($record) => $record->text, $table->rawdata));
    }
}
