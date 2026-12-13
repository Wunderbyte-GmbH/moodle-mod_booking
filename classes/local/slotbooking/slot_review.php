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

namespace mod_booking\local\slotbooking;

use mod_booking\form\condition\slotbooking_form;
use mod_booking\hook\booking_review;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\singleton_service;

/**
 * "Review booking": what the user is about to book, shown before the booking is committed.
 *
 * Slot options show it in the booking policy step, together with the policy checkbox, so the
 * user sees start, end, duration, price and the plugins' rows (hook booking_review) before
 * "Confirm booking".
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class slot_review {
    /**
     * Whether the option is a slot option.
     *
     * @param int $optionid
     * @return bool
     */
    public static function is_slot_option(int $optionid): bool {
        if ($optionid <= 0) {
            return false;
        }
        try {
            $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        } catch (\Throwable $e) {
            return false;
        }
        return !empty($settings->id) && !empty($settings->slotconfig);
    }

    /**
     * The time ranges the user has selected (not yet booked), sorted, contiguous slots merged.
     *
     * @param int $optionid
     * @param int $userid
     * @return array list of ['start' => int, 'end' => int]
     */
    public static function get_selected_ranges(int $optionid, int $userid): array {
        $data = (new slotbookingstore($userid, $optionid))->get_slotbooking_data();
        return self::merge(self::parse_selection((string)($data->slot_selection ?? '')));
    }

    /**
     * Slots of a selection value ("start:end", comma separated).
     *
     * @param string $selection
     * @return array list of ['start' => int, 'end' => int]
     */
    public static function parse_selection(string $selection): array {
        $slots = [];
        foreach (explode(',', $selection) as $key) {
            if (preg_match('/^\s*(\d+):(\d+)\s*$/', $key, $m) && (int)$m[2] > (int)$m[1]) {
                $slots[] = ['start' => (int)$m[1], 'end' => (int)$m[2]];
            }
        }
        return $slots;
    }

    /**
     * Sort and merge touching or overlapping slots.
     *
     * @param array $slots list of ['start' => int, 'end' => int]
     * @return array
     */
    public static function merge(array $slots): array {
        usort($slots, static fn($a, $b) => $a['start'] <=> $b['start']);
        $merged = [];
        foreach ($slots as $slot) {
            $last = count($merged) - 1;
            if ($last >= 0 && $slot['start'] <= $merged[$last]['end']) {
                $merged[$last]['end'] = max($merged[$last]['end'], $slot['end']);
            } else {
                $merged[] = $slot;
            }
        }
        return $merged;
    }

    /**
     * Data for the template mod_booking/slotbooking/booking_review (empty array without a selection).
     *
     * @param int $optionid
     * @param int $userid
     * @return array
     */
    public static function export_for_template(int $optionid, int $userid): array {
        global $DB;

        $ranges = self::get_selected_ranges($optionid, $userid);
        if (empty($ranges)) {
            return [];
        }
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;

        $rows = [];
        $rows[] = ['label' => get_string('slot_review_option', 'mod_booking'),
            'value' => format_string($settings->get_title_with_prefix()), 'total' => false, 'warning' => false];
        if (!empty($settings->location)) {
            $rows[] = ['label' => get_string('slot_review_location', 'mod_booking'),
                'value' => format_string($settings->location), 'total' => false, 'warning' => false];
        }

        $duration = array_sum(array_map(static fn($r) => $r['end'] - $r['start'], $ranges));
        $rows[] = ['label' => get_string('slot_review_duration', 'mod_booking'),
            'value' => self::duration_label($duration, $config), 'total' => false, 'warning' => false];

        if (!empty($settings->useprice)) {
            $slots = self::parse_selection((string)((new slotbookingstore($userid, $optionid))
                ->get_slotbooking_data()->slot_selection ?? ''));
            $amount = slot_price::calculate_price($optionid, count($slots), $userid, $slots);
            $user = $DB->get_record('user', ['id' => $userid]);
            $currency = (string)(\mod_booking\price::get_price('option', $optionid, $user ?: null)['currency'] ?? '');
            $rows[] = ['label' => get_string('slot_review_price', 'mod_booking'), 'total' => true, 'warning' => false,
                'value' => format_float($amount, 2) . ($currency !== '' ? ' ' . $currency : '')];
        }

        $hook = new booking_review($optionid, $userid, $ranges);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        $rows = array_merge($rows, $hook->get_rows());

        $single = count($ranges) === 1;
        return [
            'single' => $single,
            'start' => $single ? self::point($ranges[0]['start'], false) : null,
            'end' => $single ? self::point($ranges[0]['end'], true) : null,
            'ranges' => $single ? [] : array_map(static fn($r) => [
                'label' => self::point($r['start'], false)['date'] . ', ' . self::point($r['start'], false)['time']
                    . ' – ' . self::point($r['end'], true)['time'],
            ], $ranges),
            'rows' => $rows,
        ];
    }

    /**
     * Date and time of a point; an end at midnight belongs to the day before ("24:00").
     *
     * @param int $timestamp
     * @param bool $isend
     * @return array{date: string, time: string}
     */
    private static function point(int $timestamp, bool $isend): array {
        $time = userdate($timestamp, get_string('strftimetime24', 'langconfig'));
        if ($isend && $time === '00:00') {
            return ['date' => userdate($timestamp - 1, get_string('strftimedayshort', 'langconfig')), 'time' => '24:00'];
        }
        return ['date' => userdate($timestamp, get_string('strftimedayshort', 'langconfig')), 'time' => $time];
    }

    /**
     * Duration as the booking form names it (user-defined slots), otherwise in hours and minutes.
     *
     * @param int $seconds
     * @param object|null $config slot config of the option
     * @return string
     */
    private static function duration_label(int $seconds, ?object $config): string {
        if ((string)($config->slot_type ?? 'fixed') === 'userdefined') {
            $options = slotbooking_form::get_custom_duration_options($config);
            if (isset($options[$seconds])) {
                return (string)$options[$seconds];
            }
        }
        return format_time($seconds);
    }
}
