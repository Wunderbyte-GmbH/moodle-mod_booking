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
 * Service that moves a booked slot to a different time range.
 *
 * Single implementation shared by the move-slot page and the move-slot webservice
 * (and, later, the move-slot modal). Owns validation, persistence, event and
 * notifications so all callers behave identically.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\local\slotbooking;

use context_module;
use core_user;
use local_shopping_cart\shopping_cart;
use local_shopping_cart\shopping_cart_history;
use mod_booking\bo_availability\conditions\cancelmyself;
use mod_booking\booking;
use mod_booking\booking_option;
use mod_booking\enrollink;
use mod_booking\event\bookinganswer_slotcancelled;
use mod_booking\event\bookinganswer_slotmoved;
use mod_booking\local\credits\user_credits;
use mod_booking\option\dates_handler;
use mod_booking\option\fields\multiplebookings;
use mod_booking\singleton_service;
use moodle_exception;
use stdClass;

/**
 * Move a booked slot answer to a new slot range.
 */
class slot_mover {
    /**
     * Load the move context for a booking answer: the answer, its current slots,
     * the required slot count and the selectable target slots (next 30 days).
     *
     * @param int $optionid booking option id
     * @param int $baid booking answer id
     * @return array{answer: stdClass, currentslots: array, currentslotkeys: array,
     *               requiredslotcount: int, targetslots: array}
     */
    public static function get_move_context(int $optionid, int $baid): array {
        global $DB;

        $answer = $DB->get_record('booking_answers', ['id' => $baid, 'optionid' => $optionid], '*', MUST_EXIST);

        $currentslots = self::extract_current_slots($answer);
        if (empty($currentslots)) {
            throw new moodle_exception('invaliddata');
        }

        usort($currentslots, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);

        $currentslotkeys = [];
        foreach ($currentslots as $slot) {
            $currentslotkeys[] = $slot['start'] . ':' . $slot['end'];
        }

        return [
            'answer' => $answer,
            'currentslots' => $currentslots,
            'currentslotkeys' => $currentslotkeys,
            'requiredslotcount' => max(1, count($currentslots)),
            'targetslots' => self::available_target_slots($optionid, (int)$answer->userid, $currentslots, $currentslotkeys),
        ];
    }

    /**
     * Extract the answer's current slot ranges from the answer JSON.
     *
     * @param stdClass $answer booking answer record
     * @return array<int, array{start: int, end: int}>
     */
    private static function extract_current_slots(stdClass $answer): array {
        $slotdata = slot_answer::get_slot_data($answer);
        $currentslots = [];

        if (!empty($slotdata['slots']) && is_array($slotdata['slots'])) {
            foreach ($slotdata['slots'] as $slot) {
                if (!is_array($slot) || !isset($slot['start']) || !isset($slot['end'])) {
                    continue;
                }
                $start = (int)$slot['start'];
                $end = (int)$slot['end'];
                if ($end <= $start) {
                    continue;
                }
                $currentslots[] = ['start' => $start, 'end' => $end];
            }
        }

        return $currentslots;
    }

    /**
     * Build the list of selectable target slots (open slots in the next 30 days plus
     * the answer's current slots), labelled for the calendar picker.
     *
     * @param int $optionid booking option id
     * @param int $userid the booking owner
     * @param array $currentslots current slot ranges
     * @param array $currentslotkeys current slot keys
     * @return array<int, array<string, mixed>>
     */
    public static function available_target_slots(
        int $optionid,
        int $userid,
        array $currentslots,
        array $currentslotkeys
    ): array {
        // Offer every selectable slot within the option's validity range (the same range the
        // booking picker uses), not just the next 30 days — so far-future options (e.g. June 2035)
        // can be rebooked too.
        // A user who is moving a slot has by definition already used up their slot allowance (they
        // are giving one of their own slots back to take another), so the max_slots_per_user gate
        // in get_slots_with_status() must not apply here - it would leave no target to move to.
        $slots = slot_availability::get_slots_with_status($optionid, $userid, true);

        $calendarslots = [];
        $calendarslotkeyset = [];
        foreach ($slots as $slot) {
            if (($slot['status'] ?? '') !== 'open') {
                continue;
            }
            $start = (int)$slot['start'];
            $end = (int)$slot['end'];
            $key = $start . ':' . $end;
            $calendarslotkeyset[$key] = true;
            $calendarslots[] = self::target_slot_entry($optionid, $userid, $start, $end, $key);
        }

        foreach ($currentslots as $slot) {
            $key = $slot['start'] . ':' . $slot['end'];
            if (!empty($calendarslotkeyset[$key])) {
                continue;
            }
            $calendarslots[] = self::target_slot_entry($optionid, $userid, (int)$slot['start'], (int)$slot['end'], $key);
        }

        usort($calendarslots, static fn(array $a, array $b): int => $a['start'] === $b['start']
            ? ($a['end'] <=> $b['end'])
            : ($a['start'] <=> $b['start']));

        return $calendarslots;
    }

    /**
     * Build a single labelled target-slot entry.
     *
     * Reuses slot_dto's label and price helpers so move targets carry the same fields as the
     * booking picker's slots — the calendar widget is shared, so this makes the move picker show
     * the same price dots, price legend and per-slot price (previously the price data was missing).
     *
     * @param int $optionid booking option id
     * @param int $userid booking owner (price-category resolution)
     * @param int $start slot start
     * @param int $end slot end
     * @param string $key slot key
     * @return array<string, mixed>
     */
    private static function target_slot_entry(int $optionid, int $userid, int $start, int $end, string $key): array {
        $pricedata = slot_dto::price_data($optionid, $start, $end, $userid);
        return [
            'key' => $key,
            'start' => $start,
            'end' => $end,
            'daylabel' => slot_dto::day_label($start),
            'timelabel' => slot_dto::time_range_label($start, $end),
            'price' => $pricedata['price'],
            'currency' => $pricedata['currency'],
            'priceformatted' => $pricedata['priceformatted'],
        ];
    }

