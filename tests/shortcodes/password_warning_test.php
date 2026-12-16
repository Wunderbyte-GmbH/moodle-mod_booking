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
 * Tests for the warning about shortcodes that are used without a password.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use advanced_testcase;
use moodle_url;

/**
 * Tests for the warning about shortcodes that are used without a password.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class password_warning_test extends advanced_testcase {
    /** @var string CSS class that marks the warning in the output. */
    private const WARNINGCLASS = 'mod-booking-shortcode-nopassword-warning';

    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        singleton_service::destroy_instance();
    }

    /**
     * An admin gets the warning for a shortcode without password, with the name of the shortcode,
     * an example with the password argument and a link to the setting.
     *
     * @covers \mod_booking\shortcodes_handler::validatecondition
     * @covers \mod_booking\shortcodes_handler::missing_password_warning
     */
    public function test_admin_is_warned_without_password(): void {
        $this->setAdminUser();

        $result = shortcodes_handler::validatecondition('courselist', ['cmid' => 1], true, ['cmid']);

        // The shortcode is still rendered, the warning comes on top of it.
        $this->assertSame(0, $result['error']);
        $this->assertStringContainsString(self::WARNINGCLASS, $result['warning']);
        $this->assertStringContainsString('&#91;courselist&#93;', $result['warning']);
        $this->assertStringContainsString('&#91;courselist password="my$passw0rd"&#93;', $result['warning']);
        $settingurl = new moodle_url('/admin/settings.php', ['section' => 'modsettingbooking'], 'admin-shortcodespassword');
        $this->assertStringContainsString('href="' . $settingurl->out() . '"', $result['warning']);
    }

    /**
     * Users who cannot change the setting get no warning, neither do guests.
     *
     * @covers \mod_booking\shortcodes_handler::missing_password_warning
     */
    public function test_other_users_are_not_warned(): void {
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        $this->setUser($teacher);
        $result = shortcodes_handler::validatecondition('courselist', ['cmid' => 1], true, ['cmid']);
        $this->assertSame(0, $result['error']);
        $this->assertSame('', $result['warning']);

        $this->setGuestUser();
        $this->assertSame('', shortcodes_handler::missing_password_warning('courselist'));

        $this->setUser(null);
        $this->assertSame('', shortcodes_handler::missing_password_warning('courselist'));
    }

    /**
     * Once a shortcode password is set, there is no warning any more: with the matching password the
     * shortcode is rendered, without it the shortcode is rejected as before.
     *
     * @covers \mod_booking\shortcodes_handler::validatecondition
     * @covers \mod_booking\shortcodes_handler::missing_password_warning
     */
    public function test_no_warning_when_password_is_set(): void {
        $this->setAdminUser();
        set_config('shortcodespassword', 'top_secret123', 'booking');

        $result = shortcodes_handler::validatecondition(
            'courselist',
            ['cmid' => 1, 'password' => 'top_secret123'],
            true,
            ['cmid']
        );
        $this->assertSame(0, $result['error']);
        $this->assertSame('', $result['warning']);

        $result = shortcodes_handler::validatecondition('courselist', ['cmid' => 1], true, ['cmid']);
        $this->assertSame(1, $result['error']);
        $this->assertSame('', $result['warning']);
        $this->assertStringContainsString(
            get_string('shortcodesispasswordprotected', 'mod_booking', 'courselist'),
            $result['message']
        );
    }

    /**
     * A shortcode that is not rendered for another reason (shortcodes turned off, missing argument)
     * shows its own message only.
     *
     * @covers \mod_booking\shortcodes_handler::validatecondition
     */
    public function test_no_warning_when_shortcode_is_not_rendered(): void {
        $this->setAdminUser();

        $result = shortcodes_handler::validatecondition('courselist', [], true, ['cmid']);
        $this->assertSame(1, $result['error']);
        $this->assertSame('', $result['warning']);

        set_config('shortcodesoff', 1, 'booking');
        $result = shortcodes_handler::validatecondition('courselist', ['cmid' => 1], true, ['cmid']);
        $this->assertSame(1, $result['error']);
        $this->assertSame('', $result['warning']);
    }

    /**
     * The shortcode itself puts the warning directly above its output, for admins only,
     * and no longer when it is used with the shortcode password.
     *
     * @covers \mod_booking\shortcodes::courselist
     */
    public function test_courselist_output_starts_with_warning(): void {
        global $PAGE;

        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $PAGE->set_url(new moodle_url('/course/view.php', ['id' => $course->id]));
        $PAGE->set_course($course);
        $env = (object)[];
        $next = fn($text) => $text;
        $args = ['cmid' => $booking->cmid];

        $this->setAdminUser();
        $warning = shortcodes_handler::missing_password_warning('courselist');
        $this->assertNotSame('', $warning);
        $output = shortcodes::courselist('courselist', $args, null, $env, $next);
        $this->assertStringStartsWith($warning, $output);
        $this->assertGreaterThan(strlen($warning), strlen($output));
        $this->assertSame(1, substr_count($output, self::WARNINGCLASS));

        // The messages a shortcode shows after its validation get the warning too.
        $output = shortcodes::courselist('courselist', ['cmid' => $booking->cmid + 1000], null, $env, $next);
        $this->assertDebuggingCalled(); // The booking settings report the unknown cmid.
        $this->assertStringStartsWith($warning, $output);
        $this->assertSame($warning . get_string('definecmidforshortcode', 'mod_booking'), $output);

        // Same shortcode, seen by a teacher.
        $this->setUser($teacher);
        $output = shortcodes::courselist('courselist', $args, null, $env, $next);
        $this->assertStringNotContainsString(self::WARNINGCLASS, $output);

        // With a shortcode password the admin sees the plain output again.
        $this->setAdminUser();
        set_config('shortcodespassword', 'top_secret123', 'booking');
        $output = shortcodes::courselist('courselist', $args + ['password' => 'top_secret123'], null, $env, $next);
        $this->assertStringNotContainsString(self::WARNINGCLASS, $output);
    }

    /**
     * Plugins whose shortcodes do not enforce the password yet pass the arguments of the shortcode:
     * with a shortcode password set, the admin is warned when the shortcode does not have it.
     *
     * @covers \mod_booking\shortcodes_handler::missing_password_warning
     */
    public function test_warning_for_shortcodes_that_do_not_enforce_the_password(): void {
        $this->setAdminUser();
        set_config('shortcodespassword', 'top secret', 'booking');

        foreach ([[], ['password' => ''], ['password' => 'wrong']] as $args) {
            $warning = shortcodes_handler::missing_password_warning('allcourseslist', $args);
            $this->assertStringContainsString(self::WARNINGCLASS, $warning);
            $this->assertStringContainsString('&#91;allcourseslist&#93; here without the shortcode password', $warning);
            $this->assertStringContainsString('#admin-shortcodespassword"', $warning);
        }

        // The right password, also with the quotation marks the filter may leave around it.
        $this->assertSame('', shortcodes_handler::missing_password_warning('allcourseslist', ['password' => 'top secret']));
        $this->assertSame('', shortcodes_handler::missing_password_warning('allcourseslist', ['password' => '"top secret"']));

        // Not for other users.
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame('', shortcodes_handler::missing_password_warning('allcourseslist', []));
    }
}
