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
use mod_booking\form\subbookingsform;
use mod_booking\singleton_service;
use mod_booking\subbookings\sb_types\subbooking_additionalperson;
use mod_booking_generator;
use stdClass;

/**
 * The maximum number of additional persons is set per subbooking or by the site setting, and the
 * numbers above the free places cannot be chosen.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\subbookings\sb_types\subbooking_additionalperson
 * @covers     \mod_booking\form\subbooking\additionalperson_form
 * @covers     \mod_booking\form\subbookingsform
 */
final class subbooking_additionalperson_maxpersons_test extends advanced_testcase {
    /** @var stdClass the booking instance */
    private stdClass $booking;

    /** @var stdClass the booking option */
    private stdClass $option;

    /** @var int id of the additional person subbooking */
    private int $subbookingid;

    /** @var stdClass[] two students who have booked the option */
    private array $students;

    /** @var mod_booking_generator */
    private mod_booking_generator $plugingenerator;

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
     *
     * @param int $maxanswers places of the option, 0 for unlimited
     * @param int|null $maxpersons maximum of the subbooking, null for a subbooking saved before this setting existed
     */
    private function create_fixture(int $maxanswers, ?int $maxpersons): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $this->booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        $this->students = [];
        for ($i = 0; $i < 2; $i++) {
            $student = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
            $this->students[] = $student;
        }

        $this->plugingenerator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $this->option = $this->plugingenerator->create_option([
            'bookingid' => $this->booking->id,
            'text' => 'Option with additional persons',
            'description' => 'Option with additional persons',
            'maxanswers' => $maxanswers,
        ]);

        $jsondata = (object)['description' => 'More persons', 'descriptionformat' => 1, 'useprice' => 0];
        if ($maxpersons !== null) {
            $jsondata->maxpersons = $maxpersons;
        }
        $subbooking = $this->plugingenerator->create_subbooking((object)[
            'name' => 'More persons',
            'type' => 'subbooking_additionalperson',
            'block' => 0,
            'optionid' => $this->option->id,
            'json' => json_encode((object)[
                'name' => 'More persons',
                'type' => 'subbooking_additionalperson',
                'data' => $jsondata,
            ]),
        ]);
        $this->subbookingid = (int)$subbooking->id;

