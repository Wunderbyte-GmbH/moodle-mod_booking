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

namespace mod_booking\local\customform;

use context_system;
use mod_booking\bo_availability\conditions\customform;
use mod_booking\booking_option_settings;
use mod_booking\local\interfaces\bookingextension\customformelement_places_interface;
use mod_booking\local\interfaces\bookingextension\customformelement_users_interface;
use stdClass;

/**
 * Finds the element of the booking form that defines the number of places of a booking.
 *
 * That is the built-in element "Enrol multiple users" or an element type of a booking extension
 * that implements customformelement_places_interface. Only one element per form defines the
 * places; the first one found counts.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class customform_places {
    /** @var string type of the built-in element that defines places */
    public const BUILTIN_TYPE = 'enrolusersaction';

    /** @var string pattern of the key of an element value: customform_<type>_<elementid> */
    private const KEY_PATTERN = '/^customform_([a-z][a-z0-9]*)_(\d+)$/';

    /**
     * Whether elements of this type define the number of places.
     *
     * @param string $type
     * @return bool
     */
    public static function type_defines_places(string $type): bool {
        if ($type === self::BUILTIN_TYPE) {
            return true;
        }
        $classname = customformelements::get_class($type);
        return $classname !== null && is_subclass_of($classname, customformelement_places_interface::class);
    }

    /**
     * The key of the value that defines the places, in the form data or the booking answer.
     *
     * @param array|stdClass $data form data, condition_customform of an answer, or an answer
     * @return string|null null when no element defines places
     */
    public static function find_key($data): ?string {
        foreach ((array)$data as $key => $value) {
            $type = self::type_of_key((string)$key);
            if ($type !== null && self::type_defines_places($type)) {
                return (string)$key;
            }
        }
        return null;
    }

    /**
     * The number of places in the form data or the booking answer.
     *
     * @param array|stdClass $data form data, condition_customform of an answer, or an answer
     * @param stdClass|null $formelement the configured element, if known
     * @return int|null null when no element defines places
     */
    public static function get_places($data, ?stdClass $formelement = null): ?int {
        $key = self::find_key($data);
        if ($key === null) {
            return null;
        }
        return self::places_of_value((string)self::type_of_key($key), ((array)$data)[$key], $formelement);
    }

    /**
     * The number of places a value of an element of this type stands for.
     *
     * @param string $type
     * @param mixed $value
     * @param stdClass|null $formelement the configured element, if known
     * @return int
     */
    public static function places_of_value(string $type, $value, ?stdClass $formelement = null): int {
        if ($type === self::BUILTIN_TYPE) {
            return max(0, (int)$value);
        }
        $classname = customformelements::get_class($type);
        if ($classname === null || !is_subclass_of($classname, customformelement_places_interface::class)) {
            return 0;
        }
        return max(0, $classname::get_places($value, $formelement ?? new stdClass()));
    }

    /**
     * The users the element that defines the places names.
     *
     * @param array|stdClass $data form data, condition_customform of an answer, or an answer
     * @param stdClass|null $formelement the configured element, if known
     * @return int[]|null null when no element defines places or the element does not name users
     */
    public static function get_users($data, ?stdClass $formelement = null): ?array {
        $key = self::find_key($data);
        if ($key === null) {
            return null;
        }
        $classname = customformelements::get_class((string)self::type_of_key($key));
        if ($classname === null || !is_subclass_of($classname, customformelement_users_interface::class)) {
            return null;
        }
        $userids = $classname::get_users(((array)$data)[$key], $formelement ?? new stdClass());
        return array_values(array_unique(array_filter(array_map('intval', $userids))));
    }

    /**
     * Whether the number of places may be changed in the cart. Only the value of the built-in
     * element is a plain number; the value of an extension element is a selection the number follows.
     *
     * @param array|stdClass $data form data, condition_customform of an answer, or an answer
     * @return bool
     */
    public static function is_adjustable_in_cart($data): bool {
        $key = self::find_key($data);
        return $key !== null && self::type_of_key($key) === self::BUILTIN_TYPE;
    }

    /**
     * Whether the acting user may ask for more places than the option has free.
     *
     * Same rule as for the "Book" button of a fully booked option: overbooking is allowed on the site
     * and the logged-in user (who may book for someone else, e.g. at the cashier's desk) has the
     * capability to overbook. This only lifts the limit of places of the option, not the free seats
     * of slots.
     *
     * @return bool
     */
    public static function acting_user_may_overbook(): bool {
        return !empty(get_config('booking', 'allowoverbooking'))
            && has_capability('mod/booking:canoverbook', context_system::instance());
    }

    /**
     * Whether the booking form of the option has an element that defines places.
     *
     * @param booking_option_settings $settings
     * @return bool
     */
    public static function option_has_places_element(booking_option_settings $settings): bool {
        // Depending on the stored availability json, return_formelements returns an array or a stdClass.
        foreach ((array)customform::return_formelements($settings) as $formelement) {
            if (self::type_defines_places((string)($formelement->formtype ?? ''))) {
                return true;
            }
        }
        return false;
    }

    /**
     * The type in the key of an element value.
     *
     * @param string $key
     * @return string|null null when the key is not the key of an element value
     */
    public static function type_of_key(string $key): ?string {
        return preg_match(self::KEY_PATTERN, $key, $matches) ? $matches[1] : null;
    }
}
