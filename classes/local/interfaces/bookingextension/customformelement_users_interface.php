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
 * An element type of a booking extension that names the users a booking is for.
 *
 * The places of the booking are handed on to these users right after the booking of the buyer:
 * each of them gets an own booking (on a slot booking option with the slots and teachers of the
 * buyer) and is enrolled in the course, without an enrol link to pass on. All of them are booked
 * or none. The buyer takes a place and is enrolled in the course only if the buyer is one of the
 * users. The extension has to make sure in validate() that the buyer may book for these users.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface customformelement_users_interface extends customformelement_places_interface {
    /**
     * The users the submitted value of the element names.
     *
     * @param mixed $value the value submitted under customform_<type>_<elementid>
     * @param stdClass $formelement the element as configured on the option (label, value, notempty),
     *                              empty when only the stored answer is known
     * @return int[] ids of the users, the buyer may be one of them
     */
    public static function get_users($value, stdClass $formelement): array;
}
