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

use context_module;
use mod_booking\booking_rules\rules_info;
use mod_booking\event\booking_rulesexecutionfailed;
use mod_booking\event\bookingoption_booked;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * A failing booking rule does not stop the other rules of the same run (GH-1736).
 *
 * The rules of a run were executed in one loop. A rule that threw stopped every rule after it
 * and, at shutdown, its output was appended to the response of the booking request.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\booking_rules\rules_info::filter_rules_and_execute
 * @covers     \mod_booking\event\booking_rulesexecutionfailed
 */
final class rules_failing_rule_isolation_test extends booking_advanced_testcase {
    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * A broken rule is skipped and logged, the next rule on the same event still queues its mail.
     *
     * @return void
     */
    public function test_broken_rule_does_not_stop_the_next_rule(): void {
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');

        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = $generator->get_plugin_generator('mod_booking');
        $booking = $plugingenerator->create_instance(['course' => $course->id]);
        $option = $plugingenerator->create_option((object)[
            'bookingid' => $booking->id,
            'text' => 'GH1736 option',
            'course' => $course->id,
            'maxanswers' => 5,
        ]);
        $settings = singleton_service::get_instance_of_booking_option_settings((int)$option->id);

        $boevent = '{"boevent":"\\\\mod_booking\\\\event\\\\bookingoption_booked",'
            . '"condition":"0","aftercompletion":0,"cancelrules":[]}';
        // Saved with "Choose..." as user type: its condition throws on execution.
        $brokenrule = $plugingenerator->create_rule([
            'name' => 'GH1736 broken',
            'conditionname' => 'select_user_from_event',
            'contextid' => 1,
            'conditiondata' => '{"userfromeventtype":"0"}',
            'actionname' => 'send_mail',
            'actiondata' => '{"sendical":0,"sendicalcreateorcancel":"","subject":"GH1736 broken",'
                . '"template":"x","templateformat":"1"}',
            'rulename' => 'rule_react_on_event',
            'ruledata' => $boevent,
        ]);
        $plugingenerator->create_rule([
            'name' => 'GH1736 working',
            'conditionname' => 'select_user_from_event',
            'contextid' => 1,
            'conditiondata' => '{"userfromeventtype":"relateduserid"}',
            'actionname' => 'send_mail',
            'actiondata' => '{"sendical":0,"sendicalcreateorcancel":"","subject":"GH1736 working",'
                . '"template":"x","templateformat":"1"}',
            'rulename' => 'rule_react_on_event',
            'ruledata' => $boevent,
        ]);

        $event = bookingoption_booked::create([
            'objectid' => (int)$option->id,
            'context' => context_module::instance((int)$settings->cmid),
            'userid' => (int)$student->id,
            'relateduserid' => (int)$student->id,
            'other' => ['baid' => 0, 'json' => ''],
        ]);
        rules_info::collect_rules_for_execution($event);

        $sink = $this->redirectEvents();
        rules_info::filter_rules_and_execute();
        $events = $sink->get_events();
        $sink->close();

        $subjects = [];
        foreach (\core\task\manager::get_adhoc_tasks('\mod_booking\task\send_mail_by_rule_adhoc') as $task) {
            $subjects[] = json_decode($task->get_custom_data()->rulejson)->actiondata->subject;
        }
        $this->assertSame(['GH1736 working'], $subjects, 'The working rule has to send despite the broken one.');
        $this->assertEmpty(rules_info::$rulestoexecute, 'No rule may stay queued for a later run.');

        $failed = array_values(array_filter($events, fn($e) => $e instanceof booking_rulesexecutionfailed));
        $this->assertCount(1, $failed, 'The failure of the broken rule is logged.');
        $this->assertSame((int)$brokenrule->id, (int)$failed[0]->other['ruleid']);
        $this->assertSame((int)$option->id, (int)$failed[0]->objectid);
    }
}
