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
 * Tests for the read access rules of the bookings tracker option/optiondate scopes.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use advanced_testcase;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\local\bookingstracker\report2_access;
use mod_booking\singleton_service;
use mod_booking_generator;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("$CFG->dirroot/mod/booking/lib.php");

/**
 * The option and optiondate scopes are readable by everyone who could open
 * the old report.php (teachers of the option, viewreports, readresponses)
 * plus updatebooking (the previous tracker audience). Write actions keep
 * their own capability checks.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class report2_access_test extends advanced_testcase {
    /**
     * Cleanup after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * Students without any report capability have no access; a non-editing
     * teacher (readresponses via archetype), a teacher of the option and an
     * admin have access - the same audience as the old report.php.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::has_option_scope_access
     */
    public function test_option_scope_access_matches_report_php_audience(): void {
        global $DB;

        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$options, $course] = $this->create_options(1);
        $settings = $options[0];
        $cmid = (int)$settings->cmid;
        $optionid = (int)$settings->id;

        // Student: no access.
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $this->assertFalse(report2_access::has_option_scope_access($cmid, $optionid));

        // Non-editing teacher: access via mod/booking:readresponses (archetype),
        // exactly like the report.php fallback.
        $courseteacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($courseteacher->id, $course->id, 'teacher');
        $this->setUser($courseteacher);
        $this->assertTrue(report2_access::has_option_scope_access($cmid, $optionid));

        // Teacher of the option (student role, booking_teachers record): access.
        $optionteacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($optionteacher->id, $course->id, 'student');
        $DB->insert_record('booking_teachers', (object)[
            'bookingid' => (int)$settings->bookingid,
            'optionid' => $optionid,
            'userid' => (int)$optionteacher->id,
        ]);
        booking_option::purge_cache_for_option($optionid);
        singleton_service::destroy_instance();
        $this->setUser($optionteacher);
        $this->assertTrue(report2_access::has_option_scope_access($cmid, $optionid));

        // Editing teacher: access (readresponses/updatebooking).
        $editingteacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($editingteacher->id, $course->id, 'editingteacher');
        $this->setUser($editingteacher);
        $this->assertTrue(report2_access::has_option_scope_access($cmid, $optionid));

        // Admin: access.
        $this->setAdminUser();
        $this->assertTrue(report2_access::has_option_scope_access($cmid, $optionid));
    }

    /**
     * A role carrying ONLY updatebooking grants access to ALL options of the
     * instances inside its assignment scope: assigned in the course, both
     * options of the instance are accessible but not an option of a foreign
     * instance; assigned system-wide, really all options are accessible.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::has_option_scope_access
     */
    public function test_updatebooking_grants_access_to_all_options_in_scope(): void {
        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$optionsa, $coursea] = $this->create_options(2);
        [$optionsb] = $this->create_options(1);

        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'onlyupdatebooking']);
        assign_capability('mod/booking:updatebooking', CAP_ALLOW, $roleid, \context_system::instance()->id, true);

        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, \context_course::instance($coursea->id)->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($user);

        // All options of instance A (course-level assignment) are accessible.
        foreach ($optionsa as $settings) {
            $this->assertTrue(
                report2_access::has_option_scope_access((int)$settings->cmid, (int)$settings->id)
            );
        }
        // The option of the foreign instance B is not.
        $this->assertFalse(
            report2_access::has_option_scope_access((int)$optionsb[0]->cmid, (int)$optionsb[0]->id)
        );

        // System-wide assignment: really all options are accessible.
        role_assign($roleid, $user->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue(
            report2_access::has_option_scope_access((int)$optionsb[0]->cmid, (int)$optionsb[0]->id)
        );
    }

    /**
     * Teacher access is scoped to the option booking_check_if_teacher()
     * returns true for: the teacher of option A can read A but not option B
     * of the same instance.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::has_option_scope_access
     */
    public function test_teacher_access_is_scoped_to_their_option(): void {
        global $DB;

        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$options, $course] = $this->create_options(2);
        [$optiona, $optionb] = $options;

        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'student');
        $DB->insert_record('booking_teachers', (object)[
            'bookingid' => (int)$optiona->bookingid,
            'optionid' => (int)$optiona->id,
            'userid' => (int)$teacher->id,
        ]);
        booking_option::purge_cache_for_option((int)$optiona->id);
        singleton_service::destroy_instance();
        $this->setUser($teacher);

        $this->assertTrue(booking_check_if_teacher((int)$optiona->id), 'Precondition: teacher of option A.');
        $this->assertFalse(booking_check_if_teacher((int)$optionb->id), 'Precondition: not teacher of option B.');

        $this->assertTrue(report2_access::has_option_scope_access((int)$optiona->cmid, (int)$optiona->id));
        $this->assertFalse(report2_access::has_option_scope_access((int)$optionb->cmid, (int)$optionb->id));
    }

    /**
     * Managebookedusers alone does NOT grant option scope access - not even
     * assigned system-wide. Only adding updatebooking (or being teacher of
     * the option) opens the option scope.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::has_option_scope_access
     */
    public function test_managebookedusers_alone_grants_no_option_scope_access(): void {
        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$options] = $this->create_options(1);
        $settings = $options[0];

        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'onlymanagebooked']);
        assign_capability('mod/booking:managebookedusers', CAP_ALLOW, $roleid, \context_system::instance()->id, true);

        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($user);

        $this->assertTrue(
            has_capability('mod/booking:managebookedusers', \context_module::instance((int)$settings->cmid)),
            'Precondition: the user holds managebookedusers system-wide.'
        );
        $this->assertFalse(
            booking_check_if_teacher((int)$settings->id),
            'Precondition: the user is not a teacher of the option.'
        );
        $this->assertFalse(
            report2_access::has_option_scope_access((int)$settings->cmid, (int)$settings->id),
            'managebookedusers alone must not grant option scope access.'
        );

        // Adding updatebooking to the same role opens the option scope.
        assign_capability('mod/booking:updatebooking', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertTrue(
            report2_access::has_option_scope_access((int)$settings->cmid, (int)$settings->id)
        );
    }

    /**
     * Responsible contacts count as teachers of the option (and get read
     * access) only when the responsiblecontactcanedit setting is active.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::has_option_scope_access
     */
    public function test_responsiblecontact_access_depends_on_config(): void {
        global $DB;

        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$options, $course] = $this->create_options(1);
        $settings = $options[0];

        $contact = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($contact->id, $course->id, 'student');
        $DB->set_field('booking_options', 'responsiblecontact', (string)$contact->id, ['id' => $settings->id]);
        booking_option::purge_cache_for_option((int)$settings->id);
        singleton_service::destroy_instance();
        $this->setUser($contact);

        set_config('responsiblecontactcanedit', 0, 'booking');
        $this->assertFalse(report2_access::has_option_scope_access((int)$settings->cmid, (int)$settings->id));

        set_config('responsiblecontactcanedit', 1, 'booking');
        $this->assertTrue(report2_access::has_option_scope_access((int)$settings->cmid, (int)$settings->id));
    }

    /**
     * The aggregated scopes open only for the assignment level of
     * managebookedusers: a module-level assignment opens only the instance
     * scope of that module, a course-level assignment opens course + its
     * instances but not the system scope, and only a global assignment opens
     * the system scope.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::has_system_scope_access
     * @covers \mod_booking\local\bookingstracker\report2_access::has_course_scope_access
     * @covers \mod_booking\local\bookingstracker\report2_access::has_instance_scope_access
     */
    public function test_aggregated_scope_access_matches_assignment_level(): void {
        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$options, $course] = $this->create_options(1);
        $cmid = (int)$options[0]->cmid;

        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'managebookedonly']);
        assign_capability('mod/booking:managebookedusers', CAP_ALLOW, $roleid, \context_system::instance()->id, true);

        // Module-level assignment: only the instance scope of THIS module.
        $moduleuser = $this->getDataGenerator()->create_user();
        role_assign($roleid, $moduleuser->id, \context_module::instance($cmid)->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($moduleuser);
        $this->assertTrue(report2_access::has_instance_scope_access($cmid));
        $this->assertFalse(
            report2_access::has_course_scope_access((int)$course->id),
            'A module-level assignment must not open the course scope.'
        );
        $this->assertFalse(
            report2_access::has_system_scope_access(),
            'A module-level assignment must not open the system scope.'
        );

        // Course-level assignment: course scope + the instances of the course,
        // but not the system scope.
        $courseuser = $this->getDataGenerator()->create_user();
        role_assign($roleid, $courseuser->id, \context_course::instance($course->id)->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($courseuser);
        $this->assertTrue(report2_access::has_course_scope_access((int)$course->id));
        $this->assertTrue(report2_access::has_instance_scope_access($cmid));
        $this->assertFalse(
            report2_access::has_system_scope_access(),
            'A course-level assignment must not open the system scope.'
        );

        // Global assignment: all three scopes.
        $globaluser = $this->getDataGenerator()->create_user();
        role_assign($roleid, $globaluser->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($globaluser);
        $this->assertTrue(report2_access::has_system_scope_access());
        $this->assertTrue(report2_access::has_course_scope_access((int)$course->id));
        $this->assertTrue(report2_access::has_instance_scope_access($cmid));
    }

    /**
     * Being a teacher of the booking option opens the option in the tracker, but not the sent messages and
     * the booking history: the teacher needs the capability of the section like everyone else. With the
     * capability in the booking instance, the sections of the options of the instance are open.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_sent_messages
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_booking_history
     */
    public function test_teacher_of_option_needs_capability_for_sections(): void {
        global $DB;

        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$options] = $this->create_options(2);
        [$optiona, $optionb] = $options;
        $optiondateida = $this->create_optiondate($optiona);
        $optiondateidb = $this->create_optiondate($optionb);

        // Not enrolled in the course, no role: only the record in booking_teachers.
        $teacher = $this->getDataGenerator()->create_user();
        $DB->insert_record('booking_teachers', (object)[
            'bookingid' => (int)$optiona->bookingid,
            'optionid' => (int)$optiona->id,
            'userid' => (int)$teacher->id,
        ]);
        booking_option::purge_cache_for_option((int)$optiona->id);
        singleton_service::destroy_instance();
        $this->setUser($teacher);

        // The teacher opens the option, but sees no section in any scope.
        $this->assertTrue(report2_access::has_option_scope_access((int)$optiona->cmid, (int)$optiona->id));
        $this->assert_sections(false, false, 'option', (int)$optiona->id);
        $this->assert_sections(false, false, 'optiondate', $optiondateida);
        $this->assert_sections(false, false, 'option', (int)$optionb->id);
        $this->assert_sections(false, false, 'optiondate', $optiondateidb);
        $this->assert_sections(false, false, 'instance', (int)$optiona->cmid);
        $this->assert_sections(false, false, 'system', 0);

        // One capability in the booking instance opens this section only.
        $this->setAdminUser();
        $modulecontext = \context_module::instance((int)$optiona->cmid);
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability(report2_access::CAP_VIEWSENTMESSAGES, CAP_ALLOW, $roleid, $modulecontext->id, true);
        role_assign($roleid, $teacher->id, $modulecontext->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($teacher);

        $this->assert_sections(true, false, 'option', (int)$optiona->id);
        $this->assert_sections(true, false, 'optiondate', $optiondateida);
        $this->assert_sections(false, false, 'system', 0);
    }

    /**
     * Responsible contacts count as teachers of the option with the setting responsiblecontactcanedit.
     * Like the teachers, they do not see the sections without the capability, whatever the setting.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_sent_messages
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_booking_history
     */
    public function test_responsiblecontact_needs_capability_for_sections(): void {
        global $DB;

        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$options] = $this->create_options(1);
        $settings = $options[0];

        $contact = $this->getDataGenerator()->create_user();
        $DB->set_field('booking_options', 'responsiblecontact', (string)$contact->id, ['id' => $settings->id]);
        booking_option::purge_cache_for_option((int)$settings->id);
        singleton_service::destroy_instance();
        $this->setUser($contact);

        set_config('responsiblecontactcanedit', 0, 'booking');
        $this->assert_sections(false, false, 'option', (int)$settings->id);

        set_config('responsiblecontactcanedit', 1, 'booking');
        $this->assertTrue(report2_access::has_option_scope_access((int)$settings->cmid, (int)$settings->id));
        $this->assert_sections(false, false, 'option', (int)$settings->id);
    }

    /**
     * No regression by the upgrade: a role without archetype that holds only ONE of the capabilities which
     * open the tracker gets both sections by grant_section_capabilities_to_report_roles(), in every scope.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::grant_section_capabilities_to_report_roles
     * @dataProvider report_capability_provider
     * @param string $capability
     */
    public function test_upgrade_grants_sections_to_roles_with_report_capability(string $capability): void {
        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$options, $course] = $this->create_options(1);
        $settings = $options[0];
        $optiondateid = $this->create_optiondate($settings);
        $syscontext = \context_system::instance();

        // A role without archetype gets nothing from the archetypes of the new capabilities.
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'onlyonereportcap']);
        assign_capability($capability, CAP_ALLOW, $roleid, $syscontext->id, true);
        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, $syscontext->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($user);

        $scopes = [
            ['option', (int)$settings->id],
            ['optiondate', $optiondateid],
            ['instance', (int)$settings->cmid],
            ['instanceanswers', (int)$settings->cmid],
            ['course', (int)$course->id],
            ['courseanswers', (int)$course->id],
            ['system', 0],
            ['systemanswers', 0],
        ];
        foreach ($scopes as [$scope, $scopeid]) {
            $this->assert_sections(false, false, $scope, $scopeid);
        }

        $this->assertGreaterThan(0, report2_access::grant_section_capabilities_to_report_roles());
        accesslib_clear_all_caches_for_unit_testing();

        foreach ($scopes as [$scope, $scopeid]) {
            $this->assert_sections(true, true, $scope, $scopeid);
        }
    }

    /**
     * The capabilities that open the tracker.
     *
     * @return array
     */
    public static function report_capability_provider(): array {
        $data = [];
        foreach (report2_access::REPORTCAPABILITIES as $capability) {
            $data[$capability] = [$capability];
        }
        return $data;
    }

    /**
     * The upgrade copies overrides as well: a role that is allowed a report capability only by an override
     * in a course gets the sections in this course, and nowhere else.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::grant_section_capabilities_to_report_roles
     */
    public function test_upgrade_copies_overrides_in_their_context(): void {
        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$optionsa, $coursea] = $this->create_options(1);
        [$optionsb, $courseb] = $this->create_options(1);
        $syscontext = \context_system::instance();

        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'overrideonly']);
        assign_capability(
            'mod/booking:managebookedusers',
            CAP_ALLOW,
            $roleid,
            \context_course::instance($coursea->id)->id,
            true
        );
        $user = $this->getDataGenerator()->create_user();
        role_assign($roleid, $user->id, $syscontext->id);

        report2_access::grant_section_capabilities_to_report_roles();
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($user);

        $this->assert_sections(true, true, 'course', (int)$coursea->id);
        $this->assert_sections(true, true, 'instance', (int)$optionsa[0]->cmid);
        $this->assert_sections(true, true, 'option', (int)$optionsa[0]->id);
        $this->assert_sections(false, false, 'course', (int)$courseb->id);
        $this->assert_sections(false, false, 'option', (int)$optionsb[0]->id);
        $this->assert_sections(false, false, 'system', 0);
    }

    /**
     * The two sections are independent: a role with only one of the capabilities sees only this section,
     * and the capability is checked in the context of the scope (course assignment: not the system scope,
     * not another course).
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_sent_messages
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_booking_history
     */
    public function test_sections_are_independent_and_checked_in_scope_context(): void {
        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$optionsa, $coursea] = $this->create_options(1);
        [$optionsb, $courseb] = $this->create_options(1);
        $syscontext = \context_system::instance();

        $messagesrole = $this->getDataGenerator()->create_role(['shortname' => 'onlymessages']);
        assign_capability(report2_access::CAP_VIEWSENTMESSAGES, CAP_ALLOW, $messagesrole, $syscontext->id, true);
        $historyrole = $this->getDataGenerator()->create_role(['shortname' => 'onlyhistory']);
        assign_capability(report2_access::CAP_VIEWBOOKINGHISTORY, CAP_ALLOW, $historyrole, $syscontext->id, true);

        $messagesuser = $this->getDataGenerator()->create_user();
        role_assign($messagesrole, $messagesuser->id, \context_course::instance($coursea->id)->id);
        $historyuser = $this->getDataGenerator()->create_user();
        role_assign($historyrole, $historyuser->id, \context_course::instance($coursea->id)->id);
        accesslib_clear_all_caches_for_unit_testing();

        $this->setUser($messagesuser);
        $this->assert_sections(true, false, 'option', (int)$optionsa[0]->id);
        $this->assert_sections(true, false, 'instance', (int)$optionsa[0]->cmid);
        $this->assert_sections(true, false, 'course', (int)$coursea->id);
        $this->assert_sections(false, false, 'course', (int)$courseb->id);
        $this->assert_sections(false, false, 'option', (int)$optionsb[0]->id);
        $this->assert_sections(false, false, 'system', 0);

        $this->setUser($historyuser);
        $this->assert_sections(false, true, 'option', (int)$optionsa[0]->id);
        $this->assert_sections(false, true, 'instance', (int)$optionsa[0]->cmid);
        $this->assert_sections(false, true, 'course', (int)$coursea->id);
        $this->assert_sections(false, false, 'system', 0);
    }

    /**
     * The default roles keep the sections (archetypes), a student never sees them, and a section can be
     * taken away from a role - also from a teacher of the booking option.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_sent_messages
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_booking_history
     */
    public function test_default_roles_and_removed_capability(): void {
        global $DB;

        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
        $this->setAdminUser();

        [$options, $course] = $this->create_options(1);
        $settings = $options[0];
        $optionid = (int)$settings->id;

        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $this->assert_sections(false, false, 'option', $optionid);

        foreach (['teacher', 'editingteacher', 'manager'] as $shortname) {
            $user = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $course->id, $shortname);
            $this->setUser($user);
            $this->assert_sections(true, true, 'option', $optionid);
        }

        // Take the booking history away from the editing teachers.
        $editingteacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($editingteacher->id, $course->id, 'editingteacher');
        $roleid = (int)$DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        assign_capability(
            report2_access::CAP_VIEWBOOKINGHISTORY,
            CAP_PREVENT,
            $roleid,
            \context_system::instance()->id,
            true
        );
        accesslib_clear_all_caches_for_unit_testing();
        $this->setUser($editingteacher);
        $this->assert_sections(true, false, 'option', $optionid);

        // As teacher of the option, the same user still does not see the history.
        $this->setAdminUser();
        $DB->insert_record('booking_teachers', (object)[
            'bookingid' => (int)$settings->bookingid,
            'optionid' => $optionid,
            'userid' => (int)$editingteacher->id,
        ]);
        booking_option::purge_cache_for_option($optionid);
        singleton_service::destroy_instance();
        $this->setUser($editingteacher);
        $this->assert_sections(true, false, 'option', $optionid);
    }

    /**
     * Unknown scopes and missing ids never open a section.
     *
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_sent_messages
     * @covers \mod_booking\local\bookingstracker\report2_access::can_view_booking_history
     */
    public function test_unknown_scope_and_missing_ids_are_closed(): void {
        $this->resetAfterTest(true);
        singleton_service::destroy_instance();

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $this->assert_sections(false, false, 'supervisorteam', 0);
        $this->assert_sections(false, false, '', 0);
        $this->assert_sections(false, false, 'option', 0);
        $this->assert_sections(false, false, 'option', -1);
        $this->assert_sections(false, false, 'optiondate', 999999);
        $this->assert_sections(false, false, 'instance', 999999);
        $this->assert_sections(false, false, 'course', 999999);
    }

    /**
     * Assert the visibility of both sections for the current user, by the methods and by the access
     * callbacks of the tables, which have to return the same.
     *
     * @param bool $messages expected visibility of the sent messages
     * @param bool $history expected visibility of the booking history
     * @param string $scope
     * @param int $scopeid
     * @return void
     */
    private function assert_sections(bool $messages, bool $history, string $scope, int $scopeid): void {
        $info = "$scope $scopeid";
        $args = ['scope' => $scope, 'scopeid' => $scopeid];
        $table = new wunderbyte_table('report2accesstest');

        $this->assertSame($messages, report2_access::can_view_sent_messages($scope, $scopeid), "messages $info");
        $this->assertSame($history, report2_access::can_view_booking_history($scope, $scopeid), "history $info");
        $this->assertSame($messages, report2_access::table_access_sent_messages($table, $args), "messages $info");
        $this->assertSame($history, report2_access::table_access_booking_history($table, $args), "history $info");
    }

    /**
     * Create a date for a booking option.
     *
     * @param object $settings booking option settings
     * @return int id of the optiondate
     */
    private function create_optiondate(object $settings): int {
        global $DB;

        return (int)$DB->insert_record('booking_optiondates', (object)[
            'bookingid' => (int)$settings->bookingid,
            'optionid' => (int)$settings->id,
            'coursestarttime' => time() + DAYSECS,
            'courseendtime' => time() + DAYSECS + HOURSECS,
        ]);
    }

    /**
     * Helper: booking instance with one or more options.
     *
     * @param int $count number of options to create
     * @return array{0: \mod_booking\booking_option_settings[], 1: stdClass} option settings and course
     */
    private function create_options(int $count = 1): array {
        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', [
            'name' => 'Report2 access test booking',
            'course' => $course->id,
        ]);

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');

        $settingslist = [];
        for ($i = 1; $i <= $count; $i++) {
            $optionrecord = new stdClass();
            $optionrecord->bookingid = $booking->id;
            $optionrecord->text = 'Option ' . $i . ' for access test';
            $option = $plugingenerator->create_option($optionrecord);
            $settingslist[] = singleton_service::get_instance_of_booking_option_settings($option->id);
        }

        return [$settingslist, $course];
    }
}
