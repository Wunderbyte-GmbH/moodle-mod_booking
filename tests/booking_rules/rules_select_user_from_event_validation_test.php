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

use mod_booking\form\rulesform;
use mod_booking\tests\booking_advanced_testcase;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * The rules form never saves "Select user from event" without a user type (GH-1735).
 *
 * When the stored user type is not offered for the chosen event, the select drops the value on
 * submission. The form then validated and saved "0", and the rule threw on every event.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\form\rulesform::validation
 */
final class rules_select_user_from_event_validation_test extends booking_advanced_testcase {
    /**
     * Setup.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Provider: user type submitted for an event that offers only "User who triggered the event".
     *
     * @return array
     */
    public static function user_type_provider(): array {
        return [
            'choose... is rejected' => ['0', false],
            'value not offered for the event is rejected' => ['relateduserid', false],
            'offered value is accepted' => ['userid', true],
        ];
    }

    /**
     * Only a user type that the form offers for the event validates, and only then the rule is saved.
     *
     * @dataProvider user_type_provider
     * @param string $usertype submitted value of the user select
     * @param bool $valid whether the form has to validate
     * @return void
     */
    public function test_user_type_must_be_chosen_and_offered(string $usertype, bool $valid): void {
        global $DB;

        // This event sets no affected user, so the form offers only "User who triggered the event".
        $eventname = '\mod_booking\event\bookingoption_freetobookagain';
        $submitdata = rulesform::mock_ajax_submit([
            'contextid' => 1,
            'rule_name' => 'GH1735 rule',
            'ruleisactive' => 1,
            'bookingruletype' => 'rule_react_on_event',
            'rule_react_on_event_event' => $eventname,
            'rule_react_on_event_condition' => '0',
            'bookingruleconditiontype' => 'select_user_from_event',
            'condition_select_user_from_event_type' => $usertype,
            'bookingruleactiontype' => 'send_mail',
            'action_send_mail_subject' => 'Free again',
            'action_send_mail_template' => ['text' => 'Book now.', 'format' => FORMAT_HTML],
        ]);
        $ruleform = new rulesform(null, null, 'post', '', [], true, $submitdata, true);
        $ruleform->set_data_for_dynamic_submission();

        $this->assertSame($valid, $ruleform->is_validated());
        if (!$valid) {
            return;
        }
        $ruleform->process_dynamic_submission();
        $rule = $DB->get_record('booking_rules', ['eventname' => $eventname], '*', MUST_EXIST);
        $this->assertSame($usertype, json_decode($rule->rulejson)->conditiondata->userfromeventtype);
    }
}
