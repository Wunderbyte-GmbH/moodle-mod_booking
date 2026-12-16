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
 * Shortcodes handler
 *
 * @package mod_booking
 * @subpackage db
 * @since Moodle 4.1
 * @copyright 2025 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use context_system;
use html_writer;
use mod_booking\customfield\booking_handler;
use mod_booking\utils\wb_payment;
use moodle_url;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Deals with local_shortcodes regarding booking.
 */
class shortcodes_handler {
    /**
     * Checks if the conditions for the shortcode are valid.
     *
     * The returned array has the keys 'error' (1 when the shortcode must not be rendered),
     * 'message' (the text to show instead of the shortcode in that case) and 'warning'
     * (HTML to show above the output of the shortcode, see {@see self::missing_password_warning()};
     * an empty string when there is nothing to warn about).
     *
     * @param mixed $shortcode
     * @param mixed $args
     * @param mixed $requirespro
     * @param array $requiredargs
     *
     * @return array
     *
     */
    public static function validatecondition($shortcode, $args, $requirespro, $requiredargs) {
        $answerarray = [
            'error' => 0,
            'message' => "",
            'warning' => "",
        ];
        $answerarray = self::shortcodes_active($shortcode, $answerarray);
        if ($answerarray['error'] == 1) {
            return $answerarray;
        }
        $answerarray = self::shortcodes_passwordcheck($shortcode, $answerarray, $args);
        if ($answerarray['error'] == 1) {
            return $answerarray;
        }
        $answerarray = self::license_is_activated($shortcode, $answerarray);
        if ($answerarray['error'] == 1) {
            return $answerarray;
        }
        $answerarray = self::requires_args($shortcode, $answerarray, $args, $requiredargs);
        if ($answerarray['error'] == 1) {
            return $answerarray;
        }
        $answerarray['warning'] = self::missing_password_warning((string)$shortcode, is_array($args) ? $args : []);

        return $answerarray;
    }

    /**
     * Warning for admins that a shortcode is used without the shortcode password.
     *
     * In a future version, shortcodes will only work with the argument "password".
     * Until then, a shortcode without password is still rendered, with this warning above it.
     * It is shown to users who can change the setting (moodle/site:config), with a link to it:
     * - when no shortcode password is set (booking | shortcodespassword), so no shortcode is protected,
     * - when a password is set, but the shortcode does not have it. For the shortcodes of mod_booking
     *   this never applies, they are rejected by {@see self::shortcodes_passwordcheck()} before.
     *   It is for other plugins whose shortcodes do not enforce the password yet.
     *
     * @param string $shortcode name of the shortcode, e.g. "courselist"
     * @param array $args the arguments of the shortcode, to check its password
     * @return string the HTML of the warning, or an empty string when no warning is to be shown
     */
    public static function missing_password_warning(string $shortcode, array $args = []): string {
        if (!has_capability('moodle/site:config', context_system::instance())) {
            return '';
        }
        $password = (string)get_config('booking', 'shortcodespassword');
        $given = $args['password'] ?? '';
        self::fix_arg($given);
        if ($password === '') {
            $identifier = 'shortcodeswithoutpasswordwarning';
        } else if ((string)$given !== $password) {
            $identifier = 'shortcodeswrongpasswordwarning';
        } else {
            return '';
        }
        $settingurl = new moodle_url(
            '/admin/settings.php',
            ['section' => 'modsettingbooking'],
            'admin-shortcodespassword'
        );
        return html_writer::div(
            get_string($identifier, 'mod_booking', (object)[
                'shortcode' => s($shortcode),
                'url' => $settingurl->out(),
            ]),
            'alert alert-warning mod-booking-shortcode-nopassword-warning',
            ['role' => 'alert']
        );
    }

    /**
     * Check if shortcodes are enabled.
     *
     * @param string $shortcode
     * @param array $answerarray
     *
     * @return array
     */
    private static function shortcodes_active($shortcode, &$answerarray) {

        if (!get_config('booking', 'shortcodesoff')) {
            return $answerarray;
        }
        $answerarray['error'] = 1;
        $answerarray['message'] = "<div class='alert alert-warning'>" .
            get_string('shortcodesoffwarning', 'mod_booking', $shortcode) .
            "</div>";
        return $answerarray;
    }

    /**
     * Check if shortcodes passwort is valid.
     * If no password is set, no error is thrown.
     *
     * @param string $shortcode
     * @param array $answerarray
     * @param array $args
     *
     * @return array
     */
    private static function shortcodes_passwordcheck($shortcode, &$answerarray, $args) {

        $password = get_config('booking', 'shortcodespassword');
        if (empty($password)) {
            return $answerarray;
        }
        // If the password matches, proceed.
        if (($args['password'] ?? '') == $password) {
            return $answerarray;
        }

        $answerarray['error'] = 1;
        $answerarray['message'] = "<div class='alert alert-warning'>" .
            get_string('shortcodesispasswordprotected', 'mod_booking', $shortcode) .
            "</div>";
        return $answerarray;
    }

