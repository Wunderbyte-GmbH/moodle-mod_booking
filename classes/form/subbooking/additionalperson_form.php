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
 * Dynamic change semester form
 *
 * @package mod_booking
 * @copyright 2021 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\form\subbooking;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("$CFG->libdir/formslib.php");

use cache;
use cache_helper;
use context;
use context_system;
use core_form\dynamic_form;
use html_writer;
use mod_booking\booking_subbookit;
use mod_booking\local\bookingworkflow\bookforothers;
use mod_booking\singleton_service;
use mod_booking\subbookings\subbookings_info;
use moodle_exception;
use moodle_url;
use stdClass;

/**
 * Add holidays form.
 *
 * @copyright Wunderbyte GmbH <info@wunderbyte.at>
 * @author Bernhard Fischer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class additionalperson_form extends dynamic_form {
    /** @var int $id */
    private $id = null;

    /**
     * Get context for dynamic submission.
     * @return context
     */
    protected function get_context_for_dynamic_submission(): context {
        return context_system::instance();
    }

    /**
     * Check access for dynamic submission.
     * The persons can be entered for another user only by someone who may book for this user (e.g. a cashier).
     * @return void
     */
    protected function check_access_for_dynamic_submission(): void {
        global $USER;

        require_capability('mod/booking:conditionforms', context_system::instance());

        $userid = $this->get_userid();
        if ($userid !== (int)$USER->id) {
            $subbooking = subbookings_info::get_subbooking_by_area_and_id('subbooking', (int)($this->_ajaxformdata['id'] ?? 0));
            [$allowed, ] = empty($subbooking->optionid) ? [false] :
                bookforothers::check_booking_capability((int)$subbooking->optionid, (int)$USER->id, $userid);
            if (!$allowed) {
                throw new moodle_exception('norighttoaccess', 'mod_booking');
            }
        }
    }

    /**
     * The user the persons are booked for: the current user or, e.g. for a cashier, the user booked for.
     * @return int
     */
    private function get_userid(): int {
        global $USER;
        $userid = (int)($this->_ajaxformdata['userid'] ?? 0);
        return empty($userid) ? (int)$USER->id : $userid;
    }

    /**
     * Set data for dynamic submission.
     * @return void
     */
    public function set_data_for_dynamic_submission(): void {
        $formdata = $this->_ajaxformdata;

        $data = self::get_data_from_cache(
            (int)$formdata['id'],
            singleton_service::get_instance_of_user($this->get_userid())
        );

        $this->set_data($data);
    }

    /**
     * Process dynamic submission.
     * @return stdClass|null
     */
    public function process_dynamic_submission(): stdClass {
        $data = $this->get_data();

        self::store_data_in_cache($data, singleton_service::get_instance_of_user($this->get_userid()));

        return $data;
    }

    /**
     * Form definition.
     * @return void
     */
    public function definition(): void {

        $formdata = $this->_ajaxformdata;
        $mform = $this->_form;

        $id = $formdata['id'];
        $subbooking = subbookings_info::get_subbooking_by_area_and_id('subbooking', $id);

        // The persons are stored for the user who books, who is not the current user when a cashier books.
        $userid = $this->get_userid();
        $user = singleton_service::get_instance_of_user($userid);

        // The maximum of the subbooking or of the site setting. The browser can send any number, so we never take more.
        $maxpersons = $subbooking->get_maxpersons();

        // We know this is already a filled out form when we have this key.
        if (isset($formdata["subbooking_addpersons"])) {
            $data = (object)$formdata;
            $data->subbooking_addpersons = max(0, min((int)$data->subbooking_addpersons, $maxpersons));

            self::store_data_in_cache($data, $user);
        } else {
            // We still might find sth in cache.
            $data = self::get_data_from_cache($id, $user);
        }

        $mform->addElement('hidden', 'id', $id);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'optionid', $subbooking->optionid ?? 0);
        $mform->setType('optionid', PARAM_INT);
        $mform->addElement('hidden', 'userid', $userid);
        $mform->setType('userid', PARAM_INT);

        $mform->addElement(
            'static',
            'subbookingaddpersondescription',
            '',
            $subbooking->description ?? get_string('subbookingadditionalperson_desc', 'mod_booking')
        );

        // Numbers above the free places stay in the menu, but cannot be chosen. A note says why.
        $freeplaces = $subbooking->get_free_places_for_persons($userid);
        $selectattributes = [];
        if ($freeplaces !== null && $freeplaces < $maxpersons) {
            $noteid = 'mod-booking-addpersons-note-' . (int)$id;
            $note = self::get_free_places_message($freeplaces);
            $mform->addElement('html', html_writer::div($note, 'alert alert-warning', ['id' => $noteid]));
            // Screen readers read the note together with the menu.
            $selectattributes['aria-describedby'] = $noteid;
        }

        $personselect = $mform->createElement(
            'select',
            'subbooking_addpersons',
            get_string('subbookingaddpersons', 'mod_booking'),
            [],
            $selectattributes
        );
        for ($number = 0; $number <= $maxpersons; $number++) {
            $disabled = ($freeplaces !== null && $number > $freeplaces) ? ['disabled' => 'disabled'] : null;
            $personselect->addOption((string)$number, $number, $disabled);
        }

        $mform->registerNoSubmitButton('btn_addperson');
        $buttonargs = ['style' => 'visibility:hidden;'];
        $categoryselect = [
            $personselect,
            $mform->createElement(
                'submit',
                'btn_addperson',
                get_string('subbookingaddpersons', 'mod_booking'),
                $buttonargs
            ),
        ];
        $mform->addGroup($categoryselect, 'subbooking_addpersons', get_string('subbookingaddpersons', 'mod_booking'), ' ', false);
        $mform->setType('btn_addperson', PARAM_NOTAGS);

        $bookedpersons = max(0, min((int)($data->subbooking_addpersons ?? 0), $maxpersons));
        $counter = 1;
        while ($counter <= $bookedpersons) {
            $mform->addElement('static', 'person_' . $counter, '', get_string('personnr', 'mod_booking', $counter));
            $mform->addElement('text', 'person_firstname_' . $counter, get_string('firstname'));
            $mform->setType('person_firstname_' . $counter, PARAM_TEXT);
            $mform->addElement('text', 'person_lastname_' . $counter, get_string('lastname'));
            $mform->setType('person_lastname_' . $counter, PARAM_TEXT);
            $mform->addElement('text', 'person_age_' . $counter, get_string('age', 'mod_booking'));
            $mform->setType('person_age_' . $counter, PARAM_INT);
            $counter++;
        }

        // We only show the "Add to cart button" when we actually have sth to add to the cart.
        if ($bookedpersons > 0) {
            $settings = singleton_service::get_instance_of_booking_option_settings($subbooking->optionid);
            $html = booking_subbookit::render_bookit_button($settings, $subbooking->id, $userid);
            $mform->addElement('html', $html);
        }
    }

    /**
     * Server-side form validation.
     * @param array $data
     * @param array $files
     * @return array $errors
     */
    public function validation($data, $files): array {
        $errors = [];

        $counter = 1;
        $subbooking = subbookings_info::get_subbooking_by_area_and_id('subbooking', (int)$data['id']);
        // Every additional person needs a free place: the same number as for the menu of the form.
        // The places can be gone while the form is open, and a disabled number can still be sent.
        $persons = (int)($data['subbooking_addpersons'] ?? 0);
        $freeplaces = $subbooking->get_free_places_for_persons($this->get_userid());
        if ($persons > 0 && $freeplaces !== null && $persons > $freeplaces) {
            $errors['subbooking_addpersons'] = self::get_free_places_message($freeplaces);
        }

        while ($persons >= $counter) {
            if (empty($data['person_firstname_' . $counter])) {
                $errors['person_firstname_' . $counter] = get_string('error:entervalue', 'mod_booking');
            }
            if (empty($data['person_lastname_' . $counter])) {
                $errors['person_lastname_' . $counter] = get_string('error:entervalue', 'mod_booking');
            }
            if (empty($data['person_age_' . $counter])) {
                $errors['person_age_' . $counter] = get_string('error:entervalue', 'mod_booking');
            }
            $counter++;
        }

        return $errors;
    }

    /**
     * The text for the free places of the additional persons (the note above the menu and the error).
     *
     * @param int $freeplaces
     * @return string
     */
    private static function get_free_places_message(int $freeplaces): string {
        if ($freeplaces === 0) {
            return get_string('subbookingaddpersonsnoplaceleft', 'mod_booking');
        }
        if ($freeplaces === 1) {
            return get_string('subbookingaddpersonsoneplaceleft', 'mod_booking');
        }
        return get_string('subbookingaddpersonsplacesleft', 'mod_booking', $freeplaces);
    }

    /**
     * Get page URL for dynamic submission.
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return new moodle_url('/mod/booking/view.php', ['id' => $this->id]);
    }

    /**
     * Helper function to store data in cache.
     *
     * @param object $data
     * @param ?object $user
     * @return void
     */
    public static function store_data_in_cache($data, ?object $user = null) {

        global $USER;

        if (!$user) {
            $user = $USER;
        }

        $subbooking = subbookings_info::get_subbooking_by_area_and_id('subbooking', $data->id);

        // Todo: get these values.
        $userid = $user->id; // Might be a different user!
        $optionid = $subbooking->optionid;
        $subbookingid = $subbooking->id;

        $cache = cache::make('mod_booking', 'subbookingforms');
        $cachekey = $userid . '_' . $optionid . '_' . $subbookingid;

        $cache->set($cachekey, $data);
    }

    /**
     * Helper function to store data in cache.
     *
     * @param int $subbookingid
     * @param object|null $user
     * @return object
     */
    public static function get_data_from_cache($subbookingid, ?object $user = null) {

        global $USER;

        if (!$user) {
            $user = $USER;
        }

        $subbooking = subbookings_info::get_subbooking_by_area_and_id('subbooking', $subbookingid);

        // Todo: get these values.
        $userid = $user->id; // Might be a different user!
        $optionid = $subbooking->optionid;
        $subbookingid = $subbooking->id;

        $cache = cache::make('mod_booking', 'subbookingforms');
        $cachekey = $userid . '_' . $optionid . '_' . $subbookingid;

        return $cache->get($cachekey);
    }
}