        foreach ($this->students as $student) {
            $this->plugingenerator->create_answer(['optionid' => $this->option->id, 'userid' => $student->id]);
        }
    }

    /**
     * Calls the form of the persons like the browser does.
     *
     * @param array $fields the fields of the form
     * @param bool $submit true to submit the form, false to only load it
     * @return array result of the dynamic form webservice
     */
    private function call_persons_form(array $fields, bool $submit): array {
        $formdata = ['id' => $this->subbookingid, 'optionid' => $this->option->id] + $fields;
        if ($submit) {
            $formdata['sesskey'] = sesskey();
            $formdata['_qf__mod_booking_form_subbooking_additionalperson_form'] = 1;
            // The session key is checked in the request (the webservice call of the browser carries it).
            $_POST['sesskey'] = sesskey();
        }
        // Moodle sets arg_separator.output to "&amp;", the browser sends "&".
        return dynamic_form::execute(additionalperson_form::class, http_build_query($formdata, '', '&'));
    }

    /**
     * The fields of the persons form with the given number of persons and their names.
     *
     * @param int $persons
     * @return array
     */
    private function persons_fields(int $persons): array {
        $fields = ['subbooking_addpersons' => $persons];
        for ($i = 1; $i <= $persons; $i++) {
            $fields['person_firstname_' . $i] = 'First' . $i;
            $fields['person_lastname_' . $i] = 'Last' . $i;
            $fields['person_age_' . $i] = 10 + $i;
        }
        return $fields;
    }

    /**
     * The numbers of the persons menu in the html of the form: [number => true if it can be chosen].
     *
     * @param string $html
     * @return array
     */
    private function menu_numbers(string $html): array {
        preg_match('~<select[^>]*name="subbooking_addpersons"[^>]*>(.*?)</select>~s', $html, $select);
        $this->assertNotEmpty($select, 'The menu of the persons is missing.');
        preg_match_all('~<option value="(\d+)"([^>]*)>~', $select[1], $options, PREG_SET_ORDER);
        $numbers = [];
        foreach ($options as $option) {
            $numbers[(int)$option[1]] = !str_contains($option[2], 'disabled');
        }
        return $numbers;
    }

    /**
     * Submits the settings form of the subbooking (like the admin does) with the given maximum.
     *
     * @param string $maxpersons
     * @return array result of the dynamic form webservice
     */
    private function submit_settings_form(string $maxpersons): array {
        $formdata = [
            'id' => $this->subbookingid,
            'optionid' => $this->option->id,
            'cmid' => $this->booking->cmid,
            'subbooking_name' => 'More persons',
            'subbooking_type' => 'subbooking_additionalperson',
            'subbooking_additionalperson_description_editor' => [
                'text' => 'More persons',
                'format' => FORMAT_HTML,
                'itemid' => file_get_unused_draft_itemid(),
            ],
            'subbooking_additionalperson_maxpersons' => $maxpersons,
            'sesskey' => sesskey(),
            '_qf__mod_booking_form_subbookingsform' => 1,
        ];
        $_POST['sesskey'] = sesskey();
        return dynamic_form::execute(subbookingsform::class, http_build_query($formdata, '', '&'));
    }

    /**
     * A subbooking without own maximum (e.g. saved before the maximum existed) uses the site setting.
     * Without site setting it is 4, the old fixed menu. A change of the site setting works at once,
     * also for the subbooking kept in the cache of the option settings.
     */
    public function test_subbooking_without_own_maximum_uses_the_site_setting(): void {
        $this->create_fixture(10, null);
        $this->setUser($this->students[0]);

        $result = $this->call_persons_form([], false);
        $this->assertSame([0 => true, 1 => true, 2 => true, 3 => true, 4 => true], $this->menu_numbers($result['html']));
        $this->assertStringNotContainsString('alert-warning', $result['html']);

        $settings = singleton_service::get_instance_of_booking_option_settings($this->option->id);
        $cachedsubbooking = reset($settings->subbookings);
        set_config('subbookingadditionalpersonmaxpersons', 6, 'booking');

        $this->assertSame(6, $cachedsubbooking->get_maxpersons());
        $result = $this->call_persons_form([], false);
        $this->assertSame(
            [0 => true, 1 => true, 2 => true, 3 => true, 4 => true, 5 => true, 6 => true],
            $this->menu_numbers($result['html'])
        );

        // A wrong site setting (not possible in the settings page) falls back to 4.
        set_config('subbookingadditionalpersonmaxpersons', 0, 'booking');
        $this->assertSame(4, $cachedsubbooking->get_maxpersons());
    }

    /**
     * The own maximum of a subbooking wins over the site setting. 0 as own maximum uses the site setting.
     */
    public function test_own_maximum_wins_over_the_site_setting(): void {
        $this->create_fixture(10, 2);
        $this->setUser($this->students[0]);
        set_config('subbookingadditionalpersonmaxpersons', 6, 'booking');

        $result = $this->call_persons_form([], false);
        $this->assertSame([0 => true, 1 => true, 2 => true], $this->menu_numbers($result['html']));

        $subbooking = new subbooking_additionalperson();
        $subbooking->set_subbookingdata_from_json(json_encode(['name' => 'Persons', 'data' => ['maxpersons' => 0]]));
        $this->assertSame(6, $subbooking->get_maxpersons());
    }

    /**
     * The admin saves the own maximum in the settings of the subbooking: it is stored in its json
     * and shown again when the settings are opened. Empty or 0 is saved as 0 (site setting),
     * and the field is shown empty again.
     */
    public function test_settings_form_saves_the_maximum(): void {
        global $DB;

        $this->create_fixture(10, null);
        $record = $DB->get_record('booking_subbooking_options', ['id' => $this->subbookingid]);
        $data = (object)['cmid' => $this->booking->cmid];
        (new subbooking_additionalperson())->set_defaults($data, $record);
        $this->assertSame('', $data->subbooking_additionalperson_maxpersons);

        foreach (['6' => 6, '' => 0, '0' => 0, '12' => 12] as $input => $saved) {
            $result = $this->submit_settings_form((string)$input);
            $this->assertTrue($result['submitted'], "The maximum '$input' must be saved.");

            $record = $DB->get_record('booking_subbooking_options', ['id' => $this->subbookingid]);
            $this->assertSame($saved, json_decode($record->json)->data->maxpersons);

            $data = (object)['cmid' => $this->booking->cmid];
            (new subbooking_additionalperson())->set_defaults($data, $record);
            $this->assertSame($saved ?: '', $data->subbooking_additionalperson_maxpersons);
        }
    }

    /**
     * The own maximum has to be a whole number (or empty): a wrong input is not saved,
     * and does not silently become the site setting.
     */
    public function test_settings_form_refuses_wrong_numbers(): void {
        global $DB;

        $this->create_fixture(10, 3);

        foreach (['-2', 'abc', '2.5', '3 persons'] as $wrongvalue) {
            $result = $this->submit_settings_form($wrongvalue);
            $this->assertFalse($result['submitted'], "The maximum '$wrongvalue' must not be saved.");
        }
        $json = json_decode($DB->get_field('booking_subbooking_options', 'json', ['id' => $this->subbookingid]));
        $this->assertSame(3, $json->data->maxpersons);
    }

    /**
     * The menu of the user lists the numbers from 0 to the maximum of the subbooking.
     */
    public function test_menu_lists_the_numbers_up_to_the_maximum(): void {
        $this->create_fixture(10, 6);
        $this->setUser($this->students[0]);

        $result = $this->call_persons_form([], false);

        $this->assertSame(
            [0 => true, 1 => true, 2 => true, 3 => true, 4 => true, 5 => true, 6 => true],
            $this->menu_numbers($result['html'])
        );
        $this->assertStringNotContainsString('alert-warning', $result['html']);
    }

    /**
     * Only 1 of 3 places is free (each student has one): the numbers 2 to 4 cannot be chosen,
     * and a note above the menu says why. A screen reader reads the note together with the menu.
     */
    public function test_menu_disables_the_numbers_above_the_free_places(): void {
        $this->create_fixture(3, 4);
        $this->setUser($this->students[0]);

        $result = $this->call_persons_form([], false);

        $this->assertSame([0 => true, 1 => true, 2 => false, 3 => false, 4 => false], $this->menu_numbers($result['html']));
        $noteid = 'mod-booking-addpersons-note-' . $this->subbookingid;
        $this->assertStringContainsString(
            '<div class="alert alert-warning" id="' . $noteid . '">'
                . get_string('subbookingaddpersonsoneplaceleft', 'mod_booking') . '</div>',
            $result['html']
        );
        $this->assertMatchesRegularExpression(
            '~<select[^>]*name="subbooking_addpersons"[^>]*aria-describedby="' . $noteid . '"~',
            $result['html']
        );
    }

    /**
     * With unlimited places, no number is disabled and no note is shown.
     */
    public function test_unlimited_places_disable_nothing(): void {
        $this->create_fixture(0, 2);
        $this->setUser($this->students[0]);

        $subbooking = subbookings_info::get_subbooking_by_area_and_id('subbooking', $this->subbookingid);
        $this->assertNull($subbooking->get_free_places_for_persons((int)$this->students[0]->id));

        $result = $this->call_persons_form([], false);
        $this->assertSame([0 => true, 1 => true, 2 => true], $this->menu_numbers($result['html']));
        $this->assertStringNotContainsString('alert-warning', $result['html']);
    }

    /**
     * A number above the maximum sent by a changed request is cut to the maximum
     * before it is stored for the price and the booking.
     */
    public function test_number_above_the_maximum_is_cut_to_the_maximum(): void {
        $this->create_fixture(100, 3);
        $student = $this->students[0];
        $this->setUser($student);

        // A change in the menu reloads the form with the chosen number (not submitted). The number is
        // stored when the form is built. Moodle keeps the "no submit button pressed" check in a static
        // variable for the whole PHPUnit run, so the form is loaded here without its hidden button.
        $result = $this->call_persons_form($this->persons_fields(50), false);

        $this->assertSame(3, additionalperson_form::get_data_from_cache($this->subbookingid, $student)->subbooking_addpersons);
        $this->assertStringContainsString('name="person_firstname_3"', $result['html']);
        $this->assertStringNotContainsString('name="person_firstname_4"', $result['html']);
    }

    /**
     * Submitting more persons than free places (e.g. a disabled number) is refused with the same text as the note.
     */
    public function test_submit_refuses_more_persons_than_free_places(): void {
        $this->create_fixture(3, 4);
        $this->setUser($this->students[0]);

        $result = $this->call_persons_form($this->persons_fields(2), true);
        $this->assertFalse($result['submitted']);
        $this->assertStringContainsString(get_string('subbookingaddpersonsoneplaceleft', 'mod_booking'), $result['html']);

        $result = $this->call_persons_form($this->persons_fields(1), true);
        $this->assertTrue($result['submitted']);
    }

    /**
     * The student has booked 2 persons, so all 3 places are taken. Changing the persons of the same
     * subbooking replaces them, so their 2 places are free for this subbooking.
     */
    public function test_own_persons_of_the_subbooking_count_as_free_places(): void {
        $this->create_fixture(4, 4);
        $student = $this->students[0];
        $this->setUser($student);

        $this->assertTrue($this->call_persons_form($this->persons_fields(2), true)['submitted']);
        $this->assertSame(1, (int)booking_bookit::bookit('subbooking', $this->subbookingid, (int)$student->id)['status']);

        // 3 places of the student and 1 of the other student: the option is full.
        $subbooking = subbookings_info::get_subbooking_by_area_and_id('subbooking', $this->subbookingid);
        $this->assertSame(2, $subbooking->get_free_places_for_persons((int)$student->id));

        $result = $this->call_persons_form([], false);
        $this->assertSame([0 => true, 1 => true, 2 => true, 3 => false, 4 => false], $this->menu_numbers($result['html']));
        $this->assertTrue($this->call_persons_form($this->persons_fields(2), true)['submitted']);
    }
}
