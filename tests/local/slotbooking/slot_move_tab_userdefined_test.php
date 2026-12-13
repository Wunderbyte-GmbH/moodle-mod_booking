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

use cache;
use mod_booking\bo_availability\conditions\slotbooking;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * The "update booking" tab of the booking prepage (book again state).
 *
 * User-defined slots in the standard calendar change or cancel the own booking in the day
 * timeline (own slot dialog), so the update tab, which only knows fixed slots, is not offered there.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\bo_availability\conditions\slotbooking::render_page
 */
final class slot_move_tab_userdefined_test extends booking_advanced_testcase {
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
     * Data provider: slot type, calendar style and whether the update tab is offered.
     *
     * @return array
     */
    public static function move_tab_provider(): array {
        return [
            'user-defined, standard calendar: changed in the day timeline' => ['userdefined', '', false],
            'user-defined, compact calendar: no day timeline, tab stays' => ['userdefined', 'compact', true],
            'fixed slots: tab stays' => ['fixed', '', true],
        ];
    }

    /**
     * Booked, book again allowed: the update tab only where it is the way to change the booking.
     *
     * @dataProvider move_tab_provider
     * @param string $slottype
     * @param string $calendarstyle
     * @param bool $expected
     * @return void
     */
    public function test_move_tab(string $slottype, string $calendarstyle, bool $expected): void {
        [$optionid, $bookingid, $userid] = $this->create_option($slottype);
        $start = make_timestamp(2050, 6, 8, 10, 0, 0, 'Europe/Vienna');
        $this->book($optionid, $bookingid, $userid, $start, $start + 2 * HOURSECS);
        $this->setUser($userid);

        $data = (new slotbooking())->render_page($optionid, $userid, [], false, $calendarstyle)['data'][0]['data'];

        $this->assertSame($expected, !empty($data['showmovetab']));
        $this->assertSame($expected, !empty($data['baid']));
    }

    /**
     * Book one slot for the user (one BOOKED answer).
     *
     * @param int $optionid
     * @param int $bookingid
     * @param int $userid
     * @param int $start
     * @param int $end
     * @return void
     */
    private function book(int $optionid, int $bookingid, int $userid, int $start, int $end): void {
        global $DB;
        $answer = (object) [
            'bookingid' => $bookingid,
            'optionid' => $optionid,
            'userid' => $userid,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
            'places' => 1,
            'timecreated' => time(),
            'timemodified' => time(),
            'startdate' => $start,
            'enddate' => $end,
            'json' => '',
        ];
        slot_answer::set_slot_data($answer, ['slots' => [['start' => $start, 'end' => $end]], 'teachers' => []]);
        $DB->insert_record('booking_answers', $answer);
        cache::make('mod_booking', 'bookingoptionsanswers')->delete($optionid);
        singleton_service::destroy_instance();
    }

    /**
     * A self-rebookable slot option, 10:00 - 18:00, in which booking again is allowed right away.
     *
     * @param string $slottype 'fixed' (2 hour slots) or 'userdefined' (1 to 8 hours)
     * @return array{0:int,1:int,2:int} [optionid, bookingid, studentid]
     */
    private function create_option(string $slottype): array {
        global $DB;

        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $student = self::getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Slot option ' . uniqid('', true),
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => $slottype,
            'slot_duration_minutes' => $slottype === 'fixed' ? 120 : 8 * 60,
            'slot_interval_minutes' => $slottype === 'fixed' ? 120 : 60,
            'slot_custom_max_duration' => 8 * HOURSECS,
            'slot_custom_min_duration' => HOURSECS,
            'slot_custom_start_interval_minutes' => 30,
            'slot_opening_time' => '10:00',
            'slot_closing_time' => '18:00',
            'slot_valid_from' => make_timestamp(2050, 6, 6, 0, 0, 0, 'Europe/Vienna'),
            'slot_valid_until' => make_timestamp(2050, 6, 20, 0, 0, 0, 'Europe/Vienna'),
            'slot_max_participants_per_slot' => 1,
            'slot_max_slots_per_user' => 2,
            'slot_booking_view_mode' => 'calendar',
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
            'slot_allow_self_rebooking' => 1,
            'slot_change_deadline_minutes' => '',
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }

        $option = $plugingenerator->create_option((object) $record);
        $optionid = (int) $option->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        // Book again right away (Fall 2: the update form is offered as a tab of the booking prepage).
        $json = json_decode($DB->get_field('booking_options', 'json', ['id' => $optionid]) ?: '{}');
        $json->multiplebookings = 1;
        $json->allowtobookagainafter = 0;
        $DB->set_field('booking_options', 'json', json_encode($json), ['id' => $optionid]);
        cache::make('mod_booking', 'bookingoptionsettings')->delete($optionid);

        $DB->set_field('booking', 'cancancelbook', 1, ['id' => $settings->bookingid]);
        cache::make('mod_booking', 'cachedbookinginstances')->delete((int) $settings->cmid);
        singleton_service::destroy_instance();

        return [$optionid, (int) $settings->bookingid, (int) $student->id];
    }
}
