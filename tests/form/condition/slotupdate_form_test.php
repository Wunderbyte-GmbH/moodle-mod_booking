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
use DOMDocument;
use DOMXPath;
use mod_booking\form\condition\slotupdate_form;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\slotbooking\slot_dto;
use mod_booking\local\slotbooking\slot_mover;
use mod_booking\local\slotbooking\slot_rules;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Tests for the "Update booking" form (move dialog): its slots come from the calendar data element.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\form\condition\slotupdate_form
 */
final class slotupdate_form_test extends booking_advanced_testcase {
    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Slot types the move dialog is used for.
     *
     * @return array[]
     */
    public static function slot_type_provider(): array {
        return [
            'fixed' => ['fixed'],
            'rolling' => ['rolling'],
            'session' => ['session'],
        ];
    }

    /**
     * The move dialog embeds the move targets (open slots plus the booked one) in the calendar data
     * element, not as a form input.
     *
     * @dataProvider slot_type_provider
     * @param string $type slot type
     * @return void
     */
    public function test_calendar_data_holds_move_targets(string $type): void {
        [$optionid, $userid, $baid, $bookedkey] = $this->create_booked_option($type);
        $this->setUser($userid);

        $html = $this->render_form($optionid, $userid, $baid);
        $this->assertStringNotContainsString('name="slot_calendar_data"', $html);

        $slots = $this->calendar_slots($html);
        $expected = json_decode(json_encode(slot_mover::get_move_context($optionid, $baid)['targetslots']), true);
        $this->assertSame($expected, $slots);
        $this->assertContains($bookedkey, array_column($slots, 'key'), 'The booked slot can be kept or given up.');
    }

    /**
     * A reload of the move dialog (e.g. after a validation error) builds the move targets again; an
     * old copy sent by the browser is not used.
     *
     * @dataProvider slot_type_provider
     * @param string $type slot type
     * @return void
     */
    public function test_reload_builds_move_targets_again(string $type): void {
        [$optionid, $userid, $baid, $bookedkey] = $this->create_booked_option($type);
        $this->setUser($userid);

        $stale = [['key' => '1:2', 'start' => 1, 'end' => 2]];
        $form = new slotupdate_form(null, null, 'post', '', [], true, slotupdate_form::mock_ajax_submit([
            'id' => $optionid,
            'userid' => $userid,
            'baid' => $baid,
            'selfservice' => 1,
            'slot_selection' => $bookedkey,
            'slot_update_current' => json_encode([$bookedkey]),
            'slot_update_locked' => json_encode([]),
            'slot_update_confirmed' => 0,
            'slot_calendar_data' => json_encode($stale),
        ]), true);
        $slots = $this->calendar_slots($form->render());

        $keys = array_column($slots, 'key');
        $this->assertNotContains('1:2', $keys);
        $this->assertContains($bookedkey, $keys);
        $this->assertSame(
            array_column(slot_mover::get_move_context($optionid, $baid)['targetslots'], 'key'),
            $keys
        );
    }

    /**
     * Move targets with different prices carry their own price, and the price difference of a move
     * is calculated on the server, whatever the browser sends.
     *
     * @return void
     */
    public function test_price_difference_is_calculated_on_the_server(): void {
        [$optionid, $userid, $baid, $bookedkey, $bookingid] = $this->create_booked_option('fixed');
        $this->add_price_rule($optionid, '10:00', '12:00', 5.0);
        $this->setUser($userid);

        $slots = array_column($this->calendar_slots($this->render_form($optionid, $userid, $baid)), null, 'key');
        $target = null;
        foreach ($slots as $key => $slot) {
            if (date('H:i', (int)$slot['start']) === '10:00') {
                $target = $slot;
                break;
            }
        }
        $this->assertNotNull($target, 'There is a 10:00 slot to move to.');
        $this->assertEqualsWithDelta((float)$slots[$bookedkey]['price'] + 5.0, (float)$target['price'], 0.001);

        // The browser claims every slot is free of charge: the plan still asks for the difference.
        $fake = array_map(static fn(array $slot): array => ['price' => 0] + $slot, array_values($slots));
        $form = new slotupdate_form(null, null, 'post', '', [], true, slotupdate_form::mock_ajax_submit([
            'id' => $optionid,
            'userid' => $userid,
            'baid' => $baid,
            'selfservice' => 1,
            'slot_selection' => $target['key'],
            'slot_update_current' => json_encode([$bookedkey]),
            'slot_update_locked' => json_encode([]),
            'slot_update_confirmed' => 0,
            'slot_calendar_data' => json_encode($fake),
        ]), true);
        $result = $form->process_dynamic_submission();

        $this->assertSame('needsconfirm', $result->status);
        $this->assertEqualsWithDelta(5.0, (float)$result->netdelta, 0.001);
        $this->assertSame('cart', $result->route);
    }

    /**
     * Render the move dialog as it opens.
     *
     * @param int $optionid
     * @param int $userid
     * @param int $baid
     * @return string
     */
    private function render_form(int $optionid, int $userid, int $baid): string {
        $form = new slotupdate_form(null, null, 'post', '', [], true, [
            'id' => $optionid,
            'userid' => $userid,
            'baid' => $baid,
            'selfservice' => 1,
        ], true);
        $form->set_data_for_dynamic_submission();
        return $form->render();
    }

