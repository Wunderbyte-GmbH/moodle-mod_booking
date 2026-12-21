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
 * Tests for booking option events.
 *
 * @package mod_booking
 * @category test
 * @copyright 2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @author 2025 Magdalena Holczik
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\tests\booking_advanced_testcase;
use cache;
use context_course;
use coding_exception;
use mod_booking_generator;
use mod_booking\bo_availability\bo_info;
use tool_mocktesttime\time_mock;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once($CFG->dirroot . '/mod/booking/classes/price.php');

/**
 * Class handling tests for booking options.
 *
 * @package mod_booking
 * @category test
 * @copyright 2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 */
final class booking_groupenrolment_test extends booking_advanced_testcase {
    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        time_mock::set_mock_time(strtotime('now'));
        singleton_service::destroy_instance();
    }

    /**
     * Test booking, cancelation, option has started etc.
     *
     * @covers \mod_booking\booking_option::enrol_user
     *
     * @param array $data
     * @throws \coding_exception
     * @throws \dml_exception
     *
     * @dataProvider booking_common_settings_provider
     */
    public function test_group_enrolment(array $data): void {
        global $DB, $CFG;

        $standarddata = self::provide_standard_data();

        $this->setAdminUser();

        // Coursesettings.
        $courses = [];
        foreach ($data['coursesettings'] as $shortname => $courssettings) {
            $course = $this->getDataGenerator()->create_course($courssettings); // Usually 1 course is sufficient.
            $courses[$shortname] = $course;
        };
        $users = [];
        foreach ($standarddata['users'] as $user) {
            // Standard params of users can be overwritten in testdata.
            $params = isset($data['usersettings'][$user['name']])
                ? $data['usersettings'][$user['name']] : ($standarddata['users']['params'] ?? []);
            $users[$user['name']] = $this->getDataGenerator()->create_user($params);
        }

        // Create the groups as defined and apply settings as defined.
        $groupstoenrolto = $data['bookingsettings']['addtogroupofcurrentcourse'] ?? [];
        if (isset($data['additionalsettings']['existingcoursegroups'])) {
            foreach ($data['additionalsettings']['existingcoursegroups'] as $groupname) {
                $group = $this->getDataGenerator()->create_group([
                    'courseid' => $course->id,
                    'name' => $groupname,
                ]);
                if (in_array($groupname, $data['additionalsettings']['groupstobookinto'])) {
                    $groupstoenrolto[] = $group->id;
                }
            }
        }
        $data['bookingsettings']['addtogroupofcurrentcourse'] = $groupstoenrolto;

        // Fetch standarddata for booking.
        $bdata = $standarddata['booking'];
        if (isset($data['bookingsettings'])) {
            foreach ($data['bookingsettings'] as $key => $value) {
                $bdata[$key] = $value;
            }
        }

        $bdata['course'] = $course->id;
        $bdata['bookingmanager'] = $users["bookingmanager"]->username;
        $booking = $this->getDataGenerator()->create_module('booking', $bdata);

        // Check if groups were created correctly.
        $groupsincoursecreated = groups_get_all_groups($booking->course);
        $this->assertEquals(count($data['additionalsettings']['existingcoursegroups']), count($groupsincoursecreated));

        // For the moment, we enrol all users in course, this can be adapted if needed.
        foreach ($users as $user) {
            $this->getDataGenerator()->enrol_user($user->id, $course->id);
        }

        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');

        $option = $standarddata['option'];
        if (isset($data['optionsettings'])) {
            foreach ($data['optionsettings'] as $setting) {
                foreach ($setting as $key => $value) {
                    $option[$key] = $value;
                }
            }
        }

        $option['bookingid'] = $booking->id;
        $option['courseid'] = $course->id;

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option1 = $plugingenerator->create_option((object) $option);

        // Set pluginsettings.
        if (isset($data['pluginsettings'])) {
            foreach ($data['pluginsettings'] as $pluginsetting) {
                set_config($pluginsetting['key'], $pluginsetting['value'], $pluginsetting['component']);
            }
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($option1->id);

        // So far for the basic setup.
        // Now proceed to specific logic of the testcase.

        // Try to book again with user1.
        $student1 = $users['student1'];
        $this->setUser($users['student1']);
        // Book the first user without any problem.
        $boinfo = new bo_info($settings);
        $result = booking_bookit::bookit('option', $settings->id, $student1->id);
        $result = booking_bookit::bookit('option', $settings->id, $student1->id);
        [$id, $isavailable, $description] = $boinfo->is_available($settings->id, $student1->id, true);
        $this->assertEquals(MOD_BOOKING_BO_COND_ALREADYBOOKED, $id);

        foreach ($groupsincoursecreated as $id => $group) {
            if (in_array($id, $data['bookingsettings']['addtogroupofcurrentcourse'])) {
                $this->assertTrue(groups_is_member($id, $student1->id));
            }
        }

        if (
            isset($data['bookingsettings']['addtogroupofcurrentcourse'])
            && in_array(MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION, $data['bookingsettings']['addtogroupofcurrentcourse'])
        ) {
            // We expect a new group to be created.
            $groupsincourseafterenrolment = groups_get_all_groups($booking->course);
            $noldgroups = count($groupsincoursecreated);
            $nnewgroups = count($groupsincourseafterenrolment);
            $this->assertFalse($nnewgroups == $noldgroups);
            $this->assertTrue($nnewgroups == ($noldgroups + 1));
        }

        // Additional user books option.
        $student2 = $users['student2'];
        $this->setUser($student2);

        $result = booking_bookit::bookit('option', $settings->id, $student2->id);
        $result = booking_bookit::bookit('option', $settings->id, $student2->id);
        [$id, $isavailable, $description] = $boinfo->is_available($settings->id, $student2->id, true);
        $this->assertEquals(MOD_BOOKING_BO_COND_ALREADYBOOKED, $id);

        // Both students booked the same option, so they have to be members of exactly the same groups.
        foreach (groups_get_all_groups($booking->course) as $gid => $group) {
            $this->assertEquals(groups_is_member($gid, $student1->id), groups_is_member($gid, $student2->id));
        }
        $newgroups = groups_get_all_groups($booking->course);
        // No additional group should be created.
        if (
            isset($data['bookingsettings']['addtogroupofcurrentcourse'])
            && in_array(MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION, $data['bookingsettings']['addtogroupofcurrentcourse'])
        ) {
            $this->assertTrue(count($newgroups) == $nnewgroups);
        }

        // Cancel user to check, if group enrolment is deleted as well.
        $result = booking_bookit::bookit('option', $settings->id, $student2->id);
        $result = booking_bookit::bookit('option', $settings->id, $student2->id);

        $groupsofcourse = groups_get_all_groups($booking->course);
        foreach ($groupsofcourse as $group) {
            $members = groups_get_members($group->id);
            if (!empty($data['bookingsettings']['unenrolfromgroupofcurrentcourse'])) {
                if (str_contains($group->idnumber, MOD_BOOKING_ENROL_GROUPTYPE_SOURCECOURSE)) {
                    // The cancelled user was removed from the group created for the booking option.
                    $this->assertArrayNotHasKey($student2->id, $members);
                }
                if (in_array($group->id, $data['bookingsettings']['addtogroupofcurrentcourse'])) {
                    // The cancelled user was removed from the selected group(s) as well,
                    // while the still booked user remains a member.
                    $this->assertArrayNotHasKey($student2->id, $members);
                    $this->assertArrayHasKey($student1->id, $members);
                }
            } else if (in_array($group->id, $data['bookingsettings']['addtogroupofcurrentcourse'])) {
                // Without the unenrol setting, the cancelled user stays in the group.
                $this->assertArrayHasKey($student2->id, $members);
            }
        }
    }

    /**
     * Data provider for condition_bookingpolicy_test
     *
     * @return array
     * @throws \UnexpectedValueException
     */
    public static function booking_common_settings_provider(): array {
        return [
            'enroltoonegroupincourse' => [
                [
                    'coursesettings' => [
                        'firstcourse' => [
                            'enablecompletion' => 1,
                        ],
                    ],
                    'bookingsettings' => [
                        'cancancelbook' => 1,
                    ],
                    'additionalsettings' => [
                        'existingcoursegroups' => [
                            'booked',
                            'othergroup',
                        ],
                        'groupstobookinto' => [ // We need this to mock the setting of the booking.
                            'booked',
                        ],
                    ],
                ],
            ],
            'enroltomultiplegroupsincourse' => [
                [
                    'coursesettings' => [
                        'firstcourse' => [
                            'enablecompletion' => 1,
                        ],
                    ],
                    'bookingsettings' => [
                        'addtogroupofcurrentcourse' => [], // In this test, we uns only one booking instance.
                        'cancancelbook' => 1,
                    ],
                    'additionalsettings' => [
                        'existingcoursegroups' => [
                            'booked',
                            'alsobooked',
                            'alsobooked',
                            'othergroup',
                        ],
                        'groupstobookinto' => [ // We need this to mock the setting of the booking.
                            'booked',
                            'alsobooked',
                        ],
                    ],
                ],
            ],
            'enroltogroupofoptionandunenrol' => [
                [
                    'coursesettings' => [
                        'firstcourse' => [
                            'enablecompletion' => 1,
                        ],
                    ],
                    'bookingsettings' => [
                        'addtogroupofcurrentcourse' => [
                            MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION,
                        ], // In this test, we uns only one booking instance.
                        'cancancelbook' => 1,
                        'unenrolfromgroupofcurrentcourse' => "1",
                    ],
                    'additionalsettings' => [
                        'existingcoursegroups' => [
                            'booked',
                            'alsobooked',
                            'alsobooked',
                            'othergroup',
                        ],
                        'groupstobookinto' => [ // We need this to mock the setting of the booking.
                        ],
                    ],
                ],
            ],
            'enroltobothtypeofgroupsandunenrol' => [
                [
                    'coursesettings' => [
                        'firstcourse' => [
                            'enablecompletion' => 1,
                        ],
                    ],
                    'bookingsettings' => [
                        'addtogroupofcurrentcourse' => [
                            MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION,
                        ], // In this test, we uns only one booking instance.
                        'cancancelbook' => 1,
                        'unenrolfromgroupofcurrentcourse' => "1",
                    ],
                    'additionalsettings' => [
                        'existingcoursegroups' => [
                            'booked',
                            'alsobooked',
                            'alsobooked',
                            'othergroup',
                        ],
                        'groupstobookinto' => [
                            'booked',
                        ],
                    ],
                ],
            ],
            'enroltospecificgroupsandunenrol' => [
                [
                    'coursesettings' => [
                        'firstcourse' => [
                            'enablecompletion' => 1,
                        ],
                    ],
                    'bookingsettings' => [
                        'cancancelbook' => 1,
                        'unenrolfromgroupofcurrentcourse' => "1",
                    ],
                    'additionalsettings' => [
                        'existingcoursegroups' => [
                            'booked',
                            'alsobooked',
                            'othergroup',
                        ],
                        'groupstobookinto' => [
                            'booked',
                            'alsobooked',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * The multiselect value is stored as it is - including a combination of the
     * specific-group-per-option marker with fixed group ids. If the unenrol checkbox
     * is submitted unchecked, the setting must not be stored at all.
     *
     * @covers ::booking_add_instance
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_instance_settings_storage(): void {
        $this->setAdminUser();

        $standarddata = self::provide_standard_data();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id, 'name' => 'booked']);
        $bookingmanager = $this->getDataGenerator()->create_user();

        $bdata = $standarddata['booking'];
        $bdata['course'] = $course->id;
        $bdata['bookingmanager'] = $bookingmanager->username;

        // A combined selection of the option-group marker and a fixed group is kept as it is.
        $bdata['addtogroupofcurrentcourse'] = [MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION, $group->id];
        $bdata['unenrolfromgroupofcurrentcourse'] = 0;
        $booking1 = $this->getDataGenerator()->create_module('booking', $bdata);
        $this->assertEquals(
            [MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION, $group->id],
            (array) booking::get_value_of_json_by_key($booking1->id, 'addtogroupofcurrentcourse')
        );
        // Unchecked unenrol checkbox must not be stored as active setting.
        $this->assertEmpty(booking::get_value_of_json_by_key($booking1->id, 'unenrolfromgroupofcurrentcourse'));

        $bdata['name'] = 'Test 2';
        $bdata['addtogroupofcurrentcourse'] = [$group->id];
        $bdata['unenrolfromgroupofcurrentcourse'] = 1;
        $booking2 = $this->getDataGenerator()->create_module('booking', $bdata);
        $this->assertEquals(
            [$group->id],
            (array) booking::get_value_of_json_by_key($booking2->id, 'addtogroupofcurrentcourse')
        );
        $this->assertEquals(1, booking::get_value_of_json_by_key($booking2->id, 'unenrolfromgroupofcurrentcourse'));
    }

    /**
     * Groups selected in the instance settings are shared between all options of the instance.
     * The user must only be removed from them when the last active booking in the instance is cancelled.
     *
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_unenrol_from_selected_groups_after_last_booking(): void {
        $this->setAdminUser();

        $standarddata = self::provide_standard_data();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id, 'name' => 'booked']);
        $bookingmanager = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();

        $bdata = $standarddata['booking'];
        $bdata['course'] = $course->id;
        $bdata['bookingmanager'] = $bookingmanager->username;
        $bdata['cancancelbook'] = 1;
        $bdata['addtogroupofcurrentcourse'] = [$group->id];
        $bdata['unenrolfromgroupofcurrentcourse'] = "1";
        $booking = $this->getDataGenerator()->create_module('booking', $bdata);

        $this->getDataGenerator()->enrol_user($student->id, $course->id);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $standarddata['option'];
        $option['bookingid'] = $booking->id;
        $option['courseid'] = $course->id;
        $option1 = $plugingenerator->create_option((object) $option);
        $option['text'] = 'Test option2';
        $option2 = $plugingenerator->create_option((object) $option);

        $settings1 = singleton_service::get_instance_of_booking_option_settings($option1->id);
        $settings2 = singleton_service::get_instance_of_booking_option_settings($option2->id);

        // Book both options with the student.
        $this->setUser($student);
        booking_bookit::bookit('option', $settings1->id, $student->id);
        booking_bookit::bookit('option', $settings1->id, $student->id);
        booking_bookit::bookit('option', $settings2->id, $student->id);
        booking_bookit::bookit('option', $settings2->id, $student->id);
        $this->assertTrue(groups_is_member($group->id, $student->id));

        // Cancel the first booking: another active booking is left, so the membership remains.
        booking_bookit::bookit('option', $settings1->id, $student->id);
        booking_bookit::bookit('option', $settings1->id, $student->id);
        $this->assertTrue(groups_is_member($group->id, $student->id));

        // Cancel the second booking: no active booking left, so the user is removed from the group.
        booking_bookit::bookit('option', $settings2->id, $student->id);
        booking_bookit::bookit('option', $settings2->id, $student->id);
        $this->assertFalse(groups_is_member($group->id, $student->id));
    }

    /**
     * Manually selected group(s) of the connected course (stored in the option json):
     * booked users are enrolled in exactly these groups, and on cancellation they are
     * removed - keeping the course enrolment only while other group memberships exist
     * (like in the automatic mode).
     *
     * @covers \mod_booking\booking_option::enrol_user
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_manual_groups_of_connected_course(): void {
        global $DB;

        $this->setAdminUser();

        $standarddata = self::provide_standard_data();
        $course1 = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $course2 = $this->getDataGenerator()->create_course();
        $group1 = $this->getDataGenerator()->create_group(['courseid' => $course2->id, 'name' => 'manual1']);
        $group2 = $this->getDataGenerator()->create_group(['courseid' => $course2->id, 'name' => 'manual2']);
        $group3 = $this->getDataGenerator()->create_group(['courseid' => $course2->id, 'name' => 'other']);

        $bookingmanager = $this->getDataGenerator()->create_user();
        $student1 = $this->getDataGenerator()->create_user();
        $student2 = $this->getDataGenerator()->create_user();

        $bdata = $standarddata['booking'];
        $bdata['course'] = $course1->id;
        $bdata['bookingmanager'] = $bookingmanager->username;
        $bdata['cancancelbook'] = 1;
        $bdata['autoenrol'] = 1;
        $bdata['addtogroup'] = 0;
        $booking = $this->getDataGenerator()->create_module('booking', $bdata);

        $this->getDataGenerator()->enrol_user($student1->id, $course1->id);
        $this->getDataGenerator()->enrol_user($student2->id, $course1->id);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $standarddata['option'];
        $option['bookingid'] = $booking->id;
        $option['courseid'] = $course2->id;
        $option['enrolmentstatus'] = 2; // Enrol users immediately on booking.
        $option1 = $plugingenerator->create_option((object) $option);

        // Select two of the three course groups manually (as the option form would store it).
        $DB->set_field(
            'booking_options',
            'json',
            json_encode(['addtogroupsofconnectedcourse' => [$group1->id, $group2->id]]),
            ['id' => $option1->id]
        );
        \cache::make('mod_booking', 'bookingoptionsettings')->delete($option1->id);
        singleton_service::destroy_instance();

        $settings = singleton_service::get_instance_of_booking_option_settings($option1->id);
        $coursecontext = \context_course::instance($course2->id);

        // Book student1: enrolled in the connected course and member of the two selected groups.
        $this->setUser($student1);
        booking_bookit::bookit('option', $settings->id, $student1->id);
        booking_bookit::bookit('option', $settings->id, $student1->id);
        $this->assertTrue(is_enrolled($coursecontext, $student1));
        $this->assertTrue(groups_is_member($group1->id, $student1->id));
        $this->assertTrue(groups_is_member($group2->id, $student1->id));
        $this->assertFalse(groups_is_member($group3->id, $student1->id));

        // Book student2 and additionally add them to another group manually.
        $this->setUser($student2);
        booking_bookit::bookit('option', $settings->id, $student2->id);
        booking_bookit::bookit('option', $settings->id, $student2->id);
        groups_add_member($group3->id, $student2->id);

        // Cancel student1: removed from the selected groups, and as no other group membership
        // is left, unenrolled from the connected course (like in the automatic mode).
        $this->setUser($student1);
        booking_bookit::bookit('option', $settings->id, $student1->id);
        booking_bookit::bookit('option', $settings->id, $student1->id);
        $this->assertFalse(groups_is_member($group1->id, $student1->id));
        $this->assertFalse(groups_is_member($group2->id, $student1->id));
        $this->assertFalse(is_enrolled($coursecontext, $student1));

        // Cancel student2: removed from the selected groups, but the membership in the other
        // group keeps the course enrolment.
        $this->setUser($student2);
        booking_bookit::bookit('option', $settings->id, $student2->id);
        booking_bookit::bookit('option', $settings->id, $student2->id);
        $this->assertFalse(groups_is_member($group1->id, $student2->id));
        $this->assertFalse(groups_is_member($group2->id, $student2->id));
        $this->assertTrue(groups_is_member($group3->id, $student2->id));
        $this->assertTrue(is_enrolled($coursecontext, $student2));
    }

    /**
     * While the instance setting "Automatically enrol users in group of connected course"
     * is active, a manual group selection stored in the option json is ignored: users are
     * enrolled in the automatically created group of the option instead.
     *
     * @covers \mod_booking\booking_option::enrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_manual_groups_ignored_with_automatic_group(): void {
        global $DB;

        $this->setAdminUser();

        $standarddata = self::provide_standard_data();
        $course1 = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $course2 = $this->getDataGenerator()->create_course();
        $group1 = $this->getDataGenerator()->create_group(['courseid' => $course2->id, 'name' => 'manual1']);

        $bookingmanager = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();

        $bdata = $standarddata['booking'];
        $bdata['course'] = $course1->id;
        $bdata['bookingmanager'] = $bookingmanager->username;
        $bdata['autoenrol'] = 1;
        $bdata['addtogroup'] = 1;
        $booking = $this->getDataGenerator()->create_module('booking', $bdata);

        $this->getDataGenerator()->enrol_user($student->id, $course1->id);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $standarddata['option'];
        $option['bookingid'] = $booking->id;
        $option['courseid'] = $course2->id;
        $option['enrolmentstatus'] = 2; // Enrol users immediately on booking.
        $option1 = $plugingenerator->create_option((object) $option);

        // A (stale) manual selection must not be applied while addtogroup is active.
        $DB->set_field(
            'booking_options',
            'json',
            json_encode(['addtogroupsofconnectedcourse' => [$group1->id]]),
            ['id' => $option1->id]
        );
        \cache::make('mod_booking', 'bookingoptionsettings')->delete($option1->id);
        singleton_service::destroy_instance();

        $settings = singleton_service::get_instance_of_booking_option_settings($option1->id);

        $this->setUser($student);
        booking_bookit::bookit('option', $settings->id, $student->id);
        booking_bookit::bookit('option', $settings->id, $student->id);

        $this->assertFalse(groups_is_member($group1->id, $student->id));
        $autogroupid = groups_get_group_by_name(
            $course2->id,
            "{$bdata['name']} - {$settings->text} ($option1->id)"
        );
        $this->assertNotEmpty($autogroupid);
        $this->assertTrue(groups_is_member($autogroupid, $student->id));
    }

    /**
     * Session change: a user leaves option A and gets option B instead. Whatever group mechanism,
     * enrolment situation, actor or order: afterwards the user is member of the group of B only,
     * and an enrolment the user had independently of booking is untouched.
     *
     * @covers \mod_booking\booking_option::enrol_user
     * @covers \mod_booking\booking_option::unenrol_user
     * @covers \mod_booking\booking_option::user_delete_response
     * @covers \mod_booking\booking_option::transfer_users_to_otheroption
     *
     * @param string $mode group mechanism, see session_change_provider()
     * @param string $preenrol none, self or manual: enrolment in the group course before booking
     * @param string $actor who changes the session and in which order
     * @throws \coding_exception
     * @throws \dml_exception
     *
     * @dataProvider session_change_provider
     */
    public function test_group_membership_after_session_change(string $mode, string $preenrol, string $actor): void {
        global $DB;

        $asuser = strpos($actor, 'user_') === 0;
        if ($mode === 'currentcourse_optiongroup' && $preenrol === 'none') {
            $this->markTestSkipped('Not a real case: group members of the booking course must be enrolled in it.');
        }
        if ($mode === 'addtogroup_samecourse' && $preenrol === 'none' && $asuser) {
            $this->markTestSkipped('Not a real case: a user booking by themselves is enrolled in the booking course.');
        }

        $s = $this->setup_session_change_scenario($mode, $preenrol);
        $student = $s['student'];

        // Users booking by themselves need access to the booking course. When the groups live in
        // another course, this enrolment does not touch what is tested.
        if ($asuser && $s['groupcourseid'] !== $s['bookingcourseid']) {
            $this->getDataGenerator()->enrol_user($student->id, $s['bookingcourseid']);
        }

        $book = function (int $optionid, bool $asuser) use ($student, $s) {
            singleton_service::destroy_instance();
            if ($asuser) {
                $this->setUser($student);
                booking_bookit::bookit('option', $optionid, $student->id);
                booking_bookit::bookit('option', $optionid, $student->id);
            } else {
                $this->setAdminUser();
                $bo = singleton_service::get_instance_of_booking_option($s['cmid'], $optionid);
                $bo->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);
            }
        };
        $cancel = function (int $optionid, bool $asuser) use ($student, $s) {
            singleton_service::destroy_instance();
            if ($asuser) {
                $this->setUser($student);
                booking_bookit::bookit('option', $optionid, $student->id);
                booking_bookit::bookit('option', $optionid, $student->id);
            } else {
                $this->setAdminUser();
                $bo = singleton_service::get_instance_of_booking_option($s['cmid'], $optionid);
                $bo->user_delete_response($student->id);
            }
        };

        $book($s['optiona'], $asuser);

        // Precondition: the booking of A made the user member of the group of A.
        $groupa = $this->session_change_group_of($s, $s['optiona']);
        $this->assertNotEmpty($groupa, 'Group of A must exist after booking A.');
        $this->assertTrue(groups_is_member($groupa, $student->id), 'Booking A must add the user to the group of A.');

        switch ($actor) {
            case 'user_cancel_then_book':
            case 'manager_cancel_then_book':
                $cancel($s['optiona'], $asuser);
                $book($s['optionb'], $asuser);
                break;
            case 'user_book_then_cancel':
            case 'manager_book_then_cancel':
                $book($s['optionb'], $asuser);
                $cancel($s['optiona'], $asuser);
                break;
            case 'manager_transfer':
                singleton_service::destroy_instance();
                $this->setAdminUser();
                $bo = singleton_service::get_instance_of_booking_option($s['cmid'], $s['optiona']);
                $result = $bo->transfer_users_to_otheroption($s['optionb'], [$student->id]);
                $this->assertTrue($result->success, 'Transfer must succeed.');
                break;
        }
        singleton_service::destroy_instance();

        $groupa = $this->session_change_group_of($s, $s['optiona']);
        $groupb = $this->session_change_group_of($s, $s['optionb']);
        $this->assertNotEmpty($groupb, 'Group of B must exist after booking B.');

        $usergroups = array_keys(groups_get_all_groups($s['groupcourseid'], $student->id));
        $this->assertFalse(groups_is_member($groupa, $student->id), 'User must no longer be member of the group of A.');
        $this->assertTrue(groups_is_member($groupb, $student->id), 'User must be member of the group of B.');
        $this->assertEquals([$groupb], $usergroups, 'Group of B must be the only group of the user.');

        if ($s['expectenrolled']) {
            $this->assertTrue(
                is_enrolled(context_course::instance($s['groupcourseid']), $student->id),
                'User must still be enrolled in the group course.'
            );
        }
        if (!empty($s['preenrolueid'])) {
            $this->assertTrue(
                $DB->record_exists('user_enrolments', ['id' => $s['preenrolueid']]),
                'The enrolment the user had before booking must not be removed.'
            );
        }
    }

    /**
     * Full matrix of group mechanism x previous enrolment x actor/order.
     *
     * @return array
     */
    public static function session_change_provider(): array {
        $modes = ['addtogroup', 'addtogroup_samecourse', 'currentcourse_optiongroup', 'selectedgroups'];
        $preenrols = ['none', 'self', 'manual'];
        $actors = [
            'user_cancel_then_book',
            'user_book_then_cancel',
            'manager_cancel_then_book',
            'manager_book_then_cancel',
            'manager_transfer',
        ];
        $cases = [];
        foreach ($modes as $mode) {
            foreach ($preenrols as $preenrol) {
                foreach ($actors as $actor) {
                    $cases["$mode / $preenrol / $actor"] = [$mode, $preenrol, $actor];
                }
            }
        }
        return $cases;
    }

    /**
     * The group the given option enrols into, read fresh from the DB.
     *
     * @param array $s scenario from setup_session_change_scenario()
     * @param int $optionid
     * @return int group id, 0 if none
     */
    private function session_change_group_of(array $s, int $optionid): int {
        global $DB;
        switch ($s['mode']) {
            case 'addtogroup':
            case 'addtogroup_samecourse':
                return (int) $DB->get_field('booking_options', 'groupid', ['id' => $optionid]);
            case 'currentcourse_optiongroup':
                $group = groups_get_group_by_idnumber(
                    $s['groupcourseid'],
                    MOD_BOOKING_ENROL_GROUPTYPE_SOURCECOURSE . $optionid
                );
                return $group ? (int) $group->id : 0;
            case 'selectedgroups':
                return $s['selectedgroups'][$optionid];
        }
        return 0;
    }

    /**
     * Creates courses, booking instance, options A and B and the student for a session change.
     *
     * @param string $mode
     * @param string $preenrol
     * @return array
     */
    private function setup_session_change_scenario(string $mode, string $preenrol): array {
        global $DB;

        $this->setAdminUser();
        $standarddata = self::provide_standard_data();
        $bookingcourse = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $connectedcourse = $this->getDataGenerator()->create_course();
        $bookingmanager = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();

        $bdata = $standarddata['booking'];
        $bdata['course'] = $bookingcourse->id;
        $bdata['bookingmanager'] = $bookingmanager->username;
        $bdata['cancancelbook'] = 1;

        $optioncourseid = 0;
        switch ($mode) {
            case 'addtogroup':
                $bdata['autoenrol'] = 1;
                $bdata['addtogroup'] = 1;
                $optioncourseid = $connectedcourse->id;
                $groupcourseid = $connectedcourse->id;
                break;
            case 'addtogroup_samecourse':
                $bdata['autoenrol'] = 1;
                $bdata['addtogroup'] = 1;
                $optioncourseid = $bookingcourse->id;
                $groupcourseid = $bookingcourse->id;
                break;
            case 'currentcourse_optiongroup':
                $bdata['addtogroupofcurrentcourse'] = [MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION];
                $bdata['unenrolfromgroupofcurrentcourse'] = "1";
                $groupcourseid = $bookingcourse->id;
                break;
            case 'selectedgroups':
                $bdata['autoenrol'] = 1;
                $bdata['addtogroup'] = 0;
                $optioncourseid = $connectedcourse->id;
                $groupcourseid = $connectedcourse->id;
                break;
            default:
                throw new coding_exception("Unknown mode $mode");
        }
        $booking = $this->getDataGenerator()->create_module('booking', $bdata);

        // Enrolment in the group course the user has independently of booking.
        $preenrolueid = 0;
        if ($preenrol !== 'none') {
            if ($preenrol === 'self') {
                $DB->set_field(
                    'enrol',
                    'status',
                    ENROL_INSTANCE_ENABLED,
                    ['courseid' => $groupcourseid, 'enrol' => 'self']
                );
            }
            $this->getDataGenerator()->enrol_user($student->id, $groupcourseid, 'student', $preenrol);
            $instance = $DB->get_record('enrol', ['courseid' => $groupcourseid, 'enrol' => $preenrol], '*', MUST_EXIST);
            $preenrolueid = (int) $DB->get_field(
                'user_enrolments',
                'id',
                ['enrolid' => $instance->id, 'userid' => $student->id],
                MUST_EXIST
            );
        }

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $standarddata['option'];
        $option['bookingid'] = $booking->id;
        $option['enrolmentstatus'] = 2; // Enrol users immediately on booking.
        unset($option['importing']); // Like the option form: the CSV import skips the group creation on save.
        if (!empty($optioncourseid)) {
            $option['courseid'] = $optioncourseid;
            $option['chooseorcreatecourse'] = 1; // As the option form stores a chosen course.
            $option['resetgroupid'] = 0;
        }
        $option['text'] = 'Session A';
        $optiona = $plugingenerator->create_option((object) $option);
        $option['text'] = 'Session B';
        $optionb = $plugingenerator->create_option((object) $option);

        $selectedgroups = [];
        if ($mode === 'selectedgroups') {
            foreach ([$optiona, $optionb] as $opt) {
                $group = $this->getDataGenerator()->create_group(['courseid' => $groupcourseid, 'name' => 'G ' . $opt->id]);
                $selectedgroups[$opt->id] = (int) $group->id;
                $DB->set_field(
                    'booking_options',
                    'json',
                    json_encode(['addtogroupsofconnectedcourse' => [$group->id]]),
                    ['id' => $opt->id]
                );
                cache::make('mod_booking', 'bookingoptionsettings')->delete($opt->id);
            }
        }
        singleton_service::destroy_instance();
        $settings = singleton_service::get_instance_of_booking_option_settings($optiona->id);

        return [
            'mode' => $mode,
            'student' => $student,
            'cmid' => (int) $settings->cmid,
            'optiona' => (int) $optiona->id,
            'optionb' => (int) $optionb->id,
            'groupcourseid' => (int) $groupcourseid,
            'bookingcourseid' => (int) $bookingcourse->id,
            'selectedgroups' => $selectedgroups,
            'preenrolueid' => $preenrolueid,
            // Without a connected course and a previous enrolment, booking never enrols the user.
            'expectenrolled' => !empty($optioncourseid) || $preenrol !== 'none',
        ];
    }

    /**
     * H3: the group of the connected course was deleted and is recreated by the next booking.
     * Cancelling must remove the user from the recreated group, not from the stale group id.
     *
     * @covers \mod_booking\booking_option::create_group
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_group_removed_after_group_recreated_at_booking(): void {
        global $DB;

        $this->setAdminUser();
        $standarddata = self::provide_standard_data();
        $course1 = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $course2 = $this->getDataGenerator()->create_course();
        $othergroup = $this->getDataGenerator()->create_group(['courseid' => $course2->id, 'name' => 'other']);
        $bookingmanager = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course1->id);

        $bdata = $standarddata['booking'];
        $bdata['course'] = $course1->id;
        $bdata['bookingmanager'] = $bookingmanager->username;
        $bdata['cancancelbook'] = 1;
        $bdata['autoenrol'] = 1;
        $bdata['addtogroup'] = 1;
        $booking = $this->getDataGenerator()->create_module('booking', $bdata);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $standarddata['option'];
        $option['bookingid'] = $booking->id;
        $option['courseid'] = $course2->id;
        $option['chooseorcreatecourse'] = 1; // As the option form stores a chosen course.
        $option['resetgroupid'] = 0;
        unset($option['importing']); // Like the option form: the group is created on save.
        $option['enrolmentstatus'] = 2;
        $option1 = $plugingenerator->create_option((object) $option);

        $oldgroupid = (int) $DB->get_field('booking_options', 'groupid', ['id' => $option1->id]);
        $this->assertNotEmpty($oldgroupid);
        groups_delete_group($oldgroupid);

        // A second group keeps the user above one membership, so the removal path is taken.
        $settings = singleton_service::get_instance_of_booking_option_settings($option1->id);
        $this->setUser($student);
        booking_bookit::bookit('option', $settings->id, $student->id);
        booking_bookit::bookit('option', $settings->id, $student->id);
        groups_add_member($othergroup->id, $student->id);

        $newgroupid = (int) $DB->get_field('booking_options', 'groupid', ['id' => $option1->id]);
        $this->assertNotEquals($oldgroupid, $newgroupid, 'Booking must recreate the deleted group.');
        $this->assertTrue(groups_is_member($newgroupid, $student->id));

        singleton_service::destroy_instance();
        booking_bookit::bookit('option', $settings->id, $student->id);
        booking_bookit::bookit('option', $settings->id, $student->id);

        $this->assertFalse(groups_is_member($newgroupid, $student->id), 'User must be removed from the recreated group.');
        $this->assertTrue(groups_is_member($othergroup->id, $student->id));
    }

    /**
     * H3b: options imported by CSV ('importing') get no group on save, so the groups of the
     * connected course are created at the first booking. The user books B, then cancels A:
     * the user must stay member of the group of B.
     *
     * @covers \mod_booking\booking_option::create_group
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_imported_options_group_created_at_booking_book_then_cancel(): void {
        global $DB;

        $this->setAdminUser();
        $standarddata = self::provide_standard_data();
        $course1 = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $course2 = $this->getDataGenerator()->create_course();
        $bookingmanager = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();

        $bdata = $standarddata['booking'];
        $bdata['course'] = $course1->id;
        $bdata['bookingmanager'] = $bookingmanager->username;
        $bdata['autoenrol'] = 1;
        $bdata['addtogroup'] = 1;
        $booking = $this->getDataGenerator()->create_module('booking', $bdata);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $standarddata['option']; // Contains 'importing' => 1, like the CSV import.
        $option['bookingid'] = $booking->id;
        $option['courseid'] = $course2->id;
        $option['enrolmentstatus'] = 2;
        $option['text'] = 'Session A';
        $optiona = $plugingenerator->create_option((object) $option);
        $option['text'] = 'Session B';
        $optionb = $plugingenerator->create_option((object) $option);

        // Imported options have no group yet.
        singleton_service::destroy_instance();
        $this->assertEmpty($DB->get_field('booking_options', 'groupid', ['id' => $optiona->id]));

        $settings = singleton_service::get_instance_of_booking_option_settings($optiona->id);
        $boa = singleton_service::get_instance_of_booking_option($settings->cmid, $optiona->id);
        $boa->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);
        singleton_service::destroy_instance();
        $bob = singleton_service::get_instance_of_booking_option($settings->cmid, $optionb->id);
        $bob->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);

        $groupa = (int) $DB->get_field('booking_options', 'groupid', ['id' => $optiona->id]);
        $groupb = (int) $DB->get_field('booking_options', 'groupid', ['id' => $optionb->id]);
        $this->assertTrue(groups_is_member($groupa, $student->id));
        $this->assertTrue(groups_is_member($groupb, $student->id));

        singleton_service::destroy_instance();
        $boa = singleton_service::get_instance_of_booking_option($settings->cmid, $optiona->id);
        $boa->user_delete_response($student->id);

        $this->assertFalse(groups_is_member($groupa, $student->id), 'User must leave the group of A.');
        $this->assertTrue(groups_is_member($groupb, $student->id), 'User must stay member of the group of B.');
        $this->assertTrue(is_enrolled(context_course::instance($course2->id), $student->id), 'User must stay enrolled.');
    }

    /**
     * H4: a manager enrols a booked user by hand (enrol button) while autoenrol is off.
     * Cancelling the booking must remove the group membership added by that enrolment.
     *
     * @covers \mod_booking\booking_option::enrol_user
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_manual_enrol_button_without_autoenrol(): void {
        global $DB;

        $this->setAdminUser();
        $standarddata = self::provide_standard_data();
        $course1 = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $course2 = $this->getDataGenerator()->create_course();
        $bookingmanager = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();

        $bdata = $standarddata['booking'];
        $bdata['course'] = $course1->id;
        $bdata['bookingmanager'] = $bookingmanager->username;
        $bdata['autoenrol'] = 0;
        $bdata['addtogroup'] = 1;
        $booking = $this->getDataGenerator()->create_module('booking', $bdata);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $standarddata['option'];
        $option['bookingid'] = $booking->id;
        $option['courseid'] = $course2->id;
        $option['chooseorcreatecourse'] = 1; // As the option form stores a chosen course.
        $option['resetgroupid'] = 0;
        $option['enrolmentstatus'] = 2;
        $option1 = $plugingenerator->create_option((object) $option);
        $settings = singleton_service::get_instance_of_booking_option_settings($option1->id);

        $bo = singleton_service::get_instance_of_booking_option($settings->cmid, $option1->id);
        $bo->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);
        $bo->enrol_user($student->id, true);

        $groupid = (int) $DB->get_field('booking_options', 'groupid', ['id' => $option1->id]);
        $this->assertTrue(groups_is_member($groupid, $student->id), 'Enrol button must add the user to the group.');

        singleton_service::destroy_instance();
        $bo = singleton_service::get_instance_of_booking_option($settings->cmid, $option1->id);
        $bo->user_delete_response($student->id);

        $this->assertFalse(groups_is_member($groupid, $student->id), 'Cancelling must remove the group membership.');
    }

    /**
     * H5 (by design): with "unenrol from group of current course" off, the option group
     * membership in the current course is kept after cancelling. Documents the configuration cause.
     *
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_currentcourse_group_kept_when_unenrol_flag_off(): void {
        $this->setAdminUser();
        $standarddata = self::provide_standard_data();
        $course1 = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $bookingmanager = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course1->id);

        $bdata = $standarddata['booking'];
        $bdata['course'] = $course1->id;
        $bdata['bookingmanager'] = $bookingmanager->username;
        $bdata['cancancelbook'] = 1;
        $bdata['addtogroupofcurrentcourse'] = [MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION];
        $bdata['unenrolfromgroupofcurrentcourse'] = 0;
        $booking = $this->getDataGenerator()->create_module('booking', $bdata);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $standarddata['option'];
        $option['bookingid'] = $booking->id;
        $option['enrolmentstatus'] = 2;
        $option1 = $plugingenerator->create_option((object) $option);
        $settings = singleton_service::get_instance_of_booking_option_settings($option1->id);

        $this->setUser($student);
        booking_bookit::bookit('option', $settings->id, $student->id);
        booking_bookit::bookit('option', $settings->id, $student->id);
        $group = groups_get_group_by_idnumber($course1->id, MOD_BOOKING_ENROL_GROUPTYPE_SOURCECOURSE . $option1->id);
        $this->assertNotEmpty($group);
        $this->assertTrue(groups_is_member($group->id, $student->id));

        singleton_service::destroy_instance();
        booking_bookit::bookit('option', $settings->id, $student->id);
        booking_bookit::bookit('option', $settings->id, $student->id);

        $this->assertTrue(groups_is_member($group->id, $student->id), 'By design: membership kept when the flag is off.');
    }

    /**
     * The course enrolment made by a booking is handed over to a second booking with the same connected
     * course: it stays while one of them is active and is removed with the last one, in both orders.
     *
     * @covers \mod_booking\booking_option::enrol_user
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @param string $first the option that is cancelled first
     * @throws \coding_exception
     * @throws \dml_exception
     *
     * @dataProvider enrolment_handover_provider
     */
    public function test_enrolment_removed_with_last_booking_only(string $first): void {
        $s = $this->setup_session_change_scenario('addtogroup', 'none');
        $student = $s['student'];
        $context = context_course::instance($s['groupcourseid']);
        $second = $first === 'optiona' ? 'optionb' : 'optiona';

        foreach (['optiona', 'optionb'] as $key) {
            singleton_service::destroy_instance();
            $bo = singleton_service::get_instance_of_booking_option($s['cmid'], $s[$key]);
            $bo->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);
        }
        $this->assertTrue(is_enrolled($context, $student->id));

        singleton_service::destroy_instance();
        singleton_service::get_instance_of_booking_option($s['cmid'], $s[$first])->user_delete_response($student->id);
        $this->assertTrue(is_enrolled($context, $student->id), 'The other booking still needs the enrolment.');

        singleton_service::destroy_instance();
        singleton_service::get_instance_of_booking_option($s['cmid'], $s[$second])->user_delete_response($student->id);
        $this->assertFalse(is_enrolled($context, $student->id), 'The last booking takes the enrolment with it.');
        $this->assertEmpty(groups_get_all_groups($s['groupcourseid'], $student->id));
    }

    /**
     * Both orders of cancelling two bookings.
     *
     * @return array
     */
    public static function enrolment_handover_provider(): array {
        return [
            'first booking cancelled first' => ['optiona'],
            'second booking cancelled first' => ['optionb'],
        ];
    }

    /**
     * A user enrolled by hand before booking keeps this enrolment after the last booking was cancelled,
     * also when two bookings were active in between. A user enrolled by booking is unenrolled as before.
     *
     * @covers \mod_booking\booking_option::enrol_user
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_enrolment_from_before_booking_is_kept(): void {
        global $DB;

        $s = $this->setup_session_change_scenario('addtogroup', 'manual');
        $student = $s['student'];

        foreach (['optiona', 'optionb'] as $key) {
            singleton_service::destroy_instance();
            $bo = singleton_service::get_instance_of_booking_option($s['cmid'], $s[$key]);
            $bo->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);
        }
        foreach (['optiona', 'optionb'] as $key) {
            singleton_service::destroy_instance();
            singleton_service::get_instance_of_booking_option($s['cmid'], $s[$key])->user_delete_response($student->id);
        }

        $this->assertTrue($DB->record_exists('user_enrolments', ['id' => $s['preenrolueid']]));
        $this->assertEmpty(groups_get_all_groups($s['groupcourseid'], $student->id));

        // The enrol button on an answer that is enrolled already does not change who made the enrolment.
        $other = $this->getDataGenerator()->create_user();
        singleton_service::destroy_instance();
        $bo = singleton_service::get_instance_of_booking_option($s['cmid'], $s['optiona']);
        $bo->user_submit_response($other, 0, 0, 0, MOD_BOOKING_VERIFIED);
        $bo->enrol_user($other->id, true);
        $this->assertTrue(is_enrolled(context_course::instance($s['groupcourseid']), $other->id));
        singleton_service::destroy_instance();
        singleton_service::get_instance_of_booking_option($s['cmid'], $s['optiona'])->user_delete_response($other->id);
        $this->assertFalse(is_enrolled(context_course::instance($s['groupcourseid']), $other->id));
    }

    /**
     * Two options select the same group of the connected course. The user stays member of it while one
     * of the bookings is active, and leaves it with the last one.
     *
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_selected_group_shared_by_two_options(): void {
        global $DB;

        $s = $this->setup_session_change_scenario('selectedgroups', 'none');
        $student = $s['student'];
        $shared = $s['selectedgroups'][$s['optiona']];
        $ownb = $s['selectedgroups'][$s['optionb']];
        $DB->set_field(
            'booking_options',
            'json',
            json_encode(['addtogroupsofconnectedcourse' => [$shared, $ownb]]),
            ['id' => $s['optionb']]
        );
        cache::make('mod_booking', 'bookingoptionsettings')->delete($s['optionb']);

        foreach (['optiona', 'optionb'] as $key) {
            singleton_service::destroy_instance();
            $bo = singleton_service::get_instance_of_booking_option($s['cmid'], $s[$key]);
            $bo->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);
        }
        $this->assertTrue(groups_is_member($shared, $student->id));
        $this->assertTrue(groups_is_member($ownb, $student->id));

        singleton_service::destroy_instance();
        singleton_service::get_instance_of_booking_option($s['cmid'], $s['optiona'])->user_delete_response($student->id);
        $this->assertTrue(groups_is_member($shared, $student->id), 'The booking of B still adds the shared group.');
        $this->assertTrue(groups_is_member($ownb, $student->id));

        singleton_service::destroy_instance();
        singleton_service::get_instance_of_booking_option($s['cmid'], $s['optionb'])->user_delete_response($student->id);
        $this->assertFalse(groups_is_member($shared, $student->id));
        $this->assertFalse(groups_is_member($ownb, $student->id));
        $this->assertFalse(is_enrolled(context_course::instance($s['groupcourseid']), $student->id));
    }

    /**
     * The group of the option was deleted and nobody booked since. Cancelling must not fail on the
     * group id the option still holds, and the user keeps the other groups.
     *
     * @covers \mod_booking\booking_option::unenrol_user
     *
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_cancel_after_group_of_option_was_deleted(): void {
        global $DB;

        $s = $this->setup_session_change_scenario('addtogroup', 'none');
        $student = $s['student'];
        $othergroup = $this->getDataGenerator()->create_group(['courseid' => $s['groupcourseid']]);

        $bo = singleton_service::get_instance_of_booking_option($s['cmid'], $s['optiona']);
        $bo->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);
        groups_add_member($othergroup->id, $student->id);
        $secondgroup = $this->getDataGenerator()->create_group(['courseid' => $s['groupcourseid']]);
        groups_add_member($secondgroup->id, $student->id);
        groups_delete_group((int) $DB->get_field('booking_options', 'groupid', ['id' => $s['optiona']]));

        singleton_service::destroy_instance();
        $bo = singleton_service::get_instance_of_booking_option($s['cmid'], $s['optiona']);
        $this->assertTrue($bo->user_delete_response($student->id));
        $this->assertTrue(groups_is_member($othergroup->id, $student->id));
    }

    /**
     * Provides the data that's constant for the test.
     *
     * @return array
     *
     */
    private static function provide_standard_data(): array {
        return [
            'booking' => [ // In this test, we uns only one booking instance.
                'name' => 'Test',
                'eventtype' => 'Test event',
                'enablecompletion' => 1,
                'bookedtext' => ['text' => 'text'],
                'waitingtext' => ['text' => 'text'],
                'notifyemail' => ['text' => 'text'],
                'statuschangetext' => ['text' => 'text'],
                'deletedtext' => ['text' => 'text'],
                'pollurltext' => ['text' => 'text'],
                'pollurlteacherstext' => ['text' => 'text'],
                'notificationtext' => ['text' => 'text'],
                'userleave' => ['text' => 'text'],
                'tags' => '',
                'completion' => 2,
                'showviews' => ['mybooking,myoptions,showall,showactive,myinstitution'],
            ],
            'option' => [
                'text' => 'Test option1',
                'coursestarttime_0' => strtotime('+ 2 day', time()),
                'courseendtime_0' => strtotime('+ 3 day', time()),
                'importing' => 1,
                'useprice' => 0,
                'default' => 50, // Default price.
            ],
            'users' => [ // Number of entries corresponds to number of users.
                [
                    'name' => 'student1',
                    'params' => [],
                ],
                [
                    'name' => 'student2',
                    'params' => [],
                ],
                [
                    'name' => 'bookingmanager', // Bookingmanager always needs to be set.
                    'params' => [],
                ],
                [
                    'name' => 'teacher',
                    'params' => [],
                ],
            ],
        ];
    }
}
