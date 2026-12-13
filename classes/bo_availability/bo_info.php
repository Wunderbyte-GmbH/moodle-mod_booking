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
 * Base class for conditional availability information (for module or section).
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\bo_availability;

use context_module;
use context_system;
use core_component;
use local_shopping_cart\shopping_cart;
use mod_booking\booking;
use mod_booking\booking_bookit;
use mod_booking\booking_context_helper;
use mod_booking\booking_option_settings;
use mod_booking\bo_availability\conditions\bookitbutton;
use mod_booking\local\slotbooking\slot_review;
use mod_booking\output\button_notifyme;
use mod_booking\output\col_price;
use mod_booking\price;
use mod_booking\singleton_service;
use moodle_exception;
use moodle_url;
use MoodleQuickForm;
use stdClass;

// The blocking condition can return a value to define which button to use.
define('MOD_BOOKING_BO_BUTTON_INDIFFERENT', 0);
define('MOD_BOOKING_BO_BUTTON_MYBUTTON', 1); // Used for price or book it.
define('MOD_BOOKING_BO_BUTTON_NOBUTTON', 2); // Forces no button (Eg special subbookings).
define('MOD_BOOKING_BO_BUTTON_MYALERT', 3); // Alert is a weaker form of MYBUTTON. With special rights, Button is still shown.
define('MOD_BOOKING_BO_BUTTON_JUSTMYALERT', 4); // A strong Alert which also prevents buttons to be displayed.
define('MOD_BOOKING_BO_BUTTON_CANCEL', 5); // The Cancel button is shown next to MYALERT.

// Define if there are sites and if so, if they are prepend, postpend or booking relevant.
define('MOD_BOOKING_BO_PREPAGE_NONE', 0); // This condition provides no page.
define('MOD_BOOKING_BO_PREPAGE_BOOK', 1); // This condition does only provide a booking page (button or price).
    // Only used when there are other pages as well.
define('MOD_BOOKING_BO_PREPAGE_PREBOOK', 2); // This should be before the bookit button.
define('MOD_BOOKING_BO_PREPAGE_POSTBOOK', 3); // This should be after the bookit button.

