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
 * Admin setting for the shortcode password.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\local\admin;

use admin_setting_configtext;
use mod_booking\shortcodes_handler;

/**
 * Text setting for the shortcode password that refuses characters no shortcode could ever pass.
 *
 * With such a character in the password, every shortcode would show "Shortcodes are protected by
 * passwords", whatever password it has. See shortcodes_handler::forbidden_password_characters().
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_shortcodespassword extends admin_setting_configtext {
    /**
     * Validates the password.
     *
     * @param string $data the value to save
     * @return bool|string true if ok, the error message if not
     */
    public function validate($data) {
        $result = parent::validate($data);
        if ($result !== true) {
            return $result;
        }
        $data = (string)$data;
        foreach (shortcodes_handler::forbidden_password_characters() as $character) {
            if (str_contains($data, $character)) {
                return get_string('shortcodespasswordinvalid', 'mod_booking');
            }
        }
        // The arguments of a shortcode are separated by white space, it gets lost at both ends.
        if ($data !== trim($data)) {
            return get_string('shortcodespasswordinvalid', 'mod_booking');
        }
        return true;
    }
}
