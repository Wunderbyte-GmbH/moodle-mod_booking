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
 * Tests of the cashier column of the Bookings tracker.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use advanced_testcase;
use context_system;
use core_plugin_manager;
use mod_booking\booking_answers\booking_answers;
use mod_booking\local\bookingstracker\cashier_column;
use mod_booking\output\booked_users;
use mod_booking\table\manageusers_table;
use mod_booking_generator;
use moodle_url;

/**
 * The Bookings tracker (report2.php) shows a shopping cart icon next to the last name,
 * which opens the cashier's desk of local_shopping_cart for the user of the row.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\local\bookingstracker\cashier_column
 * @covers \mod_booking\table\manageusers_table::col_action_cashier
 * @covers \mod_booking\output\booked_users
 */
final class cashier_column_test extends advanced_testcase {
    /**
     * The column needs local_shopping_cart.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        if (empty(core_plugin_manager::instance()->get_plugin_info('local_shopping_cart'))) {
            $this->markTestSkipped('local_shopping_cart is not installed.');
        }
        singleton_service::destroy_instance();
    }

    /**
     * Mandatory clean-up after each test.
     */
    protected function tearDown(): void {
        parent::tearDown();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * The column is inserted right after the last name, with the icon as header.
     */
    public function test_column_follows_the_last_name(): void {
        $columns = cashier_column::add_to_columns([
            'firstname' => 'First name',
            'lastname' => 'Last name',
            'email' => 'Email',
        ]);

        $this->assertSame(['firstname', 'lastname', cashier_column::COLUMN, 'email'], array_keys($columns));
        $this->assertStringContainsString('fa-shopping-cart', $columns[cashier_column::COLUMN]);
        // The other headers are untouched.
        $this->assertSame('Last name', $columns['lastname']);

        // Adding it twice does not double it.
        $this->assertSame($columns, cashier_column::add_to_columns($columns));
    }

    /**
     * Tables without a last name (e.g. the tables that list booking options) stay as they are.
     */
    public function test_no_column_without_last_name(): void {
        $columns = ['text' => 'Booking option', 'answerscount' => 'Bookings'];
        $this->assertSame($columns, cashier_column::add_to_columns($columns));
    }

    /**
     * Only cashiers get the column, as cashier.php requires the capability.
     */
    public function test_only_available_for_cashiers(): void {
        $this->setAdminUser();
        $this->assertTrue(cashier_column::is_available());

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertFalse(cashier_column::is_available());

        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/shopping_cart:cashier', CAP_ALLOW, $roleid, context_system::instance());
        role_assign($roleid, $user->id, context_system::instance());
        $this->assertTrue(cashier_column::is_available());
    }

    /**
     * The cell is the icon, linked to the cashier's desk with the user of the row.
     */
    public function test_cell_links_to_the_cashiers_desk(): void {
        $this->setAdminUser();
        $table = new manageusers_table('cashiercolumndisplay');
        $cell = $table->col_action_cashier((object)['userid' => 42]);
        $url = (new moodle_url('/local/shopping_cart/cashier.php', ['userid' => 42]))->out();

        $this->assertStringContainsString('href="' . $url . '"', $cell);
        $this->assertStringContainsString('fa-shopping-cart', $cell);
        $this->assertStringContainsString('target="_blank"', $cell);
        $this->assertStringContainsString('rel="noopener noreferrer"', $cell);
        // The icon has a name for screen readers.
        $this->assertStringContainsString('aria-label="' . get_string('cashier', 'local_shopping_cart') . '"', $cell);

        // A row without a user has nothing to link.
        $this->assertSame('', $table->col_action_cashier((object)[]));
    }

    /**
     * A cached table that is reloaded by a user who is no cashier shows empty cells, and so does a download.
     */
    public function test_cell_is_empty_for_others_and_in_downloads(): void {
        $this->setAdminUser();
        $table = new manageusers_table('cashiercolumndownload');
        // Mark the table as downloading without starting an export.
        $table->download = 'csv';
        $this->assertSame('', $table->col_action_cashier((object)['userid' => 42]));

        $this->setUser($this->getDataGenerator()->create_user());
        $table = new manageusers_table('cashiercolumnnocashier');
        $this->assertSame('', $table->col_action_cashier((object)['userid' => 42]));
    }

    /**
     * The tables of the tracker get the column when it is requested, the download never does.
     */
    public function test_tracker_table_has_the_column_but_not_the_download(): void {
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        singleton_service::destroy_instance();

        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $plugingenerator->create_option((object)[
            'bookingid' => $booking->id,
            'text' => 'Test option',
            'courseid' => $course->id,
            'maxanswers' => 5,
        ]);
        $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
        $boption = singleton_service::get_instance_of_booking_option($settings->cmid, $settings->id);
        $boption->user_submit_response($student, 0, 0, 0, MOD_BOOKING_VERIFIED);

        $url = (new moodle_url('/local/shopping_cart/cashier.php', ['userid' => $student->id]))->out();

        // Requested, as report2.php does: the table of the booked users links to the cashier's desk.
        $with = new booked_users('option', $option->id, true, cashiercolumn: true);
        $this->assertStringContainsString($url, $with->bookedusers);
        // Header and cell show the icon as HTML, it is not escaped. The column is not sortable.
        $this->assertSame(2, substr_count($with->bookedusers, '<i class="fa fa-shopping-cart"'));
        $this->assertStringNotContainsString('&lt;i class="fa fa-shopping-cart"', $with->bookedusers);

        // Not requested (report.php, subscribeusers.php, shortcodes): no column.
        $without = new booked_users('option', $option->id, true);
        $this->assertNotEmpty($without->bookedusers);
        $this->assertStringNotContainsString('cashier.php', $without->bookedusers);

        // A user who is no cashier does not get it, even when it is requested.
        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($manager->id, $course->id, 'editingteacher');
        $this->setUser($manager);
        $nocashier = new booked_users('option', $option->id, true, cashiercolumn: true);
        $this->assertNotEmpty($nocashier->bookedusers);
        $this->assertStringNotContainsString('cashier.php', $nocashier->bookedusers);

        // The download takes its columns from the scope, which does not know the column.
        $this->setAdminUser();
        $class = (new booking_answers())->return_class_for_scope('option');
        $downloadcolumns = $class->return_cols_for_download(MOD_BOOKING_STATUSPARAM_BOOKED, $option->id);
        $this->assertArrayHasKey('lastname', $downloadcolumns);
        $this->assertArrayNotHasKey(cashier_column::COLUMN, $downloadcolumns);
    }
}
