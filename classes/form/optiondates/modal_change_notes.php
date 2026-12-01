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
 * Moodle form to change notes for bookings of users
 * for specific optiondates (sessions).
 *
 * @package   mod_booking
 * @copyright 2025 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author    Bernhard Fischer-Sengseis
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\form\optiondates;

use mod_booking\singleton_service;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("$CFG->libdir/formslib.php");
require_once("$CFG->dirroot/mod/booking/lib.php");

use cache_helper;
use context;
use context_system;
use context_module;
use core_form\dynamic_form;
use mod_booking\booking_option;
use mod_booking\local\bookingstracker\optiondate_level;
use mod_booking\local\bookingstracker\report2_access;
use mod_booking\local\optiondates\optiondate_answer;
use moodle_exception;
use moodle_url;

/**
 * Moodle form to change notes for bookings of users
 * for specific optiondates (sessions).
 *
 * @package   mod_booking
 * @copyright 2025 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author    Bernhard Fischer-Sengseis
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class modal_change_notes extends dynamic_form {
    /**
     * {@inheritdoc}
     * @see moodleform::definition()
     */
    public function definition() {
        $mform = $this->_form;

        $cmid = $this->_ajaxformdata['cmid'] ?? 0;
        $mform->addElement('hidden', 'cmid', $cmid);
        $mform->setType('cmid', PARAM_INT);

        $optionid = $this->_ajaxformdata['optionid'] ?? 0;
        $mform->addElement('hidden', 'optionid', $optionid);
        $mform->setType('optionid', PARAM_INT);

        $scope = $this->_ajaxformdata['scope'] ?? '';
        $mform->addElement('hidden', 'scope', $scope);
        $mform->setType('scope', PARAM_TEXT);

        /* IDs are passed in the following formats:
        For option scope: optionid-userid
        For optiondate scope: optionid-optiondateid-userid */
        $mform->addElement('hidden', 'checkedids', '');
        $mform->setType('checkedids', PARAM_TEXT);

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_RAW);

        if (!empty($this->_ajaxformdata['checkedids'])) {
            $mform->addElement('textarea', 'notes', get_string('notes', 'mod_booking'));
            $mform->setType('notes', PARAM_TEXT);

            if (count($this->get_checkedids_from_ajaxformdata()) > 1) {
                // Several rows are selected: by default, their individual notes are kept and the text is appended.
                $mform->addElement('advcheckbox', 'appendnotes', get_string('appendnotes', 'mod_booking'));
                $mform->setDefault('appendnotes', 1);
                $mform->addHelpButton('appendnotes', 'appendnotes', 'mod_booking');
            }
        } else {
            $mform->addElement(
                'html',
                '<div class="alert alert-warning">'
                . get_string('norowsselected', 'mod_booking')
                . '</div>'
            );
        }
    }

    /**
     * Check access for dynamic submission.
     *
     * @return void
     */
    protected function check_access_for_dynamic_submission(): void {
        // Presence and notes of a single date need the level of a date, which can be switched off for the site.
        optiondate_level::require_scope_enabled((string)($this->_ajaxformdata['scope'] ?? ''));

        $context = $this->get_module_context();
        $optionid = (int)($this->_ajaxformdata['optionid'] ?? 0);
        if (!report2_access::can_manage_option_answers($context, $optionid)) {
            require_capability('mod/booking:managebookedusers', $context);
        }

        // The capability only counts for the options of this booking instance.
        if (!empty($optionid) && !report2_access::option_belongs_to_context($optionid, $context)) {
            throw new moodle_exception('nopermissiontoaccesspage', 'mod_booking');
        }
    }

    /**
     * Process the form submission, used if form was submitted via AJAX
     *
     * This method can return scalar values or arrays that can be json-encoded, they will be passed to the caller JS.
     *
     * Submission data can be accessed as: $this->get_data()
     *
     * @return mixed
     */
    public function process_dynamic_submission() {
        global $DB;
        $data = $this->get_data();
        $scope = $data->scope ?? '';
        if (empty($scope)) {
            return $data;
        }
        if (empty($data->notes)) {
            $data->notes = '';
        }
        if (empty($data->optionid)) {
            $data->optionid = 0;
        }
        if (empty($data->checkedids)) {
            $data->checkedids = $data->id;
        }
        $checkedids = explode(',', $data->checkedids);
        // Just to make sure, we have no empty IDs here.
        $checkedids = array_filter($checkedids, fn($checkedid) => !empty($checkedid));
        // If it's still empty at this point, we just return.
        if (empty($checkedids)) {
            return $data;
        }

        // Bulk action: the text is added to the existing notes instead of replacing them.
        $append = !empty($data->appendnotes);
        if ($append && trim($data->notes) === '') {
            // Nothing to append, the existing notes stay as they are.
            return $data;
        }

        /* IDs are passed in the following formats:
        For option scope: optionid-userid
        For optiondate scope: optionid-optiondateid-userid */
        switch ($scope) {
            case 'optiondate':
                $context = $this->get_module_context();
                foreach ($checkedids as $checkedid) {
                    [$optionid, $optiondateid, $userid] = explode('-', $checkedid);
                    if (empty($optionid) || empty($optiondateid) || empty($userid)) {
                        continue;
                    }
                    if (!is_int((int) $optionid) || !is_int((int) $optiondateid) || !is_int((int) $userid)) {
                        continue;
                    }
                    // Only sessions of options of the booking instance the capability was checked for,
                    // and of options the user may manage (teachers only their own ones).
                    if (
                        !report2_access::option_belongs_to_context((int) $optionid, $context)
                        || !report2_access::optiondate_belongs_to_option((int) $optiondateid, (int) $optionid)
                        || !report2_access::can_manage_option_answers($context, (int) $optionid)
                    ) {
                        continue;
                    }
                    $optiondateanswer = new optiondate_answer($userid, $optiondateid, $optionid);
                    $notes = $data->notes;
                    if ($append) {
                        $existing = $optiondateanswer->get_record();
                        $notes = booking_option::append_note($existing->notes ?? '', $notes);
                    }
                    $optiondateanswer->add_or_update_notes($notes);
                }
                break;
            case 'option':
                $optionid = $data->optionid;
                $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
                $cmid = $settings->cmid;
                $answers = singleton_service::get_instance_of_booking_answers($settings);
                $bookinganswers = $answers->get_answers();
                $notes = $data->notes;
                // Note: In option scope, we have normal booking answer IDs.
                $selectedusers = [];
                foreach ($checkedids as $answerid) {
                    $answer = $bookinganswers[$answerid] ?? null;
                    if (empty($answer) || empty($answer->userid)) {
                        continue;
                    }
                    $selectedusers[] = $answer->userid;
                }
                $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
                $option->edit_notes($selectedusers, $notes, $append);
                break;
        }
        cache_helper::purge_by_event('setbackbookedusertable');
        return $data;
    }


    /**
     * Load in existing data as form defaults
     *
     * Can be overridden to retrieve existing values from db by entity id and also
     * to preprocess editor and filemanager elements
     *
     * Example:
     *     $this->set_data(get_entity($this->_ajaxformdata['cmid']));
     */
    public function set_data_for_dynamic_submission(): void {
        $data = (object)$this->_ajaxformdata;
        if (empty($data->notes)) {
            // A single selected row is edited, not rewritten: show its existing note.
            $existingnote = $this->get_existing_note_of_single_selection();
            if ($existingnote !== '') {
                $data->notes = $existingnote;
            }
        }
        $this->set_data($data);
    }

    /**
     * The IDs of the selected rows as they were passed to the form (array or comma separated string).
     *
     * @return array
     */
    private function get_checkedids_from_ajaxformdata(): array {
        $checkedids = $this->_ajaxformdata['checkedids'] ?? [];
        if (!is_array($checkedids)) {
            $checkedids = explode(',', (string) $checkedids);
        }
        return array_values(array_filter($checkedids, fn($checkedid) => !empty($checkedid)));
    }

    /**
     * The stored note, if exactly one row is selected.
     *
     * @return string empty if there is no note or if more (or less) than one row is selected
     */
    private function get_existing_note_of_single_selection(): string {
        global $DB;

        $checkedids = $this->get_checkedids_from_ajaxformdata();
        if (count($checkedids) !== 1) {
            return '';
        }
        $checkedid = (string) reset($checkedids);
        $context = $this->get_module_context();

        switch ((string) ($this->_ajaxformdata['scope'] ?? '')) {
            case 'option':
                // In option scope, we have normal booking answer IDs.
                $optionid = (int) ($this->_ajaxformdata['optionid'] ?? 0);
                $notes = $DB->get_field('booking_answers', 'notes', ['id' => (int) $checkedid, 'optionid' => $optionid]);
                return (string) ($notes ?: '');
            case 'optiondate':
                // Format: optionid-optiondateid-userid.
                $parts = array_map('intval', explode('-', $checkedid));
                if (count($parts) !== 3 || in_array(0, $parts, true)) {
                    return '';
                }
                [$optionid, $optiondateid, $userid] = $parts;
                // The same checks as for saving the notes.
                if (
                    !report2_access::option_belongs_to_context($optionid, $context)
                    || !report2_access::optiondate_belongs_to_option($optiondateid, $optionid)
                    || !report2_access::can_manage_option_answers($context, $optionid)
                ) {
                    return '';
                }
                $record = (new optiondate_answer($userid, $optiondateid, $optionid))->get_record();
                return (string) ($record->notes ?? '');
        }
        return '';
    }

    /**
     * Module context of the booking instance (system context without cmid).
     *
     * Capability checks use this context. get_context_for_dynamic_submission() may
     * return the system context instead, see booking_report_validation_context().
     *
     * @return context
     */
    protected function get_module_context(): context {
        $cmid = $this->_ajaxformdata['cmid'] ?? 0;
        if (empty($cmid)) {
            $cmid = $this->optional_param('cmid', 0, PARAM_INT);
            if ($cmid == 0) {
                return context_system::instance();
            }
        }
        return context_module::instance($cmid);
    }

    /**
     * Get context for dynamic submission.
     *
     * Users who may open the booked users reports without course login (setting
     * "reportrequirecourselogin" disabled) get the system context here, as the
     * web service would refuse the module context with "Not enrolled".
     *
     * @return context
     */
    protected function get_context_for_dynamic_submission(): context {
        return booking_report_validation_context($this->get_module_context());
    }

    /**
     * Returns url to set in $PAGE->set_url() when form is being rendered or submitted via AJAX
     *
     * This is used in the form elements sensitive to the page url, such as Atto autosave in 'editor'
     *
     * If the form has arguments (such as 'id' of the element being edited), the URL should
     * also have respective argument.
     *
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        $scope = $this->_ajaxformdata['scope'] ?? '';
        if (empty($scope)) {
            return new moodle_url('/mod/booking/report2.php');
        }
        // Optiondateid only exists in optiondate scope.
        if ($scope == 'optiondate') {
            $optiondateid = $this->_ajaxformdata['optiondateid'] ?? 0;
            if (empty($optiondateid)) {
                $optiondateid = $this->optional_param('optiondateid', 0, PARAM_INT);
            }
        }
        // Optionid exists in both scopes (option and optiondate).
        $optionid = $this->_ajaxformdata['optionid'] ?? 0;
        if (empty($optionid)) {
            $optionid = $this->optional_param('optionid', 0, PARAM_INT);
        }
        // Cmid exists in both scopes (option and optiondate).
        $cmid = $this->_ajaxformdata['cmid'] ?? 0;
        if (empty($cmid)) {
            $cmid = $this->optional_param('cmid', 0, PARAM_INT);
        }
        // URL depending on available scope ids.
        if (!empty($optionid) && !empty($optiondateid)) {
            return new moodle_url('/mod/booking/report2.php', ['optionid' => $optionid, 'optiondateid' => $optiondateid]);
        } else if (!empty($optionid) && empty($optiondateid)) {
            return new moodle_url('/mod/booking/report2.php', ['optionid' => $optionid]);
        } else if (!empty($cmid)) {
            return new moodle_url('/mod/booking/report2.php', ['cmid' => $cmid]);
        }
        return new moodle_url('/mod/booking/report2.php');
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     *
     */
    public function validation($data, $files) {
        $errors = [];
        return $errors;
    }

    /**
     * {@inheritDoc}
     * @see moodleform::get_data()
     */
    public function get_data() {
        $data = parent::get_data();
        return $data;
    }
}
