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
 * DynamicForm that edits one of the participant's own user-defined slots (date, start, duration).
 *
 * Opened as a ModalForm from the day timeline (mod_booking/slotbooking/own_slot_dialog). The
 * booked slot is always read from the booking answer itself, never trusted from the page, so a
 * calendar that is out of date cannot address a slot that no longer exists. The change goes
 * through slot_update_service like the "Update booking" editor: ownership, opt-in, change deadline
 * and availability are enforced there, a price difference is refunded or put into the cart.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\form\condition;

use context;
use context_module;
use context_system;
use core_form\dynamic_form;
use mod_booking\local\slotbooking\slot_mover;
use mod_booking\local\slotbooking\slot_update_service;
use mod_booking\permissions;
use mod_booking\singleton_service;
use moodle_exception;
use moodle_url;
use stdClass;

/**
 * Self-service edit of one own booked user-defined slot.
 */
class own_slot_form extends dynamic_form {
    /** @var float Price deltas below this absolute value are treated as price-neutral. */
    private const PRICE_EPSILON = 0.005;

    /**
     * Form definition: the booked slot as text, then date, start and duration of the new slot.
     *
     * @return void
     */
    public function definition(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/booking/lib.php');

        $mform = $this->_form;
        $optionid = (int)($this->_ajaxformdata['id'] ?? 0);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;
        [$start, $end] = $this->get_current_slot();

        $mform->addElement('hidden', 'id', $optionid);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'baid', 0);
        $mform->setType('baid', PARAM_INT);
        // The booked slot as currently stored (see get_current_slot()); the dialog's delete uses it.
        $mform->addElement('hidden', 'slotkey', '');
        $mform->setType('slotkey', PARAM_RAW_TRIMMED);
        // The same slot as text, for the dialog's delete confirmation.
        $mform->addElement('hidden', 'slotlabel', '');
        $mform->setType('slotlabel', PARAM_TEXT);

        $mform->addElement(
            'static',
            'currentbooking',
            '',
            get_string('slot_own_edit_current', 'mod_booking', self::range_label($start, $end))
        );

        $mform->addElement('date_selector', 'slotdate', get_string('slot_own_date', 'mod_booking'));

        $mform->addElement(
            'select',
            'slottime',
            get_string('slot_custom_start', 'mod_booking'),
            self::get_start_time_options($config, userdate($start, '%H:%M'))
        );

        $durations = slotbooking_form::get_custom_duration_options($config);
        // A booking made under an older configuration keeps its duration selectable.
        if (!array_key_exists($end - $start, $durations)) {
            $durations[$end - $start] = format_time($end - $start);
            ksort($durations);
        }
        // Shortening not allowed (setting booking/slot_allow_shortening, #1712; unset = allowed): offer
        // only the booked duration and longer ones; slot_update_service enforces the same rule.
        if (get_config('booking', 'slot_allow_shortening') === '0' && $end > $start) {
            $booked = $end - $start;
            $durations = array_filter($durations, static fn($seconds): bool => (int)$seconds >= $booked, ARRAY_FILTER_USE_KEY);
        }
        $mform->addElement('select', 'slotduration', get_string('slot_custom_duration', 'mod_booking'), $durations);
        $mform->setType('slotduration', PARAM_INT);

