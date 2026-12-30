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

use mod_booking\booking_rules\rules\templates\ruletemplate_bookingoption_booked;
use mod_booking\booking_rules\rules\templates\ruletemplate_paymentconfirmation;
use mod_booking\hook\accepted_terms;
use mod_booking\placeholders\placeholders_info;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Tests for the placeholder {acceptedterms} and the hook accepted_terms.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\placeholders\placeholders\acceptedterms
 * @covers \mod_booking\hook\accepted_terms
 */
final class acceptedterms_test extends \advanced_testcase {
    /**
     * The confirmation templates link the terms, and leave the line out without terms.
     *
     * @dataProvider template_provider
     * @param string $class Rule template.
     */
    public function test_confirmation_templates(string $class): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        singleton_service::destroy_instance();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        /** @var \mod_booking_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $option = $generator->create_option((object)['bookingid' => $booking->id, 'text' => 'Yoga', 'courseid' => 0]);

        $version = 0;
        $asked = [];
        $this->redirectHook(accepted_terms::class, function (accepted_terms $hook) use (&$version, &$asked): void {
            $asked = [$hook->optionid, $hook->userid];
            if ($version) {
                $hook->set_terms('Terms of <Anna>', new \moodle_url('/terms.php', ['provider' => 1, 'version' => $version]));
            }
        });
        $template = json_decode($class::return_template()->rulejson)->actiondata->template;
        $render = fn(): string => placeholders_info::render_text(
            $template,
            $booking->cmid,
            $option->id,
            $user->id,
            rulejson: json_encode(['datafromevent' => [
                'eventname' => '\\local_shopping_cart\\event\\payment_confirmed',
                'other' => ['cart' => json_encode([
                    'receipturl' => 'https://example.com/receipt', 'price' => 20, 'currency' => 'EUR',
                ])],
            ]])
        );

        $text = $render();
        $this->assertSame([(int)$option->id, (int)$user->id], $asked);
        $this->assertStringNotContainsString('acceptedterms', $text);
        $this->assertStringNotContainsString('These terms apply', $text);

        // A newer version is not hidden by the one rendered before in the same process.
        foreach ([1, 2] as $version) {
            $text = $render();
            $this->assertStringContainsString('These terms apply to your booking: <a ', $text);
            $this->assertStringContainsString('version=' . $version . '"', $text);
            $this->assertStringContainsString('Terms of &lt;Anna&gt;</a>', $text);
            $this->assertStringNotContainsString('acceptedterms', $text);
        }
    }

    /**
     * Rule templates that confirm a booking.
     *
     * @return array
     */
    public static function template_provider(): array {
        return [
            'booking' => [ruletemplate_bookingoption_booked::class],
            'payment' => [ruletemplate_paymentconfirmation::class],
        ];
    }

    /**
     * The first terms are kept when several plugins answer.
     */
    public function test_first_terms_win(): void {
        $hook = new accepted_terms(1, 2);
        $this->assertNull($hook->get_url());
        $hook->set_terms('One', new \moodle_url('/one.php'));
        $hook->set_terms('Two', new \moodle_url('/two.php'));
        $this->assertSame('One', $hook->get_title());
        $this->assertStringContainsString('/one.php', $hook->get_url()->out());
    }
}
