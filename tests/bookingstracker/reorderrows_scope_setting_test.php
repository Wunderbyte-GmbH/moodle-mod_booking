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
use local_wunderbyte_table\external\execute_action;
use mod_booking\output\booked_users;
use mod_booking_generator;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * A site can limit the manual order of the waiting list to the scope of a single booking option.
 *
 * In scopes that list the waiting list entries of several booking options, a new order of the rows
 * changes the places on the waiting lists of the single options. By default nothing changes: the
 * rows can be ordered in every scope.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\table\manageusers_table::action_reorderrows
 * @covers \mod_booking\output\booked_users::waitinglist_rows_sortable
 *
 * @runInSeparateProcess
 * @runTestsInSeparateProcesses
 */
final class reorderrows_scope_setting_test extends advanced_testcase {
    /** @var int Course module id of the booking instance. */
    private int $cmid;

    /** @var int Id of the course. */
    private int $courseid;

    /** @var int Id of the first option. */
    private int $optionid;

    /** @var int[] Ids of the booking answers on the waiting list of the first option, in their order. */
    private array $answerids = [];

    /** @var int[] Ids of the booking answers on the waiting list of the second option, in their order. */
    private array $otheranswerids = [];

    /**
     * Tests set up: two options with a waiting list of two users each.
     */
    public function setUp(): void {
        global $DB;

        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        singleton_service::destroy_instance();

        $this->setAdminUser();
        set_config('waitinglistshowplaceonwaitinglist', 1, 'booking');

        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        $this->cmid = (int)$booking->cmid;
        $this->courseid = (int)$course->id;

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $options = [];
        foreach (['Option with waiting list', 'Other option'] as $text) {
            $options[] = $plugingenerator->create_option((object)[
                'bookingid' => $booking->id,
                'text' => $text,
                'courseid' => $course->id,
                'maxanswers' => 1,
                'maxoverbooking' => 5,
            ]);
        }
        $this->optionid = (int)$options[0]->id;

        $time = time() - DAYSECS;
        foreach ([$options[0], $options[1], $options[0], $options[1]] as $index => $option) {
            $user = $this->getDataGenerator()->create_user();
            $answerid = (int)$DB->insert_record('booking_answers', (object)[
                'bookingid' => (int)$booking->id,
                'optionid' => (int)$option->id,
                'userid' => (int)$user->id,
                'waitinglist' => MOD_BOOKING_STATUSPARAM_WAITINGLIST,
                'places' => 1,
                'timecreated' => $time + $index * 100,
                'timemodified' => $time + $index * 100,
            ]);
            if ((int)$option->id === $this->optionid) {
                $this->answerids[] = $answerid;
            } else {
                $this->otheranswerids[] = $answerid;
            }
        }

        \cache::make('local_wunderbyte_table', 'cachedrawdata')->purge();
        \cache::make('mod_booking', 'bookedusertable')->purge();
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
     * Render the waiting list of a scope and return the hash of its table.
     *
     * @param string $scope
     * @param int $scopeid
     * @param int $expectedrows
     * @return string
     */
    private function render_waiting_list_and_get_hash(string $scope, int $scopeid, int $expectedrows): string {
        $table = (new booked_users())->return_raw_table($scope, $scopeid, MOD_BOOKING_STATUSPARAM_WAITINGLIST);
        $this->assertCount($expectedrows, $table->rawdata);
        return $table->tablecachehash;
    }

    /**
     * Ask the table to put booking answers into a new order.
     *
     * @param string $hash
     * @param int[] $ids
     * @return int 1 if the action reports success, 0 if it reports a failure
     */
    private function reorder(string $hash, array $ids): int {
        $result = execute_action::execute('reorderrows', $hash, -1, json_encode(['ids' => $ids]));
        return (int)$result['success'];
    }

    /**
     * The time modified of all booking answers of the test, by id.
     *
     * @return array
     */
    private function times(): array {
        global $DB;
        return $DB->get_records_menu('booking_answers', null, 'id', 'id, timemodified');
    }

    /**
     * The ids of the given booking answers, ordered like their waiting list.
     *
     * @param int[] $ids
     * @return int[]
     */
    private function in_order(array $ids): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal($ids);
        $select = "id $insql ORDER BY timemodified, id";
        return array_map('intval', $DB->get_fieldset_select('booking_answers', 'id', $select, $params));
    }

