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
 * DynamicForm that extends one of the participant's own user-defined slots: same start, later end.
 *
 * Opened as a ModalForm (mod_booking/slotbooking/extend_dialog) from the day timeline or from any
 * page that lists the user's bookings. It works while the slot is running. The booked slot is read
 * from the booking answer, the possible new ends come from slot_extension, and the change goes
 * through slot_update_service like the other self-service updates.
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
use mod_booking\local\slotbooking\slot_extension;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_update_service;
use mod_booking\permissions;
use mod_booking\singleton_service;
use moodle_exception;
use moodle_url;
use stdClass;

/**
 * Self-service extension of one own booked user-defined slot.
 */
class extend_slot_form extends dynamic_form {
    /** @var float Price deltas below this absolute value are treated as price-neutral. */
    private const PRICE_EPSILON = 0.005;

    /**
     * Form definition: what is booked, the possible new ends and, for each, what changes.
     *
     * @return void
     */
    public function definition(): void {
        global $OUTPUT;

        $mform = $this->_form;
        $optionid = (int)($this->_ajaxformdata['id'] ?? 0);
        [$answer, $start, $end] = $this->get_current_slot();
        $data = slot_extension::export_for_template($optionid, $answer, $start, $end);

        $mform->addElement('hidden', 'id', $optionid);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'baid', 0);
        $mform->setType('baid', PARAM_INT);
        $mform->addElement('hidden', 'slotkey', '');
        $mform->setType('slotkey', PARAM_RAW_TRIMMED);

        $mform->addElement('html', $OUTPUT->render_from_template('mod_booking/slotbooking/booking_extension', $data));

        if (empty($data['choices'])) {
            return;
        }
        $choices = [];
        foreach ($data['choices'] as $choice) {
            $choices[$choice['value']] = $choice['end']['time'] . ' (' . $choice['step'] . ')'
                . ($choice['end']['date'] === $data['oldend']['date'] ? '' : ', ' . $choice['end']['date']);
        }
        $mform->addElement('select', 'newend', get_string('slot_extend_newend', 'mod_booking'), $choices);
        $mform->setType('newend', PARAM_INT);

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (!empty($settings->jsonobject->useprice)) {
            $mform->addElement('advcheckbox', 'confirmprice', '', get_string('slot_own_confirmprice', 'mod_booking'));
        }
    }

    /**
     * Context: the system context, as for the other slot forms; access is checked per booking.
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
     * Pre-select the requested new end (e.g. from a selection in the calendar), else the first one.
     *
     * @return void
     */
    public function set_data_for_dynamic_submission(): void {
        [, $start, $end] = $this->get_current_slot();
        $data = new stdClass();
        $data->id = (int)($this->_ajaxformdata['id'] ?? 0);
        $data->baid = (int)($this->_ajaxformdata['baid'] ?? 0);
        $data->slotkey = $start . ':' . $end;
        $requested = (int)($this->_ajaxformdata['newend'] ?? 0);
        if ($requested > 0) {
            $data->newend = $requested;
        }
        $data->confirmprice = 0;
        $this->set_data($data);
    }

    /**
     * Validation: the new end must still be possible, then the update plan and the price consent.
     *
     * @param array $data form data
     * @param array $files files
     * @return array
     */
    public function validation($data, $files): array {
        global $USER;

        $errors = parent::validation($data, $files);
        $optionid = (int)$data['id'];
        [$answer, $start, $end] = $this->get_current_slot();
        $newend = (int)($data['newend'] ?? 0);

        $possible = array_column(slot_extension::get_options($optionid, $answer, $start, $end), 'end');
        if (!in_array($newend, $possible, true)) {
            $errors['newend'] = get_string('slot_update_unavailable', 'mod_booking');
            return $errors;
        }

        try {
            $plan = slot_update_service::plan($optionid, (int)$answer->id, (int)$USER->id, $this->new_keys($start, $end, $newend));
        } catch (moodle_exception $e) {
            $errors['newend'] = $e->getMessage();
            return $errors;
        }
        if (!empty($plan['errors'])) {
            $errors['newend'] = get_string((string)reset($plan['errors']), 'mod_booking');
            return $errors;
        }

        $delta = (float)$plan['netdelta'];
        if (abs($delta) >= self::PRICE_EPSILON && empty($data['confirmprice'])) {
            $currency = (string)(get_config('local_shopping_cart', 'globalcurrency') ?: '');
            $errors[array_key_exists('confirmprice', $data) ? 'confirmprice' : 'newend'] = get_string(
                'slot_own_edit_price_confirm',
                'mod_booking',
                trim(sprintf('%+.2f %s', $delta, $currency))
            );
        }
        return $errors;
    }

    /**
     * Commit the extension through slot_update_service.
     *
     * @return array{status: string, mode: string, pricedelta: float, newend: int, newendlabel: string}
     */
    public function process_dynamic_submission(): array {
        global $USER;

        $data = $this->get_data();
        [$answer, $start, $end] = $this->get_current_slot();
        $outcome = slot_update_service::apply(
            (int)$data->id,
            (int)$answer->id,
            (int)$USER->id,
            $this->new_keys($start, $end, (int)$data->newend)
        );
        return [
            'status' => 'committed',
            'mode' => (string)$outcome['mode'],
            'pricedelta' => (float)$outcome['pricedelta'],
            'newend' => (int)$data->newend,
            'newendlabel' => slot_extension::end_label((int)$data->newend),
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
     * The answer and the booked slot as stored on it.
     *
     * The page passes the key it knows; when that slot was changed meanwhile and the answer holds
     * exactly one slot, that slot is meant (like own_slot_form).
     *
     * @return array{0: stdClass, 1: int, 2: int} answer, start, end
     */
    private function get_current_slot(): array {
        global $DB;

        $optionid = (int)($this->_ajaxformdata['id'] ?? 0);
        $baid = (int)($this->_ajaxformdata['baid'] ?? 0);
        $slotkey = (string)($this->_ajaxformdata['slotkey'] ?? '');

        $answer = $DB->get_record('booking_answers', ['id' => $baid, 'optionid' => $optionid], '*', MUST_EXIST);
        $currentkeys = self::slot_keys($answer);
        if (!in_array($slotkey, $currentkeys, true)) {
            if (count($currentkeys) !== 1) {
                throw new moodle_exception('slot_own_changed', 'mod_booking');
            }
            $slotkey = reset($currentkeys);
        }
        [$start, $end] = array_map('intval', explode(':', $slotkey, 2));
        return [$answer, $start, $end];
    }

    /**
     * Keys ("start:end") of the slots booked on the answer.
     *
     * @param stdClass $answer
     * @return array<int, string>
     */
    private static function slot_keys(stdClass $answer): array {
        $keys = [];
        foreach ((slot_answer::get_slot_data($answer)['slots'] ?? []) as $slot) {
            if (is_array($slot) && (int)($slot['end'] ?? 0) > (int)($slot['start'] ?? 0)) {
                $keys[] = (int)$slot['start'] . ':' . (int)$slot['end'];
            }
        }
        return $keys;
    }

    /**
     * The answer's slot keys with the booked slot ending later; the other slots stay.
     *
     * @param int $start
     * @param int $end
     * @param int $newend
     * @return array<int, string>
     */
    private function new_keys(int $start, int $end, int $newend): array {
        [$answer] = $this->get_current_slot();
        $old = $start . ':' . $end;
        return array_map(
            static fn(string $key): string => $key === $old ? $start . ':' . $newend : $key,
            self::slot_keys($answer)
        );
    }
}
