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
 * Dynamic form used inside prepage modal for slot selection.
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
use html_writer;
use mod_booking\local\credits\user_credits;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\bo_availability\conditions\cancelmyself;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\slotbooking\slot_change;
use mod_booking\local\slotbooking\slot_change_policy;
use mod_booking\local\slotbooking\slot_dto;
use mod_booking\local\slotbooking\slot_extension;
use mod_booking\local\slotbooking\slot_mover;
use mod_booking\local\slotbooking\slot_notice_policy;
use mod_booking\local\slotbooking\slot_validity;
use mod_booking\singleton_service;
use moodle_url;
use stdClass;

/**
 * Dynamic slot selection form.
 */
class slotbooking_form extends dynamic_form {
    /** @var int step size for custom duration options (minutes) */
    private const CUSTOM_SLOT_DURATION_STEP_MINUTES = 15;

    /**
     * Context for dynamic submission.
     *
     * @return context
     */
    protected function get_context_for_dynamic_submission(): context {
        return context_system::instance();
    }

    /**
     * Permission check.
     *
     * @return void
     */
    protected function check_access_for_dynamic_submission(): void {
        require_capability('mod/booking:conditionforms', context_system::instance());
    }

    /**
     * Load cached selection into form.
     *
     * @return void
     */
    public function set_data_for_dynamic_submission(): void {
        global $USER;

        $formdata = $this->_ajaxformdata;
        $optionid = (int)($formdata['id'] ?? 0);
        $userid = (int)($formdata['userid'] ?? $USER->id);

        $store = new slotbookingstore($userid, $optionid);
        $cached = $store->get_slotbooking_data();

        $data = new stdClass();
        $data->id = $optionid;
        $data->userid = $userid;
        $data->slot_selection = '';
        $data->slot_teacher_selection = '';
        $data->slot_custom_start = 0;
        $data->slot_custom_duration = 0;

        if (!empty($cached) && !empty($cached->slot_selection)) {
            $data->slot_selection = (string)$cached->slot_selection;
        }
        if (!empty($cached) && isset($cached->slot_teacher_selection)) {
            $data->slot_teacher_selection = (string)$cached->slot_teacher_selection;
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;
        // Change mode: the booking that is changed is preselected (see get_edit_target()).
        $edit = self::get_edit_target($optionid, $userid, (array)$formdata);
        if ($edit !== null) {
            $data->slot_selection = $edit['start'] . ':' . $edit['end'];
        }
        if ((string)($config->slot_type ?? 'fixed') === 'userdefined' && strpos((string)$data->slot_selection, ':') !== false) {
            [$start, $end] = array_map('intval', explode(':', (string)$data->slot_selection, 2));
            if ($start > 0 && $end > $start) {
                $data->slot_custom_start = $start;
                $data->slot_custom_duration = $end - $start;
            }
        }

        $this->set_data($data);
    }

    /**
     * Persist selected slot in cache.
     *
     * @return stdClass
     */
    public function process_dynamic_submission(): stdClass {
        $data = $this->get_data();

        $settings = singleton_service::get_instance_of_booking_option_settings((int)$data->id);
        $config = $settings->slotconfig ?? null;
        $slottype = (string)($config->slot_type ?? 'fixed');

        if ($slottype === 'userdefined') {
            $start = (int)($data->slot_custom_start ?? 0);
            $duration = (int)($data->slot_custom_duration ?? 0);
            $end = $start + $duration;
            $selectionvalue = ($start > 0 && $end > $start) ? ($start . ':' . $end) : '';

            $data->slot_selection = $selectionvalue;
            $data->slot_teacher_selection = json_encode([]);

            $store = new slotbookingstore((int)$data->userid, (int)$data->id);
            $store->set_slotbooking_data((object)[
                'slot_selection' => $selectionvalue,
                'slot_teacher_selection' => $data->slot_teacher_selection,
            ]);

            return $data;
        }

        $selectionvalue = $data->slot_selection ?? '';
        if (is_array($selectionvalue)) {
            $selectionvalue = implode(',', array_filter(array_map('trim', $selectionvalue), function ($entry) {
                return $entry !== '';
            }));
        } else {
            $selectionvalue = (string)$selectionvalue;
        }
        $data->slot_selection = $selectionvalue;

        $teachersrequired = max(0, (int)($data->slot_teachers_required_count ?? 0));
        $teacherselectionraw = (string)($data->slot_teacher_selection ?? '');
        $teacherselection = json_decode($teacherselectionraw, true);
        if (!is_array($teacherselection)) {
            $teacherselection = [];
        }

        $selectionkeys = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $selectionvalue)),
            function ($entry) {
                return $entry !== '';
            }
        )));
        $selectionkeyset = array_fill_keys($selectionkeys, true);

        $normalizedteacherselection = [];
        if ($teachersrequired > 0) {
            foreach ($teacherselection as $slotkey => $teacherids) {
                if (!is_string($slotkey) || empty($selectionkeyset[$slotkey]) || !is_array($teacherids)) {
                    continue;
                }
                $teacherids = array_values(array_unique(array_filter(array_map('intval', $teacherids), function ($id) {
                    return $id > 0;
                })));
                if (!empty($teacherids)) {
                    $normalizedteacherselection[$slotkey] = $teacherids;
                }
            }
        }

        $data->slot_teacher_selection = json_encode($normalizedteacherselection);

        $store = new slotbookingstore((int)$data->userid, (int)$data->id);
        $store->set_slotbooking_data((object)[
            'slot_selection' => $selectionvalue,
            'slot_teacher_selection' => $data->slot_teacher_selection,
        ]);

        return $data;
    }

    /**
     * Whether the per-user slot cap applies when building this form's picker slots.
     *
     * The booking form applies it: a user at max_slots_per_user gets no bookable slots and the
     * definition explains why instead of rendering a dead picker. The update editor
     * (slotupdate_form) overrides this to true - its user is at the cap by definition (they hold
     * the booking being edited), and with the cap applied the inherited definition would replace
     * the whole editor with the max-slots-reached message.
     *
     * @return bool
     */
    protected function ignore_user_slot_cap(): bool {
        return false;
    }

    /**
     * Form definition.
     *
     * @return void
     */
    public function definition(): void {
        global $USER;

        $mform = $this->_form;
        $formdata = $this->_ajaxformdata;

        $optionid = (int)($formdata['id'] ?? 0);
        $userid = (int)($formdata['userid'] ?? $USER->id);

        $mform->addElement('hidden', 'id', $optionid);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'userid', $userid);
        $mform->setType('userid', PARAM_INT);

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;
        $showprices = !empty($settings->useprice) ? 1 : 0;
        $slottype = (string)($config->slot_type ?? 'fixed');
        $maxslots = max(1, (int)($config->max_slots_per_user ?? 1));
        $teachersrequired = max(0, (int)($config->teachers_required ?? 0));
        $viewmode = in_array((string)($config->booking_interface ?? 'list'), ['list', 'calendar'], true)
            ? (string)$config->booking_interface
            : 'list';

        if ($slottype === 'userdefined') {
            $teachersrequired = 0;
        }

        // Raw list of additional (merged-in) option ids from the slotbooking sidebar, before any
        // per-slot-type gating. The fixed-type branch below only merges in calendar view mode (see
        // its own comment); the userdefined branch always merges when this option is part of a
        // multi-option sidebar at all, since it has no alternate list/selectgroups fallback picker
        // whose "start:end" keys could collide across options.
        $rawadditionaloptionids = self::get_additional_option_ids($formdata);

        // Build the canonical picker DTO once. $pickerslots is embedded verbatim for the JS picker
        // (Stufe 2, WS-identical payload), while $openslots is the flat shape the server-side
        // selectgroups/empty-check consume. Both stay scoped to the primary option only - the
        // list/selectgroups fallback pickers below key each slot as "start:end" with no option
        // prefix, so merging additional options into them would silently collide or drop entries
        // between two options sharing a time range. Merging only happens for the calendar data
        // below, and only in the calendar view mode.
        $pickerslots = $slottype === 'userdefined'
            ? []
            : slot_dto::build_picker_slots($optionid, $userid, $this->ignore_user_slot_cap());
        $openslots = self::to_open_slots($pickerslots);

        $mform->addElement('hidden', 'slot_max_selection', (string)$maxslots);
        $mform->setType('slot_max_selection', PARAM_INT);

        $mform->addElement('hidden', 'slot_teachers_required_count', (string)$teachersrequired);
        $mform->setType('slot_teachers_required_count', PARAM_INT);

        $mform->addElement('hidden', 'slot_teacher_selection', '');
        $mform->setType('slot_teacher_selection', PARAM_RAW_TRIMMED);

        $mform->addElement('hidden', 'slot_examiners_per_slot_label', get_string('slot_examiners_per_slot', 'mod_booking'));
        $mform->setType('slot_examiners_per_slot_label', PARAM_TEXT);

        $mform->addElement('hidden', 'slot_use_prices', (string)$showprices);
        $mform->setType('slot_use_prices', PARAM_INT);

        $timezone = \core_date::get_user_timezone($USER);
        $mform->addElement('hidden', 'slot_timezone', (string)$timezone);
        $mform->setType('slot_timezone', PARAM_TEXT);

        $mform->addElement('hidden', 'slot_validation_error_target', 'slot_selection');
        $mform->setType('slot_validation_error_target', PARAM_ALPHANUMEXT);

        if ($slottype === 'userdefined') {
            $mform->addElement('hidden', 'slot_selection', '');
            $mform->setType('slot_selection', PARAM_TEXT);

            $mform->addElement('hidden', 'slot_custom_start', 0);
            $mform->setType('slot_custom_start', PARAM_INT);

            // Unlike the other slot types, slot_custom_start is a hidden field and mform does not
            // render inline error decoration for hidden elements. Target the visible slot_calendar_ui
            // static element below instead (same as the calendar-view branch), so a server-side
            // validation error is actually visible instead of silently swallowed.
            $mform->setDefault('slot_validation_error_target', 'slot_calendar_ui');

            // How the time is chosen (site setting): duration + start selects, or start and end with
            // the device's own date and time inputs (see renderCustomDayEditor in condition/slotBooking.js).
            $timeinput = get_config('booking', 'slot_custom_time_input') === 'startend' ? 'startend' : 'durationstart';
            $mform->addElement('hidden', 'slot_custom_time_input', $timeinput);
            $mform->setType('slot_custom_time_input', PARAM_ALPHA);

            $durationoptions = self::get_custom_duration_options($config);
            $mform->addElement(
                'select',
                'slot_custom_duration',
                get_string('slot_custom_duration', 'mod_booking'),
                $durationoptions
            );
            $mform->setType('slot_custom_duration', PARAM_INT);
            $mform->setDefault('slot_custom_duration', self::get_default_custom_duration($config, $durationoptions));

            // Multi-option merge (from the slotbooking sidebar): each merged option gets its own
            // open-day entries (own opening hours/duration options/capacity/bookedranges), tagged
            // with optionid so the JS's sidebar can switch which one is active. Each day's
            // bookedranges stay scoped to that SAME option only (see get_custom_open_days()) - a
            // booking on one merged option must not appear on another merged option's timeline,
            // they are separate bookable things that merely happen to share this sidebar. This is
            // deliberately not gated on $viewmode (see the $rawadditionaloptionids comment above).
            // Change mode (load args editbaid / editslotkey): the same calendar and picker as for a
            // new booking, with the changed booking preselected and its time not counted as taken.
            $edit = self::get_edit_target($optionid, $userid, (array)$formdata);
            $mform->addElement('hidden', 'slot_edit_baid', $edit['baid'] ?? 0);
            $mform->setType('slot_edit_baid', PARAM_INT);
            $mform->addElement('hidden', 'slot_edit_key', $edit !== null ? $edit['start'] . ':' . $edit['end'] : '');
            $mform->setType('slot_edit_key', PARAM_RAW_TRIMMED);
            $mform->addElement('hidden', 'slot_edit_running', !empty($edit['running']) ? 1 : 0);
            $mform->setType('slot_edit_running', PARAM_INT);

            $customdays = self::get_custom_open_days($optionid, $userid, $edit);
            $durationdata = [$optionid => self::get_custom_duration_data($optionid)];
            foreach ($rawadditionaloptionids as $additionaloptionid) {
                $customdays = array_merge($customdays, self::get_custom_open_days($additionaloptionid, $userid));
                $durationdata[$additionaloptionid] = self::get_custom_duration_data($additionaloptionid);
            }

            // The duration options depend on the option only, so they are sent once per distinct
            // configuration (see calendar_data_html()) instead of being repeated in every day entry.
            self::add_calendar_data($mform, $customdays, array_filter($durationdata));

            $mform->addElement('hidden', 'slot_legend_mine_label', get_string('slot_legend_mine', 'mod_booking'));
            $mform->setType('slot_legend_mine_label', PARAM_TEXT);

            $mform->addElement('hidden', 'slot_legend_blocked_label', get_string('slot_legend_blocked', 'mod_booking'));
            $mform->setType('slot_legend_blocked_label', PARAM_TEXT);

            $calendarcontainer = html_writer::div('', 'booking-slot-calendar-picker', [
                'data-region' => 'slot-calendar-picker',
                'style' => 'flex:1 1 36rem; min-width:0; width:100%; max-width:100%;',
            ]);
            $customeditorcontainer = html_writer::div('', 'booking-slot-custom-editor', [
                'data-region' => 'slot-custom-editor',
                'style' => 'flex:1 1 22rem; min-width:0; width:100%; max-width:100%;',
            ]);

            $calendarwrapper = html_writer::div(
                $calendarcontainer . $customeditorcontainer,
                'd-flex flex-column flex-lg-row flex-wrap align-items-start gap-3',
                [
                    'style' => 'width:100%;',
                ]
            );
            $mform->addElement('static', 'slot_calendar_ui', get_string('slot_selection', 'mod_booking'), $calendarwrapper);

            return;
        }

        // Multi-option merge (from the slotbooking sidebar) only applies to the calendar view mode -
        // see the scoping note above.
        $additionaloptionids = $viewmode === 'calendar' ? $rawadditionaloptionids : [];
        $calendarslots = $pickerslots;
        foreach ($additionaloptionids as $additionaloptionid) {
            $calendarslots = array_merge($calendarslots, slot_dto::build_picker_slots($additionaloptionid, $userid));
        }

        // Stufe 2: embed the selectable-slot snapshot so the picker JS reads it from the form instead
        // of calling the get_slots webservice. Same field name as the userdefined custom-day calendar
        // so the JS reads a single hidden field; payload is byte-identical to what get_slots returns
        // for a single option, and additionally carries every merged-in option's slots when applicable.
        self::add_calendar_data($mform, $this->get_calendar_slots($calendarslots));

        // Gate on $calendarslots (a superset of $openslots once merged) instead of $openslots alone,
        // so a primary option with no open slots of its own doesn't hide an otherwise-open merged
        // calendar.
        if (empty($calendarslots)) {
            $mform->addElement('static', 'slot_selection_info', '', get_string('slot_no_open_slots', 'mod_booking'));
            $mform->addElement('hidden', 'slot_selection', '');
            $mform->setType('slot_selection', PARAM_TEXT);
            return;
        }

        if (empty($openslots) && $viewmode !== 'calendar') {
            $mform->addElement('static', 'slot_selection_info', '', get_string('slot_no_open_slots', 'mod_booking'));
            $mform->addElement('hidden', 'slot_selection', '');
            $mform->setType('slot_selection', PARAM_TEXT);
            return;
        }

        // The to_open_slots() call maps every picker slot through unchanged - including 'booked'
        // ones, and the 'unavailable' ones a user gets once they have used up max_slots_per_user -
        // so neither guard above can ever be empty for somebody who already holds a slot. Without
        // this the form renders a picker in which every single entry is unselectable, together with
        // a Continue button that can only fail validation, and says nothing about why.
        $hasbookableslots = false;
        foreach ($calendarslots as $calendarslot) {
            if (!empty($calendarslot['bookable'])) {
                $hasbookableslots = true;
                break;
            }
        }

        if (!$hasbookableslots) {
            // Distinguish the two reasons: the option genuinely has nothing open right now, versus
            // this particular user having taken all the slots they are allowed to hold.
            $nothingbookablemessage = slot_availability::has_remaining_slot_capacity($optionid, $userid)
                ? get_string('slot_no_open_slots', 'mod_booking')
                : get_string('slot_error_max_slots_reached', 'mod_booking');

            $mform->addElement('static', 'slot_selection_info', '', $nothingbookablemessage);
            $mform->addElement('hidden', 'slot_selection', '');
            $mform->setType('slot_selection', PARAM_TEXT);
            return;
        }

        if ($viewmode === 'calendar') {
            $mform->addElement('hidden', 'slot_selection', '');
            $mform->setType('slot_selection', PARAM_TEXT);

            $mform->setDefault('slot_validation_error_target', 'slot_calendar_ui');

            $calendarcontainer = html_writer::div('', 'booking-slot-calendar-picker', [
                'data-region' => 'slot-calendar-picker',
                'style' => 'flex:1 1 36rem; min-width:0; width:100%; max-width:100%;',
            ]);
            $fixededitorcontainer = html_writer::div('', 'booking-slot-fixed-editor', [
                'data-region' => 'slot-fixed-editor',
                'style' => 'flex:1 1 22rem; min-width:0; width:100%; max-width:100%;',
            ]);

            $calendarwrapper = html_writer::div(
                $calendarcontainer . $fixededitorcontainer,
                'd-flex flex-column flex-lg-row flex-wrap align-items-start gap-3',
                [
                    'style' => 'width:100%;',
                    'data-region' => 'slot-calendar-wrapper',
                ]
            );
            $mform->addElement('static', 'slot_calendar_ui', get_string('slot_selection', 'mod_booking'), $calendarwrapper);
            return;
        }

        if ($maxslots > 1) {
            $mform->addElement('hidden', 'slot_selection', '');
            $mform->setType('slot_selection', PARAM_TEXT);

            $mform->setDefault('slot_validation_error_target', 'slot_list_ui');

            $listcontainer = html_writer::div('', 'booking-slot-list-picker', [
                'data-region' => 'slot-list-picker',
            ]);
            $mform->addElement('static', 'slot_list_ui', get_string('slot_selection', 'mod_booking'), $listcontainer);

            return;
        }

        $options = [];
        foreach ($openslots as $slot) {
            if (!isset($options[$slot['daylabel']])) {
                $options[$slot['daylabel']] = [];
            }
            $options[$slot['daylabel']][$slot['key']] = $slot['timelabel'];
        }

        $mform->addElement('selectgroups', 'slot_selection', get_string('slot_selection', 'mod_booking'), $options);
        $mform->setType('slot_selection', PARAM_TEXT);
    }

    /**
     * Validation for dynamic submission.
     *
     * @param array $data form data
     * @param array $files files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = [];
        $errortarget = (string)($data['slot_validation_error_target'] ?? 'slot_selection');
        if ($errortarget === '') {
            $errortarget = 'slot_selection';
        }

        $optionid = (int)($data['id'] ?? 0);
        $userid = (int)($data['userid'] ?? 0);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;
        $slottype = (string)($config->slot_type ?? 'fixed');

        // Recomputed from $optionid's OWN config rather than trusting the submitted
        // slot_max_selection hidden field: that field only ever reflects the PRIMARY option's limit
        // (set once when the form first loads - see definition()). $optionid here already correctly
        // reflects the switched-to option (see setActiveOptionId in condition/slotBooking.js), so
        // deriving the cap from its own config keeps server-side validation in sync with whichever
        // option is actually being booked.
        $maxslots = max(1, (int)($config->max_slots_per_user ?? 1));

        // Re-validating a selection already persisted as the user's own answer (e.g. after it
        // was added to the shopping cart) must not count that answer as an occupant against
        // itself, or an already-booked slot looks "no longer available" to its own owner.
        // "Book again" (multiplebookings) lets a user hold more than one active answer for the
        // same option at once, so every one of them must be excluded, not just the first.
        $ownanswerids = slot_availability::get_active_answer_ids_for_user($optionid, $userid);

        if ($slottype === 'userdefined') {
            $start = (int)($data['slot_custom_start'] ?? 0);
            $duration = (int)($data['slot_custom_duration'] ?? 0);
            $end = $start + $duration;

            $rangeerror = self::validate_userdefined_range($optionid, $start, $duration);
            if ($rangeerror !== '') {
                $errors[$errortarget] = get_string($rangeerror, 'mod_booking');
                return $errors;
            }

            // The slotbooking calendar/Continue button now stays available for the WHOLE life of a
            // slot option (see alreadybooked::get_description()'s slotconfig bypass) - this is the
            // place that actually enforces whether a new booking round is allowed at all. Slots the
            // user already owns don't count as "new" (has_capacity_for_selection() excludes them),
            // so re-validating an already-booked/cached selection never trips this - only a
            // genuinely additional slot beyond max_slots_per_user does. Without this, an exhausted
            // extra booking would sail through validation() (evaluate_slot_for_user() itself does
            // not check this at all) all the way to book_user_on_option() (booking_option.php),
            // which then silently no-ops instead of ever creating an answer - the user would see a
            // "successful" confirmation for a booking that never actually happened.
            if (!slot_availability::has_capacity_for_selection($optionid, $userid, [$start . ':' . $end])) {
                $errors[$errortarget] = get_string('slot_error_max_slots_reached', 'mod_booking');
                return $errors;
            }

            // Book with credits: tell the user before booking when the credits are not enough.
            $crediterror = user_credits::get_not_enough_credits_message($settings, $userid, 1);
            if ($crediterror !== null) {
                $errors[$errortarget] = $crediterror;
                return $errors;
            }

            $evaluation = slot_availability::evaluate_slot_for_user(
                $optionid,
                $start,
                $end,
                $userid,
                excludeanswerids: $ownanswerids
            );
            if (empty($evaluation['bookable'])) {
                $errors[$errortarget] = (string)($evaluation['errormessage']
                    ?? get_string('slot_error_selected_unavailable', 'mod_booking'));
            }

            return $errors;
        }

        $selectiondata = $data['slot_selection'] ?? '';
        if (is_array($selectiondata)) {
            $entries = array_filter(array_map('trim', $selectiondata), function ($entry) {
                return $entry !== '';
            });
        } else {
            $entries = array_filter(array_map('trim', explode(',', (string)$selectiondata)), function ($entry) {
                return $entry !== '';
            });
        }

        if (empty($entries)) {
            $errors[$errortarget] = get_string('slot_error_selection_required', 'mod_booking');
            return $errors;
        }

        if (count($entries) > $maxslots) {
            $errors[$errortarget] = get_string('slot_error_selection_toomany', 'mod_booking', $maxslots);
            return $errors;
        }

        // Book with credits: every slot costs the credits of the option. Tell the user before
        // booking when the credits are not enough for the selected slots.
        $crediterror = user_credits::get_not_enough_credits_message($settings, $userid, count($entries));
        if ($crediterror !== null) {
            $errors[$errortarget] = $crediterror;
            return $errors;
        }

        $parsedranges = [];
        foreach ($entries as $entry) {
            if (strpos($entry, ':') === false) {
                $errors[$errortarget] = get_string('slot_error_selection_required', 'mod_booking');
                return $errors;
            }

            [$start, $end] = array_map('intval', explode(':', $entry, 2));
            if ($start <= 0 || $end <= $start) {
                $errors[$errortarget] = get_string('slot_error_selection_required', 'mod_booking');
                return $errors;
            }

            $parsedranges[] = [$start, $end];
        }

        // Each entry is normally checked only against the option's *existing* bookings; two
        // ranges picked together in this same submission are not in the database yet, so that
        // check alone would not catch them overlapping each other.
        if (slot_availability::ranges_overlap_internally($parsedranges)) {
            $errors[$errortarget] = get_string('slot_error_selection_overlap', 'mod_booking');
            return $errors;
        }

        // Same capacity gate as the userdefined branch above - see its comment.
        if (!slot_availability::has_capacity_for_selection($optionid, $userid, $entries)) {
            $errors[$errortarget] = get_string('slot_error_max_slots_reached', 'mod_booking');
            return $errors;
        }

        $teachersrequired = max(0, (int)($data['slot_teachers_required_count'] ?? 0));
        $teacherselectionraw = (string)($data['slot_teacher_selection'] ?? '');
        $teacherselection = json_decode($teacherselectionraw, true);
        if (!is_array($teacherselection)) {
            $teacherselection = [];
        }

        $selectedset = array_fill_keys($entries, true);
        if ($teachersrequired <= 0) {
            foreach ($teacherselection as $slotkey => $teacherids) {
                if (!empty($selectedset[$slotkey]) && is_array($teacherids) && !empty($teacherids)) {
                    $errors[$errortarget] = get_string('slot_error_selection_required', 'mod_booking');
                    return $errors;
                }
            }

            foreach ($entries as $entry) {
                [$start, $end] = array_map('intval', explode(':', $entry, 2));
                $evaluation = slot_availability::evaluate_slot_for_user(
                    $optionid,
                    $start,
                    $end,
                    $userid,
                    excludeanswerids: $ownanswerids
                );
                if (empty($evaluation['bookable'])) {
                    $errors[$errortarget] = (string)($evaluation['errormessage']
                        ?? get_string('slot_error_selected_unavailable', 'mod_booking'));
                    return $errors;
                }
            }

            return $errors;
        }

        foreach ($entries as $entry) {
            $selectedteachers = [];
            if (!empty($teacherselection[$entry]) && is_array($teacherselection[$entry])) {
                $selectedteachers = array_values(array_unique(array_filter(
                    array_map('intval', $teacherselection[$entry]),
                    function ($id) {
                        return $id > 0;
                    }
                )));
            }

            if (count($selectedteachers) !== $teachersrequired) {
                $errors[$errortarget] = get_string('slot_error_teacher_required', 'mod_booking');
                return $errors;
            }

            [$start, $end] = array_map('intval', explode(':', $entry, 2));
            $evaluation = slot_availability::evaluate_slot_for_user(
                $optionid,
                $start,
                $end,
                $userid,
                $selectedteachers,
                excludeanswerids: $ownanswerids
            );
            if (empty($evaluation['bookable'])) {
                $errors[$errortarget] = (string)($evaluation['errormessage']
                    ?? get_string('slot_error_selected_unavailable', 'mod_booking'));
                return $errors;
            }
        }

        return $errors;
    }

    /**
     * Page URL for dynamic submission.
     *
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return new moodle_url('/mod/booking/view.php');
    }

    /**
     * Build the open-slot list for an option/user by delegating to the canonical DTO.
     *
     * Single named entry point on top of slot_dto::build_picker_slots() + to_open_slots(),
     * returning the flat shape (status folded into timelabel) the server-side form consumes.
     *
     * @param int $optionid booking option id
     * @param int $userid user id
     *
     * @return array
     */
    private static function get_open_slots(int $optionid, int $userid): array {
        return self::to_open_slots(slot_dto::build_picker_slots($optionid, $userid));
    }

    /**
     * Map the canonical picker DTO list to the flat open-slot shape with labels and teacher availability.
     *
     * @param array $pickerslots picker slot DTOs from slot_dto::build_picker_slots()
     *
     * @return array
     *
     */
    private static function to_open_slots(array $pickerslots): array {
        // Derive the flat open-slot shape from the canonical slot DTO so the booking picker,
        // the calendar report and the move flow all share one source of truth. The status
        // suffix is folded back into timelabel.
        return array_map(static function (array $slot): array {
            return [
                'key' => $slot['key'],
                'start' => $slot['start'],
                'end' => $slot['end'],
                'status' => $slot['status'],
                'selectable' => $slot['selectable'],
                'daylabel' => $slot['daylabel'],
                'timelabel' => $slot['timelabel'] . $slot['statuslabel'],
                'teachers' => $slot['teachers'],
                'price' => $slot['price'],
                'currency' => $slot['currency'],
                'priceformatted' => $slot['priceformatted'],
            ];
        }, $pickerslots);
    }

    /**
     * Parse the additional option ids passed in from the multi-option slotbooking sidebar.
     *
     * Contract with the JS side (amd/src/condition/slotBooking.js): the DynamicForm's ajaxformdata
     * carries an "additionalids" entry - a JSON-encoded array of option ids - alongside the existing
     * "id"/"userid" entries, whenever the container has more than one option id (see the
     * data-optionids attribute on templates/condition/slotbooking.mustache).
     *
     * @param array $formdata dynamic form ajaxformdata
     * @return int[]
     */
    private static function get_additional_option_ids(array $formdata): array {
        $raw = (string)($formdata['additionalids'] ?? '');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $decoded),
            fn($id) => $id > 0
        )));
    }


    /**
     * Check the shape of a user-defined slot: an offered duration, a start on the opening time
     * plus a whole number of start intervals, and a range inside the slot openings.
     *
     * Availability (other bookings, capacity) is not part of this - the callers check that with
     * their own exclusions (new booking vs. editing an existing answer, see own_slot_form).
     *
     * @param int $optionid booking option id
     * @param int $start slot start timestamp
     * @param int $duration slot duration in seconds
     * @return string empty when valid, otherwise the mod_booking lang string id of the error
     */
    public static function validate_userdefined_range(int $optionid, int $start, int $duration): string {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;
        $durationoptions = self::get_custom_duration_options($config);
        $startintervalseconds = max(1, (int)($config->slot_start_interval_minutes ?? 30)) * MINSECS;

        // Nothing is preselected in the day timeline: a Continue without a start lands here.
        if ($start <= 0) {
            return 'slot_error_start_required';
        }
        if ($duration <= 0 || !array_key_exists($duration, $durationoptions)) {
            return 'slot_error_selection_required';
        }

        $openingseconds = self::time_to_seconds((string)($config->opening_time ?? '08:00'));
        $dayopening = strtotime('midnight', $start) + $openingseconds;
        if ($start < $dayopening || (($start - $dayopening) % $startintervalseconds) !== 0) {
            return 'slot_error_selected_unavailable';
        }

        if (!slot_availability::is_within_slot_openings($optionid, $start, $start + $duration)) {
            return 'slot_error_selected_unavailable';
        }

        return '';
    }

    /**
     * The booking changed in the calendar (load args editbaid / editslotkey), when the logged-in user
     * may change it there: an own, active booking of this user-defined option that has not ended.
     *
     * @param int $optionid
     * @param int $userid
     * @param array $formdata dynamic form ajaxformdata
     * @return array{baid: int, start: int, end: int, running: bool}|null
     */
    public static function get_edit_target(int $optionid, int $userid, array $formdata): ?array {
        global $USER;
        $baid = (int)($formdata['editbaid'] ?? 0);
        if ($baid <= 0 || $userid <= 0 || (int)$USER->id !== $userid) {
            return null;
        }
        try {
            slot_change::require_own_answer($optionid, $baid, $userid);
            [$start, $end] = slot_change::current_slot($optionid, $baid, (string)($formdata['editslotkey'] ?? ''));
        } catch (\moodle_exception $e) {
            return null;
        }
        $now = time();
        if ($end <= $now) {
            return null;
        }
        return ['baid' => $baid, 'start' => $start, 'end' => $end, 'running' => $start <= $now];
    }

    /**
     * What the user may do with each of their own booked slots of this option, keyed by slot key.
     *
     * Mirrors the gates of the services that commit the change, so the timeline only offers what
     * would actually go through: editing is the self-service update (slot_update_service), deleting
     * is the per-slot release (release_slots webservice). Both need the slot to be still before its
     * change deadline. Extending (slot_extension) only needs the slot not to have ended yet.
     *
     * @param int $optionid booking option id
     * @param int $userid the viewing user
     * @return array<string, array{baid: int, canedit: bool, candelete: bool, canextend: bool}>
     */
    private static function get_own_slot_actions(int $optionid, int $userid): array {
        global $DB, $USER;

        // Self-service only ever acts for the logged-in user.
        if ($userid <= 0 || (int)$USER->id !== $userid) {
            return [];
        }
        $answerids = slot_availability::get_active_answer_ids_for_user($optionid, $userid);
        if (empty($answerids)) {
            return [];
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $mayself = has_capability('mod/booking:moveslotsself', context_module::instance((int)$settings->cmid));
        $mayrelease = $mayself && slot_mover::per_slot_release_available($optionid, $userid);
        $offset = slot_change_policy::resolve_deadline_minutes($optionid);
        $now = time();

        $extendable = $mayself && slot_extension::supported($optionid);

        $actions = [];
        foreach ($DB->get_records_list('booking_answers', 'id', $answerids) as $answer) {
            $editable = $mayself && slot_mover::self_rebooking_allowed($optionid, $answer);
            $mayextend = $extendable && slot_mover::self_extension_allowed($optionid, $answer);
            foreach ((slot_answer::get_slot_data($answer)['slots'] ?? []) as $slot) {
                if (!is_array($slot) || empty($slot['start']) || empty($slot['end'])) {
                    continue;
                }
                $actionable = $editable && slot_change_policy::slot_actionable((int)$slot['start'], $offset, $now);
                $actions[(int)$slot['start'] . ':' . (int)$slot['end']] = [
                    'baid' => (int)$answer->id,
                    'canedit' => $actionable,
                    'candelete' => $actionable && $mayrelease,
                    // Extending keeps the start: possible until the slot has ended, also while it runs.
                    'canextend' => $mayextend && slot_change_policy::slot_extendable((int)$slot['end'], $now),
                ];
            }
        }

        return $actions;
    }

    /**
     * Build allowed duration options for user-defined slots.
     *
     * @param object|null $config
     * @return array<int, string>
     */
    public static function get_custom_duration_options(?object $config): array {
        $maxminutes = max(1, (int)($config->slot_duration_minutes ?? 30));
        $minminutes = max(1, (int)($config->slot_interval_minutes ?? 60));
        $maxdays = max(1, (int)($config->slot_max_days_per_slot ?? 1));

        $lowerminutes = min($minminutes, $maxminutes);
        $upperminutes = min(max($minminutes, $maxminutes), $maxdays * DAYMINS);
        $step = max(1, (int)($config->slot_duration_step_minutes ?? self::CUSTOM_SLOT_DURATION_STEP_MINUTES));

        $options = [];
        for ($minutes = $lowerminutes; $minutes <= $upperminutes; $minutes += $step) {
            $seconds = $minutes * MINSECS;
            $options[$seconds] = self::format_duration($seconds);
        }

        // If the step doesn't evenly divide the min/max range, still offer the configured
        // maximum as the last option so it always remains selectable.
        $uppersecondskey = $upperminutes * MINSECS;
        if (!empty($options) && !array_key_exists($uppersecondskey, $options)) {
            $options[$uppersecondskey] = self::format_duration($uppersecondskey);
        }

        if (empty($options)) {
            $seconds = $lowerminutes * MINSECS;
            $options[$seconds] = self::format_duration($seconds);
        }

        return $options;
    }

    /**
     * Label of a slot duration.
     *
     * format_time() leaves out the minutes once days are involved (1 day 15 minutes would be shown
     * as "1 day"), so the minutes are appended in that case.
     *
     * @param int $seconds
     * @return string
     */
    public static function format_duration(int $seconds): string {
        $label = format_time($seconds);
        $minutes = $seconds % HOURSECS;
        if ($seconds >= DAYSECS && $minutes >= MINSECS) {
            $label .= ' ' . format_time($minutes - ($minutes % MINSECS));
        }
        return $label;
    }

    /**
     * Duration options and default duration of a user-defined slot option.
     *
     * Each merged option can allow different durations (own min/max/step): the JS rebuilds the
     * duration <select> for whichever option the user picks. Sent once per distinct configuration,
     * see calendar_data_html().
     *
     * @param int $optionid
     * @return array|null ['options' => [seconds => label], 'defaultduration' => seconds], null without slot config
     */
    private static function get_custom_duration_data(int $optionid): ?array {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;
        if (empty($config)) {
            return null;
        }
        $options = self::get_custom_duration_options($config);
        return [
            'options' => $options,
            'defaultduration' => self::get_default_custom_duration($config, $options),
        ];
    }

    /**
     * The fixed slots offered by the picker. Subclasses offer other slots (see slotupdate_form).
     *
     * @param array $slots picker slots of the option (and merged options)
     * @return array
     */
    protected function get_calendar_slots(array $slots): array {
        return $slots;
    }

    /**
     * Embed the selectable slots for the picker JS (amd/src/condition/slotBooking.js).
     *
     * The data is put into an html element, not into a hidden input: a dynamic form posts all its
     * inputs on every reload and submit, and the server builds this data again in definition()
     * anyway, so posting it back only costs bandwidth (several MB for long windows).
     *
     * @param \MoodleQuickForm $mform
     * @param array $slots day entries (user-defined) or picker slots (fixed slots)
     * @param array $durationdata per optionid, see get_custom_duration_data() (user-defined only)
     * @return void
     */
    private static function add_calendar_data(\MoodleQuickForm $mform, array $slots, array $durationdata = []): void {
        $mform->addElement('html', self::calendar_data_html($slots, $durationdata));
    }

    /**
     * The calendar data element read by the picker JS (mod_booking/slotbooking/calendar_data).
     *
     * The JSON sits in <script type="application/json"> elements: unlike a data attribute it is not
     * html-escaped (every quote would become &quot;), and the browser never runs it. Duration
     * options are sent once per distinct configuration; options with the same durations share it.
     *
     * @param array $slots day entries (user-defined), picker slots (fixed slots) or other calendar entries
     * @param array $durationdata per optionid: ['options' => [seconds => label], 'defaultduration' => seconds]
     * @return string
     */
    public static function calendar_data_html(array $slots, array $durationdata = []): string {
        $content = self::json_script('slots', array_values($slots), '[]');
        if (!empty($durationdata)) {
            $content .= self::json_script('durationoptions', self::share_duration_data($durationdata), '{}');
        }
        return html_writer::div($content, 'booking-slot-calendar-data', [
            'data-region' => 'slot-calendar-data',
            'hidden' => 'hidden',
        ]);
    }

    /**
     * Duration data with each distinct configuration once.
     *
     * @param array $durationdata per optionid, see get_custom_duration_data()
     * @return array{configs: array<string, array>, byoption: array<string, string>}
     */
    private static function share_duration_data(array $durationdata): array {
        $configs = [];
        $keys = [];
        $byoption = [];
        foreach ($durationdata as $optionid => $data) {
            $serialized = serialize($data);
            if (!isset($keys[$serialized])) {
                $keys[$serialized] = 'c' . count($keys);
                $configs[$keys[$serialized]] = $data;
            }
            $byoption[(string)$optionid] = $keys[$serialized];
        }
        return ['configs' => $configs, 'byoption' => $byoption];
    }

    /**
     * A <script type="application/json"> element with the data.
     *
     * "<" and "&" are escaped inside the JSON, so a label can never end the script element. When the
     * data cannot be encoded, the fallback is sent and the reason is reported for developers, instead
     * of an empty calendar without any trace.
     *
     * @param string $name read by the JS as script[data-name="..."]
     * @param array $data
     * @param string $fallback JSON sent when the data cannot be encoded
     * @return string
     */
    private static function json_script(string $name, array $data, string $fallback): string {
        $json = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            debugging('The slot calendar data "' . $name . '" could not be encoded: ' . json_last_error_msg(), DEBUG_DEVELOPER);
            $json = $fallback;
        }
        return html_writer::tag('script', $json, ['type' => 'application/json', 'data-name' => $name]);
    }

    /**
     * Resolve default custom slot duration in seconds.
     * @param object|null $config
     * @param array $options
     *
     * @return int
     *
     */
    private static function get_default_custom_duration(?object $config, array $options): int {
        // For user-defined slots slot_duration_minutes holds the MAXIMAL slot length. Preselecting it
        // makes every booking start at the longest duration (e.g. 7 days for a rental), so the
        // shortest duration is the default whenever a range of durations is offered.
        if (count($options) > 1) {
            return (int)array_key_first($options);
        }
        $configured = max(1, (int)($config->slot_duration_minutes ?? 30)) * MINSECS;
        if (array_key_exists($configured, $options)) {
            return $configured;
        }

        return (int)array_key_first($options);
    }

    /**
     * Build available day entries for user-defined slot selection calendar.
     *
     * @param int $optionid
     * @param int $userid
     * @param array|null $edit the booking changed in the calendar (see get_edit_target()): its time is not taken
     * @return array
     */
    private static function get_custom_open_days(int $optionid, int $userid, ?array $edit = null): array {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;
        if (empty($config)) {
            return [];
        }

        $openingseconds = self::time_to_seconds((string)($config->opening_time ?? '08:00'));
        $closingseconds = self::time_to_seconds((string)($config->closing_time ?? '18:00'));
        if ($closingseconds <= $openingseconds) {
            return [];
        }

        $alloweddays = self::parse_days_of_week((string)($config->days_of_week ?? '1,2,3,4,5'));
        if (empty($alloweddays)) {
            return [];
        }

        // Minimum notice: the windows start at the earliest bookable start (0 = no notice).
        $rangestart = max(time(), slot_notice_policy::earliest_bookable_start($optionid, $userid));
        if (!empty($config->valid_from)) {
            $rangestart = max($rangestart, (int)$config->valid_from);
        }
        $rangeend = strtotime('+90 days', $rangestart);
        $validuntil = slot_validity::get_effective_valid_until($config);
        if ($validuntil > 0) {
            $rangeend = min($rangeend, $validuntil);
        }

        $capacity = max(1, (int)($config->max_participants_per_slot ?? 1));
        $mindurationseconds = max(1, (int)($config->slot_interval_minutes ?? 60)) * MINSECS;
        $stepseconds = max(1, (int)($config->slot_start_interval_minutes ?? 30)) * MINSECS;
        // Whether THIS option can currently be cancelled by the user, and its own booking page -
        // both per-option (not per-day), computed once here. Lets the JS show a clickable "Booked"
        // link on the user's own booked range in the timeline, mirroring
        // slot_dto::build_picker_slots()'s manageurl for the fixed-type grid.
        $cancelable = !cancelmyself::apply_coolingoff_period($settings, $userid)
            && !(new cancelmyself())->is_available($settings, $userid);
        $manageurl = (new moodle_url(
            '/mod/booking/optionview.php',
            ['cmid' => $settings->cmid, 'optionid' => $optionid]
        ))->out(false);

        $ownslotactions = self::get_own_slot_actions($optionid, $userid);

        $days = [];
        // Days are stepped with strtotime('+1 day') rather than += DAYSECS: across a DST change a
        // day is 23 or 25 hours long, and a fixed step shifted every following day by an hour (the
        // "28 Oct" entry then really covered 28 Oct 23:00 - 29 Oct 23:00, so bookings showed up on
        // the wrong day). Same midnight convention as validation()'s userdefined branch.
        $daycursor = strtotime('midnight', $rangestart);

        for (; $daycursor < $rangeend; $daycursor = $nextday) {
            $nextday = strtotime('+1 day', $daycursor);
            $dayofweek = (int)date('N', $daycursor);
            if (!in_array($dayofweek, $alloweddays, true)) {
                continue;
            }

            $dayopening = $daycursor + $openingseconds;
            $openfrom = $dayopening;
            // A closing time of 24:00 means the next midnight, also on a 23/25-hour day.
            $openuntil = $closingseconds >= DAYSECS ? $nextday : $daycursor + $closingseconds;
            if ($openuntil <= $openfrom) {
                continue;
            }

            if ($openuntil <= $rangestart || $openfrom >= $rangeend) {
                continue;
            }

            $openfrom = max($openfrom, $rangestart);
            $openuntil = min($openuntil, $rangeend);

            // The $rangestart ("now", for today) can land on this day's openfrom with arbitrary
            // seconds (whatever second time() returned) instead of a clean interval boundary.
            // validation() requires every submitted start to be exactly
            // "$dayopening + k * startintervalseconds" (see the userdefined branch there) - an
            // unaligned openfrom here would make the very FIRST selectable moment of TODAY always
            // fail that check, even though evaluate_slot_for_user() itself has no problem with it.
            // Snap forward to the next valid boundary.
            if ($openfrom > $dayopening) {
                $stepsfromopening = (int)ceil(($openfrom - $dayopening) / $stepseconds);
                $openfrom = $dayopening + ($stepsfromopening * $stepseconds);
            }

            if ($openuntil <= $openfrom) {
                continue;
            }

            $bookable = false;
            for ($candidate = $openfrom; $candidate + $mindurationseconds <= $openuntil; $candidate += $stepseconds) {
                $evaluation = slot_availability::evaluate_slot_for_user(
                    $optionid,
                    $candidate,
                    $candidate + $mindurationseconds,
                    $userid,
                    excludeanswerid: (int)($edit['baid'] ?? 0)
                );
                if (!empty($evaluation['bookable'])) {
                    $bookable = true;
                    break;
                }
            }

            $bookedranges = slot_availability::get_booked_ranges_for_day(
                $optionid,
                $daycursor,
                $nextday,
                $userid
            );
            $hasownbooking = !empty(array_filter($bookedranges, static fn(array $range): bool => !empty($range['mine'])));

            // A day without any free time is left out - unless the user's own booking fills it
            // (e.g. a full-day or multi-day trip): that day must stay in the calendar, or the
            // booking would vanish from it. It is sent as not bookable.
            if (!$bookable && !$hasownbooking) {
                continue;
            }

            $editkey = $edit !== null ? $edit['start'] . ':' . $edit['end'] : '';
            $bookedranges = array_map(static function (array $range) use (
                $cancelable,
                $manageurl,
                $ownslotactions,
                $editkey
            ): array {
                if (!empty($range['mine'])) {
                    $range['manageurl'] = $cancelable ? $manageurl : '';
                    // Edit/delete in the timeline (see condition/slotBooking.js): the slot key and
                    // answer the services need, plus what the user is allowed to do with it.
                    $key = $range['start'] . ':' . $range['end'];
                    $actions = $ownslotactions[$key]
                        ?? ['baid' => 0, 'canedit' => false, 'candelete' => false, 'canextend' => false];
                    $range['slotkey'] = $key;
                    $range += $actions;
                    // The booking being changed: shown, but its time is free for the new choice.
                    $range['editing'] = $key === $editkey ? 1 : 0;
                }
                return $range;
            }, $bookedranges);
            $days[] = [
                // Prefixed with optionid: with a merged sidebar, two different options can each
                // have an entry for the same calendar date - the day-grouping in the JS keys purely
                // by calendar date (see toDayKey()), so a shared key here is not itself a problem,
                // but keeping it unique avoids surprises in any code that maps by 'key'.
                'key' => $optionid . ':' . $daycursor,
                'optionid' => $optionid,
                'optionname' => format_string($settings->text ?? ''),
                'start' => $daycursor,
                'end' => $nextday,
                'daylabel' => slot_dto::day_label($daycursor),
                'timelabel' => slot_dto::time_range_label($openfrom, $openuntil),
                'openfrom' => $openfrom,
                'openuntil' => $openuntil,
                'startintervalminutes' => max(1, (int)($config->slot_start_interval_minutes ?? 30)),
                // Opening hours as configured (openfrom/openuntil are clipped to "now" for today): with
                // 00:00 - 24:00 the picker offers every start of the day, a booking then continues into
                // the following days (see runsPastClosing() in amd/src/condition/slotBooking.js).
                'openingtime' => (string)($config->opening_time ?? '08:00'),
                'closingtime' => (string)($config->closing_time ?? '18:00'),
                'bookable' => $bookable ? 1 : 0,
                'capacity' => $capacity,
                'bookedranges' => $bookedranges,
            ];
        }

        return $days;
    }

    /**
     * Parse HH:MM to seconds from midnight.
     *
     * @param string $time
     * @return int
     */
    private static function time_to_seconds(string $time): int {
        if (!preg_match('/^(\d{2}):(\d{2})$/', $time, $matches)) {
            return 0;
        }

        $hours = (int)$matches[1];
        $minutes = (int)$matches[2];
        // The value "24:00" marks the end of the day (see slot_availability::time_to_seconds()).
        if ($hours === 24 && $minutes === 0) {
            return DAYSECS;
        }
        if ($hours < 0 || $hours > 23 || $minutes < 0 || $minutes > 59) {
            return 0;
        }

        return ($hours * HOURSECS) + ($minutes * MINSECS);
    }

    /**
     * Parse CSV day list (1..7).
     *
     * @param string $dayscsv
     * @return int[]
     */
    private static function parse_days_of_week(string $dayscsv): array {
        $parts = array_filter(array_map('trim', explode(',', $dayscsv)), static function (string $value): bool {
            return $value !== '';
        });

        $days = [];
        foreach ($parts as $part) {
            $day = (int)$part;
            if ($day >= 1 && $day <= 7) {
                $days[] = $day;
            }
        }

        return array_values(array_unique($days));
    }
}
