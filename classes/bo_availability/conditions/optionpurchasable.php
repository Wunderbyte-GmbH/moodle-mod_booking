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

namespace mod_booking\bo_availability\conditions;

use context_module;
use context_system;
use mod_booking\bo_availability\bo_condition;
use mod_booking\bo_availability\bo_info;
use mod_booking\booking_option_settings;
use mod_booking\hook\option_purchasable;
use MoodleQuickForm;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Hard condition: plugins can block an option through the hook option_purchasable, e.g. while its seller may not sell.
 *
 * Without a callback the condition is always met.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class optionpurchasable implements bo_condition {
    /** @var int $id Id of this condition. */
    public $id = MOD_BOOKING_BO_COND_OPTIONPURCHASABLE;

    /** @var bool $overwrittenbybillboard Indicates if the condition can be overwritten by the billboard. */
    public $overwrittenbybillboard = false;

    /**
     * Get the condition id.
     *
     * @return int
     */
    public function get_id(): int {
        return $this->id;
    }

    /**
     * Needed to see if class can take JSON.
     *
     * @return bool
     */
    public function is_json_compatible(): bool {
        return false;
    }

    /**
     * Needed to see if it shows up in mform.
     *
     * @return bool
     */
    public function is_shown_in_mform(): bool {
        return false;
    }

    /**
     * Name of the condition.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('bocondoptionpurchasable', 'mod_booking');
    }

    /**
     * Whether the condition can be skipped.
     *
     * @return bool
     */
    public function is_skippable(): bool {
        return false;
    }

    /**
     * Whether the option may be booked, asked through the hook option_purchasable.
     *
     * @param booking_option_settings $settings Item we're checking
     * @param int $userid User ID to check availability for
     * @param bool $not Set true if we are inverting the condition
     * @return bool True if available
     */
    public function is_available(booking_option_settings $settings, int $userid, bool $not = false): bool {
        $isavailable = $this->ask($settings, $userid)->is_purchasable();
        return $not ? !$isavailable : $isavailable;
    }

    /**
     * No SQL filter: options stay visible in lists.
     *
     * @param int $userid
     * @param array $params
     * @return array
     */
    public function return_sql(int $userid = 0, &$params = []): array {
        return ['', '', '', [], ''];
    }

    /**
     * The condition blocks booking, except for users who may override conditions.
     *
     * @param booking_option_settings $settings Item we're checking
     * @param int $userid User ID to check availability for
     * @return bool
     */
    public function hard_block(booking_option_settings $settings, $userid): bool {
        return !has_capability('mod/booking:overrideboconditions', context_system::instance());
    }

    /**
     * Availability and the text shown instead of the booking button.
     *
     * @param booking_option_settings $settings Item we're checking
     * @param int|null $userid User ID to check availability for
     * @param bool $full Set true if this is the 'full information' view
     * @param bool $not Set true if we are inverting the condition
     * @return array availability, description, prepage, button type
     */
    public function get_description(booking_option_settings $settings, $userid = null, $full = false, $not = false): array {
        global $USER;
        $userid = (int)($userid ?: $USER->id);
        $hook = $this->ask($settings, $userid);
        $isavailable = $not ? !$hook->is_purchasable() : $hook->is_purchasable();

        $description = '';
        if (!$isavailable) {
            $description = $this->get_description_string($hook->get_reason(), $settings);
        }
        // A strong alert: teachers who may book for others cannot override it either, no money for a blocked seller.
        return [$isavailable, $description, MOD_BOOKING_BO_PREPAGE_NONE, MOD_BOOKING_BO_BUTTON_JUSTMYALERT];
    }

    /**
     * Nothing to add to the option form.
     *
     * @param MoodleQuickForm $mform
     * @param int $optionid
     * @return void
     */
    public function add_condition_to_mform(MoodleQuickForm &$mform, int $optionid = 0) {
    }

    /**
     * No prepage.
     *
     * @param int $optionid
     * @param int $userid optional user id
     * @return array
     */
    public function render_page(int $optionid, int $userid = 0) {
        return [];
    }

    /**
     * Renders the text in place of the booking button.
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
        global $USER;
        $userid = $userid ?: (int)$USER->id;
        $label = $this->get_description_string($this->ask($settings, $userid)->get_reason(), $settings);
        return bo_info::render_button($settings, $userid, $label, 'alert alert-warning', true, $fullwidth, 'alert', 'option');
    }

    /**
     * Text shown when the option cannot be booked: the billboard, the reason from the hook or the general text.
     *
     * @param string $reason Reason from the hook, empty for the general text.
     * @param booking_option_settings $settings
     * @return string
     */
    private function get_description_string(string $reason, booking_option_settings $settings): string {
        if ($this->overwrittenbybillboard && !empty($desc = bo_info::apply_billboard($this, $settings))) {
            return $desc;
        }
        return $reason !== '' ? $reason : get_string('bocondoptionpurchasablenotavailable', 'mod_booking');
    }

    /**
     * Asks the callbacks of option_purchasable.
     *
     * @param booking_option_settings $settings
     * @param int $userid
     * @return option_purchasable
     */
    private function ask(booking_option_settings $settings, int $userid): option_purchasable {
        $hook = new option_purchasable((int)$settings->id, context_module::instance((int)$settings->cmid), $userid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        return $hook;
    }
}