    /**
     * Move a booking answer to the selected target slots.
     *
     * Validates the selection, persists the new slot data, triggers the slot-moved
     * event and notifies the student and assigned teachers. Throws on invalid input.
     *
     * @param int $optionid booking option id
     * @param int $baid booking answer id
     * @param array $selectedslotkeys selected target slot keys ("start:end")
     * @param string $reason optional move reason
     * @return array{newstart: int, newend: int, slotcount: int}
     */
    public static function move(int $optionid, int $baid, array $selectedslotkeys, string $reason = ''): array {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $context = context_module::instance($settings->cmid);
        if (
            !has_capability('mod/booking:moveslots', $context)
            && !has_capability('mod/booking:updatebooking', $context)
        ) {
            require_capability('mod/booking:moveslots', $context);
        }

        return self::move_validated($optionid, $baid, $selectedslotkeys, $reason, 'manager');
    }

    /**
     * Self-service rebooking: a participant moves their own booked slot(s).
     *
     * Enforces ownership, the per-option opt-in setting, the moveslotsself capability,
     * the rebooking deadline and that every given-up slot still lies in the future,
     * then delegates to the shared move core. No move logic is duplicated here.
     *
     * @param int $optionid booking option id
     * @param int $baid booking answer id (must belong to the current user)
     * @param array $selectedslotkeys selected target slot keys ("start:end")
     * @param string $reason optional rebooking reason
     * @return array{newstart: int, newend: int, slotcount: int}
     */
    public static function move_self(int $optionid, int $baid, array $selectedslotkeys, string $reason = ''): array {
        global $DB, $USER;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $context = context_module::instance($settings->cmid);
        require_capability('mod/booking:moveslotsself', $context);

        $answer = $DB->get_record('booking_answers', ['id' => $baid, 'optionid' => $optionid], '*', MUST_EXIST);

        // Ownership: a user may only move their own answer (move() never checks this).
        if ((int)$answer->userid !== (int)$USER->id) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }

