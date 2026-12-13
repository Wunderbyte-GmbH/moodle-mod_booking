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

use mod_booking\hook\booking_review;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_review;
use mod_booking\output\prepageinlinestart;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * "Review booking" of slot bookings and the "Book" button of the inline slot calendar.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\local\slotbooking\slot_review
 * @covers     \mod_booking\hook\booking_review
 * @covers     \mod_booking\output\prepageinlinestart::export_for_template
 */
final class slot_review_test extends booking_advanced_testcase {
    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');
    }

    /**
     * Selection values become sorted ranges, touching slots merged, invalid keys ignored.
     *
     * @return void
     */
    public function test_parse_and_merge(): void {
        $slots = slot_review::parse_selection('300:400, 100:200,200:300,junk,500:450');
        $this->assertCount(3, $slots);
        $this->assertSame([['start' => 100, 'end' => 400]], slot_review::merge($slots));
        $this->assertSame(
            [['start' => 100, 'end' => 200], ['start' => 300, 'end' => 400]],
            slot_review::merge(slot_review::parse_selection('300:400,100:200'))
        );
        $this->assertSame([], slot_review::parse_selection(''));
    }

    /**
     * The review shows start, end, duration and the option; plugins add their rows through the hook.
     *
     * @return void
     */
    public function test_export_with_hook_rows(): void {
        [$optionid, $userid] = $this->create_option();
        $this->assertTrue(slot_review::is_slot_option($optionid));
        $this->assertSame([], slot_review::export_for_template($optionid, $userid), 'Nothing selected, nothing to review.');

        $start = make_timestamp(2050, 6, 8, 10, 0, 0, 'Europe/Vienna');
        (new slotbookingstore($userid, $optionid))->set_slotbooking_data((object)[
            'slot_selection' => $start . ':' . ($start + 6 * HOURSECS),
        ]);

        $seen = null;
        $this->redirectHook(booking_review::class, function (booking_review $hook) use (&$seen) {
            $seen = $hook;
            $hook->add_row('Cost', '30.00 EUR', true);
        });

        $data = slot_review::export_for_template($optionid, $userid);
        $this->assertTrue($data['single']);
        $this->assertSame('10:00', $data['start']['time']);
        $this->assertSame('16:00', $data['end']['time']);
        $labels = array_column($data['rows'], 'value', 'label');
        $this->assertSame('Review car', $labels[get_string('slot_review_option', 'mod_booking')]);
        $this->assertSame('6 hours', $labels[get_string('slot_review_duration', 'mod_booking')]);
        $this->assertSame('30.00 EUR', $labels['Cost']);
        $this->assertTrue(end($data['rows'])['total']);

        $this->assertSame($optionid, $seen->optionid);
        $this->assertSame(6 * HOURSECS, $seen->get_duration());
        $this->assertSame($start, $seen->get_start());
    }

    /**
     * An end at midnight is shown as 24:00 of the day before.
     *
     * @return void
     */
    public function test_end_at_midnight(): void {
        [$optionid, $userid] = $this->create_option();
        $start = make_timestamp(2050, 6, 8, 20, 0, 0, 'Europe/Vienna');
        (new slotbookingstore($userid, $optionid))->set_slotbooking_data((object)[
            'slot_selection' => $start . ':' . ($start + 4 * HOURSECS),
        ]);
        $data = slot_review::export_for_template($optionid, $userid);
        $this->assertSame('24:00', $data['end']['time']);
        $this->assertSame($data['start']['date'], $data['end']['date']);
    }

    /**
     * The inline slot calendar books with "Book", other inline conditions keep "Continue".
     *
     * @return void
     */
    public function test_inline_button_label(): void {
        global $PAGE;
        $renderer = $PAGE->get_renderer('mod_booking');
        $slot = (new prepageinlinestart(1, 2, '', 'slotbooking', 1))->export_for_template($renderer);
        $other = (new prepageinlinestart(1, 2, '', 'customform', 1))->export_for_template($renderer);
        $this->assertSame(get_string('slot_book_button', 'mod_booking'), $slot['continuelabel']);
        $this->assertSame(get_string('continue'), $other['continuelabel']);
    }

    /**
     * A user-defined slot option open around the clock, 1 to 8 hours.
     *
     * @return array{0:int,1:int} optionid, userid
     */
    private function create_option(): array {
        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $student = self::getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Review car',
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => 'userdefined',
            'slot_duration_minutes' => 8 * 60,
            'slot_interval_minutes' => 60,
            'slot_custom_max_duration' => 8 * HOURSECS,
            'slot_custom_min_duration' => HOURSECS,
            'slot_custom_start_interval_minutes' => 30,
            'slot_opening_time' => '00:00',
            'slot_closing_time' => '24:00',
            'slot_valid_from' => make_timestamp(2050, 6, 6, 0, 0, 0, 'Europe/Vienna'),
            'slot_valid_until' => make_timestamp(2050, 6, 20, 0, 0, 0, 'Europe/Vienna'),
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

        return [(int)$option->id, (int)$student->id];
    }
}
