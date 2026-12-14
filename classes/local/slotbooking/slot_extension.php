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
use mod_booking\hook\booking_extension_review;
use mod_booking\singleton_service;
use stdClass;

/**
 * Extending a booked user-defined slot: same start, a later end.
 *
 * The possible new ends are the allowed durations that are longer than the booked one, as long as
 * the longer slot fits the opening hours and nobody else has booked the time after it. A running
 * slot can be extended too (see slot_change_policy::extensions()); the change itself goes through
 * slot_update_service like any other self-service update.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class slot_extension {
    /** @var int At most this many new ends are offered. */
    private const MAX_OPTIONS = 60;

    /** @var int up to this many seconds added, every offered duration is listed; beyond only full hours */
    private const FINE_ADDED = 2 * HOURSECS;

    /**
     * Whether the option's slots can be extended at all (user-defined slots only).
     *
     * @param int $optionid
     * @return bool
     */
    public static function supported(int $optionid): bool {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        return (string)($settings->slotconfig->slot_type ?? '') === 'userdefined';
    }

    /**
     * Whether the user may extend this booked slot of the answer.
     *
     * @param int $optionid
     * @param stdClass $answer booking answer record
     * @param int $end end of the booked slot
     * @param int|null $now reference time
     * @return bool
     */
    public static function can_extend(int $optionid, stdClass $answer, int $end, ?int $now = null): bool {
        return self::supported($optionid)
            && slot_change_policy::slot_extendable($end, $now)
            && slot_mover::self_extension_allowed($optionid, $answer);
    }

    /**
     * The new ends the booked slot can be extended to, earliest first.
     *
     * @param int $optionid
     * @param stdClass $answer booking answer record
     * @param int $start start of the booked slot
     * @param int $end end of the booked slot
     * @return array list of ['end' => int, 'duration' => int, 'added' => int]
     */
    public static function get_options(int $optionid, stdClass $answer, int $start, int $end): array {
        if (!self::can_extend($optionid, $answer, $end)) {
            return [];
        }
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $durations = array_keys(slotbooking_form::get_custom_duration_options($settings->slotconfig ?? null));
        sort($durations);

        $options = [];
        foreach ($durations as $duration) {
            $newend = $start + (int)$duration;
            if ($newend <= $end) {
                continue;
            }
            // A longer slot only gets less likely to fit: stop at the first one that does not.
            if (
                !slot_availability::is_within_slot_openings($optionid, $start, $newend)
                || !slot_availability::is_slot_available($optionid, $start, $newend, (int)$answer->userid, [], (int)$answer->id)
            ) {
                break;
            }
            // Fine steps (e.g. quarter hours) only for the first hours, then full hours, so the list
            // still reaches about two days instead of ending after a few hours.
            $added = $newend - $end;
            if ($added > self::FINE_ADDED && $added % HOURSECS !== 0) {
                continue;
            }
            $options[] = ['end' => $newend, 'duration' => (int)$duration, 'added' => $added];
            if (count($options) >= self::MAX_OPTIONS) {
                break;
            }
        }
        return $options;
    }

    /**
     * Data for the template mod_booking/slotbooking/booking_extension.
     *
     * @param int $optionid
     * @param stdClass $answer booking answer record
     * @param int $start start of the booked slot
     * @param int $end end of the booked slot
     * @return array
     */
    public static function export_for_template(int $optionid, stdClass $answer, int $start, int $end): array {
        $options = self::get_options($optionid, $answer, $start, $end);
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $config = $settings->slotconfig ?? null;
        $durations = slotbooking_form::get_custom_duration_options($config);

        $next = slot_availability::next_booked_start($optionid, $end, (int)$answer->id);
        $last = $options ? (int)end($options)['end'] : $end;
        // The bar runs from the start to a bit past the last possible end (or the next booking).
        $limit = $next > 0 ? $next : $last;
        $barend = $limit + max(HOURSECS, (int)(($limit - $start) / 4));
        $percent = static fn(int $time): float => round(max(0, min(1, ($time - $start) / max(1, $barend - $start))) * 100, 2);

        $choices = [];
        foreach ($options as $index => $option) {
            $hook = new booking_extension_review($optionid, (int)$answer->userid, $start, $end, $option['end']);
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
            $choices[] = [
                'value' => $option['end'],
                'first' => $index === 0,
                'step' => self::added_label($option['added']),
                'fullday' => $option['added'] % DAYSECS === 0,
                'endtime' => self::point($option['end'], true)['time'],
                'end' => self::point($option['end'], true),
                'addedpercent' => $percent($option['end']) - $percent($end),
                'rows' => array_merge([[
                    'label' => get_string('slot_extend_duration', 'mod_booking'),
                    'value' => (string)($durations[$option['duration']] ?? format_time($option['duration'])),
                    'total' => false,
                    'warning' => false,
                ]], $hook->get_rows()),
            ];
        }

        $nextpoint = $next > 0 ? self::point($next, true) : null;
        $endpoint = self::point($end, true);
        return [
            'current' => self::point($start, false)['date'] . ', ' . self::point($start, false)['time'] . ' – '
                . $endpoint['time'],
            'start' => self::point($start, false),
            'oldend' => self::point($end, true),
            'hasoptions' => !empty($choices),
            'choices' => $choices,
            'ownpercent' => $percent($end),
            'takenpercent' => $next > 0 ? $percent($next) : 0,
            'taken' => $next > 0,
            'freeuntil' => $nextpoint === null ? ''
                : $nextpoint['time'] . ($nextpoint['date'] === $endpoint['date'] ? '' : ', ' . $nextpoint['date']),
        ];
    }

    /**
     * "+30 min", "+2 h", "+1 day" for the added time.
     *
     * @param int $seconds
     * @return string
     */
    public static function added_label(int $seconds): string {
        if ($seconds === DAYSECS) {
            return get_string('slot_extend_plus_day', 'mod_booking');
        }
        if ($seconds % DAYSECS === 0) {
            return get_string('slot_extend_plus_days', 'mod_booking', $seconds / DAYSECS);
        }
        if ($seconds % HOURSECS === 0) {
            return get_string('slot_extend_plus_hours', 'mod_booking', $seconds / HOURSECS);
        }
        if ($seconds < HOURSECS) {
            return get_string('slot_extend_plus_minutes', 'mod_booking', (int)round($seconds / MINSECS));
        }
        return get_string('slot_extend_plus_hours', 'mod_booking', format_float($seconds / HOURSECS, 1, true, true));
    }

    /**
     * The end as text: the time, with the day when it is not today ("24:00" for midnight).
     *
     * @param int $end
     * @return string
     */
    public static function end_label(int $end): string {
        $point = self::point($end, true);
        $today = userdate(time(), get_string('strftimedayshort', 'langconfig'));
        return $point['date'] === $today ? $point['time'] : $point['date'] . ', ' . $point['time'];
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
}