    /**
     * The slots of the calendar data element in a rendered form.
     *
     * @param string $html
     * @return array
     */
    private function calendar_slots(string $html): array {
        $document = new DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $elements = (new DOMXPath($document))->query('//*[@data-region="slot-calendar-data"]');
        $this->assertSame(1, $elements->length, 'The form has one calendar data element.');
        $script = (new DOMXPath($document))->query('./script[@data-name="slots"]', $elements->item(0))->item(0);
        $this->assertNotNull($script, 'The slots are in a JSON script element.');
        $slots = json_decode($script->textContent, true);
        $this->assertIsArray($slots);
        return $slots;
    }

    /**
     * A self-rebookable option of the given slot type in 2050, with the first slot booked by a student.
     *
     * @param string $type fixed, rolling or session
     * @return array{0:int, 1:int, 2:int, 3:string, 4:int} optionid, userid, baid, booked slot key, bookingid
     */
    private function create_booked_option(string $type): array {
        global $DB;

        $course = self::getDataGenerator()->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $student = self::getDataGenerator()->create_user();
        self::getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Update option ' . uniqid('', true),
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => $type,
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'slot_custom_max_duration' => 60 * MINSECS,
            'slot_custom_min_duration' => 60 * MINSECS,
            'slot_custom_max_days' => DAYSECS,
            'slot_custom_start_interval_minutes' => 30,
            'slot_opening_time' => $type === 'session' ? '00:00' : '09:00',
            'slot_closing_time' => $type === 'session' ? '23:59' : '12:00',
            'slot_valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'slot_valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'slot_max_participants_per_slot' => 3,
            'slot_max_slots_per_user' => 3,
            'slot_booking_view_mode' => 'calendar',
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
            'slot_allow_self_rebooking' => 1,
            'slot_change_deadline_minutes' => '',
        ];
        $days = $type === 'session' ? [1, 2, 3, 4, 5, 6, 7] : [1, 5];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = in_array($day, $days, true) ? 1 : 0;
        }
        if ($type === 'session') {
            $sessions = [
                [strtotime('2050-01-07 09:00:00 UTC'), strtotime('2050-01-07 10:00:00 UTC')],
                [strtotime('2050-01-10 09:00:00 UTC'), strtotime('2050-01-10 10:00:00 UTC')],
            ];
            foreach ($sessions as $index => $range) {
                $record['optiondateid_' . $index] = 0;
                $record['daystonotify_' . $index] = 0;
                $record['coursestarttime_' . $index] = $range[0];
                $record['courseendtime_' . $index] = $range[1];
            }
        }

        $option = $plugingenerator->create_option((object)$record);
        $optionid = (int)$option->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $bookingid = (int)$settings->bookingid;
        $DB->set_field('booking', 'cancancelbook', 1, ['id' => $bookingid]);
        cache::make('mod_booking', 'cachedbookinginstances')->delete((int)$settings->cmid);
        singleton_service::destroy_instance();

        $slots = slot_dto::build_picker_slots($optionid, (int)$student->id);
        $this->assertNotEmpty($slots);
        $first = $slots[0];

        $answer = (object)[
            'bookingid' => $bookingid,
            'optionid' => $optionid,
            'userid' => (int)$student->id,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
            'places' => 1,
            'timecreated' => time(),
            'timemodified' => time(),
            'startdate' => (int)$first['start'],
            'enddate' => (int)$first['end'],
            'json' => '',
        ];
        slot_answer::set_slot_data($answer, [
            'slots' => [['start' => (int)$first['start'], 'end' => (int)$first['end']]],
            'teachers' => [],
        ]);
        $baid = (int)$DB->insert_record('booking_answers', $answer);
        cache::make('mod_booking', 'bookingoptionsanswers')->delete($optionid);
        singleton_service::destroy_instance();
        slot_availability::clear_request_cache();

        return [$optionid, (int)$student->id, $baid, $first['start'] . ':' . $first['end'], $bookingid];
    }

    /**
     * Add a price rule that changes the price of slots in a time range.
     *
     * @param int $optionid
     * @param string $from HH:MM
     * @param string $to HH:MM
     * @param float $delta added to the price
     * @return void
     */
    private function add_price_rule(int $optionid, string $from, string $to, float $delta): void {
        global $DB;
        $ruleid = (int)$DB->insert_record('booking_slot_rule', (object)[
            'optionid' => $optionid,
            'ruletype' => 'price',
            'priority' => 1,
            'activefrom' => 0,
            'activeuntil' => 0,
            'weekdays' => '',
            'timerangestart' => $from,
            'timerangeend' => $to,
            'timecreated' => time(),
        ]);
        $DB->insert_record('booking_slot_rule_price', (object)[
            'ruleid' => $ruleid,
            'pricecategoryidentifier' => 'default',
            'mode' => 'delta',
            'value' => $delta,
            'currency' => 'EUR',
            'timecreated' => time(),
        ]);
        cache::make('mod_booking', 'slotrulepricesbyoption')->purge();
        slot_rules::reset_caches();
        singleton_service::destroy_instance();
        slot_availability::clear_request_cache();
    }
}
