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

namespace mod_booking\subbookings;

use advanced_testcase;
use core_form\external\dynamic_form;
use mod_booking\booking_bookit;
use mod_booking\form\subbooking\additionalperson_form;
use mod_booking\singleton_service;
use mod_booking_generator;
use moodle_exception;
use stdClass;

/**
 * Booking additional persons for another user, e.g. by a cashier.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\output\subbooking_additionalperson_output
 * @covers     \mod_booking\booking_subbookit::render_bookit_template_data
 * @covers     \mod_booking\form\subbooking\additionalperson_form
 * @covers     \mod_booking\booking_bookit::bookit
 */
final class subbooking_bookforothers_test extends advanced_testcase {
    /** @var stdClass the booking option */
    private stdClass $option;

    /** @var int id of the additional person subbooking */
    private int $subbookingid;

    /** @var stdClass a teacher of the course, who may book for others (like a cashier) */
    private stdClass $teacher;

    /** @var stdClass[] two students who have booked the option */
    private array $students;

    /**
     * Destroys the singletons after each test: the ids of a test can be used again by the next one.
     */
    public function tearDown(): void {
        parent::tearDown();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * A booking option with an additional person subbooking without price, booked by two students.
     * The teacher has the capability to book for others only in the course (not in the system).
     */
    private function create_fixture(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        $this->teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($this->teacher->id, $course->id, 'editingteacher');
        $this->students = [];
        for ($i = 0; $i < 2; $i++) {
            $student = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
            $this->students[] = $student;
        }

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $this->option = $plugingenerator->create_option([
            'bookingid' => $booking->id,
            'text' => 'Option with additional persons',
            'description' => 'Option with additional persons',
            'maxanswers' => 10,
        ]);
        $subbooking = $plugingenerator->create_subbooking((object)[
            'name' => 'More persons',
            'type' => 'subbooking_additionalperson',
            'block' => 0,
            'optionid' => $this->option->id,
            'json' => json_encode((object)[
                'name' => 'More persons',
                'type' => 'subbooking_additionalperson',
                'data' => (object)['description' => 'More persons', 'descriptionformat' => 1, 'useprice' => 0],
            ]),
        ]);
        $this->subbookingid = (int)$subbooking->id;

        foreach ($this->students as $student) {
            $plugingenerator->create_answer(['optionid' => $this->option->id, 'userid' => $student->id]);
        }
    }

    /**
     * Submits the form of the persons like the browser does.
     *
     * @param int $userid the user the persons are entered for
     * @param string $firstname first name of the one person
     * @return array result of the dynamic form webservice
     */
    private function submit_persons(int $userid, string $firstname): array {
        $formdata = [
            'id' => $this->subbookingid,
            'optionid' => $this->option->id,
            'userid' => $userid,
            'sesskey' => sesskey(),
            '_qf__mod_booking_form_subbooking_additionalperson_form' => 1,
            'subbooking_addpersons' => 1,
            'person_firstname_1' => $firstname,
            'person_lastname_1' => 'Muster',
            'person_age_1' => 8,
        ];
        // The session key is checked in the request (the webservice call of the browser carries it).
        $_POST['sesskey'] = sesskey();
        // Moodle sets arg_separator.output to "&amp;", the browser sends "&".
        return dynamic_form::execute(additionalperson_form::class, http_build_query($formdata, '', '&'));
    }

    /**
     * The persons page of the booking dialog builds the button for the user booked for, not for the
     * logged-in teacher (who has not booked the option).
     */
    public function test_persons_page_has_the_button_of_the_user_booked_for(): void {
        $this->create_fixture();
        $studentid = (int)$this->students[0]->id;
        $this->setUser($this->teacher);

        // The persons page is built by the subbooking object of the option settings (like the booking dialog does).
        $settings = singleton_service::get_instance_of_booking_option_settings($this->option->id);
        $subbooking = reset($settings->subbookings);
        [$data, ] = $subbooking->return_interface($settings, $studentid);
        $persons = $data['data']['subbookings'][0];

        // The form of the persons gets the user booked for.
        $this->assertEquals($studentid, $persons['userid']);
        // The button is the book button of this user, not the message "the option is not booked".
        $this->assertStringContainsString('data-userid="' . $studentid . '"', $persons['button']);
        $this->assertStringNotContainsString(
            get_string('bocondsubisbookablefullnotavailable', 'mod_booking'),
            $persons['button']
        );
    }

    /**
     * The teacher enters the persons for a student and books them: they are saved for the student,
     * count as places of the student and nothing is booked for the teacher.
     */
    public function test_teacher_books_persons_for_a_student(): void {
        global $DB;

        $this->create_fixture();
        $studentid = (int)$this->students[0]->id;
        $this->setUser($this->teacher);

        $result = $this->submit_persons($studentid, 'Anna');
        $this->assertTrue($result['submitted']);

        $result = booking_bookit::bookit('subbooking', $this->subbookingid, $studentid);
        $this->assertSame(1, (int)$result['status']);

        $rows = $DB->get_records('booking_subbooking_answers', ['sboptionid' => $this->subbookingid]);
        $this->assertCount(1, $rows);
        $row = reset($rows);
        $this->assertEquals($studentid, $row->userid);
        $this->assertEquals(MOD_BOOKING_STATUSPARAM_BOOKED, $row->status);
        $this->assertSame('Anna', json_decode($row->json)->person_firstname_1);
        $this->assertEquals(2, $DB->get_field('booking_answers', 'places', [
            'optionid' => $this->option->id,
            'userid' => $studentid,
        ]));
        $this->assertSame('Anna Muster, 8', additional_persons::render((int)$this->option->id, $studentid, true));
    }

    /**
     * The persons entered for one student are not shown in the form of another student.
     */
    public function test_entered_persons_are_kept_per_user(): void {
        $this->create_fixture();
        [$studenta, $studentb] = $this->students;
        $this->setUser($this->teacher);

        $this->assertTrue($this->submit_persons((int)$studenta->id, 'Anna')['submitted']);

        $this->assertSame('Anna', additionalperson_form::get_data_from_cache($this->subbookingid, $studenta)->person_firstname_1);
        $this->assertFalse(additionalperson_form::get_data_from_cache($this->subbookingid, $studentb));
        $this->assertFalse(additionalperson_form::get_data_from_cache($this->subbookingid, $this->teacher));
    }

    /**
     * A student can neither enter persons nor book the subbooking for another student.
     */
    public function test_student_cannot_book_persons_for_another_student(): void {
        $this->create_fixture();
        [$studenta, $studentb] = $this->students;
        $this->setUser($studenta);

        try {
            $this->submit_persons((int)$studentb->id, 'Anna');
            $this->fail('The form must not be used for another user.');
        } catch (moodle_exception $e) {
            $this->assertSame('norighttoaccess', $e->errorcode);
        }

        $this->expectException(moodle_exception::class);
        booking_bookit::bookit('subbooking', $this->subbookingid, (int)$studentb->id);
    }
}
