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

use mod_booking\bo_availability\bo_info;
use mod_booking\bo_availability\conditions\optionpurchasable;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Tests for the condition optionpurchasable and the hook option_purchasable.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(optionpurchasable::class)]
#[CoversClass(hook\option_purchasable::class)]
final class condition_optionpurchasable_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Student. */
    private \stdClass $student;

    /** @var booking_option_settings Settings of the test option. */
    private booking_option_settings $settings;

    /** @var string|null Reason the test callback blocks with ('' = general text), null = no block. */
    private ?string $block = null;

    /** @var hook\option_purchasable|null Last hook the test callback saw. */
    private ?hook\option_purchasable $lasthook = null;

    /**
     * Creates a booking option and loads the test callback.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->block = null;
        $this->lasthook = null;
        $this->redirectHook(hook\option_purchasable::class, function (hook\option_purchasable $hook): void {
            $this->lasthook = $hook;
            if ($this->block !== null) {
                $hook->set_not_purchasable($this->block);
            }
        });

        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $this->course->id]);
        /** @var \mod_booking_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $generator->create_option((object)[
            'bookingid' => $booking->id,
            'text' => 'Yoga',
            'courseid' => 0,
            'maxanswers' => 5,
        ]);
        $this->settings = singleton_service::get_instance_of_booking_option_settings($option->id);
    }

    /**
     * Without a block the condition is met and the hook gets option, module context and user.
     */
    public function test_not_blocked(): void {
        $this->setUser($this->student);
        [$id] = (new bo_info($this->settings))->is_available($this->settings->id, $this->student->id, true);

        $this->assertNotEquals(MOD_BOOKING_BO_COND_OPTIONPURCHASABLE, $id);
        $hook = $this->lasthook;
        $this->assertSame((int)$this->settings->id, $hook->optionid);
        $this->assertSame(\context_module::instance($this->settings->cmid)->id, $hook->context->id);
        $this->assertSame((int)$this->student->id, $hook->userid);
    }

    /**
     * A block without reason shows the general text.
     */
    public function test_blocked_with_general_text(): void {
        $this->block = '';
        $this->setUser($this->student);

        [$id, $isavailable, $description] = (new bo_info($this->settings))
            ->is_available($this->settings->id, $this->student->id, true);

        $this->assertEquals(MOD_BOOKING_BO_COND_OPTIONPURCHASABLE, $id);
        $this->assertFalse($isavailable);
        $this->assertSame(get_string('bocondoptionpurchasablenotavailable', 'mod_booking'), $description);
    }

    /**
     * A block with a reason shows the reason.
     */
    public function test_blocked_with_reason(): void {
        $this->block = 'Seller is suspended';
        $this->setUser($this->student);

        [$id, , $description] = (new bo_info($this->settings))->is_available($this->settings->id, $this->student->id, true);

        $this->assertEquals(MOD_BOOKING_BO_COND_OPTIONPURCHASABLE, $id);
        $this->assertSame('Seller is suspended', $description);
    }

    /**
     * Teachers who may book for others cannot override the block (unlike weak alerts).
     */
    public function test_teacher_cannot_override(): void {
        $this->block = '';
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);

        [$id] = (new bo_info($this->settings))->is_available($this->settings->id, $this->student->id, true);

        $this->assertEquals(MOD_BOOKING_BO_COND_OPTIONPURCHASABLE, $id);
    }

    /**
     * The block is hard for students, but not for users who may override conditions.
     */
    public function test_hard_block_except_override(): void {
        $condition = new optionpurchasable();
        $this->setUser($this->student);
        $this->assertTrue($condition->hard_block($this->settings, $this->student->id));
        $this->setAdminUser();
        $this->assertFalse($condition->hard_block($this->settings, 2));
    }

    /**
     * The first reason is kept when several callbacks block.
     */
    public function test_first_reason_wins(): void {
        $hook = new hook\option_purchasable(1, \context_system::instance(), 0);
        $this->assertTrue($hook->is_purchasable());
        $hook->set_not_purchasable('first');
        $hook->set_not_purchasable('second');
        $this->assertFalse($hook->is_purchasable());
        $this->assertSame('first', $hook->get_reason());
    }
}
