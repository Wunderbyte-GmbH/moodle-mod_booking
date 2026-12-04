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
 * Module booking data generator
 *
 * @package mod_booking
 * @category test
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\lock\lock;
use local_shopping_cart\local\vatnrchecker;
use mod_booking\bo_availability\conditions\booking_time;
use mod_booking\booking;
use mod_booking\booking_rules\booking_rules;
use mod_booking\booking_rules\rules_info;
use mod_booking\output\view;
use mod_booking\price;
use mod_booking\table\bookingoptions_wbtable;
use mod_booking\booking_option;
use mod_booking\booking_campaigns\campaigns_info;
use mod_booking\singleton_service;
use mod_booking\semester;
use mod_booking\bo_availability\bo_info;
use mod_booking\price as Mod_bookingPrice;
use local_shopping_cart\shopping_cart;
use local_shopping_cart\local\cartstore;
use mod_booking\bo_actions\actions_info;
use mod_booking\bo_availability\conditions\allowedtobookininstance;
use mod_booking\bo_availability\conditions\customform;
use mod_booking\bo_availability\conditions\enrolledincohorts;
use mod_booking\bo_availability\conditions\enrolledincourse;
use mod_booking\bo_availability\conditions\hascompetency;
use mod_booking\bo_availability\conditions\maxoptionsfromcategory;
use mod_booking\bo_availability\conditions\nooverlapping;
use mod_booking\bo_availability\conditions\nooverlappingproxy;
use mod_booking\bo_availability\conditions\previouslybooked;
use mod_booking\bo_availability\conditions\selectusers;
use mod_booking\bo_availability\conditions\userprofilefield_1_default;
use mod_booking\bo_availability\conditions\userprofilefield_2_custom;
use mod_booking\customfield\booking_handler;
use mod_booking\local\certificate_conditions\certificate_conditions;
use mod_booking\local\competencies\competencies_handler;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\slotbooking\slot_rules;
use mod_booking\settings\optionformconfig\optionformconfig_info;
use mod_booking\enrollink;
use tool_mocktesttime\time_mock;

defined('MOODLE_INTERNAL') || die();

global $CFG;

