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
 * Booking form element types as a booking extension would bring them, for tests.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\fixtures;

use mod_booking\booking_option_settings;
use mod_booking\local\interfaces\bookingextension\customformelement_interface;
use MoodleQuickForm;
use stdClass;

/**
 * An element that asks for a number of at most the value configured on the element.
 */
class customformelement_fixture implements customformelement_interface {
    /**
     * The key of the type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'fixturenumber';
    }

    /**
     * The name of the type.
     *
     * @return string
     */
    public static function get_name(): string {
        return 'Fixture number';
    }

    /**
     * Adds a text field.
     *
     * @param MoodleQuickForm $mform
     * @param string $identifier
     * @param stdClass $formelement
     * @param booking_option_settings $settings
     * @param int $userid
     * @return void
     */
    public static function add_to_form(
        MoodleQuickForm $mform,
        string $identifier,
        stdClass $formelement,
        booking_option_settings $settings,
        int $userid
    ): void {
        $mform->addElement('text', $identifier, format_string($formelement->label ?? ''));
        $mform->setType($identifier, PARAM_INT);
    }

    /**
     * The number must not be higher than the value configured on the element.
     *
     * @param string $identifier
     * @param stdClass $formelement
     * @param array $data
     * @param booking_option_settings $settings
     * @param int $userid
     * @return string
     */
    public static function validate(
        string $identifier,
        stdClass $formelement,
        array $data,
        booking_option_settings $settings,
        int $userid
    ): string {
        return (int)($data[$identifier] ?? 0) > (int)($formelement->value ?? 0) ? 'toohigh' : '';
    }
}
