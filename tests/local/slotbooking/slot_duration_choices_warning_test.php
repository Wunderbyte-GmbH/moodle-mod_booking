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

use core\notification;
use mod_booking\form\condition\slotbooking_form;
use mod_booking\option\fields\slotbooking;
use mod_booking\tests\booking_advanced_testcase;
use MoodleQuickForm;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once($CFG->libdir . '/formslib.php');

/**
 * The option form warns when a user-defined slot option offers very many durations.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\option\fields\slotbooking
 */
final class slot_duration_choices_warning_test extends booking_advanced_testcase {
    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Submitted values with a 1 minute step over 7 days: the form shows the warning.
     *
     * @return void
     */
    public function test_form_warns_for_many_durations(): void {
        $mform = $this->form_for($this->submitted_values(1, 7 * DAYSECS, 7));

        $this->assertTrue($mform->elementExists('slot_custom_duration_choices_warning'));
        $html = $mform->getElement('slot_custom_duration_choices_warning')->toHtml();
        $this->assertStringContainsString((string)(7 * DAYMINS - 60 + 1), $html);
        $this->assertStringContainsString('alert-warning', $html);
    }

    /**
     * The default step of 15 minutes over one day stays below the limit: no warning.
     *
     * @return void
     */
    public function test_form_does_not_warn_for_usual_durations(): void {
        $mform = $this->form_for($this->submitted_values(15, DAYSECS, 1));

        $this->assertFalse($mform->elementExists('slot_custom_duration_choices_warning'));
    }

    /**
     * An existing option opened in the form: the warning follows its saved configuration.
     *
     * @return void
     */
    public function test_form_warns_for_saved_configuration(): void {
        $optionid = $this->create_userdefined_option(1, 7);

        $mform = $this->form_for(['optionid' => $optionid, 'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING]);

        $this->assertTrue($mform->elementExists('slot_custom_duration_choices_warning'));
    }

    /**
     * Saving such an option keeps the configuration and leaves a warning notification.
     *
     * @return void
     */
    public function test_saving_many_durations_notifies(): void {
        global $DB;
        notification::fetch();

        $optionid = $this->create_userdefined_option(1, 7);

        $this->assertSame(1, (int)$DB->get_field('booking_slot_config', 'slot_duration_step_minutes', ['optionid' => $optionid]));
        $messages = array_map(static fn($n): string => $n->get_message(), notification::fetch());
        $expected = get_string('slot_custom_duration_many_choices', 'mod_booking', 7 * DAYMINS - 60 + 1);
        $this->assertContains($expected, $messages);
    }

    /**
     * Saving a usual option leaves no warning.
     *
     * @return void
     */
    public function test_saving_usual_durations_does_not_notify(): void {
        notification::fetch();

        $optionid = $this->create_userdefined_option(15, 1);

        $config = singleton_service::get_instance_of_booking_option_settings($optionid)->slotconfig;
        $count = count(slotbooking_form::get_custom_duration_options($config));
        $this->assertLessThanOrEqual(slotbooking::DURATION_CHOICES_WARNING, $count);
        $messages = array_map(static fn($n): string => $n->get_message(), notification::fetch());
        $this->assertNotContains(get_string('slot_custom_duration_many_choices', 'mod_booking', $count), $messages);
    }

    /**
     * The slot settings of the option form, built for the given form data.
     *
     * @param array $formdata
     * @return MoodleQuickForm
     */
    private function form_for(array $formdata): MoodleQuickForm {
        $mform = new MoodleQuickForm('optionform', 'post', '');
        slotbooking::instance_form_definition($mform, $formdata, []);
        return $mform;
    }

    /**
     * Values of a user-defined slot option as the option form submits them.
     *
     * @param int $stepminutes duration step
     * @param int $maxduration longest duration in seconds
     * @param int $maxdays maximum days per slot
     * @return array
     */
    private function submitted_values(int $stepminutes, int $maxduration, int $maxdays): array {
        return [
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'slot_type' => 'userdefined',
            'slot_custom_max_duration' => ['number' => $maxduration / MINSECS, 'timeunit' => MINSECS],
            'slot_custom_min_duration' => ['number' => 1, 'timeunit' => HOURSECS],
            'slot_custom_max_days' => ['number' => $maxdays, 'timeunit' => DAYSECS],
            'slot_custom_duration_step_minutes' => $stepminutes,
        ];
    }

    /**
     * Create a user-defined slot option (1 hour up to $maxdays days).
     *
     * @param int $stepminutes duration step
     * @param int $maxdays maximum days per slot
     * @return int option id
     */
    private function create_userdefined_option(int $stepminutes, int $maxdays): int {
        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);

        $record = [
            'bookingid' => $booking->id,
            'text' => 'User-defined option ' . uniqid('', true),
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => 'userdefined',
            'slot_custom_max_duration' => $maxdays * DAYSECS,
            'slot_custom_min_duration' => HOURSECS,
            'slot_custom_max_days' => $maxdays * DAYSECS,
            'slot_custom_start_interval_minutes' => 30,
            'slot_custom_duration_step_minutes' => $stepminutes,
            'slot_opening_time' => '00:00',
            'slot_closing_time' => '24:00',
            'slot_valid_from' => strtotime('2050-01-03 00:00:00 UTC'),
            'slot_valid_until' => strtotime('2050-01-31 23:59:59 UTC'),
            'slot_max_participants_per_slot' => 1,
            'slot_max_slots_per_user' => 1,
            'slot_booking_view_mode' => 'calendar',
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }
        $option = $plugingenerator->create_option((object)$record);
        singleton_service::destroy_instance();
        return (int)$option->id;
    }
}
