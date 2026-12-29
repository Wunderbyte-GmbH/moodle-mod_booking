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
 * Booking policy condition.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\bo_availability\conditions;

use cache;
use context_module;
use context_system;
use mod_booking\bo_availability\bo_condition;
use mod_booking\bo_availability\bo_info;
use mod_booking\booking_option_settings;
use mod_booking\hook\booking_policy;
use mod_booking\hook\booking_policy_accepted;
use mod_booking\singleton_service;
use MoodleQuickForm;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Base class for a single bo availability condition.
 *
 * All bo condition types must extend this class.
 *
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bookingpolicy implements bo_condition {
    /** @var int $id Standard Conditions have hardcoded ids. */
    public $id = MOD_BOOKING_BO_COND_BOOKINGPOLICY;

    /** @var bool $overwrittenbybillboard Indicates if the condition can be overwritten by the billboard. */
    public $overwrittenbybillboard = true;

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
        return false; // Hardcoded condition.
    }

    /**
     * Needed to see if it shows up in mform.
     * @return bool
     */
    public function is_shown_in_mform(): bool {
        return false;
    }

    /**
     * Returns the name of the condition.
     *
     * @return string
     *
     */
    public function get_name(): string {
        return get_string(identifier: 'bocondbookingpolicy', component: 'mod_booking');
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

        global $USER;

        // This is the return value. Not available to begin with.
        $isavailable = false;

        $bosettings = singleton_service::get_instance_of_booking_settings_by_cmid($settings->cmid);

        if (
            $USER->id != $userid
            || (empty($bosettings->bookingpolicy) && !self::ask($settings, $userid)->has_policy())
        ) {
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

        // The user might have accepted the booking policy for this booking option already.
        // The conditions cache holds what was ticked.
        $data = cache::make('mod_booking', 'conditionforms')->get(self::cachekey((int)$userid, (int)$settings->id));
        if (!$data) {
            return true;
        }

        $bosettings = singleton_service::get_instance_of_booking_settings_by_cmid($settings->cmid);
        if (!empty($bosettings->bookingpolicy) && empty($data->bookingpolicy_checkbox)) {
            return true;
        }

        // Terms of another plugin have to be accepted in their current version.
        $policy = self::ask($settings, (int)$userid);
        return $policy->has_policy() && ($data->policyreference ?? '') !== $policy->get_reference();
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
    public function get_description(
        booking_option_settings $settings,
        $userid = null,
        $full = false,
        $not = false
    ): array {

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
     * @return void
     */
    public function add_condition_to_mform(MoodleQuickForm &$mform, int $optionid = 0) {
        // Do nothing.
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
        global $PAGE;

        $dataarray['data'] = [
            'optionid' => $optionid,
        ];

        $returnarray = [
            // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
            /* 'json' => $jsonstring, */
            'data' => [$dataarray],
            'template' => 'mod_booking/condition/bookingpolicy',
            'buttontype' => 1, // This means that the continue button is disabled.
        ];

        return $returnarray;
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
        int $userid = 0,
        bool $full = false,
        bool $not = false,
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
            $description = $full ? get_string('bocondalreadybookedfullavailable', 'mod_booking') :
                get_string('bocondalreadybookedavailable', 'mod_booking');
        } else {
            $description = $full ? get_string('bocondalreadybookedfullnotavailable', 'mod_booking') :
                get_string('bocondalreadybookednotavailable', 'mod_booking');
        }
        return $description;
    }

    /**
     * Asks other plugins for terms to accept, through the hook booking_policy.
     *
     * @param booking_option_settings $settings
     * @param int $userid
     * @return booking_policy
     */
    public static function ask(booking_option_settings $settings, int $userid): booking_policy {
        $hook = new booking_policy(
            (int)$settings->id,
            context_module::instance((int)$settings->cmid),
            $userid,
            (new priceisset())->is_available($settings, $userid)
        );
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook;
    }

    /**
     * Key of what a user ticked for an option in the cache conditionforms.
     *
     * @param int $userid
     * @param int $optionid
     * @return string
     */
    public static function cachekey(int $userid, int $optionid): string {
        return $userid . '_' . $optionid . '_bookingpolicy';
    }

    /**
     * Tells other plugins that their terms were accepted with this booking. They have to be accepted anew for the
     * next booking.
     *
     * @param int $optionid
     * @param int $userid User who is booked.
     * @param int $answerid Id of the booking.
     */
    public static function report_acceptance(int $optionid, int $userid, int $answerid): void {
        global $USER;
        // Somebody else who books for the user has not accepted anything.
        if ($answerid <= 0 || (int)$USER->id !== $userid) {
            return;
        }
        $cache = cache::make('mod_booking', 'conditionforms');
        $key = self::cachekey($userid, $optionid);
        $data = $cache->get($key);
        if (!$data || empty($data->policyreference)) {
            return;
        }
        $cache->delete($key);
        \core\di::get(\core\hook\manager::class)->dispatch(
            new booking_policy_accepted($data->policyreference, $optionid, $answerid, $userid, (int)$data->timeaccepted)
        );
    }
}