    /**
     * The scopes that list the waiting list entries of more than one booking option.
     *
     * @return array
     */
    public static function multi_option_scope_provider(): array {
        return [
            'instance' => ['instanceanswers'],
            'course' => ['courseanswers'],
        ];
    }

    /**
     * The id of a scope of the test.
     *
     * @param string $scope
     * @return int
     */
    private function scopeid(string $scope): int {
        return $scope === 'courseanswers' ? $this->courseid : $this->cmid;
    }

    /**
     * Without the setting, the rows of the waiting list can be ordered in every scope, as before.
     */
    public function test_default_allows_sorting_in_every_scope(): void {
        foreach (['option', 'instance', 'instanceanswers', 'course', 'courseanswers', 'system', 'systemanswers'] as $scope) {
            $this->assertTrue(booked_users::waitinglist_rows_sortable($scope), $scope);
        }
    }

    /**
     * With the setting, the rows of the waiting list can only be ordered in the scope of an option.
     */
    public function test_setting_limits_sorting_to_the_option_scope(): void {
        set_config('waitinglistsortonlyinoption', 1, 'booking');

        $this->assertTrue(booked_users::waitinglist_rows_sortable('option'));
        foreach (['instance', 'instanceanswers', 'course', 'courseanswers', 'system', 'systemanswers'] as $scope) {
            $this->assertFalse(booked_users::waitinglist_rows_sortable($scope), $scope);
        }
    }

    /**
     * Without the ranked waiting list nothing can be ordered, whatever the new setting says.
     */
    public function test_no_sorting_without_ranked_waiting_list(): void {
        set_config('waitinglistshowplaceonwaitinglist', 0, 'booking');

        foreach ([0, 1] as $value) {
            set_config('waitinglistsortonlyinoption', $value, 'booking');
            foreach (['option', 'instanceanswers', 'courseanswers', 'systemanswers'] as $scope) {
                $this->assertFalse(booked_users::waitinglist_rows_sortable($scope), $scope);
            }
        }
    }

    /**
     * Without the setting, a new order in a scope with several options is saved, as before.
     *
     * @dataProvider multi_option_scope_provider
     * @param string $scope
     */
    public function test_default_reorders_in_scopes_with_several_options(string $scope): void {
        $hash = $this->render_waiting_list_and_get_hash($scope, $this->scopeid($scope), 4);

        $neworder = [$this->otheranswerids[1], $this->answerids[1], $this->otheranswerids[0], $this->answerids[0]];
        $this->assertSame(1, $this->reorder($hash, $neworder));

        $this->assertSame($neworder, $this->in_order($neworder));
    }

    /**
     * With the setting, a new order in a scope with several options is rejected and changes nothing.
     *
     * @dataProvider multi_option_scope_provider
     * @param string $scope
     */
    public function test_setting_rejects_reordering_in_scopes_with_several_options(string $scope): void {
        set_config('waitinglistsortonlyinoption', 1, 'booking');
        $hash = $this->render_waiting_list_and_get_hash($scope, $this->scopeid($scope), 4);
        $before = $this->times();

        // Rows of several options.
        $neworder = [$this->otheranswerids[1], $this->answerids[1], $this->otheranswerids[0], $this->answerids[0]];
        $this->assertSame(0, $this->reorder($hash, $neworder));
        // Rows of one option only, but not in the scope of the option.
        $this->assertSame(0, $this->reorder($hash, [$this->answerids[1], $this->answerids[0]]));

        $this->assertSame($before, $this->times());
    }

    /**
     * With and without the setting, the waiting list of a single option can be ordered.
     *
     * @dataProvider setting_provider
     * @param int $setting
     */
    public function test_reordering_in_the_option_scope_always_works(int $setting): void {
        set_config('waitinglistsortonlyinoption', $setting, 'booking');
        $hash = $this->render_waiting_list_and_get_hash('option', $this->optionid, 2);
        $before = $this->times();

        [$first, $second] = $this->answerids;
        $this->assertSame(1, $this->reorder($hash, [$second, $first]));

        $this->assertSame([$second, $first], $this->in_order($this->answerids));
        $after = $this->times();
        foreach ($this->otheranswerids as $id) {
            $this->assertSame($before[$id], $after[$id], 'the other option is not touched');
        }
    }

    /**
     * Both values of the setting.
     *
     * @return array
     */
    public static function setting_provider(): array {
        return [
            'setting off' => [0],
            'setting on' => [1],
        ];
    }
}
