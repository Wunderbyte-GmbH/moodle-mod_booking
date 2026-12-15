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

namespace mod_booking\local;

use stdClass;

/**
 * Persistent store for data a user entered before booking (form values, slot selection, ...).
 *
 * Until a booking is made, such data only lives in a cache. Once an option is reserved in the shopping cart, the
 * data is kept here as well: the reservation can expire while the payment is still open, and the payment can be
 * confirmed after the reservation is gone. The booking written then takes its data from this store.
 *
 * Data is written only for reservations, removed as soon as the user is booked and removed by a scheduled task
 * after {@see self::LIFETIME}. Each area (e.g. customform, slotbooking) keeps one entry per user and option.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pending_prebooking_data {
    /** @var string table of the store */
    private const TABLE = 'booking_pending_data';

    /** @var int seconds an entry is kept (covers the lifetime of open payment sessions) */
    public const LIFETIME = 48 * HOURSECS;

    /**
     * Keep the data of an area for a user and option. An existing entry is replaced.
     *
     * @param int $userid
     * @param int $optionid
     * @param string $area
     * @param mixed $data data that can be encoded as json
     * @return void
     */
    public static function save(int $userid, int $optionid, string $area, $data): void {
        global $DB;

        if (empty($userid) || empty($optionid) || empty($data)) {
            return;
        }

        $now = time();
        $json = json_encode($data);
        $existing = $DB->get_record(self::TABLE, ['userid' => $userid, 'optionid' => $optionid, 'area' => $area], 'id');
        if ($existing) {
            $DB->update_record(self::TABLE, (object) [
                'id' => $existing->id,
                'json' => $json,
                'timecreated' => $now,
            ]);
            return;
        }
        $DB->insert_record(self::TABLE, (object) [
            'userid' => $userid,
            'optionid' => $optionid,
            'area' => $area,
            'json' => $json,
            'timecreated' => $now,
        ]);
    }

    /**
     * The kept data of an area for a user and option, as object. False if there is none or it is expired.
     *
     * @param int $userid
     * @param int $optionid
     * @param string $area
     * @return stdClass|false
     */
    public static function get(int $userid, int $optionid, string $area) {
        global $DB;

        if (empty($userid) || empty($optionid)) {
            return false;
        }

        $record = $DB->get_record_select(
            self::TABLE,
            'userid = :userid AND optionid = :optionid AND area = :area AND timecreated > :expired',
            [
                'userid' => $userid,
                'optionid' => $optionid,
                'area' => $area,
                'expired' => time() - self::LIFETIME,
            ],
            'id, json'
        );
        if (!$record) {
            return false;
        }
        $data = json_decode((string) $record->json);
        return is_object($data) ? $data : false;
    }

    /**
     * Remove the kept data of an area for a user and option.
     *
     * @param int $userid
     * @param int $optionid
     * @param string $area
     * @return void
     */
    public static function delete(int $userid, int $optionid, string $area): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['userid' => $userid, 'optionid' => $optionid, 'area' => $area]);
    }

    /**
     * Remove all entries older than the lifetime.
     *
     * @return int number of removed entries
     */
    public static function delete_expired(): int {
        global $DB;
        $params = ['expired' => time() - self::LIFETIME];
        $count = $DB->count_records_select(self::TABLE, 'timecreated <= :expired', $params);
        if ($count) {
            $DB->delete_records_select(self::TABLE, 'timecreated <= :expired', $params);
        }
        return $count;
    }
}
