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

use advanced_testcase;
use mod_booking_generator;
use stdClass;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once($CFG->dirroot . '/mod/booking/locallib.php');

/**
 * A meeting field of an option date is labelled the same way wherever it is shown: a preset
 * name (teamsmeeting, zoommeeting, ...) shows its lang string, a free-text name is shown as entered.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\booking_option::render_customfield_data
 */
final class optiondate_meeting_label_test extends advanced_testcase {
    /** @var booking_option The booking option of the test. */
    private booking_option $option;

    /** @var int Id of the option date of the option. */
    private int $optiondateid;

    /**
     * Tests set up: an option with one option date.
     */
    public function setUp(): void {
        global $DB;

        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        singleton_service::destroy_instance();

        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $record = $plugingenerator->create_option((object)[
            'bookingid' => $booking->id,
            'text' => 'Option with a meeting',
            'courseid' => $course->id,
            'maxanswers' => 5,
            'optiondateid_1' => '0',
            'daystonotify_1' => '0',
            'coursestarttime_1' => time() + DAYSECS,
            'courseendtime_1' => time() + DAYSECS + HOURSECS,
        ]);
        $this->optiondateid = (int)$DB->get_field('booking_optiondates', 'id', ['optionid' => $record->id], MUST_EXIST);

        singleton_service::destroy_instance();
        $settings = singleton_service::get_instance_of_booking_option_settings($record->id);
        $this->option = singleton_service::get_instance_of_booking_option($settings->cmid, $settings->id);
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * Preset and free-text names of meeting fields, with the label that is expected for them.
     *
     * @return array
     */
    public static function meeting_names_provider(): array {
        return [
            'preset teams' => ['teamsmeeting', 'teamsmeeting'],
            'preset zoom' => ['zoommeeting', 'zoommeeting'],
            'free text' => ['TeamsMeeting', null],
        ];
    }

    /**
     * The label a meeting field is expected to show.
     *
     * @param string $name
     * @param string|null $stringkey lang string key of a preset name, null for a free-text name
     * @return string
     */
    private function expected_label(string $name, ?string $stringkey): string {
        return $stringkey === null ? $name : get_string($stringkey, 'mod_booking');
    }

    /**
     * A meeting field of the option date.
     *
     * @param string $name
     * @return stdClass
     */
    private function field(string $name): stdClass {
        return (object)[
            'id' => 1,
            'optionid' => $this->option->optionid,
            'optiondateid' => $this->optiondateid,
            'cfgname' => $name,
            'value' => 'https://meeting.example/room',
        ];
    }

    /**
     * The button in the Moodle calendar event carries the label of the field.
     *
     * @dataProvider meeting_names_provider
     * @param string $name
     * @param string|null $stringkey
     */
    public function test_calendar_button_shows_the_label(string $name, ?string $stringkey): void {
        $rendered = $this->option->render_customfield_data(
            $this->field($name),
            $this->optiondateid,
            MOD_BOOKING_DESCRIPTION_CALENDAR,
            true
        );

        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $rendered['value']);
        $links = $dom->getElementsByTagName('a');
        $this->assertSame(1, $links->length);
        $this->assertSame($this->expected_label($name, $stringkey), trim($links->item(0)->textContent));
    }

    /**
     * The line in the ics description carries the label of the field in front of the link.
     *
     * @dataProvider meeting_names_provider
     * @param string $name
     * @param string|null $stringkey
     */
    public function test_ical_line_shows_the_label(string $name, ?string $stringkey): void {
        $rendered = $this->option->render_customfield_data(
            $this->field($name),
            $this->optiondateid,
            MOD_BOOKING_DESCRIPTION_ICAL,
            true
        );

        [$label, $link] = explode(': ', $rendered['value'], 2);
        $this->assertSame(s($this->expected_label($name, $stringkey)), $label);
        $this->assertStringContainsString('/mod/booking/link.php', $link);
    }
}
