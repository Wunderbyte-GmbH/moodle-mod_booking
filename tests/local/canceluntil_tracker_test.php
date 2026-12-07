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

namespace mod_booking\local;

use mod_booking\booking;
use mod_booking\booking_option;
use mod_booking\event\bookingoption_canceluntil_changed;
use mod_booking\singleton_service;
use mod_booking\task\check_canceluntil;
use mod_booking_generator;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Changes of the effective cancellation deadline fire bookingoption_canceluntil_changed (#2640).
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(canceluntil_tracker::class)]
#[CoversClass(bookingoption_canceluntil_changed::class)]
final class canceluntil_tracker_test extends \advanced_testcase {
    /** @var int Start of the option's date. */
    private int $start;

    /** @var stdClass Booking instance. */
    private stdClass $booking;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        singleton_service::destroy_instance();
        $this->start = strtotime('+ 30 days');
    }

    protected function tearDown(): void {
        parent::tearDown();
        singleton_service::destroy_instance();
    }

    /**
     * A new option only stores its values, without an event.
     */
    public function test_new_option_stores_values(): void {
        global $DB;
        $record = $this->create_option();

        $row = $DB->get_record(canceluntil_tracker::TABLE, ['optionid' => $record->id], '*', MUST_EXIST);
        $this->assertEquals($this->start, $row->canceluntil);
        $this->assertEquals($this->start, $row->firststart);
        $this->assertFalse(canceluntil_tracker::check((int)$record->id));
    }

    /**
     * Saving the option with an own deadline fires the event with the old and new values and the active bookings.
     */
    public function test_option_save_fires_event(): void {
        global $DB;
        $record = $this->create_option();
        $booked = $this->book((int)$record->id);
        $own = strtotime('+ 10 days');

        $events = $this->update_option($record, ['canceluntilcheckbox' => 1, 'canceluntil' => $own]);

        $this->assertCount(1, $events);
        $other = $events[0]->other;
        $this->assertSame($this->start, $other['oldcanceluntil']);
        $this->assertSame($own, $other['canceluntil']);
        $this->assertSame($this->start, $other['oldfirststart']);
        $this->assertSame($this->start, $other['firststart']);
        $this->assertSame([$booked], $other['answerids']);
        $this->assertEquals($own, $DB->get_field(canceluntil_tracker::TABLE, 'canceluntil', ['optionid' => $record->id]));
    }

    /**
     * Moving the date moves the relative deadline and the first start.
     */
    public function test_date_change_fires_event(): void {
        $record = $this->create_option();
        $later = strtotime('+ 40 days');

        $events = $this->update_option($record, ['coursestarttime_0' => $later, 'courseendtime_0' => $later + 3600]);

        $this->assertCount(1, $events);
        $this->assertSame($later, $events[0]->other['canceluntil']);
        $this->assertSame($later, $events[0]->other['firststart']);
    }

    /**
     * Saving without a change of the deadline or the first start fires nothing.
     */
    public function test_save_without_change_fires_nothing(): void {
        $record = $this->create_option();

        $this->assertCount(0, $this->update_option($record, ['text' => 'Renamed']));
    }

    /**
     * Changed instance settings are found for every option of the instance.
     */
    public function test_instance_settings_change(): void {
        global $DB;
        $first = $this->create_option();
        $this->create_option();
        $DB->set_field('booking', 'allowupdatedays', 2, ['id' => $this->booking->id]);
        booking::purge_cache_for_booking_instance_by_cmid((int)$first->cmid);
        singleton_service::destroy_instance();

        $sink = $this->redirectEvents();
        $this->assertSame(2, canceluntil_tracker::check_instance((int)$this->booking->id));
        $this->assertCount(2, $this->changed($sink));
    }

    /**
     * Saving the instance queues the check of its options.
     */
    public function test_instance_update_queues_check(): void {
        $record = $this->create_option();
        global $DB;
        $data = $DB->get_record('booking', ['id' => $this->booking->id]);
        $data->instance = $data->id;
        $data->coursemodule = (int)$record->cmid;
        $data->cancelrelativedate = MOD_BOOKING_CANCANCELBOOK_RELATIVE;
        $data->allowupdatetimestamp = 0;
        $data->allowupdatedays = 2;

        booking_update_instance($data);

        $this->assertCount(1, \core\task\manager::get_adhoc_tasks('\mod_booking\task\check_canceluntil_instance_adhoc'));
    }

    /**
     * The nightly task finds changes the save hooks missed and forgets deleted options.
     */
    public function test_nightly_task(): void {
        global $DB;
        $record = $this->create_option();
        $deleted = $this->create_option();
        $DB->delete_records('booking_options', ['id' => $deleted->id]);
        // Changed without the instance form, so nothing was queued.
        $DB->set_field('booking', 'allowupdatedays', 2, ['id' => $this->booking->id]);
        booking::purge_cache_for_booking_instance_by_cmid((int)$record->cmid);
        singleton_service::destroy_instance();

        $sink = $this->redirectEvents();
        ob_start();
        (new check_canceluntil())->execute();
        ob_end_clean();

        $events = $this->changed($sink);
        $this->assertCount(1, $events);
        $this->assertSame($this->start, $events[0]->other['oldcanceluntil']);
        $this->assertLessThan($this->start, $events[0]->other['canceluntil']);
        $this->assertFalse($DB->record_exists(canceluntil_tracker::TABLE, ['optionid' => $deleted->id]));
    }

    /**
     * Creates a booking instance (once) with a deadline at the option start, and an option with one date.
     *
     * @return stdClass Option record with id and cmid.
     */
    private function create_option(): stdClass {
        if (!isset($this->booking)) {
            $course = $this->getDataGenerator()->create_course();
            $this->booking = $this->getDataGenerator()->create_module('booking', [
                'course' => $course->id,
                'bookingmanager' => 'admin',
                'cancancelbook' => 1,
                'cancelrelativedate' => MOD_BOOKING_CANCANCELBOOK_RELATIVE,
                'allowupdatedays' => 0,
            ]);
        }
        $this->setAdminUser();
        $record = (object)[
            'bookingid' => $this->booking->id,
            'text' => 'Yoga',
            'courseid' => 0,
            'maxanswers' => 5,
            'optiondateid_0' => 0,
            'daystonotify_0' => 0,
            'coursestarttime_0' => $this->start,
            'courseendtime_0' => $this->start + 3600,
        ];
        /** @var mod_booking_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $generator->create_option($record);
        singleton_service::destroy_instance();

        $record->id = (int)$option->id;
        $record->cmid = (int)singleton_service::get_instance_of_booking_option_settings($option->id)->cmid;
        return $record;
    }

    /**
     * Saves the option like its form does and returns the fired canceluntil events.
     *
     * The observers have to run, so the events are read from the log instead of a sink.
     *
     * @param stdClass $record
     * @param array $changes
     * @return array Event data: objects with the 'other' array.
     */
    private function update_option(stdClass $record, array $changes): array {
        global $DB;
        $this->preventResetByRollback();
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        set_config('buffersize', 0, 'logstore_standard');
        get_log_manager(true);

        $optiondateid = (int)$DB->get_field('booking_optiondates', 'id', ['optionid' => $record->id]);
        $data = clone $record;
        $data->optiondateid_0 = $optiondateid;
        foreach ($changes as $field => $value) {
            $data->$field = $value;
        }
        booking_option::update($data);

        $logs = $DB->get_records(
            'logstore_standard_log',
            ['eventname' => '\\' . bookingoption_canceluntil_changed::class, 'objectid' => $record->id],
            'id'
        );
        return array_values(array_map(fn($log) => (object)['other' => json_decode($log->other, true)], $logs));
    }

    /**
     * Books a user into the option.
     *
     * @param int $optionid
     * @return int Answer id.
     */
    private function book(int $optionid): int {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        /** @var mod_booking_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $generator->create_answer(['optionid' => $optionid, 'userid' => $user->id]);
        singleton_service::destroy_instance();
        return (int)$DB->get_field('booking_answers', 'id', ['optionid' => $optionid, 'userid' => $user->id]);
    }

    /**
     * The canceluntil events of a sink.
     *
     * @param \phpunit_event_sink $sink
     * @return bookingoption_canceluntil_changed[]
     */
    private function changed(\phpunit_event_sink $sink): array {
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof bookingoption_canceluntil_changed
        ));
        $sink->close();
        return $events;
    }
}
