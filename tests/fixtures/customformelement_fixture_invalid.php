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

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/customformelement_fixture.php');

/**
 * An element with a key that cannot be part of an answer key.
 */
class customformelement_fixture_invalid extends customformelement_fixture {
    /**
     * The key of the type.
     *
     * @return string
     */
    public static function get_type(): string {
        return 'Fixture_Number';
    }
}
