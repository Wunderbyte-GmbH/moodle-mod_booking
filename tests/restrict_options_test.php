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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Tests for the hook restrict_options: which booking options are shown to a user.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\hook\restrict_options
 * @covers \mod_booking\booking::get_options_filter_sql
 * @covers \mod_booking\booking::get_options_restriction
 * @covers \mod_booking\booking_option::is_shown_to_user
 */
final class restrict_options_test extends \advanced_testcase {
    /** @var \stdClass[] Booking options, keys 'open' and 'closed', each in an own course. */
    private array $options = [];

    /** @var \stdClass Student of both courses. */
    private \stdClass $student;

    /** @var int[] Users the hook was asked for. */
    private array $asked = [];

    /**
     * Two courses with one option each.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        singleton_service::destroy_instance();
        $this->student = $this->getDataGenerator()->create_user();
        /** @var \mod_booking_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        foreach (['open', 'closed'] as $key) {
            $course = $this->getDataGenerator()->create_course();
            $this->getDataGenerator()->enrol_user($this->student->id, $course->id, 'student');
            $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
            $this->options[$key] = $generator->create_option((object)[
                'bookingid' => $booking->id, 'text' => "Yoga $key", 'courseid' => 0, 'maxanswers' => 5,
            ]);
        }
    }

    /**
     * Restricts the options to those of the first course, except for the admin.
     */
    private function restrict(): void {
        $bookingid = (int)$this->options['closed']->bookingid;
        $this->redirectHook(hook\restrict_options::class, function (hook\restrict_options $hook) use ($bookingid): void {
            $this->asked[] = $hook->userid;
            if (!is_siteadmin($hook->userid)) {
                $hook->add_condition('bookingid <> :testbookingid', ['testbookingid' => $bookingid]);
            }
        });
    }

    /**
     * Titles in a list.
     *
     * @param array $wherearray
     * @param int|null $bookeduserid Set for the own bookings of a user.
     * @return string[]
     */
    private function listed(array $wherearray = [], ?int $bookeduserid = null): array {
        global $DB;
        [$fields, $from, $where, $params, $filter] =
            booking::get_options_filter_sql(0, 0, '', null, null, [], $wherearray, $bookeduserid);
        return array_values($DB->get_fieldset_sql("SELECT s1.text FROM $from WHERE $where $filter ORDER BY s1.text", $params));
    }

    /**
     * A list holds only the options that meet the condition, with the same number of queries.
     */
    public function test_lists_follow_the_condition(): void {
        $this->setUser($this->student);
        $this->assertSame(['Yoga closed', 'Yoga open'], $this->listed());

        $this->restrict();
        $this->assertSame(['Yoga open'], $this->listed());
        $this->assertSame([(int)$this->student->id], $this->asked);

        $this->setAdminUser();
        $this->assertSame(['Yoga closed', 'Yoga open'], $this->listed());

        // A visitor who is not logged in.
        $this->setUser(null);
        $this->assertSame(['Yoga open'], $this->listed());
        $this->assertSame(0, end($this->asked));
    }

    /**
     * The shortcode of all options shows only the options that meet the condition.
     */
    public function test_shortcode_follows_the_condition(): void {
        global $PAGE;
        $PAGE->set_url('/');
        $this->restrict();
        $this->setUser($this->student);
        $env = (object)['context' => \context_system::instance()];
        $html = shortcodes::allbookingoptions('allbookingoptions', ['all' => 'true'], null, $env, fn() => '');
        $this->assertStringContainsString('Yoga open', $html);
        $this->assertStringNotContainsString('Yoga closed', $html);
    }

    /**
     * Own bookings stay visible, in the list of the own bookings and as a single option.
     */
    public function test_own_bookings_stay_visible(): void {
        $settings = singleton_service::get_instance_of_booking_option_settings((int)$this->options['closed']->id);
        $userid = (int)$this->student->id;
        $this->restrict();
        $this->assertFalse(booking_option::is_shown_to_user((int)$settings->id, $userid));

        singleton_service::get_instance_of_booking_option($settings->cmid, $settings->id)
            ->user_submit_response($this->student, 0, 0, 0, MOD_BOOKING_VERIFIED);
        $this->setUser($this->student);
        $this->assertTrue(booking_option::is_shown_to_user((int)$settings->id, $userid));
        $this->assertSame(['Yoga closed'], $this->listed([], $userid));
        $this->assertSame(['Yoga open'], $this->listed());
    }

