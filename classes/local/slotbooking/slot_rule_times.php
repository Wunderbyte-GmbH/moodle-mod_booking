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
 * The date field "Start of every booked slot" of the time-based booking rules.
 *
 * The other date fields of the rules are columns of the booking option or of its sessions, so the
 * rules find them with SQL. The booked slots live in the JSON of the booking answers instead, so
 * the rules first find the slot options and their users with SQL, and then this class turns every
 * found user into one record per slot the user has booked, with the slot start as date field.
 * The time of each reminder is then "slot start minus offset", per user and per slot.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\local\slotbooking;

use stdClass;

/**
 * The date field "Start of every booked slot" of the time-based booking rules.
 */
class slot_rule_times {
    /** @var string key of the date field in the rule data */
    public const DATEFIELD = 'slotstarttime';

    /**
     * Add the SQL of this date field: the slot options. The users come from the condition of the rule.
     *
     * @param stdClass $sql the rule SQL (select, where)
     * @param array $params SQL params
     * @return void
     */
    public static function apply_to_sql(stdClass $sql, array &$params): void {
        $sql->select = "bo.id optionid, cm.id cmid";
        $sql->where .= " AND bo.type = :slotoptiontype ";
        $params['slotoptiontype'] = MOD_BOOKING_OPTIONTYPE_SLOTBOOKING;
    }

    /**
     * Turn the records of the rule SQL into one record per booked slot of each user.
     *
     * @param array $records records with optionid and userid
     * @param int $earlieststart slots that start before this time are left out, 0 keeps all
     * @return array the records, one per booked slot, with the slot start as datefield
     */
    public static function expand_records(array $records, int $earlieststart = 0): array {
        $expanded = [];
        foreach ($records as $key => $record) {
            if (empty($record->optionid) || empty($record->userid)) {
                continue;
            }
            foreach (slot_calendar::get_booked_slot_times((int)$record->optionid, (int)$record->userid) as $time) {
                if (!empty($earlieststart) && $time->coursestarttime < $earlieststart) {
                    continue;
                }
                $slotrecord = clone $record;
                $slotrecord->datefield = $time->coursestarttime;
                $expanded[$key . '-' . $time->coursestarttime] = $slotrecord;
            }
        }
        return $expanded;
    }

    /**
     * The booked slot of a user that starts at the given time, for the placeholder {reminderslot}.
     *
     * @param int $optionid booking option id
     * @param int $userid user id
     * @param int $start start of the slot (the date the reminder counts from)
     * @return stdClass|null object with coursestarttime and courseendtime, or null
     */
    public static function find_booked_slot(int $optionid, int $userid, int $start): ?stdClass {
        if (empty($start)) {
            return null;
        }
        foreach (slot_calendar::get_booked_slot_times($optionid, $userid) as $time) {
            if ($time->coursestarttime === $start) {
                return $time;
            }
        }
        return null;
    }
}
