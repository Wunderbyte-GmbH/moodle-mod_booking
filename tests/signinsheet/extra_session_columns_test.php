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
 * Tests for the extra date columns of the sign-in sheet.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\signinsheet\signinsheet_config;
use mod_booking\signinsheet\signinsheet_generator;
use mod_booking\tests\booking_advanced_testcase;
use mod_booking_generator;
use stdClass;

/**
 * The extra columns for dates ("Add extra columns for dates") are labelled with the date and the
 * start time of the session ("Aug. 27th, 3:00 pm" / "27. Aug., 15:00"), no matter how many
 * sessions the option has.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\signinsheet\signinsheet_generator::render_html
 */
final class extra_session_columns_test extends booking_advanced_testcase {
    /**
     * Booking option with five sessions: two on May 2nd, two on August 28th, one on August 29th.
     *
     * @return array keys: bookingoption, settings, sessions (start timestamps in order)
     */
    private function create_option_with_sessions(): array {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);

        $sessions = [
            [strtotime('2 May 2050 10:00'), strtotime('2 May 2050 12:00')],
            [strtotime('2 May 2050 14:00'), strtotime('2 May 2050 16:00')],
            [strtotime('28 August 2050 10:00'), strtotime('28 August 2050 12:00')],
            [strtotime('28 August 2050 14:00'), strtotime('28 August 2050 16:00')],
            [strtotime('29 August 2050 10:00'), strtotime('29 August 2050 12:00')],
        ];
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $record = new stdClass();
        $record->bookingid = $booking->id;
        $record->text = 'Sessions option';
        foreach ($sessions as $i => [$start, $end]) {
            $record->{"optiondateid_$i"} = "0";
            $record->{"daystonotify_$i"} = "0";
            $record->{"coursestarttime_$i"} = $start;
            $record->{"courseendtime_$i"} = $end;
        }
        $option = $plugingenerator->create_option($record);

        $user = $this->getDataGenerator()->create_user(['firstname' => 'Anna', 'lastname' => 'Bianchi']);
        $this->getDataGenerator()->enrol_user($user->id, $course->id);
        $plugingenerator->create_answer(['optionid' => $option->id, 'userid' => $user->id]);