        // Only an active booking can be rebooked (not deleted/reserved/waitinglist).
        if ((int)$answer->waitinglist !== MOD_BOOKING_STATUSPARAM_BOOKED) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }

        // Setting opt-in plus deadline (single source of truth, also used for UI visibility).
        if (!self::self_rebooking_allowed($optionid, $answer)) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }

        // Every slot the user gives up (current minus reselected) must still be actionable.
        self::guard_given_up_slots_actionable($answer, $selectedslotkeys);

        return self::move_validated($optionid, $baid, $selectedslotkeys, $reason, 'self');
    }

    /**
     * Validate a self-service move request and resolve the target slots WITHOUT committing.
     *
     * Runs the same gate as move_self() (capability, ownership, booked state, opt-in/deadline,
     * given-up-slots actionable) and validates the selected target slots for availability, but
     * does not touch the booking answer. Used by slot_update_service to compute the price
     * delta and to feed a pending move (upgrade) before payment.
     *
     * @param int $optionid booking option id
     * @param int $baid booking answer id (must belong to the current user)
     * @param array $selectedslotkeys selected target slot keys ("start:end")
     * @return array{currentslots: array, newslots: array, newstart: int, newend: int, slotcount: int}
     */
    public static function resolve_self_target_slots(int $optionid, int $baid, array $selectedslotkeys): array {
        global $DB, $USER;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        require_capability('mod/booking:moveslotsself', context_module::instance($settings->cmid));

        $answer = $DB->get_record('booking_answers', ['id' => $baid, 'optionid' => $optionid], '*', MUST_EXIST);
        if ((int)$answer->userid !== (int)$USER->id) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }
        if ((int)$answer->waitinglist !== MOD_BOOKING_STATUSPARAM_BOOKED) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }
        if (!self::self_rebooking_allowed($optionid, $answer)) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }
        self::guard_given_up_slots_actionable($answer, $selectedslotkeys);

        $movecontext = self::get_move_context($optionid, $baid);
        $currentslots = $movecontext['currentslots'];
        $currentslotkeyset = array_fill_keys($movecontext['currentslotkeys'], true);
        $requiredslotcount = $movecontext['requiredslotcount'];

        $selectedslotkeys = array_values(array_unique(array_filter(array_map('trim', $selectedslotkeys))));
        if (count($selectedslotkeys) !== $requiredslotcount) {
            throw new moodle_exception('slot_move_select', 'mod_booking');
        }

        $newslots = [];
        foreach ($selectedslotkeys as $key) {
            $parts = explode(':', $key);
            if (count($parts) !== 2) {
                continue;
            }
            $newstart = (int)$parts[0];
            $newend = (int)$parts[1];
            if ($newend <= $newstart) {
                continue;
            }
            $issameascurrent = !empty($currentslotkeyset[$key]);
            if (
                !$issameascurrent && !slot_availability::is_slot_available(
                    $optionid,
                    $newstart,
                    $newend,
                    (int)$answer->userid,
                    [],
                    $baid
                )
            ) {
                continue;
            }
            $newslots[] = ['start' => $newstart, 'end' => $newend];
        }

        if (count($newslots) !== $requiredslotcount) {
            throw new moodle_exception('slot_move_select', 'mod_booking');
        }

        usort($newslots, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);

        return [
            'currentslots' => $currentslots,
            'newslots' => $newslots,
            'newstart' => (int)$newslots[0]['start'],
            'newend' => (int)$newslots[count($newslots) - 1]['end'],
            'slotcount' => count($newslots),
        ];
    }

    /**
     * Commit a held slot move at checkout (the upgrade path).
     *
     * The move was authorised and its target slots reserved when the pending row was created
     * (see slot_move_store / slot_update_service), so this does NOT re-check the self/manager
     * gate. It replays the stored target slots onto the booking answer through the shared move
     * core, excluding the move's own capacity hold from the re-validation, then marks the move
     * committed. Throws if the move is not a fresh pending row.
     *
     * @param int $moveid booking_slot_moves row id
     * @return array{newstart:int, newend:int, slotcount:int}
     */
    public static function commit_pending_move(int $moveid): array {
        $move = slot_move_store::get($moveid);
        if (empty($move) || (int)$move->status !== slot_move_store::STATUS_PENDING) {
            throw new moodle_exception('slot_move_notpending', 'mod_booking');
        }

        $keys = [];
        foreach (slot_move_store::decode_slots($move->newslots) as $slot) {
            $keys[] = $slot['start'] . ':' . $slot['end'];
        }

        $result = self::move_validated((int)$move->optionid, (int)$move->baid, $keys, '', 'self', $moveid);

        slot_move_store::commit($moveid);

        return $result;
    }

    /**
     * Whether this booking option was actually purchased through the shopping cart by this user.
     *
     * Mirrors cancelmyself::has_shopping_cart_history_entry(). Only a real purchase has a
     * refundable counterpart, so only a real purchase has to be sent to the cart's cancel flow
     * instead of being given up slot by slot.
     *
     * @param int $optionid booking option id
     * @param int $userid user id
     * @return bool
     */
    public static function purchased_via_cart(int $optionid, int $userid): bool {
        if (!class_exists('local_shopping_cart\\shopping_cart_history')) {
            return false;
        }
        $historyitem = shopping_cart_history::get_most_recent_historyitem('mod_booking', 'option', $optionid, $userid);
        return !empty($historyitem->id);
    }

    /**
     * Whether the general cancellation policy blocks a self-service slot release for this user.
     *
     * release_self()'s own gates (opt-in, ownership, per-slot deadline) deliberately say nothing
     * about the cancellation policy - but a user who releases slots one by one has cancelled their
     * booking just the same, so the policy gates that govern the full self-cancellation must
     * govern the partial one too, or per-slot release becomes a full cancel through the back door.
     * Mirrors the policy half of cancelmyself::is_available() (which cannot be called directly
     * here: its result also folds in slot-technical clauses like "every slot still actionable"
     * that must NOT block a per-slot release): instance/option disablecancel, the option's
     * absolute canceluntil, the instance cancancelbook switch, activity completion, the
     * cooling-off period, and the no-refund-possible case (priced option without shopping cart).
     *
     * @param int $optionid booking option id
     * @param int $userid the booking owner
     * @return bool true when policy forbids releasing slots
     */
    public static function self_release_policy_blocked(int $optionid, int $userid): bool {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        if (
            booking_option::get_value_of_json_by_key($optionid, 'disablecancel')
            || booking::get_value_of_json_by_key((int)$settings->bookingid, 'disablecancel')
        ) {
            return true;
        }

        $canceluntil = booking_option::get_value_of_json_by_key($optionid, 'canceluntil');
        if (!empty($canceluntil) && time() > $canceluntil) {
            return true;
        }

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid((int)$settings->cmid);
        if ((int)($bookingsettings->cancancelbook ?? 0) !== 1) {
            return true;
        }

        // A released paid slot means a partial refund; without the shopping cart there is nothing
        // that could pay it back, so the money would silently be gone.
        if (!empty($settings->jsonobject->useprice) && !class_exists('local_shopping_cart\\shopping_cart')) {
            return true;
        }

        // Purchased through the cart: its own cancellation window applies too - the same check
        // cancelmyself runs before offering the cancel button. Without it an expired cart deadline
        // would refuse the full cancellation while the per-slot release still handed out credit.
        if (!empty($settings->jsonobject->useprice) && class_exists('local_shopping_cart\\shopping_cart')) {
            $historyitem = shopping_cart_history::get_most_recent_historyitem('mod_booking', 'option', $optionid, $userid);
            if (!empty($historyitem->id)) {
                $item = (object)[
                    'itemid' => $optionid,
                    'componentname' => 'mod_booking',
                    'canceluntil' => booking_option::return_cancel_until_date($optionid),
                ];
                if (!shopping_cart::allowed_to_cancel_for_item($item, 'option')) {
                    return true;
                }
            }
        }

        $answers = singleton_service::get_instance_of_booking_answers($settings);
        if ($answers->is_activity_completed($userid)) {
            return true;
        }

        if (cancelmyself::apply_coolingoff_period($settings, $userid)) {
            return true;
        }

        return false;
    }

    /**
     * Whether the per-slot cancel button (release UI) is offered to the current user.
     *
     * Self-service only: the button acts as the logged-in user, so it never shows on a
     * description rendered FOR someone else. On top of the policy gate this requires the option's
     * self-rebooking opt-in and the same capability the release webservice checks, so the button
     * never points at a call that would be refused.
     *
     * @param int $optionid booking option id
     * @param int $userid the user the surrounding view is rendered for
     * @return bool
     */
    public static function per_slot_release_available(int $optionid, int $userid): bool {
        global $USER;

        if ($userid <= 0 || (int)$USER->id !== $userid) {
            return false;
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (empty($settings->slotconfig) || empty($settings->slotconfig->allow_self_rebooking)) {
            return false;
        }

        $context = context_module::instance((int)$settings->cmid);
        if (!has_capability('mod/booking:moveslotsself', $context)) {
            return false;
        }

        // A user who got the place from a buyer who manages the booking cannot cancel slots.
        if (enrollink::booked_by_buyer_of_bundle($userid, $optionid)) {
            return false;
        }

        return !self::self_release_policy_blocked($optionid, $userid);
    }

    /**
     * Self-service partial cancellation: release individual booked slots (mechanics only).
     *
     * Only still-actionable slots (before their relative deadline) may be released. Locked slots
     * must stay. When every booked slot is released the whole booking answer is cancelled through
     * the standard deletion path; otherwise the remaining slots are persisted and a slot-cancelled
     * event is fired for the released ones.
     *
     * The money is NOT handled here, and deliberately so: this method has two callers (the
     * release_slots webservice and slot_update_service::apply_reduction()), so a refund booked in
     * here would be issued twice for the same release. Both callers route through
     * slot_update_service, which prices the given-up slots and refunds them as cart credit.
     *
     * @param int $optionid booking option id
     * @param int $baid booking answer id
     * @param array $releaseslotkeys slot keys ("start:end") to release
     * @param string $reason optional reason
     * @return array{released:int, remaining:int, cancelled:bool}
     */
    public static function release_self(int $optionid, int $baid, array $releaseslotkeys, string $reason = ''): array {
        global $DB, $USER;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $context = context_module::instance($settings->cmid);
        require_capability('mod/booking:moveslotsself', $context);

        $answer = $DB->get_record('booking_answers', ['id' => $baid, 'optionid' => $optionid], '*', MUST_EXIST);

        // Ownership and an active booking are required; opt-in plus deadline are the single gate.
        if ((int)$answer->userid !== (int)$USER->id) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }
        if ((int)$answer->waitinglist !== MOD_BOOKING_STATUSPARAM_BOOKED) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }
        if (!self::self_rebooking_allowed($optionid, $answer)) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }

        // Releasing slots is a (partial) cancellation, so the cancellation policy applies - see
        // self_release_policy_blocked(). Moves/swaps (move_validated) stay possible regardless.
        if (self::self_release_policy_blocked($optionid, (int)$answer->userid)) {
            throw new moodle_exception('slot_release_policy_blocked', 'mod_booking');
        }

        $releaseset = array_fill_keys(
            array_values(array_unique(array_filter(array_map('trim', $releaseslotkeys)))),
            true
        );
        if (empty($releaseset)) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }

        $offset = slot_change_policy::resolve_deadline_minutes($optionid);
        $now = time();
        $released = [];
        $remaining = [];
        foreach (self::extract_current_slots($answer) as $slot) {
            $key = $slot['start'] . ':' . $slot['end'];
            if (empty($releaseset[$key])) {
                $remaining[] = $slot;
                continue;
            }
            // Only still-actionable slots may be released; locked slots cannot be given up.
            if (!slot_change_policy::slot_actionable((int)$slot['start'], $offset, $now)) {
                throw new moodle_exception('slot_rebook_slot_started', 'mod_booking');
            }
            $released[] = $slot;
            unset($releaseset[$key]);
        }

        // Every requested key must have matched a current slot and at least one must be released.
        if (!empty($releaseset) || empty($released)) {
            throw new moodle_exception('slot_rebook_not_allowed', 'mod_booking');
        }

        // Releasing every slot equals a full cancellation: use the standard deletion path
        // (handles status, completion, waiting list and fires its own slot-cancelled event).
        if (empty($remaining)) {
            $option = singleton_service::get_instance_of_booking_option((int)$settings->cmid, $optionid);
            // Scope the deletion to THIS answer row: the user may hold further active answers on
            // this option (book again), and giving up the last slot of one booking must not
            // cancel the others. The bookings of the users of a bundle the buyer manages are
            // cancelled with it.
            $option->user_delete_response((int)$answer->userid, onlybaid: $baid);
            return ['released' => count($released), 'remaining' => 0, 'cancelled' => true];
        }

        // The buyer of a bundle who manages its bookings releases the slots for all its users, all or none.
        $bundle = enrollink::get_managed_bundle_of_answer($baid);
        $members = $bundle !== null ? enrollink::get_member_answers($bundle) : [];
        if (empty($members)) {
            self::release_slots_of_answer($answer, $released, $remaining, $reason, $context, (int)$settings->bookingid);
        } else {
            $releasedkeys = array_map(static fn(array $s): string => $s['start'] . ':' . $s['end'], $released);
            $transaction = $DB->start_delegated_transaction();
            try {
                self::release_slots_of_answer($answer, $released, $remaining, $reason, $context, (int)$settings->bookingid);
                foreach ($members as $member) {
                    self::release_slots_of_member($member, $releasedkeys, $reason, $context, $settings);
                }
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                booking_option::purge_cache_for_answers($optionid);
                $transaction->rollback($e);
            }
        }

        return ['released' => count($released), 'remaining' => count($remaining), 'cancelled' => false];
    }

    /**
     * Release the given slots of the booking answer of a user of a bundle, as its buyer did.
     *
     * The answer gives up the slots of the list that it holds. Without a slot left, it is cancelled.
     *
     * @param stdClass $answer booking answer of the user
     * @param string[] $releasedkeys slot keys ("start:end") the buyer released
     * @param string $reason
     * @param context_module $context
     * @param \mod_booking\booking_option_settings $settings
     * @return void
     */
    private static function release_slots_of_member(
        stdClass $answer,
        array $releasedkeys,
        string $reason,
        context_module $context,
        \mod_booking\booking_option_settings $settings
    ): void {
        $releaseset = array_fill_keys($releasedkeys, true);
        $released = [];
        $remaining = [];
        foreach (self::extract_current_slots($answer) as $slot) {
            if (!empty($releaseset[$slot['start'] . ':' . $slot['end']])) {
                $released[] = $slot;
            } else {
                $remaining[] = $slot;
            }
        }
        if (empty($released)) {
            return;
        }
        if (empty($remaining)) {
            $option = singleton_service::get_instance_of_booking_option((int)$settings->cmid, (int)$settings->id);
            $option->user_delete_response((int)$answer->userid, onlybaid: (int)$answer->id);
            return;
        }
        self::release_slots_of_answer($answer, $released, $remaining, $reason, $context, (int)$settings->bookingid);
    }

    /**
     * Persist the remaining slots of a booking answer that gives up some of its slots.
     *
     * Gives back the credits of the released slots, if the answer paid with credits, and fires
     * the slot-cancelled event for them.
     *
     * @param stdClass $answer booking answer
     * @param array $released slots given up, each ['start' => int, 'end' => int]
     * @param array $remaining slots kept, at least one
     * @param string $reason
     * @param context_module $context
     * @param int $bookingid
     * @return void
     */
    private static function release_slots_of_answer(
        stdClass $answer,
        array $released,
        array $remaining,
        string $reason,
        context_module $context,
        int $bookingid
    ): void {
        global $DB;

        $baid = (int)$answer->id;
        $optionid = (int)$answer->optionid;

        // Partial release: persist the remaining slots. set_slot_data() merges recursively, which
        // would keep a removed slot at a higher index, so replace the slot payload wholesale here.
        usort($remaining, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);
        $slotdata = slot_answer::get_slot_data($answer) ?? [];
        $slotdata['slots'] = array_values($remaining);
        if (isset($slotdata['num_slots'])) {
            $slotdata['num_slots'] = count($remaining);
        }
        // Drop the released ranges from the per-slot teacher assignments too:
        // extract_booked_ranges_from_answer() prefers teachers_per_slot over slots, so a stale
        // entry there would keep a released slot "booked" everywhere downstream - the booked-slots
        // list, the capacity/allowance checks and the overlap checks all read those ranges.
        if (!empty($slotdata['teachers_per_slot']) && is_array($slotdata['teachers_per_slot'])) {
            $remainingkeys = array_fill_keys(
                array_map(static fn(array $s): string => $s['start'] . ':' . $s['end'], $remaining),
                true
            );
            $slotdata['teachers_per_slot'] = array_values(array_filter(
                $slotdata['teachers_per_slot'],
                static fn($entry): bool => is_array($entry)
                    && !empty($remainingkeys[(int)($entry['start'] ?? 0) . ':' . (int)($entry['end'] ?? 0)])
            ));
        }
        $answer->startdate = (int)$remaining[0]['start'];
        $answer->enddate = (int)$remaining[count($remaining) - 1]['end'];
        $payload = json_decode((string)$answer->json, true);
        $payload = is_array($payload) ? $payload : [];
        $payload['slot'] = $slotdata;
        $answer->json = json_encode($payload);
        $DB->update_record('booking_answers', $answer);

        // A booking paid with credits gets the credits of the released slots back.
        user_credits::refund_removed_slots($baid);

        booking_option::purge_cache_for_answers($optionid);
        singleton_service::destroy_answers_for_user((int)$answer->userid, $bookingid);

        // Fire a slot-cancelled event for the released slots (bookedslots = the cancelled ones,
        // matching the full-cancel payload so booking-rule placeholders render them).
        $event = bookinganswer_slotcancelled::create([
            'objectid' => $baid,
            'context' => $context,
            'relateduserid' => $answer->userid,
            'other' => [
                'optionid' => $optionid,
                'baid' => $baid,
                'bookedslots' => $released,
                'remainingslots' => $remaining,
                'slotcount' => count($released),
                'reason' => $reason,
                'initiatedby' => 'self',
            ],
        ]);
        $event->trigger();
    }

    /**
     * Whether self-service rebooking is currently possible for this answer.
     *
     * Single source of truth for the UI button visibility and the webservice guard:
     * the option must opt in, the answer must be booked, at least one current slot must
     * still lie in the future, and the optional absolute deadline must not have passed.
     *
     * @param int $optionid booking option id
     * @param stdClass $answer booking answer record
     * @return bool
     */
    public static function self_rebooking_allowed(int $optionid, stdClass $answer): bool {
        $config = self::get_slot_config($optionid);
        if (empty($config) || empty($config->allow_self_rebooking)) {
            return false;
        }

        if ((int)($answer->waitinglist ?? -1) !== MOD_BOOKING_STATUSPARAM_BOOKED) {
            return false;
        }

        // A user who got the place from a buyer who manages the booking cannot change the slots.
        if (enrollink::get_managing_bundle_of_member_answer($answer) !== null) {
            return false;
        }

        // At least one booked slot must still be actionable per the relative per-slot
        // move/cancel deadline (slot_change_policy is the single source of truth).
        return slot_change_policy::answer_has_actionable_slot($answer);
    }

    /**
     * Return the user's own BOOKED answer iff self-service rebooking is allowed for it.
     *
     * Single source of truth for UI gating (alreadybooked step-back + slotmove condition):
     * resolves the booked answer and applies self_rebooking_allowed() in one place.
     *
     * @param int $optionid
     * @param int $userid
     * @return \stdClass|null the booking answer, or null when rebooking is not available
     */
    public static function get_self_rebookable_answer(int $optionid, int $userid): ?\stdClass {
        global $DB;

        if (empty($userid)) {
            return null;
        }

        // Cheap settings-based gate FIRST: this method runs per rendered row via the
        // slotmove bo condition, so it must stay DB-free for options that cannot be
        // self-rebooked at all (issue #2209). The slot config is part of the cached
        // option settings (reliable since #2207).
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (empty($settings->slotconfig) || empty($settings->slotconfig->allow_self_rebooking)) {
            return null;
        }

        // A user can hold several active answers on one option ("book again"), and only some of
        // them may still be movable - one whose slots have all started, or a leftover without any
        // slot at all, is not. get_record(..., IGNORE_MULTIPLE) picked an arbitrary one and gave up
        // when that one failed, which made the move button and the move tab disappear even though
        // a perfectly movable booking was sitting right next to it. Walk them in booking order
        // instead and answer with the first one that really can be moved.
        $answers = $DB->get_records(
            'booking_answers',
            [
                'optionid' => $optionid,
                'userid' => $userid,
                'waitinglist' => MOD_BOOKING_STATUSPARAM_BOOKED,
            ],
            'id ASC'
        );

        foreach ($answers as $answer) {
            if (self::self_rebooking_allowed($optionid, $answer)) {
                return $answer;
            }
        }

        return null;
    }

    /**
     * Whether the option is in a "book again" (multiplebookings) state for this booked answer.
     *
     * Thin wrapper over multiplebookings::book_again_due() (the single source of truth shared
     * with alreadybooked::is_available()): multiplebookings must be enabled and its gate
     * (fixed wait time, or the last booked slot having ended) must be satisfied. In that state
     * the normal booking flow owns the prepage and the move is offered as a tab inside it
     * (Fall 2), so the slotmove condition must not block.
     *
     * @param int $optionid
     * @param \stdClass $answer the user's booked answer
     * @return bool
     */
    public static function book_again_active(int $optionid, \stdClass $answer): bool {
        // The multiplebookings field owns the book-again gate (disabled / after-duration /
        // after-last-slot); delegate so the timing logic lives in exactly one place.
        return multiplebookings::book_again_due($optionid, $answer);
    }

    /**
     * End timestamp of the user's latest currently booked slot (0 when none can be derived).
     *
     * Reads the booked slot fragments from the answer JSON and returns the maximum end. Used by the
     * "after the last booked slot" book-again mode.
     *
     * @param stdClass $answer booking answer record
     * @return int unix timestamp of the last slot's end, or 0
     */
    public static function last_booked_slot_end(stdClass $answer): int {
        $end = 0;
        foreach (self::extract_current_slots($answer) as $slot) {
            $end = max($end, (int)$slot['end']);
        }
        return $end;
    }

    /**
     * Ensure every slot the user gives up still lies in the future.
     *
     * A given-up slot is a currently booked slot whose key is NOT in the new selection;
     * reselected current slots stay untouched and may already have started.
     *
     * @param stdClass $answer booking answer record
     * @param array $selectedslotkeys selected target slot keys
     * @throws moodle_exception
     * @return void
     */
    private static function guard_given_up_slots_actionable(stdClass $answer, array $selectedslotkeys): void {
        $now = time();
        $offset = slot_change_policy::resolve_deadline_minutes((int)$answer->optionid);
        $selectedset = array_fill_keys(
            array_values(array_unique(array_filter(array_map('trim', $selectedslotkeys)))),
            true
        );

        foreach (self::extract_current_slots($answer) as $slot) {
            $key = $slot['start'] . ':' . $slot['end'];
            if (!empty($selectedset[$key])) {
                // Reselected (kept) slot — not given up; a locked slot may always be kept.
                continue;
            }
            // A slot may only be given up while it is still actionable (before its relative deadline).
            if (!slot_change_policy::slot_actionable((int)$slot['start'], $offset, $now)) {
                throw new moodle_exception('slot_rebook_slot_started', 'mod_booking');
            }
        }
    }

    /**
     * Load the slot config row for an option.
     *
     * @param int $optionid booking option id
     * @return ?stdClass
     */
    private static function get_slot_config(int $optionid): ?stdClass {
        global $DB;
        $config = $DB->get_record('booking_slot_config', ['optionid' => $optionid], '*', IGNORE_MISSING);
        return $config ?: null;
    }

    /**
     * Move a booking answer to the selected target slots (shared core).
     *
     * Validates the selection, persists the new slot data, triggers the slot-moved
     * event and notifies the student and assigned teachers. Callers own authorization;
     * both move() (manager) and move_self() (participant) delegate here so the move
     * logic exists exactly once.
     *
     * @param int $optionid booking option id
     * @param int $baid booking answer id
     * @param array $selectedslotkeys selected target slot keys ("start:end")
     * @param string $reason optional move reason
     * @param string $initiatedby 'manager' or 'self'
     * @param int $excludemoveid pending move id whose own capacity hold must be ignored when
     *  re-validating the target (used when committing a held upgrade at checkout)
     * @return array{newstart: int, newend: int, slotcount: int}
     */
    private static function move_validated(
        int $optionid,
        int $baid,
        array $selectedslotkeys,
        string $reason,
        string $initiatedby,
        int $excludemoveid = 0
    ): array {
        global $DB;

        // The buyer of a bundle who manages its bookings moves the slots for all its users.
        $bundle = enrollink::get_managed_bundle_of_answer($baid);
        $members = $bundle !== null ? enrollink::get_member_answers($bundle) : [];
        if (empty($members)) {
            return self::move_answer($optionid, $baid, $selectedslotkeys, $reason, $initiatedby, $excludemoveid);
        }

        // One answer after the other, all or none: every user is checked like the buyer, so a
        // target slot without a seat for each of them fails the move of the bundle. The answers
        // share their teachers, so the answers moved before do not make them busy for the next.
        $transaction = $DB->start_delegated_transaction();
        slot_availability::set_bundle_answers($optionid, array_merge([$baid], array_keys($members)));
        try {
            $result = self::move_answer($optionid, $baid, $selectedslotkeys, $reason, $initiatedby, $excludemoveid);
            foreach ($members as $member) {
                slot_availability::clear_request_cache($optionid);
                self::move_answer($optionid, (int)$member->id, $selectedslotkeys, $reason, $initiatedby);
            }
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        } finally {
            slot_availability::set_bundle_answers($optionid, []);
            slot_availability::clear_request_cache($optionid);
            booking_option::purge_cache_for_answers($optionid);
        }

        return $result;
    }

    /**
     * Move one booking answer to the selected target slots.
     *
     * @param int $optionid booking option id
     * @param int $baid booking answer id
     * @param array $selectedslotkeys selected target slot keys ("start:end")
     * @param string $reason optional move reason
     * @param string $initiatedby 'manager' or 'self'
     * @param int $excludemoveid pending move id whose own capacity hold must be ignored
     * @return array{newstart: int, newend: int, slotcount: int}
     */
    private static function move_answer(
        int $optionid,
        int $baid,
        array $selectedslotkeys,
        string $reason,
        string $initiatedby,
        int $excludemoveid = 0
    ): array {
        global $DB;

        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $context = context_module::instance($settings->cmid);

        $movecontext = self::get_move_context($optionid, $baid);
        $answer = $movecontext['answer'];
        $currentslots = $movecontext['currentslots'];
        $currentslotkeyset = array_fill_keys($movecontext['currentslotkeys'], true);
        $requiredslotcount = $movecontext['requiredslotcount'];

        $selectedslotkeys = array_values(array_unique(array_filter(array_map('trim', $selectedslotkeys))));
        // An update may keep fewer slots than booked (a reduction / mixed drop+swap), but never more,
        // and never zero (giving up the last slot is a full cancellation handled by release_self).
        if (count($selectedslotkeys) < 1 || count($selectedslotkeys) > $requiredslotcount) {
            throw new moodle_exception('slot_move_select', 'mod_booking');
        }

        $newslots = [];
        foreach ($selectedslotkeys as $key) {
            $parts = explode(':', $key);
            if (count($parts) !== 2) {
                continue;
            }
            $newstart = (int)$parts[0];
            $newend = (int)$parts[1];
            if ($newend <= $newstart) {
                continue;
            }

            $issameascurrent = !empty($currentslotkeyset[$key]);
            if (
                !$issameascurrent && !slot_availability::is_slot_available(
                    $optionid,
                    $newstart,
                    $newend,
                    (int)$answer->userid,
                    [],
                    $baid,
                    $excludemoveid
                )
            ) {
                continue;
            }

            $newslots[] = ['start' => $newstart, 'end' => $newend];
        }

        // Every selected key must have resolved to a valid, available slot.
        if (count($newslots) !== count($selectedslotkeys)) {
            throw new moodle_exception('slot_move_select', 'mod_booking');
        }

        usort($newslots, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);

        $slotdata = slot_answer::get_slot_data($answer);
        $oldstart = (int)($answer->startdate ?? 0);
        $oldend = (int)($answer->enddate ?? 0);
        $newstart = (int)$newslots[0]['start'];
        $newend = (int)$newslots[count($newslots) - 1]['end'];

        $answer->startdate = $newstart;
        $answer->enddate = $newend;

        $oldslots = $slotdata['slots'] ?? [];
        if (!empty($oldslots) && is_array($oldslots)) {
            $first = reset($oldslots);
            $last = end($oldslots);
            if (is_array($first) && is_array($last) && isset($first['start']) && isset($last['end'])) {
                // Append to the move history instead of overwriting, so repeated
                // rebookings stay auditable.
                $history = $slotdata['moved_from'] ?? [];
                $history[] = [
                    'start' => (int)$first['start'],
                    'end' => (int)$last['end'],
                    'movedat' => time(),
                    'initiatedby' => $initiatedby,
                ];
                $slotdata['moved_from'] = array_values($history);
            }
        }

        $slotdata['slots'] = $newslots;

        // Keep per-slot teacher assignments aligned with moved slot ranges.
        if (!empty($slotdata['teachers_per_slot']) && is_array($slotdata['teachers_per_slot'])) {
            $oldteachersperslot = [];
            foreach ($slotdata['teachers_per_slot'] as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                $teacherids = array_values(array_unique(array_filter(
                    array_map('intval', (array)($entry['teachers'] ?? [])),
                    static fn(int $teacherid): bool => $teacherid > 0
                )));
                $oldteachersperslot[] = ['teachers' => $teacherids];
            }

            $newteachersperslot = [];
            foreach ($newslots as $index => $slot) {
                $newteachersperslot[] = [
                    'start' => (int)$slot['start'],
                    'end' => (int)$slot['end'],
                    'teachers' => $oldteachersperslot[$index]['teachers'] ?? [],
                ];
            }
            $slotdata['teachers_per_slot'] = $newteachersperslot;

            $allteacherids = [];
            foreach ($newteachersperslot as $entry) {
                foreach ((array)($entry['teachers'] ?? []) as $teacherid) {
                    $allteacherids[(int)$teacherid] = true;
                }
            }
            $slotdata['teachers'] = array_values(array_keys($allteacherids));
        }

        // Slot rules may depend on time; recalculate aggregated slot price after moving.
        $movetotalprice = 0.0;
        foreach ($newslots as $slot) {
            $pricedata = slot_price::calculate_slot_price_data(
                $optionid,
                (int)$slot['start'],
                (int)$slot['end'],
                (int)$answer->userid
            );
            $movetotalprice += (float)($pricedata['price'] ?? 0);
        }
        $slotdata['price'] = round($movetotalprice, 2);
        $slotdata['move_reason'] = $reason;

        // Replace the slot payload wholesale instead of set_slot_data() (which merges recursively
        // and would leave a dropped slot behind at a higher index when an update reduces the count).
        $payload = json_decode((string)$answer->json, true);
        $payload = is_array($payload) ? $payload : [];
        $payload['slot'] = $slotdata;
        $answer->json = json_encode($payload);
        $DB->update_record('booking_answers', $answer);

        // A booking paid with credits gets the credits back for slots it gave up without a
        // replacement. A move keeps the number of slots, so it changes nothing.
        user_credits::refund_removed_slots($baid);

        // Ensure all booking answer caches reflect the moved slot immediately.
        booking_option::purge_cache_for_answers($optionid);
        singleton_service::destroy_answers_for_user((int)$answer->userid, (int)$settings->bookingid);

        // Per-change events: a slot moved in (added) fires slotmoved; a net reduction (fewer slots
        // than before) fires slotcancelled for the given-up slots. A mixed update fires both.
        $newkeyset = [];
        foreach ($newslots as $slot) {
            $newkeyset[$slot['start'] . ':' . $slot['end']] = true;
        }
        $removedslots = array_values(array_filter(
            $currentslots,
            static fn(array $slot): bool => empty($newkeyset[$slot['start'] . ':' . $slot['end']])
        ));
        $addedslots = array_values(array_filter(
            $newslots,
            static fn(array $slot): bool => empty($currentslotkeyset[$slot['start'] . ':' . $slot['end']])
        ));
        $firemoved = !empty($addedslots);
        $firecancelled = count($newslots) < count($currentslots);

        if ($firemoved) {
            $event = bookinganswer_slotmoved::create([
                'objectid' => $baid,
                'context' => $context,
                'relateduserid' => $answer->userid,
                'other' => [
                    'optionid' => $optionid,
                    'baid' => $baid,
                    'oldstart' => $oldstart,
                    'oldend' => $oldend,
                    'newstart' => $newstart,
                    'newend' => $newend,
                    // Only the slots that changed ({slotsmovedfrom}, {slotsmovedto}); all booked slots
                    // after the move are in bookedslots.
                    'oldslots' => $removedslots,
                    'newslots' => $addedslots,
                    'bookedslots' => $newslots,
                    'slotcount' => count($newslots),
                    'reason' => $reason,
                    'initiatedby' => $initiatedby,
                ],
            ]);
            $event->trigger();
        }

        if ($firecancelled) {
            $cancelevent = bookinganswer_slotcancelled::create([
                'objectid' => $baid,
                'context' => $context,
                'relateduserid' => $answer->userid,
                'other' => [
                    'optionid' => $optionid,
                    'baid' => $baid,
                    'bookedslots' => $removedslots,
                    'remainingslots' => $newslots,
                    'slotcount' => count($removedslots),
                    'reason' => $reason,
                    'initiatedby' => $initiatedby,
                ],
            ]);
            $cancelevent->trigger();
        }

        // The move notification only makes sense when a slot actually moved in. It names the slots
        // that changed, not the whole booking.
        if ($firemoved) {
            self::notify($answer, $slotdata, $removedslots, $addedslots, $reason, $initiatedby);
        }

        return [
            'newstart' => $newstart,
            'newend' => $newend,
            'slotcount' => count($newslots),
        ];
    }

    /**
     * Notify the participant and the teachers about the moved slots.
     *
     * The mail comes from the booking manager of the instance (no-reply if none is set), in the
     * language of each recipient, and names the slots that were given up and the slots that were
     * taken instead. Teachers are the examiners of the slots and the teachers of the option.
     * It can be switched off with the setting booking/slotmovenotification, for example when a
     * booking rule on "Booking slot moved" sends this mail instead.
     *
     * @param stdClass $answer booking answer record
     * @param array $slotdata updated slot data
     * @param array $removedslots slots given up, each ['start' => int, 'end' => int]
     * @param array $addedslots slots taken instead, each ['start' => int, 'end' => int]
     * @param string $reason move reason
     * @param string $initiatedby 'manager' or 'self'
     * @return void
     */
    private static function notify(
        stdClass $answer,
        array $slotdata,
        array $removedslots,
        array $addedslots,
        string $reason,
        string $initiatedby
    ): void {
        global $DB;

        // Unset (not saved yet) counts as on.
        if ((string)get_config('booking', 'slotmovenotification') === '0') {
            return;
        }

        $participant = $DB->get_record('user', ['id' => $answer->userid], '*', MUST_EXIST);
        $settings = singleton_service::get_instance_of_booking_option_settings((int)$answer->optionid);
        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid((int)$settings->bookingid);
        $from = !empty($bookingsettings->bookingmanageruser->id)
            ? $bookingsettings->bookingmanageruser
            : core_user::get_noreply_user();

        $changes = [$removedslots, $addedslots, $reason, $initiatedby];
        self::send_move_mail($participant, $from, $participant, $settings, $changes, false);

        // Teachers: the examiners of the slots and the teachers of the option, each only once.
        $teacherids = [];
        if (!empty($slotdata['teachers']) && is_array($slotdata['teachers'])) {
            $teacherids = array_map('intval', $slotdata['teachers']);
        }
        foreach ($settings->teachers ?? [] as $teacher) {
            $teacherids[] = (int)$teacher->userid;
        }
        $teacherids = array_diff(array_unique(array_filter($teacherids)), [(int)$participant->id]);

        if (!empty($teacherids)) {
            foreach ($DB->get_records_list('user', 'id', $teacherids) as $teacher) {
                self::send_move_mail($teacher, $from, $participant, $settings, $changes, true);
            }
        }
    }

    /**
     * Send the move mail to one recipient, in the recipient's language.
     *
     * @param stdClass $recipient user who gets the mail
     * @param stdClass $from sender
     * @param stdClass $participant user whose slots were moved
     * @param \mod_booking\booking_option_settings $settings option settings
     * @param array $changes [slots given up, slots taken instead, move reason, 'manager' or 'self']
     * @param bool $forteacher whether the recipient is a teacher (else the participant)
     * @return void
     */
    private static function send_move_mail(
        stdClass $recipient,
        stdClass $from,
        stdClass $participant,
        $settings,
        array $changes,
        bool $forteacher
    ): void {
        [$removedslots, $addedslots, $reason, $initiatedby] = $changes;
        $previouslanguage = force_current_language($recipient->lang ?? '');
        try {
            $a = (object)[
                'participant' => fullname($participant),
                'option' => format_string($settings->get_title_with_prefix(), true, ['escape' => false]),
                'oldtime' => self::format_slot_list($removedslots),
                'newtime' => self::format_slot_list($addedslots),
                'reason' => $reason,
            ];

            if ($initiatedby === 'self') {
                $key = $forteacher ? 'slot_rebook_notification_teacher' : 'slot_rebook_notification_user';
            } else {
                $key = $forteacher ? 'slot_move_notification_teacher' : 'slot_move_notification';
            }
            $subject = get_string($key . '_subject', 'mod_booking', $a);
            $body = get_string($key . '_body', 'mod_booking', $a);
            if (trim($reason) !== '') {
                $body .= "\n\n" . get_string('slot_move_notification_reason', 'mod_booking', $reason);
            }

            email_to_user($recipient, $from, $subject, $body, nl2br(s($body)));
        } finally {
            force_current_language($previouslanguage);
        }
    }

    /**
     * One line per slot, e.g. "Wed, 24 June 2026, 10:00 AM - 11:00 AM", in the current language.
     *
     * @param array $slots each ['start' => int, 'end' => int]
     * @return string
     */
    private static function format_slot_list(array $slots): string {
        usort($slots, static fn(array $a, array $b): int => (int)$a['start'] <=> (int)$b['start']);
        $lines = [];
        foreach ($slots as $slot) {
            $lines[] = dates_handler::prettify_optiondates_start_end((int)$slot['start'], (int)$slot['end'], current_language());
        }
        return implode("\n", $lines);
    }
}
