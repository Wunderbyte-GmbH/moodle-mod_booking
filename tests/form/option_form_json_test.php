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
 * Tests for the internal json of a booking option when the option is saved by the form or imported.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use context_module;
use mod_booking\form\option_form;
use mod_booking\importer\bookingoptionsimporter;
use mod_booking\option\fields\json;
use mod_booking\option\fields_info;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("$CFG->dirroot/mod/booking/lib.php");

/**
 * The internal json of a booking option holds settings of many features. It is not sent to the browser
 * and back: a value that is submitted with the form must never get into the stored json.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class option_form_json_test extends booking_advanced_testcase {
    /** @var stdClass course of the booking instance */
    private stdClass $course;

    /** @var stdClass booking instance */
    private stdClass $booking;

    /** @var stdClass user who may edit the booking options of the instance */
    private stdClass $editor;

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        singleton_service::destroy_instance();

        $this->course = $this->getDataGenerator()->create_course();
        $this->booking = $this->getDataGenerator()->create_module('booking', ['course' => $this->course->id]);
        $this->editor = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($this->editor->id, $this->course->id, 'editingteacher');
        // The editor may edit all options of the instance, but has no right to manage booking actions.
        $context = context_module::instance($this->booking->cmid);
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('mod/booking:updatebooking', CAP_ALLOW, $roleid, $context->id, true);
        role_assign($roleid, $this->editor->id, $context->id);
    }

    /**
     * Creates a booking option of the instance and stores the given json for it.
     *
     * @param string $text
     * @param array $json
     * @return int the id of the option
     */
    private function create_option_with_json(string $text, array $json): int {
        global $DB;

        $this->setAdminUser();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $optionid = (int)$plugingenerator->create_option((object)[
            'bookingid' => $this->booking->id,
            'text' => $text,
        ])->id;
        $stored = (array)json_decode($DB->get_field('booking_options', 'json', ['id' => $optionid]) ?: '{}', true);
        $DB->set_field('booking_options', 'json', json_encode((object)array_merge($stored, $json)), ['id' => $optionid]);
        booking_option::purge_cache_for_option($optionid);
        singleton_service::destroy_instance();
        return $optionid;
    }

    /**
     * Returns the stored json of an option as array.
     *
     * @param int $optionid
     * @return array
     */
    private function get_stored_json(int $optionid): array {
        global $DB;
        return (array)json_decode($DB->get_field('booking_options', 'json', ['id' => $optionid]) ?: '{}', true);
    }

    /**
     * Submits the option form like a browser does and returns the id of the saved option.
     *
     * @param int $optionid 0 for a new option
     * @param string $text
     * @param array $additional further submitted values
     * @return int
     */
    private function submit_option_form(int $optionid, string $text, array $additional): int {
        // The identifier has a "required" rule and the autocompletes do not export their stored values when
        // they are not submitted, so these fields are submitted like the browser does.
        $submitted = [
            'cmid' => (int)$this->booking->cmid,
            'id' => $optionid,
            'optionid' => $optionid,
            'bookingid' => (int)$this->booking->id,
            'identifier' => $optionid > 0
                ? singleton_service::get_instance_of_booking_option_settings($optionid)->identifier
                : 'jsontest' . random_string(8),
            'text' => $text,
            'institution' => '',
        ];
        if (class_exists('local_entities\\entitiesrelation_handler')) {
            $submitted[LOCAL_ENTITIES_FORM_ENTITYID . '0'] = '';
        }
        $submitted = array_merge($submitted, $additional);

        $form = new option_form(null, null, 'post', '', [], true, option_form::mock_ajax_submit($submitted), true);
        $form->set_data_for_dynamic_submission();
        $this->assertTrue($form->is_validated(), 'The option form must validate.');
        $data = $form->process_dynamic_submission();
        singleton_service::destroy_instance();
        return (int)$data->id;
    }

    /**
     * A user who may edit an option cannot write keys into its json by sending a json with the form,
     * and the keys that are stored for the option stay.
     *
     * @covers \mod_booking\option\fields\json::prepare_save_field
     * @covers \mod_booking\option\fields\json::instance_form_definition
     */
    public function test_submitted_json_does_not_change_an_existing_option(): void {
        $optionid = $this->create_option_with_json('Existing option', ['storedkey' => 'stored']);

        $this->setUser($this->editor);
        $manipulated = json_encode([
            'injectedkey' => 'injected',
            'boactions' => [['action_type' => 'executerestscript', 'boactionname' => 'Injected']],
        ]);
        $savedid = $this->submit_option_form($optionid, 'Existing option, saved', ['json' => $manipulated]);
        $this->assertSame($optionid, $savedid);

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $this->assertSame('Existing option, saved', $settings->text, 'The legitimate change of the form is saved.');

        $json = $this->get_stored_json($optionid);
        $this->assertSame('stored', $json['storedkey'] ?? null, 'A stored key must survive the save.');
        $this->assertArrayNotHasKey('injectedkey', $json);
        $this->assertArrayNotHasKey('boactions', $json);
    }

    /**
     * Saving the form without any manipulation keeps all keys of the stored json.
     *
     * @covers \mod_booking\option\fields\json::prepare_save_field
     */
    public function test_form_save_keeps_the_stored_json(): void {
        $optionid = $this->create_option_with_json('Kept option', [
            'storedkey' => 'stored',
            'otherkey' => ['a' => 1, 'b' => [2, 3]],
        ]);

        $this->setUser($this->editor);
        $this->submit_option_form($optionid, 'Kept option', []);

        $json = $this->get_stored_json($optionid);
        $this->assertSame('stored', $json['storedkey'] ?? null);
        $this->assertSame(['a' => 1, 'b' => [2, 3]], $json['otherkey'] ?? null);
    }

    /**
     * A new option does not take over a json that was sent with the form: neither as plain value, nor
     * with a made-up signature, nor with the signature the server gave to another user.
     *
     * @covers \mod_booking\option\fields\json::prepare_save_field
     * @covers \mod_booking\option\fields\json::get_verified_json
     */
    public function test_submitted_json_does_not_get_into_a_new_option(): void {
        $manipulated = json_encode(['injectedkey' => 'injected']);

        $this->setAdminUser();
        $signedforadmin = json::sign_json($manipulated);

        $this->setUser($this->editor);
        $attempts = [
            'plain json' => ['json' => $manipulated],
            'made-up signature' => [json::NEWOPTIONJSON => str_repeat('a', 64) . ':' . $manipulated],
            'without signature' => [json::NEWOPTIONJSON => $manipulated],
            'signature of another user' => [json::NEWOPTIONJSON => $signedforadmin],
        ];
        foreach ($attempts as $name => $additional) {
            $optionid = $this->submit_option_form(0, "New option ($name)", $additional);
            $this->assertGreaterThan(0, $optionid, "The new option is saved ($name).");
            $this->assertArrayNotHasKey('injectedkey', $this->get_stored_json($optionid), $name);
        }
    }

    /**
     * A new option takes over the json the server put into the form for this user, which is how the
     * json of a template or of a duplicated option gets into the new option.
     *
     * @covers \mod_booking\option\fields\json::prepare_save_field
     * @covers \mod_booking\option\fields\json::set_data
     * @covers \mod_booking\option\fields\json::sign_json
     */
    public function test_new_option_takes_over_the_json_of_its_source(): void {
        $sourceid = $this->create_option_with_json('Source option', ['storedkey' => 'from source']);

        $this->setUser($this->editor);

        // The data of the source option, as it is prepared for the form of the option that duplicates it.
        $sourcedata = (object)[
            'cmid' => (int)$this->booking->cmid,
            'id' => $sourceid,
            'optionid' => $sourceid,
            'bookingid' => (int)$this->booking->id,
        ];
        fields_info::set_data($sourcedata);
        $signed = $sourcedata->{json::NEWOPTIONJSON};
        $verified = (array)json_decode(json::get_verified_json($signed), true);
        $this->assertSame('from source', $verified['storedkey'] ?? null);

        // The form of a new option that is reloaded keeps this value.
        $newdata = (object)[
            'cmid' => (int)$this->booking->cmid,
            'id' => 0,
            'optionid' => 0,
            'bookingid' => (int)$this->booking->id,
            json::NEWOPTIONJSON => $signed,
        ];
        fields_info::set_data($newdata);
        $this->assertSame($signed, $newdata->{json::NEWOPTIONJSON});

        $optionid = $this->submit_option_form(0, 'Duplicate', [json::NEWOPTIONJSON => $signed]);
        $this->assertNotSame($sourceid, $optionid);
        $json = $this->get_stored_json($optionid);
        $this->assertSame('from source', $json['storedkey'] ?? null);
    }

    /**
     * Code on the server that builds the data of an option itself still sets the json.
     *
     * @covers \mod_booking\option\fields\json::prepare_save_field
     */
    public function test_json_in_data_built_on_the_server_is_saved(): void {
        $optionid = $this->create_option_with_json('Server side option', ['storedkey' => 'stored']);

        $this->setAdminUser();
        $data = (object)[
            'cmid' => (int)$this->booking->cmid,
            'id' => $optionid,
            'optionid' => $optionid,
            'bookingid' => (int)$this->booking->id,
        ];
        fields_info::set_data($data);
        booking_option::add_data_to_json($data, 'serverkey', 'from server');
        booking_option::update($data);

        $json = $this->get_stored_json($optionid);
        $this->assertSame('from server', $json['serverkey'] ?? null);
        $this->assertSame('stored', $json['storedkey'] ?? null);
    }

    /**
     * The CSV import takes over a column "json", but keys that need a right of their own are only
     * set by users who have this right. For everybody else they keep the stored value.
     *
     * @covers \mod_booking\importer\bookingoptionsimporter::import_option
     * @covers \mod_booking\option\fields\json::merge_imported_json
     */
    public function test_csv_import_keeps_guarded_keys_of_the_json(): void {
        $storedactions = [['action_type' => 'cancelbooking', 'boactionname' => 'Stored']];
        $optionid = $this->create_option_with_json('Imported option', [
            'storedkey' => 'stored',
            'boactions' => $storedactions,
        ]);
        $identifier = singleton_service::get_instance_of_booking_option_settings($optionid)->identifier;
        $row = [
            'cmid' => (int)$this->booking->cmid,
            'identifier' => $identifier,
            'text' => 'Imported option, updated',
            'json' => json_encode([
                'importedkey' => 'imported',
                'boactions' => [['action_type' => 'executerestscript', 'boactionname' => 'Imported']],
                'templatename' => 'Imported name',
            ]),
        ];

        // The editor may edit options, but neither manage booking actions nor option templates.
        $this->setUser($this->editor);
        $this->assertSame($optionid, bookingoptionsimporter::import_option($row));
        // An import that finds its option by the identifier leaves a developer notice about the option 0.
        $this->resetDebugging();
        $json = $this->get_stored_json($optionid);
        $this->assertSame('imported', $json['importedkey'] ?? null, 'A key without a right of its own is imported.');
        $this->assertSame($storedactions, $json['boactions'] ?? null, 'The stored booking actions stay.');
        $this->assertArrayNotHasKey('templatename', $json, 'A guarded key that is not stored is not created.');

        // A user with these rights imports all keys.
        $this->setAdminUser();
        singleton_service::destroy_instance();
        bookingoptionsimporter::import_option($row);
        $this->resetDebugging();
        $json = $this->get_stored_json($optionid);
        $this->assertSame('Imported', $json['boactions'][0]['boactionname'] ?? null);

        // A value that is no json object changes nothing.
        $row['json'] = 'not a json';
        singleton_service::destroy_instance();
        bookingoptionsimporter::import_option($row);
        $this->resetDebugging();
        $this->assertSame('imported', $this->get_stored_json($optionid)['importedkey'] ?? null);
    }
}