/**
 * class for conditional availability information of a booking option
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bo_info {
    /** @var bool Visibility flag (eye icon) */
    protected $visible;

    /** @var string Availability data as JSON string */
    protected $availability;

    /** @var int Optionid for a given option */
    protected $optionid;

    /** @var int userid for a given user */
    protected $userid;

    /** @var bool Whether the current booking is triggered via an enrollink. */
    private static bool $isenrollinkcontext = false;

    /**
     * Sets the enrollink context for the current booking request.
     *
     * @param bool $active
     * @return void
     */
    public static function set_enrollink_context(bool $active): void {
        self::$isenrollinkcontext = $active;
    }

    /**
     * Constructs with item details.
     *
     * @param booking_option_settings $settings
     *
     */
    public function __construct(booking_option_settings $settings) {

        global $USER;

        $this->optionid = $settings->id;
        $this->userid = $USER->id;
    }

    /**
     * Determines whether this particular item is currently available
     * according to the availability criteria.
     *
     * - This does not include the 'visible' setting (i.e. this might return
     *   true even if visible is false); visible is handled independently.
     * - This does not take account of the viewhiddenactivities capability.
     *   That should apply later.
     *
     * Depending on options selected, a description of the restrictions which
     * mean the student can't view it (in HTML format) may be stored in
     * $information. If there is nothing in $information and this function
     * returns false, then the activity should not be displayed at all.
     *
     * This function displays debugging() messages if the availability
     * information is invalid.
     *
     * @param int|null $optionid
     * @param int $userid
     * @param bool $hardblock
     * @param bool $noblockingpages
     * @param array $ignoredconditionids
     *
     * @return array
     *
     */
    public function is_available(
        ?int $optionid = null,
        int $userid = 0,
        bool $hardblock = false,
        bool $noblockingpages = false,
        array $ignoredconditionids = []
    ): array {

        if (!$optionid) {
            $optionid = $this->optionid;
        }

        $results = $this->get_condition_results($optionid, $userid, $hardblock, $ignoredconditionids);

        if (count($results) === 0) {
            $id = MOD_BOOKING_BO_COND_CONFIRMATION; // This is the lowest id.
            $isavailable = true;
            $description = '';
        } else {
            $id = MOD_BOOKING_BO_COND_CONFIRMATION;
            $isavailable = false;
            foreach ($results as $result) {
                // If no Id has been defined or if id is higher, we take the descpription to return.
                if ($id === MOD_BOOKING_BO_COND_CONFIRMATION || $result['id'] > $id) {
                    $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
                    if (
                        (
                            (
                                class_exists('local_shopping_cart\shopping_cart')
                                && has_capability('local/shopping_cart:cashier', context_system::instance())
                            )
                            // This check actually corresponds to the check in booking_bookit currently line 126.
                            // It allows overriding a blocking condition under some circumstances.
                            || has_capability('mod/booking:bookforothers', context_module::instance($settings->cmid))
                        )
                        && $result['button'] == MOD_BOOKING_BO_BUTTON_MYALERT
                    ) {
                        continue;
                    }
                    // Pages should not block the "allow_add_item_to_cart" function if $noblockingpages is true.
                    if (
                        $noblockingpages &&
                        ($result['insertpage'] == MOD_BOOKING_BO_PREPAGE_PREBOOK ||
                        $result['insertpage'] == MOD_BOOKING_BO_PREPAGE_POSTBOOK)
                    ) {
                        continue;
                    }
                    $description = $result['description'];
                    $id = $result['id'];
                }
            }
        }

        return [$id, $isavailable, $description];
    }

    /**
     * Central function to check all available conditions.
     *
     * @param int|null $optionid
     * @param int $userid
     * @param bool $onlyhardblock
     * @param array $ignoredconditionids
     * @return array
     */
    public static function get_condition_results(
        ?int $optionid = null,
        int $userid = 0,
        bool $onlyhardblock = false,
        array $ignoredconditionids = []
    ): array {
        global $USER, $CFG;

        // Lib is needed for defined constants.
        require_once($CFG->dirroot . '/mod/booking/lib.php');

        // We only get full description when we book for another user.
        // It's a clear sign of higher rights.
        $full = $USER->id == $userid ? false : true;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $conditions = self::get_available_conditions(MOD_BOOKING_CONDPARAM_HARDCODED_ONLY);

        if (!empty($settings->availability)) {
            $availabilityarray = json_decode($settings->availability);
            self::exclude_conditions($availabilityarray);

            // If the json is not valid, we throw an error.
            if (!is_array($availabilityarray) && (!$availabilityarray || empty($availabilityarray))) {
                throw new moodle_exception(
                    "availabilityjsonerror for optionid $optionid with availabilityjson $settings->availability",
                    'mod_booking'
                );
            }

            // There are conditions, which need to be executed no matter if there is a json or not.
            // Eg. allowedbookinstance.
            // Threfore, if the there are two conditions with the same id in availability & conditions array, we take availability.

            $conditions = array_merge($conditions, $availabilityarray);
        }

        // Resolve optional parameters.
        if (empty($userid)) {
            $userid = $USER->id;
        }

        $resultsarray = [];
        $ignoredconditionkeys = array_flip(array_map('intval', $ignoredconditionids));

        $overrideconditions = [];

        /* Run through all the individual conditions to make sure they are fullfilled.
        Hardcoded conditions are in instantiated classes whereas JSON conditions are in stdclasses.
        They come from the field 'availability' field of the booking options table. */
        while (count($conditions) > 0) {
            $condition = array_shift($conditions);

            $conditionid = (int)($condition->id ?? 0);
            if (!empty($ignoredconditionkeys) && isset($ignoredconditionkeys[$conditionid])) {
                continue;
            }

            $classname = get_class($condition);

            // First, we have the hardcoded conditions already as instances.
            if ($classname !== 'stdClass') {
                [$isavailable, $description, $insertpage, $button]
                    = $condition->get_description($settings, $userid, $full);

                if (!$isavailable && $onlyhardblock) {
                    $isavailable = !$condition->hard_block($settings, $userid);
                }
                $resultsarray[$condition->id] = [
                    'id' => $condition->id,
                    'isavailable' => $isavailable,
                    'description' => $description,
                    'classname' => $classname,
                    'button' => $button, // This indicates if this condition provides a button.
                    'insertpage' => $insertpage, // Bool, only in combination with is available false.
                    'condition' => $condition,
                    'reciprocal' => $condition->is_shown_in_mform(),
                ];
            } else {
                // Else we need to instantiate the condition first.

                $classname = 'mod_booking\bo_availability\conditions\\' . $condition->name;

                if (class_exists($classname)) {
                    // We now set the id from the json for this instance.
                    // We might actually use a hardcoded condition with a negative id...
                    // ... also as customized condition with positive id.
                    if (method_exists($classname, 'instance')) {
                        $instance = $classname::instance($condition->id);
                    } else {
                        $instance = new $classname($condition->id);
                    }
                    $instance->customsettings = $condition;
                } else {
                    // Should never happen, but just go on in case of.
                    continue;
                }
                /* The get description function returns availability, description,
                insertpage (int param for prepagemodal provided) and the button. */
                [$isavailable, $description, $insertpage, $button] = $instance->get_description($settings, $userid, $full);

                if (!$isavailable && $onlyhardblock) {
                    // If we only want hard blocks, we might want to override the result of the is_available function.
                    // False will only stay false, if hardblock returns true.
                    $isavailable = !$instance->hard_block($settings, $userid);
                }

                $resultsarray[$condition->id] = ['id' => $condition->id,
                    'isavailable' => $isavailable,
                    'description' => $description,
                    'classname' => $classname,
                    'button' => $button, // This indicates if this condition provides a button.
                    'insertpage' => $insertpage, // Bool, only in combination with is available false.
                    'condition' => $condition,
                    'reciprocal' => $instance->is_shown_in_mform(),
                ];
            }

            // We collect all conditions that have override conditions set.
            if (!empty($condition->overrides)) {
                $overrideconditions[] = $condition;
            }
        }

        // Now we might need to override the result of a previous condition which has been resolved as false before.
        foreach ($overrideconditions as $condition) {
            // As we manipulate this value, we have to keep the original value.
            $resultsarray[$condition->id]['isavailable:original'] = $resultsarray[$condition->id]['isavailable'];

            // Foreach override condition id (ocid).
            foreach ($condition->overrides as $ocid) {
                if (isset($resultsarray[$ocid])) {
                    // We know we have a result to override. It depends now on the operator what to do.
                    // If the operator is or, we change the previous result from false to true, if this result is true.
                    // OR we change this result to true, if the previous was true.
                    switch ($condition->overrideoperator) {
                        case 'OR':
                            // If one of the two results is true, both are true.
                            if (isset($resultsarray[$ocid])) {
                                $overrideswithkeys = array_flip($resultsarray[$ocid]['condition']->overrides ?? []);
                                if (
                                    !$resultsarray[$ocid]['reciprocal'] ||
                                    isset($overrideswithkeys[$condition->id])
                                ) {
                                    if ($resultsarray[$ocid]['isavailable']) {
                                        $resultsarray[$condition->id]['isavailable'] = true;
                                    }
                                }
                                // If the original condition availability is true...
                                // ...then we also can set the override condition to true.
                                if ($resultsarray[$condition->id]['isavailable:original']) {
                                    $resultsarray[$ocid]['isavailable'] = true;
                                }
                            }
                            break;
                        case 'AND':
                            // We need to return the right description which actually failed.
                            // If both fail, we want to return both descriptions.

                            $description = '';
                            if (!$resultsarray[$ocid]['isavailable']) {
                                $description = $resultsarray[$ocid]['description'];
                            }
                            if (!$resultsarray[$condition->id]['isavailable']) {
                                if (empty($description)) {
                                    $description = $resultsarray[$condition->id]['description'];
                                } else {
                                    $description .= '<br>' . $resultsarray[$condition->id]['description'];
                                }
                            }
                            // Only now: If NOT both are true, we set both to false.
                            if (
                                !($resultsarray[$ocid]['isavailable']
                                && $resultsarray[$condition->id]['isavailable'])
                            ) {
                                    $resultsarray[$condition->id]['isavailable'] = false;
                                    // Both get the same descripiton.
                                    // if one of them bubbles up as the blocking one, we see the right description.
                                    $resultsarray[$ocid]['description'] = $description;
                                    $resultsarray[$condition->id]['description'] = $description;
                            };
                            break;
                    }
                } else {
                    array_push($conditions, $condition);
                }
            }
        }

        $results = array_filter($resultsarray, function ($item) {
            if ($item['isavailable'] == false) {
                return true;
            }
            return false;
        });

        ksort($results);
        return $results;
    }

    /**
     * Returns the availability conditions that would block the given user from booking
     * this option themselves, mapped from condition id to a plain-text description.
     *
     * This is meant for flows where an agent books FOR the given user (eg. subscribeusers.php).
     * Therefore conditions that are part of the booking flow rather than real restrictions
     * (bookit button, price, confirmation pages, booking policy, subbookings, customform),
     * capacity conditions (fully booked, notify list - the waiting list logic of the booking
     * process stays in charge of those) and conditions describing an already existing answer
     * of the user are not reported as blockers.
     *
     * @param int $optionid
     * @param int $userid the user the option would be booked for
     * @return array [conditionid => description] of blocking conditions, empty if none block
     */
    public static function get_unmet_availability_conditions(int $optionid, int $userid): array {
        global $CFG;

        // Lib is needed for defined constants.
        require_once($CFG->dirroot . '/mod/booking/lib.php');

        // Conditions that must not be treated as blockers when someone else books for the user.
        $irrelevantconditions = [
            // The page checks the right to book for the user itself (bookforothers::check_booking_capability).
            MOD_BOOKING_BO_COND_ALLOWEDTOBOOKFORUSER,
            MOD_BOOKING_BO_COND_CONFIRMATION,
            MOD_BOOKING_BO_COND_BOOKITBUTTON,
            MOD_BOOKING_BO_COND_CONFIRMBOOKIT,
            MOD_BOOKING_BO_COND_PRICEISSET,
            MOD_BOOKING_BO_COND_NOSHOPPINGCART,
            MOD_BOOKING_BO_COND_BOOKWITHCREDITS,
            MOD_BOOKING_BO_COND_CONFIRMBOOKWITHCREDITS,
            MOD_BOOKING_BO_COND_BOOKWITHSUBSCRIPTION,
            MOD_BOOKING_BO_COND_CONFIRMBOOKWITHSUBSCRIPTION,
            MOD_BOOKING_BO_COND_ELECTIVEBOOKITBUTTON,
            MOD_BOOKING_BO_COND_ELECTIVENOTBOOKABLE,
            MOD_BOOKING_BO_COND_ASKFORCONFIRMATION,
            MOD_BOOKING_BO_COND_CONFIRMASKFORCONFIRMATION,
            MOD_BOOKING_BO_COND_BOOKINGPOLICY,
            MOD_BOOKING_BO_COND_SUBBOOKING,
            MOD_BOOKING_BO_COND_SUBBOOKINGBLOCKS,
            MOD_BOOKING_BO_COND_JSON_CUSTOMFORM,
            MOD_BOOKING_BO_COND_FULLYBOOKED,
            MOD_BOOKING_BO_COND_NOTIFYMELIST,
            MOD_BOOKING_BO_COND_ALREADYRESERVED,
            MOD_BOOKING_BO_COND_BOOKONDETAIL,
            MOD_BOOKING_BO_COND_CANCELMYSELF,
            MOD_BOOKING_BO_COND_ONWAITINGLIST,
            MOD_BOOKING_BO_COND_ALREADYBOOKED,
            MOD_BOOKING_BO_COND_SLOTMOVE,
            MOD_BOOKING_BO_COND_CONFIRMCANCEL,
        ];

        $blocking = [];
        // The condition results only contain the conditions which are NOT available.
        foreach (self::get_condition_results($optionid, $userid) as $result) {
            $conditionid = (int)$result['id'];
            if (in_array($conditionid, $irrelevantconditions, true)) {
                continue;
            }
            $description = trim(strip_tags((string)($result['description'] ?? '')));
            if ($description === '') {
                // Make the blocker at least identifiable when a condition provides no description.
                $classnameparts = explode('\\', (string)$result['classname']);
                $description = end($classnameparts);
            }
            $blocking[$conditionid] = $description;
        }
        return $blocking;
    }

    /**
     * Obtains a string describing all availability restrictions (even if
     * they do not apply any more). Used to display information for staff
     * editing the website.
     *
     * The modinfo parameter must be specified when it is called from inside
     * get_fast_modinfo, to avoid infinite recursion.
     *
     * This function displays debugging() messages if the availability
     * information is invalid.
     *
     * @param ?\course_modinfo $modinfo Usually leave as null for default
     * @return string Information string (for admin) about all restrictions on
     *   this item
     */
    public function get_full_information(?\course_modinfo $modinfo = null) {
        // Do nothing if there are no availability restrictions.
        if (is_null($this->availability)) {
            return '';
        }
        return '';
    }

    /**
     * Obtains an array with the id, the availability and the description of the actually blocking condition.
     *
     * @param booking_option_settings $settings Item we're checking
     * @param int $userid User ID to check availability for
     * @param bool $full Set true if this is the 'full information' view
     * @return array availability and Information string (for admin) about all restrictions on
     *   this item
     */
    public function get_description(booking_option_settings $settings, $userid = null, $full = false): array {

        return $this->is_available($settings->id, $userid, false);
    }

    /**
     * Add form fields to passed on mform.
     *
     * @param MoodleQuickForm $mform
     * @param int $optionid
     * @param ?\moodleform $moodleform
     * @return void
     */
    public static function add_conditions_to_mform(MoodleQuickForm &$mform, int $optionid, ?\moodleform $moodleform = null) {
        global $DB;

        $mform->addElement('header', 'availabilityconditions', get_string('availabilityconditionsheader', 'mod_booking'));

        $conditions = self::get_conditions(MOD_BOOKING_CONDPARAM_MFORM_ONLY);
        $visibilitymanager = new condition_visibility_manager();
        foreach ($conditions as $condition) {
            // For each condition, add the appropriate form fields.
            $condition->add_condition_to_mform($mform, $optionid, $moodleform);
            if ($visibilitymanager->is_condition_skipped($condition->id)) {
                $visibilitymanager->disable_elements_in_mform($mform, $condition, true);
            } else if ($visibilitymanager->is_condition_frozen($condition->id)) {
                $visibilitymanager->disable_elements_in_mform($mform, $condition, false);
            }
        }
    }

    /**
     * Sets all keys to load form.
     *
     * @param stdClass $defaultvalues
     * @param stdClass $jsonobject
     * @return void
     */
    public static function set_defaults(stdClass &$defaultvalues, $jsonobject) {

        foreach ($jsonobject as $conditionobject) {
            $classname = $conditionobject->class;
            if (method_exists($classname, 'instance')) {
                $condition = $classname::instance($conditionobject->id);
            } else {
                $condition = new $classname($conditionobject->id);
            }

            $condition->set_defaults($defaultvalues, $conditionobject);
        }
    }

    /**
     * Save all mform conditions.
     *
     * @param stdClass $fromform reference to the form data
     * @return void
     */
    public static function save_json_conditions_from_form(stdClass &$fromform) {

        $optionid = $fromform->id ?? 0;
        $arrayforjson = [];

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $existingconditions = [];
        if (!empty($settings->availability)) {
            $existingconditions = json_decode($settings->availability);
        }

        $conditions = self::get_conditions(MOD_BOOKING_CONDPARAM_JSON_ONLY);

        $sqlfilter = 0;
        foreach ($conditions as $condition) {
            if (!empty($condition)) {
                $fullclassname = get_class($condition); // With namespace.
                $classnameparts = explode('\\', $fullclassname);
                $shortclassname = end($classnameparts); // Without namespace.
                $key = "bo_cond_{$shortclassname}_restrict";

                if (isset($fromform->{$key})) {
                    // For each condition, add the appropriate form fields.
                    $conditionobject = $condition->get_condition_object_for_json($fromform);
                    if (!empty($conditionobject->sqlfilter)) {
                        $sqlfilter = MOD_BOOKING_SQL_FILTER_ACTIVE_JSON_BO;
                    }
                    if (!empty($conditionobject->class)) {
                        $arrayforjson[] = $conditionobject;
                    }
                    continue;
                }

                if (!empty($existingconditions)) {
                    foreach ($existingconditions as $existingcondition) {
                        if ($existingcondition->id == $condition->id) {
                            $arrayforjson[] = $existingcondition;
                        }
                    }
                }
            }
        }
        // This will be saved in the table booking_options in the 'availability' field.
        $fromform->availability = json_encode($arrayforjson);
        $fromform->sqlfilter = $sqlfilter;

        // The set of values referenced by sqlfilter conditions may have changed.
        sqlfilter_relevance::purge();
        // Without an optionid we do nothing.
    }

    /**
     * The raw SQL parts of all used mform conditions for the given user - without
     * the capability gate, without the booked-user bypass and without the final
     * sqlfilter guard wrapper. Shared by return_sql_from_conditions() and the
     * strictly read-only cache report, which uses it to compute the general-view
     * stem SQL for arbitrary users without switching the session user.
     *
     * @param int $userid
     * @return array [select, from, filter, params, wherefragments]
     */
    public static function conditions_sql_parts(int $userid): array {
        $conditions = self::get_available_conditions(MOD_BOOKING_CONDPARAM_MFORM_ONLY);
        $selectall = '';
        $fromall = '';
        $filterall = '';
        $paramsarray = [];
        $wherearray = [];
        foreach ($conditions as $class) {
            if (method_exists($class, 'instance')) {
                $condition = $class::instance();
            } else {
                $condition = new $class();
            }

            // Conditions no option on the site uses are skipped entirely: their
            // SQL could only ever restrict options that carry them, but it would
            // bloat the WHERE with per-row json checks and enlarge the material
            // the table cache key is built from.
            if (sqlfilter_relevance::condition_is_skippable($condition)) {
                continue;
            }

            [$select, $from, $filter, $params, $where] = $condition->return_sql($userid, $paramsarray);

            $selectall .= $select;
            $fromall .= $from;
            $filterall .= $filter;
            if (!empty($where)) {
                $wherearray[] = $where;
            }
            $paramsarray = array_merge($paramsarray, $params);
        }

        return [$selectall, $fromall, $filterall, $paramsarray, $wherearray];
    }

    /**
     * Add the sql from the conditions.
     *
     * @param int $userid the booked user of a user-scoped query (0 for the general list); booked users bypass the filter
     * @param int $teacherid the viewing user, if the list shows the options (s)he teaches; the options
     *                       (s)he is assigned to as a teacher bypass the filter (0 = no teacher bypass)
     *                       With responsiblecontactcanedit active, the options the viewing user is responsible
     *                       contact of bypass the filter as well (in every list, incl. shortcodes).
     * @return array
     */
    public static function return_sql_from_conditions(int $userid, int $teacherid = 0) {
        global $DB, $PAGE;

        // Check if SQL filter for availability conditions is enabled.
        if (!get_config('booking', 'usesqlfilteravailability')) {
            return ['', '', '', [], ''];
        }

        $cm = $PAGE->cm;
        if (
            (
                class_exists('local_shopping_cart\shopping_cart')
                && has_capability('local/shopping_cart:cashier', context_system::instance())
            )
            || (
                $cm
                && (has_capability('mod/booking:updatebooking', $cm->context))
            )
        ) {
            // With this capability, ignore filter for sql check.
            // Because of missing $cm this will not work for display outside a course i.e. in shortcodes display.
            // A teacher would not see hidden bookingconditions on startpage but in courselist they would be displayed.
            return ['', '', '', [], ''];
        }

        // Without a single option using the SQL filter there is nothing to
        // restrict: skip building the user specific WHERE altogether, so every
        // user shares the same (empty) SQL and thus the same table cache entries.
        if (!sqlfilter_relevance::any_sqlfilter_in_use()) {
            return ['', '', '', [], ''];
        }

        [$selectall, $fromall, $filterall, $paramsarray, $wherearray] = self::conditions_sql_parts($userid);

        if (empty($wherearray)) {
            return ['', '', '', [], ''];
        }

        $where = implode(" AND ", $wherearray);

        $bypasses = [];
        // For booked users, we don't want to apply all of these conditions.
        if (!empty($userid)) {
            // If we look at the table for booked users, we ant to bypass the restriction.
            // If the user is already booked.
            $bypasses[] = "EXISTS (
                        SELECT 1 FROM {booking_answers} ba
                        WHERE ba.optionid = optionid
                        AND ba.userid = :bookeduserbypass
                        AND ba.waitinglist < 5
                    )";
            $paramsarray['bookeduserbypass'] = $userid;
        }
        // A teacher looking at the list of the options (s)he teaches (teacher page, "options I teach",
        // trainer course list) always sees these options, no matter which conditions they carry.
        // The columns must not be prefixed with the derived table alias (s1): with a search text,
        // wunderbyte_table wraps s1 in another subquery (fulltextsearchcontainer) and the alias is
        // out of scope there. A bare "id" inside an EXISTS would resolve to bt.id, so we use IN.
        if (!empty($teacherid)) {
            $bypasses[] = "id IN (
                        SELECT optionid FROM {booking_teachers}
                        WHERE userid = :teacherbypass
                    )";
            $paramsarray['teacherbypass'] = $teacherid;
        }
        // Responsible contacts who may edit their options (responsiblecontactcanedit)
        // always see them, no matter which conditions they carry.
        $rcuserid = self::responsible_contact_bypass_userid();
        if (!empty($rcuserid)) {
            $bypasses[] = $DB->sql_like(
                $DB->sql_concat("','", 'responsiblecontact', "','"),
                ':responsiblecontactbypass'
            );
            $paramsarray['responsiblecontactbypass'] = '%,' . $rcuserid . ',%';
        }
        $bypass = empty($bypasses) ? "" : implode(" OR ", $bypasses) . " OR ";

        // For performance reason we have a flag if we need to check the value at all.
        $where = " (
                        sqlfilter < 1 OR $bypass $where
                        )
                        ";

        return ['', '', '', $paramsarray, $where];
    }

    /**
     * Returns the id of the viewing user, if (s)he gets the responsible contact bypass of the SQL filter.
     *
     * The bypass is only added for users who are responsible contact of at least one filtered option.
     * Everybody else keeps the user independent SQL, so the table cache keys stay shared.
     *
     * @return int the userid or 0 if there is no bypass
     */
    private static function responsible_contact_bypass_userid(): int {
        global $DB, $USER;

        if (
            !get_config('booking', 'responsiblecontactcanedit')
            || !isloggedin()
            || isguestuser()
        ) {
            return 0;
        }

        $like = $DB->sql_like(
            $DB->sql_concat("','", 'responsiblecontact', "','"),
            ':responsiblecontact'
        );
        $isresponsible = $DB->record_exists_select(
            'booking_options',
            "sqlfilter > 0 AND $like",
            ['responsiblecontact' => '%,' . (int)$USER->id . ',%']
        );

        return $isresponsible ? (int)$USER->id : 0;
    }

    /**
     * Returns conditions depending on the conditions param.
     *
     * @param int $condparam conditions parameter
     *  0 ... all conditions (default)
     *  1 ... hardcoded conditions only
     *  2 ... customizable conditions only
     * @return array
     */
    public static function get_conditions(int $condparam = MOD_BOOKING_CONDPARAM_ALL): array {

        $classes = self::get_condition_classes();
        $conditions = [];

        // We just want filenames, as they are also the classnames.
        foreach ($classes as $classname => $path) {
            if (!class_exists($classname)) {
                continue;
            }
            if (method_exists($classname, 'instance')) {
                $instance = $classname::instance();
            } else {
                $instance = new $classname();
            }
            switch ($condparam) {
                case MOD_BOOKING_CONDPARAM_HARDCODED_ONLY:
                    if ($instance->is_json_compatible() === false) {
                        $conditions[] = $instance;
                    }
                    break;
                case MOD_BOOKING_CONDPARAM_JSON_ONLY:
                    if ($instance->is_json_compatible() === true) {
                        $conditions[] = $instance;
                    }
                    break;
                case MOD_BOOKING_CONDPARAM_MFORM_ONLY:
                    if ($instance->is_shown_in_mform()) {
                        $conditions[] = $instance;
                    }
                    break;
                case MOD_BOOKING_CONDPARAM_CANBEOVERRIDDEN:
                    if (isset($instance->overridable) && $instance->overridable === true) {
                        $conditions[] = $instance;
                    }
                    break;
                case MOD_BOOKING_CONDPARAM_ALL:
                default:
                    $conditions[] = $instance;
                    break;
            }
        }

        return $conditions;
    }

    /**
     * Gets the available conditions depending on settings.
     *
     * @param int $condparam
     *
     * @return array
     *
     */
    public static function get_available_conditions(int $condparam = MOD_BOOKING_CONDPARAM_ALL): array {
        $allconditions = self::get_conditions($condparam);
        self::exclude_conditions($allconditions);
        return $allconditions;
    }

    /**
     * Function to render instance of bo_condition.
     *
     * @param string $conditionname
     * @return null|object
     */
    private static function get_condition($conditionname) {
        $filename = 'mod_booking\\bo_availability\\conditions\\' . $conditionname . '.php';

        if (class_exists($filename)) {
            return new $filename();
        }
        return null;
    }

    /**
     * This function renders the prebooking page for the right condition.
     *
     * @param int $optionid
     * @param int $pagenumber
     * @param int $userid
     * @param string $skipcondition optional condition shortname to exclude (e.g. 'slotbooking')
     * @return array
     */
    public static function load_pre_booking_page(int $optionid, int $pagenumber, int $userid, string $skipcondition = '') {

        $results = self::get_condition_results($optionid, $userid);

        // Results have to be sorted the right way. At the moment, it depends on the id of the blocking condition.
        usort($results, function ($a, $b) {
            return $a['id'] < $b['id'] ? 1 : -1;
        });

        // Sorted List of blocking conditions which also provide a proper page.
        $conditions = self::return_sorted_conditions($results, $skipcondition);
        $condition = self::return_class_of_current_page($conditions, $pagenumber);

        // If the current condition doesn't have the "pre" key...
        // ... then we need to verify if we are already booked.
        // If not, we need to do it now.

        if (
            !isset($conditions[$pagenumber]['pre'])
            && !($conditions[$pagenumber]['id'] === MOD_BOOKING_BO_COND_BOOKITBUTTON)
        ) {
            // Every time we load a page which is not "pre", we need to check if we are booked.
            // First, determine if this is a booking option with a price.

            // Book this option.
            // Paid with credits, an option with a price is booked like one without a price
            // (bookit confirms and takes the credits), it does not go to the shopping cart.
            if (
                !self::has_price_set($results)
                || self::booked_on_waitinglist($results)
                || self::pays_with_credits($results)
            ) {
                // Check if we are already booked.
                $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
                $boinfo = new bo_info($settings);

                // Check option availability if user is not logged yet.
                [$id, $isavailable, $description] = $boinfo->is_available($settings->id, $userid, false);

                if (
                    !(
                        in_array($id, MOD_BOOKING_BO_COND_BOOKED_STATES, true)
                        || $id === MOD_BOOKING_BO_COND_ONWAITINGLIST
                    )
                ) {
                    $bookitdata = bookitbutton::get_book_intent_override_data_json();
                    $response = booking_bookit::bookit('option', $optionid, $userid, $bookitdata);
                    if ($response['status'] != 1) {
                        // We need to book twice, as confirmation might be in place.
                        $response = booking_bookit::bookit('option', $optionid, $userid, $bookitdata);
                    }
                }
            } else {
                if (class_exists('local_shopping_cart\shopping_cart')) {
                    shopping_cart::add_item_to_cart('mod_booking', 'option', $optionid, $userid);
                } else {
                    throw new moodle_exception('error:tousepriceinstallshoppingcart', 'mod_booking');
                }
            }
        }

        // We throw an exception if we didn't get a valid pagenumber.
        if (empty($condition)) {
            throw new moodle_exception('error:wrongpagenumberforprebookingpage', 'mod_booking');
        }

        $data = self::return_data_for_steps($conditions, $pagenumber, $optionid);

        $template = 'mod_booking/bookingpage/header';

        // We get the condition for the right page.
        if (method_exists($condition, 'instance')) {
            $condition = $condition::instance();
        } else {
            $condition = new $condition();
        }
        $object = $condition->render_page($optionid, $userid ?? 0);

        // Now we introduce the header at the first place.
        $object['template'] = $template . ',' . $object['template'];
        $dataarray = array_merge([$data], $object['data']);

        $template = 'mod_booking/bookingpage/footer';

        $footerdata = [
            'data' => [
                'optionid' => $optionid,
                'userid' => $userid,
                'shoppingcartisinstalled' => class_exists('local_shopping_cart\shopping_cart') ? true : false,
            ],
        ];

        // Depending on the circumstances, keys are added to the array.
        self::add_continue_button($footerdata, $conditions, $results, $pagenumber, count($conditions), $optionid, $userid);
        self::add_back_button($footerdata, $conditions, $results, $pagenumber, count($conditions), $optionid, $skipcondition);

        $object['template'] = $object['template'] . ',' .  $template;
        $dataarray = array_merge($dataarray, [$footerdata]);

        $object['json'] = json_encode($dataarray);

        // The condition renders the page we actually need.
        return $object;
    }

    /**
     * Helper function to render condition descriptions and prices
     * for booking options.
     *
     * @param string $description the description string
     * @param string $style any bootstrap style like 'success', 'danger' or 'warning'
     * @param int $optionid option id
     * @param bool $showprice true if price should be shown
     * @param ?stdClass $optionvalues object containing option data to render col_price
     * @param bool $shownotificationlist true for symbol to subscribe to notification list
     * @param ?stdClass $usertobuyfor user to buy for
     * @param bool $modalfordescription
     */
    public static function render_conditionmessage(
        string $description,
        string $style = 'warning',
        int $optionid = 0,
        bool $showprice = false,
        ?stdClass $optionvalues = null,
        bool $shownotificationlist = false,
        ?stdClass $usertobuyfor = null,
        bool $modalfordescription = false
    ) {

        global $PAGE;

        $renderedstring = '';
        /** @var \mod_booking\output\renderer $output */
        $output = $PAGE->get_renderer('mod_booking');
        if (!empty($optionid)) {
            $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
            $context = context_module::instance($settings->cmid);
        }

        // Show description.
        // If necessary in a modal.
        // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
        /* if (!empty($description)) {
            if ($modalfordescription) {
                $data = new prepagemodal($optionid, 'test', $description);
                $renderedstring = $output->render_prepagemodal($data);
            } else {
                $renderedstring = html_writer::div($description, "alert alert-$style text-center");
            }
        } */

        // Show price and add to cart button.
        if ($showprice && !empty($optionvalues) && $optionid && !empty($usertobuyfor)) {
            $data = new col_price($optionvalues, $settings, $usertobuyfor, $context);
            booking::convert_prices_to_number_format($data);
            $renderedstring .= $output->render_col_price($data);
        }

        // If notification list is turned on, we show the "notify-me" button.
        if ($shownotificationlist && $optionid && $usertobuyfor->id) {
            $bookinganswer = singleton_service::get_instance_of_booking_answers($settings);
            $bookinginformation = $bookinganswer->return_all_booking_information($usertobuyfor->id);
            $data = new button_notifyme(
                $usertobuyfor->id,
                $optionid,
                $bookinginformation['notbooked']['onnotifylist']
            );

            $renderedstring .= $output->render_notifyme_button($data);
        }

        return $renderedstring;
    }

    /**
     * This is the standard function to render the bookit button. Most bo conditions will use it, because a lot is similiar.
     * They can still alter the returned array.
     *
     * @param booking_option_settings $settings
     * @param int $userid
     * @param string $label
     * @param string $classes
     * @param bool $includeprice
     * @param bool $fullwidth
     * @param string $role
     * @param string $area
     * @param bool $nojs
     * @param string $dataaction
     * @param string $link
     * @param string $showicon
     * @param array $showdetaildots
     * @return array
     */
    public static function render_button(
        booking_option_settings $settings,
        int $userid,
        string $label,
        string $classes = 'alert alert-danger',
        bool $includeprice = false,
        bool $fullwidth = true,
        string $role = '',
        string $area = 'option',
        bool $nojs = true,
        string $dataaction = '', // Use 'noforward' to disable automatic forwarding.
        string $link = '',
        string $showicon = '',
        array $showdetaildots = []
    ) {

        global $USER;

        $user = singleton_service::get_instance_of_user($userid);

        if (empty($user)) {
            $user = null;
        }

        // Initialize extra classes.
        $extraclasses = '';

        // Needed for normal bookit button.
        if ($fullwidth) {
            // For view.php and default rendering.
            $extraclasses = 'w-100';
        }

        $data = [
            'itemid' => $settings->id,
            'area' => $area,
            'userid' => $userid ?? 0,
            'dataaction' => $dataaction,
            'nojs' => $nojs,
            'main' => [
                'label' => $label,
                'class' => "$classes $extraclasses text-center",
                'role' => $role,
                // Conditions that render something to click pass the role "button", the ones that
                // only show a message (fully booked, not available yet, ...) pass "alert" or
                // nothing. Only the former may become a real <button> in the template: making the
                // message states focusable buttons would announce them wrongly and add empty stops
                // to the tab order.
                'isbutton' => $role === 'button',
                'foruser' => self::get_for_user_button_string($userid),
            ],
            'showdetaildots' => empty($showdetaildots) ? false : $showdetaildots,
        ];

        if (!empty($showicon)) {
            $data['main']['showicon'] = $showicon;
        }

        if (!empty($link)) {
            $data['main']['link'] = $link;
            $data['main']['role'] = 'button';
        }

        // Only if the user can not book anyways, we want to show him the price he or she should see.
        $context = context_module::instance($settings->cmid);
        if (
            (!has_capability('mod/booking:bookforothers', $context)
            || get_config('booking', 'bookonlyondetailspage'))
            && $settings->useprice
        ) {
            $label = "";
            if (
                (!isloggedin()
                || isguestuser())
                && !empty($priceitems = self::return_sorted_priceitems($settings->id))
                && get_config('booking', 'showpriceifnotloggedin')
            ) {
                foreach ($priceitems as $priceitem) {
                    if (!empty($label)) {
                        $label .= " / ";
                    }
                    $label .= format_float((float)$priceitem['price'] ?? 0.0, 2);
                }
                $currstring = isset($priceitem["currency"]) ? " " .  $priceitem["currency"] : '';
                $label .= $currstring;
            } else if ($includeprice) {
                $label = price::get_display_label(price::get_price('option', $settings->id, $user));
            }

            if (!empty($label)) {
                $data['sub'] = [
                    'label' => $label,
                    'class' => ' text-center ',
                    'role' => '',
                ];
            }
        }

        // Needed for bookit_price button.
        if ($fullwidth) {
            // For view.php and default rendering.
            $data['fullwidth'] = true;
        }

        if ($includeprice && $settings->useprice) {
            if ($price = price::get_price('option', $settings->id, $user)) {
                $data['price'] = [
                    'price' => format_float($price['price'], 2),
                    'currency' => $price['currency'] ?? '',
                ];
            }
        }

        // If user is on notification list, we need to show unsubscribe toggle bell.
        $bookinganswer = singleton_service::get_instance_of_booking_answers($settings);
        $bookinginformation = $bookinganswer->return_all_booking_information($userid);
        if (
            isset($bookinginformation['notbooked']) && ($bookinginformation['notbooked']['onnotifylist']) ||
            (isset($bookinginformation['iambooked']) && $bookinginformation['iambooked']['onnotifylist'])
        ) {
            $data['onlist'] = true;
        }

        // The reason for this structure is that we can have a number of comma separated templates.
        // And corresponding data objects in an array. This will be interpreted in JS.
        $returnarray = [
            'mod_booking/bookit_button', // The template.
            $data, // The corresponding data object.
        ];
        return $returnarray;
    }

    /**
     * Return priceitems.
     *
     * @param mixed $itemid
     * @param int $userid
     *
     * @return array
     *
     */
    private static function return_sorted_priceitems($itemid, $userid = 0): array {
        $priceitems = price::get_prices_from_cache_or_db('option', $itemid, $userid);
        $sortedpriceitems = [];
        foreach ($priceitems as $priceitem) {
            $pricecategory = price::get_active_pricecategory_from_cache_or_db($priceitem->pricecategoryidentifier);
            if (!$pricecategory) {
                continue;
            }
            $priceitemarray = (array)$priceitem;

            if (!empty($pricecategory)) {
                $priceitemarray['pricecategoryname'] = $pricecategory->name;
                // Actually not yet sorted.
                $sortedpriceitems[$pricecategory->pricecatsortorder] = $priceitemarray;
            } else if (isset($priceitemarray['price'])) {
                $sortedpriceitems[] = $priceitemarray;
            }
        }

        // Now we sort the array according to the sort order defined in price categories.
        ksort($sortedpriceitems);
        // The mustache template cannot handle keys, so we remove them now.
        $sortedpriceitems = array_values($sortedpriceitems);
        return $sortedpriceitems;
    }

    /**
     * Build the href for a login button so that logging in leads back to the clicked option.
     *
     * Used by every condition that renders a login button, so that logging in leads back to the
     * option the user actually clicked instead of the page they started on.
     *
     * When a return feature is enabled the button points at the option's optionview.php with
     * forcelogin=1: a click by a logged-out user or a guest makes optionview call
     * {@see self::force_real_login()}, which stores the return target in $SESSION->wantsurl and
     * sends the user to the login page; after login the user returns there. The session must NOT be
     * written here: this runs while rendering, and on a list/shortcode page every rendered card
     * would overwrite $SESSION->wantsurl, so a plain login would jump to whichever option rendered
     * last. (A wantsurl GET parameter on /login/index.php does not work either - core only reads
     * that parameter under BEHAT_SITE_RUNNING.) With neither feature enabled there is no return
     * target, so the button points straight at the login page.
     *
     * @param booking_option_settings $settings
     *
     * @return string the url the login button should link to
     *
     */
    public static function set_login_returnurl(booking_option_settings $settings): string {
        $returnurl = null;
        if (get_config('booking', 'showbookingdetailstoall')) {
            $returnurl = new moodle_url(
                '/mod/booking/optionview.php',
                [
                    'optionid' => $settings->id,
                    'cmid' => $settings->cmid,
                    'forcelogin' => 1,
                ]
            );
        }

        if (get_config('booking', 'redirectonlogintocourse') && !empty($settings->courseid)) {
            $returnurl = new moodle_url(
                '/mod/booking/optionview.php',
                [
                    'optionid' => $settings->id,
                    'cmid' => $settings->cmid,
                    'redirecttocourse' => 1,
                    'forcelogin' => 1,
                ]
            );
        }

        if (!empty($returnurl)) {
            return $returnurl->out(false);
        }

        return (new moodle_url('/login/index.php'))->out(false);
    }

    /**
     * Whether the current user still has to log in with a real account.
     *
     * A guest counts as logged in for Moodle (isloggedin() is true), but a guest can not book.
     * So "logged in" is not enough here: logged-out visitors AND guests need the login page.
     *
     * @return bool true for logged-out visitors and for guests
     */
    public static function needs_real_login(): bool {
        return !isloggedin() || isguestuser();
    }

    /**
     * Send logged-out visitors and guests to the login page and bring them back afterwards.
     *
     * This replaces require_login() wherever a real account is needed. require_login() only
     * guarantees "some session": with $CFG->autologinguests it silently logs a visitor in as
     * guest and returns, and a user who already is a guest passes it right away - in both cases
     * no login page is shown. Users with a real account pass this function without any effect.
     *
     * The return target is stored in $SESSION->wantsurl, which login/index.php follows after a
     * successful login. Call this only as the reaction to a request of the user (a click), never
     * while rendering: see {@see self::set_login_returnurl()}.
     *
     * @param moodle_url|null $returnurl where to go after login, defaults to the current page
     * @return void
     */
    public static function force_real_login(?moodle_url $returnurl = null): void {
        global $SESSION;

        if (!self::needs_real_login()) {
            return;
        }

        $SESSION->wantsurl = $returnurl ? $returnurl->out(false) : qualified_me();
        redirect(get_login_url());
    }

    /**
     * If billboard is activated, we want to overwrite the warning messages with the billboard text.
     *
     *
     * @param bo_condition $condition
     * @param booking_option_settings $settings
     *
     * @return string
     *
     */
    public static function apply_billboard(bo_condition $condition, booking_option_settings $settings): string {
        if (empty(get_config('booking', 'conditionsoverwritingbillboard'))) {
            return '';
        }

        // Fetch settings of instance to see if alert needs to be overwritten.
        $instance = singleton_service::get_instance_of_booking_by_bookingid($settings->bookingid);
        if (empty($instance->settings->json)) {
            return '';
        }
        $jsondata = json_decode($instance->settings->json);
        if (empty($jsondata->billboardtext) || empty($jsondata->overwriteblockingwarnings)) {
            return '';
        }
        global $PAGE;
        booking_context_helper::fix_booking_page_context($PAGE, $settings->cmid);
        return format_text($jsondata->billboardtext);
    }

    /**
     * To sort the prepages, depending on blocking conditions array.
     * This is also used to determine the total number of pages displayed.
     * Just count the pages returned.
     * If there are just booking & confirmation pages, we supress them.
     *
     * @param array $results
     * @param string $skipcondition optional condition shortname to exclude (e.g. 'slotbooking')
     * @return array
     */
    public static function return_sorted_conditions(array $results, string $skipcondition = '') {

        // Make sure the keys are set.
        $prepages = [];
        $prepages['pre'] = [];
        $prepages['post'] = [];
        $prepages['book'] = null;

        $showbutton = true;
        $confirmation = null;
        $showcheckout = false;
        $askforconfirmation = false;
        // Results are sorted by id (high first), so book with credits comes before the price.
        $bookwithcredits = false;

        // First, sort all the pages according to this system:
        // Depending on the MOD_BOOKING_BO_PREPAGE_x constant, we order them pre or post the real booking button.
        foreach ($results as $result) {
            if ($result['id'] === MOD_BOOKING_BO_COND_ASKFORCONFIRMATION) {
                $askforconfirmation = true;
            }

            if ($result['id'] === MOD_BOOKING_BO_COND_BOOKWITHCREDITS) {
                $bookwithcredits = true;
            }

            if (
                $result['id'] === MOD_BOOKING_BO_COND_PRICEISSET &&
                class_exists('local_shopping_cart\shopping_cart')
            ) {
                // Paid with credits, there is no checkout.
                if (!$askforconfirmation && !$bookwithcredits) {
                    $showcheckout = true;
                }
            }

            // One no button condition determines this for all.
            if ($result['button'] === MOD_BOOKING_BO_BUTTON_NOBUTTON) {
                $showbutton = false;
            }

            // Skip a condition whose shortname matches $skipcondition (case-insensitive).
            if (!empty($skipcondition)) {
                $classparts = explode('\\', $result['classname']);
                $conditionshortname = array_pop($classparts);
                if (strcasecmp($conditionshortname, $skipcondition) === 0) {
                    continue;
                }
            }

            $newclass = [
                'id' => $result['id'],
                'classname' => $result['classname'],
            ];

            if ($result['id'] === MOD_BOOKING_BO_COND_CONFIRMATION) {
                $confirmation = $newclass;
                /* We use 'showcheckout' to differentiate between "Booking complete"
                and "Proceed to checkout" confirmation. */
                $confirmation['showcheckout'] = $showcheckout;
                continue;
            }

            switch ($result['insertpage']) {
                case MOD_BOOKING_BO_PREPAGE_BOOK:
                    $prepages['book'] = $newclass;
                    break;
                case MOD_BOOKING_BO_PREPAGE_PREBOOK:
                    $newclass['pre'] = true;
                    $prepages['pre'][] = $newclass;
                    break;
                case MOD_BOOKING_BO_PREPAGE_POSTBOOK:
                    $prepages['post'][] = $newclass;
                    break;
            }
        }

        if ($confirmation) {
            $prepages['post'][] = $confirmation;
        }

        // We assemble the array in the right order.

        $conditionsarray = $prepages['pre'];
        // We might not have a book condition.
        // Here, we added the prepages['book'] condition...
        // .., to have another confirmation of the booking in the prepage.

        $conditionsarray = array_merge($conditionsarray, $prepages['post']);

        // When there are no pre or post pages, we don't want show the booking page.

        // We can in the future include a setting which will allow for always showing booking modal.
        // But right now, we will always suppress the Booking modal, when there is only one page.
        // This single page has to be necessarily the confirmation page.
        $total = count($prepages['pre']) + count($prepages['post']);
        if ($total < 2) {
            // Exception: when an inline condition was already completed ($skipcondition is set),
            // we must show whatever pages remain – even if it's just one (e.g. the confirmation).
            if (empty($skipcondition) || $total < 1) {
                return [];
            }
            // With skipcondition and exactly 1 remaining page: return as-is.
            // The booking action is triggered by load_pre_booking_page, not by a separate book step.
        } else if (empty($prepages['pre'])) {
            array_unshift($conditionsarray, $prepages['book']);
        }
        return $conditionsarray;
    }

    /**
     * This returns the data of the
     *
     * @param array $conditionsarray
     * @param int $pagenumber
     * @param int $optionid booking option (slot options name the policy step "Review booking")
     * @return array
     */
    private static function return_data_for_steps(array $conditionsarray, int $pagenumber, int $optionid = 0): array {

        $data['tabs'] = [];
        $data['hidetabs'] = false;

        // The self-service move is not a booking wizard. slotmove::hard_block() stops the booking
        // flow for good, and the move commits through its own webservice and then closes the dialog
        // (see amd/src/condition/slotUpdate.js), so every step the header would list after it is
        // unreachable by design. Advertising "Booking complete" as step 2 only makes the dialog
        // look broken - the user waits for a page that never comes. The move page keeps its own
        // heading, so nothing is lost by dropping the stepper here.
        $firstclass = (string)($conditionsarray[0]['classname'] ?? '');
        if (substr($firstclass, -strlen('\\slotmove')) === '\\slotmove') {
            $data['hidetabs'] = true;
            return ['data' => $data];
        }

        foreach ($conditionsarray as $key => $value) {
            if (isset($value['showcheckout']) && $value['showcheckout'] == true) {
                $name = 'checkout'; // So we'll get the string 'page:checkout'.
            } else {
                // In all other cases, we want to get the string of 'page:conditionname', e.g. 'page:confirmation'.
                $array = explode('\\', $value['classname']);
                $name = array_pop($array);
                // Slot options review the booking in the policy step ("Review booking").
                if ($name === 'bookingpolicy' && slot_review::is_slot_option($optionid)) {
                    $name = 'bookingreview';
                }
            }
            $data['tabs'][] = [
                'name' => get_string('page:' . $name, 'mod_booking'),
                'active' => $key <= $pagenumber ? true : false,
            ];
        };

        return [
            'data' => $data,
        ];
    }

    /**
     * Creates a correctly sorted array for all the pages...
     * ... and returns the classname as string of current page.
     *
     * @param array $conditionsarray
     * @param int $pagenumber
     * @return string
     */
    private static function return_class_of_current_page(array $conditionsarray, int $pagenumber) {

        // Now that we have the right order, we need to return the corresponding classname.
        return $conditionsarray[$pagenumber]['classname'];
    }

    /**
     * Go through conditions classes to see if somewhere a price is set.
     *
     * @param array $results
     * @return bool
     */
    private static function has_price_set(array $results): bool {
        foreach ($results as $result) {
            if ($result['classname'] == 'mod_booking\bo_availability\conditions\priceisset') {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the user pays this option with credits.
     *
     * The condition bookwithcredits only blocks when the option is paid with credits: with a price,
     * only when the user has enough credits (otherwise the price is paid).
     *
     * @param array $results
     * @return bool
     */
    private static function pays_with_credits(array $results): bool {
        foreach ($results as $result) {
            if ($result['classname'] == 'mod_booking\bo_availability\conditions\bookwithcredits') {
                return true;
            }
        }
        return false;
    }

    /**
     * Go through conditions classes to see if somewhere we are on waitinglist.
     *
     * @param array $results
     * @return bool
     */
    private static function booked_on_waitinglist(array $results): bool {
        foreach ($results as $result) {
            if ($result['classname'] == 'mod_booking\bo_availability\conditions\askforconfirmation') {
                return true;
            }
        }
        return false;
    }

    /**
     * Logic of the continue button in the prepage modal.
     *
     * @param array $footerdata
     * @param array $conditions
     * @param array $results
     * @param int $pagenumber
     * @param int $totalpages
     * @param int $optionid
     * @param int $userid
     * @return void
     */
    private static function add_continue_button(
        array &$footerdata,
        array $conditions,
        array $results,
        int $pagenumber,
        int $totalpages,
        int $optionid,
        int $userid
    ) {

        global $USER;

        // Standardvalues.

        $continuebutton = true;
        $continueaction = 'continuepost';
        $continuelabel = get_string('continue');
        $continuelink = '#';

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        // We are inside a webservice here, so we do not know which view is rendered on the client.
        // This only decides which action name we put into the markup - prepageFooter.js always
        // closes the container the button actually lives in (modal or inline collapse).
        $turnoffmodals = booking_bookit::use_inline_prepages($settings);

        if ($conditions[$pagenumber]['id'] === MOD_BOOKING_BO_COND_CONFIRMATION) {
            // We need to decide if we want to show on the last page a "go to checkout" button.
            if (self::has_price_set($results)) {
                $results = self::get_condition_results($optionid, $userid);
                $lastresultid = array_pop($results)['id'];
                switch ($lastresultid) {
                    case MOD_BOOKING_BO_COND_ALREADYRESERVED:
                        // If we are not on the cashier site, do this.
                        if ($userid == $USER->id) {
                            $url = new moodle_url('/local/shopping_cart/checkout.php');
                            $continueaction = 'checkout';
                            $continuelabel = get_string('checkout', 'local_shopping_cart');
                            $continuelink = $url->out();
                            $continuebutton = true;
                        } else {
                            $continueaction = empty($turnoffmodals) ? 'closemodal' : 'closeinline';
                            $continuelabel = get_string('close', 'mod_booking');
                            $continuelink = "#checkout";
                            $continuebutton = true;
                        }

                        break;
                    default:
                        $continuebutton = true;
                        $continueaction = empty($turnoffmodals) ? 'closemodal' : 'closeinline';
                        $continuelabel = get_string('close', 'mod_booking');
                        break;
                }
            } else {
                $continuebutton = true;
                $continueaction = empty($turnoffmodals) ? 'closemodal' : 'closeinline';
                $continuelabel = get_string('close', 'mod_booking');
            }
        }

        // Slot options: the calendar page books ("Book"), the review page commits ("Confirm booking").
        if (slot_review::is_slot_option($optionid)) {
            if ($conditions[$pagenumber]['id'] === MOD_BOOKING_BO_COND_SLOTBOOKING) {
                $continuelabel = get_string('slot_book_button', 'mod_booking');
            } else if ($conditions[$pagenumber]['id'] === MOD_BOOKING_BO_COND_BOOKINGPOLICY) {
                $continuelabel = get_string('slot_review_confirm', 'mod_booking');
            }
        }

        if ($conditions[$pagenumber]['id'] === MOD_BOOKING_BO_COND_SLOTMOVE) {
            // Self-service slot rebooking has no "continue": the move is committed by the
            // submit button inside the move prepage (move_slot webservice), which then closes
            // the prepage. So no footer continue button is rendered at all.
            $continuebutton = false;
        }

        $footerdata['data']['continuebutton'] = $continuebutton; // Show button at all.
        $footerdata['data']['continueaction'] = $continueaction; // Which action should be taken?
        $footerdata['data']['continuelabel'] = $continuelabel; // The visible label.
        $footerdata['data']['continuelink'] = $continuelink; // A hard link.
    }

    /**
     * Logic of the back button in the prepage modal.
     *
     * @param array $footerdata
     * @param array $conditions
     * @param array $results
     * @param int $pagenumber
     * @param int $totalpages
     * @param int $optionid
     * @param string $skipcondition condition shown inline before these pages (e.g. 'slotbooking')
     * @return void
     */
    private static function add_back_button(
        array &$footerdata,
        array $conditions,
        array $results,
        int $pagenumber,
        int $totalpages,
        int $optionid = 0,
        string $skipcondition = ''
    ) {

        // Standardvalues.
        $backbutton = true;
        $backaction = 'back';
        $backlabel = get_string('back');

        if (
            $pagenumber == 0 // If we are on the first page.
            || $conditions[$pagenumber]['id'] === MOD_BOOKING_BO_COND_CONFIRMATION // If we are on the confirmation page.
        ) {
            $backbutton = false;
        }

        // The slot calendar is shown inline and these pages open after "Book": the first of them
        // ("Review booking") gets "Cancel", which closes them and leaves the choice in the calendar.
        if (
            $pagenumber == 0
            && $skipcondition !== ''
            && $conditions[$pagenumber]['id'] !== MOD_BOOKING_BO_COND_CONFIRMATION
            && slot_review::is_slot_option($optionid)
        ) {
            $backbutton = true;
            $backaction = 'closemodal';
            $backlabel = get_string('cancel');
            $footerdata['data']['backsecondary'] = true;
        }

        $footerdata['data']['backbutton'] = $backbutton; // Show button at all.
        $footerdata['data']['backaction'] = $backaction; // Which action should be taken?
        $footerdata['data']['backlabel'] = $backlabel; // The visible label.
    }

    /**
     * Returns part of an SQL query to extract a JSON key from a column based on the DB Family.
     *
     * @param string $dbcolumn The name of the column containing JSON data.
     * @param string $jsonkey The key to extract from the JSON object.
     * @param int $index
     *
     * @return string SQL snippet for extracting the JSON key.
     */
    public static function check_for_sqljson_key_in_array(string $dbcolumn, string $jsonkey, int $index = 0): string {
        global $DB;

        $databasetype = $DB->get_dbfamily();

        switch ($databasetype) {
            case 'postgres':
                // PostgreSQL: Extract key from JSON array element at specified index.
                return "(CAST($dbcolumn AS JSONB)->$index->>'" . addslashes($jsonkey) . "')";
            case 'mysql':
                // MySQL: Extract key from JSON array element at specified index.
                return "JSON_UNQUOTE(JSON_EXTRACT($dbcolumn, '$[$index]." . addslashes($jsonkey) . "'))";
            default:
                throw new \moodle_exception('Unsupported database type for JSON key extraction.');
        }
    }

    /**
     * Returns part of an SQL query to extract a JSON key from a column based on the DB Family.
     *
     * @param string $dbcolumn
     * @param string $jsonkey
     * @param string $type
     *
     * @return string
     *
     */
    public static function check_for_sqljson_key_in_object(string $dbcolumn, string $jsonkey, string $type = 'text'): string {
        global $DB;

        $databasetype = $DB->get_dbfamily();

        switch ($databasetype) {
            case 'postgres':
                // PostgreSQL: Extract key from JSON object and cast to the desired type.
                // Ensure that $type maps to valid PostgreSQL types like 'text', 'integer', etc.
                return "($dbcolumn::jsonb ->> '" . addslashes($jsonkey) . "')::" . $type;

            case 'mysql':
                // MySQL: Extract key from JSON object and cast to the desired type.
                // Handle numeric or string-based types accordingly.
                if (in_array(strtolower($type), ['int', 'integer', 'bigint', 'float', 'double', 'decimal'], true)) {
                    return "CAST(JSON_EXTRACT($dbcolumn, '$." . addslashes($jsonkey) . "') AS UNSIGNED)";
                } else {
                    return "CAST(JSON_EXTRACT($dbcolumn, '$." . addslashes($jsonkey) . "') AS CHAR)";
                }

            default:
                throw new moodle_exception('Unsupported database type for JSON key extraction.');
        }
    }

    /**
     * This function adds error keys for form validation.
     * @param array $data
     * @param array $files
     * @param array $errors
     * @return array
     */
    public static function validation(array $data, array $files, array &$errors) {
        $optionid = $data['id'] ?? 0;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $existingconditions = [];
        if (!empty($settings->availability)) {
            $existingconditions = json_decode($settings->availability);
            foreach ($existingconditions as $existingcondition) {
                $classname = $existingcondition->class;
                if (method_exists($classname, 'instance')) {
                    $class = $classname::instance();
                } else {
                    $class = new $classname();
                }
                if (method_exists($class, 'validation')) {
                    $class->validation($data, $files, $errors);
                };
            }
        }

        return $errors;
    }

    /**
     * This function creates a string containing the user's full name,
     * which is used to add a label to the button.
     *
     * It returns an empty string when the given user is the same as the logged-in user.
     *
     * @param int|string|null $userid
     * @return string
     */
    public static function get_for_user_button_string(int|string|null $userid): string {
        global $USER;
        // Normalise once: null, '', '0' and non-numeric strings all become 0. From here on only
        // the integer is used, because singleton_service::get_instance_of_user(0) returns the
        // current user and would put the own name on the button.
        $userid = (int)$userid;
        // No userid means "the current user", so no "for user" label is needed.
        if ($userid === 0 || $userid === (int)$USER->id) {
            return '';
        }
        // Display the name of the user if buying is for another user.
        $foruser = '';
        $user = singleton_service::get_instance_of_user($userid);
        if (!empty($user)) {
            $fullname = fullname($user);
            $foruser = "{$fullname} (ID:$user->id)";
        }

        return $foruser;
    }
    /**
     * Fetches all skippable conditions for settings page.
     *
     * @return array
     *
     */
    public static function get_skippable_conditions() {
        $conditions = [];
        $classes = self::get_condition_classes();
        foreach ($classes as $classname => $path) {
            if (method_exists($classname, 'instance')) {
                $instance = $classname::instance();
            } else {
                $instance = new $classname();
            }
            if ($instance->is_skippable()) {
                $conditions[$instance->get_id()] = $instance->get_name();
            }
        }
        return $conditions;
    }
    /**
     * Fetches all condition classes for settings page.
     *
     * @return array
     *
     */
    private static function get_condition_classes() {
        $classes = core_component::get_component_classes_in_namespace(
            'mod_booking',
            'bo_availability\\conditions'
        );
        return $classes;
    }

    /**
     * Helperfunction to exclude conditions which are set as excluded in the config from the array of conditions.
     *
     * @param array $conditions
     *
     * @return void
     *
     */
    private static function exclude_conditions(array &$conditions) {
        $statehelper = new condition_state_helper();
        // This is where the conditions are actually skipped (excluded).
        foreach ($conditions as $key => $condition) {
            if ($statehelper->should_skip_condition($condition->id, self::$isenrollinkcontext)) {
                unset($conditions[$key]);
            }
        }
    }

    /**
     * Destroy all singletons.
     *
     * @return void
     *
     */
    public static function destroy_singletons() {
        self::$isenrollinkcontext = false;
        $conditions = self::get_condition_classes();
        foreach ($conditions as $classname => $path) {
            if (method_exists($classname, 'destroy_instance')) {
                $classname::destroy_instance();
            }
        };
    }
}
