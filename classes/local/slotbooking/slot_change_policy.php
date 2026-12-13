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
 * Slot change/cancel deadline policy.
 *
 * Single source of truth for the relative-to-slot-start deadline that gates both moving and
 * cancelling a booked slot. The deadline is a signed offset in minutes to each slot's start:
 * positive = N minutes before start, 0 = until slot start, negative = N minutes after start.
 * A slot is "actionable" (movable/cancellable) while now < slotstart - offset; otherwise it is
 * "locked" and stays booked. The deadline is resolved option -> instance -> plugin default and is
 * evaluated per individual slot (not for the earliest slot of a multi-slot booking).
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\local\slotbooking;

use mod_booking\booking;
use mod_booking\singleton_service;
use stdClass;

/**
 * Resolves and evaluates the relative per-slot move/cancel deadline.
 */
class slot_change_policy {
    /**
     * Resolve the deadline offset (minutes, signed) for an option: option -> instance -> plugin.
     *
     * The option (booking_slot_config) and instance (booking) values are nullable; NULL means
     * "inherit". The plugin admin default is the ultimate fallback (0 = until slot start).
     *
     * @param int $optionid booking option id
     * @return int signed offset in minutes
     */
    public static function resolve_deadline_minutes(int $optionid): int {
        global $DB;

        $optionval = $DB->get_field(
            'booking_slot_config',
            'change_deadline_minutes',
            ['optionid' => $optionid],
            IGNORE_MISSING
        );
        if ($optionval !== false && $optionval !== null) {
            return (int)$optionval;
        }

        // Instance default lives in the booking instance JSON (consistent with other cancel settings).
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $instanceval = booking::get_value_of_json_by_key((int)$settings->bookingid, 'slot_change_deadline_minutes');
        if ($instanceval !== null && $instanceval !== '') {
            return (int)$instanceval;
        }

        return (int)get_config('booking', 'slot_change_deadline_minutes');
    }

    /**
     * Whether a single slot is still actionable (movable/cancellable) for a given offset.
     *
     * @param int $slotstart slot start timestamp
     * @param int $offsetminutes signed offset in minutes
     * @param int|null $now reference time (defaults to time())
     * @return bool
     */
    public static function slot_actionable(int $slotstart, int $offsetminutes, ?int $now = null): bool {
        $now = $now ?? time();
        return $now < ($slotstart - $offsetminutes * 60);
    }

    /**
     * Split the answer's booked slots into actionable and locked sets per the resolved deadline.
     *
     * @param stdClass $answer booking answer record (must carry optionid)
     * @return array{actionable: array, locked: array} slot lists (each ['start'=>int,'end'=>int,...])
     */
    public static function partition_slots(stdClass $answer): array {
        $slotdata = slot_answer::get_slot_data($answer);
        $slots = is_array($slotdata['slots'] ?? null) ? $slotdata['slots'] : [];

        $offset = self::resolve_deadline_minutes((int)$answer->optionid);
        $now = time();

        $result = ['actionable' => [], 'locked' => []];
        foreach ($slots as $slot) {
            $start = (int)($slot['start'] ?? 0);
            $bucket = self::slot_actionable($start, $offset, $now) ? 'actionable' : 'locked';
            $result[$bucket][] = $slot;
        }

        return $result;
    }

    /**
     * Whether at least one booked slot is still actionable (gates whether move/cancel is offered).
     *
     * @param stdClass $answer booking answer record
     * @return bool
     */
    public static function answer_has_actionable_slot(stdClass $answer): bool {
        return !empty(self::partition_slots($answer)['actionable']);
    }

    /**
     * Whether a booked slot can still be extended: it has not ended yet.
     *
     * An extension keeps the start and only moves the end later, so unlike a move or a cancellation
     * it is possible while the slot is running - nothing that already happened is given up.
     *
     * @param int $slotend slot end timestamp
     * @param int|null $now reference time (defaults to time())
     * @return bool
     */
    public static function slot_extendable(int $slotend, ?int $now = null): bool {
        return ($now ?? time()) < $slotend;
    }

    /**
     * Whether at least one booked slot of the answer can still be extended.
     *
     * @param stdClass $answer booking answer record
     * @param int|null $now reference time (defaults to time())
     * @return bool
     */
    public static function answer_has_extendable_slot(stdClass $answer, ?int $now = null): bool {
        $slots = slot_answer::get_slot_data($answer)['slots'] ?? [];
        foreach (is_array($slots) ? $slots : [] as $slot) {
            if (is_array($slot) && self::slot_extendable((int)($slot['end'] ?? 0), $now)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The current slots a new selection extends: same start, a later end, not ended yet.
     *
     * Each current slot that is given up (not in the new selection) is paired with at most one
     * added slot that starts at the same time and ends later.
     *
     * @param array $currentkeys current slot keys ("start:end")
     * @param array $newkeys new slot keys ("start:end")
     * @param int|null $now reference time (defaults to time())
     * @return array<string, string> current key => new key
     */
    public static function extensions(array $currentkeys, array $newkeys, ?int $now = null): array {
        $removed = array_values(array_diff($currentkeys, $newkeys));
        $added = array_values(array_diff($newkeys, $currentkeys));
        $pairs = [];
        foreach ($removed as $old) {
            [$oldstart, $oldend] = array_map('intval', explode(':', $old . ':0'));
            foreach ($added as $index => $new) {
                [$newstart, $newend] = array_map('intval', explode(':', $new . ':0'));
                if ($newstart === $oldstart && $newend > $oldend && self::slot_extendable($oldend, $now)) {
                    $pairs[$old] = $new;
                    unset($added[$index]);
                    break;
                }
            }
        }
        return $pairs;
    }

    /**
     * Whether a new selection only extends current slots: every given-up slot is extended.
     *
     * @param array $currentkeys current slot keys ("start:end")
     * @param array $newkeys new slot keys ("start:end")
     * @param int|null $now reference time (defaults to time())
     * @return bool
     */
    public static function is_pure_extension(array $currentkeys, array $newkeys, ?int $now = null): bool {
        $removed = array_diff($currentkeys, $newkeys);
        return !empty($removed) && count($newkeys) === count($currentkeys)
            && count(self::extensions($currentkeys, $newkeys, $now)) === count($removed);
    }

    /**
     * Whether every booked slot is still actionable (gates a full-answer cancellation).
     *
     * Returns false for an answer with no slots.
     *
     * @param stdClass $answer booking answer record
     * @return bool
     */
    public static function answer_all_slots_actionable(stdClass $answer): bool {
        $partition = self::partition_slots($answer);
        return empty($partition['locked']) && !empty($partition['actionable']);
    }
}
