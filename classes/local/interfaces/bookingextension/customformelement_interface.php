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

namespace mod_booking\local\interfaces\bookingextension;

use mod_booking\booking_option_settings;
use MoodleQuickForm;
use stdClass;

/**
 * An element type a booking extension brings for the booking form (customform condition).
 *
 * A booking extension provides its types as classes in the namespace
 * bookingextension_<name>\local\customformelements. They are offered in the option form while
 * the extension is installed and enabled.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface customformelement_interface {
    /**
     * The key of the type.
     *
     * It is stored as formtype of the element and is part of the key the value gets in the booking
     * answer: customform_<type>_<elementid>. It consists of lower case letters and digits, starts
     * with a letter, and must not be the key of a built-in type or of another extension.
     *
     * @return string
     */
    public static function get_type(): string;

    /**
     * The name of the type, shown in the type select of the option form.
     *
     * @return string
     */
    public static function get_name(): string;

    /**
     * Adds the element to the booking form of the user.
     *
     * The value has to be submitted under the given identifier, so that it is validated and
     * stored with the booking answer. Further fields may be added next to it.
     *
     * @param MoodleQuickForm $mform the booking form
     * @param string $identifier name of the form field, customform_<type>_<elementid>
     * @param stdClass $formelement the element as configured on the option (label, value, notempty)
     * @param booking_option_settings $settings the booking option
     * @param int $userid the user the booking is for
     * @return void
     */
    public static function add_to_form(
        MoodleQuickForm $mform,
        string $identifier,
        stdClass $formelement,
        booking_option_settings $settings,
        int $userid
    ): void;

    /**
     * Checks the submitted value of the element on the server.
     *
     * @param string $identifier name of the form field, customform_<type>_<elementid>
     * @param stdClass $formelement the element as configured on the option (label, value, notempty)
     * @param array $data the submitted form data
     * @param booking_option_settings $settings the booking option
     * @param int $userid the user the booking is for
     * @return string the error message for the user, an empty string if the value is fine
     */
    public static function validate(
        string $identifier,
        stdClass $formelement,
        array $data,
        booking_option_settings $settings,
        int $userid
    ): string;
}
