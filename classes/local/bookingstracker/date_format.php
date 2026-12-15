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

namespace mod_booking\local\bookingstracker;

/**
 * The one place that decides how the Bookings tracker displays dates and times.
 *
 * All date columns of the tracker stand next to many other columns, so they use a compact format
 * with the abbreviated name of the month, in the language and the timezone of the user
 * (e.g. "1 Dec 2026, 05:00" in English and "1. Dez. 2026, 05:00" in German).
 * A numeric format would be shorter, but "01/12/2026" is the 1st of December for some readers
 * and the 12th of January for others. A name of a month cannot be misread.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Bernhard Fischer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class date_format {
    /**
     * Fixed format of all time columns in the table downloads, e.g. "2026-08-03 10:29".
     * It does not depend on the language, so the values can be sorted and read by other programs.
     */
    public const DOWNLOAD = '%Y-%m-%d %H:%M';

    /**
     * Date and time for a cell of the tracker, e.g. "1 Dec 2026, 05:00". Empty without a timestamp.
     *
     * @param int $timestamp
     * @return string
     */
    public static function datetime(int $timestamp): string {
        return self::format($timestamp, self::datetime_format());
    }

    /**
     * Date without time for a cell of the tracker, e.g. "1 Dec 2026". For values that
     * are a day and not a moment (date fields of the user profile). Empty without a timestamp.
     *
     * @param int $timestamp
     * @return string
     */
    public static function date(int $timestamp): string {
        return self::format($timestamp, self::date_only_format());
    }

    /**
     * Date and time for a cell of a download, e.g. "2026-12-03 14:30". Empty without a timestamp.
     *
     * @param int $timestamp
     * @return string
     */
    public static function download(int $timestamp): string {
        // Without $fixday, as userdate() would strip the leading zero of the day ("2026-12-3"),
        // and the values would no longer sort as text.
        return self::format($timestamp, self::DOWNLOAD, false);
    }

    /**
     * The format of date and time in the current language: the date with the abbreviated month
     * and the time in 24 hours, e.g. "%d %b %Y, %H:%M".
     *
     * It is put together from two strings of the language pack. Moodle has a single string for it
     * ("strftimedatemonthtimeshort24"), but only since Moodle 5.3, and the plugin supports Moodle 4.5.
     *
     * @return string format for userdate()
     */
    public static function datetime_format(): string {
        return self::date_only_format() . ', ' . get_string('strftimetime24', 'langconfig');
    }

    /**
     * The format of a date without time in the current language, e.g. "%d %b %Y". It is the date
     * part of {@see self::datetime_format()}, so both look the same ("1 Dec 2026, 05:00" and "1 Dec 2026").
     *
     * @return string format for userdate()
     */
    public static function date_only_format(): string {
        return get_string('strftimedatemonthabbr', 'langconfig');
    }

    /**
     * Formats a timestamp in the timezone of the user.
     *
     * Not date(): it uses the timezone of the server instead of the timezone of the user.
     *
     * @param int $timestamp
     * @param string $format format for userdate()
     * @param bool $fixday true: the day has no leading zero ("1 Dec 2026"), as usual in Moodle
     * @return string
     */
    private static function format(int $timestamp, string $format, bool $fixday = true): string {
        if (empty($timestamp)) {
            return '';
        }
        return userdate($timestamp, $format, 99, $fixday);
    }
}
