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

use coding_exception;
use core_component;
use core_plugin_manager;
use mod_booking\local\interfaces\bookingextension\customformelement_interface;

/**
 * The element types of the booking form (customform condition): the built-in ones and those
 * booking extensions bring.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class customformelements {
    /** @var string[] keys of the built-in types, handled by mod_booking itself */
    public const BUILTIN_TYPES = [
        'advcheckbox',
        'static',
        'shorttext',
        'select',
        'url',
        'mail',
        'deleteinfoscheckboxuser',
        'enrolusersaction',
    ];

    /** @var string namespace inside a booking extension that holds its element types */
    private const EXTENSION_NAMESPACE = 'local\\customformelements';

    /** @var array<string, string>|null class name per type key, null until first use in this request */
    private static $elements = null;

    /**
     * The element types of the enabled booking extensions.
     *
     * @return array<string, string> class name per type key
     */
    public static function get_all(): array {
        if (self::$elements === null) {
            self::$elements = [];
            foreach (core_plugin_manager::instance()->get_plugins_of_type('bookingextension') as $plugin) {
                // Same switch as for the other hooks of booking extensions.
                if (!get_config('bookingextension_' . $plugin->name, str_replace('_', '', $plugin->name) . 'enabled')) {
                    continue;
                }
                $classnames = array_keys(core_component::get_component_classes_in_namespace(
                    'bookingextension_' . $plugin->name,
                    self::EXTENSION_NAMESPACE
                ));
                foreach ($classnames as $classname) {
                    self::add($classname);
                }
            }
        }

        return self::$elements;
    }

    /**
     * The class of an element type of a booking extension.
     *
     * @param string $type key of the type
     * @return string|null null for built-in types and for types whose extension is not available
     */
    public static function get_class(string $type): ?string {
        return self::get_all()[$type] ?? null;
    }

    /**
     * The types to choose from in the option form.
     *
     * Types that are stored on the option but not available any more, because their extension is
     * disabled or uninstalled, are listed with their key. Otherwise saving the option would drop
     * the elements.
     *
     * @param string[] $storedtypes keys of the types the option uses already
     * @return array<string|int, string> name per type key, the key 0 stands for no element
     */
    public static function get_select_options(array $storedtypes = []): array {
        $options = [
            0 => get_string('noelement', 'mod_booking'),
            'advcheckbox' => get_string('checkbox', 'mod_booking'),
            'static' => get_string('displaytext', 'mod_booking'),
            'shorttext' => get_string('shorttext', 'mod_booking'),
            'select' => get_string('select', 'mod_booking'),
            'url' => get_string('bocondcustomformurl', 'mod_booking'),
            'mail' => get_string('bocondcustomformmail', 'mod_booking'),
            'deleteinfoscheckboxuser' => get_string('bocondcustomformdeleteinfoscheckboxuser', 'mod_booking'),
            'enrolusersaction' => get_string('enrolmultipleusers', 'mod_booking'),
        ];

        foreach (self::get_all() as $type => $classname) {
            $options[$type] = $classname::get_name();
        }

        foreach ($storedtypes as $type) {
            $type = (string)$type;
            if ($type !== '' && $type !== '0' && !isset($options[$type])) {
                $options[$type] = $type;
            }
        }

        return $options;
    }

    /**
     * Forget the types found in this request.
     *
     * @return void
     */
    public static function reset(): void {
        self::$elements = null;
    }

    /**
     * Register an element type without a booking extension around it. For tests only.
     *
     * @param string $classname
     * @return bool whether the type was registered
     */
    public static function register_for_testing(string $classname): bool {
        if (!PHPUNIT_TEST) {
            throw new coding_exception('customformelements::register_for_testing() is for tests only.');
        }

        self::get_all();
        return self::add($classname);
    }

    /**
     * Add a type, unless its class or its key is not usable.
     *
     * The key becomes part of the keys in the booking answer and must not take over a built-in
     * type or the type of another extension: the first one that registers a key keeps it.
     *
     * @param string $classname
     * @return bool whether the type was added
     */
    private static function add(string $classname): bool {
        if (!is_subclass_of($classname, customformelement_interface::class)) {
            return false;
        }

        $type = $classname::get_type();
        if (
            !preg_match('/^[a-z][a-z0-9]*$/', $type)
            || in_array($type, self::BUILTIN_TYPES, true)
            || isset(self::$elements[$type])
        ) {
            debugging(
                "The booking form element type '$type' of $classname is not registered: the key is invalid or taken.",
                DEBUG_DEVELOPER
            );
            return false;
        }

        self::$elements[$type] = $classname;
        return true;
    }
}
