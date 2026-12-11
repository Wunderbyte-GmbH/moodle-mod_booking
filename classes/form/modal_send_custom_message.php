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
 * Modal dynamic form to send a custom message to selected booked users.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\form;

use mod_booking\booking;
use coding_exception;
use context;
use context_module;
use context_system;
use context_user;
use core_form\dynamic_form;
use Exception;
use mod_booking\event\custom_bulk_message_sent;
use mod_booking\event\custom_message_sent;
use mod_booking\message_controller;
use mod_booking\placeholders\placeholders_info;
use mod_booking\singleton_service;
use moodle_url;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->libdir/formslib.php");
require_once("$CFG->dirroot/mod/booking/lib.php");

/**
 * Modal dynamic form to send a custom message to selected booked users in report2.php.
 *
 * The recipient autocomplete lists all users booked on the current option.
 * If checkedids are passed, their users are preselected; otherwise the recipient
 * selection opens empty and users can be added manually before sending.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class modal_send_custom_message extends dynamic_form {
    /**
     * Get all booked users for a booking option as autocomplete options.
     * Protected so child classes can provide a different recipient pool
     * (e.g. the teachers of the option, see modal_send_message_to_teachers).
     *
     * @param int $optionid Booking option ID.
     * @return array<int, string>
     */
    protected function get_possible_recipients_for_custom_message(int $optionid): array {
        global $DB;

        if (empty($optionid)) {
            return [];
        }

        $records = $DB->get_records_sql(
            "SELECT DISTINCT u.id, u.firstname, u.lastname
               FROM {booking_answers} ba
               JOIN {user} u ON u.id = ba.userid
              WHERE ba.optionid = :optionid
                AND ba.waitinglist = :statusbooked
              ORDER BY u.lastname ASC, u.firstname ASC",
            [
                'optionid' => $optionid,
                'statusbooked' => MOD_BOOKING_STATUSPARAM_BOOKED,
            ]
        );

        $options = [];
        foreach ($records as $record) {
            $name = trim($record->firstname . ' ' . $record->lastname);
            $options[(int)$record->id] = $name . ' (' . (int)$record->id . ')';
        }

        return $options;
    }

    /**
     * Resolve the sender of the messages sent from the bookings tracker (report2.php),
     * depending on the global setting bookingstrackermessagesender: either the booking
     * manager of the instance (default, with the logged-in user as fallback if no valid
     * booking manager is set) or the logged-in user actually sending the message.
     *
     * @param int $cmid Course module ID of the booking instance.
     * @return stdClass
     */
    protected function get_message_sender(int $cmid): stdClass {
        global $USER;

        if (empty($cmid) || !empty(get_config('booking', 'bookingstrackermessagesender'))) {
            return $USER;
        }

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);
        if (!empty($bookingsettings->bookingmanageruser->id)) {
            return $bookingsettings->bookingmanageruser;
        }

        return $USER;
    }

    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;
        $submitdata = $this->_ajaxformdata;

        $mform->addElement('hidden', 'cmid', $submitdata['cmid'] ?? 0);
        $mform->setType('cmid', PARAM_INT);

        $mform->addElement('hidden', 'optionid', $submitdata['optionid'] ?? 0);
        $mform->setType('optionid', PARAM_INT);

        $mform->addElement('hidden', 'checkedids', $submitdata['checkedids'] ?? '');
        $mform->setType('checkedids', PARAM_TEXT);

        $possiblerecipients = $this->get_possible_recipients_for_custom_message((int)($submitdata['optionid'] ?? 0));
        if ($this->recipients_are_fixed()) {
            // The message goes to the whole recipient pool: show who that is, but
            // offer nothing to select. process_dynamic_submission() ignores any
            // submitted selection, see there.
            $names = implode(', ', array_map('s', $possiblerecipients));
            $mform->addElement(
                'static',
                'custommessagerecipientsall',
                get_string('custommessagerecipients', 'mod_booking'),
                get_string('custommessagerecipientsall', 'mod_booking', count($possiblerecipients)) .
                    '<details class="small text-muted"><summary>' .
                    get_string('custommessagerecipientsshow', 'mod_booking') .
                    '</summary>' . $names . '</details>'
            );
        } else {
            $autocompleteoptions = [
                'multiple' => true,
                'tags' => false,
            ];
            $mform->addElement(
                'autocomplete',
                'selecteduserids',
                get_string('custommessagerecipients', 'mod_booking'),
                $possiblerecipients,
                $autocompleteoptions
            );
            $mform->setType('selecteduserids', PARAM_INT);
            $mform->addRule('selecteduserids', null, 'required', null, 'client');
            $mform->addHelpButton('selecteduserids', 'custommessagerecipients', 'mod_booking');
        }

        // Show the sender of the message (not editable, resolved from the global setting).
        $sender = $this->get_message_sender((int)($submitdata['cmid'] ?? 0));
        $mform->addElement(
            'static',
            'custommessagesender',
            get_string('custommessagesender', 'mod_booking'),
            fullname($sender) . ' (' . $sender->email . ')'
        );

        // Placeholders info text (same collapsible as in the booking rules mail actions).
        $placeholders = placeholders_info::return_list_of_placeholders();
        $mform->addElement('html', get_string('helptext:placeholders', 'mod_booking', $placeholders));

        $mform->addElement(
            'text',
            'subject',
            get_string('subject'),
            ['size' => '64']
        );
        $mform->setType('subject', PARAM_TEXT);
        $mform->addRule('subject', null, 'required', null, 'client');

        $mform->addElement('editor', 'message', get_string('message', 'message'));
        $mform->setType('message', PARAM_RAW);
        $mform->addRule('message', null, 'required', null, 'client');

        $mform->addElement(
            'filepicker',
            'attachment',
            get_string('custommessageattachment', 'mod_booking'),
            null,
            ['maxbytes' => get_max_upload_file_size(), 'accepted_types' => '*']
        );
        $mform->addHelpButton('attachment', 'custommessageattachment', 'mod_booking');
    }

    /**
     * Validation.
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = [];

        // With fixed recipients there is no selection that could be missing.
        if (
            !$this->recipients_are_fixed()
            && (empty($data['selecteduserids']) || !is_array($data['selecteduserids']))
        ) {
            $errors['selecteduserids'] = get_string('required');
        }

        return $errors;
    }

    /**
     * Check access for dynamic submission.
     * @return void
     */
    protected function check_access_for_dynamic_submission(): void {
        require_capability('mod/booking:communicate', $this->get_module_context());
    }

    /**
     * Set data for dynamic submission.
     * @return void
     */
    public function set_data_for_dynamic_submission(): void {
        $data = (object) $this->_ajaxformdata;
        if (
            !$this->recipients_are_fixed()
            && (empty($data->selecteduserids) || !is_array($data->selecteduserids))
        ) {
            $data->selecteduserids = $this->get_preselected_userids($data);
        }
        // Initialise the filepicker with a fresh draft item so the upload widget renders correctly.
        $data->attachment = file_get_unused_draft_itemid();
        $this->set_data($data);
    }

    /**
     * User IDs that are preselected as recipients when the form opens.
     *
     * Here: the users of the rows checked in the table (checkedids are IDs of
     * booking answers). Without checked rows nobody is preselected. Child classes
     * opened by a button outside of the table preselect their whole recipient
     * pool instead, see get_all_possible_recipient_ids().
     *
     * @param stdClass $data The ajax form data (optionid, checkedids, ...).
     * @return int[]
     */
    protected function get_preselected_userids(stdClass $data): array {
        global $DB;

        $rawids = array_filter(array_map('intval', explode(',', $data->checkedids ?? '')));
        if (empty($rawids)) {
            return [];
        }

        [$insql, $inparams] = $DB->get_in_or_equal($rawids, SQL_PARAMS_NAMED);
        $selected = $DB->get_fieldset_select('booking_answers', 'userid', "id $insql", $inparams);
        return array_values(array_unique(array_map('intval', $selected)));
    }

    /**
     * User IDs of the whole recipient pool of the booking option. Helper for child
     * classes that preselect everybody in get_preselected_userids().
     *
     * @param stdClass $data The ajax form data (optionid, checkedids, ...).
     * @return int[]
     */
    protected function get_all_possible_recipient_ids(stdClass $data): array {
        return array_keys(
            $this->get_possible_recipients_for_custom_message((int)($data->optionid ?? 0))
        );
    }

    /**
     * Process dynamic submission and send messages to selected recipients.
     * @return stdClass|null
     */
    public function process_dynamic_submission() {
        global $DB, $USER;

        $data = $this->get_data();

        $cmid = (int) $data->cmid;
        $optionid = (int) $data->optionid;
        $subject = $data->subject ?? '';
        $messagetext = $data->message['text'] ?? '';

        $alloweduserids = array_keys($this->get_possible_recipients_for_custom_message($optionid));

        // With fixed recipients the selection stays empty, so the whole pool is
        // addressed below - whatever a manipulated request may have submitted. The
        // pool is read now, so users booked since the form was opened are included.
        $selecteduserids = [];
        if (
            !$this->recipients_are_fixed()
            && !empty($data->selecteduserids)
            && is_array($data->selecteduserids)
        ) {
            $selecteduserids = array_values(array_filter(array_map('intval', $data->selecteduserids)));
        }

        $userids = empty($selecteduserids)
            ? $alloweduserids
            : array_values(array_intersect($alloweduserids, $selecteduserids));

        if (empty($userids)) {
            return $data;
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $bookingid = $settings->bookingid;

        // Resolve the sender once, exactly like it was displayed in the form.
        $sender = $this->get_message_sender($cmid);

        // Read the uploaded draft file (if any) into a temp path once before sending.
        $tempfilepath = '';
        $attachmentfilename = '';
        $draftitemid = (int)($data->attachment ?? 0);
        if (!empty($draftitemid)) {
            $fs = get_file_storage();
            $usercontext = context_user::instance($USER->id);
            $draftfiles = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id', false);
            if (!empty($draftfiles)) {
                $uploadedfile = reset($draftfiles);
                $attachmentfilename = $uploadedfile->get_filename();
                $tempdir = make_request_directory();
                $tempfilepath = $tempdir . DIRECTORY_SEPARATOR . $attachmentfilename;
                $uploadedfile->copy_content_to($tempfilepath);
                $fs->delete_area_files($usercontext->id, 'user', 'draft', $draftitemid);
            }
        }

        foreach ($userids as $currentuserid) {
            try {
                $messagecontroller = new message_controller(
                    MOD_BOOKING_MSGCONTRPARAM_SEND_NOW,
                    MOD_BOOKING_MSGPARAM_CUSTOM_MESSAGE,
                    $cmid,
                    $optionid,
                    $currentuserid,
                    $bookingid,
                    null,
                    null,
                    $subject,
                    $messagetext
                );
                $messagecontroller->set_sender($sender);
                if (!empty($tempfilepath)) {
                    $messagecontroller->set_custom_attachment($tempfilepath, $attachmentfilename);
                }
                $messagecontroller->send_or_queue();
            } catch (Exception $e) {
                continue;
            }

            $event = custom_message_sent::create([
                'context' => context_system::instance(),
                'objectid' => $optionid,
                'userid' => $USER->id,
                'relateduserid' => $currentuserid,
                'other' => [
                    'cmid' => $cmid,
                    'optionid' => $optionid,
                    'bookingid' => $bookingid,
                    'subject' => $subject,
                    'message' => $messagetext,
                    'objectid' => $optionid,
                ],
            ]);
            $event->trigger();
            booking::purge_eventlog_cache();
        }

        // Fire bulk event if at least 75% of booked users and at least 3 users.
        $answers = singleton_service::get_instance_of_booking_answers($settings);
        $bookedusers = $answers->get_usersonlist();
        if ($this->should_fire_bulk_event() && !empty($userids) && !empty($bookedusers)) {
            $countselected = count($userids);
            $countbooked = count($bookedusers);
            if ($countselected >= 3 && ($countselected / $countbooked) >= 0.75) {
                $event = custom_bulk_message_sent::create([
                    'context' => context_system::instance(),
                    'objectid' => $optionid,
                    'userid' => $USER->id,
                    'relateduserid' => 0,
                    'other' => [
                        'cmid' => $cmid,
                        'optionid' => $optionid,
                        'bookingid' => $bookingid,
                        'subject' => $subject,
                        'message' => $messagetext,
                        'objectid' => $optionid,
                    ],
                ]);
                $event->trigger();
                booking::purge_eventlog_cache();
            }
        }

        // Build success feedback message with user full names.
        $userobjects = $DB->get_records_list('user', 'id', $userids, '', 'id, firstname, lastname');
        $namelist = implode(', ', array_map(
            fn($u) => trim($u->firstname . ' ' . $u->lastname),
            $userobjects
        ));
        $data->message = get_string('custommessagessentto', 'mod_booking', $namelist);
        $data->success = 1;

        return $data;
    }

    /**
     * Whether the message always goes to the whole recipient pool. The form then
     * lists the recipients instead of offering a selection, and a submitted
     * selection is ignored. Child classes that promise a message to "all" turn
     * this on (see modal_send_message_to_bookedusers).
     *
     * @return bool
     */
    protected function recipients_are_fixed(): bool {
        return false;
    }

    /**
     * Whether the custom_bulk_message_sent event should be fired when enough of the
     * booked users are addressed. Child classes with a different recipient pool
     * (e.g. the teachers of the option) turn this off, as the "share of booked users"
     * semantics don't apply to them.
     *
     * @return bool
     */
    protected function should_fire_bulk_event(): bool {
        return true;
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
        $cmid = (int) ($this->_ajaxformdata['cmid'] ?? 0);

        if (empty($cmid)) {
            return context_system::instance();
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
     * Get page URL for dynamic submission.
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return new moodle_url('/mod/booking/report2.php', [
            'optionid' => $this->_ajaxformdata['optionid'] ?? 0,
        ]);
    }
}