    /**
     * Checks if pro license is active.
     *
     * @param mixed $shortcode
     * @param array $answerarray
     *
     * @return array
     *
     */
    private static function license_is_activated($shortcode, &$answerarray) {
        if (wb_payment::pro_version_is_activated()) {
            return $answerarray;
        }
        $answerarray['error'] = 1;
        $answerarray['message'] = get_string('infotext:prolicensenecessary', 'mod_booking');
        return $answerarray;
    }
    /**
     * Checks if all required arguments are in the shortcode.
     *
     * @param mixed $shortcode
     * @param array $answerarray
     * @param array $args
     * @param array $requiredargs
     *
     * @return array
     *
     */
    private static function requires_args($shortcode, &$answerarray, $args, $requiredargs) {
        foreach ($requiredargs as $arg) {
            if (empty($args[$arg])) {
                $answerarray['error'] = 1;
                $missingarg = $arg;
                break;
            }
        }
        if (!empty($missingarg)) {
            switch ($missingarg) {
                case 'cmid':
                    $answerarray['message'] = get_string('definecmidforshortcode', 'mod_booking');
                    break;
            }
        } else {
            $answerarray['error'] = 0;
        }
        return $answerarray;
    }

    /**
     * Helper function to remove quotation marks from a single argument.
     * @param mixed $arg reference to argument
     * @return void
     */
    public static function fix_arg(&$arg): void {
        if (empty($arg) || !is_string($arg)) {
            return;
        }
        // Get rid of quotation marks.
        $arg = str_replace('"', '', $arg);
        $arg = str_replace("'", "", $arg);
    }

    /**
     * Helper function to correctly check if a shortcode argument is set to true.
     *
     * @param mixed $arg the argument value to check
     * @return bool true if the argument is "truthy"
     */
    public static function arg_is_true($arg): bool {
        if (empty($arg) || $arg == "false" || $arg == "0") {
            return false;
        }
        self::fix_arg($arg);
        $truthyvalues = ['1', 'true', 'yes', 'on', 'active'];
        return in_array(strtolower(trim((string)$arg)), $truthyvalues, true);
    }

    /**
     * Helper function to get an array of valid additional customfields to be included.
     *
     * Structure:
     * keys => shortname of the column or customfield
     * values => array of arrays with keys:
     *    'colname' => shortname of the column or customfield,
     *    'class' => classes for the column, e.g. "text-center",
     *    'region' => region where the column should be displayed, e.g. "cardbody",
     *    'iconclass' => iconclass of the icon, e.g. "far fa-wrench",
     *
     * @param array $args the shortcode arguments
     *
     * @return array an array of valid customfield shortnames to be included
     */
    public static function get_includecustomfields_info_array($args) {
        /*
        Custom fields can be passed as args like this:
        includecustomfields="cfshortname1,cfshortname2"
        It is also possible to include regions, class, icons and iconclass like this:
        includecustomfields="<customfieldshortname>|<region>|<iconclass1>|<iconclass2>|<classes>,..."
        example: includecustomfields="cfshortname1|cardbody|far|fa-wrench,cfshortname2|cardheader|fas|fa-user|text-center"
        The region has to match a region of the rendered template (regions may also come from
        templates of other plugins). If no region is given, the customfield is rendered in the
        standard region of the rendered template (footer in list view, cardlist in cards view)
        with the standard styling.
        */
        if (empty($args['includecustomfields'])) {
            return [];
        }
        // With the argument 'includecustomfields' we can define booking option customfields to be included as columns.
        $customfieldstoinclude = explode(',', $args['includecustomfields']);
        if (empty($customfieldstoinclude)) {
            return [];
        }

        // We check which customfields are valid.
        $validcustomfields = array_map(fn($cf) => $cf->shortname, booking_handler::get_customfields());
        if (empty($validcustomfields)) {
            return [];
        }

        $cfinfoarray = [];
        foreach ($customfieldstoinclude as $cf) {
            $cfparts = explode('|', $cf);
            $colname = trim($cfparts[0]); // First part is the shortname.

            // We ignore invalid customfields.
            if (!in_array($colname, $validcustomfields)) {
                continue;
            }

            // If no region is given, the customfield is rendered in the standard region
            // of the rendered template (footer in list view, cardlist in cards view).
            $region = $cfparts[1] ?? null;
            if (!empty($cfparts[3])) {
                $iconclass = trim($cfparts[2] ?? 'far') . ' ' . trim($cfparts[3]);
            } else {
                $iconclass = null;
            }
            $classes = $cfparts[4] ?? null;
            $cfsubarray = [
                'colname' => $colname,
                'region' => $region,
                'iconclass' => $iconclass,
                'class' => $classes,
            ];
            $cfinfoarray[$colname] = $cfsubarray;
        }
        return $cfinfoarray;
    }
}
