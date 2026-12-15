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
 * Control and manage booking dates.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\option\fields;

use mod_booking\bo_availability\bo_info;
use context_module;
use mod_booking\booking_option_settings;
use mod_booking\option\fields_info;
use mod_booking\option\field_base;
use mod_booking\singleton_service;
use MoodleQuickForm;
use stdClass;

/**
 * Class to handle one property of the booking_option_settings class.
 *
 * @copyright Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class json extends field_base {
    /**
     * Name of the form element that carries the signed json of a new option.
     * @var string
     */
    public const NEWOPTIONJSON = 'newoptionjson';

    /**
     * Name under which the CSV import passes on a column "json".
     * @var string
     */
    public const IMPORTEDJSON = 'importedjson';

    /**
     * Keys of the json that need more than the right to edit the option, with the capability that
     * allows to set them. A new key that is guarded by a capability has to be added here.
     * @var array
     */
    public const GUARDEDKEYS = [
        'boactions' => 'mod/booking:managebookingactions',
        'templatename' => 'mod/booking:manageoptiontemplates',
        'enable_todolist' => 'bookingextension/todolist:edittodolist',
    ];

    /**
     * This ID is used for sorting execution.
     * @var int
     */
    public static $id = MOD_BOOKING_OPTION_FIELD_JSON;

    /**
     * Some fields are saved with the booking option...
     * This is normal behaviour.
     * Some can be saved only post save (when they need the option id).
     * @var int
     */
    public static $save = MOD_BOOKING_EXECUTION_NORMAL;

    /**
     * This identifies the header under which this particular field should be displayed.
     * @var string
     */
    public static $header = MOD_BOOKING_HEADER_GENERAL;

    /**
     * An int value to define if this field is standard or used in a different context.
     * @var array
     */
    public static $fieldcategories = [MOD_BOOKING_OPTION_FIELD_NECESSARY];

    /**
     * Additionally to the classname, there might be others keys which should instantiate this class.
     * @var array
     */
    public static $alternativeimportidentifiers = [];

    /**
     * This is an array of incompatible field ids.
     * @var array
     */
    public static $incompatiblefields = [];

    /**
     * This function interprets the value from the form and, if useful...
     * ... relays it to the new option class for saving or updating.
     * @param stdClass $formdata
     * @param stdClass $newoption
     * @param int $updateparam
     * @param ?mixed $returnvalue
     * @return string // If no warning, empty string.
     */
    public static function prepare_save_field(
        stdClass &$formdata,
        stdClass &$newoption,
        int $updateparam,
        $returnvalue = null
    ): array {

        // A json value in the data comes from the server: from set_data() of an import or from code
        // that builds the data of an option itself. The option form has no element of this name,
        // so a value that a browser sends with the form never arrives here.
        if (isset($formdata->json)) {
            $newoption->json = $formdata->json;
            return [];
        }

        // The form does not carry the json of the option. For an existing option we start from the
        // stored value, and every field class then writes its own keys.
        $optionid = (int)($formdata->id ?? 0);
        if ($optionid > 0) {
            $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
            $newoption->json = $settings->json ?? '{}';
            return [];
        }

        // A new option has no stored value. It only takes over a json that the server handed to the
        // form of this user (from a template or from the option that is duplicated).
        $newoption->json = self::get_verified_json((string)($formdata->{self::NEWOPTIONJSON} ?? ''));

        return [];
    }

    /**
     * Returns the json together with a signature for the current user, as it is put into the form of a new option.
     *
     * @param string $json
     * @return string
     */
    public static function sign_json(string $json): string {
        global $USER;
        return hash_hmac('sha256', (int)$USER->id . ':' . $json, self::get_secret()) . ':' . $json;
    }

    /**
     * Returns the json of a signed value, if the server signed exactly this json for the current user.
     * For everything else the empty json is returned.
     *
     * @param string $signedjson
     * @return string
     */
    public static function get_verified_json(string $signedjson): string {
        $parts = explode(':', $signedjson, 2);
        if (count($parts) !== 2 || $parts[1] === '') {
            return '{}';
        }
        if (!hash_equals(self::sign_json($parts[1]), $signedjson)) {
            return '{}';
        }
        return $parts[1];
    }

    /**
     * Returns the json a user imports for an option, without the keys this user may not set: these
     * keep the value that is stored for the option, or stay away when nothing is stored.
     *
     * @param string $importedjson
     * @param booking_option_settings $settings the stored option, empty settings for a new option
     * @param int $cmid course module id of the booking instance the option is imported into
     * @return string
     */
    public static function merge_imported_json(string $importedjson, booking_option_settings $settings, int $cmid): string {
        $stored = json_decode($settings->json ?? '{}');
        $stored = is_object($stored) ? $stored : new stdClass();
        $imported = json_decode($importedjson);
        if (!is_object($imported)) {
            // Nothing usable was imported, so the option keeps what it has.
            return json_encode($stored);
        }

        $context = !empty($cmid) ? context_module::instance($cmid, IGNORE_MISSING) : null;
        foreach (self::GUARDEDKEYS as $key => $capability) {
            if (!empty($context) && !empty(get_capability_info($capability)) && has_capability($capability, $context)) {
                continue;
            }
            if (property_exists($stored, $key)) {
                $imported->{$key} = $stored->{$key};
            } else {
                unset($imported->{$key});
            }
        }
        return json_encode($imported);
    }

    /**
     * The secret of this site for the signature. It is created on first use and never leaves the server.
     *
     * @return string
     */
    private static function get_secret(): string {
        $secret = (string)get_config('booking', 'optionjsonsecret');
        if ($secret === '') {
            $secret = random_string(64);
            set_config('optionjsonsecret', $secret, 'booking');
        }
        return $secret;
    }

    /**
     * Instance form definition
     * @param MoodleQuickForm $mform
     * @param array $formdata
     * @param array $optionformconfig
     * @param array $fieldstoinstanciate
     * @param bool $applyheader
     * @return void
     */
    public static function instance_form_definition(
        MoodleQuickForm &$mform,
        array &$formdata,
        array $optionformconfig,
        $fieldstoinstanciate = [],
        $applyheader = true
    ) {

        // The json of an option is not sent to the browser and back: hidden fields are controlled by
        // the browser, so everybody who may save an option could set any key of the json. Only the form
        // of a new option carries a json (of a template or of the option that is duplicated), and this
        // value is signed by the server.
        $optionid = $formdata['id'] ?? $formdata['optionid'] ?? 0;
        if (empty($optionid)) {
            $mform->addElement('hidden', self::NEWOPTIONJSON, self::sign_json('{}'));
            $mform->setType(self::NEWOPTIONJSON, PARAM_RAW);
        }
    }

    /**
     * Standard function to transfer stored value to form.
     * @param stdClass $data
     * @param booking_option_settings $settings
     * @return void
     * @throws dml_exception
     */
    public static function set_data(stdClass &$data, booking_option_settings $settings) {

        global $DB;
        if (!empty($data->importing) && isset($data->{self::IMPORTEDJSON})) {
            // The json of a file a user imports. The option is known here, as the fields that find it run first.
            $data->json = self::merge_imported_json(
                (string)$data->{self::IMPORTEDJSON},
                $settings,
                (int)($data->cmid ?? $settings->cmid ?? 0)
            );
            unset($data->{self::IMPORTEDJSON});
        } else if (!empty($data->importing)) {
            $data->json = $data->json ?? $settings->json ?? '{}';
        } else {
            $data->json = $settings->json ?? '{}';
            // The form of a new option keeps the signed json it already carries, e.g. the one of a
            // template, when it is reloaded. In all other cases the stored json is signed: this is
            // how the json of a template or of a duplicated option gets into the form of the new option.
            if (
                !empty($data->id)
                || self::get_verified_json((string)($data->{self::NEWOPTIONJSON} ?? '')) === '{}'
            ) {
                $data->{self::NEWOPTIONJSON} = self::sign_json($data->json);
            }
        }
    }
}
