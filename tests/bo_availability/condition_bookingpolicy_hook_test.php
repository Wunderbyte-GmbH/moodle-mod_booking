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

namespace mod_booking\bo_availability;

use mod_booking\bo_availability\conditions\bookingpolicy;
use mod_booking\booking_bookit;
use mod_booking\booking_option_settings;
use mod_booking\form\condition\bookingpolicy_form;
use mod_booking\hook\booking_policy;
use mod_booking\hook\booking_policy_accepted;
use mod_booking\singleton_service;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Tests for terms other plugins add to the booking policy with the hook booking_policy.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\bo_availability\conditions\bookingpolicy
 * @covers \mod_booking\form\condition\bookingpolicy_form
 * @covers \mod_booking\hook\booking_policy
 * @covers \mod_booking\hook\booking_policy_accepted
 */
final class condition_bookingpolicy_hook_test extends \advanced_testcase {
    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var \stdClass Student. */
    private \stdClass $student;

    /** @var string Reference the test callback gives, empty for no terms. */
    private string $reference = 'test:1';

    /** @var int How often the text was built. */
    private int $built = 0;

    /** @var booking_policy|null Last question the test callback saw. */
    private ?booking_policy $asked = null;

    /** @var booking_policy_accepted[] Reported acceptances. */
    private array $accepted = [];

