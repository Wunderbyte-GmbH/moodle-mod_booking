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

namespace mod_booking;

use advanced_testcase;
use mod_booking\local\certificateclass;

/**
 * The booking option of a certificate issue is read from JSON that other plugins write too.
 *
 * @package    mod_booking
 * @category   test
 * @covers     \mod_booking\local\certificateclass::sql_issue_optionid
 * @covers     \mod_booking\local\certificateclass::get_certificates_for_user_option
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class certificate_issue_optionid_sql_test extends advanced_testcase {
    /**
     * Inserts a certificate issue with the given raw content of the data column.
     *
     * @param int $userid
     * @param string $data raw content of the data column, not necessarily JSON
     * @return int id of the issue
     */
    private function insert_issue(int $userid, string $data): int {
        global $DB;
        static $code = 0;

        return (int)$DB->insert_record('tool_certificate_issues', (object)[
            'userid' => $userid,
            'templateid' => 1,
            'code' => 'OPTIONIDSQL' . (++$code),
            'emailed' => 0,
            'timecreated' => time(),
            'expires' => 0,
            'data' => $data,
            'component' => 'tool_certificate',
            'courseid' => 0,
            'archived' => 0,
        ]);
    }

    /**
     * Issues whose data cannot be read belong to no booking option and do not break the query.
     *
     * On MySQL 8 a single row with invalid JSON made JSON_EXTRACT abort the whole statement
     * ("Invalid JSON text in argument 1 to function json_extract"). MariaDB returns NULL for such
     * a row by itself, so there this test passes with and without the JSON_VALID check.
     */
    public function test_unreadable_issue_data_matches_no_option(): void {
        global $DB;

        if (!class_exists('tool_certificate\certificate')) {
            $this->markTestSkipped('tool_certificate is not installed.');
        }
        if ($DB->get_dbfamily() !== 'mysql') {
            $this->markTestSkipped('Postgres cannot test text for valid JSON before version 16.');
        }
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $userid = (int)$user->id;

        $asnumber = $this->insert_issue($userid, '{"bookingoptionid":18,"userfullname":"A B"}');
        $asstring = $this->insert_issue($userid, '{"bookingoptionid":"18"}');
        $otheroption = $this->insert_issue($userid, '{"bookingoptionid":19}');
        $otherplugin = $this->insert_issue($userid, '{"userfullname":"A B"}');
        // The unescaped quotes are what the reported error was about.
        $invalid = $this->insert_issue($userid, '{"bookingoptionid":18,"coursefullname":"Course "Yoga" basics"}');
        $nojson = $this->insert_issue($userid, 'bookingoptionid 18');
        $empty = $this->insert_issue($userid, '');

        $optionidsql = certificateclass::sql_issue_optionid('tci.data');
        $optionids = $DB->get_records_sql_menu(
            "SELECT tci.id, {$optionidsql} AS optionid
               FROM {tool_certificate_issues} tci
              WHERE tci.userid = :userid",
            ['userid' => $userid]
        );

        $this->assertEquals(18, $optionids[$asnumber]);
        $this->assertEquals(18, $optionids[$asstring]);
        $this->assertEquals(19, $optionids[$otheroption]);
        $this->assertNull($optionids[$otherplugin]);
        $this->assertNull($optionids[$invalid]);
        $this->assertNull($optionids[$nojson]);
        $this->assertNull($optionids[$empty]);

        // The list of a user's certificates of an option is built with the same expression.
        $certificates = certificateclass::get_certificates_for_user_option($userid, 18);
        $this->assertEqualsCanonicalizing([$asnumber, $asstring], array_map(fn($c) => (int)$c->id, $certificates));
    }
}
