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
use mod_booking\booking_rules\rules_info;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_dto;
use mod_booking\local\slotbooking\slot_mover;
use mod_booking\option\dates_handler;
use mod_booking\placeholders\placeholders\reminderslot;
use mod_booking\tests\booking_advanced_testcase;
use stdClass;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Reminders before every booked slot: the date field "Start of every booked slot" (GH-1686).
 *
 * The time-based rules could only count from dates of the booking option or of its sessions, and
 * slots booked from open availability have neither. With the new date field every booked user gets
 * one reminder per booked slot, at "slot start minus offset".
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\local\slotbooking\slot_rule_times
 * @covers     \mod_booking\booking_rules\rules\rule_specifictime
 * @covers     \mod_booking\booking_rules\rules\rule_daysbefore
 * @covers     \mod_booking\placeholders\placeholders\reminderslot
 */
final class rules_slot_reminder_test extends booking_advanced_testcase {
    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Provider: both time-based rules, one day before the slot.
     *
     * @return array
     */
    public static function rule_provider(): array {
        return [
            'specific time, 24 hours before' => ['rule_specifictime', '{"seconds":86400,"datefield":"slotstarttime"}'],
            'days before, 1 day' => ['rule_daysbefore', '{"days":"1","datefield":"slotstarttime","cancelrules":[]}'],
        ];
    }

    /**
     * Every user gets one reminder per booked slot, at the start of that slot minus the offset, and
     * {reminderslot} names the slot of the reminder.
     *
     * @dataProvider rule_provider
     * @param string $rulename rule type
     * @param string $ruledata rule data
     * @return void
     */
    public function test_one_reminder_per_user_and_slot(string $rulename, string $ruledata): void {
        [$optionid, $bookingid, $slots] = $this->create_slot_option();
        [$a, $b, $c, $d] = [$slots[0], $slots[1], $slots[2], $slots[3]];

        $users = [];
        foreach (['one', 'two', 'three'] as $name) {
            $users[$name] = self::getDataGenerator()->create_user();
        }
        // User one books A, user two books B, user three books C and D in one booking.
        $this->create_booked_answer($optionid, $bookingid, (int)$users['one']->id, [$a]);
        $this->create_booked_answer($optionid, $bookingid, (int)$users['two']->id, [$b]);
        $this->create_booked_answer($optionid, $bookingid, (int)$users['three']->id, [$c, $d]);

        $ruleid = $this->create_reminder_rule($rulename, $ruledata);
        rules_info::execute_rules_for_option($optionid);

        $remind = static fn(array $slot): int => $rulename === 'rule_daysbefore'
            ? strtotime('-1 days', $slot['start'])
            : $slot['start'] - DAYSECS;
        $tasks = $this->queued_reminders($ruleid);
        $this->assertSame([$remind($a)], array_keys($tasks[(int)$users['one']->id] ?? []), 'User one: one reminder for slot A.');
        $this->assertSame([$remind($b)], array_keys($tasks[(int)$users['two']->id] ?? []), 'User two: one reminder for slot B.');
        $this->assertSame(
            [$remind($c), $remind($d)],
            array_keys($tasks[(int)$users['three']->id] ?? []),
            'User three: one reminder for each of the two slots.'
        );

        // The reminder of slot D names slot D.
        $duedate = $tasks[(int)$users['three']->id][$remind($d)];
        $this->assertSame($d['start'], $duedate, 'The reminder counts from the start of its slot.');
        $this->assertSame($this->slot_text($d), $this->reminderslot($optionid, (int)$users['three']->id, $duedate));
    }

    /**
     * A moved slot gets its reminder at the new time and the reminder of the old time is not sent;
     * the reminder of a released slot is not sent either.
     *
     * @return void
     */
    public function test_moved_and_released_slots(): void {
        global $DB;

        [$optionid, $bookingid, $slots] = $this->create_slot_option();
        [$a, $c] = [$slots[0], $slots[2]];
        $user = self::getDataGenerator()->create_user();
        $userid = (int)$user->id;
        $baid = $this->create_booked_answer($optionid, $bookingid, $userid, [$a]);

        $ruleid = $this->create_reminder_rule('rule_specifictime', '{"seconds":86400,"datefield":"slotstarttime"}');
        rules_info::execute_rules_for_option($optionid);
        $this->assertSame([$a['start'] - DAYSECS], array_keys($this->queued_reminders($ruleid)[$userid] ?? []));

        // Staff move the slot from A to C.
        $sink = $this->redirectEmails();
        slot_mover::move($optionid, $baid, [$c['key']], '');
        $sink->close();

        $this->assertContains(
            $c['start'] - DAYSECS,
            array_keys($this->queued_reminders($ruleid)[$userid] ?? []),
            'The moved slot gets a reminder at the new time.'
        );
        $rule = $this->rule($ruleid);
        $this->assertFalse($rule->check_if_rule_still_applies($optionid, $userid, $a['start'] - DAYSECS), 'Old time: not sent.');
        $this->assertTrue($rule->check_if_rule_still_applies($optionid, $userid, $c['start'] - DAYSECS), 'New time: sent.');

        // The booking ends (the only slot is released): no reminder is sent any more.
        $DB->set_field('booking_answers', 'waitinglist', MOD_BOOKING_STATUSPARAM_DELETED, ['id' => $baid]);
        booking_option::purge_cache_for_answers($optionid);
        singleton_service::destroy_instance();
        $this->assertFalse($this->rule($ruleid)->check_if_rule_still_applies($optionid, $userid, $c['start'] - DAYSECS));
    }

