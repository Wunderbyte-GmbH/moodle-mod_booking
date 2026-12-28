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
 * @package     mod_booking
 * @copyright   2023 Wunderbyte GmbH
 * @author      Bernhard Fischer
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\bo_availability\conditions;

use context_module;
use context_system;
use mod_booking\bo_availability\bo_condition;
use mod_booking\bo_availability\freezable_condition;
use mod_booking\bo_availability\bo_info;
use mod_booking\booking_option;
use mod_booking\booking_option_settings;
use mod_booking\event\selectusers_user_removed;
use mod_booking\singleton_service;
use mod_booking\utils\wb_payment;
use MoodleQuickForm;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/user/profile/lib.php');

/**
 * This class takes the configuration from json in the available column of booking_options table.
 *
 * All bo condition types must extend this class.
 *
 * @package     mod_booking
 * @copyright   2023 Wunderbyte GmbH
 * @author      Bernhard Fischer
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class selectusers implements bo_condition, freezable_condition {
    /** @var int $id Id is set via json during construction but we still need a default ID */
    public $id = MOD_BOOKING_BO_COND_JSON_SELECTUSERS;

    /** @var bool $overridable Indicates if the condition can be overriden. */
    public $overridable = true;

    /** @var bool $overwrittenbybillboard Indicates if the condition can be overwritten by the billboard. */
    public $overwrittenbybillboard = true;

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
        return get_string('bocondselectusers', 'mod_booking');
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

        if (!isset($this->customsettings->userids)) {
            $isavailable = true;
        } else if (empty($this->customsettings->userids)) {
            // An empty list normally means no restriction. But when booked users are removed from the list
            // automatically, an emptied list means: everyone allowed has booked, nobody else may.
            // This depends on the option only, so switching the site setting off never opens an option.
            $isavailable = empty($this->customsettings->removeafterbooking);
        } else {
            // Users have been set in condition.
            if (isloggedin()) {
                $userids = $this->customsettings->userids;
                if (in_array("$userid", $userids)) {
                    $isavailable = true;
                } else {
                    $isavailable = false;
                }
            }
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
        return true;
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

        return [$isavailable, $description, MOD_BOOKING_BO_PREPAGE_NONE, MOD_BOOKING_BO_BUTTON_MYALERT];
    }

    /**
     * Only customizable functions need to return their necessary form elements.
     *
     * @param MoodleQuickForm $mform
     * @param int $optionid
     * @return void
     */
    /**
     * Returns the ordered list of form element names this condition adds to the option form.
     * The first element is used as the warning insertion anchor.
     *
     * @return string[]
     */
    public function get_condition_form_elements(): array {
        return [
            'bo_cond_selectusers_restrict',
            'bo_cond_selectusers_userids',
            'bo_cond_selectusers_overrideconditioncheckbox',
            'bo_cond_selectusers_overrideoperator',
            'bo_cond_selectusers_overridecondition',
        ];
    }

    /**
     * Add condition-specific form elements to the booking option form.
     *
     * @param MoodleQuickForm $mform Booking option form instance.
     * @param int $optionid Booking option id.
     * @return void
     */
    public function add_condition_to_mform(MoodleQuickForm &$mform, int $optionid = 0) {
        global $DB;

        // Check if PRO version is activated.
        if (wb_payment::pro_version_is_activated()) {
            $options = self::search_attributes($optionid) + [
                'ajax' => 'mod_booking/form_users_selector',
                'multiple' => true,
                'noselectionstring' => get_string('choose...', 'mod_booking'),
                'valuehtmlcallback' => function ($value) {
                    global $OUTPUT;
                    if (empty($value)) {
                        return get_string('choose...', 'mod_booking');
                    }
                    $user = singleton_service::get_instance_of_user((int)$value);
                    if (
                        !$user
                        || !(method_exists(\core\user::class, 'can_view_profile')
                            ? \core\user::can_view_profile($user)
                            : user_can_view_profile($user))
                    ) {
                        return false;
                    }
                    $details = [
                        'id' => $user->id,
                        'email' => $user->email,
                        'firstname' => $user->firstname,
                        'lastname' => $user->lastname,
                    ];
                    return $OUTPUT->render_from_template(
                        'mod_booking/form-user-selector-suggestion',
                        $details
                    );
                },
            ];

            $mform->addElement(
                'advcheckbox',
                'bo_cond_selectusers_restrict',
                get_string('bocondselectusersrestrict', 'mod_booking')
            );

            $mform->addElement(
                'autocomplete',
                'bo_cond_selectusers_userids',
                get_string('bocondselectusersuserids', 'mod_booking'),
                [],
                $options
            );
            $mform->addHelpButton('bo_cond_selectusers_userids', 'bocondselectusersuserids', 'mod_booking');
            $mform->hideIf('bo_cond_selectusers_userids', 'bo_cond_selectusers_restrict', 'notchecked');

            // The setting is offered when the site allows it, and kept visible where an option already uses it.
            if (self::remove_after_booking_enabled() || self::stored_removeafterbooking($optionid)) {
                $mform->addElement(
                    'advcheckbox',
                    'bo_cond_selectusers_removeafterbooking',
                    get_string('bocondselectusersremoveafterbooking', 'mod_booking')
                );
                $mform->addHelpButton(
                    'bo_cond_selectusers_removeafterbooking',
                    'bocondselectusersremoveafterbooking',
                    'mod_booking'
                );
                $mform->hideIf('bo_cond_selectusers_removeafterbooking', 'bo_cond_selectusers_restrict', 'notchecked');
                // Ticked by default while the site allows it. A stored value of the option still wins.
                if (self::remove_after_booking_enabled()) {
                    $mform->setDefault('bo_cond_selectusers_removeafterbooking', 1);
                }
            }

            $mform->addElement(
                'checkbox',
                'bo_cond_selectusers_overrideconditioncheckbox',
                get_string('overrideconditioncheckbox', 'mod_booking')
            );
            $mform->hideIf('bo_cond_selectusers_overrideconditioncheckbox', 'bo_cond_selectusers_restrict', 'notchecked');

            $overrideoperators = [
                'OR' => get_string('overrideoperator:or', 'mod_booking'),
                'AND' => get_string('overrideoperator:and', 'mod_booking'),
            ];
            $mform->addElement(
                'select',
                'bo_cond_selectusers_overrideoperator',
                get_string('overrideoperator', 'mod_booking'),
                $overrideoperators
            );
            $mform->hideIf(
                'bo_cond_selectusers_overrideoperator',
                'bo_cond_selectusers_overrideconditioncheckbox',
                'notchecked'
            );

            $overrideconditions = bo_info::get_conditions(MOD_BOOKING_CONDPARAM_CANBEOVERRIDDEN);
            $overrideconditionsarray = [];
            foreach ($overrideconditions as $overridecondition) {
                // We do not combine conditions with each other.
                if ($overridecondition->id == $this->id) {
                    continue;
                }

                // Remove the namespace from classname.
                $fullclassname = get_class($overridecondition); // With namespace.
                $classnameparts = explode('\\', $fullclassname);
                $shortclassname = end($classnameparts); // Without namespace.
                $shortclassname = str_replace("_", "", $shortclassname); // Remove underscroll.
                $overrideconditionsarray[$overridecondition->id] =
                    get_string('bocond' . $shortclassname, 'mod_booking');
            }

            // Check for json conditions that might have been saved before.
            if (!empty($optionid) && $optionid > 0) {
                $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
                if (!empty($settings->availability)) {
                    $jsonconditions = json_decode($settings->availability);
                    if (!empty($jsonconditions)) {
                        foreach ($jsonconditions as $jsoncondition) {
                            $currentclassname = $jsoncondition->class;
                            $currentcondition = $currentclassname::instance();
                            // Currently conditions of the same type cannot be combined with each other.
                            if (
                                $jsoncondition->id != $this->id
                                && isset($currentcondition->overridable)
                                && ($currentcondition->overridable == true)
                            ) {
                                $overrideconditionsarray[$jsoncondition->id] = get_string('bocond' .
                                    str_replace("_", "", $jsoncondition->name), 'mod_booking');
                            }
                        }
                    }
                }
            }

            $options = [
                'noselectionstring' => get_string('choose...', 'mod_booking'),
                'tags' => false,
                'multiple' => true,
            ];
            $mform->addElement(
                'autocomplete',
                'bo_cond_selectusers_overridecondition',
                get_string('overridecondition', 'mod_booking'),
                $overrideconditionsarray,
                $options
            );
            $mform->hideIf(
                'bo_cond_selectusers_overridecondition',
                'bo_cond_selectusers_overrideconditioncheckbox',
                'notchecked'
            );
        } else {
            // No PRO license is active.
            $mform->addElement(
                'static',
                'static:selectusers',
                get_string('bocondselectusersrestrict', 'mod_booking'),
                get_string('proversiononly', 'mod_booking')
            );
        }

        $mform->addElement(
            'html',
            '<div id="bo_cond_selectusers_restrict_hr" class="d-flex justify-content-end"><hr class="w-75"/></div>'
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
        return [];
    }

    /**
     * Returns a condition object which is needed to create the condition JSON.
     *
     * @param stdClass $fromform
     * @return stdClass|null the object for the JSON
     */
    public function get_condition_object_for_json(stdClass $fromform): stdClass {

        $conditionobject = new stdClass();

        if (
            !empty($fromform->bo_cond_selectusers_restrict)
            && (
                !empty($fromform->bo_cond_selectusers_userids)
                || self::removeafterbooking_from_form($fromform)
            )
        ) {
            // Remove the namespace from classname.
            $classname = __CLASS__;
            $classnameparts = explode('\\', $classname);
            $shortclassname = end($classnameparts); // Without namespace.

            $conditionobject->id = $this->id;
            $conditionobject->name = $shortclassname;
            $conditionobject->class = $classname;
            $conditionobject->userids = array_values((array)($fromform->bo_cond_selectusers_userids ?? []));
            if (self::removeafterbooking_from_form($fromform)) {
                $conditionobject->removeafterbooking = 1;
            }

            if (!empty($fromform->bo_cond_selectusers_overrideconditioncheckbox)) {
                $conditionobject->overrides = $fromform->bo_cond_selectusers_overridecondition;
                $conditionobject->overrideoperator = $fromform->bo_cond_selectusers_overrideoperator;
            }
        }
        // Might be an empty object.
        return $conditionobject;
    }

    /**
     * The HTML attributes that tell the user search of the list which users it must not suggest.
     *
     * Users who are booked or on the waiting list of the option need no permission to book any more,
     * so the search (mod_booking/form_users_selector) leaves them out. A new option has no bookings yet.
     *
     * @param int $optionid
     * @return array attributes for the autocomplete element
     */
    public static function search_attributes(int $optionid): array {
        return $optionid > 0 ? ['data-excludebookedoptionid' => $optionid] : [];
    }

    /**
     * SQL returning the ids of the users who already hold a place in the option: booked or on the waiting list.
     *
     * Reservations in the shopping cart and the notification list do not count:
     * these users still need to be on the list to complete their booking.
     *
     * @param int $optionid
     * @return array SQL and its params
     */
    public static function booked_users_sql(int $optionid): array {
        $sql = "SELECT ba.userid
                  FROM {booking_answers} ba
                 WHERE ba.optionid = :excludebookedoptionid
                       AND ba.waitinglist IN (:excludestatusbooked, :excludestatuswaitinglist)";
        return [$sql, [
            'excludebookedoptionid' => $optionid,
            'excludestatusbooked' => MOD_BOOKING_STATUSPARAM_BOOKED,
            'excludestatuswaitinglist' => MOD_BOOKING_STATUSPARAM_WAITINGLIST,
        ]];
    }

    /**
     * Whether the site allows removing users from the list once they have booked.
     *
     * This only makes the setting available. Whether an option removes its users is decided per option.
     *
     * @return bool
     *
     */
    public static function remove_after_booking_enabled(): bool {
        return !empty(get_config('booking', 'selectusersremoveafterbooking'));
    }

    /**
     * Whether the stored select users condition of the option removes users once they have booked.
     *
     * @param int $optionid
     *
     * @return bool
     *
     */
    public static function stored_removeafterbooking(int $optionid): bool {
        if (empty($optionid)) {
            return false;
        }
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        return self::json_removeafterbooking($settings->availability ?? '');
    }

    /**
     * Whether the select users condition in the given availability JSON removes users once they have booked.
     *
     * @param string $availability
     *
     * @return bool
     *
     */
    private static function json_removeafterbooking(string $availability): bool {
        $conditions = json_decode($availability);
        if (!is_array($conditions)) {
            return false;
        }
        foreach ($conditions as $condition) {
            if ((int)($condition->id ?? 0) === MOD_BOOKING_BO_COND_JSON_SELECTUSERS) {
                return !empty($condition->removeafterbooking);
            }
        }
        return false;
    }

    /**
     * The value of the setting for a form save.
     *
     * If the submitted data does not contain the setting, as with imports, web services or the wizard,
     * the stored value is kept instead of being silently dropped.
     *
     * @param stdClass $fromform
     *
     * @return bool
     *
     */
    public static function removeafterbooking_from_form(stdClass $fromform): bool {
        if (isset($fromform->bo_cond_selectusers_removeafterbooking)) {
            return !empty($fromform->bo_cond_selectusers_removeafterbooking);
        }
        return self::stored_removeafterbooking((int)($fromform->id ?? 0));
    }

    /**
     * Removes a user who has just booked from the list of users allowed to book.
     *
     * Called by the observer of the booked event. Only active if the site allows it and the option has
     * ticked "Remove users from the list once they have booked". The list may end up empty, which then
     * blocks everyone. The removal does not go through the option form, so it sends no change
     * notification. The selectusers_user_removed event records it.
     *
     * @param int $optionid
     * @param int $userid
     *
     * @return bool true if the user was removed from the list
     *
     */
    public static function remove_booked_user(int $optionid, int $userid): bool {
        global $DB, $USER;

        if (!self::remove_after_booking_enabled()) {
            return false;
        }

        // Read the stored JSON, not the cache, so a cached older version is never written back.
        $conditions = json_decode((string)$DB->get_field('booking_options', 'availability', ['id' => $optionid]));
        foreach ((array)$conditions as $condition) {
            if (
                (int)($condition->id ?? 0) !== MOD_BOOKING_BO_COND_JSON_SELECTUSERS
                || empty($condition->removeafterbooking)
            ) {
                continue;
            }
            $userids = (array)($condition->userids ?? []);
            $remaining = array_values(array_filter($userids, fn($id) => (int)$id !== $userid));
            if (count($remaining) === count($userids)) {
                return false;
            }
            $condition->userids = $remaining;
            $DB->set_field('booking_options', 'availability', json_encode($conditions), ['id' => $optionid]);
            booking_option::purge_cache_for_option($optionid);

            $cmid = singleton_service::get_instance_of_booking_option_settings($optionid)->cmid;
            selectusers_user_removed::create([
                'objectid' => $optionid,
                'context' => context_module::instance($cmid),
                'userid' => $USER->id,
                'relateduserid' => $userid,
                'other' => ['cmid' => $cmid],
            ])->trigger();
            return true;
        }
        return false;
    }

    /**
     * Set default values to be shown in form when loaded from DB.
     * @param stdClass $defaultvalues the default values
     * @param stdClass $acdefault the condition object from JSON
     */
    public function set_defaults(stdClass &$defaultvalues, stdClass $acdefault) {

        if (!empty($acdefault->userids) || !empty($acdefault->removeafterbooking)) {
            $defaultvalues->bo_cond_selectusers_restrict = "1";
            $defaultvalues->bo_cond_selectusers_userids = $acdefault->userids ?? [];
            $defaultvalues->bo_cond_selectusers_removeafterbooking = empty($acdefault->removeafterbooking) ? "0" : "1";
        }
        if (!empty($acdefault->overrides)) {
            $defaultvalues->bo_cond_selectusers_overrideconditioncheckbox = "1";
            $defaultvalues->bo_cond_selectusers_overridecondition = $acdefault->overrides;
            $defaultvalues->bo_cond_selectusers_overrideoperator = $acdefault->overrideoperator;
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
        global $DB;
        if ($isavailable) {
            $description = $full ? get_string('bocondselectusersfullavailable', 'mod_booking') :
                get_string('bocondselectusersavailable', 'mod_booking');
        } else {
            if (!$this->customsettings) {
                // This description can only works with the right custom settings.
                $availabilityarray = json_decode($settings->availability);

                foreach ($availabilityarray as $availability) {
                    if (strpos($availability->class, 'selectusers') > 0) {
                        $this->customsettings = (object)$availability;
                    }
                }
            }

            // An emptied list, kept by "Remove users from the list once they have booked", names nobody.
            $allowedusersstring = '';
            if ($full && !empty($this->customsettings->userids)) {
                // Get a string of all users who are allowed to book.
                $allowedusersstringarr = [];
                foreach ($this->customsettings->userids as $uid) {
                    if ($currentuser = singleton_service::get_instance_of_user($uid)) {
                        $allowedusersstringarr[] = "$currentuser->firstname $currentuser->lastname (UserID: $currentuser->id)";
                    }
                }
                $allowedusersstring = implode(', ', $allowedusersstringarr);
            }

            $description = $full ? get_string(
                'bocondselectusersfullnotavailable',
                'mod_booking',
                $allowedusersstring
            ) :
                get_string('bocondselectusersnotavailable', 'mod_booking');
        }
        return $description;
    }
}
