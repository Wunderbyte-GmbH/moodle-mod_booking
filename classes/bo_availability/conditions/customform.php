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
 * Base class for a single booking option availability condition.
 *
 * All bo condition types must extend this class.
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\bo_availability\conditions;

use context_system;
use Exception;
use mod_booking\bo_availability\bo_condition;
use mod_booking\bo_availability\freezable_condition;
use mod_booking\bo_availability\bo_info;
use mod_booking\booking_option_settings;
use mod_booking\local\customform\customform_places;
use mod_booking\local\customform\customformelements;
use mod_booking\local\customform_prefill;
use mod_booking\local\interfaces\bookingextension\customformelement_users_interface;
use mod_booking\local\mobile\customformstore;
use mod_booking\singleton_service;
use mod_booking\utils\wb_payment;
use moodle_url;
use MoodleQuickForm;
use stdClass;

/**
 * This class takes the configuration from json in the available column of booking_options table.
 *
 * All bo condition types must extend this class.
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class customform implements bo_condition, freezable_condition {
    /** @var int $id Id is set via json during construction but we still need a default ID */
    public $id = MOD_BOOKING_BO_COND_JSON_CUSTOMFORM;

    /** @var bool $overwrittenbybillboard Indicates if the condition can be overwritten by the billboard. */
    public $overwrittenbybillboard = false;

    // Do NOT set $overridable here!
    // If there IS a custom form, then everyone should fill it out!
    // So it can't be overridable.

    /** @var stdClass $customsettings an stdclass coming from the json which passes custom settings */
    public $customsettings = null;

    /**
     * Singleton instance.
     *
     * @var object
     */
    private static $instance = null;

    /**
     * Singleton instance.
     *
     * @param ?int $id
     * @return object
     *
     */
    public static function instance(?int $id = null): object {
        if (empty(self::$instance)) {
            self::$instance = new self($id);
        }
        return self::$instance;
    }

    /**
     * Reset method to clear the singleton state.
     *
     * @return void
     *
     */
    public static function reset_instance(): void {
        self::$instance = null;
    }

    /**
     * Constructor.
     *
     * @param ?int $id
     * @return void
     */
    private function __construct(?int $id = null) {
        if ($id) {
            $this->id = $id;
        }
    }

    /**
     * Get the condition id.
     *
     * @return int
     *
     */
    public function get_id(): int {
        return $this->id;
    }

    /**
     * Needed to see if class can take JSON.
     * @return bool
     */
    public function is_json_compatible(): bool {
        return true; // Customizable condition.
    }

    /**
     * Needed to see if it shows up in mform.
     * @return bool
     */
    public function is_shown_in_mform(): bool {
        return true;
    }

    /**
     * Returns the name of the condition.
     *
     * @return string
     *
     */
    public function get_name(): string {
        return get_string('bocondcustomform', 'mod_booking');
    }

    /**
     * Returns whether the condition is skippable or not.
     *
     * @return bool
     */
    public function is_skippable(): bool {
        return true;
    }

    /**
     * Determines whether a particular item is currently available
     * according to this availability condition.
     * @param booking_option_settings $settings Item we're checking
     * @param int $userid User ID to check availability for
     * @param bool $not Set true if we are inverting the condition
     * @return bool True if available
     */
    public function is_available(booking_option_settings $settings, int $userid, bool $not = false): bool {
        // This is the return value. Not available to begin with.
        $isavailable = false;

        if (empty($this->customsettings->formsarray)) {
            $isavailable = true;
        }

        // If it's inversed, we inverse.
        if ($not) {
            $isavailable = !$isavailable;
        }

        return $isavailable;
    }

    /**
     * Each function can return additional sql.
     * This will be used if the conditions should not only block booking...
     * ... but actually hide the conditons alltogether.
     * @param int $userid
     * @param array $params This is the array with parameters for the sql query.
     * @return array
     */
    public function return_sql(int $userid = 0, &$params = []): array {

        return ['', '', '', [], ''];
    }

    /**
     * The hard block is complementary to the is_available check.
     * While is_available is used to build eg also the prebooking modals and...
     * ... introduces eg the booking policy or the subbooking page, the hard block is meant to prevent ...
     * ... unwanted booking. It's the check just before booking if we really...
     * ... want the user to book. It will return always return false on subbookings...
     * ... as they are not necessary, but return true when the booking policy is not yet answered.
     * Hard block is only checked if is_available already returns false.
     *
     * @param booking_option_settings $settings
     * @param int $userid
     * @return bool
     */
    public function hard_block(booking_option_settings $settings, $userid): bool {

        $context = context_system::instance();
        if (has_capability('mod/booking:overrideboconditions', $context)) {
            return false;
        }
        return false;
    }

    /**
     * Obtains a string describing this restriction (whether or not
     * it actually applies). Used to obtain information that is displayed to
     * students if the activity is not available to them, and for staff to see
     * what conditions are.
     *
     * The $full parameter can be used to distinguish between 'staff' cases
     * (when displaying all information about the activity) and 'student' cases
     * (when displaying only conditions they don't meet).
     *
     * @param booking_option_settings $settings Item we're checking
     * @param int $userid User ID to check availability for
     * @param bool $full Set true if this is the 'full information' view
     * @param bool $not Set true if we are inverting the condition
     * @return array availability and Information string (for admin) about all restrictions on
     *   this item
     */
    public function get_description(booking_option_settings $settings, $userid = null, $full = false, $not = false): array {

        $description = '';

        $isavailable = $this->is_available($settings, $userid, $not);

        $description = !$isavailable ? $this->get_description_string($isavailable, $full, $settings) : '';

        return [$isavailable, $description, MOD_BOOKING_BO_PREPAGE_PREBOOK, MOD_BOOKING_BO_BUTTON_INDIFFERENT];
    }

    /**
     * Only customizable functions need to return their necessary form elements.
     *
     * @param MoodleQuickForm $mform
     * @param int $optionid
     * @param ?\moodleform $moodleform
     * @return void
     */
    /**
     * Returns the ordered list of form element names this condition adds to the option form.
     * The first element is used as the warning insertion anchor.
     * Dynamic per-entry elements (bo_cond_customform_select_1_N etc.) are not listed here
     * as they are variable in count; freezing the restrict checkbox indicates condition state.
     *
     * @return string[]
     */
    public function get_condition_form_elements(): array {
        return [
            'bo_cond_customform_restrict',
            'bo_cond_customform_deleteinfoscheckboxadmin',
        ];
    }

    /**
     * Add condition-specific form elements to the booking option form.
     *
     * @param MoodleQuickForm $mform Booking option form instance.
     * @param int $optionid Booking option id.
     * @param ?\moodleform $moodleform Parent form instance.
     * @return void
     */
    public function add_condition_to_mform(MoodleQuickForm &$mform, int $optionid = 0, ?\moodleform $moodleform = null) {
        global $DB, $PAGE;

        // Check if PRO version is activated.
        if (wb_payment::pro_version_is_activated()) {
            $PAGE->requires->js_call_amd('mod_booking/customformeditor', 'init');
            $mform->addElement(
                'advcheckbox',
                'bo_cond_customform_restrict',
                get_string('bocondcustomformrestrict', 'mod_booking')
            );

            // The built-in types, those of the booking extensions, and the types this option
            // already uses, so that an element of a disabled extension survives saving.
            $storedtypes = [];
            foreach ((array)($this->customsettings->formsarray ?? []) as $storedelement) {
                if (!empty($storedelement->formtype)) {
                    $storedtypes[] = (string)$storedelement->formtype;
                }
            }
            $formelementsarray = customformelements::get_select_options($storedtypes);

            // We add four potential elements.
            $counter = 1;

            // Up to 50 elements are possible. 20 was too few for some clients. 50 is more than enough.
            while ($counter <= 50) {
                $buttonarray = [];
                $selectedformtype = (string)($this->customsettings->formsarray->{$counter}->formtype ?? '');
                $selectedlabel = (string)($this->customsettings->formsarray->{$counter}->label ?? '');
                $selectedelementid = (int)($this->customsettings->formsarray->{$counter}->elementid ?? $counter);

                // Create a select to chose which type of form element to display.
                $buttonarray[] =& $mform->createElement(
                    'select',
                    'bo_cond_customform_select_1_' . $counter,
                    get_string('formtype', 'mod_booking'),
                    $formelementsarray
                );

                // Row editor buttons: move up/down, delete, insert below.
                // They live inside the same group so the hideIf chain of the row applies to them too.
                // The value shifting is done client side by mod_booking/customformeditor.
                // A row without an element has nothing to move, delete or insert below, so its
                // buttons stay hidden until a form type is chosen (kept in sync by the same module).
                $buttonsclasses = 'ml-2 text-nowrap mbo-cfe-buttons';
                if ($selectedformtype === '' || $selectedformtype === '0') {
                    $buttonsclasses .= ' d-none';
                }
                $editorbuttons = '<span class="' . $buttonsclasses . '">'
                    . '<button type="button" class="btn btn-sm btn-outline-secondary" data-cfe-action="up"'
                    . ' data-cfe-row="' . $counter . '" title="' . get_string('customformeditormoveup', 'mod_booking')
                    . '"><i class="fa fa-arrow-up" aria-hidden="true"></i></button> '
                    . '<button type="button" class="btn btn-sm btn-outline-secondary" data-cfe-action="down"'
                    . ' data-cfe-row="' . $counter . '" title="' . get_string('customformeditormovedown', 'mod_booking')
                    . '"><i class="fa fa-arrow-down" aria-hidden="true"></i></button> '
                    . '<button type="button" class="btn btn-sm btn-outline-danger" data-cfe-action="delete"'
                    . ' data-cfe-row="' . $counter . '" title="' . get_string('customformeditordelete', 'mod_booking')
                    . '"><i class="fa fa-trash" aria-hidden="true"></i></button> '
                    . '<button type="button" class="btn btn-sm btn-outline-primary" data-cfe-action="insert"'
                    . ' data-cfe-row="' . $counter . '" title="' . get_string('customformeditorinsert', 'mod_booking')
                    . '"><i class="fa fa-plus" aria-hidden="true"></i></button>'
                    . '</span>';
                $buttonarray[] =& $mform->createElement('html', $editorbuttons);

                $mform->addGroup($buttonarray, 'formgroupelement_1_' . $counter, '', '', false, []);
                $mform->hideIf('formgroupelement_1_' . $counter, 'bo_cond_customform_restrict', 'notchecked');

                // Stable identity of the element; moved along with the row values by
                // mod_booking/customformeditor. Empty for new rows: the server then
                // assigns a fresh id from the nextelementid counter.
                $mform->addElement('hidden', 'bo_cond_customform_elementid_1_' . $counter, 0);
                $mform->setType('bo_cond_customform_elementid_1_' . $counter, PARAM_INT);

                $mform->addElement(
                    'text',
                    'bo_cond_customform_label_1_' . $counter,
                    get_string('bocondcustomformlabel', 'mod_booking'),
                    []
                );
                $mform->setType('bo_cond_customform_label_1_' . $counter, PARAM_CLEANHTML);

                // We need a few rules. We don't show label...
                // ... when no element is chosen, when upper button is not checked.
                $mform->hideIf('bo_cond_customform_label_1_' . $counter, 'bo_cond_customform_restrict', 'notchecked');
                $mform->hideIf(
                    'bo_cond_customform_label_1_' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'eq',
                    0
                );
                $mform->hideIf( // For deleteinfoscheckboxuser, we don't need to fill out any information.
                    'bo_cond_customform_label_1_' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'eq',
                    'deleteinfoscheckboxuser'
                );

                if (customform_prefill::is_enabled()) {
                    $prefillidentifier = self::get_prefill_identifier_for_form_element($selectedformtype, $selectedelementid);
                    $labelslug = self::normalize_prefill_label_key($selectedlabel);
                    if ($labelslug === '') {
                        $labelslug = 'label_slug';
                    }
                    $prefillhint = '<small class="text-muted" style="font-size:0.75rem;">'
                        . 'Prefill key: <code>prefill_' . s($prefillidentifier) . '</code>'
                        . ' | Label key: <code>prefill_' . s($labelslug) . '</code>'
                        . '</small>';
                    $mform->addElement('static', 'bo_cond_customform_prefillhint_1_' . $counter, '', $prefillhint);
                    $mform->hideIf('bo_cond_customform_prefillhint_1_' . $counter, 'bo_cond_customform_restrict', 'notchecked');
                    $mform->hideIf(
                        'bo_cond_customform_prefillhint_1_' . $counter,
                        'bo_cond_customform_select_1_' . $counter,
                        'eq',
                        0
                    );
                }

                // We need to create all possible elements and hide them via "hideif" right now.
                $mform->addElement(
                    'textarea',
                    'bo_cond_customform_value_1_' . $counter,
                    get_string('bocondcustomformvalue', 'mod_booking'),
                    []
                );
                // The value means something different for every form type, the help text lists them all.
                $mform->addHelpButton('bo_cond_customform_value_1_' . $counter, 'bocondcustomformvalue', 'mod_booking');
                // We need a few rules. We don't show label...
                // ... when no element is chosen, when upper button is not checked, when form element is static.
                $mform->hideIf('bo_cond_customform_value_1_' . $counter, 'bo_cond_customform_restrict', 'notchecked');
                $mform->hideIf(
                    'bo_cond_customform_value_1_' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'eq',
                    0
                );
                $mform->hideIf(
                    'bo_cond_customform_value_1_' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'eq',
                    'advcheckbox'
                );
                $mform->hideIf(
                    'bo_cond_customform_value_1_' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'eq',
                    'deleteinfoscheckboxuser'
                );

                $mform->addElement(
                    'advcheckbox',
                    'bo_cond_customform_enroluserstowaitinglist' . $counter,
                    get_string('enroluserstowaitinglist', 'mod_booking'),
                    [],
                );
                $mform->hideIf(
                    'bo_cond_customform_enroluserstowaitinglist' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'neq',
                    'enrolusersaction'
                );

                $mform->addElement(
                    'static',
                    'info_about_select_options_' . $counter,
                    '',
                    get_string('customformselectoptions', 'mod_booking')
                );

                $mform->addElement(
                    'static',
                    'info_about_enrolusersaction' . $counter,
                    '',
                    get_string('enrolusersaction:alert', 'mod_booking'),
                );
                $mform->hideIf(
                    'info_about_enrolusersaction' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'neq',
                    'enrolusersaction'
                );

                $mform->hideIf('info_about_select_options_' . $counter, 'bo_cond_customform_restrict', 'notchecked');
                $mform->hideIf(
                    'info_about_select_options_' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'neq',
                    'select'
                );

                // We need to create all possible elements and hide them via "hideif" right now.
                $mform->addElement(
                    'advcheckbox',
                    'bo_cond_customform_notempty_1_' . $counter,
                    get_string('bocondcustomformnotempty', 'mod_booking'),
                    []
                );

                // We need a few rules. We don't show label...
                // ... when no element is chosen, when upper button is not checked.
                // Or if it's only the checkbox for users to delete their own data.
                $mform->hideIf('bo_cond_customform_notempty_1_' . $counter, 'bo_cond_customform_restrict', 'notchecked');
                $mform->hideIf(
                    'bo_cond_customform_notempty_1_' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'eq',
                    0
                );
                $mform->hideIf(
                    'bo_cond_customform_notempty_1_' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'eq',
                    'static'
                );
                $mform->hideIf(
                    'bo_cond_customform_notempty_1_' . $counter,
                    'bo_cond_customform_select_1_' . $counter,
                    'eq',
                    'deleteinfoscheckboxuser'
                );

                // Note: the visibility chain (only show used rows plus one empty row) is handled
                // by mod_booking/customformeditor instead of a hideIf chain on the previous row.
                // A hideIf chain cannot cope with temporarily empty rows created by the insert
                // operation, and hideIf is client side anyway, so behaviour without JS is unchanged.

                $counter++;
            }

            $mform->addElement('hidden', 'bo_cond_customform_nextelementid', 0);
            $mform->setType('bo_cond_customform_nextelementid', PARAM_INT);

            $mform->addElement(
                'advcheckbox',
                'bo_cond_customform_deleteinfoscheckboxadmin',
                "",
                get_string('deleteinfoscheckboxadmin', 'mod_booking')
            );
            $mform->hideIf(
                'bo_cond_customform_deleteinfoscheckboxadmin',
                'bo_cond_customform_restrict',
                'notchecked'
            );
            $mform->hideIf(
                'bo_cond_customform_deleteinfoscheckboxadmin',
                'bo_cond_customform_select_1_1',
                'eq',
                0
            );
            $rulesmoodleurl = new moodle_url('/mod/booking/edit_rules.php');
            $rulesurl = $rulesmoodleurl->out(true);
            $mform->addElement(
                'static',
                'deleteinfoscheckboxadminwarning',
                '',
                get_string('deleteinfoscheckboxadminwarning', 'mod_booking', $rulesurl)
            );
            $mform->hideIf(
                'deleteinfoscheckboxadminwarning',
                'bo_cond_customform_restrict',
                'notchecked'
            );
            $mform->hideIf(
                'deleteinfoscheckboxadminwarning',
                'bo_cond_customform_select_1_1',
                'eq',
                0
            );
            $mform->hideIf(
                'deleteinfoscheckboxadminwarning',
                'bo_cond_customform_deleteinfoscheckboxadmin',
                'eq',
                0
            );
        } else {
            // No PRO license is active.
            $mform->addElement(
                'static',
                'bo_cond_customform_restrict',
                get_string('bocondcustomformrestrict', 'mod_booking'),
                get_string('proversiononly', 'mod_booking')
            );
        }

        $mform->addElement(
            'html',
            '<div id="bo_cond_customform_restrict_hr" class="d-flex justify-content-end"><hr class="w-75"/></div>'
        );
    }

    /**
     * The page refers to an additional page which a booking option can inject before the booking process.
     * Not all bo_conditions need to take advantage of this. But eg a condition which requires...
     * ... the acceptance of a booking policy would render the policy with this function.
     *
     * @param int $optionid
     * @param int $userid optional user id
     * @return array
     */
    public function render_page(int $optionid, int $userid = 0) {

        $dataarray['data'] = [
            'optionid' => $optionid,
            'userid' => $userid,
            // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
            /* 'formsarray' => [], */
        ];

        $returnarray = [
            // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
            /* 'json' => $jsonstring, */
            'data' => [$dataarray],
            'template' => 'mod_booking/condition/customform',
            'buttontype' => 1, // This means that the continue button is disabled.
        ];
        return $returnarray;
    }

    /**
     * The runtime identifier of one form element, used as key in the booking answer json.
     *
     * @param stdClass $formelement
     * @param ?int $fallbackkey position of the element, used when elementid is not yet set
     * @return string
     */
    public static function get_element_identifier(stdClass $formelement, ?int $fallbackkey = null): string {
        $formtype = $formelement->formtype ?? '';
        // The privacy checkbox of the user is stored without counter.
        if ($formtype === 'deleteinfoscheckboxuser') {
            return 'customform_deleteinfoscheckboxuser';
        }
        return 'customform_' . $formtype . '_' . ($formelement->elementid ?? $fallbackkey);
    }

    /**
     * The name of one form element for column headers (Bookings tracker, report.php, downloads).
     *
     * This is the label of the element. The checkbox to delete answers has no label (the label
     * field is hidden for it in the option form), so it gets a fixed short name. Any other
     * element without a label keeps the technical name "label_<elementid>".
     *
     * The label is returned as stored, the caller formats it like every other label.
     *
     * @param stdClass $formelement
     * @param int $elementid the stable elementid of the element or its position
     * @return string
     */
    public static function get_element_label(stdClass $formelement, int $elementid): string {
        if (!empty($formelement->label)) {
            return (string)$formelement->label;
        }
        if (($formelement->formtype ?? '') === 'deleteinfoscheckboxuser') {
            return get_string('bocondcustomformdeleteinfoscolumn', 'mod_booking');
        }
        return 'label_' . $elementid;
    }

    /**
     * The report column key of one form element.
     *
     * @param stdClass $formelement
     * @param ?int $fallbackkey position of the element, used when elementid is not yet set
     * @return string
     */
    public static function get_column_key(stdClass $formelement, ?int $fallbackkey = null): string {
        return 'formfield_' . ($formelement->elementid ?? $fallbackkey);
    }

    /**
     * Find a form element by its stable elementid.
     *
     * Falls back to the array key for condition json that predates elementids.
     *
     * @param array|object $formelements the elements of one form, keyed by position
     * @param int $elementid
     * @return ?stdClass
     */
    public static function find_element_by_id($formelements, int $elementid): ?stdClass {
        foreach ((array)$formelements as $key => $formelement) {
            if ((int)($formelement->elementid ?? $key) === $elementid) {
                return $formelement;
            }
        }
        return null;
    }

    /**
     * Normalize a customform condition object: make sure every form element has a stable
     * elementid and the condition carries a valid nextelementid counter.
     *
     * For elements without elementid the historical position is assigned, so every stored
     * answer key customform_{formtype}_{position} stays valid by definition. Used by the
     * upgrade step (via identical inline logic), by set_defaults() for restored old backups
     * and by external json imports.
     *
     * @param stdClass $condition decoded customform condition object
     * @return bool true if the condition was changed
     */
    public static function add_elementids_to_condition(stdClass $condition): bool {
        if (empty($condition->formsarray)) {
            return false;
        }
        $changed = false;
        $maxid = 0;
        foreach ($condition->formsarray as $form) {
            foreach ($form as $formelement) {
                if (isset($formelement->elementid)) {
                    $maxid = max($maxid, (int)$formelement->elementid);
                }
            }
        }
        foreach ($condition->formsarray as $form) {
            foreach ($form as $key => $formelement) {
                if (!isset($formelement->elementid)) {
                    $formelement->elementid = (int)$key;
                    $maxid = max($maxid, (int)$key);
                    $changed = true;
                }
            }
        }
        // The counter is monotonic and must never be reset, so ids are never reused.
        if (!isset($condition->nextelementid) || (int)$condition->nextelementid <= $maxid) {
            $condition->nextelementid = $maxid + 1;
            $changed = true;
        }
        return $changed;
    }

    /**
     * Returns a condition object which is needed to create the condition JSON.
     *
     * @param stdClass $fromform
     * @return stdClass|null the object for the JSON
     */
    public function get_condition_object_for_json(stdClass $fromform): stdClass {

        // If the checkbox is turned off, we return an empty object.
        if ($fromform->bo_cond_customform_restrict == "0") {
            return new stdClass();
        }

        // Remove the namespace from classname.
        $classname = __CLASS__;
        $classnameparts = explode('\\', $classname);
        $shortclassname = end($classnameparts); // Without namespace.

        $conditionobject = new stdClass();

        $conditionobject->id = MOD_BOOKING_BO_COND_JSON_CUSTOMFORM;
        $conditionobject->name = $shortclassname;
        $conditionobject->class = $classname;
        $conditionobject->deleteinfoscheckboxadmin = $fromform->bo_cond_customform_deleteinfoscheckboxadmin ?? 0;

        $conditionobject->formsarray = [];

        $formcounter = 1;
        $counter = 1;

        // In the future, we will allow for more than one custom form.
        // We create a new form.
        $newform = [];
        $newformindex = 1;

        $key = 'bo_cond_customform_select_' . $formcounter . '_' . $counter;
        while (isset($fromform->{$key})) {
            $formtype = (string)($fromform->{$key} ?? '0');

            // Ignore empty placeholder rows but keep scanning next rows.
            if ($formtype === '0' || $formtype === '') {
                $counter++;
                $key = 'bo_cond_customform_select_' . $formcounter . '_' . $counter;
                continue;
            }

            $formobject = new stdClass();
            $formobject->formtype = $formtype;

            $key = 'bo_cond_customform_label_' . $formcounter . '_' . $counter;
            $formobject->label = $fromform->{$key} ?? null;

            $key = 'bo_cond_customform_value_' . $formcounter . '_' . $counter;
            $formobject->value = $fromform->{$key} ?? null;

            $key = 'bo_cond_customform_notempty_' . $formcounter . '_' . $counter;
            $formobject->notempty = $fromform->{$key} ?? null;

            $key = 'bo_cond_customform_enroluserstowaitinglist' . $counter;
            $formobject->enroluserstowaitinglist = $fromform->{$key} ?? null;

            $key = 'bo_cond_customform_elementid_' . $formcounter . '_' . $counter;
            $formobject->elementid = (int)($fromform->{$key} ?? 0);

            // Keep stored keys sequential so runtime identifiers remain stable.
            $newform[$newformindex] = $formobject;
            $newformindex++;

            $counter++;
            $key = 'bo_cond_customform_select_' . $formcounter . '_' . $counter;
        }

        if (!empty($newform)) {
            $conditionobject->formsarray[$formcounter] = $newform;
        }

        if (empty($conditionobject->formsarray)) {
            return new stdClass();
        }

        // Assign fresh elementids to new rows from the monotonic nextelementid counter.
        // Programmatic setters (webservices, wizard, generator) do not submit elementids,
        // so all their rows get fresh ids 1...N - exactly the historical numbering.
        $nextelementid = (int)($fromform->bo_cond_customform_nextelementid ?? 0);
        foreach ($conditionobject->formsarray as $formelements) {
            foreach ($formelements as $formobject) {
                if ($formobject->elementid > 0) {
                    $nextelementid = max($nextelementid, $formobject->elementid + 1);
                }
            }
        }
        $nextelementid = max($nextelementid, 1);
        foreach ($conditionobject->formsarray as $formelements) {
            foreach ($formelements as $formobject) {
                if (empty($formobject->elementid)) {
                    $formobject->elementid = $nextelementid;
                    $nextelementid++;
                }
            }
        }
        $conditionobject->nextelementid = $nextelementid;

        // Might be an empty object.
        return $conditionobject;
    }

    /**
     * Set default values to be shown in form when loaded from DB.
     * @param stdClass $defaultvalues the default values
     * @param stdClass $acdefault the condition object from JSON
     */
    public function set_defaults(stdClass &$defaultvalues, stdClass $acdefault) {

        if (!empty($acdefault->formsarray)) {
            $defaultvalues->bo_cond_customform_restrict = 1;
        }

        // Restored old backups or externally imported json may predate elementids.
        self::add_elementids_to_condition($acdefault);
        if (isset($acdefault->nextelementid)) {
            $defaultvalues->bo_cond_customform_nextelementid = (int)$acdefault->nextelementid;
        }

        foreach ($acdefault->formsarray as $formcounter => $form) {
            foreach ($form as $counter => $formelement) {
                $key = 'bo_cond_customform_select_' . $formcounter . '_' . $counter;
                $defaultvalues->{$key} = $formelement->formtype;

                $key = 'bo_cond_customform_label_' . $formcounter . '_' . $counter;
                $defaultvalues->{$key} = $formelement->label;

                $key = 'bo_cond_customform_value_' . $formcounter . '_' . $counter;
                $defaultvalues->{$key} = $formelement->value;

                $key = 'bo_cond_customform_notempty_' . $formcounter . '_' . $counter;
                $defaultvalues->{$key} = $formelement->notempty ?? 0;

                $key = 'bo_cond_customform_enroluserstowaitinglist' . $counter;
                $defaultvalues->{$key} = $formelement->enroluserstowaitinglist ?? 0;

                $key = 'bo_cond_customform_elementid_' . $formcounter . '_' . $counter;
                $defaultvalues->{$key} = (int)($formelement->elementid ?? $counter);
            }
        }
        if (isset($acdefault->deleteinfoscheckboxadmin) && !empty($acdefault->deleteinfoscheckboxadmin)) {
            $defaultvalues->bo_cond_customform_deleteinfoscheckboxadmin = $acdefault->deleteinfoscheckboxadmin;
        }
    }

    /**
     * Some conditions (like price & bookit) provide a button.
     * Renders the button, attaches js to the Page footer and returns the html.
     * Return should look somehow like this.
     * ['mod_booking/bookit_button', $data];
     *
     * @param booking_option_settings $settings
     * @param int $userid
     * @param bool $full
     * @param bool $not
     * @param bool $fullwidth
     * @return array
     */
    public function render_button(
        booking_option_settings $settings,
        $userid = 0,
        $full = false,
        $not = false,
        bool $fullwidth = true
    ): array {

        $label = $this->get_description_string(false, $full, $settings);

        return bo_info::render_button($settings, $userid, $label, 'alert alert-warning', true, $fullwidth, 'alert', 'option');
    }

    /**
     * Helper function to return localized description strings.
     *
     * @param bool $isavailable
     * @param bool $full
     * @param booking_option_settings $settings
     * @return string
     */
    public function get_description_string(bool $isavailable, bool $full, booking_option_settings $settings) {

        if (
            !$isavailable
            && $this->overwrittenbybillboard
            && !empty($desc = bo_info::apply_billboard($this, $settings))
        ) {
            return $desc;
        }
        if ($isavailable) {
            $description = $full ? get_string('boconduserprofilefieldfullavailable', 'mod_booking') :
                get_string('boconduserprofilefieldavailable', 'mod_booking');
        } else {
            if (!$this->customsettings) {
                // This description can only works with the right custom settings.
                $availabilityarray = json_decode($settings->availability);

                foreach ($availabilityarray as $availability) {
                    if (strpos($availability->class, 'userprofilefield_1_default') > 0) {
                        $this->customsettings = (object)$availability;
                    }
                }
            }

            $description = $full ? get_string(
                'boconduserprofilefieldfullnotavailable',
                'mod_booking',
                $this->customsettings
            ) :
                get_string('boconduserprofilefieldnotavailable', 'mod_booking');
        }
        return $description;
    }

    /**
     * This static functions checks if the user has saved something in customform.
     * If so, we add it to the json column in booking_answers.
     * @param stdClass $newanswer
     * @param int $userid
     * @return void
     */
    public static function add_json_to_booking_answer(stdClass &$newanswer, int $userid) {

        $containscustomformcondition = false;

        $settings = singleton_service::get_instance_of_booking_option_settings($newanswer->optionid);
        if (!empty($settings->availability)) {
            $jsonconditions = json_decode($settings->availability);
            if (!empty($jsonconditions)) {
                foreach ($jsonconditions as $jsoncondition) {
                    if ($jsoncondition->id == MOD_BOOKING_BO_COND_JSON_CUSTOMFORM) {
                        $containscustomformcondition = true;
                        break;
                    }
                }
            }
        }

        if (!$containscustomformcondition) {
            return;
        }

        $customformstore = new customformstore($userid, $settings->id);
        if ((int) $newanswer->waitinglist === MOD_BOOKING_STATUSPARAM_RESERVED) {
            // A new reservation carries the values just entered. Values kept from an earlier, removed reservation
            // must not come back at its checkout (e.g. after the number of places was changed in the cart).
            $customformstore->delete_kept_data();
            $data = $customformstore->get_customform_data();
        } else {
            // The values come from the cache. When the payment of a reservation is confirmed after the
            // reservation was removed (e.g. expired), they come from the values kept from that reservation.
            $data = $customformstore->get_customform_data_for_answer();
        }

        // Only if we find the form data, we save it to the answer.
        // We can just overwrite any preivous answer.
        if ($data) {
            $data = (object)[
                "condition_customform" => $data,
            ];
            $newanswer->json = json_encode($data);
            self::update_places_with_customformdata($data, $newanswer);
        }

        // We only delete the json when it's booked.
        if ((int) $newanswer->waitinglist === MOD_BOOKING_STATUSPARAM_BOOKED) {
            $customformstore->delete_customform_data();
            $customformstore->delete_kept_data();
        }
    }

    /**
     * Keep the form values of a reservation that is removed (e.g. expired in the cart), so a payment confirmed
     * afterwards books the user with them. The values are taken from the answer as it is at removal, so changes
     * made in the cart (e.g. the number of places) are kept as well.
     *
     * @param stdClass $reservedanswer the reserved booking answer that is removed
     * @return void
     */
    public static function keep_values_of_removed_reservation(stdClass $reservedanswer): void {
        if ((int) ($reservedanswer->waitinglist ?? -1) !== MOD_BOOKING_STATUSPARAM_RESERVED || empty($reservedanswer->json)) {
            return;
        }
        $json = json_decode((string) $reservedanswer->json);
        if (empty($json->condition_customform) || !is_object($json->condition_customform)) {
            return;
        }
        $customformstore = new customformstore((int) $reservedanswer->userid, (int) $reservedanswer->optionid);
        $customformstore->keep_for_reservation($json->condition_customform);
    }

    /**
     * Update places column in case there is an element that defines places
     * ("Enrol multiple users" or an element of a booking extension).
     *
     * @param mixed $data
     * @param mixed $newanswer
     *
     * @return bool
     *
     */
    private static function update_places_with_customformdata($data, &$newanswer): bool {
        global $USER;

        if (!isset($data->condition_customform)) {
            return false;
        }
        // Only one element per form defines places; the first one counts.
        $places = customform_places::get_places($data->condition_customform);
        if ($places === null) {
            return false;
        }
        $newanswer->places = $places;
        return true;
    }

    /**
     * Return prefill identifier pattern for one customform element row.
     *
     * @param string $formtype
     * @param int $counter
     * @return string
     */
    private static function get_prefill_identifier_for_form_element(string $formtype, int $counter): string {
        if ($formtype === 'deleteinfoscheckboxuser') {
            return 'customform_deleteinfoscheckboxuser';
        }

        if ($formtype === '' || $formtype === '0') {
            return 'customform_<formtype>_' . $counter;
        }

        return 'customform_' . $formtype . '_' . $counter;
    }

    /**
     * Normalize label to the slug key variant used for prefill params.
     *
     * @param string $label
     * @return string
     */
    private static function normalize_prefill_label_key(string $label): string {
        // Labels may contain HTML (e.g. links); slugs must be built from the visible text only.
        // Keep in sync with customform_prefill::normalize_prefill_key.
        $label = \core_text::strtolower(trim(strip_tags($label)));
        $label = preg_replace('/[^[:alnum:]]+/u', '_', $label);
        return trim((string)$label, '_');
    }

    /**
     * This interprets the availability column, looks for an entry from this class and returns the fields.
     * @param booking_option_settings $settings
     * @return object
     */
    public static function return_formelements(booking_option_settings $settings) {

        if (empty($settings->availability)) {
            return new stdClass();
        }

        try {
            $availabilities = json_decode($settings->availability);
            $formelements = [];
            foreach ($availabilities as $availability) {
                if ($availability->id === MOD_BOOKING_BO_COND_JSON_CUSTOMFORM) {
                    $formelements = $availability->formsarray->{1};
                }
            }
            return $formelements;
        } catch (Exception $e) {
            return new stdClass();
        }
    }

    /**
     * Appends the customform values to answer.
     * @param object $answer
     * @return object
     */
    public static function append_customform_elements($answer) {
        if (isset($answer->json)) {
            $answerjson = json_decode($answer->json);
            if (
                isset($answerjson->condition_customform) &&
                !empty($answerjson->condition_customform)
            ) {
                foreach ($answerjson->condition_customform as $key => $value) {
                    if (strpos($key, 'customform_') !== false) {
                        $answer->$key = $value;
                    }
                }
            }
        }
        return $answer;
    }

    /**
     * Returns a customform answer value for one field.
     *
     * For select fields, the stored numeric index is resolved to the configured label.
     *
     * @param booking_option_settings $settings
     * @param stdClass $bookinganswer
     * @param int $fieldindex stable elementid of the field (position for pre-elementid json).
     * @return string|null
     */
    public static function get_customform_field_value(
        booking_option_settings $settings,
        stdClass $bookinganswer,
        int $fieldindex
    ): ?string {
        if ($fieldindex < 1 || empty($settings->availability) || empty($bookinganswer->json)) {
            return null;
        }

        $formelements = self::return_formelements($settings);
        if (is_object($formelements)) {
            $formelements = (array)$formelements;
        }
        if (!is_array($formelements)) {
            return null;
        }

        // Since elementids exist, the index is the stable elementid of the field.
        // find_element_by_id() falls back to the array key for pre-elementid json.
        $field = self::find_element_by_id($formelements, $fieldindex);
        if (!$field) {
            return null;
        }

        $answerjson = json_decode($bookinganswer->json);
        if (!isset($answerjson->condition_customform)) {
            return null;
        }

        $answerkey = self::get_element_identifier($field, $fieldindex);
        if (!isset($answerjson->condition_customform->{$answerkey})) {
            return null;
        }

        $uservalue = $answerjson->condition_customform->{$answerkey};

        // An element that names users stores their ids: show their names, read through the singleton.
        $classname = customformelements::get_class((string)($field->formtype ?? ''));
        if ($classname !== null && is_subclass_of($classname, customformelement_users_interface::class)) {
            $names = [];
            foreach ($classname::get_users($uservalue, $field) as $userid) {
                $user = singleton_service::get_instance_of_user((int)$userid);
                if (!empty($user->id)) {
                    $names[] = fullname($user);
                }
            }
            return implode(', ', $names);
        }

        if ($field->formtype !== 'select' || !isset($field->value)) {
            return (string)$uservalue;
        }

        $rawoptions = preg_split('/\r\n|\r|\n/', (string)$field->value);
        $options = [];
        foreach ($rawoptions as $rawoption) {
            $rawoption = trim((string)$rawoption);
            if ($rawoption !== '') {
                $options[] = $rawoption;
            }
        }

        if (isset($options[(int)$uservalue])) {
            $selectedoption = $options[(int)$uservalue];
            $uservalue = trim((string)$uservalue);
            foreach ($options as $option) {
                if (strpos($option, '=>') !== false) {
                    $parts = array_map('trim', explode('=>', $option));
                    $label = $parts[0] ?? '';
                    $mappedvalue = $parts[1] ?? '';
                    if ($uservalue === $label || $uservalue === $mappedvalue) {
                        return $mappedvalue;
                    }
                    continue;
                }
                if ($uservalue === $option) {
                    return $option;
                }
            }
            return $selectedoption;
        }

        return $uservalue;
    }

    /**
     * This function adds error keys for form validation.
     * @param array $data
     * @param array $files
     * @param array $errors
     * @return array
     */
    public static function validation(array $data, array $files, array &$errors) {
        return $errors;
    }
}
