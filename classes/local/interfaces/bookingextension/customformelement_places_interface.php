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

use stdClass;

/**
 * An element type of a booking extension that defines the number of places of the booking.
 *
 * Like the built-in element "Enrol multiple users", the value of the element stands for a number
 * of places: the booking answer holds them, the price is multiplied by them, and an enrol link
 * bundle with these places is created. Only one element per booking form should define places;
 * the first one found counts. The number cannot be changed in the cart, it follows the value.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface customformelement_places_interface extends customformelement_interface {
    /**
     * The number of places the submitted value of the element stands for.
     *
     * @param mixed $value the value submitted under customform_<type>_<elementid>
     * @param stdClass $formelement the element as configured on the option (label, value, notempty),
     *                              empty when only the stored answer is known
     * @return int the number of places, 0 when the value stands for none
     */
    public static function get_places($value, stdClass $formelement): int;
}