    /**
     * The queued reminder tasks of a rule.
     *
     * @param int $ruleid
     * @return array userid => [nextruntime => duedate], sorted by nextruntime
     */
    private function queued_reminders(int $ruleid): array {
        $tasks = [];
        foreach (\core\task\manager::get_adhoc_tasks('\mod_booking\task\send_mail_by_rule_adhoc') as $task) {
            $data = $task->get_custom_data();
            if ((int)($data->ruleid ?? 0) !== $ruleid) {
                continue;
            }
            $tasks[(int)$task->get_userid()][(int)$task->get_next_run_time()] = (int)($data->duedate ?? 0);
        }
        foreach ($tasks as &$times) {
            ksort($times);
        }
        return $tasks;
    }

    /**
     * The rule object of a saved rule.
     *
     * @param int $ruleid
     * @return \mod_booking\booking_rules\booking_rule
     */
    private function rule(int $ruleid) {
        global $DB;
        $record = $DB->get_record('booking_rules', ['id' => $ruleid], '*', MUST_EXIST);
        $rule = rules_info::get_rule($record->rulename);
        $rule->set_ruledata($record);
        return $rule;
    }

    /**
     * {reminderslot} for a user and a due date.
     *
     * @param int $optionid
     * @param int $userid
     * @param int $duedate
     * @return string
     */
    private function reminderslot(int $optionid, int $userid, int $duedate): string {
        $text = '';
        $params = [];
        return reminderslot::return_value(0, $optionid, $userid, 0, $duedate, 0, $text, $params);
    }

    /**
     * A slot as the placeholder writes it.
     *
     * @param array $slot ['start' => int, 'end' => int]
     * @return string
     */
    private function slot_text(array $slot): string {
        return dates_handler::prettify_optiondates_start_end($slot['start'], $slot['end'], current_language());
    }

    /**
     * Create a reminder rule for all booked users, in the system context.
     *
     * @param string $rulename rule type
     * @param string $ruledata rule data
     * @return int rule id
     */
    private function create_reminder_rule(string $rulename, string $ruledata): int {
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $rule = $plugingenerator->create_rule([
            'name' => 'Slot reminder',
            'conditionname' => 'select_student_in_bo',
            'contextid' => 1,
            'conditiondata' => '{"borole":"0"}',
            'actionname' => 'send_mail',
            'actiondata' => '{"sendical":0,"sendicalcreateorcancel":"",'
                . '"subject":"Reminder","template":"Your appointment: {reminderslot}","templateformat":"1"}',
            'rulename' => $rulename,
            'ruledata' => $ruledata,
        ]);
        return (int)$rule->id;
    }

    /**
     * A free slot option of type "fixed" with self-cancellation, in a new course.
     *
     * @return array{0:int, 1:int, 2:array} optionid, bookingid, slots sorted by start (start, end, key)
     */
    private function create_slot_option(): array {
        global $DB;

        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = $generator->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);

        $record = [
            'bookingid' => $booking->id,
            'text' => 'Slots with reminders',
            'course' => $course->id,
            'optiontype' => MOD_BOOKING_OPTIONTYPE_SLOTBOOKING,
            'maxanswers' => 20,
            'slot_enabled' => 1,
            'slot_type' => 'fixed',
            'slot_duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'slot_opening_time' => '09:00',
            'slot_closing_time' => '13:00',
            'slot_valid_from' => strtotime('2050-01-07 00:00:00 UTC'),
            'slot_valid_until' => strtotime('2050-01-10 23:59:59 UTC'),
            'slot_max_participants_per_slot' => 3,
            'slot_max_slots_per_user' => 4,
            'slot_booking_view_mode' => 'list',
            'slot_allow_self_rebooking' => 1,
            'slot_change_deadline_minutes' => '',
        ];
        for ($day = 1; $day <= 7; $day++) {
            $record['slot_day_' . $day] = 1;
        }
        $option = $plugingenerator->create_option((object)$record);
        $optionid = (int)$option->id;

        $DB->set_field('booking', 'cancancelbook', 1, ['id' => $booking->id]);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        cache::make('mod_booking', 'cachedbookinginstances')->delete((int)$settings->cmid);

        $user = $generator->create_user();
        $slots = slot_dto::build_picker_slots($optionid, (int)$user->id);
        usort($slots, static fn($x, $y) => (int)$x['start'] <=> (int)$y['start']);
        $slots = array_map(static fn($s) => ['start' => (int)$s['start'], 'end' => (int)$s['end'], 'key' => $s['key']], $slots);
        $this->assertGreaterThanOrEqual(4, count($slots));

        return [$optionid, (int)$booking->id, $slots];
    }

    /**
     * Insert a booked answer holding the given slots, like the slot booking flow stores it.
     *
     * @param int $optionid
     * @param int $bookingid
     * @param int $userid
     * @param array $slots each with start and end
     * @return int booking answer id
     */
    private function create_booked_answer(int $optionid, int $bookingid, int $userid, array $slots): int {
        global $DB;

        $ranges = array_map(static fn($s) => ['start' => $s['start'], 'end' => $s['end']], $slots);
        $answer = (object)[
            'bookingid' => $bookingid,
            'optionid' => $optionid,
            'userid' => $userid,
            'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
            'places' => 1,
            'timecreated' => time(),
            'timemodified' => time(),
            'startdate' => $ranges[0]['start'],
            'enddate' => $ranges[count($ranges) - 1]['end'],
            'json' => '',
        ];
        slot_answer::set_slot_data($answer, [
            'slots' => $ranges,
            'num_slots' => count($ranges),
            'teachers_per_slot' => array_map(static fn($r) => $r + ['teachers' => []], $ranges),
            'teachers' => [],
        ]);
        $baid = (int)$DB->insert_record('booking_answers', $answer);

        booking_option::purge_cache_for_answers($optionid);
        singleton_service::destroy_instance();

        return $baid;
    }
}
