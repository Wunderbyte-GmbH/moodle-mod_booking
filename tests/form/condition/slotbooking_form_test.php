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
 * Tests for slotbooking dynamic form.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use cache;
use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMXPath;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking\external\get_slots;
use mod_booking\form\condition\slotbooking_form;
use mod_booking\form\teacherunavailability_form;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\slotbooking\slot_rules;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * PHPUnit tests for slotbooking_form.
 *
 * @covers \mod_booking\form\condition\slotbooking_form
 */
final class slotbooking_form_test extends booking_advanced_testcase {
    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Data provider for slot mode coverage.
     *
     * @return array[]
     */
    public static function slot_mode_provider(): array {
        $fridaystart = strtotime('2050-01-07 09:00:00 UTC');
        $fridayend = strtotime('2050-01-07 17:00:00 UTC');
        $mondaystart = strtotime('2050-01-10 09:00:00 UTC');
        $mondayend = strtotime('2050-01-10 17:00:00 UTC');

        return [
            'fixed_slots_with_gap_days' => [[
                'slot_type' => 'fixed',
                'booking_interface' => 'list',
                'slot_duration_minutes' => 60,
                'slot_interval_minutes' => 60,
                'slot_start_interval_minutes' => 30,
                'slot_max_days_per_slot' => 1,
                'opening_time' => '09:00',
                'closing_time' => '12:00',
                'valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
                'valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
                'days_of_week' => '1,5',
                'max_participants_per_slot' => 3,
                'max_slots_per_user' => 3,
                'expectedrendercontains' => ['slot_selection'],
                'expectweekendgap' => true,
                'expectslotsatleast' => 2,
            ]],
            'rolling_slots_calendar_mode' => [[
                'slot_type' => 'rolling',
                'booking_interface' => 'calendar',
                'slot_duration_minutes' => 60,
                'slot_interval_minutes' => 30,
                'slot_start_interval_minutes' => 30,
                'slot_max_days_per_slot' => 1,
                'opening_time' => '09:00',
                'closing_time' => '12:00',
                'valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
                'valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
                'days_of_week' => '1,5',
                'max_participants_per_slot' => 3,
                'max_slots_per_user' => 1,
                'expectedrendercontains' => ['booking-slot-calendar-picker', 'booking-slot-fixed-editor'],
                'expectweekendgap' => true,
                'expectslotsatleast' => 8,
            ]],
            'session_slots_from_optiondates' => [[
                'slot_type' => 'session',
                'booking_interface' => 'list',
                'slot_duration_minutes' => 60,
                'slot_interval_minutes' => 60,
                'slot_start_interval_minutes' => 30,
                'slot_max_days_per_slot' => 1,
                'opening_time' => '00:00',
                'closing_time' => '23:59',
                'valid_from' => strtotime('2050-01-01 00:00:00 UTC'),
                'valid_until' => strtotime('2050-01-31 23:59:59 UTC'),
                'days_of_week' => '1,2,3,4,5,6,7',
                'max_participants_per_slot' => 3,
                'max_slots_per_user' => 2,
                'optiondates' => [
                    [$fridaystart, $fridayend],
                    [$mondaystart, $mondayend],
                ],
                'expectedrendercontains' => ['slot_selection'],
                'expectweekendgap' => true,
                'expectslotsatleast' => 2,
            ]],
            'user_defined_slots' => [[
                'slot_type' => 'userdefined',
                'booking_interface' => 'calendar',
                'slot_duration_minutes' => 180,
                'slot_interval_minutes' => 60,
                'slot_start_interval_minutes' => 30,
                'slot_max_days_per_slot' => 2,
                'opening_time' => '09:00',
                'closing_time' => '12:00',
                'valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
                'valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
                'days_of_week' => '1,5',
                'max_participants_per_slot' => 3,
                'max_slots_per_user' => 1,
                'expectedrendercontains' => ['booking-slot-calendar-picker', 'booking-slot-custom-editor'],
                'expectweekendgap' => true,
                'expectslotsatleast' => 0,
            ]],
        ];
    }

    /**
     * Verify supported slot modes and render output.
     *
     * @dataProvider slot_mode_provider
     * @param array $slotconfig
     *
     * @covers \mod_booking\form\condition\slotbooking_form
     */
    public function test_slot_modes_and_rendering(array $slotconfig): void {
        [$option, $userid] = $this->create_slot_option_with_config($slotconfig);

        $form = new slotbooking_form(null, [], 'post', '', [], true, [
            'id' => $option->id,
            'userid' => $userid,
        ], true);

        $html = $form->render();
        foreach ($slotconfig['expectedrendercontains'] as $fragment) {
            $this->assertStringContainsString($fragment, $html);
        }

        if ($slotconfig['slot_type'] === 'userdefined') {
            $customdays = $this->invoke_private_static(
                slotbooking_form::class,
                'get_custom_open_days',
                [$option->id, $userid]
            );
            $this->assertNotEmpty($customdays);
            foreach ($customdays as $entry) {
                $dayofweek = (int)date('N', (int)$entry['start']);
                $this->assertContains($dayofweek, [1, 5]);
            }
            return;
        }

        $openslots = $this->invoke_private_static(slotbooking_form::class, 'get_open_slots', [$option->id, $userid]);
        $this->assertGreaterThanOrEqual($slotconfig['expectslotsatleast'], count($openslots));

        if (!empty($slotconfig['expectweekendgap'])) {
            $days = array_values(array_unique(array_map(static function (array $slot): string {
                return date('N', (int)$slot['start']);
            }, $openslots)));
            sort($days);
            $this->assertSame(['1', '5'], $days);
        }
    }

