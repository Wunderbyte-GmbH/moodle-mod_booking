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
 * Tests for the "Send e-mail to all booked users" modal form.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\form;

use advanced_testcase;
use cache;
use mod_booking\singleton_service;
use mod_booking\teachers_handler;
use mod_booking_generator;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Tests for the "Send e-mail to all booked users" modal form.
 *
 * @covers \mod_booking\form\modal_send_message_to_bookedusers
 */
final class modal_send_message_to_bookedusers_test extends advanced_testcase {
    /**
     * The recipients are the booked users of the booking option (no teachers, no
     * users on the waiting list) and they are fixed: the form offers no selection,
     * and a submitted selection is ignored, so the message always goes to all.
     */
    public function test_all_booked_users_are_fixed_recipients(): void {
        $this->resetAfterTest();
        singleton_service::destroy_instance();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_user();
        $student1 = $this->getDataGenerator()->create_user(['firstname' => 'Bookedone', 'lastname' => 'Alpha']);
        $student2 = $this->getDataGenerator()->create_user(['firstname' => 'Bookedtwo', 'lastname' => 'Beta']);
        $waiting = $this->getDataGenerator()->create_user(['firstname' => 'Waiting', 'lastname' => 'Gamma']);
        foreach ([$teacher, $student1, $student2, $waiting] as $user) {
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
            'text' => 'Booked users message option',
            'maxanswers' => 2,
            'maxoverbooking' => 1,
            'importing' => 1,
        ]);
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $cmid = $settings->cmid;

        // A teacher of the option must not be in the recipient pool.
        $teacherhandler = new teachers_handler($option->id);
        $teacherhandler->subscribe_teacher_to_booking_option($teacher->id, $option->id, $cmid);
        singleton_service::destroy_instance();
        cache::make('mod_booking', 'bookingoptionsettings')->purge();

        // Two students fill the option, the third user lands on the waiting list.
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $boption = singleton_service::get_instance_of_booking_option($settings->cmid, $settings->id);
        foreach ([$student1, $student2, $waiting] as $user) {
            $boption->user_submit_response($user, 0, 0, 0, MOD_BOOKING_VERIFIED);
        }
        singleton_service::destroy_instance();
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $answers = singleton_service::get_instance_of_booking_answers($settings);
        // Make sure the fixture is what we think it is.
        $this->assertEqualsCanonicalizing(
            [(int)$student1->id, (int)$student2->id],
            array_map('intval', array_keys($answers->get_usersonlist()))
        );
        $this->assertArrayHasKey($waiting->id, $answers->get_usersonwaitinglist());

        $ajaxdata = ['cmid' => $cmid, 'optionid' => $option->id, 'checkedids' => ''];
        $form = new modal_send_message_to_bookedusers(null, null, 'post', '', [], true, $ajaxdata);

        // 1. The recipient pool contains exactly the booked users.
        $rm = new ReflectionMethod($form, 'get_possible_recipients_for_custom_message');
        $recipients = $rm->invoke($form, $option->id);
        $this->assertEqualsCanonicalizing([(int)$student1->id, (int)$student2->id], array_keys($recipients));

        // 2. The form offers no recipient selection, it lists the recipients instead.
        $rp = new ReflectionProperty($form, '_form');
        $mform = $rp->getValue($form);
        $this->assertFalse($mform->elementExists('selecteduserids'));
        $this->assertTrue($mform->elementExists('custommessagerecipientsall'));
        $html = $mform->getElement('custommessagerecipientsall')->toHtml();
        $this->assertStringContainsString('Bookedone Alpha', $html);
        $this->assertStringContainsString('Bookedtwo Beta', $html);
        $this->assertStringNotContainsString('Waiting Gamma', $html);

        // 3. The parent form (action button of the table) keeps the selection.
        $parentform = new modal_send_custom_message(null, null, 'post', '', [], true, $ajaxdata);
        $this->assertTrue($rp->getValue($parentform)->elementExists('selecteduserids'));

        // 4. A manipulated request that selects one user only still reaches all booked
        // users. No selection at all is valid as well (the parent form requires one).
        foreach ([[(int)$student1->id], null] as $submittedselection) {
            $ajaxargs = [
                'cmid' => (int)$cmid,
                'optionid' => (int)$option->id,
                'checkedids' => '',
                'subject' => 'Message to all',
                'message' => ['text' => 'Body', 'format' => FORMAT_HTML],
            ];
            if ($submittedselection !== null) {
                $ajaxargs['selecteduserids'] = $submittedselection;
            }
            $submitdata = modal_send_message_to_bookedusers::mock_ajax_submit($ajaxargs);
            $submitform = new modal_send_message_to_bookedusers(null, null, 'post', '', [], true, $submitdata, true);
            $this->assertTrue($submitform->is_validated());
            $sink = $this->redirectEmails();
            $result = $submitform->process_dynamic_submission();
            $sink->close();

            $this->assertEquals(1, (int)($result->success ?? 0));
            $this->assertStringContainsString('Bookedone Alpha', $result->message);
            $this->assertStringContainsString('Bookedtwo Beta', $result->message);
            $this->assertStringNotContainsString('Waiting Gamma', $result->message);
        }
    }
}
