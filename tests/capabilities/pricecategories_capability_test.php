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
 * Tests for the capability that guards the price categories form.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use context_system;
use mod_booking\form\pricecategories_form;
use mod_booking\tests\capability_testcase;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("$CFG->dirroot/mod/booking/lib.php");

/**
 * Price categories are managed with mod/booking:managepricecategories, not with
 * moodle/site:config: a site manager without site administration rights can save them,
 * everybody without the capability is blocked.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\form\pricecategories_form::check_access_for_dynamic_submission
 */
final class pricecategories_capability_test extends capability_testcase {
    /**
     * The capability is defined on system level for managers.
     */
    public function test_capability_default(): void {
        $this->assert_capability_default('mod/booking:managepricecategories', CONTEXT_SYSTEM, ['manager']);
    }

    /**
     * A user with only mod/booking:managepricecategories (no moodle/site:config) passes the form gate.
     */
    public function test_capability_without_site_config_passes(): void {
        $this->resetAfterTest();
        $system = context_system::instance();
        $this->user_with(['mod/booking:managepricecategories'], $system);
        $this->assertFalse(has_capability('moodle/site:config', $system));

        $this->assert_capability_gate_passed($this->run_form_access_check(pricecategories_form::class, []));
    }

    /**
     * A site manager (default Manager role, no moodle/site:config) passes the form gate.
     */
    public function test_site_manager_passes(): void {
        global $DB;
        $this->resetAfterTest();
        $system = context_system::instance();
        $user = $this->getDataGenerator()->create_user();
        role_assign($DB->get_field('role', 'id', ['shortname' => 'manager']), $user->id, $system->id);
        $this->setUser($user);
        $this->assertFalse(has_capability('moodle/site:config', $system));

        $this->assert_capability_gate_passed($this->run_form_access_check(pricecategories_form::class, []));
    }

    /**
     * A user without the capability is blocked by mod/booking:managepricecategories.
     */
    public function test_without_capability_is_blocked(): void {
        $this->resetAfterTest();
        $this->user_with([], context_system::instance());

        $this->assert_blocked_by_capability(
            $this->run_form_access_check(pricecategories_form::class, []),
            'mod/booking:managepricecategories'
        );
    }
}