    /**
     * Data provider for validation scenarios.
     *
     * @return array[]
     */
    public static function validation_provider(): array {
        return [
            'fixed_valid_two_slots_with_weekend_gap' => [[
                'slot_type' => 'fixed',
                'max_slots_per_user' => 2,
                'days_of_week' => '1,5',
                'selectionmode' => 'first_two',
                'expecterror' => false,
            ]],
            'fixed_too_many_selected' => [[
                'slot_type' => 'fixed',
                'max_slots_per_user' => 1,
                'days_of_week' => '1,5',
                'selectionmode' => 'first_two',
                'expecterror' => true,
            ]],
            'userdefined_invalid_duration' => [[
                'slot_type' => 'userdefined',
                'max_slots_per_user' => 1,
                'days_of_week' => '1,5',
                'selectionmode' => 'invalid_userdefined_duration',
                'expecterror' => true,
            ]],
        ];
    }

    /**
     * Validation behavior for different slot configurations.
     *
     * @dataProvider validation_provider
     * @param array $scenario
     *
     * @covers \mod_booking\form\condition\slotbooking_form
     */
    public function test_validation_scenarios(array $scenario): void {
        [$option, $userid] = $this->create_slot_option_with_config([
            'slot_type' => $scenario['slot_type'],
            'booking_interface' => 'list',
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 30,
            'slot_start_interval_minutes' => 30,
            'slot_max_days_per_slot' => 2,
            'opening_time' => '09:00',
            'closing_time' => '12:00',
            'valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'days_of_week' => $scenario['days_of_week'],
            'max_participants_per_slot' => 3,
            'max_slots_per_user' => $scenario['max_slots_per_user'],
        ]);

        $form = new slotbooking_form(null, [], 'post', '', [], true, [
            'id' => $option->id,
            'userid' => $userid,
        ], true);

        $submitted = [
            'id' => $option->id,
            'userid' => $userid,
            'slot_validation_error_target' => 'slot_selection',
            'slot_max_selection' => $scenario['max_slots_per_user'],
            'slot_teachers_required_count' => 0,
            'slot_teacher_selection' => json_encode([]),
        ];

        if ($scenario['slot_type'] === 'userdefined') {
            $submitted['slot_custom_start'] = strtotime('2050-01-07 09:00:00 UTC');
            $submitted['slot_custom_duration'] = ($scenario['selectionmode'] === 'invalid_userdefined_duration') ? 123 : 3600;
        } else {
            $openslots = $this->invoke_private_static(slotbooking_form::class, 'get_open_slots', [$option->id, $userid]);
            $this->assertNotEmpty($openslots);

            $selected = [$openslots[0]['key']];
            if ($scenario['selectionmode'] === 'first_two' && !empty($openslots[1]['key'])) {
                $selected[] = $openslots[1]['key'];
            }

            $submitted['slot_selection'] = implode(',', $selected);
        }

        $errors = $form->validation($submitted, []);

        if (!empty($scenario['expecterror'])) {
            $this->assertArrayHasKey('slot_selection', $errors);
        } else {
            $this->assertSame([], $errors);
        }
    }

    /**
     * Two slots picked together in one submission that overlap each other in time must be
     * rejected, even though each one individually is still open (neither is in the database
     * yet, so checking each against the option's existing bookings alone would not catch this).
     *
     * @return void
     */
    public function test_overlapping_multi_selection_is_rejected(): void {
        [$option, $userid] = $this->create_slot_option_with_config([
            'slot_type' => 'rolling',
            'booking_interface' => 'list',
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 30,
            'slot_start_interval_minutes' => 30,
            'slot_max_days_per_slot' => 1,
            'opening_time' => '09:00',
            'closing_time' => '12:00',
            'valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'days_of_week' => '1,5',
            'max_participants_per_slot' => 3,
            'max_slots_per_user' => 3,
        ]);

        $form = new slotbooking_form(null, [], 'post', '', [], true, [
            'id' => $option->id,
            'userid' => $userid,
        ], true);

        $openslots = $this->invoke_private_static(slotbooking_form::class, 'get_open_slots', [$option->id, $userid]);
        $this->assertGreaterThanOrEqual(2, count($openslots));
        // Rolling slots slide by slot_start_interval_minutes (30) with a longer duration (60),
        // so consecutive candidates from get_open_slots() overlap by design.
        $this->assertGreaterThan((int)$openslots[1]['start'], (int)$openslots[0]['end']);

        $errors = $form->validation([
            'id' => $option->id,
            'userid' => $userid,
            'slot_validation_error_target' => 'slot_selection',
            'slot_max_selection' => 3,
            'slot_teachers_required_count' => 0,
            'slot_teacher_selection' => json_encode([]),
            'slot_selection' => $openslots[0]['key'] . ',' . $openslots[1]['key'],
        ], []);

        $this->assertArrayHasKey('slot_selection', $errors);
        $this->assertSame(get_string('slot_error_selection_overlap', 'mod_booking'), $errors['slot_selection']);
    }

    /**
     * Re-validating a slot the user has already booked (or holds via the shopping cart) must not
     * flag it as "no longer available" because of the user's own answer occupying it - this is
     * the regression guard for the reported bug where the calendar, kept visible on the checkout
     * page, re-ran validation against the user's own already-booked slot.
     *
     * @return void
     */
    public function test_own_already_booked_slot_revalidates_without_conflict(): void {
        [$option, $userid] = $this->create_slot_option_with_config([
            'slot_type' => 'fixed',
            'booking_interface' => 'list',
            'slot_duration_minutes' => 30,
            'slot_interval_minutes' => 30,
            'slot_start_interval_minutes' => 30,
            'slot_max_days_per_slot' => 1,
            'opening_time' => '09:00',
            'closing_time' => '12:00',
            'valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'days_of_week' => '1,5',
            'max_participants_per_slot' => 1,
            'max_slots_per_user' => 1,
        ]);

        $openslots = $this->invoke_private_static(slotbooking_form::class, 'get_open_slots', [$option->id, $userid]);
        $this->assertNotEmpty($openslots);
        $slot = $openslots[0];

        $this->create_booked_slot_answer($option->id, $userid, (int)$slot['start'], (int)$slot['end']);
        singleton_service::destroy_instance();

        $form = new slotbooking_form(null, [], 'post', '', [], true, [
            'id' => $option->id,
            'userid' => $userid,
        ], true);

        $errors = $form->validation([
            'id' => $option->id,
            'userid' => $userid,
            'slot_validation_error_target' => 'slot_selection',
            'slot_max_selection' => 1,
            'slot_teachers_required_count' => 0,
            'slot_teacher_selection' => json_encode([]),
            'slot_selection' => $slot['key'],
        ], []);

        $this->assertSame([], $errors);
    }

