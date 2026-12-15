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
use mod_booking\table\booking_history_table;

/**
 * The booking history table shows entries whose modifying user is unknown,
 * e.g. entries that were restored from a backup without this value.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\table\booking_history_table::col_usermodified
 */
final class booking_history_table_test extends advanced_testcase {
    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        singleton_service::destroy_instance();
    }

    /**
     * The column shows the name of the user who modified the entry.
     */
    public function test_usermodified_shows_name_of_user(): void {
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Mona', 'lastname' => 'Modifier']);

        $table = new booking_history_table('bookinghistorytable_test');

        $this->assertSame('Mona Modifier', $table->col_usermodified((object)['usermodified' => $user->id]));
        // Values read from the database are strings.
        $this->assertSame('Mona Modifier', $table->col_usermodified((object)['usermodified' => (string)$user->id]));
    }

    /**
     * An entry without a modifying user shows an empty cell: no error and not the current user.
     *
     * @param mixed $usermodified
     *
     * @dataProvider unknown_usermodified_provider
     */
    public function test_usermodified_is_empty_for_unknown_user($usermodified): void {
        $this->setAdminUser();

        $table = new booking_history_table('bookinghistorytable_test');

        $this->assertSame('', $table->col_usermodified((object)['usermodified' => $usermodified]));
    }

    /**
     * An entry whose modifying user does not exist (anymore) shows an empty cell.
     */
    public function test_usermodified_is_empty_for_missing_user(): void {
        global $DB;

        $this->setAdminUser();
        $missinguserid = (int)$DB->get_field_sql('SELECT MAX(id) FROM {user}') + 1000;

        $table = new booking_history_table('bookinghistorytable_test');

        $this->assertSame('', $table->col_usermodified((object)['usermodified' => $missinguserid]));
    }

    /**
     * Values of usermodified that do not identify a user.
     *
     * @return array
     */
    public static function unknown_usermodified_provider(): array {
        return [
            'null (restored from an old backup)' => [null],
            'zero as int' => [0],
            'zero as string' => ['0'],
        ];
    }
}
