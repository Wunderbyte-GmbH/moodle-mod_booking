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
 * Slot price calculation helpers.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\local\slotbooking;

use mod_booking\local\mobile\customformstore;
use mod_booking\price as mod_booking_price;
use mod_booking\singleton_service;

/**
 * Helper class for slot booking price calculations.
 */
class slot_price {
    /**
     * Calculate the final price data for a single slot.
     *
     * @param int $optionid booking option id
     * @param int $slotstart slot start timestamp
     * @param int $slotend slot end timestamp
     * @param int $userid user id for price category resolution
     * @return array
     */
    public static function calculate_slot_price_data(
        int $optionid,
        int $slotstart,
        int $slotend,
        int $userid = 0
    ): array {
        $basedata = self::get_base_slot_price_data($optionid, $userid);

        if ($slotstart > 0 && $slotend > $slotstart) {
            $basedata['price'] = (float)slot_rules::apply_price_rules_to_slot_price(
                $optionid,
                $slotstart,
                $slotend,
                (float)$basedata['price'],
                (string)$basedata['pricecategoryidentifier']
            );
        }
        $basedata['price'] = self::apply_booking_form($optionid, $userid, (float)$basedata['price']);

        return $basedata;
    }

    /**
     * Calculate the final slot booking price for a number of slots.
     *
     * @param int $optionid booking option id
     * @param int $numslots number of slots
     * @param int $userid user id for price category resolution
     * @param array $slots selected slots
     * @return float final total price
     */
    public static function calculate_price(int $optionid, int $numslots, int $userid = 0, array $slots = []): float {
        if ($numslots <= 0) {
            return 0.0;
        }

        if (empty($slots)) {
            $basedata = self::get_base_slot_price_data($optionid, $userid);
            return round(self::apply_booking_form($optionid, $userid, (float)$basedata['price']) * $numslots, 2);
        }

        $total = 0.0;
        foreach ($slots as $slot) {
            $slotstart = (int)($slot['start'] ?? 0);
            $slotend = (int)($slot['end'] ?? 0);
            if ($slotstart <= 0 || $slotend <= $slotstart) {
                continue;
            }

            $slotpricedata = self::calculate_slot_price_data($optionid, $slotstart, $slotend, $userid);
            $total += (float)$slotpricedata['price'];
        }

        return round($total, 2);
    }

    /**
     * Lowest and highest price among the slots the user can currently book.
     *
     * Returns null when the option has no slot price rules (every slot then costs the base price)
     * or when the user cannot book any slot, so callers keep their regular price display.
     *
     * @param int $optionid booking option id
     * @param int $userid user id for price category resolution
     * @return array{min: float, max: float}|null
     */
    public static function get_bookable_price_range(int $optionid, int $userid = 0): ?array {
        if (!slot_rules::has_price_rules($optionid)) {
            return null;
        }

        $basedata = self::get_base_slot_price_data($optionid, $userid);
        $prices = [];
        foreach (slot_availability::get_slots_with_status($optionid, $userid) as $slot) {
            if (!in_array((string)($slot['status'] ?? ''), ['open', 'warning'], true)) {
                continue;
            }
            $prices[] = self::apply_booking_form($optionid, $userid, (float)slot_rules::apply_price_rules_to_slot_price(
                $optionid,
                (int)$slot['start'],
                (int)$slot['end'],
                (float)$basedata['price'],
                (string)$basedata['pricecategoryidentifier']
            ));
        }

        if (empty($prices)) {
            return null;
        }

        return ['min' => min($prices), 'max' => max($prices)];
    }

    /**
     * Apply what the booking form of the user adds to the price of a slot: surcharges of a select
     * and the number of places. It comes after the slot price rules, so a rule prices one place
     * and every place is paid, like the price of an option without slots.
     *
     * @param int $optionid booking option id
     * @param int $userid user id, 0 for the current user
     * @param float $price price of one place on the slot
     * @return float
     */
    private static function apply_booking_form(int $optionid, int $userid, float $price): float {
        global $USER;

        $user = $userid > 0 ? singleton_service::get_instance_of_user($userid) : $USER;
        $store = new customformstore((int)$user->id, $optionid);
        return round($store->modify_price($price, (string)singleton_service::get_pricecategory_for_user($user)), 2);
    }

    /**
     * Get the plain base price of one place per slot from standard option prices, without what
     * the booking form adds to it.
     *
     * @param int $optionid booking option id
     * @param int $userid user id for category-specific pricing
     * @return array
     */
    private static function get_base_slot_price_data(int $optionid, int $userid = 0): array {
        $user = null;
        if ($userid > 0) {
            $user = singleton_service::get_instance_of_user($userid);
        }

        $resolvedprice = mod_booking_price::get_price('option', $optionid, $user, false);
        if (isset($resolvedprice['price']) && $resolvedprice['price'] !== '') {
            return [
                'price' => (float)$resolvedprice['price'],
                'currency' => (string)($resolvedprice['currency'] ?? ''),
                'pricecategoryidentifier' => (string)($resolvedprice['pricecategoryidentifier'] ?? 'default'),
            ];
        }

        // Load-bearing fallback (do NOT remove): mod_booking\price::get_price() returns [] whenever the
        // user's resolved price category does not match a price record — which happens for ordinary
        // configurations, e.g. pricecategoryfallback=2 (empty category) or options that carry no 'default'
        // price record. A slot must still expose a base price in those cases, so we resolve the option's
        // default (or first) price record directly. Covered by slot_price_test::
        // test_fallback_provides_base_price_when_resolver_empty.
        $records = mod_booking_price::get_prices_from_cache_or_db('option', $optionid);
        if (empty($records)) {
            return [
                'price' => 0.0,
                'currency' => '',
                'pricecategoryidentifier' => 'default',
            ];
        }

        foreach ($records as $record) {
            $identifiers = array_map('trim', explode(',', (string)$record->pricecategoryidentifier));
            if (in_array('default', $identifiers, true)) {
                return [
                    'price' => (float)$record->price,
                    'currency' => (string)($record->currency ?? ''),
                    'pricecategoryidentifier' => (string)$record->pricecategoryidentifier,
                ];
            }
        }

        $first = reset($records);
        return [
            'price' => (float)($first->price ?? 0),
            'currency' => (string)($first->currency ?? ''),
            'pricecategoryidentifier' => (string)($first->pricecategoryidentifier ?? 'default'),
        ];
    }
}