        singleton_service::destroy_instance();
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        return [
            'bookingoption' => singleton_service::get_instance_of_booking_option($settings->cmid, $option->id),
            'settings' => $settings,
            'sessions' => array_column($sessions, 0),
        ];
    }

    /**
     * Renders the sheet in HTML template mode with the given "extra columns for dates" value.
     *
     * @param booking_option $bookingoption
     * @param int $extrasessioncols 0 = all sessions, -1 = none, otherwise the id of one session
     * @param string $template the HTML template (setting signinsheethtml), '' for the default template
     * @return string
     */
    private function render(booking_option $bookingoption, int $extrasessioncols, string $template = ''): string {
        set_config('signinsheetmode', 'htmltemplate', 'booking');
        set_config('signinsheethtml', $template, 'booking');
        $pdfoptions = signinsheet_config::pdfoptions_from_config(['signinextrasessioncols' => $extrasessioncols]);
        $pdfoptions->saveasformat = 'pdf';
        return (new signinsheet_generator($pdfoptions, $bookingoption))->render_html();
    }

    /**
     * Labels of the extra column header cells, in order - only cells whose text is centered count.
     *
     * @param string $html
     * @return string[]
     */
    private function column_headers(string $html): array {
        preg_match_all(
            '/<th class="vertical-text" style="text-align: center; vertical-align: middle;">(.*?)<\/th>/',
            $html,
            $matches
        );
        return $matches[1];
    }

    /**
     * All sessions (English): every column carries the abbreviated month with a dot, the ordinal
     * day and the time in lowercase am/pm - also the only session of its day (August 29th).
     * The month "May" is not abbreviated and therefore gets no dot.
     */
    public function test_columns_for_all_sessions_show_date_and_time(): void {
        $env = $this->create_option_with_sessions();

        $html = $this->render($env['bookingoption'], 0);

        $this->assertSame(
            ['May 2nd, 10:00 am', 'May 2nd, 2:00 pm', 'Aug. 28th, 10:00 am', 'Aug. 28th, 2:00 pm', 'Aug. 29th, 10:00 am'],
            $this->column_headers($html)
        );
        // Every user row got one empty cell per column (five, after the empty cell of the template).
        $this->assertMatchesRegularExpression('/Bianchi, Anna.*?(<td><\/td>\s*){6}<\/tr>/s', $html);
    }

    /**
     * A single selected session: date and time, whether its day has another session or not.
     */
    public function test_column_for_one_session_shows_date_and_time(): void {
        $env = $this->create_option_with_sessions();
        [$may1, $may2, $aug1, $aug2, $aug3] = $env['sessions'];
        $sessionids = [];
        foreach ($env['settings']->sessions as $id => $session) {
            $sessionids[(int) $session->coursestarttime] = (int) $id;
        }

        $this->assertSame(['Aug. 28th, 2:00 pm'], $this->column_headers($this->render($env['bookingoption'], $sessionids[$aug2])));
        $this->assertSame(
            ['Aug. 29th, 10:00 am'],
            $this->column_headers($this->render($env['bookingoption'], $sessionids[$aug3]))
        );
        $this->assertSame(['May 2nd, 10:00 am'], $this->column_headers($this->render($env['bookingoption'], $sessionids[$may1])));

        // No extra columns at all.
        $this->assertSame([], $this->column_headers($this->render($env['bookingoption'], -1)));
    }

    /**
     * A booking option with one single session: its only column shows date and time, like the
     * columns of an option with several sessions.
     */
    public function test_column_of_option_with_one_session_shows_date_and_time(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option((object) [
            'bookingid' => $booking->id,
            'text' => 'One session option',
            'optiondateid_0' => "0",
            'daystonotify_0' => "0",
            'coursestarttime_0' => strtotime('12 January 2050 09:00'),
            'courseendtime_0' => strtotime('12 January 2050 11:00'),
        ]);
        singleton_service::destroy_instance();
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $bookingoption = singleton_service::get_instance_of_booking_option($settings->cmid, $option->id);

        // All sessions, and the one session chosen explicitly.
        $this->assertSame(['Jan. 12th, 9:00 am'], $this->column_headers($this->render($bookingoption, 0)));
        $sessionid = (int) array_key_first($settings->sessions);
        $this->assertSame(['Jan. 12th, 9:00 am'], $this->column_headers($this->render($bookingoption, $sessionid)));
    }

    /**
     * The extra columns belong to the table with the class "signaturetable": header cells and the
     * empty cells in the rows of the participants are added together or not at all.
     *
     * @param string $tableattributes attributes of the table of participants in the template
     * @param bool $expectcolumns whether the table gets the columns for the dates
     *
     * @dataProvider signaturetable_class_provider
     */
    public function test_columns_depend_on_signaturetable_class(string $tableattributes, bool $expectcolumns): void {
        $env = $this->create_option_with_sessions();
        $template = '<h1>[[tablename]]</h1><table' . $tableattributes . '><tr><th>Name</th><th>Signature</th></tr>'
            . '[[users]]<tr><td>[[fullname]]</td><td></td></tr>[[/users]]</table>';

        $html = $this->render($env['bookingoption'], 0, $template);

        if ($expectcolumns) {
            // Five header cells and five empty cells per participant.
            $this->assertCount(5, $this->column_headers($html));
            $this->assertStringContainsString(
                '<tr><td>Bianchi, Anna</td><td></td>' . str_repeat('<td></td>', 5) . '</tr>',
                $html
            );
        } else {
            // The table is printed as the template defines it.
            $this->assertSame([], $this->column_headers($html));
            $this->assertStringContainsString('<tr><th>Name</th><th>Signature</th></tr>', $html);
            $this->assertStringContainsString('<tr><td>Bianchi, Anna</td><td></td></tr>', $html);
        }
    }

    /**
     * Attributes of the table of participants and whether they make it the signature table.
     *
     * @return array
     */
    public static function signaturetable_class_provider(): array {
        return [
            'no class at all' => [' border="1"', false],
            'other class' => [' class="participants"', false],
            'only the class' => [' class="signaturetable"', true],
            'class among other attributes' => [' border="1" class="signaturetable" width="100%"', true],
            'first of several classes' => [' class="signaturetable table-bordered"', true],
            'last of several classes' => [' class="table signaturetable"', true],
            'between other classes' => [" class=\"table\tsignaturetable  wide\"", true],
            'single quotes' => [" class='table signaturetable'", true],
            'spaces around the equals sign' => [' class = "signaturetable"', true],
            'uppercase tag and attribute' => [' CLASS="signaturetable"', true],
            'part of a longer class name (suffix)' => [' class="signaturetable-wide"', false],
            'part of a longer class name (prefix)' => [' class="my_signaturetable"', false],
            'part of a longer class name (letters)' => [' class="nosignaturetables"', false],
            'part of a longer class name among classes' => [' class="table signaturetable2 wide"', false],
            'empty class' => [' class=""', false],
            'literal dots as class' => [' class="..."', false],
            'other attribute with the word' => [' data-class="signaturetable"', false],
            'word in another attribute only' => [' class="participants" title="signaturetable"', false],
        ];
    }

    /**
     * A signature table without a header row in front of [[users]] gets no columns at all: the row
     * template of the participants is not a header row, and neither is a row of a following table.
     */
    public function test_no_columns_without_header_row(): void {
        $env = $this->create_option_with_sessions();
        $template = '<table class="signaturetable">[[users]]<tr><td>[[fullname]]</td><td></td></tr>[[/users]]</table>'
            . '<table><tr><td>Notes</td></tr></table>';

        $html = $this->render($env['bookingoption'], 0, $template);

        $this->assertSame(
            '<table class="signaturetable"><tr><td>Bianchi, Anna</td><td></td></tr></table>'
            . '<table><tr><td>Notes</td></tr></table>',
            $html
        );
    }

    /**
     * Only the signature table gets the columns: a layout table in front of it and a table after
     * it stay untouched, and the header row may sit in a thead.
     */
    public function test_columns_only_in_signaturetable(): void {
        $env = $this->create_option_with_sessions();
        $template = '<table><tr><td>[[tablename]]</td></tr></table>'
            . '<table class="signaturetable"><thead><tr><th>Name</th></tr></thead><tbody>'
            . '[[users]]<tr><td>[[fullname]]</td></tr>[[/users]]</tbody></table>'
            . '<table><tr><td>Notes</td></tr></table>';

        $html = $this->render($env['bookingoption'], 0, $template);

        $this->assertCount(5, $this->column_headers($html));
        $this->assertStringContainsString('<table><tr><td>Booking 1: Sessions option</td></tr></table>', $html);
        $this->assertMatchesRegularExpression(
            '/<thead><tr><th>Name<\/th>(<th class="vertical-text"[^>]*>[^<]+<\/th>){5}<\/tr>/',
            $html
        );
        $this->assertStringContainsString('<tr><td>Bianchi, Anna</td>' . str_repeat('<td></td>', 5) . '</tr>', $html);
        $this->assertStringContainsString('<table><tr><td>Notes</td></tr></table>', $html);
    }

    /**
     * The German pattern: "27. Aug., 15:00" (the plugin ships the string, the abbreviated month
     * comes with its dot from the date formatting of the language). The pattern without time
     * (signinsheetcolumndate) is gone, so no language can show a column without the time.
     */
    public function test_german_label_patterns(): void {
        global $CFG;

        // The German strings are read from the plugin itself: the test site has no German language
        // pack, so the string manager would fall back to English for 'de'.
        $string = [];
        include($CFG->dirroot . '/mod/booking/lang/de/booking.php');
        $a = ['{$a->day}' => 27, '{$a->dayordinal}' => '27th', '{$a->month}' => 'August', '{$a->monthabbr}' => 'Aug.'];
        $this->assertArrayNotHasKey('signinsheetcolumndate', $string);
        $this->assertSame('27. Aug., 15:00', strtr($string['signinsheetcolumndatetime'], $a + ['{$a->time}' => '15:00']));

        // The English pattern, for comparison.
        $a = (object) ['day' => 27, 'dayordinal' => '27th', 'month' => 'August', 'monthabbr' => 'Aug.', 'time' => '3:00 pm'];
        $this->assertFalse(get_string_manager()->string_exists('signinsheetcolumndate', 'mod_booking'));
        $this->assertSame('Aug. 27th, 3:00 pm', get_string('signinsheetcolumndatetime', 'mod_booking', $a));
    }
}