    /**
     * Loads the test callbacks.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        singleton_service::destroy_instance();
        $this->redirectHook(booking_policy::class, function (booking_policy $hook): void {
            $this->asked = $hook;
            $hook->set_policy($this->reference, 'Read <the> terms', 'I accept <the> terms', function (): string {
                $this->built++;
                return '<p>No refunds.</p>';
            });
        });
        $this->redirectHook(booking_policy_accepted::class, function (booking_policy_accepted $hook): void {
            $this->accepted[] = $hook;
        });
        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
    }

    /**
     * Creates a booking option.
     *
     * @param array $option
     * @param string $policy Booking policy of the instance.
     * @return booking_option_settings
     */
    private function create_option(array $option = [], string $policy = ''): booking_option_settings {
        $booking = $this->getDataGenerator()->create_module('booking', [
            'course' => $this->course->id, 'bookingpolicy' => $policy,
        ]);
        /** @var \mod_booking_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $record = $generator->create_option((object)($option + [
            'bookingid' => $booking->id, 'text' => 'Yoga', 'courseid' => 0, 'maxanswers' => 5,
        ]));
        return singleton_service::get_instance_of_booking_option_settings($record->id);
    }

    /**
     * Sends the form of the step "Booking policy".
     *
     * @param booking_option_settings $settings
     * @param array $values
     * @return bookingpolicy_form
     */
    private function submit(booking_option_settings $settings, array $values): bookingpolicy_form {
        $data = bookingpolicy_form::mock_ajax_submit(['id' => $settings->id] + $values);
        $form = new bookingpolicy_form(null, null, 'post', '', [], true, $data, true);
        if ($form->is_validated()) {
            $form->process_dynamic_submission();
        }
        return $form;
    }

    /**
     * The condition that stops the student now.
     *
     * @param booking_option_settings $settings
     * @return int
     */
    private function blocked_by(booking_option_settings $settings): int {
        return (int)(new bo_info($settings))->is_available($settings->id, $this->student->id, true)[0];
    }

    /**
     * Books as the student: the first call asks for the confirmation, the second one books.
     *
     * @param booking_option_settings $settings
     */
    private function book(booking_option_settings $settings): void {
        booking_bookit::bookit('option', $settings->id, $this->student->id);
        booking_bookit::bookit('option', $settings->id, $this->student->id);
    }

    /**
     * Without terms nothing is asked and nothing is reported.
     */
    public function test_without_terms(): void {
        $this->reference = '';
        $settings = $this->create_option();
        $this->setUser($this->student);
        $this->assertNotEquals(MOD_BOOKING_BO_COND_BOOKINGPOLICY, $this->blocked_by($settings));
        $this->book($settings);
        $this->assertEquals(MOD_BOOKING_BO_COND_ALREADYBOOKED, $this->blocked_by($settings));
        $this->assertSame([], $this->accepted);
    }

    /**
     * The user books only after accepting, and the acceptance is reported once with the booking.
     */
    public function test_accept_and_book(): void {
        global $DB;
        $settings = $this->create_option();
        $this->setUser($this->student);
        $this->book($settings);
        $this->assertEquals(MOD_BOOKING_BO_COND_BOOKINGPOLICY, $this->blocked_by($settings));
        $this->assertFalse($DB->record_exists('booking_answers', ['optionid' => $settings->id]));
        $this->assertSame(0, $this->built);
        $this->assertTrue($this->asked->bookeddirectly);
        $this->assertSame((int)$settings->id, $this->asked->optionid);
        $this->assertSame(\context_module::instance($settings->cmid)->id, $this->asked->context->id);

        $this->assertFalse($this->submit($settings, ['policy_checkbox' => 0, 'policyshown' => 'test:1'])->is_validated());
        $this->assertEquals(MOD_BOOKING_BO_COND_BOOKINGPOLICY, $this->blocked_by($settings));

        $form = $this->submit($settings, ['policy_checkbox' => 1, 'policyshown' => 'test:1']);
        $html = $form->render();
        $this->assertStringContainsString('<p>No refunds.</p>', $html);
        $this->assertStringContainsString('Read &lt;the&gt; terms', $html);
        $this->assertStringContainsString('I accept &lt;the&gt; terms', $html);
        $this->assertStringNotContainsString(get_string('bookingpolicyagree', 'mod_booking'), $html);
        $this->assertSame([], $this->accepted);

        $this->book($settings);
        $answer = $DB->get_record('booking_answers', ['optionid' => $settings->id], '*', MUST_EXIST);
        $this->assertCount(1, $this->accepted);
        $this->assertSame(
            ['test:1', (int)$settings->id, (int)$answer->id, (int)$this->student->id],
            [
                $this->accepted[0]->reference, $this->accepted[0]->optionid,
                $this->accepted[0]->answerid, $this->accepted[0]->userid,
            ]
        );
        $this->assertGreaterThan(0, $this->accepted[0]->timeaccepted);

        // The tick is used up: the next booking needs a new one.
        $cache = \cache::make('mod_booking', 'conditionforms');
        $this->assertFalse($cache->get(bookingpolicy::cachekey((int)$this->student->id, (int)$settings->id)));
    }

    /**
     * New terms have to be accepted again, also when they change while the form is open.
     */
    public function test_changed_terms(): void {
        $settings = $this->create_option();
        $this->setUser($this->student);
        $this->submit($settings, ['policy_checkbox' => 1, 'policyshown' => 'test:1']);
        $this->assertNotEquals(MOD_BOOKING_BO_COND_BOOKINGPOLICY, $this->blocked_by($settings));

        $this->reference = 'test:2';
        $this->assertEquals(MOD_BOOKING_BO_COND_BOOKINGPOLICY, $this->blocked_by($settings));
        $form = $this->submit($settings, ['policy_checkbox' => 1, 'policyshown' => 'test:1']);
        $this->assertFalse($form->is_validated());
        $this->assertStringContainsString(get_string('bookingpolicytermschanged', 'mod_booking'), $form->render());
        $this->assertEquals(MOD_BOOKING_BO_COND_BOOKINGPOLICY, $this->blocked_by($settings));

        $this->submit($settings, ['policy_checkbox' => 1, 'policyshown' => 'test:2']);
        $this->assertNotEquals(MOD_BOOKING_BO_COND_BOOKINGPOLICY, $this->blocked_by($settings));
    }

    /**
     * The booking policy of the instance and the terms both have to be accepted.
     */
    public function test_together_with_policy_of_the_instance(): void {
        $settings = $this->create_option([], 'Bring a mat');
        $this->setUser($this->student);
        $terms = ['policy_checkbox' => 1, 'policyshown' => 'test:1'];
        $form = $this->submit($settings, $terms + ['bookingpolicy_checkbox' => 0]);
        $this->assertFalse($form->is_validated());
        $this->assertStringContainsString('Bring a mat', $form->render());
        $this->assertFalse($this->submit($settings, ['policy_checkbox' => 0, 'bookingpolicy_checkbox' => 1])->is_validated());
        $this->assertEquals(MOD_BOOKING_BO_COND_BOOKINGPOLICY, $this->blocked_by($settings));
        $this->assertTrue($this->submit($settings, $terms + ['bookingpolicy_checkbox' => 1])->is_validated());
        $this->assertNotEquals(MOD_BOOKING_BO_COND_BOOKINGPOLICY, $this->blocked_by($settings));
    }

    /**
     * Somebody who books for the user does not accept terms for them, even when the user has ticked the box before.
     */
    public function test_booked_by_somebody_else(): void {
        $settings = $this->create_option();
        $this->setUser($this->student);
        $this->submit($settings, ['policy_checkbox' => 1, 'policyshown' => 'test:1']);
        $this->setAdminUser();
        $option = singleton_service::get_instance_of_booking_option($settings->cmid, $settings->id);
        $option->user_submit_response($this->student, 0, 0, 0, MOD_BOOKING_VERIFIED);
        $this->assertSame([], $this->accepted);
    }

    /**
     * The hook tells whether the option is booked without the shopping cart.
     *
     * @dataProvider booked_directly_provider
     * @param int|null $price Null for an option without a price.
     * @param int $displayemptyprice
     * @param bool $expected
     */
    public function test_booked_directly(?int $price, int $displayemptyprice, bool $expected): void {
        set_config('displayemptyprice', $displayemptyprice, 'booking');
        $option = [];
        if ($price !== null) {
            /** @var \mod_booking_generator $generator */
            $generator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
            $generator->create_pricecategory((object)[
                'ordernum' => 1, 'identifier' => 'default', 'name' => 'Standard', 'defaultvalue' => $price,
            ]);
            $option = ['useprice' => 1, 'default' => $price, 'importing' => 1];
        }
        $settings = $this->create_option($option);
        $this->setUser($this->student);
        $this->assertSame($expected, bookingpolicy::ask($settings, (int)$this->student->id)->bookeddirectly);
    }

    /**
     * Prices and how the option is booked.
     *
     * @return array
     */
    public static function booked_directly_provider(): array {
        return [
            'no price' => [null, 1, true],
            'price' => [20, 1, false],
            'price 0 shown' => [0, 1, false],
            'price 0 not shown' => [0, 0, true],
        ];
    }

    /**
     * The first terms are kept when several plugins answer.
     */
    public function test_first_terms_win(): void {
        $hook = new booking_policy(1, \context_system::instance(), 2, true);
        $this->assertFalse($hook->has_policy());
        $this->assertSame('', $hook->get_content());
        $hook->set_policy('first:1', 'One', 'Accept one', fn() => 'text one');
        $hook->set_policy('second:1', 'Two', 'Accept two', fn() => 'text two');
        $this->assertSame(
            ['first:1', 'One', 'Accept one', 'text one'],
            [$hook->get_reference(), $hook->get_title(), $hook->get_label(), $hook->get_content()]
        );
    }
}