/**
 * Class to handle module booking data generator
 *
 * @package mod_booking
 * @category test
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author 2023 Andrii Semenets
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_booking_generator extends testing_module_generator {
    /**
     *
     * @var int keep track of how many booking options have been created.
     */
    protected $bookingoptions = 0;

    /**
     * To be called from data reset code only, do not use in tests.
     *
     * @return void
     */
    public function reset() {
        $this->bookingoptions = 0;

        // Keep test runs symmetric: clear backing caches and static acceleration
        // when the generator is reset, not only during teardown.
        cache_helper::purge_all();
        // Persons loaded for the column "Additional persons" (ids are reused after the reset).
        \mod_booking\subbookings\additional_persons::reset_cache();
        parent::reset();
    }

    /**
     * Teardown function to make sure no singletons are left.
     *
     * @return void
     *
     */
    public function teardown() {
        // Booking.
        cache_helper::purge_all();
        singleton_service::destroy_instance();
        singleton_service::reset_campaigns();
        enrollink::destroy_instances();
        optionformconfig_info::destroy_singletons();
        Mod_bookingPrice::destroy_singletons();
        rules_info::destroy_singletons();
        bo_info::destroy_singletons();
        allowedtobookininstance::reset_instance();
        customform::reset_instance();
        enrolledincohorts::reset_instance();
        enrolledincourse::reset_instance();
        hascompetency::reset_instance();
        maxoptionsfromcategory::reset_instance();
        nooverlapping::reset_instance();
        nooverlappingproxy::reset_instance();
        previouslybooked::reset_instance();
        selectusers::reset_instance();
        userprofilefield_1_default::reset_instance();
        userprofilefield_2_custom::reset_instance();
        booking_rules::$rules = [];
        price::destroy_singletons();
        booking_time::destroy_instances();
        // Slotbooking static caches.
        slot_availability::reset_caches();
        slot_rules::reset_caches();
        // Other static caches.
        booking_handler::reset_caches();
        competencies_handler::reset_caches();
        certificate_conditions::reset_caches();
        booking_time::destroy_instances();
        // Shopping cart.
        cartstore::reset();
        // Time mock.
        time_mock::reset_mock_time();
        // Clean up globals after each test.
        $_GET = [];
        $_POST = [];
    }

    /**
     * Create booking instance
     *
     * @param mixed|null $record
     * @param array|null $options
     *
     * @return stdClass
     *
     */
    public function create_instance($record = null, ?array $options = null) {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/booking/lib.php');

        $record = (object) (array) $record;

        $defaultsettings = [
            'assessed' => 0,
            'showviews' => 'showall,showactive,mybooking,myoptions,optionsiamresponsiblefor,myinstitution',
            'whichview' => 'showall',
            // No optionsfields on purpose: booking_add_instance() falls back to
            // MOD_BOOKING_BOOKINGOPTION_DEFAULTFIELDS, which is the column set the
            // behat features expect (responsiblecontact, coursestarttime, ...).
            'reportfields' => 'optionid,booking,institution,location,coursestarttime,city,department,' .
                'courseendtime,numrec,userid,username,firstname,lastname,email,completed,waitinglist,' .
                'status,groups,notes,idnumber',
            // No institution here: the column was line wrapped out of this list for as long as
            // the behat features exist, and several of them assert positional column ids
            // (#mod_booking_all_users_sort_new_r0_cN). Adding it back shifts every id behind it.
            'responsesfields' => 'completed,status,rating,numrec,fullname,timecreated,' .
                'waitinglist,city,department,notes',
            'sendmail' => 1,

        ];

        foreach ($defaultsettings as $name => $value) {
            if (!isset($record->{$name})) {
                $record->{$name} = $value;
            }
        }

        // Process instance's maxoptionsfromcategoryvalue.
        if (!empty($record->maxoptionsfromcategoryvalue)) {
            $record->maxoptionsfromcategoryvalue = explode(',', $record->maxoptionsfromcategoryvalue);
        }

        if (empty($record->disablebooking)) {
            // This will store the correct JSON to $optionvalues->json.
            booking::remove_key_from_json($record, "disablebooking");
        } else {
            booking::add_data_to_json($record, "disablebooking", 1);
        }

        // To set default semester is mandatory.
        $semesterid = semester::get_semester_with_highest_id();
        if (!empty($record->semester)) {
            if (!$semesterid = $DB->get_field('booking_semesters', 'id', ['identifier' => $record->semester])) {
                throw new Exception('The specified booking semester with name "' . $record->semester . '" does not exist');
            }
        }
        $record->semesterid = $semesterid;

        // Process instance's bookingimagescustomfield.
        if (!empty($record->bookingimagescustomfield)) {
            if (!is_numeric($record->bookingimagescustomfield)) {
                $record->bookingimagescustomfield = $this->get_customfield_id($record->bookingimagescustomfield);
            }
        }

        return parent::create_instance($record, $options);
    }

    /**
     * Returns the mapping between human friendly names and data generator methods.
     *
     * @param array $data
     * @return void
     */
    public function create_bookingimage(array $data): void {
        global $CFG;

        $bookingid = $data['bookingid'];
        $filepath = $data['filepath'];
        $filename = $data['filename'];

        $fullfilepath = rtrim("{$CFG->dirroot}/" . ltrim($filepath, '/'), '/');
        if (!file_exists($fullfilepath)) {
            throw new coding_exception("File '{$fullfilepath}' does not exist");
        }

        $cm = get_coursemodule_from_instance('booking', $bookingid, 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        $fs = get_file_storage();
        $storedfilepath = trim($filepath, '/');
        $storedfilepath = $storedfilepath === '' ? '/' : "/{$storedfilepath}/";

        $filerecord = [
            'contextid' => $context->id,
            'component' => 'mod_booking',
            'filearea' => 'bookingimages',
            'itemid' => $bookingid,
            'filepath' => '/',
            'filename' => basename($fullfilepath),
            'source' => basename($fullfilepath),
        ];

        $fs->create_file_from_pathname($filerecord, $fullfilepath);
    }

    /**
     * Function to create a dummy option.
     *
     * @param ?array|stdClass $record
     * @return stdClass the booking option object
     */
    public function create_option($record = null) {
        global $DB;

        $record = (array) $record;

        if (!isset($record['bookingid'])) {
            throw new coding_exception(
                'bookingid must be present in mod_booking_generator::create_option() $record'
            );
        }

        if (!isset($record['text'])) {
            throw new coding_exception(
                'text must be present in mod_booking_generator::create_option() $record'
            );
        }

        $booking = singleton_service::get_instance_of_booking_by_bookingid($record['bookingid']);

        // Increment the forum subscription count.
        $this->bookingoptions++;

        $record = (object) $record;

        // A seed carrying an indexed date row (coursestarttime_<n>) without the matching
        // optiondateid_<n> would silently persist NO date at all: dates::
        // get_list_of_submitted_dates() only parses indexed rows keyed by optiondateid_.
        // Inject the missing marker (0 = new date) so test seeds always mean what they say.
        foreach (preg_grep('/^coursestarttime_\d+$/', array_keys((array) $record)) as $key) {
            $idkey = 'optiondateid_' . substr($key, strlen('coursestarttime_'));
            if (!property_exists($record, $idkey)) {
                $record->{$idkey} = 0;
            }
        }

        // Finalizing object with required properties.
        $record->id = $record->id ?? 0;
        $record->optionid = $record->optionid ?? 0;
        $record->cmid = $booking->cmid;
        $record->identifier = $record->identifier ?? booking_option::create_truly_unique_option_identifier();

        $context = context_module::instance($record->cmid);

        $record->addtocalendar = !empty($record->addtocalendar) ? $record->addtocalendar : 0;
        $record->maxanswers = !empty($record->maxanswers) ? $record->maxanswers : 0;

        if (!empty($record->useprice)) {
            // We must force importing to get price defaults being set properly.
            $record->importing = 1;
        }

        // Process option teachers.
        if (!empty($record->teachersforoption)) {
            $teacherarr = explode(',', $record->teachersforoption);
            $record->teachersforoption = [];
            foreach ($teacherarr as $teacher) {
                $userid = $this->get_user(trim($teacher));
                if (!empty($record->importing)) {
                    $record->teachersforoption[] = core_user::get_user($userid, 'email', MUST_EXIST)->email;
                } else {
                    $record->teachersforoption[] = $userid;
                }
            }
            // Special treatment for importing: represent teachers as emails.
            if (!empty($record->importing)) {
                $record->teacheremail = implode(',', $record->teachersforoption);
                $record->teachersforoption = [];
            }
        } else {
            $record->teachersforoption = [];
        }

        // Override conditions of availability conditions are multi-selects (arrays of condition ids);
        // a seed passes them as a comma separated list of ids.
        foreach (preg_grep('/^bo_cond_.*_overridecondition$/', array_keys((array) $record)) as $key) {
            if (is_string($record->{$key})) {
                $record->{$key} = array_map('intval', array_filter(array_map('trim', explode(',', $record->{$key}))));
            }
        }

        // Process option responsible contact persons.
        if (!empty($record->responsiblecontact)) {
            $rcparr = explode(',', $record->responsiblecontact);
            $record->responsiblecontact = [];
            foreach ($rcparr as $rcp) {
                $record->responsiblecontact[] = $this->get_user(trim($rcp));
            }
        } else {
            $record->responsiblecontact = [];
        }

        // Process semesterID.
        if (!empty($record->semesterid)) {
            // Force $bookingsettings->semesterid by given $record->semesterid.
            $DB->set_field('booking', 'semesterid', $record->semesterid, ['id' => $record->bookingid]);
        }

        // Create / save booking option(s).
        $record->id = booking_option::update($record, $context);

        // Add teachers for option dates if given.
        if ($teachersforoptiondates = preg_grep('/^teachersforoptiondate_/', array_keys((array)$record))) {
            $settings = singleton_service::get_instance_of_booking_option_settings($record->id);
            $newteacherrecord = new stdClass();
            foreach ($teachersforoptiondates as $teachersforoptiondate) {
                [$a, $counter] = explode('_', $teachersforoptiondate);
                // Only is corresponded optiondate exists.
                if (isset($settings->sessions[array_keys($settings->sessions)[$counter]])) {
                    // Get teachers IDs.
                    $teacherarr = explode(',', $record->{$teachersforoptiondate});
                    foreach ($teacherarr as $teacher) {
                        if ($userid = $this->get_user(trim($teacher))) {
                            // Only if corresponded user exists.
                            $newteacherrecord->optiondateid = array_keys($settings->sessions)[$counter];
                            $newteacherrecord->userid = $userid;
                            $DB->insert_record('booking_optiondates_teachers', $newteacherrecord);
                        }
                    }
                }
            }
        }

        // Override to force given timemadevisible.
        if (!empty($record->timemadevisible)) {
            $DB->set_field('booking_options', 'timemadevisible', $record->timemadevisible, ['id' => $record->id]);
            singleton_service::destroy_booking_option_singleton($record->id);
        }

        return $record;
    }

    /**
     * Function to create a booking option template.
     *
     * Templates are booking options with bookingid = 0. Unlike create_option(),
     * this method does not require 'text' (defaults to '') and requires 'templatename' instead.
     * The templatename is stored in the JSON field via the addastemplate field logic.
     *
     * @param ?array|stdClass $record Must contain 'bookingid' (for cmid/context) and 'templatename'.
     * @return stdClass the booking option template object
     */
    public function create_template($record = null) {

        $record = (array) $record;

        if (!isset($record['bookingid'])) {
            throw new coding_exception(
                'bookingid must be present in mod_booking_generator::create_template() $record'
            );
        }

        if (!isset($record['templatename'])) {
            throw new coding_exception(
                'templatename must be present in mod_booking_generator::create_template() $record'
            );
        }

        // Default text to empty string for templates.
        if (!isset($record['text'])) {
            $record['text'] = '';
        }

        // Set addastemplate flag so that addastemplate::prepare_save_field() sets bookingid=0
        // and stores templatename in the JSON field.
        $record['addastemplate'] = 1;

        $booking = singleton_service::get_instance_of_booking_by_bookingid($record['bookingid']);

        $this->bookingoptions++;

        $record = (object) $record;

        $record->id = $record->id ?? 0;
        $record->optionid = $record->optionid ?? 0;
        $record->cmid = $booking->cmid;
        $record->identifier = $record->identifier ?? booking_option::create_truly_unique_option_identifier();

        $context = context_module::instance($record->cmid);

        $record->addtocalendar = 0;
        $record->maxanswers = !empty($record->maxanswers) ? $record->maxanswers : 0;
        $record->teachersforoption = [];
        $record->responsiblecontact = [];

        // Create / save booking option template.
        $record->id = booking_option::update($record, $context);

        return $record;
    }

    /**
     * Function to create a dummy student's answer on option.
     *
     * @param ?array|stdClass $record
     * @return int $id the booking answer status
     */
    public function create_answer($record = null) {
        global $DB;

        $record = (object) $record;

        $settings = singleton_service::get_instance_of_booking_option_settings($record->optionid);
        $boinfo = new bo_info($settings);
        $option = singleton_service::get_instance_of_booking_option($settings->cmid, $settings->id);
        $user = $DB->get_record('user', ['id' => (int)$record->userid], '*', MUST_EXIST);
        // Optional 'status' column: which submit status the answer is created with. Booked / waiting list
        // is derived from the option's limits as in the UI; 'confirmation' confirms a waiting list answer
        // that waits for confirmation, 'addedtocart' reserves the place like a shopping cart item.
        $statusmap = [
            'default' => MOD_BOOKING_BO_SUBMIT_STATUS_DEFAULT,
            'addedtocart' => MOD_BOOKING_BO_SUBMIT_STATUS_ADDED_TO_CART,
            'confirmation' => MOD_BOOKING_BO_SUBMIT_STATUS_CONFIRMATION,
            'unconfirm' => MOD_BOOKING_BO_SUBMIT_STATUS_UN_CONFIRM,
            'autoenrol' => MOD_BOOKING_BO_SUBMIT_STATUS_AUTOENROL,
            'force' => MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_FORCE,
        ];
        $statuskey = strtolower(trim((string)($record->status ?? 'default')));
        if (!isset($statusmap[$statuskey])) {
            throw new coding_exception('Unknown answer status "' . $statuskey . '", expected one of: '
                . implode(', ', array_keys($statusmap)));
        }
        $option->user_submit_response($user, 0, 0, $statusmap[$statuskey], MOD_BOOKING_VERIFIED);
        [$id, $isavailable, $description] = $boinfo->is_available($settings->id, $record->userid, true);
        // Value of $id expected to be MOD_BOOKING_BO_COND_ALREADYBOOKED.

        return $id;
    }

    /**
     * Function to create a dummy pricecategory option.
     *
     * @param ?array|stdClass $record
     * @return stdClass the booking pricecategory object
     */
    public function create_pricecategory($record = null) {
        global $DB;

        $record = (object) $record;

        if (!$DB->record_exists('booking_pricecategories', ['identifier' => $record->identifier])) {
            $record->id = $DB->insert_record('booking_pricecategories', $record);
        }
        return $record;
    }

    /**
     * Function to create a dummy campaign option.
     *
     * @param ?array|stdClass $record
     */
    public function create_campaign($record = null) {

        $record = array_merge($record, json_decode($record['json'], true));

        $record = (object) $record;

        if ((int) $record->type == 0) {
            $record->bookingcampaigntype = 'campaign_customfield';
        } else {
            $record->bookingcampaigntype = 'campaign_blockbooking';
        }

        campaigns_info::save_booking_campaign($record);
    }

    /**
     * Function to create a dummy subooking option.
     *
     * @param ?array|stdClass $record
     * @return stdClass the booking subbooking DB object
     */
    public function create_subbooking($record = null) {
        global $DB, $USER;

        $record = (object) $record;

        $record->timemodified = time();
        $record->usermodified = $USER->id;

        $record->id = $DB->insert_record('booking_subbooking_options', $record);

        // Every time we save the subbooking, we have to invalidate caches.
        // Trigger an event that booking option has been updated.
        $booking = singleton_service::get_instance_of_booking_by_optionid($record->optionid);
        $context = context_module::instance($booking->cmid);
        $event = \mod_booking\event\bookingoption_updated::create([
                                                                    'context' => $context,
                                                                    'objectid' => $record->optionid,
                                                                    'userid' => $USER->id,
                                                                    'relateduserid' => $USER->id,
                                                                    'other' => [
                                                                        'changes' => [
                                                                            (object)[
                                                                                'fieldname' => 'subbookings',
                                                                            ],
                                                                        ],
                                                                    ],
                                                                ]);
        $event->trigger();
        booking::purge_eventlog_cache();

        return $record;
    }

    /**
     * Function to create a dummy price item.
     *
     * @param ?array|stdClass $record
     * @return void
     */
    public function create_price($record = null): void {
        global $DB;

        $record = (object) $record;

        switch ($record->area) {
            case 'option':
                if (!$itemid = $DB->get_field('booking_options', 'id', ['text' => $record->itemname])) {
                    throw new Exception('The specified booking option with name text "' . $record->itemname . '" does not exist');
                }
                break;
            case 'subbooking':
                if (!$itemid = $DB->get_field('booking_subbooking_options', 'id', ['name' => $record->itemname])) {
                    throw new Exception('The specified subbooking with name text "' . $record->itemname . '" does not exist');
                }
                break;
            default:
                $itemid = 0;
        }

        Mod_bookingPrice::add_price(
            $record->area,
            $itemid,
            $record->pricecategoryidentifier,
            $record->price,
            $record->currency
        );
    }
    /**
     * Function to create a dummy semester option.
     *
     * @param ?array|stdClass $record
     * @return stdClass the booking semester object
     */
    public function create_semester($record = null) {
        global $DB;

        $record = (object) $record;

        $record->id = $DB->insert_record('booking_semesters', $record);

        return $record;
    }

    /**
     * Function to create a dummy rule for bookings.
     *
     * @param ?array|stdClass $ruledraft
     * @return stdClass the booking rule object
     */
    public function create_rule($ruledraft = null) {
        global $DB;

        rules_info::destroy_singletons();
        booking_rules::$rules = [];

        $ruledraft = (object) $ruledraft;

        $record = new stdClass();
        $record->bookingid = isset($ruledraft->bookingid) ? $ruledraft->bookingid : 0;
        $record->contextid = isset($ruledraft->contextid) ? $ruledraft->contextid : 1;
        $record->rulename = $ruledraft->rulename;
        $record->eventname = '';

        $ruleobject = new stdClass();
        $ruleobject->conditionname = $ruledraft->conditionname;
        $ruleobject->conditiondata = isset($ruledraft->conditiondata) ? json_decode($ruledraft->conditiondata) : '';
        $ruleobject->name = $ruledraft->name;
        $ruleobject->actionname = $ruledraft->actionname;
        $ruleobject->actiondata = json_decode($ruledraft->actiondata);
        $ruleobject->rulename = $ruledraft->rulename;
        // Compatibility for old tests on rules.
        if (!empty($ruledraft->ruledata)) {
            $ruleobject->ruledata = json_decode($ruledraft->ruledata);
            if (empty($ruleobject->ruledata->cancelrules)) {
                $ruleobject->ruledata->cancelrules = [];
            }
        }
        if (empty($ruleobject->ruledata)) {
            $ruleobject->ruledata = new stdClass();
            $ruleobject->ruledata->boevent = $ruledraft->eventname ?? $ruledraft->boevent ?? '';
            $ruleobject->ruledata->aftercompletion = $ruledraft->aftercompletion ?? '';
            $ruleobject->ruledata->condition = $ruledraft->condition ?? '';
            $ruleobject->ruledata->cancelrules = explode(',', $ruledraft->cancelrules ?? '');
        }
        // It is critical of having eventname.
        $record->eventname = $ruledraft->eventname ?? $ruleobject->ruledata->boevent ?? '';
        if (empty($record->eventname) && $record->rulename == 'rule_react_on_event') {
            throw new coding_exception(
                'rule_react_on_event: eventname (boevent) must be present in mod_booking_generator::create_option() $record'
            );
        }
        // Fix rule overriding - convert all rulenames to IDs.
        foreach ($ruleobject->ruledata->cancelrules as $key => $cancelrule) {
            if (!empty($cancelrule) && !is_numeric($cancelrule)) {
                if ($ruleid = $this->get_rule($cancelrule)) {
                    $ruleobject->ruledata->cancelrules[$key] = $ruleid;
                }
            }
        }

        $record->rulejson = json_encode($ruleobject);

        // If we can update, we use id here.
        if (!empty($ruledraft->id)) {
            $record->id = $ruledraft->id;
            $DB->update_record('booking_rules', $record);
        } else {
            $record->id = $DB->insert_record('booking_rules', $record);
        }

        return $record;
    }

    /**
     * Function to create a dummy user purchase record.
     *
     * @param array|stdClass $record
     * @return int
     */
    public function create_user_purchase($record) {
        if (class_exists('local_shopping_cart\shopping_cart')) {
            // Clean cart.
            shopping_cart::delete_all_items_from_cart($record['userid']);
            // Set user to buy in behalf of.
            shopping_cart::buy_for_user($record['userid']);
            // Get cached data or setup defaults.
            $cartstore = cartstore::instance($record['userid']);
            // Put in a test item with given ID (or default if ID > 4).
            shopping_cart::add_item_to_cart('mod_booking', 'option', $record['optionid'], -1);
            // Confirm cash payment.
            $res = shopping_cart::confirm_payment($record['userid'], LOCAL_SHOPPING_CART_PAYMENT_METHOD_CASHIER_CASH);
            $res = $this->create_answer($record);
            // Value of $res expected to be MOD_BOOKING_BO_COND_ALREADYBOOKED.
            return $res;
        } else {
            throw new Exception('The shopping_cart plugin has not installed!');
        }
    }

    /**
     * Function to create a dummy student's answer on option.
     *
     * @param ?array|stdClass $record
     * @return void
     */
    public function create_action($record = null) {
        global $DB;

        $record = (object) $record;
        $settings = singleton_service::get_instance_of_booking_option_settings($record->optionid);

        $record->id = 0;
        $record->cmid = $settings->cmid;

        $boactiondata = json_decode($record->boactionjson);
        unset($record->boactionjson);

        if (!empty($boactiondata)) {
            switch ($record->action_type) {
                case 'bookotheroptions':
                    $record->bookotheroptionsforce = $boactiondata->bookotheroptionsforce ?? 7;
                    foreach ($boactiondata->otheroptions as $optionname) {
                        if (!$id = $DB->get_field('booking_options', 'id', ['text' => $optionname])) {
                            throw new Exception('The specified booking option with name text "' . $optionname . '" does not exist');
                        }
                        $record->bookotheroptionsselect[] = $id;
                    }
                    break;
                case 'userprofilefield':
                    $record->boactionselectuserprofilefield = $boactiondata->boactionselectuserprofilefield ?? "";
                    $record->boactionuserprofileoperator = $boactiondata->boactionuserprofileoperator ?? "";
                    $record->boactionuserprofilefieldvalue = $boactiondata->boactionuserprofilefieldvalue ?? "";
                    break;
                case 'cancelbooking':
                    $record->boactioncancelbooking = $boactiondata->boactioncancelbooking ?? 0;
                    break;
            }
            actions_info::save_action($record);
        }
    }

    /**
     * This creates a show only one table via the view page.
     *
     * @param mixed $optionid
     *
     * @return array
     *
     */
    public function create_table_for_one_option($optionid) {

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $booking = singleton_service::get_instance_of_booking_by_cmid($settings->cmid);

        $view = new view($settings->cmid, 'showonlyone', $settings->id);

        // Create the table.
        $showonlyonetable = new bookingoptions_wbtable("cmid_{$settings->cmid}_optionid_{$optionid} showonlyonetable");

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $view->wbtable_initialize_layout($showonlyonetable, false, false, false);

        $wherearray = [
            'bookingid' => (int) $booking->id,
        ];
        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    $booking->context,
                    [],
                    $wherearray,
                    null,
                    [MOD_BOOKING_STATUSPARAM_BOOKED],
                    " id=:ctfoooptionid ",
                    '',
                    $showonlyonetable
                );
        $params['ctfoooptionid'] = $optionid;
        $showonlyonetable->set_filter_sql($fields, $from, $where, $filter, $params);

        $showonlyonetable->printtable(10, true);

        return $showonlyonetable->rawdata ?? [];
    }

    /**
     * Function, to get userid
     * @param string $username
     * @return int
     */
    private function get_user(string $username) {
        global $DB;

        if (!$id = $DB->get_field('user', 'id', ['username' => $username])) {
            throw new Exception('The specified user with username "' . $username . '" does not exist');
        }
        return $id;
    }

    /**
     * Function to get ruleid by rulename from json.
     * @param string $rulename
     * @return int
     */
    private function get_rule(string $rulename) {
        global $DB;

        $param = '\"name\":\"' . $rulename . '\"';
        $sql = 'SELECT id FROM {booking_rules} WHERE rulejson LIKE \'%' . $param . '%\'';
        if (!$id = $DB->get_field_sql($sql)) {
            throw new Exception('The specified rule with name "' . $rulename . '" does not exist');
        }
        return $id;
    }

    /**
     * Get the customfieldID using an identifier.
     *
     * @param string $identifier
     * @return int The customfield id
     */
    private function get_customfield_id(string $identifier): int {
        global $DB;

        $sql = "SELECT cf.id
                  FROM {customfield_field} cf
                  JOIN {customfield_category} cc ON cf.categoryid = cc.id
                 WHERE cf.shortname = :shortname
                   AND cc.component = 'mod_booking'
                   AND cc.area = 'booking'";

        if (!$id = $DB->get_field_sql($sql, ['shortname' => $identifier])) {
            throw new Exception('The specified booking customfield with shortname "' . $identifier . '" does not exist');
        }
        return $id;
    }

    /**
     * Helper to run tasks within time.
     *
     *
     * @param mixed $mocktime
     *
     * @return void
     *
     */
    public function runtaskswithintime($mocktime) {
        global $CFG, $DB;

        $params = [];
        $lockfactory = \core\lock\lock_config::get_lock_factory('cron');
        $lock = $lockfactory->get_lock('test_lock', 10);
        $lock->release();
        $cronlock = $lockfactory->get_lock('cron_lock', 10);
        $cronlock->release();

        $tasks = $DB->get_recordset('task_adhoc', $params);
        foreach ($tasks as $record) {
            if ($record->nextruntime <= $mocktime) {
                $task = \core\task\manager::adhoc_task_from_record($record);
                $user = null;
                if ($userid = $task->get_userid()) {
                    // This task has a userid specified.
                    $user = \core_user::get_user($userid);

                    // User found. Check that they are suitable.
                    \core_user::require_active_user($user, true, true);
                }

                $task->set_lock($lock);
                $cronlock->release();

                \core\cron::prepare_core_renderer();
                \core\cron::setup_user($user);

                $task->execute();
                \core\task\manager::adhoc_task_complete($task);

                unset($task);
            }
        }
        $tasks->close();
    }


    /**
     * Compare two stdClass objects and return the differences as an array.
     *
     * @param stdClass $obj1
     * @param stdClass $obj2
     *
     * @return array
     *
     */
    public function objdiff(stdClass $obj1, stdClass $obj2): array {
        $a1 = (array)$obj1;
        $a2 = (array)$obj2;
        return $this->arrdiff($a1, $a2);
    }

    /**
     * Compare two arrays recursively and return the differences as an array.
     *
     * @param array $a1
     * @param array $a2
     *
     * @return array
     *
     */
    public function arrdiff(array $a1, array $a2): array {
        $r = [];
        foreach ($a1 as $k => $v) {
            if (array_key_exists($k, $a2)) {
                if ($v instanceof stdClass) {
                    $rad = $this->objdiff($v, $a2[$k]);
                    if (count($rad)) {
                        $r[$k] = $rad;
                    }
                } else if (is_array($v)) {
                    $rad = $this->arrdiff($v, $a2[$k]);
                    if (count($rad)) {
                        $r[$k] = $rad;
                    }
                } else if (is_double($v)) {
                    // Required to avoid rounding errors due to the conversion from string representation to double.
                    if (abs($v - $a2[$k]) > 0.000000000001) {
                        $r[$k] = [$v, $a2[$k]];
                    }
                } else {
                    if ($v != $a2[$k]) {
                        $r[$k] = [$v, $a2[$k]];
                    }
                }
            } else {
                $r[$k] = [$v, null];
            }
        }
        return $r;
    }
}