    /**
     * Once max_slots_per_user is used up, submitting a further, entirely free and non-overlapping
     * slot must be rejected with the dedicated "maximum reached" message - not with a generic
     * "no longer available" one, and above all not silently accepted (book_user_on_option() would
     * then no-op and the user would see a confirmation for a booking that never happened).
     *
     * The list row no longer even offers booking in this state (alreadybooked claims the button,
     * see booking_slotbooking_userdefined.feature), so this server-side guard is what keeps a
     * stale page or a direct webservice call from slipping through.
     *
     * @return void
     */
    public function test_userdefined_second_slot_beyond_max_is_rejected(): void {
        [$option, $userid] = $this->create_slot_option_with_config([
            'slot_type' => 'userdefined',
            'booking_interface' => 'calendar',
            'slot_duration_minutes' => 45,
            'slot_interval_minutes' => 15,
            'slot_start_interval_minutes' => 15,
            'slot_max_days_per_slot' => 1,
            'opening_time' => '09:00',
            'closing_time' => '17:00',
            'valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'days_of_week' => '1,2,3,4,5,6,7',
            'max_participants_per_slot' => 5,
            'max_slots_per_user' => 1,
        ]);

        // Derive the times from the option's own open days rather than hardcoding them: the
        // opening hours are applied in the server timezone, so fixed UTC timestamps would land
        // outside the opening window and trip an earlier validation branch instead.
        $openday = $this->invoke_private_static(
            slotbooking_form::class,
            'get_custom_open_days',
            [$option->id, $userid]
        )[0];
        $firststart = (int)$openday['openfrom'];

        // The one slot the user is allowed to have.
        $this->create_booked_slot_answer($option->id, $userid, $firststart, $firststart + 2700);
        singleton_service::destroy_instance();

        $form = new slotbooking_form(null, [], 'post', '', [], true, [
            'id' => $option->id,
            'userid' => $userid,
        ], true);

        // A second slot two hours later - free, and deliberately NOT overlapping the first one, so
        // the only possible reason to reject it is the exhausted per-user slot allowance.
        $secondstart = $firststart + 2 * HOURSECS;
        $errors = $form->validation([
            'id' => $option->id,
            'userid' => $userid,
            'slot_validation_error_target' => 'slot_calendar_ui',
            'slot_custom_start' => $secondstart,
            'slot_custom_duration' => 2700,
        ], []);

        $this->assertArrayHasKey('slot_calendar_ui', $errors);
        $this->assertSame(
            get_string('slot_error_max_slots_reached', 'mod_booking'),
            $errors['slot_calendar_ui']
        );
    }

    /**
     * A user can hold more than one active answer for the same option at once ("book again" /
     * multiplebookings, e.g. several separately purchased "phases" added to the cart one at a
     * time). Re-validating a selection spanning slots from *several* of the user's own answers
     * must not flag any of them as conflicting - excluding only the first own answer id (instead
     * of all of them) was the actual root cause behind the reported bug persisting.
     *
     * @return void
     */
    public function test_own_slots_across_multiple_answers_revalidate_without_conflict(): void {
        [$option, $userid] = $this->create_slot_option_with_config([
            'slot_type' => 'fixed',
            'booking_interface' => 'list',
            'slot_duration_minutes' => 30,
            'slot_interval_minutes' => 30,
            'slot_start_interval_minutes' => 30,
            'slot_max_days_per_slot' => 1,
            'opening_time' => '09:00',
            'closing_time' => '12:00',
            'valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'days_of_week' => '1,5',
            'max_participants_per_slot' => 1,
            'max_slots_per_user' => 10,
        ]);

        $openslots = $this->invoke_private_static(slotbooking_form::class, 'get_open_slots', [$option->id, $userid]);
        $this->assertGreaterThanOrEqual(2, count($openslots));
        $firstslot = $openslots[0];
        $secondslot = $openslots[1];

        // Two separate answers (two "phases"), not one answer holding both slots.
        $this->create_booked_slot_answer($option->id, $userid, (int)$firstslot['start'], (int)$firstslot['end']);
        $this->create_booked_slot_answer($option->id, $userid, (int)$secondslot['start'], (int)$secondslot['end']);
        singleton_service::destroy_instance();

        $form = new slotbooking_form(null, [], 'post', '', [], true, [
            'id' => $option->id,
            'userid' => $userid,
        ], true);

        $errors = $form->validation([
            'id' => $option->id,
            'userid' => $userid,
            'slot_validation_error_target' => 'slot_selection',
            'slot_max_selection' => 10,
            'slot_teachers_required_count' => 0,
            'slot_teacher_selection' => json_encode([]),
            'slot_selection' => $firstslot['key'] . ',' . $secondslot['key'],
        ], []);

        $this->assertSame([], $errors);
    }