        // Priced options: a price change needs the user's explicit consent (see validation()).
        if (!empty($settings->jsonobject->useprice)) {
            $mform->addElement('advcheckbox', 'confirmprice', '', get_string('slot_own_confirmprice', 'mod_booking'));
        }
    }

    /**
     * Context: the system context, as for the booking forms (slotbooking_form) - users who booked
     * via a shortcode list may lack course access. Access is checked per booking below.
     *
     * @return context
     */
    protected function get_context_for_dynamic_submission(): context {
        return context_system::instance();
    }

    /**
     * Access: the user's own booking, booking context access and the self-service capability.
     *
     * @return void
     */
    protected function check_access_for_dynamic_submission(): void {
        global $DB, $USER;

        $optionid = (int)($this->_ajaxformdata['id'] ?? 0);
        $baid = (int)($this->_ajaxformdata['baid'] ?? 0);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        permissions::validate_context_for_booking((int)($settings->cmid ?? 0));
        require_capability('mod/booking:moveslotsself', context_module::instance((int)$settings->cmid));

        $answer = $DB->get_record('booking_answers', ['id' => $baid, 'optionid' => $optionid], '*', MUST_EXIST);
        if ((int)$answer->userid !== (int)$USER->id) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }
    }

    /**
     * Pre-fill date, start and duration from the booked slot.
     *
     * @return void
     */
    public function set_data_for_dynamic_submission(): void {
        [$start, $end] = $this->get_current_slot();

        $data = new stdClass();
        $data->id = (int)($this->_ajaxformdata['id'] ?? 0);
        $data->baid = (int)($this->_ajaxformdata['baid'] ?? 0);
        $data->slotkey = $start . ':' . $end;
        $data->slotlabel = self::range_label($start, $end);
        $data->slotdate = $start;
        $data->slottime = userdate($start, '%H:%M');
        $data->slotduration = $end - $start;
        $data->confirmprice = 0;
        $this->set_data($data);
    }

    /**
     * Validation: the user-defined slot rules, then the update plan (availability, deadline,
     * cancellation policy) and, for priced options, the consent to a price change.
     *
     * @param array $data form data
     * @param array $files files
     * @return array
     */
    public function validation($data, $files): array {
        global $USER;

        $errors = parent::validation($data, $files);
        $optionid = (int)$data['id'];
        $baid = (int)$data['baid'];
        $slotkey = (string)$data['slotkey'];
        $start = self::to_timestamp((int)$data['slotdate'], (string)$data['slottime']);
        $duration = (int)$data['slotduration'];

        if ($start . ':' . ($start + $duration) === $slotkey) {
            return $errors;
        }

        $rangeerror = slotbooking_form::validate_userdefined_range($optionid, $start, $duration);
        if ($rangeerror !== '') {
            $errors['slottime'] = get_string($rangeerror, 'mod_booking');
            return $errors;
        }

        try {
            $plan = slot_update_service::plan(
                $optionid,
                $baid,
                (int)$USER->id,
                self::replace_key($optionid, $baid, $slotkey, $start . ':' . ($start + $duration))
            );
        } catch (moodle_exception $e) {
            $errors['slottime'] = $e->getMessage();
            return $errors;
        }
        if (!empty($plan['errors'])) {
            $errors['slottime'] = get_string((string)reset($plan['errors']), 'mod_booking');
            return $errors;
        }

        $delta = (float)$plan['netdelta'];
        if (abs($delta) >= self::PRICE_EPSILON && empty($data['confirmprice'])) {
            $currency = (string)(get_config('local_shopping_cart', 'globalcurrency') ?: '');
            $errors[array_key_exists('confirmprice', $data) ? 'confirmprice' : 'slottime'] = get_string(
                'slot_own_edit_price_confirm',
                'mod_booking',
                trim(sprintf('%+.2f %s', $delta, $currency))
            );
        }

        return $errors;
    }

    /**
     * Commit the change through slot_update_service.
     *
     * @return array{status: string, mode: string, pricedelta: float}
     */
    public function process_dynamic_submission(): array {
        global $USER;

        $data = $this->get_data();
        $start = self::to_timestamp((int)$data->slotdate, (string)$data->slottime);
        $newkey = $start . ':' . ($start + (int)$data->slotduration);
        if ($newkey === (string)$data->slotkey) {
            return ['status' => 'nochange', 'mode' => '', 'pricedelta' => 0.0];
        }

        $outcome = slot_update_service::apply(
            (int)$data->id,
            (int)$data->baid,
            (int)$USER->id,
            self::replace_key((int)$data->id, (int)$data->baid, (string)$data->slotkey, $newkey)
        );

        return [
            'status' => 'committed',
            'mode' => (string)$outcome['mode'],
            'pricedelta' => (float)$outcome['pricedelta'],
        ];
    }

    /**
     * Page URL: the option's booking page.
     *
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        $optionid = (int)($this->_ajaxformdata['id'] ?? 0);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        return new moodle_url('/mod/booking/optionview.php', ['cmid' => $settings->cmid, 'optionid' => $optionid]);
    }

    /**
     * The booked slot as stored on the answer.
     *
     * The page passes the key it knows. When that key is no longer on the answer (the booking was
     * changed in another tab or by a manager) and the answer holds exactly one slot, that slot is
     * the one meant; otherwise the user is told the booking has changed.
     *
     * @return array{0: int, 1: int} start and end
     */
    private function get_current_slot(): array {
        $optionid = (int)($this->_ajaxformdata['id'] ?? 0);
        $baid = (int)($this->_ajaxformdata['baid'] ?? 0);
        $slotkey = (string)($this->_ajaxformdata['slotkey'] ?? '');

        $currentkeys = slot_mover::get_move_context($optionid, $baid)['currentslotkeys'];
        if (!in_array($slotkey, $currentkeys, true)) {
            if (count($currentkeys) !== 1) {
                throw new moodle_exception('slot_own_changed', 'mod_booking');
            }
            $slotkey = reset($currentkeys);
        }

        return array_map('intval', explode(':', $slotkey, 2));
    }

    /**
     * The answer's slot keys with one slot swapped for the new one; the other slots stay.
     *
     * @param int $optionid booking option id
     * @param int $baid booking answer id
     * @param string $oldkey slot key to replace
     * @param string $newkey new slot key
     * @return array<int, string>
     */
    private static function replace_key(int $optionid, int $baid, string $oldkey, string $newkey): array {
        $currentkeys = slot_mover::get_move_context($optionid, $baid)['currentslotkeys'];
        if (!in_array($oldkey, $currentkeys, true)) {
            throw new moodle_exception('slot_own_changed', 'mod_booking');
        }
        return array_map(static fn(string $key): string => $key === $oldkey ? $newkey : $key, $currentkeys);
    }

    /**
     * Start timestamp from the date selector (user's midnight) and an "HH:MM" start time.
     *
     * Built from the calendar date rather than by adding seconds to midnight, so a start on a day
     * with a DST change lands on the chosen wall-clock time.
     *
     * @param int $date date selector value
     * @param string $time HH:MM
     * @return int
     */
    private static function to_timestamp(int $date, string $time): int {
        $day = usergetdate($date);
        [$hours, $minutes] = array_map('intval', explode(':', $time . ':0', 3));
        return make_timestamp((int)$day['year'], (int)$day['mon'], (int)$day['mday'], $hours, $minutes);
    }

    /**
     * Start time choices from opening to closing time, one per start interval.
     *
     * @param object|null $config slot config
     * @param string $current the booked start time, always offered
     * @return array<string, string>
     */
    private static function get_start_time_options(?object $config, string $current): array {
        $toseconds = static function (string $time): int {
            [$hours, $minutes] = array_map('intval', explode(':', $time . ':0', 3));
            return $hours * HOURSECS + $minutes * MINSECS;
        };
        $opening = $toseconds((string)($config->opening_time ?? '08:00'));
        $closing = $toseconds((string)($config->closing_time ?? '18:00'));
        $step = max(1, (int)($config->slot_start_interval_minutes ?? 30)) * MINSECS;

        $options = [$current => $current];
        for ($seconds = $opening; $seconds < $closing; $seconds += $step) {
            $value = sprintf('%02d:%02d', intdiv($seconds, HOURSECS), intdiv($seconds % HOURSECS, MINSECS));
            $options[$value] = $value;
        }
        ksort($options);
        return $options;
    }

    /**
     * The booked range as text.
     *
     * @param int $start
     * @param int $end
     * @return string
     */
    private static function range_label(int $start, int $end): string {
        $format = get_string('strftimedatetimeshort', 'langconfig');
        return userdate($start, $format) . ' - ' . userdate($end, $format);
    }
}
