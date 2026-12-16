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
     * @var array Shortcodes that are rendered by trusted code right now: name => number of open uses,
     *            see {@see self::run_trusted()}.
     */
    private static array $trusted = [];

    /**
     * Runs code that renders a shortcode which is hardcoded in a page of a plugin.
     *
     * Shortcodes need the shortcode password (booking | shortcodespassword), so that not everybody
     * who can write a text can use them. A page that renders a shortcode itself, e.g.
     * format_text("[mycourselist]"), is not such a text: nobody typed the shortcode, and the admin
     * could not add the password to it. The shortcode named here is rendered without the password
     * and without the warning about the missing password while $render runs.
     *
     * A shortcode callback cannot tell where its shortcode comes from, and an argument like
     * "trusted=1" could be written into any text. So the mark is kept here, in the memory of the
     * request, where only PHP code can set it.
     *
     * The trust is for one use of this one shortcode: the first check of a shortcode with this name
     * takes it. Texts of users that are rendered inside of the shortcode (the description of a
     * booking option in a list) are therefore not trusted, and neither is a second shortcode that
     * found its way into the text.
     *
     * @param string $shortcode name of the shortcode as it is used, e.g. "mycourselist"
     * @param callable $render renders the shortcode and returns the result
     * @return mixed what $render returns
     */
    public static function run_trusted(string $shortcode, callable $render) {
        $before = self::$trusted[$shortcode] ?? 0;
        self::$trusted[$shortcode] = $before + 1;
        try {
            return $render();
        } finally {
            // Also when $render throws or the shortcode was never checked: nothing stays trusted.
            self::$trusted[$shortcode] = min($before, self::$trusted[$shortcode] ?? 0);
        }
    }

    /**
     * Like format_text(), for a text that is hardcoded in a page of a plugin and starts with a
     * shortcode. This first shortcode needs no password and shows no warning, see
     * {@see self::run_trusted()}. Everything else in the text is rendered like any other text.
     *
     * @param string $text the hardcoded text, e.g. "[mycourselist sort=1]"
     * @param int|string $format like in format_text()
     * @param array|null $options like in format_text()
     * @return string
     */
    public static function render_trusted(string $text, $format = FORMAT_MOODLE, $options = null): string {
        // The name of a shortcode consists of lower case letters and digits.
        if (!preg_match('/^\s*\[([a-z0-9]+)/', $text, $matches)) {
            return format_text($text, $format, $options);
        }
        return self::run_trusted($matches[1], fn() => format_text($text, $format, $options));
    }

    /**
     * Whether this shortcode is rendered by trusted code. Takes the trust: the next check of a
     * shortcode with this name is not trusted any more, see {@see self::run_trusted()}.
     *
     * @param string $shortcode name of the shortcode
     * @return bool
     */
    private static function take_trust(string $shortcode): bool {
        if (empty(self::$trusted[$shortcode])) {
            return false;
        }
        self::$trusted[$shortcode]--;
        return true;
    }

    /**
     * Characters that cannot be part of the shortcode password, because a shortcode could never
     * pass it: quotation marks are removed from the arguments of a shortcode, a backslash before
     * the closing quotation mark keeps the shortcode open, and the editor stores &, < and > as
     * HTML entities.
     *
     * @return string[]
     */
    public static function forbidden_password_characters(): array {
        return ['"', "'", '\\', '&', '<', '>'];
    }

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
        // A shortcode that a page of a plugin renders itself needs no password and gets no warning.
        $trusted = self::take_trust((string)$shortcode);
        if (!$trusted) {
            $answerarray = self::shortcodes_passwordcheck($shortcode, $answerarray, $args);
            if ($answerarray['error'] == 1) {
                return $answerarray;
            }
        }
        $answerarray = self::license_is_activated($shortcode, $answerarray);
        if ($answerarray['error'] == 1) {
            return $answerarray;
        }
        $answerarray = self::requires_args($shortcode, $answerarray, $args, $requiredargs);
        if ($answerarray['error'] == 1) {
            return $answerarray;
        }
        if (!$trusted) {
            $answerarray['warning'] = self::password_warning_html((string)$shortcode, is_array($args) ? $args : []);
        }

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
     * No warning for a shortcode that a page of a plugin renders itself ({@see self::run_trusted()}).
     *
     * @param string $shortcode name of the shortcode, e.g. "courselist"
     * @param array $args the arguments of the shortcode, to check its password
     * @return string the HTML of the warning, or an empty string when no warning is to be shown
     */
    public static function missing_password_warning(string $shortcode, array $args = []): string {
        if (self::take_trust($shortcode)) {
            return '';
        }
        return self::password_warning_html($shortcode, $args);
    }

    /**
     * The warning of {@see self::missing_password_warning()}, without the check for trusted code.
     *
     * @param string $shortcode name of the shortcode
     * @param array $args the arguments of the shortcode
     * @return string
     */
    private static function password_warning_html(string $shortcode, array $args): string {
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