    /**
     * Insert a booked slot answer directly (bypassing the full checkout flow), matching the
     * pattern used by the other slotbooking tests.
     *
     * @param int $optionid booking option id
     * @param int $userid user id
     * @param int $start slot start timestamp
     * @param int $end slot end timestamp
     * @return int booking answer id
     */
    private function create_booked_slot_answer(int $optionid, int $userid, int $start, int $end): int {
        global $DB;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $answer = (object) [
            'bookingid' => (int)$settings->bookingid,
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

        $baid = (int) $DB->insert_record('booking_answers', $answer);
        // Make the direct insert visible to the next read (mirrors the invalidation the real
        // booking flow performs, see e.g. classes/external/bookit.php).
        \cache::make('mod_booking', 'bookingoptionsanswers')->delete($optionid);

        return $baid;
    }

    /**
     * The open days offered for user-defined slots stop at the end of a rolling window, even though
     * that window is shorter than the 90 days the picker looks ahead by default.
     *
     * @return void
     */
    public function test_userdefined_open_days_stop_at_rolling_window(): void {
        global $DB;
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');

        [$option, $userid] = $this->create_slot_option_with_config([
            'slot_type' => 'userdefined',
            'booking_interface' => 'calendar',
            'slot_duration_minutes' => 120,
            'slot_interval_minutes' => 15,
            'slot_start_interval_minutes' => 15,
            'slot_max_days_per_slot' => 1,
            'opening_time' => '00:00',
            'closing_time' => '24:00',
            'valid_from' => 0,
            'valid_until' => 0,
            'days_of_week' => '1,2,3,4,5,6,7',
            'max_participants_per_slot' => 1,
            'max_slots_per_user' => 1,
        ]);

        $beforewindow = $this->invoke_private_static(slotbooking_form::class, 'get_custom_open_days', [$option->id, $userid]);
        $this->assertNotEmpty($beforewindow);
        $this->assertGreaterThan(time() + 60 * DAYSECS, (int)end($beforewindow)['openuntil'], 'Without a window: 90 days ahead.');

        $DB->set_field('booking_slot_config', 'valid_duration_value', 2, ['optionid' => $option->id]);
        $DB->set_field('booking_slot_config', 'valid_duration_unit', 'weeks', ['optionid' => $option->id]);
        booking_option::purge_cache_for_option($option->id);
        singleton_service::destroy_instance();

        $windowend = (new \DateTimeImmutable('today', new \DateTimeZone('Europe/Vienna')))->modify('+14 days')->getTimestamp();
        $days = $this->invoke_private_static(slotbooking_form::class, 'get_custom_open_days', [$option->id, $userid]);

        $this->assertNotEmpty($days);
        $this->assertLessThanOrEqual($windowend, (int)end($days)['openuntil']);
    }

    /**
     * The open days of a user-defined option start at midnight also after a DST change, and a closing
     * time of 24:00 ends at the next midnight (23 or 25 hours on the day of the change).
     *
     * Days used to be stepped by a fixed 24 hours, so after the change every day started at 23:00 or
     * 01:00 and bookings were shown on the wrong day.
     *
     * @return void
     */
    public function test_userdefined_open_days_follow_midnight_across_dst_change(): void {
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');
        $vienna = new \DateTimeZone('Europe/Vienna');
        [$option, $userid] = $this->create_userdefined_option_around_the_clock(
            (new \DateTimeImmutable('2050-10-27 00:00', $vienna))->getTimestamp(),
            (new \DateTimeImmutable('2050-11-02 00:00', $vienna))->getTimestamp()
        );

        $days = $this->invoke_private_static(slotbooking_form::class, 'get_custom_open_days', [$option->id, $userid]);

        $this->assertCount(7, $days);
        $previousend = null;
        foreach ($days as $day) {
            $start = (new \DateTimeImmutable('@' . (int)$day['start']))->setTimezone($vienna);
            $this->assertSame('00:00', $start->format('H:i'), 'Each day starts at local midnight.');
            $this->assertSame((int)$day['end'], (int)$day['openuntil'], 'Closing time 24:00 ends at the next midnight.');
            if ($previousend !== null) {
                $this->assertSame($previousend, (int)$day['start'], 'Days follow each other without gap or overlap.');
            }
            $previousend = (int)$day['end'];
            if ($start->format('Y-m-d') === '2050-10-30') {
                $this->assertSame(25 * HOURSECS, (int)$day['end'] - (int)$day['start'], 'The day of the change has 25 hours.');
            }
        }
    }

    /**
     * A day that the user's own booking fills completely is kept in the calendar (not bookable),
     * so the booking does not disappear from it.
     *
     * @return void
     */
    public function test_userdefined_day_filled_by_own_booking_is_kept(): void {
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');
        $vienna = new \DateTimeZone('Europe/Vienna');
        [$option, $userid] = $this->create_userdefined_option_around_the_clock(
            (new \DateTimeImmutable('2050-06-06 00:00', $vienna))->getTimestamp(),
            (new \DateTimeImmutable('2050-06-10 00:00', $vienna))->getTimestamp()
        );
        $daystart = (new \DateTimeImmutable('2050-06-07 00:00', $vienna))->getTimestamp();
        $this->create_booked_slot_answer((int)$option->id, $userid, $daystart, $daystart + DAYSECS);
        singleton_service::destroy_instance();

        $days = $this->invoke_private_static(slotbooking_form::class, 'get_custom_open_days', [$option->id, $userid]);

        $byday = [];
        foreach ($days as $day) {
            $byday[(int)$day['start']] = $day;
        }
        $this->assertArrayHasKey($daystart, $byday, 'The fully booked own day is still in the calendar.');
        $this->assertSame(0, (int)$byday[$daystart]['bookable']);
        $mine = array_filter($byday[$daystart]['bookedranges'], static fn(array $range): bool => !empty($range['mine']));
        $this->assertCount(1, $mine);
    }

    /**
     * The duration options of a user-defined option are sent once per option, not in every day entry,
     * and the calendar data is not a form input (the dynamic form would post it back every time).
     *
     * @return void
     */
    public function test_userdefined_duration_options_once_per_option(): void {
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');
        $vienna = new \DateTimeZone('Europe/Vienna');
        [$option, $userid] = $this->create_userdefined_option_around_the_clock(
            (new \DateTimeImmutable('2050-06-06 00:00', $vienna))->getTimestamp(),
            (new \DateTimeImmutable('2050-06-20 00:00', $vienna))->getTimestamp()
        );

        $days = $this->invoke_private_static(slotbooking_form::class, 'get_custom_open_days', [$option->id, $userid]);
        $this->assertNotEmpty($days);
        foreach ($days as $day) {
            $this->assertArrayNotHasKey('durationoptions', $day);
            $this->assertArrayNotHasKey('defaultduration', $day);
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $expected = slotbooking_form::get_custom_duration_options($settings->slotconfig);
        $data = $this->invoke_private_static(slotbooking_form::class, 'get_custom_duration_data', [$option->id]);
        $this->assertSame($expected, $data['options']);
        $this->assertSame((int)array_key_first($expected), $data['defaultduration'], 'The shortest duration is the default.');

        $form = new slotbooking_form(null, [], 'post', '', [], true, [
            'id' => $option->id,
            'userid' => $userid,
        ], true);
        $html = $form->render();
        $this->assertStringNotContainsString('name="slot_calendar_data"', $html);
        $this->assertStringContainsString('data-region="slot-calendar-data"', $html);
        $this->assertStringContainsString('data-name="durationoptions"', $html);
    }

    /**
     * Duration labels keep the minutes when days are involved, so every option has its own label.
     *
     * @return void
     */
    public function test_duration_labels_keep_minutes_with_days(): void {
        $this->assertSame(format_time(HOURSECS), slotbooking_form::format_duration(HOURSECS));
        $this->assertSame(format_time(DAYSECS), slotbooking_form::format_duration(DAYSECS));
        $this->assertSame(
            format_time(DAYSECS) . ' ' . format_time(15 * MINSECS),
            slotbooking_form::format_duration(DAYSECS + 15 * MINSECS)
        );
        $this->assertSame(
            format_time(DAYSECS + HOURSECS) . ' ' . format_time(45 * MINSECS),
            slotbooking_form::format_duration(DAYSECS + HOURSECS + 45 * MINSECS)
        );

        $options = slotbooking_form::get_custom_duration_options((object)[
            'slot_duration_minutes' => 7 * DAYMINS,
            'slot_interval_minutes' => 60,
            'slot_max_days_per_slot' => 7,
            'slot_duration_step_minutes' => 15,
        ]);
        $this->assertCount(count($options), array_unique($options), 'No two durations share a label.');
    }

    /**
     * Fixed, rolling and session options in list and calendar view mode.
     *
     * @return array[]
     */
    public static function calendar_data_mode_provider(): array {
        $modes = [];
        foreach (['fixed', 'rolling', 'session'] as $type) {
            foreach (['list', 'calendar'] as $viewmode) {
                $modes[$type . '_' . $viewmode] = [$type, $viewmode];
            }
        }
        return $modes;
    }

    /**
     * Every slot type and view mode embeds its slots in the calendar data element, never as a form
     * input, and the payload is the one the get_slots webservice returns.
     *
     * @dataProvider calendar_data_mode_provider
     * @param string $type slot type
     * @param string $viewmode list or calendar
     * @return void
     */
    public function test_calendar_data_matches_get_slots(string $type, string $viewmode): void {
        [$option, $userid] = $this->create_slot_option_with_config($this->standard_config($type, $viewmode));

        $html = $this->render_booking_form((int)$option->id, $userid);
        $this->assertStringNotContainsString('name="slot_calendar_data"', $html);

        $data = $this->calendar_data($html);
        $this->assertNotEmpty($data['slots']);
        $this->assertNull($data['durations'], 'Only user-defined options send duration options.');

        $expected = json_decode(get_slots::execute((int)$option->id, $userid)['slots'], true);
        $this->assertSame($expected, $data['slots']);
    }

    /**
     * Options merged into the calendar (sidebar) are part of the calendar data, like get_slots
     * returns them with additionalids.
     *
     * @return void
     */
    public function test_calendar_data_contains_merged_options(): void {
        [$first, $userid] = $this->create_slot_option_with_config($this->standard_config('fixed', 'calendar'));
        [$second] = $this->create_slot_option_with_config($this->standard_config('rolling', 'calendar'));

        $data = $this->calendar_data($this->render_booking_form((int)$first->id, $userid, [(int)$second->id]));

        $optionids = array_values(array_unique(array_map(static fn(array $slot): int => (int)$slot['optionid'], $data['slots'])));
        sort($optionids);
        $this->assertSame([(int)$first->id, (int)$second->id], $optionids);

        $expected = json_decode(get_slots::execute((int)$first->id, $userid, (string)$second->id)['slots'], true);
        $this->assertSame($expected, $data['slots']);
    }

    /**
     * User-defined options merged into the calendar keep their own duration options, sent once per
     * option. An option without slot configuration sends none.
     *
     * @return void
     */
    public function test_userdefined_merged_options_have_own_durations(): void {
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');
        $vienna = new DateTimeZone('Europe/Vienna');
        $from = (new DateTimeImmutable('2050-06-06 00:00', $vienna))->getTimestamp();
        $until = (new DateTimeImmutable('2050-06-20 00:00', $vienna))->getTimestamp();

        [$first, $userid] = $this->create_userdefined_option_around_the_clock($from, $until);
        [$second] = $this->create_slot_option_with_config([
            'slot_type' => 'userdefined',
            'booking_interface' => 'calendar',
            'slot_duration_minutes' => 240,
            'slot_interval_minutes' => 30,
            'slot_start_interval_minutes' => 30,
            'slot_max_days_per_slot' => 1,
            'opening_time' => '08:00',
            'closing_time' => '18:00',
            'valid_from' => $from,
            'valid_until' => $until,
            'days_of_week' => '1,2,3,4,5,6,7',
            'max_participants_per_slot' => 1,
            'max_slots_per_user' => 1,
        ]);
        $firstsettings = singleton_service::get_instance_of_booking_option_settings((int)$first->id);
        $plain = self::getDataGenerator()->get_plugin_generator('mod_booking')->create_option((object)[
            'bookingid' => $firstsettings->bookingid,
            'text' => 'Option without slots',
            'course' => $firstsettings->courseid,
        ]);
        singleton_service::destroy_instance();

        $data = $this->calendar_data(
            $this->render_booking_form((int)$first->id, $userid, [(int)$second->id, (int)$plain->id])
        );

        $this->assertIsArray($data['durations']);
        $durationkeys = array_map('intval', array_keys($data['durations']));
        sort($durationkeys);
        $this->assertSame([(int)$first->id, (int)$second->id], $durationkeys);

        foreach ([$first, $second] as $option) {
            $config = singleton_service::get_instance_of_booking_option_settings((int)$option->id)->slotconfig;
            $expected = slotbooking_form::get_custom_duration_options($config);
            $this->assertSame(
                array_map('strval', array_keys($expected)),
                array_map('strval', array_keys($data['durations'][(string)$option->id]['options'])),
                'Each option keeps its own durations.'
            );
            $this->assertSame(
                $this->invoke_private_static(slotbooking_form::class, 'get_default_custom_duration', [$config, $expected]),
                (int)$data['durations'][(string)$option->id]['defaultduration']
            );
        }
        $this->assertNotSame(
            array_keys($data['durations'][(string)$first->id]['options']),
            array_keys($data['durations'][(string)$second->id]['options'])
        );

        $days = array_filter($data['slots'], static fn(array $day): bool => (int)$day['optionid'] === (int)$second->id);
        $this->assertNotEmpty($days, 'The merged option has its own days.');
        foreach ($data['slots'] as $day) {
            $this->assertArrayNotHasKey('durationoptions', $day);
        }
    }

    /**
     * Slots with different prices keep their own price in the calendar data.
     *
     * @return void
     */
    public function test_calendar_data_carries_price_per_slot(): void {
        [$option, $userid] = $this->create_slot_option_with_config($this->standard_config('fixed', 'calendar'));
        $this->add_price_rule((int)$option->id, '10:00', '12:00', 5.0);

        $data = $this->calendar_data($this->render_booking_form((int)$option->id, $userid));

        $prices = [];
        foreach ($data['slots'] as $slot) {
            $prices[date('H:i', (int)$slot['start'])] = (float)$slot['price'];
        }
        $this->assertArrayHasKey('09:00', $prices);
        $this->assertArrayHasKey('10:00', $prices);
        $this->assertEqualsWithDelta($prices['09:00'] + 5.0, $prices['10:00'], 0.001);
    }

    /**
     * The calendar data is built again on every reload, so a slot booked by someone else in the
     * meantime is no longer offered, even when the browser still sends an old copy.
     *
     * @return void
     */
    public function test_reload_builds_fresh_calendar_data(): void {
        $config = $this->standard_config('fixed', 'calendar');
        $config['max_participants_per_slot'] = 1;
        [$option, $userid] = $this->create_slot_option_with_config($config);

        $before = $this->calendar_data($this->render_booking_form((int)$option->id, $userid))['slots'];
        $slot = $before[0];
        $this->assertTrue((bool)$slot['bookable']);

        $other = self::getDataGenerator()->create_user();
        $this->create_booked_slot_answer((int)$option->id, (int)$other->id, (int)$slot['start'], (int)$slot['end']);
        singleton_service::destroy_instance();
        slot_availability::clear_request_cache();

        // A reload posts the form again, here with the old copy the former hidden field carried.
        $html = $this->render_booking_form((int)$option->id, $userid, [], [
            'slot_calendar_data' => json_encode($before),
            'slot_selection' => $slot['key'],
        ]);
        $after = array_column($this->calendar_data($html)['slots'], null, 'key');

        // A full slot is either left out or shown as not bookable.
        $this->assertFalse((bool)($after[$slot['key']]['bookable'] ?? false), 'The slot is full now.');
        $this->assertStringNotContainsString(s(json_encode($before)), $html, 'The old copy is not used.');
    }

    /**
     * Validation never trusts slot data sent by the browser: a full slot stays full, even when a
     * manipulated copy says it is open.
     *
     * @return void
     */
    public function test_validation_ignores_posted_calendar_data(): void {
        $config = $this->standard_config('fixed', 'list');
        $config['max_participants_per_slot'] = 1;
        [$option, $userid] = $this->create_slot_option_with_config($config);

        $openslots = $this->invoke_private_static(slotbooking_form::class, 'get_open_slots', [$option->id, $userid]);
        $slot = $openslots[0];
        $other = self::getDataGenerator()->create_user();
        $this->create_booked_slot_answer((int)$option->id, (int)$other->id, (int)$slot['start'], (int)$slot['end']);
        singleton_service::destroy_instance();
        slot_availability::clear_request_cache();

        $fake = $openslots;
        $fake[0]['bookable'] = true;
        $fake[0]['status'] = 'open';
        $fake[0]['price'] = 0;

        $form = new slotbooking_form(null, [], 'post', '', [], true, ['id' => $option->id, 'userid' => $userid], true);
        $errors = $form->validation([
            'id' => $option->id,
            'userid' => $userid,
            'slot_validation_error_target' => 'slot_selection',
            'slot_max_selection' => 1,
            'slot_teachers_required_count' => 0,
            'slot_teacher_selection' => json_encode([]),
            'slot_selection' => $slot['key'],
            'slot_calendar_data' => json_encode($fake),
        ], []);

        $this->assertArrayHasKey('slot_selection', $errors);
    }

    /**
     * Size of the calendar data of a rolling option: one entry per candidate start, and each entry
     * stays small. Guards against the payload growing per slot (it is sent on every load and reload).
     *
     * @return void
     */
    public function test_rolling_calendar_data_size(): void {
        $this->setTimezone('UTC', 'UTC');
        $config = $this->standard_config('rolling', 'calendar');
        $config['opening_time'] = '00:00';
        $config['closing_time'] = '24:00';
        $config['days_of_week'] = '1,2,3,4,5,6,7';
        $config['slot_interval_minutes'] = 15;
        $config['valid_from'] = strtotime('2050-01-03 00:00:00 UTC');
        $config['valid_until'] = strtotime('2050-01-09 23:59:59 UTC');
        [$option, $userid] = $this->create_slot_option_with_config($config);

        $html = $this->render_booking_form((int)$option->id, $userid);
        $slots = $this->calendar_data($html)['slots'];
        $perday = array_count_values(array_column($slots, 'daykey'));

        // A start every 15 minutes, a 60 minute slot has to end by midnight: 96 - 3 starts per day.
        $this->assertSame(93, max($perday));
        $this->assertGreaterThanOrEqual(7, count($perday));
        $this->assertLessThanOrEqual(8, count($perday));

        $bytesperslot = strlen(json_encode($slots)) / count($slots);
        $this->assertLessThan(1024, $bytesperslot, 'A calendar slot entry should stay below 1 KB.');
    }

    /**
     * A fine duration step over several days makes a long duration list for one option: every step
     * is one entry. Documents the size the calendar data carries for such an option.
     *
     * @return void
     */
    public function test_fine_duration_step_makes_long_duration_list(): void {
        $options = slotbooking_form::get_custom_duration_options((object)[
            'slot_duration_minutes' => 7 * DAYMINS,
            'slot_interval_minutes' => 60,
            'slot_max_days_per_slot' => 7,
            'slot_duration_step_minutes' => 1,
        ]);

        $this->assertCount(7 * DAYMINS - 60 + 1, $options);
        $this->assertSame(60 * MINSECS, array_key_first($options));
        $this->assertSame(7 * DAYSECS, array_key_last($options));
        $this->assertCount(count($options), array_unique($options), 'No two durations share a label.');
    }

    /**
     * Options with the same durations share one duration configuration in the calendar data.
     *
     * @return void
     */
    public function test_userdefined_same_durations_are_sent_once(): void {
        $this->setTimezone('Europe/Vienna', 'Europe/Vienna');
        $vienna = new DateTimeZone('Europe/Vienna');
        $from = (new DateTimeImmutable('2050-06-06 00:00', $vienna))->getTimestamp();
        $until = (new DateTimeImmutable('2050-06-20 00:00', $vienna))->getTimestamp();
        [$first, $userid] = $this->create_userdefined_option_around_the_clock($from, $until);
        [$second] = $this->create_userdefined_option_around_the_clock($from, $until);
        [$third] = $this->create_userdefined_option_around_the_clock($from, $until);

        $html = $this->render_booking_form((int)$first->id, $userid, [(int)$second->id, (int)$third->id]);

        $this->assertSame(1, preg_match('/<script[^>]*data-name="durationoptions"[^>]*>(.*?)<\\/script>/s', $html, $match));
        $shared = json_decode($match[1], true);
        $this->assertCount(1, $shared['configs'], 'Three options with the same durations send them once.');
        $this->assertCount(3, $shared['byoption']);
        $this->assertCount(1, array_unique($shared['byoption']));

        $durations = $this->calendar_data($html)['durations'];
        $this->assertSame($durations[(string)$first->id], $durations[(string)$third->id]);
    }

    /**
     * Labels can not end the script element that holds the data, and invalid UTF-8 is replaced
     * instead of losing the whole calendar.
     *
     * @return void
     */
    public function test_calendar_data_html_is_safe(): void {
        $html = slotbooking_form::calendar_data_html([
            ['key' => '1:2', 'timelabel' => '</script><b>x</b> & more'],
            ['key' => '3:4', 'timelabel' => "broken \xC3\x28"],
        ]);

        $this->assertStringNotContainsString('</script><b>', $html);
        $this->assertSame(1, substr_count($html, '</script>'));
        $slots = $this->calendar_data($html)['slots'];
        $this->assertSame('</script><b>x</b> & more', $slots[0]['timelabel']);
        $this->assertSame('3:4', $slots[1]['key'], 'Invalid UTF-8 does not drop the data.');
    }

    /**
     * Data that can not be encoded at all leaves a trace for developers and an empty, valid list.
     *
     * @return void
     */
    public function test_calendar_data_html_reports_unencodable_data(): void {
        $html = slotbooking_form::calendar_data_html([['key' => '1:2', 'price' => NAN]]);

        $this->assertDebuggingCalled();
        $this->assertSame([], $this->calendar_data($html)['slots']);
    }

    /**
     * The teacher unavailability form sends its slots in the calendar data element, not as a form input.
     *
     * @return void
     */
    public function test_teacher_unavailability_form_uses_calendar_data_element(): void {
        global $USER;
        [$option] = $this->create_slot_option_with_config($this->standard_config('fixed', 'calendar'));
        $settings = singleton_service::get_instance_of_booking_option_settings((int)$option->id);

        $form = new teacherunavailability_form(null, null, 'post', '', [], true, [
            'id' => (int)$settings->cmid,
            'optionid' => (int)$option->id,
            'teacherid' => (int)$USER->id,
        ], true);
        $form->set_data_for_dynamic_submission();
        $html = $form->render();

        $this->assertStringNotContainsString('name="slot_calendar_data"', $html);
        $this->assertIsArray($this->calendar_data($html)['slots']);
    }

    /**
     * Configuration of a small fixed, rolling or session option in 2050.
     *
     * @param string $type slot type
     * @param string $viewmode list or calendar
     * @return array
     */
    private function standard_config(string $type, string $viewmode): array {
        $config = [
            'slot_type' => $type,
            'booking_interface' => $viewmode,
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'slot_start_interval_minutes' => 30,
            'slot_max_days_per_slot' => 1,
            'opening_time' => '09:00',
            'closing_time' => '12:00',
            'valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'days_of_week' => '1,5',
            'max_participants_per_slot' => 3,
            'max_slots_per_user' => 3,
        ];
        if ($type === 'session') {
            $config['opening_time'] = '00:00';
            $config['closing_time'] = '23:59';
            $config['days_of_week'] = '1,2,3,4,5,6,7';
            $config['optiondates'] = [
                [strtotime('2050-01-07 09:00:00 UTC'), strtotime('2050-01-07 10:00:00 UTC')],
                [strtotime('2050-01-10 09:00:00 UTC'), strtotime('2050-01-10 10:00:00 UTC')],
            ];
        }
        return $config;
    }

    /**
     * Render the booking form like the dynamic form does.
     *
     * @param int $optionid
     * @param int $userid
     * @param int[] $additionalids options merged into the calendar
     * @param array $posted further submitted values (a reload)
     * @return string
     */
    private function render_booking_form(int $optionid, int $userid, array $additionalids = [], array $posted = []): string {
        $formdata = ['id' => $optionid, 'userid' => $userid] + $posted;
        if (!empty($additionalids)) {
            $formdata['additionalids'] = json_encode($additionalids);
        }
        $form = new slotbooking_form(null, [], 'post', '', [], true, $formdata, true);
        return $form->render();
    }

    /**
     * The calendar data embedded in a rendered form (slotbooking_form::add_calendar_data()).
     *
     * @param string $html rendered form
     * @return array{slots: array, durations: array|null}
     */
    private function calendar_data(string $html): array {
        $document = new DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $xpath = new DOMXPath($document);

        $elements = $xpath->query('//*[@data-region="slot-calendar-data"]');
        $this->assertSame(1, $elements->length, 'The form has one calendar data element.');
        $element = $elements->item(0);

        $this->assertFalse($element->hasAttribute('data-slots'), 'The data is not html-escaped into an attribute.');
        $scripts = [];
        foreach ($xpath->query('./script[@type="application/json"]', $element) as $script) {
            $scripts[$script->getAttribute('data-name')] = json_decode($script->textContent, true);
        }
        $slots = $scripts['slots'] ?? null;
        $this->assertIsArray($slots);

        // Duration options are sent once per distinct configuration: resolve them per option.
        $durations = null;
        if (isset($scripts['durationoptions'])) {
            $durations = [];
            foreach ($scripts['durationoptions']['byoption'] as $optionid => $key) {
                $durations[(string)$optionid] = $scripts['durationoptions']['configs'][$key];
            }
        }
        return ['slots' => $slots, 'durations' => $durations];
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
    }

    /**
     * A user-defined option open around the clock on every day, 1 hour to 2 days.
     *
     * @param int $validfrom
     * @param int $validuntil
     * @return array{0:\stdClass, 1:int}
     */
    private function create_userdefined_option_around_the_clock(int $validfrom, int $validuntil): array {
        return $this->create_slot_option_with_config([
            'slot_type' => 'userdefined',
            'booking_interface' => 'calendar',
            'slot_duration_minutes' => 48 * 60,
            'slot_interval_minutes' => 60,
            'slot_start_interval_minutes' => 30,
            'slot_max_days_per_slot' => 2,
            'opening_time' => '00:00',
            'closing_time' => '24:00',
            'valid_from' => $validfrom,
            'valid_until' => $validuntil,
            'days_of_week' => '1,2,3,4,5,6,7',
            'max_participants_per_slot' => 1,
            'max_slots_per_user' => 1,
        ]);
    }

    /**
     * Create slot booking option and attach slot config.
     *
     * @param array $slotconfig
     * @return array{0:\stdClass, 1:int}
     */
    private function create_slot_option_with_config(array $slotconfig): array {
        $course = self::getDataGenerator()->create_course();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $student = self::getDataGenerator()->create_user();

        $days = array_map('intval', array_filter(array_map('trim', explode(',', (string)$slotconfig['days_of_week']))));

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Slot option ' . uniqid('', true),
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => (string)$slotconfig['slot_type'],
            'slot_duration_minutes' => (int)$slotconfig['slot_duration_minutes'],
            'slot_interval_minutes' => (int)$slotconfig['slot_interval_minutes'],
            'slot_custom_max_duration' => (int)$slotconfig['slot_duration_minutes'] * MINSECS,
            'slot_custom_min_duration' => (int)$slotconfig['slot_interval_minutes'] * MINSECS,
            'slot_custom_max_days' => (int)$slotconfig['slot_max_days_per_slot'] * DAYSECS,
            'slot_custom_start_interval_minutes' => (int)$slotconfig['slot_start_interval_minutes'],
            'slot_opening_time' => (string)$slotconfig['opening_time'],
            'slot_closing_time' => (string)$slotconfig['closing_time'],
            'slot_valid_from' => (int)$slotconfig['valid_from'],
            'slot_valid_until' => (int)$slotconfig['valid_until'],
            'slot_max_participants_per_slot' => (int)$slotconfig['max_participants_per_slot'],
            'slot_max_slots_per_user' => (int)$slotconfig['max_slots_per_user'],
            'slot_booking_view_mode' => (string)($slotconfig['booking_interface'] ?? 'list'),
            'slot_add_examiners' => 0,
            'slot_teachers_required' => 0,
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = in_array($day, $days, true) ? 1 : 0;
        }

        if (!empty($slotconfig['optiondates'])) {
            foreach (array_values($slotconfig['optiondates']) as $index => $range) {
                $record['optiondateid_' . $index] = 0;
                $record['daystonotify_' . $index] = 0;
                $record['coursestarttime_' . $index] = $range[0];
                $record['courseendtime_' . $index] = $range[1];
            }
        }

        $option = $plugingenerator->create_option((object)$record);

        singleton_service::destroy_instance();
        return [$option, (int)$student->id];
    }

    /**
     * Call private static method via reflection.
     *
     * @param string $classname
     * @param string $methodname
     * @param array $args
     * @return mixed
     */
    private function invoke_private_static(string $classname, string $methodname, array $args = []) {
        $method = new \ReflectionMethod($classname, $methodname);
        $method->setAccessible(true);

        return $method->invokeArgs(null, $args);
    }
}