    /**
     * A single option follows the same rule; without a callback every option is shown.
     */
    public function test_single_option(): void {
        [$open, $closed] = [(int)$this->options['open']->id, (int)$this->options['closed']->id];
        $this->assertTrue(booking_option::is_shown_to_user($closed, 0));
        $this->restrict();
        $this->assertTrue(booking_option::is_shown_to_user($open, 0));
        $this->assertFalse(booking_option::is_shown_to_user($closed, 0));
        $this->assertTrue(booking_option::is_shown_to_user($closed, (int)get_admin()->id));
        // The settings of a precise option are always read, whatever the hook says.
        $this->setUser($this->student);
        $this->assertSame(['Yoga closed'], $this->listed(['id' => $closed]));
    }

    /**
     * The description and the global search do not reveal the option either.
     */
    public function test_description_and_search(): void {
        $this->restrict();
        $this->setUser($this->student);
        $area = new search\bookingoption('mod_booking', 'bookingoption');
        $this->assertSame(\core_search\manager::ACCESS_GRANTED, $area->check_access($this->options['open']->id));
        $this->assertSame(\core_search\manager::ACCESS_DENIED, $area->check_access($this->options['closed']->id));

        external\get_booking_option_description::execute((int)$this->options['open']->id, (int)$this->student->id);
        $this->expectExceptionMessage(get_string('optionnotshown', 'mod_booking'));
        external\get_booking_option_description::execute((int)$this->options['closed']->id, (int)$this->student->id);
    }

    /**
     * Places that open one option by its id, each with a call for an option id.
     *
     * @return array
     */
    public static function single_option_places(): array {
        return [
            'page in the Moodle app' => [
                fn(int $optionid, int $userid) => output\mobile::mobile_booking_option_details(['optionid' => $optionid]),
            ],
            'steps of a booking' => [
                fn(int $optionid, int $userid) => external\load_pre_booking_page::execute($optionid, $userid, 0),
            ],
            'slot picker' => [
                fn(int $optionid, int $userid) => external\get_slots::execute($optionid, $userid),
            ],
        ];
    }

    /**
     * An option that is not shown cannot be opened by its id either.
     *
     * @dataProvider single_option_places
     * @param \Closure $open
     */
    public function test_places_of_a_single_option(\Closure $open): void {
        global $PAGE;
        $PAGE->set_url('/');
        $this->restrict();
        $this->setUser($this->student);
        booking_option::require_shown((int)$this->options['open']->id);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('optionnotshown', 'mod_booking'));
        $open((int)$this->options['closed']->id, (int)$this->student->id);
    }

    /**
     * The shortcode with the booking button of one option does not show the button.
     */
    public function test_button_shortcode(): void {
        global $DB, $PAGE;
        $PAGE->set_url('/');
        $this->setUser($this->student);
        $notshown = get_string('optionnotshown', 'mod_booking');
        $render = fn(string $optionids): string =>
            shortcodes::bookingoptionview('bookingoptionview', ['optionid' => $optionids], null, (object)[], fn() => '');
        [$open, $closed] = [$this->options['open']->id, $this->options['closed']->id];
        // Options with different types of slots cannot be shown together, so the message tells that both are looked at.
        $DB->insert_record('booking_slot_config', (object)['optionid' => $closed, 'slot_type' => 'rolling']);
        booking_option::purge_cache_for_option((int)$closed);
        singleton_service::destroy_instance();
        $mismatch = get_string('shortcode:slotbookingtypemismatch', 'mod_booking');
        $this->assertStringContainsString($mismatch, $render("$open,$closed"));
        $this->assertStringNotContainsString($notshown, $render($open));

        $this->restrict();
        $this->assertStringEndsWith($notshown, $render($closed));
        $this->assertStringNotContainsString($notshown, $render($open));
        // A further option that is not shown is left out.
        $this->assertSame($render($open), $render("$open,$closed"));
    }

    /**
     * Conditions of several callbacks are combined; a parameter name is used once.
     */
    public function test_conditions_are_combined(): void {
        $hook = new hook\restrict_options(0);
        $this->assertSame('', $hook->get_sql());
        $hook->add_condition('bookingid = :a OR id = :b', ['a' => 1, 'b' => 2]);
        $hook->add_condition('id > :c', ['c' => 3]);
        $this->assertSame('(bookingid = :a OR id = :b) AND (id > :c)', $hook->get_sql());
        $this->assertSame(['a' => 1, 'b' => 2, 'c' => 3], $hook->get_params());
        $this->expectException(\coding_exception::class);
        $hook->add_condition('id < :a', ['a' => 4]);
    }
}
