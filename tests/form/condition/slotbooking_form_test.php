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

use mod_booking\tests\booking_advanced_testcase;
use mod_booking\form\condition\slotbooking_form;
use mod_booking\local\slotbooking\slot_answer;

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
            $submitted['slot_calendar_data'] = json_encode($openslots);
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
            'slot_calendar_data' => json_encode($openslots),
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
            'slot_calendar_data' => json_encode($openslots),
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

        $refreshedslots = $this->invoke_private_static(slotbooking_form::class, 'get_open_slots', [$option->id, $userid]);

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
            'slot_calendar_data' => json_encode($refreshedslots),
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
        $this->assertStringContainsString('data-durationoptions=', $html);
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
