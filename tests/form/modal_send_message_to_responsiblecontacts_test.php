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
 * Tests for the "Send message to responsible contact(s)" modal form.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\form;

use advanced_testcase;
use mod_booking\singleton_service;
use mod_booking_generator;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Tests for the "Send message to responsible contact(s)" modal form.
 *
 * @covers \mod_booking\form\modal_send_message_to_responsiblecontacts
 */
final class modal_send_message_to_responsiblecontacts_test extends advanced_testcase {
    /**
     * The recipient pool and the preselection are the responsible contacts of the
     * booking option, not the booked users.
     */
    public function test_responsible_contacts_are_recipients_and_preselected(): void {
        $this->resetAfterTest();
        singleton_service::destroy_instance();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $contact1 = $this->getDataGenerator()->create_user();
        $contact2 = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();
        foreach ([$contact1, $contact2, $student] as $user) {
            $this->getDataGenerator()->enrol_user($user->id, $course->id);
        }

        $booking = $this->getDataGenerator()->create_module('booking', [
            'course' => $course->id,
            'bookingmanager' => 'admin',
        ]);
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option((object)[
            'bookingid' => $booking->id,
            'courseid' => $course->id,
            'text' => 'Contact message option',
            'responsiblecontact' => $contact1->username . ',' . $contact2->username,
            'importing' => 1,
        ]);

        // Book the student, so we can verify that booked users are NOT in the recipient pool.
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $boption = singleton_service::get_instance_of_booking_option($settings->cmid, $settings->id);
        $boption->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);

        $ajaxdata = ['cmid' => $settings->cmid, 'optionid' => $option->id, 'checkedids' => ''];
        $form = new modal_send_message_to_responsiblecontacts(null, null, 'post', '', [], true, $ajaxdata);

        // 1. The recipient pool contains exactly the responsible contacts.
        $rm = new ReflectionMethod($form, 'get_possible_recipients_for_custom_message');
        $recipients = $rm->invoke($form, $option->id);
        $this->assertEqualsCanonicalizing([(int)$contact1->id, (int)$contact2->id], array_keys($recipients));

        // 2. All responsible contacts are preselected, although no rows are checked.
        $form->set_data_for_dynamic_submission();
        $rp = new ReflectionProperty($form, '_form');
        $selected = array_map('intval', (array)$rp->getValue($form)->getElement('selecteduserids')->getValue());
        $this->assertEqualsCanonicalizing([(int)$contact1->id, (int)$contact2->id], $selected);

        // 3. Messages to responsible contacts never fire the custom_bulk_message_sent event.
        $rm = new ReflectionMethod($form, 'should_fire_bulk_event');
        $this->assertFalse($rm->invoke($form));
    }
}
