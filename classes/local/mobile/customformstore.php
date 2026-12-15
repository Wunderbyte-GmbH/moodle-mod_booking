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
 * The cartstore class handles the in and out of the cache.
 *
 * @package mod_booking
 * @author Georg Maißer
 * @copyright 2024 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\local\mobile;

use cache;
use mod_booking\bo_availability\conditions\customform;
use mod_booking\booking_answers\booking_answers;
use mod_booking\local\customform\customform_places;
use mod_booking\local\customform\customformelements;
use mod_booking\local\pending_prebooking_data;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\singleton_service;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Class cartstore
 *
 * @author Georg Maißer
 * @copyright 2024 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class customformstore {
    /** @var string area of the form values in the data kept for reservations */
    public const PENDINGAREA = 'customform';

    /** @var int */
    protected $userid = 0;

    /** @var int */
    protected $itemid = 0;

    /** @var object */
    protected $cache = null;

    /** @var string */
    protected $cachekey = '';

    /**
     * Cartstore constructor.
     * @param int $userid
     * @param int $itemid
     * @return void
     */
    public function __construct(int $userid, int $itemid) {
        $this->userid = $userid;
        $this->itemid = $itemid;
        $this->cache = cache::make('mod_booking', 'customformuserdata');
        $this->cachekey = $userid . "_" . $itemid . '_customform';
    }
    /**
     * Validates each submission entry.
     * @return object
     */
    public function get_customform_data() {
        return $this->cache->get($this->cachekey);
    }

    /**
     * Validates each submission entry.
     * @param object $data
     * @return void
     */
    public function set_customform_data($data) {
        $this->cache->set($this->cachekey, self::list_values_as_text($data));
    }

    /**
     * Values of booking form elements are stored as text. An element of a booking extension may
     * submit a list (e.g. a multiple select); it is stored comma separated.
     *
     * @param mixed $data the submitted form data
     * @return mixed
     */
    private static function list_values_as_text($data) {
        if (!is_object($data)) {
            return $data;
        }
        foreach (get_object_vars($data) as $key => $value) {
            if (!is_array($value)) {
                continue;
            }
            $type = customform_places::type_of_key((string)$key);
            if ($type === null || customformelements::get_class($type) === null) {
                continue;
            }
            $data->{$key} = implode(',', array_map('strval', array_filter($value, 'is_scalar')));
        }
        return $data;
    }

    /**
     * Validates each submission entry.
     * @return void
     */
    public function delete_customform_data() {
        $this->cache->delete($this->cachekey);
    }

    /**
     * Form values to be written into a booking answer: from the cache or, if the cache entry is gone,
     * from the data kept for a reservation (payment confirmed after the reservation expired).
     *
     * @return object|false
     */
    public function get_customform_data_for_answer() {
        $data = $this->get_customform_data();
        if (!empty($data)) {
            return $data;
        }
        return pending_prebooking_data::get($this->userid, $this->itemid, self::PENDINGAREA);
    }

    /**
     * Keep the form values of a reservation until the user is booked.
     *
     * @param object $data
     * @return void
     */
    public function keep_for_reservation($data): void {
        pending_prebooking_data::save($this->userid, $this->itemid, self::PENDINGAREA, $data);
    }

    /**
     * Remove the form values kept for a reservation.
     *
     * @return void
     */
    public function delete_kept_data(): void {
        pending_prebooking_data::delete($this->userid, $this->itemid, self::PENDINGAREA);
    }

    /**
     * Server-side form validation.
     * @param object $customform
     * @param array $data
     * @return array $errors
     */
    public function validation($customform, $data): array {
        $errors = [];
        foreach ($customform as $key => $formelement) {
            $identifier = customform::get_element_identifier($formelement, (int)$key);
            if (
                $formelement->formtype == 'url' &&
                !self::isvalidhttpurl($data[$identifier])
            ) {
                $errors[$identifier] = get_string('bocondcustomformurlerror', 'mod_booking');
            } else if (
                $formelement->formtype == 'mail' &&
                !filter_var($data[$identifier], FILTER_VALIDATE_EMAIL)
            ) {
                $errors[$identifier] = get_string('bocondcustomformmailerror', 'mod_booking');
            } else if (
                $formelement->formtype == 'select'
            ) {
                $lines = explode(PHP_EOL, $formelement->value);
                foreach ($lines as $line) {
                    $linearray = explode(' => ', $line);
                    if (isset($linearray[2]) && $linearray[0] == $data[$identifier]) {
                        $settings = singleton_service::get_instance_of_booking_option_settings($data['id']);
                        $ba = singleton_service::get_instance_of_booking_answers($settings);
                        $expectedvalue = $linearray[0];
                        $filteredba = array_filter(
                            $ba->get_usersonlist(),
                            function ($userbookings) use ($identifier, $expectedvalue) {
                                return isset($userbookings->$identifier) && $userbookings->$identifier === $expectedvalue;
                            }
                        );
                        if (count($filteredba) >= $linearray[2] && !empty($linearray[2])) {
                            $errors[$identifier] = get_string(
                                'bocondcustomformfullybooked',
                                'mod_booking',
                                $linearray[1]
                            );
                        }
                        break;
                    }
                }
            } else if (
                $formelement->formtype == 'enrolusersaction'
            ) {
                $rawvalue = $data[$identifier];
                if (!preg_match('/^\d+$/', (string) $rawvalue)) {
                    $errors[$identifier] = get_string('error:enrolusersactionnotnumeric', 'mod_booking');
                } else {
                    $nritems = (int) $rawvalue;
                    if ($nritems === 0) {
                        $errors[$identifier] = get_string('error:chooseint', 'mod_booking');
                    } else {
                        $error = $this->places_capacity_error($nritems, (int)$data['id']);
                        if ($error !== '') {
                            $errors[$identifier] = $error;
                        }
                    }
                }
            } else if (($elementclass = customformelements::get_class((string)$formelement->formtype)) !== null) {
                // A type of a booking extension validates its own value.
                $error = $elementclass::validate(
                    $identifier,
                    $formelement,
                    $data,
                    singleton_service::get_instance_of_booking_option_settings($this->itemid),
                    $this->userid
                );
                // If its value defines places, they have to fit like those of "Enrol multiple users".
                if ($error === '' && customform_places::type_defines_places((string)$formelement->formtype)) {
                    $nritems = customform_places::places_of_value(
                        (string)$formelement->formtype,
                        $data[$identifier] ?? '',
                        $formelement
                    );
                    if ($nritems > 0) {
                        $error = $this->places_capacity_error($nritems, (int)$data['id']);
                    }
                }
                if ($error !== '') {
                    $errors[$identifier] = $error;
                }
            }
            if (
                !empty($formelement->notempty)
                && isset($data[$identifier])
            ) {
                if (empty(trim($data[$identifier]))) {
                    $errors[$identifier] = get_string('error:mustnotbeempty', 'mod_booking');
                }
            }
        }
        return $errors;
    }

    /**
     * Validates each submission entry.
     * @param string $url
     * @return bool
     */
    public function isvalidhttpurl($url) {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        return preg_match('/^https?:\/\//', $url);
    }

    /**
     * Validates each submission entry.
     * @param object $customform
     * @param array $errors
     * @return object
     */
    public function translate_errors($customform, $errors) {
        foreach ($customform as $key => &$customitem) {
            $keyerroritem = customform::get_element_identifier($customitem, (int)$key);
            if (isset($errors[$keyerroritem])) {
                $customitem->error = $errors[$keyerroritem];
            } else {
                $customitem->error = false;
            }
        }
        unset($customitem); // Important: Break the reference after the loop!
        return $customform;
    }

    /**
     * This will return the value a user has submitted for a given form.
     * If two forms have the same label, the first vlaue will be returned.
     *
     * @param string $key
     *
     * @return string
     *
     */
    public function return_value_for_label(string $key) {

        $settings = singleton_service::get_instance_of_booking_option_settings($this->itemid);
        $formsarray = customform::return_formelements($settings);

        if (!$data = $this->get_customform_data()) {
            return false;
        }

        if (!$element = customform::find_element_by_id($formsarray, (int)$key)) {
            return false;
        }

        $identifier = customform::get_element_identifier($element, (int)$key);

        return $data->{$identifier} ?? '';
    }

    /**
     * Modifiy price according to data in customform.
     *
     * @param float $price
     * @param string $priceidentifier
     *
     * @return float
     */
    public function modify_price(float $price, string $priceidentifier): float {
        $settings = singleton_service::get_instance_of_booking_option_settings($this->itemid);
        $formdata = customform::return_formelements($settings);
        $data = (array) $this->get_customform_data(); // One of the values here indicates the right key for formdata.

        foreach ($formdata as $formdatakey => $formelement) {
            $additionalprice = 0;
            if (
                !isset($formelement->formtype) ||
                (!isset($formelement->value) && !customform_places::type_defines_places((string)$formelement->formtype))
            ) {
                continue;
            }
            switch ($formelement->formtype) {
                case "select":
                    $key = customform::get_element_identifier($formelement, (int)$formdatakey);
                    $lines = explode(PHP_EOL, $formelement->value);
                    foreach ($lines as $line) {
                        $linearray = explode(' => ', $line);
                        if (
                            isset($linearray[3])
                            && isset($data[$key]) && $data[$key] == $linearray[0]
                        ) {
                            $additionalprice = $this->get_price_for_user($linearray[3]);
                        }
                    }
                    $price += $additionalprice;
                    break;
                case "enrolusersaction":
                    $key = customform::get_element_identifier($formelement, (int)$formdatakey);
                    if (isset($data[$key])) {
                        $factor = (int) $data[$key];
                        $price = $price * $factor;
                    }
                    break;
                default:
                    // An element of a booking extension that defines places multiplies the price like
                    // "Enrol multiple users".
                    if (customform_places::type_defines_places((string)$formelement->formtype)) {
                        $key = customform::get_element_identifier($formelement, (int)$formdatakey);
                        if (isset($data[$key])) {
                            $price = $price * customform_places::places_of_value(
                                (string)$formelement->formtype,
                                $data[$key],
                                $formelement
                            );
                        }
                    }
                    break;
            }
        }
        return round($price, 2);
    }

    /**
     * Get price and currency for user.
     *
     * @param string $pricedata
     *
     * @return string
     *
     */
    public function get_price_and_currency_for_user(string $pricedata): string {

        if (empty($pricedata)) {
            return "";
        }
        if (is_numeric($pricedata)) {
            $price = (float) $pricedata;
        } else {
            $price = $this->get_price_for_user($pricedata);
        }

        return format_float((float)$price, 2) . ' ' . get_config('booking', 'globalcurrency');
    }

    /**
     * Get price for user.
     *
     * @param string $pricedata
     * @param string $priceidentifier
     *
     * @return float
     *
     */
    private function get_price_for_user(string $pricedata, string $priceidentifier = ""): float {
        // If we have only one price (for all price categories), we can return it right away.
        if (strpos($pricedata, ',') === false && is_numeric($pricedata)) {
            return (float)$pricedata;
        }
        $pairs = explode(',', $pricedata);
        $categoryprices = [];
        foreach ($pairs as $pair) {
            if (strpos($pair, ':') === false) {
                continue;
            }
            [$key, $value] = explode(':', $pair);
            $categoryprices[$key] = (float)$value;
        }

        if (empty($priceidentifier)) {
            $user = singleton_service::get_instance_of_user($this->userid);
            $priceidentifier = singleton_service::get_pricecategory_for_user($user);
        }

        if (in_array($priceidentifier, array_keys($categoryprices))) {
            return $categoryprices[$priceidentifier];
        } else if (isset($categoryprices['default'])) {
            return $categoryprices['default'];
        }
        return 0;
    }

    /**
     * Checks that the given number of places fits into the free places of the option and, on a slot
     * booking option, into the free seats of the selected slots.
     *
     * @param int $nritems number of places
     * @param int $optionid
     * @return string the error message for the user, an empty string if the places fit
     */
    private function places_capacity_error(int $nritems, int $optionid): string {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        // A user who may overbook (e.g. a cashier) can ask for more places than are free.
        if (!empty($settings->maxanswers) && !customform_places::acting_user_may_overbook()) {
            $ba = singleton_service::get_instance_of_booking_answers($settings);
            // Usersonlist already contains both booked and reserved users.
            $freeonlist = $settings->maxanswers - booking_answers::count_places($ba->get_usersonlist());
            if ($nritems > $freeonlist) {
                return get_string('error:enrolusersactionexceedscapacity', 'mod_booking', max(0, $freeonlist));
            }
        }
        // On a slot booking option the places also have to fit on the selected slots.
        if (!empty($settings->slotconfig)) {
            $slotstore = new slotbookingstore($this->userid, $optionid);
            $ranges = $slotstore->get_selected_ranges($slotstore->get_slotbooking_data());
            if (!empty($ranges)) {
                $freeseats = slot_availability::get_free_seats(
                    $optionid,
                    $ranges,
                    slot_availability::get_active_answer_ids_for_user($optionid, $this->userid)
                );
                if ($nritems > $freeseats) {
                    return get_string('error:enrolusersactionexceedscapacity', 'mod_booking', $freeseats);
                }
            }
        }
        return '';
    }
}
