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
 * Access rules for the scopes of the bookings tracker (report2.php).
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\local\bookingstracker;

use context;
use context_course;
use context_module;
use context_system;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\booking_answers\scope_base;
use mod_booking\singleton_service;

/**
 * Access rules for the scopes of the bookings tracker (report2.php).
 *
 * Kept separate from report2.php so the rules are unit-testable.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report2_access {
    /** @var string capability to see the sent messages in the tracker */
    public const CAP_VIEWSENTMESSAGES = 'mod/booking:viewsentmessages';

    /** @var string capability to see the booking history in the tracker */
    public const CAP_VIEWBOOKINGHISTORY = 'mod/booking:viewbookinghistory';

    /**
     * The capabilities that open the tracker for a scope. Everyone who could see the sent messages and
     * the booking history before they got capabilities of their own holds one of them (or is a teacher
     * of the booking option).
     *
     * @var string[]
     */
    public const REPORTCAPABILITIES = [
        'mod/booking:viewreports',
        'mod/booking:readresponses',
        'mod/booking:updatebooking',
        'mod/booking:managebookedusers',
    ];

    /**
     * Whether the current user may view the option and optiondate scopes.
     *
     * Everyone who could open the old report.php gets access (teachers of the
     * option, mod/booking:viewreports, fallback mod/booking:readresponses -
     * see report.php:188-192), plus mod/booking:updatebooking, which gated the
     * tracker so far. Viewing does NOT grant any write action: every update
     * (presence, notes, deleting answers, messages, ratings, enrolments,
     * certificates ...) keeps its own capability check in the corresponding
     * dynamic form or table action.
     *
     * @param int $cmid
     * @param int $optionid
     * @return bool
     */
    public static function has_option_scope_access(int $cmid, int $optionid): bool {
        $context = context_module::instance($cmid);

        // Instance and option both come from the request. The rights below are checked in the
        // instance, so they only count for an option of this instance.
        if (!empty($optionid) && !self::option_belongs_to_context($optionid, $context)) {
            return false;
        }

        if (booking_check_if_teacher($optionid)) {
            return true;
        }
        if (has_capability('mod/booking:viewreports', $context)) {
            return true;
        }
        if (has_capability('mod/booking:readresponses', $context)) {
            return true;
        }
        // The audience of the tracker before the access was widened.
        if (has_capability('mod/booking:updatebooking', $context)) {
            return true;
        }

        return false;
    }

    /**
     * Requires that the option belongs to the booking instance and that the current user may open
     * the Bookings tracker of the option. For pages and web services that show who booked.
     *
     * @param int $cmid
     * @param int $optionid
     * @return void
     */
    public static function require_option_scope_access(int $cmid, int $optionid): void {
        $context = context_module::instance($cmid);
        if (
            !self::option_belongs_to_context($optionid, $context)
            || !self::has_option_scope_access($cmid, $optionid)
        ) {
            throw new \required_capability_exception($context, 'mod/booking:readresponses', 'nopermissions', '');
        }
    }

    /**
     * Whether the current user may load the tables with the booked users of an option.
     * These tables are shown in the Bookings tracker and on the page to book other users.
     *
     * @param int $cmid
     * @param int $optionid
     * @return bool
     */
    public static function can_load_option_users_tables(int $cmid, int $optionid): bool {
        if (self::has_option_scope_access($cmid, $optionid)) {
            return true;
        }

        // The page to book other users.
        $context = context_module::instance($cmid);
        if (
            !has_capability('mod/booking:bookforothers', $context)
            && !has_capability('mod/booking:bookmyteam', $context)
        ) {
            return false;
        }
        return has_capability('mod/booking:subscribeusers', $context)
            || has_capability('moodle/site:accessallgroups', $context);
    }

    /**
     * Whether the current user may see the sent messages of the scope in the tracker.
     *
     * This is checked in addition to the access to the scope itself (has_..._scope_access).
     *
     * @param string $scope system, course, instance, option or optiondate (incl. the "answers" variants)
     * @param int $scopeid id matching the scope (0, courseid, cmid, optionid, optiondateid)
     * @return bool
     */
    public static function can_view_sent_messages(string $scope, int $scopeid): bool {
        return self::can_view_section(self::CAP_VIEWSENTMESSAGES, $scope, $scopeid);
    }

    /**
     * Whether the current user may see the booking history of the scope in the tracker.
     *
     * This is checked in addition to the access to the scope itself (has_..._scope_access).
     *
     * @param string $scope system, course, instance, option or optiondate (incl. the "answers" variants)
     * @param int $scopeid id matching the scope (0, courseid, cmid, optionid, optiondateid)
     * @return bool
     */
    public static function can_view_booking_history(string $scope, int $scopeid): bool {
        return self::can_view_section(self::CAP_VIEWBOOKINGHISTORY, $scope, $scopeid);
    }

    /**
     * Access callback of the sent messages table (see wunderbyte_table::declare_access_by_callback()).
     *
     * @param wunderbyte_table $table
     * @param array $args scope and scopeid
     * @return bool
     */
    public static function table_access_sent_messages(wunderbyte_table $table, array $args): bool {
        return self::can_view_sent_messages((string)($args['scope'] ?? ''), (int)($args['scopeid'] ?? 0));
    }

    /**
     * Access callback of the booking history table (see wunderbyte_table::declare_access_by_callback()).
     *
     * @param wunderbyte_table $table
     * @param array $args scope and scopeid
     * @return bool
     */
    public static function table_access_booking_history(wunderbyte_table $table, array $args): bool {
        return self::can_view_booking_history((string)($args['scope'] ?? ''), (int)($args['scopeid'] ?? 0));
    }

    /**
     * Access callback of the sent messages table in the tracker: the access to the booked users of the
     * scope (see scope_base::get_users_table_access()) and the capability of the sent messages.
     *
     * @param wunderbyte_table $table
     * @param array $args scope, scopeid and restriction
     * @return bool
     */
    public static function scope_table_access_sent_messages(wunderbyte_table $table, array $args): bool {
        return scope_base::users_table_access_callback($table, $args)
            && self::table_access_sent_messages($table, $args);
    }

    /**
     * Access callback of the booking history table in the tracker: the access to the booked users of the
     * scope (see scope_base::get_users_table_access()) and the capability of the booking history.
     *
     * @param wunderbyte_table $table
     * @param array $args scope, scopeid and restriction
     * @return bool
     */
    public static function scope_table_access_booking_history(wunderbyte_table $table, array $args): bool {
        return scope_base::users_table_access_callback($table, $args)
            && self::table_access_booking_history($table, $args);
    }

    /**
     * Whether the current user may see a section (sent messages, booking history) of the tracker.
     *
     * The capability is checked in the context of the scope. In the option and optiondate scopes, the
     * teachers of the booking option see the section without the capability, as they open these scopes
     * without any capability, too (see has_option_scope_access()).
     *
     * @param string $capability
     * @param string $scope
     * @param int $scopeid
     * @return bool
     */
    private static function can_view_section(string $capability, string $scope, int $scopeid): bool {
        global $DB;

        switch ($scope) {
            case 'system':
            case 'systemanswers':
                return has_capability($capability, context_system::instance());
            case 'course':
            case 'courseanswers':
                $context = context_course::instance($scopeid, IGNORE_MISSING);
                return !empty($context) && has_capability($capability, $context);
            case 'instance':
            case 'instanceanswers':
                $context = context_module::instance($scopeid, IGNORE_MISSING);
                return !empty($context) && has_capability($capability, $context);
            case 'optiondate':
                $optionid = (int)$DB->get_field('booking_optiondates', 'optionid', ['id' => $scopeid]);
                break;
            case 'option':
                $optionid = $scopeid;
                break;
            default:
                return false;
        }

        if (empty($optionid) || $optionid < 0) {
            return false;
        }
        if (booking_check_if_teacher($optionid)) {
            return true;
        }
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (empty($settings->cmid)) {
            return false;
        }
        $context = context_module::instance((int)$settings->cmid, IGNORE_MISSING);

        return !empty($context) && has_capability($capability, $context);
    }

    /**
     * Give the capabilities for the sent messages and the booking history to every role that is allowed
     * one of the capabilities which open the tracker (REPORTCAPABILITIES), in the same contexts (role
     * definitions and overrides). Used by the upgrade that introduced the two capabilities, so nobody
     * loses the sections they could see before.
     *
     * @return int number of role and context combinations that got the capabilities
     */
    public static function grant_section_capabilities_to_report_roles(): int {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal(self::REPORTCAPABILITIES, SQL_PARAMS_NAMED);
        $params['permission'] = CAP_ALLOW;
        // A recordset, as no column of the result is unique.
        $records = $DB->get_recordset_sql(
            "SELECT DISTINCT rc.roleid, rc.contextid
               FROM {role_capabilities} rc
               JOIN {role} r ON r.id = rc.roleid
               JOIN {context} ctx ON ctx.id = rc.contextid
              WHERE rc.capability $insql AND rc.permission = :permission",
            $params
        );
        $count = 0;
        foreach ($records as $record) {
            foreach ([self::CAP_VIEWSENTMESSAGES, self::CAP_VIEWBOOKINGHISTORY] as $capability) {
                assign_capability($capability, CAP_ALLOW, (int)$record->roleid, (int)$record->contextid);
            }
            $count++;
        }
        $records->close();

        return $count;
    }

    /**
     * Whether the current user may change the booking answers of the option in the
     * tracker (completion, presence status, notes).
     *
     * managebookedusers allows it for all options of the context. Teachers of the
     * option need mod/booking:managebookingsownoption instead, so trainers can
     * manage their own options without managebookedusers, which would also open
     * the instance, course and system scopes of the tracker.
     *
     * @param context $context module context of the booking instance (or system context)
     * @param int $optionid
     * @return bool
     */
    public static function can_manage_option_answers(context $context, int $optionid): bool {
        if (has_capability('mod/booking:managebookedusers', $context)) {
            return true;
        }
        if (empty($optionid) || !booking_check_if_teacher($optionid)) {
            return false;
        }

        return has_capability('mod/booking:managebookingsownoption', $context);
    }

    /**
     * Whether the current user may view the system scope (all bookings of the
     * whole site): managebookedusers checked in the SYSTEM context, so only a
     * global role assignment counts (the system context has no parents).
     *
     * @return bool
     */
    public static function has_system_scope_access(): bool {
        return has_capability('mod/booking:managebookedusers', context_system::instance());
    }

    /**
     * Whether the current user may view the course scope: managebookedusers
     * checked in the COURSE context, so a course role assignment (or an
     * inherited global one) counts - a module-level assignment does not.
     *
     * @param int $courseid
     * @return bool
     */
    public static function has_course_scope_access(int $courseid): bool {
        return has_capability('mod/booking:managebookedusers', context_course::instance($courseid));
    }

    /**
     * Whether the current user may view the instance scope: managebookedusers
     * checked in the MODULE context (module, course or global assignment).
     *
     * @param int $cmid
     * @return bool
     */
    public static function has_instance_scope_access(int $cmid): bool {
        return has_capability('mod/booking:managebookedusers', context_module::instance($cmid));
    }

    /**
     * Whether the booking option belongs to the booking instance of the given context.
     *
     * The dynamic forms of the tracker check their capability in the module context of
     * the cmid they get, but act on option (and optiondate) IDs from the same request.
     * Without this check, a capability in one booking instance would allow changes in the
     * options of every other instance. The system context covers all options.
     *
     * @param int $optionid
     * @param context $context module context of the booking instance or system context
     * @return bool
     */
    public static function option_belongs_to_context(int $optionid, context $context): bool {
        global $DB;

        if ($context->contextlevel == CONTEXT_SYSTEM) {
            return true;
        }
        if ($context->contextlevel != CONTEXT_MODULE || empty($optionid)) {
            return false;
        }

        $bookingid = $DB->get_field('booking_options', 'bookingid', ['id' => $optionid]);
        if (empty($bookingid)) {
            return false;
        }
        $cm = get_coursemodule_from_instance('booking', $bookingid);

        return !empty($cm) && (int)$cm->id === (int)$context->instanceid;
    }

    /**
     * Whether the optiondate (session) belongs to the booking option.
     *
     * @param int $optiondateid
     * @param int $optionid
     * @return bool
     */
    public static function optiondate_belongs_to_option(int $optiondateid, int $optionid): bool {
        global $DB;

        return $DB->record_exists('booking_optiondates', ['id' => $optiondateid, 'optionid' => $optionid]);
    }
}
