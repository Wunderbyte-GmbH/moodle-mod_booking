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

namespace mod_booking\subbookings;

use mod_booking\singleton_service;
use stdClass;

defined('MOODLE_INTERNAL') || die();

// For the status constants (MOD_BOOKING_STATUSPARAM_...).
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * The persons booked with the additional person subbookings of a booking option.
 *
 * Used for the places of a booking answer and for the column "Additional persons"
 * in the lists of the booked users (and their downloads).
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class additional_persons {
    /** @var string type of the additional person subbooking */
    private const TYPE = 'subbooking_additionalperson';

    /** @var array persons of all users of an option, loaded once per request: [optionid => [userid => [person]]] */
    private static array $personsperoption = [];

    /**
     * Checks if the booking option has at least one additional person subbooking.
     *
     * @param int $optionid
     * @return bool
     */
    public static function option_has_additional_persons(int $optionid): bool {
        if (empty($optionid)) {
            return false;
        }
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        foreach ($settings->subbookings ?? [] as $subbooking) {
            if (($subbooking->type ?? '') === self::TYPE) {
                return true;
            }
        }
        return false;
    }

    /**
     * The answers of the additional person subbookings of the option which are booked, on the
     * waiting list or reserved (in the shopping cart).
     *
     * Only one answer per user and subbooking counts (the newest one). An option can have more than one
     * additional person subbooking (e.g. "children 0-3" and "children 4-12"). But a subbooking with a price
     * used to get two answer rows for the same booking (one from the shopping cart, one booked directly by
     * the bookit webservice), which must not count twice.
     *
     * Not cached: the places are set from these answers right after they changed.
     *
     * @param int $optionid
     * @param int $userid 0 for the answers of all users
     * @return stdClass[] records with id, sboptionid, userid and json, ordered by id
     */
    public static function get_active_answers(int $optionid, int $userid = 0): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal(
            [
                MOD_BOOKING_STATUSPARAM_BOOKED,
                MOD_BOOKING_STATUSPARAM_WAITINGLIST,
                MOD_BOOKING_STATUSPARAM_RESERVED,
            ],
            SQL_PARAMS_NAMED,
            'sbstatus'
        );
        $params['optionid'] = $optionid;
        $params['type'] = self::TYPE;

        $whereuser = '';
        if (!empty($userid)) {
            $whereuser = 'AND sba.userid = :userid';
            $params['userid'] = $userid;
        }

        $sql = "SELECT sba.id, sba.sboptionid, sba.userid, sba.json
                  FROM {booking_subbooking_answers} sba
                  JOIN {booking_subbooking_options} sbo ON sbo.id = sba.sboptionid
                 WHERE sba.optionid = :optionid
                   AND sbo.type = :type
                   AND sba.status $insql
                   $whereuser
              ORDER BY sba.id ASC";

        // Ordered by id, the newest answer of a user and subbooking overwrites older ones.
        $answers = [];
        foreach ($DB->get_records_sql($sql, $params) as $record) {
            $answers[$record->userid . '_' . $record->sboptionid] = $record;
        }
        return array_values($answers);
    }

    /**
     * Number of persons of the given answers.
     *
     * @param stdClass[] $answers from get_active_answers()
     * @return int
     */
    public static function count_persons(array $answers): int {
        $persons = 0;
        foreach ($answers as $answer) {
            $data = json_decode($answer->json ?? '');
            $persons += (int)($data->subbooking_addpersons ?? 0);
        }
        return $persons;
    }

    /**
     * The persons a user has booked with the additional person subbookings of the option.
     *
     * The persons of all users of the option are loaded with one query (once per request),
     * as this is called for every row of the lists of booked users.
     *
     * @param int $optionid
     * @param int $userid
     * @return stdClass[] persons with firstname, lastname and age (strings, can be empty)
     */
    public static function get_persons(int $optionid, int $userid): array {
        if (!isset(self::$personsperoption[$optionid])) {
            $personsperuser = [];
            foreach (self::get_active_answers($optionid) as $answer) {
                $data = json_decode($answer->json ?? '');
                $number = (int)($data->subbooking_addpersons ?? 0);
                for ($i = 1; $i <= $number; $i++) {
                    $personsperuser[$answer->userid][] = (object)[
                        'firstname' => trim((string)($data->{'person_firstname_' . $i} ?? '')),
                        'lastname' => trim((string)($data->{'person_lastname_' . $i} ?? '')),
                        'age' => trim((string)($data->{'person_age_' . $i} ?? '')),
                    ];
                }
            }
            self::$personsperoption[$optionid] = $personsperuser;
        }
        return self::$personsperoption[$optionid][$userid] ?? [];
    }

    /**
     * The persons of a user for a table cell: "Firstname Lastname, age" for each person,
     * one per line (html) or separated by semicolons (download).
     *
     * A person without name (answers saved before the names were saved) is shown as "Person n° 1".
     *
     * @param int $optionid
     * @param int $userid
     * @param bool $download true for the download of the table (plain text)
     * @return string
     */
    public static function render(int $optionid, int $userid, bool $download = false): string {
        $lines = [];
        foreach (self::get_persons($optionid, $userid) as $index => $person) {
            $line = trim($person->firstname . ' ' . $person->lastname);
            if ($line === '') {
                $line = get_string('personnr', 'mod_booking', $index + 1);
            }
            if ($person->age !== '') {
                $line .= ', ' . $person->age;
            }
            $lines[] = $line;
        }

        if ($download) {
            return implode('; ', $lines);
        }
        return implode('<br>', array_map('s', $lines));
    }

    /**
     * Forgets the persons loaded for the table cells (for unit tests).
     *
     * @return void
     */
    public static function reset_cache(): void {
        self::$personsperoption = [];
    }
}
