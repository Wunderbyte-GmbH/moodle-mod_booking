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
 * Booking extensions can bring their own element types for the booking form.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\bo_availability\conditions\customform;
use mod_booking\fixtures\customformelement_fixture;
use mod_booking\fixtures\customformelement_fixture_builtin;
use mod_booking\fixtures\customformelement_fixture_invalid;
use mod_booking\form\condition\customform_form;
use mod_booking\local\customform\customformelements;
use mod_booking\local\mobile\customformstore;
use mod_booking\tests\booking_advanced_testcase;
use ReflectionProperty;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once(__DIR__ . '/fixtures/customformelement_fixture.php');
require_once(__DIR__ . '/fixtures/customformelement_fixture_builtin.php');
require_once(__DIR__ . '/fixtures/customformelement_fixture_invalid.php');

/**
 * PHPUnit tests for booking form element types of booking extensions.
 *
 * @covers \mod_booking\local\customform\customformelements
 * @covers \mod_booking\form\condition\customform_form
 * @covers \mod_booking\local\mobile\customformstore
 */
final class customform_extension_elements_test extends booking_advanced_testcase {
    /** @var string answer key of the fixture element in the options of these tests */
    private const IDENTIFIER = 'customform_fixturenumber_1';

    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        customformelements::reset();
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        customformelements::reset();
    }

    /**
     * A type of an extension is offered in the option form next to the built-in ones.
     *
     * @return void
     */
    public function test_type_is_offered_in_the_option_form(): void {
        $this->assertArrayNotHasKey('fixturenumber', customformelements::get_select_options());

        $this->assertTrue(customformelements::register_for_testing(customformelement_fixture::class));

        $options = customformelements::get_select_options();
        $this->assertSame('Fixture number', $options['fixturenumber']);
        $this->assertSame(customformelement_fixture::class, customformelements::get_class('fixturenumber'));
    }

    /**
     * A type cannot take the key of a built-in type, and its key has to fit into an answer key.
     *
     * @return void
     */
    public function test_type_with_unusable_key_is_not_registered(): void {
        $this->assertFalse(customformelements::register_for_testing(customformelement_fixture_builtin::class));
        $this->assertFalse(customformelements::register_for_testing(customformelement_fixture_invalid::class));
        $this->assertFalse(customformelements::register_for_testing(\stdClass::class));
        // The two types with an unusable key are reported to the developer.
        $this->assertDebuggingCalledCount(2);

        $this->assertSame([], customformelements::get_all());
        $this->assertNull(customformelements::get_class('select'));
    }

    /**
     * The first type that registers a key keeps it.
     *
     * @return void
     */
    public function test_key_cannot_be_registered_twice(): void {
        $this->assertTrue(customformelements::register_for_testing(customformelement_fixture::class));
        $this->assertFalse(customformelements::register_for_testing(customformelement_fixture::class));
        $this->assertDebuggingCalledCount(1);
        $this->assertCount(1, customformelements::get_all());
    }

    /**
     * The booking form shows the element of the extension, and its mandatory marker.
     *
     * @return void
     */
    public function test_element_is_shown_in_the_booking_form(): void {
        customformelements::register_for_testing(customformelement_fixture::class);
        [$optionid, $user] = $this->create_option_with_fixture_element(['bo_cond_customform_notempty_1_1' => 1]);

        $mform = $this->booking_form($optionid, (int)$user->id);

        $this->assertTrue($mform->elementExists(self::IDENTIFIER));
        $this->assertTrue($mform->isElementRequired(self::IDENTIFIER));
    }

    /**
     * The extension validates the submitted value: a wrong value is an error on the element,
     * a right one is not.
     *
     * @return void
     */
    public function test_element_is_validated_by_the_extension(): void {
        customformelements::register_for_testing(customformelement_fixture::class);
        [$optionid, $user] = $this->create_option_with_fixture_element();
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $formelements = customform::return_formelements($settings);
        $store = new customformstore((int)$user->id, $optionid);

        $errors = $store->validation($formelements, ['id' => $optionid, self::IDENTIFIER => 4]);
        $this->assertSame('toohigh', $errors[self::IDENTIFIER]);

        $errors = $store->validation($formelements, ['id' => $optionid, self::IDENTIFIER => 3]);
        $this->assertArrayNotHasKey(self::IDENTIFIER, $errors);
    }

    /**
     * The value of the element is stored in the booking answer like every other form value.
     *
     * @return void
     */
    public function test_value_is_stored_in_the_booking_answer(): void {
        global $DB;

        customformelements::register_for_testing(customformelement_fixture::class);
        [$optionid, $user] = $this->create_option_with_fixture_element();

        $this->setUser($user);
        $store = new customformstore((int)$user->id, $optionid);
        $store->set_customform_data((object)['id' => $optionid, 'userid' => $user->id, self::IDENTIFIER => 2]);
        booking_bookit::bookit('option', $optionid, (int)$user->id);
        booking_bookit::bookit('option', $optionid, (int)$user->id);

        $answer = $DB->get_record('booking_answers', ['optionid' => $optionid, 'userid' => $user->id], '*', MUST_EXIST);
        $this->assertSame((int)MOD_BOOKING_STATUSPARAM_BOOKED, (int)$answer->waitinglist);
        $stored = json_decode($answer->json)->condition_customform;
        $this->assertEquals(2, $stored->{self::IDENTIFIER});
    }

    /**
     * An element whose extension is not available is skipped by the booking form and not
     * validated, also when it is mandatory. It is still offered in the option form, so saving
     * the option does not drop it.
     *
     * @return void
     */
    public function test_element_of_a_missing_extension_is_skipped_and_kept(): void {
        // The option is configured while the type is known; then the extension goes away.
        customformelements::register_for_testing(customformelement_fixture::class);
        [$optionid, $user] = $this->create_option_with_fixture_element(['bo_cond_customform_notempty_1_1' => 1]);
        customformelements::reset();
        singleton_service::destroy_instance();

        $mform = $this->booking_form($optionid, (int)$user->id);
        $this->assertFalse($mform->elementExists(self::IDENTIFIER));

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $formelements = customform::return_formelements($settings);
        $store = new customformstore((int)$user->id, $optionid);
        $this->assertSame([], $store->validation($formelements, ['id' => $optionid]));

        $options = customformelements::get_select_options(['fixturenumber']);
        $this->assertArrayHasKey('fixturenumber', $options);
    }

    /**
     * Build the booking form of the option for the user and return its form object.
     *
     * @param int $optionid
     * @param int $userid
     * @return \MoodleQuickForm
     */
    private function booking_form(int $optionid, int $userid): \MoodleQuickForm {
        $form = new customform_form(null, null, 'post', '', [], true, [
            'id' => (string)$optionid,
            'userid' => (string)$userid,
        ], true);

        $property = new ReflectionProperty($form, '_form');
        $property->setAccessible(true);
        return $property->getValue($form);
    }

    /**
     * Create an option whose booking form has one fixture element with the limit 3, and a student.
     *
     * @param array $overrides option-form field overrides
     * @return array [optionid, student]
     */
    private function create_option_with_fixture_element(array $overrides = []): array {
        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $user = self::getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');

        $option = $plugingenerator->create_option((object)array_merge([
            'bookingid' => $booking->id,
            'text' => 'Extension element test option ' . uniqid('', true),
            'course' => $course->id,
            'importing' => 1,
            'bo_cond_customform_restrict' => 1,
            'bo_cond_customform_select_1_1' => 'fixturenumber',
            'bo_cond_customform_label_1_1' => 'How many',
            'bo_cond_customform_value_1_1' => 3,
        ], $overrides));
        singleton_service::destroy_instance();

        return [(int)$option->id, $user];
    }
}
