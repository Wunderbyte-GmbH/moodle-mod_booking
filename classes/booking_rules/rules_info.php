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
 * Base class for booking rules information.
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Bernhard Fischer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\booking_rules;

use mod_booking\local\bulk_check\bulk_check;
use mod_booking\local\bulk_check\bulk_check_config;
use context;
use context_module;
use core_component;
use core_plugin_manager;
use dml_exception;
use context_system;
use mod_booking\local\templaterule;
use mod_booking\singleton_service;
use MoodleQuickForm;
use stdClass;

/**
 * Class for additional information of booking rules.
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rules_info {
    /**
     * Collect events to execute them at the end of the request.
     *
     * @var array
     */
    public static $rulestoexecute = [];

    /**
     * Collect rules we want to cancel at the end of the request.
     *
     * @var array
     */
    public static $rulestocancel = [];

    /**
     * Collect events to execute them at the end of the request.
     *
     * @var array
     */
    public static $eventstoexecute = [];

    /**
     * Add form fields to mform.
     *
     * @param MoodleQuickForm $mform
     * @param array $repeateloptions
     * @param ?array $ajaxformdata
     * @return void
     */
    public static function add_rules_to_mform(
        MoodleQuickForm &$mform,
        array &$repeateloptions,
        ?array &$ajaxformdata = null
    ) {

        // First, get all the type of rules there are.
        $rules = self::get_rules();

        $rulesforselect = [];
        $rulesforselect['0'] = get_string('choose...', 'mod_booking');
        foreach ($rules as $rule) {
            $fullclassname = get_class($rule); // With namespace.
            $classnameparts = explode('\\', $fullclassname);
            $shortclassname = end($classnameparts); // Without namespace.
            $rulesforselect[$shortclassname] = $rule->get_name_of_rule();
        }

        $mform->addElement('hidden', 'contextid');
        $mform->setType('contextid', PARAM_INT);

        // The custom name of the role has to be at this place, but every rule will implement save and set of rule_name.
        $mform->addElement(
            'text',
            'rule_name',
            get_string('rulename', 'mod_booking'),
            ['size' => '50']
        );
        $mform->setType('rule_name', PARAM_TEXT);
        $repeateloptions['rule_name']['type'] = PARAM_TEXT;

        $templates = templaterule::get_template_rules();
        $buttonargs = ['class' => 'd-none'];

        $mform->registerNoSubmitButton('btn_bookingruletemplates');
        $mform->addElement(
            'select',
            'bookingruletemplate',
            get_string('bookingruletemplates', 'mod_booking'),
            $templates
        );
        $mform->addElement(
            'submit',
            'btn_bookingruletemplates',
            get_string('bookingruletemplates', 'mod_booking'),
            $buttonargs
        );
        $mform->setType('btn_bookingruletemplates', PARAM_NOTAGS);

        if (has_capability('mod/booking:manageoptiontemplates', context_system::instance())) {
            $mform->addElement(
                'advcheckbox',
                'useastemplate',
                get_string('bookinguseastemplate', 'mod_booking')
            );
        }
        $mform->addElement(
            'advcheckbox',
            'ruleisactive',
            get_string('bookingruleapply', 'mod_booking'),
            get_string('bookingruleapplydesc', 'mod_booking'),
            null,
            null,
            [0, 1]
        );
        // Fetch data for default value.
        $active = (isset($ajaxformdata['isactive']) && empty($ajaxformdata['isactive'])) ? 0 : 1;
        $mform->setDefault('ruleisactive', $active);

        $mform->registerNoSubmitButton('btn_bookingruletype');
        $mform->addElement(
            'select',
            'bookingruletype',
            get_string('bookingrule', 'mod_booking'),
            $rulesforselect
        );
        $mform->addElement(
            'submit',
            'btn_bookingruletype',
            get_string('bookingrule', 'mod_booking'),
            $buttonargs
        );
        $mform->setType('btn_bookingruletype', PARAM_NOTAGS);

        if (isset($ajaxformdata['bookingruletype'])) {
            $rule = self::get_rule($ajaxformdata['bookingruletype']);
        } else {
            [$rule] = $rules;
        }

        // We skip if no rule was selected.
        if (empty($rule)) {
            return;
        }

        $rule->add_rule_to_mform($mform, $repeateloptions, $ajaxformdata);

        $mform->addElement('html', '<hr>');

        // At this point, we also load the conditions.
        conditions_info::add_conditions_to_mform($mform, $ajaxformdata);

        $mform->addElement('html', '<hr>');

        // Finally, we load the actions.
        actions_info::add_actions_to_mform($mform, $repeateloptions, $ajaxformdata);

        self::add_bulk_check_to_mform($mform);
    }

    /**
     * The two fields of the bulk send checker, only while the checker is switched on.
     *
     * They are hidden for every action whose mails never pass through the checker, so that
     * nothing is stored that could never take effect.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    private static function add_bulk_check_to_mform(MoodleQuickForm &$mform): void {
        if (!bulk_check_config::is_enabled()) {
            return;
        }

        $mform->addElement('html', '<hr>');
        $mform->addElement(
            'advcheckbox',
            'bulkcheckactive',
            get_string('bulkcheckactive', 'mod_booking'),
            get_string('bulkcheckactive_label', 'mod_booking')
        );
        $mform->addHelpButton('bulkcheckactive', 'bulkcheckactive', 'mod_booking');

        $mform->addElement('text', 'bulkchecklimit', get_string('bulkchecklimit', 'mod_booking'), ['size' => 6]);
        $mform->setType('bulkchecklimit', PARAM_INT);
        $mform->setDefault('bulkchecklimit', bulk_check_config::DEFAULT_LIMIT);
        $mform->hideIf('bulkchecklimit', 'bulkcheckactive', 'notchecked');

        foreach (actions_info::get_actions() as $action) {
            $actionname = $action->actionname ?? '';
            if (empty($actionname) || bulk_check_config::is_checkable_action($actionname)) {
                continue;
            }
            $mform->hideIf('bulkcheckactive', 'bookingruleactiontype', 'eq', $actionname);
            $mform->hideIf('bulkchecklimit', 'bookingruleactiontype', 'eq', $actionname);
        }
    }

    /**
     * Get all booking rules.
     * @return array an array of booking rules (instances of class booking_rule).
     */
    public static function get_rules() {
        global $CFG;

        // First, we get all the available rules from our directory.
        $path = $CFG->dirroot . '/mod/booking/classes/booking_rules/rules/*.php';
        $filelist = glob($path);

        $rules = [];

        // We just want filenames, as they are also the classnames.
        foreach ($filelist as $filepath) {
            $path = pathinfo($filepath);
            $filename = 'mod_booking\\booking_rules\\rules\\' . $path['filename'];

            // We instantiate all the classes, because we need some information.
            if (class_exists($filename)) {
                $instance = new $filename();
                $rules[] = $instance;
            }
        }
        foreach (core_plugin_manager::instance()->get_plugins_of_type('bookingextension') as $plugin) {
            $classes = core_component::get_component_classes_in_namespace(
                "bookingextension_{$plugin->name}",
                'rules\\rules'
            );
            foreach ($classes as $classname => $path) {
                if (class_exists($classname)) {
                          $instance = new $classname();
                          $rules[] = $instance;
                }
            }
        }
        return $rules;
    }

    /**
     * Tells a rule that the adhoc task it validates next is retried after a failure.
     *
     * Moodle core postpones a failed adhoc task to "now + fail delay". The days-before and
     * specific-time rules re-validate a task by demanding exactly the run time they computed,
     * so without this the retried task would be dropped as "rule does not apply anymore".
     * Call it before check_if_rule_still_applies().
     *
     * @param booking_rule|null $rule
     * @param int $faildelay The fail delay of the task, 0 when it has not failed yet.
     * @param int $duedate The value of the date field when the task was scheduled, 0 if unknown.
     * @return void
     */
    public static function flag_task_retry(?booking_rule $rule, int $faildelay, int $duedate = 0): void {
        if ($faildelay > 0 && $rule instanceof retry_aware_rule) {
            $rule->set_task_retry($duedate);
        }
    }

    /**
     * Get booking rule by name.
     * @param string $rulename
     * @return mixed
     */
    public static function get_rule(string $rulename) {
        $filename = 'mod_booking\\booking_rules\\rules\\' . $rulename;
        // We instantiate all the classes, because we need some information.
        if (class_exists($filename)) {
            return new $filename();
        }
        foreach (core_plugin_manager::instance()->get_plugins_of_type('bookingextension') as $plugin) {
            $classname = "\\bookingextension_{$plugin->name}\\rules\\rules\\{$rulename}";
            if (class_exists($classname)) {
                return new $classname();
            }
        }
        return null;
    }

    /**
     * Prepare data to set data to form.
     *
     * @param object $data
     * @return object
     */
    public static function set_data_for_form(object &$data) {

        global $DB;

        if (empty($data->id)) {
            // Nothing to set, we return empty object.
            return new stdClass();
        }

        if ($data->id < 0) {
            // We get the value from the predefined templates.
            $record = templaterule::get_template_record_by_id($data->id);
        } else {
            // If we have an ID, we retrieve the right rule from DB.
            $record = $DB->get_record('booking_rules', ['id' => $data->id]);
        }

        $data->contextid = $record->contextid;

        $rule = self::get_rule($record->rulename);

        $rulejsonobject = json_decode($record->rulejson);

        $condition = conditions_info::get_condition($rulejsonobject->conditionname);
        $action = actions_info::get_action($rulejsonobject->actionname);

        // These function just add their bits to the object.
        $data->useastemplate = $record->useastemplate;
        $data->ruleisactive = isset($record->ruleisactive) ? $record->ruleisactive : 1;
        $condition->set_defaults($data, $record);
        $action->set_defaults($data, $record);
        $rule->set_defaults($data, $record);

        // The bulk send check is stored next to the rule, not inside its json. Templates
        // (negative ids) have none.
        if ($data->id > 0) {
            $bulkconfig = bulk_check_config::get_record((int)$record->id);
            $data->bulkcheckactive = empty($bulkconfig->enabled) ? 0 : 1;
            $data->bulkchecklimit = (int)($bulkconfig->limitcount ?? bulk_check_config::DEFAULT_LIMIT);
        }
        return (object)$data;
    }

    /**
     * Save all booking rules.
     * @param stdClass $data reference to the form data
     * @return int
     */
    public static function save_booking_rule(stdClass &$data) {

        // We receive the form with the data depending on the used handlers.
        // As we know which handler to call, we only instantiate one rule.
        $rule = self::get_rule($data->bookingruletype);
        $condition = conditions_info::get_condition($data->bookingruleconditiontype);
        $action = actions_info::get_action($data->bookingruleactiontype);

        // These function don't really save to DB, they just add the values to the rulejson key.
        $condition->save_condition($data);
        $action->save_action($data);

        // Rule has to be saved last, because it actually writes to DB.
        $ruleid = $rule->save_rule($data);
        $data->id = $ruleid;

        // The bulk send check has to be stored before the rule runs below: that run is
        // itself a burst source, and it must already see the setting. While the checker is
        // switched off the fields are absent and a stored setting is left alone, so it is
        // back the moment the checker is switched on again. A field hidden by hideIf is
        // still submitted, hence the check on the action.
        if (bulk_check_config::is_enabled() && isset($data->bulkcheckactive)) {
            bulk_check_config::set_settings(
                (int)$ruleid,
                !empty($data->bulkcheckactive)
                    && bulk_check_config::is_checkable_action($data->bookingruleactiontype ?? ''),
                (int)($data->bulkchecklimit ?? bulk_check_config::DEFAULT_LIMIT)
            );
        }

        self::execute_booking_rules($ruleid);

        return $ruleid;
    }

    /**
     * Execute all booking rules.
     *
     * @param int $ruleid
     */
    public static function execute_booking_rules(int $ruleid = 0) {
        global $DB;
        $where = empty($ruleid) ? [] : ['id' => $ruleid];
        if ($records = $DB->get_records('booking_rules', $where)) {
            foreach ($records as $record) {
                if (!$rule = self::get_rule($record->rulename)) {
                    continue;
                }
                // Important: Load the rule data from JSON into the rule instance.
                $rule->set_ruledata($record);
                // Now the rule can be executed.
                $rule->execute();
            }
        }
    }

    /**
     * After an option has been added or updated,
     * we need to check if any rules need to be applied or changed.
     * Also, after a user has booked we run this.
     * @param int $optionid
     * @param int $userid
     * @return void
     * @throws dml_exception
     */
    public static function execute_rules_for_option(int $optionid, int $userid = 0) {
        global $DB;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (!$cmid = $settings->cmid) {
            return;
        }

        $context = context_module::instance($cmid);
        $contextid = $context->id;

        // Only fetch rules which need to be reapplied. At the moment, it's just one.
        // Eventbased rules don't have to be reapplied.
        if ($records = booking_rules::get_list_of_saved_rules_by_context($contextid, '')) {
            foreach ($records as $record) {
                if (empty($record->isactive)) {
                    continue;
                }

                if ($record->rulename === 'rule_react_on_event') {
                    continue;
                }

                if (!$rule = self::get_rule($record->rulename)) {
                    continue;
                }
                // Important: Load the rule data from JSON into the rule instance.
                $rule->set_ruledata($record);

                // Now the rule can be executed.
                $rule->execute($optionid, $userid);
            }
        }
    }

    /**
     * After a user has been added or updated,
     * we need to check if any rules need to be applied or changed.
     * @param int $userid
     */
    public static function execute_rules_for_user(int $userid) {
        global $DB;
        // Only fetch rules which need to be reapplied. At the moment, it's just one.
        // Eventbased rules don't have to be reapplied.
        if ($records = $DB->get_records_list('booking_rules', 'rulename', ['rule_daysbefore', 'rule_specifictime'])) {
            foreach ($records as $record) {
                if (!$rule = self::get_rule($record->rulename)) {
                    continue;
                }
                // Important: Load the rule data into the rule instance.
                $rule->set_ruledata($record);
                // Now the rule can be executed.
                $rule->execute(0, $userid);
            }
        }
    }

    /**
     * Delete a booking rule by its ID.
     * @param int $ruleid the ID of the rule
     */
    public static function delete_rule(int $ruleid) {
        global $DB;
        $DB->delete_records('booking_rules', ['id' => (int)$ruleid]);

        // A parked send of a deleted rule could never pass the re-validation of its task, so
        // it is given up on now, with the audit event that says so. Pending rows drop
        // themselves when their task finds the rule gone.
        bulk_check::dismiss_rule((int)$ruleid);
        bulk_check_config::delete_settings((int)$ruleid);
    }

    /**
     * Execute rules for event.
     *
     * @param \core\event\base $event
     *
     * @return void
     *
     */
    public static function collect_rules_for_execution(\core\event\base $event) {

        $data = $event->get_data();

        // Check if rule is from booking plugin or another.
        if (
            $data['component'] !== 'mod_booking'
            && strpos($data['component'], 'bookingextension_') !== 0
        ) {
            if (!self::proceed_with_event($event, $data)) {
                return;
            };
        }
        // Resolve booking option id from event payload.
        // For some events (e.g. bookingextension_todolist item events) objectid is not the option id.
        $optionid = (int)($data['other']['optionid'] ?? 0);
        if (empty($optionid)) {
            $optionid = (int)($event->objectid ?? 0);
        }
        if (empty($optionid) && !empty($data['other']['itemid'])) {
            $optionid = (int)$data['other']['itemid'];
        }
        $eventname = "\\" . get_class($event);

        $contextid = $event->contextid;
        $records = booking_rules::get_list_of_saved_rules_by_context($contextid, $eventname);
        // There are cases where an event is triggered twice in a very narrow timespan.
        $data['timecreated'] = strtotime(date('Y-m-d H:00:00', ($data['timecreated'] ?? time()) + 3600));

        // Normalize loosely-typed event scalars before embedding them into rulejson: two
        // independent triggers of the same underlying event (e.g. two call sites both
        // reacting to the same cancellation) must serialize identically, or
        // \core\task\manager::reschedule_or_queue_adhoc_task()'s exact-string customdata
        // comparison silently fails to deduplicate and both triggers get their own task/mail
        // (K5 in WAITLIST_REFACTOR_REQUIREMENTS_2026-08-04.md). userid in particular can reach
        // here as either int or string depending on whether the caller went through a
        // type-hinted function (e.g. booking_option::check_if_free_to_book_again(int $userid))
        // or passed a raw value (e.g. straight from a DB record) to the event's create().
        if (isset($data['userid'])) {
            $data['userid'] = (int) $data['userid'];
        }
        if (isset($data['objectid'])) {
            $data['objectid'] = (int) $data['objectid'];
        }
        if (isset($data['relateduserid'])) {
            $data['relateduserid'] = (int) $data['relateduserid'];
        }

        // Now we check all the existing rules from booking.
        foreach ($records as $record) {
            $rule = self::get_rule($record->rulename);

            // THIS is the place where we need to add event data to the rulejson!
            $ruleobj = json_decode($record->rulejson);

            $ruleobj->datafromevent = $data;
            // We save rulejson again with added event data.
            $record->rulejson = json_encode($ruleobj);
            // Save it into the rule.
            $rule->set_ruledata($record);

            // We only execute if the rule in question listens to the right event.
            if (!empty($rule->boevent) && $data['eventname'] == $rule->boevent) {
                self::$rulestoexecute[] = [
                    'optionid' => $optionid,
                    'userid' => 0,
                    'rule' => $rule,
                    'ruleid' => $rule->ruleid,
                ];
            }
        }
    }

    /**
     * Run through all the collected events, filter them and execute them.
     *
     * @return void     *
     */
    public static function filter_rules_and_execute() {

        // 1. Determine which rules exclude each other and delete those rules.
        // 2. Execute remaing rules.

        $allrules = self::$rulestoexecute;

        if (empty($allrules)) {
            return;
        }

        $rulestoexecute = $allrules;

        foreach ($allrules as $rkey => $rulearray) {
            // Run through all the excluded rules of this array and unset them.
            $rule = $rulearray['rule'];

            if (empty($rule->ruleisactive)) {
                // Inactive rules can't exculde others.
                continue;
            }
            if (in_array($rulearray['ruleid'], array_values(self::$rulestocancel))) {
                // This rule has been cancelled by another rule.
                unset($rulestoexecute[$rkey]);
                unset(self::$rulestoexecute[$rkey]);
                continue;
            }
            $ruleobject = json_decode($rule->rulejson);
            $ruledata = $ruleobject->ruledata;
            if (!empty($ruledata->cancelrules)) {
                foreach ($ruledata->cancelrules as $cancelrule) {
                    self::$rulestocancel[$cancelrule] = $cancelrule;
                    foreach ($rulestoexecute as $key => $rulearray) {
                        if ($rulearray['ruleid'] == $cancelrule) {
                            unset($rulestoexecute[$key]);
                            unset(self::$rulestoexecute[$key]);
                        }
                    }
                }
            }
        }

        foreach ($rulestoexecute as $key => $rulearray) {
            $rule = $rulearray['rule'];
            if (empty($rule->ruleisactive)) {
                // Inactive rules are not executed.
                continue;
            }
            // Make sure we don't execute this multiple times.
            unset($rulestoexecute[$key]);
            unset(self::$rulestoexecute[$key]);
            // A failing rule must neither stop the other rules nor end up in the response of the request (GH-1736).
            try {
                $rule->execute($rulearray['optionid'], $rulearray['userid'] ?? 0);
            } catch (\Throwable $e) {
                self::log_failed_rule($rule, (int)$rulearray['optionid'], $e);
            }
        }
    }

    /**
     * Log a rule whose execution failed.
     *
     * @param object $rule the rule that failed
     * @param int $optionid booking option the rule ran for
     * @param \Throwable $e the error of the rule
     * @return void
     */
    private static function log_failed_rule(object $rule, int $optionid, \Throwable $e): void {
        try {
            $ruleobj = json_decode($rule->rulejson ?? '');
            $contextid = (int)($ruleobj->datafromevent->contextid ?? 0);
            $context = $contextid ? context::instance_by_id($contextid, IGNORE_MISSING) : false;
            $event = \mod_booking\event\booking_rulesexecutionfailed::create([
                'objectid' => $optionid,
                'context' => $context ?: context_system::instance(),
                'other' => [
                    'ruleid' => (int)($rule->ruleid ?? 0),
                    'error' => $e->getMessage(),
                ],
            ]);
            $event->trigger();
        } catch (\Throwable $logerror) {
            // Logging must never break the remaining rules.
            debugging('Booking rule ' . ($rule->ruleid ?? 0) . ' failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Check if booking rules are applicable for this type of event.
     *
     * @param \core\event\base $event
     * @param array $data
     *
     * @return bool
     *
     */
    private static function proceed_with_event(\core\event\base $event, array $data): bool {

        switch ($data['component']) {
            case 'local_shopping_cart':
                $acceptedeventsfromshoppingcart = [
                    'item_bought',
                    'item_canceled',
                    'payment_confirmed',
                ];
                foreach ($acceptedeventsfromshoppingcart as $accepted) {
                    if (
                        strpos($data['eventname'], $accepted) !== false
                        && $data['other']['component'] == 'mod_booking'
                    ) {
                        return true;
                    }
                }
                return false;
            default:
                return false;
        }
    }

    /**
     * Execute Events that need to be executed after executing rules.
     *
     * @return void
     *
     */
    public static function events_to_execute() {

        foreach (self::$eventstoexecute as $key => $event) {
            unset(self::$eventstoexecute[$key]);
            $event();
        }
    }

    /**
     * Destroy all singletons.
     *
     * @return void
     *
     */
    public static function destroy_singletons() {
        self::$rulestoexecute = [];
        self::$rulestocancel = [];
        self::$eventstoexecute = [];
    }
}
