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
 * Access rule for the booking option form (editoptions.php).
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\local;

use context_module;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\singleton_service;
use moodle_exception;

/**
 * Access rule for the booking option form (editoptions.php).
 *
 * Kept separate from editoptions.php so the rule is unit-testable - the same
 * split as \mod_booking\local\report_access for report.php.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class option_edit_access {
    /**
     * Whether the current user may open the option form: the three editing
     * layers of mod_booking.
     *
     * Note that "own" means "is a teacher of the option", not "has created
     * it" - see booking_check_if_teacher().
     *
     * @param int $cmid
     * @param int $optionid 0 when a new option is created
     * @param int $copyoptionid the option that is duplicated, 0 when nothing is duplicated
     * @return bool
     */
    public static function can_edit_option(int $cmid, int $optionid, int $copyoptionid = 0): bool {
        return self::can_edit_option_in_context(context_module::instance($cmid), $optionid, $copyoptionid);
    }

    /**
     * The same rule for a context that is already known (the option form checks
     * the context of its ajax data, which can also be the system context).
     *
     * @param \context $context
     * @param int $optionid 0 when a new option is created
     * @param int $copyoptionid the option that is duplicated, 0 when nothing is duplicated
     * @return bool
     */
    public static function can_edit_option_in_context(\context $context, int $optionid, int $copyoptionid = 0): bool {
        // Either the user has the general capability to update booking options...
        if (has_capability('mod/booking:updatebooking', $context)) {
            return true;
        }
        // ... or they have the capability to edit their own options and are actually editing their own option.
        // Only an existing option can be "own". booking_check_if_teacher() used to read an empty id as "teaches
        // ANY option" (Wunderbyte-GmbH/moodle-mod_booking#1608), which must not open a new option (#1603).
        if (
            $optionid > 0
            && has_capability('mod/booking:editownoption', $context)
            && booking_check_if_teacher($optionid)
        ) {
            return true;
        }
        // ... or they duplicate one of their own options into a new one.
        // The form opens on a new option ($optionid is empty or the -1 the duplicate links use),
        // so ownership has to be checked on the option that is copied.
        if (
            !empty($copyoptionid)
            && $optionid <= 0
            && has_capability('mod/booking:duplicateownoption', $context)
            && booking_check_if_teacher($copyoptionid)
        ) {
            return true;
        }
        // ... or they have the capability to add options and are creating a new option (optionid is 0).
        return has_capability('mod/booking:addoption', $context) && empty($optionid);
    }

    /**
     * Require access to the option form. Users without access get the same
     * exception as before the rule was extracted.
     *
     * @param int $cmid
     * @param int $optionid
     * @param int $copyoptionid the option that is duplicated, 0 when nothing is duplicated
     * @return void
     * @throws moodle_exception
     */
    /**
     * Whether the current user may submit the option form.
     *
     * Same rule as opening the form, plus the duplicate case: duplicating ends in
     * saving a NEW option, and the copyoptionid is consumed when the form is loaded
     * and not submitted again. So all that can be checked here is that no existing
     * option is addressed - the ownership of the copied option was checked when the
     * form was opened.
     *
     * @param \context $context
     * @param int $optionid 0 when a new option is saved
     * @param int $copyoptionid the option that is duplicated, 0 when nothing is duplicated
     * @return bool
     */
    public static function can_submit_option_form(\context $context, int $optionid, int $copyoptionid = 0): bool {
        if (self::can_edit_option_in_context($context, $optionid, $copyoptionid)) {
            return true;
        }
        return $optionid <= 0 && has_capability('mod/booking:duplicateownoption', $context);
    }

    /**
     * Require access to the option form. Users without access get the same
     * exception as before the rule was extracted.
     *
     * @param int $cmid
     * @param int $optionid
     * @param int $copyoptionid the option that is duplicated, 0 when nothing is duplicated
     * @return void
     * @throws moodle_exception
     */
    public static function require_edit_option(int $cmid, int $optionid, int $copyoptionid = 0): void {
        if (!self::can_edit_option($cmid, $optionid, $copyoptionid)) {
            throw new moodle_exception('nopermissions');
        }
    }

    /**
     * Whether the current user may split a booking option into one option per date
     * ("For each option date create a new option" in the options menu).
     *
     * Splitting creates new options, so it needs the general right to update booking
     * options - the rights for own options are not enough. The options menu shows the
     * entry under the same condition.
     *
     * @param int $cmid
     * @return bool
     */
    public static function can_split_option(int $cmid): bool {
        return has_capability('mod/booking:updatebooking', context_module::instance($cmid));
    }

    /**
     * Require the right to split a booking option into one option per date.
     *
     * @param int $cmid
     * @return void
     * @throws \required_capability_exception
     */
    public static function require_split_option(int $cmid): void {
        require_capability('mod/booking:updatebooking', context_module::instance($cmid));
    }

    /**
     * The audience "users who may edit this booking option", for tables that are shown in the
     * option form and reloaded by their hash afterwards (e.g. the list of recent updates).
     *
     * @param int $optionid
     * @return array with the keys callback and args, for wunderbyte_table::declare_access_by_callback()
     */
    public static function get_table_access(int $optionid): array {
        return [
            'callback' => [self::class, 'table_access_callback'],
            'args' => ['optionid' => $optionid],
        ];
    }

    /**
     * Access check of the tables of the option form, called by the table for the current user.
     * The booking instance is taken from the option, so the right to edit is checked where the option lives.
     *
     * @param wunderbyte_table $table
     * @param array $args optionid, see get_table_access()
     * @return bool
     */
    public static function table_access_callback(wunderbyte_table $table, array $args): bool {
        global $CFG;
        require_once($CFG->dirroot . '/mod/booking/lib.php');

        $optionid = (int)($args['optionid'] ?? 0);
        if ($optionid <= 0) {
            return false;
        }
        $cmid = (int)(singleton_service::get_instance_of_booking_option_settings($optionid)->cmid ?? 0);
        if (empty($cmid)) {
            // The option does not exist any more, or it is a template without a booking instance.
            return false;
        }
        $context = context_module::instance($cmid, IGNORE_MISSING);
        if (empty($context)) {
            return false;
        }
        return self::can_edit_option_in_context($context, $optionid);
    }
}
