<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_booking\form;

use mod_booking\booking_option;
use mod_booking\customfield\booking_handler;
use mod_booking\event\bookingoption_updated;
use mod_booking\hook\assistant_option_fields;
use mod_booking\hook\option_form as option_form_hook;
use mod_booking\hook\option_saved;
use mod_booking\local\wizard\options\skills\option_schema_definition;
use mod_booking\option\fields_info;
use mod_booking\singleton_service;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Tests for the hooks option_form, option_saved and assistant_option_fields.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2027 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\hook\option_form
 * @covers \mod_booking\hook\option_saved
 * @covers \mod_booking\hook\assistant_option_fields
 * @covers \mod_booking\form\option_form
 */
final class option_form_hook_test extends \advanced_testcase {
    /** @var \stdClass Booking instance. */
    private \stdClass $booking;

    /**
     * A booking instance and a custom field.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        singleton_service::destroy_instance();
        $course = $this->getDataGenerator()->create_course();
        $this->booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        /** @var \core_customfield_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_customfield');
        $category = $generator->create_category(['component' => 'mod_booking', 'area' => 'booking', 'name' => 'Extra']);
        $generator->create_field(['categoryid' => $category->get('id'), 'shortname' => 'level', 'type' => 'text']);
    }

    /**
     * Forgets the booking options read in the test.
     */
    protected function tearDown(): void {
        singleton_service::destroy_instance();
        parent::tearDown();
    }

    /**
     * Creates a booking option.
     *
     * @return int
     */
    private function create_option(): int {
        /** @var \mod_booking_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        return (int)$generator->create_option((object)[
            'bookingid' => $this->booking->id, 'text' => 'Yoga', 'courseid' => 0,
        ])->id;
    }

    /**
     * The form as it is shown.
     *
     * @param int $optionid 0 for a new option.
     * @return string HTML
     */
    private function form_html(int $optionid): string {
        global $PAGE;
        $PAGE->set_url('/mod/booking/editoptions.php');
        $form = new option_form(null, null, 'post', '', [], true, [
            'id' => $optionid, 'optionid' => $optionid, 'cmid' => $this->booking->cmid,
            'bookingid' => $this->booking->id, 'copyoptionid' => 0, 'returnurl' => '',
        ]);
        $form->set_data_for_dynamic_submission();
        return $form->render();
    }

    /**
     * A plugin can fill in an element, for a new option and for an existing one.
     */
    public function test_plugin_adapts_the_form(): void {
        $asked = [];
        $this->redirectHook(option_form_hook::class, function (option_form_hook $hook) use (&$asked): void {
            $asked[] = [$hook->cmid, $hook->optionid];
            $this->assertFalse($hook->mform->isSubmitted());
            $this->assertSame('', (string)$hook->mform->getElementValue('customfield_level'));
            $hook->mform->getElement('customfield_level')->setValue('beginners-only');
        });
        $this->assertStringContainsString('beginners-only', $this->form_html(0));
        $optionid = $this->create_option();
        $this->assertStringContainsString('beginners-only', $this->form_html($optionid));
        $this->assertSame([[(int)$this->booking->cmid, 0], [(int)$this->booking->cmid, $optionid]], $asked);
    }

    /**
     * Without a callback the form stays as it is.
     */
    public function test_form_without_callback(): void {
        $this->redirectHook(option_form_hook::class, static function (): void {
        });
        $html = $this->form_html(0);
        $this->assertStringContainsString('customfield_level', $html);
        $this->assertStringNotContainsString('beginners-only', $html);
    }

    /**
     * Every save is told, for a new option and for an existing one, and the data is stored by then.
     */
    public function test_option_saved(): void {
        global $DB;
        $saved = [];
        $this->redirectHook(option_saved::class, function (option_saved $hook) use (&$saved, $DB): void {
            $saved[] = [$hook->optionid, $hook->isnew, $DB->get_field('booking_options', 'text', ['id' => $hook->optionid])];
        });
        $optionid = $this->create_option();
        booking_option::update([
            'id' => $optionid, 'cmid' => $this->booking->cmid, 'bookingid' => $this->booking->id, 'text' => 'Pilates',
        ]);
        $this->assertSame([[$optionid, true, 'Yoga'], [$optionid, false, 'Pilates']], $saved);
    }

    /**
     * A plugin may leave a custom field out of the form: it keeps its value, and no change is reported.
     */
    public function test_field_left_out_is_no_change(): void {
        global $DB;
        $category = $DB->get_field('customfield_field', 'categoryid', ['shortname' => 'level'], MUST_EXIST);
        $this->getDataGenerator()->get_plugin_generator('core_customfield')->create_field([
            'categoryid' => $category, 'shortname' => 'topic', 'type' => 'select', 'configdata' => ['options' => "A\nB"],
        ]);
        booking_handler::reset_caches();
        $optionid = $this->create_option();
        $save = function (array $left, array $changed) use ($optionid): array {
            singleton_service::destroy_instance();
            $data = (object)[
                'id' => $optionid, 'optionid' => $optionid, 'cmid' => $this->booking->cmid, 'bookingid' => $this->booking->id,
            ];
            fields_info::set_data($data);
            foreach ($left as $key) {
                unset($data->$key);
            }
            foreach ($changed as $key => $value) {
                $data->$key = $value;
            }
            $sink = $this->redirectEvents();
            booking_option::update($data);
            $events = array_filter(
                $sink->get_events(),
                static fn(\core\event\base $event): bool => $event instanceof bookingoption_updated
            );
            $sink->close();
            return array_merge(...array_map(
                static fn(bookingoption_updated $event): array => array_column(
                    json_decode(json_encode($event->other['changes']), true),
                    'formkey'
                ),
                array_values($events)
            ));
        };
        $both = ['customfield_level', 'customfield_topic'];
        $this->assertSame([], $save($both, []));
        $this->assertCount(1, $save(['customfield_level'], ['customfield_topic' => 2]));
        $this->assertSame([], $save($both, []));
        singleton_service::destroy_instance();
        $this->assertEquals(2, singleton_service::get_instance_of_booking_option_settings($optionid)->customfields['topic']);
    }

    /**
     * The fields of a plugin are named to the assistant; without them the description is the usual one.
     */
    public function test_assistant_fields(): void {
        $fields = [];
        $this->redirectHook(assistant_option_fields::class, function (assistant_option_fields $hook) use (&$fields): void {
            foreach ($fields as $shortname => $instruction) {
                $hook->add_field($shortname, $instruction);
            }
        });
        $usual = option_schema_definition::common_properties()['optionfields']['description'];
        $this->assertStringEndsWith('one of its displayed values.', $usual);
        $fields = ['level' => 'who it is for.', 'topic' => 'what it is about.'];
        $this->assertSame(
            $usual . ' For a new option always fill: level: who it is for. topic: what it is about.',
            option_schema_definition::common_properties()['optionfields']['description']
        );
    }
}
