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
use mod_booking\output\view;
use mod_booking\table\bookingoptions_wbtable;
use mod_booking\task\remove_activity_completion;
use stdClass;

/**
 * Completion column and shortened description of the booking options table.
 *
 * The rows and the table object are shared between users, the completion belongs to one user.
 * These tests make sure that a completion is only ever shown to the user it belongs to.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class bookingoptions_wbtable_completion_test extends advanced_testcase {
    /** @var stdClass the booking option */
    private stdClass $option;

    /** @var stdClass user who completes the option */
    private stdClass $usera;

    /** @var stdClass user who is booked but does not complete */
    private stdClass $userb;

    /**
     * Tests set up: one option, user A and B booked, A completed.
     */
    public function setUp(): void {
        global $PAGE;
        parent::setUp();
        $this->resetAfterTest();
        $PAGE->set_url('/mod/booking/view.php');
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', [
            'course' => $course->id,
            'name' => 'Test Booking',
            'eventtype' => 'Test',
        ]);
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $this->option = $plugingenerator->create_option((object)[
            'bookingid' => $booking->id,
            'text' => 'Test option',
            'description' => 'Hallo {firstname}, ' . str_repeat('lorem ipsum dolor sit amet ', 20),
        ]);

        $this->usera = $this->getDataGenerator()->create_user(['firstname' => 'Anna']);
        $this->userb = $this->getDataGenerator()->create_user(['firstname' => 'Bert']);
        $plugingenerator->create_answer(['optionid' => $this->option->id, 'userid' => $this->usera->id]);
        $plugingenerator->create_answer(['optionid' => $this->option->id, 'userid' => $this->userb->id]);

        $settings = singleton_service::get_instance_of_booking_option_settings($this->option->id);
        $bookingoption = singleton_service::get_instance_of_booking_option($settings->cmid, $settings->id);
        $this->assertNotFalse($bookingoption->toggle_user_completion($this->usera->id));
    }

    /**
     * Mandatory clean-up after each test.
     */
    public function tearDown(): void {
        parent::tearDown();
        /** @var \mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * One shared table object: only the user who completed sees "Completed", also with a row
     * that carries a completed flag of another user (like the rows of the "my courses" lists).
     *
     * @covers \mod_booking\table\bookingoptions_wbtable::col_completion
     */
    public function test_completion_only_for_own_user(): void {
        $table = new bookingoptions_wbtable('completiontest');
        $completed = get_string('completed', 'mod_booking');

        $this->setUser($this->usera);
        $this->assertStringContainsString($completed, $table->col_completion((object)['id' => $this->option->id]));

        $this->setUser($this->userb);
        $this->assertSame('', $table->col_completion((object)['id' => $this->option->id]));
        // A completed flag in the (cached) row must never be used.
        $this->assertSame('', $table->col_completion((object)['id' => $this->option->id, 'completed' => 1]));

        $this->setUser($this->usera);
        $this->assertStringContainsString($completed, $table->col_completion((object)['id' => $this->option->id]));

        // Not logged in and guests have no completion.
        $this->setUser(0);
        $this->assertSame('', $table->col_completion((object)['id' => $this->option->id]));
        $this->setGuestUser();
        $this->assertSame('', $table->col_completion((object)['id' => $this->option->id]));
    }

    /**
     * Acting for another user (foruserid): the completion of that user is shown.
     *
     * @covers \mod_booking\table\bookingoptions_wbtable::col_completion
     */
    public function test_completion_for_user_acted_for(): void {
        $completed = get_string('completed', 'mod_booking');

        $this->setUser($this->userb);
        $table = new bookingoptions_wbtable('completionforusera', (int)$this->usera->id);
        $this->assertStringContainsString($completed, $table->col_completion((object)['id' => $this->option->id]));

        $this->setUser($this->usera);
        $table = new bookingoptions_wbtable('completionforuserb', (int)$this->userb->id);
        $this->assertSame('', $table->col_completion((object)['id' => $this->option->id]));
    }

    /**
     * The task that removes completions refreshes the cached answers, so the badge disappears.
     *
     * @covers \mod_booking\task\remove_activity_completion::execute
     */
    public function test_removed_completion_is_not_shown(): void {
        global $DB;

        $this->setUser($this->usera);
        $table = new bookingoptions_wbtable('completionremovetest');
        $this->assertNotSame('', $table->col_completion((object)['id' => $this->option->id]));

        $DB->set_field('booking_options', 'removeafterminutes', 1, ['id' => $this->option->id]);
        $DB->set_field(
            'booking_answers',
            'timemodified',
            time() - HOURSECS,
            ['optionid' => $this->option->id, 'userid' => $this->usera->id]
        );
        (new remove_activity_completion())->execute();

        $this->assertSame('', $table->col_completion((object)['id' => $this->option->id]));
    }

    /**
     * The completion column is only part of the cards and list layouts while the setting is on.
     *
     * @covers \mod_booking\output\view::generate_table_for_cards
     * @covers \mod_booking\output\view::generate_table_for_list
     */
    public function test_completion_column_follows_setting(): void {
        set_config('showcompletionincard', 0, 'booking');
        $cards = new bookingoptions_wbtable('completioncardsoff');
        view::generate_table_for_cards($cards, ['booknow']);
        $this->assertArrayNotHasKey('completion', $cards->subcolumns['cardlist']);
        $list = new bookingoptions_wbtable('completionlistoff');
        view::generate_table_for_list($list, ['booknow']);
        $this->assertArrayNotHasKey('completion', $list->subcolumns['footer']);

        set_config('showcompletionincard', 1, 'booking');
        $cards = new bookingoptions_wbtable('completioncardson');
        view::generate_table_for_cards($cards, ['booknow']);
        $this->assertArrayHasKey('completion', $cards->subcolumns['cardlist']);
        $list = new bookingoptions_wbtable('completionliston');
        view::generate_table_for_list($list, ['booknow']);
        $this->assertArrayHasKey('completion', $list->subcolumns['footer']);
    }

    /**
     * The shared rows stay independent of the user: same query and cache key for every user.
     *
     * @covers \mod_booking\booking::get_options_filter_sql
     */
    public function test_rows_do_not_depend_on_user(): void {
        $cachekeys = [];
        foreach ([$this->usera, $this->userb] as $user) {
            $this->setUser($user);
            $table = new bookingoptions_wbtable('completionsqltest');
            [$fields, $from, $where, $params, $filter] = booking::get_options_filter_sql(
                0,
                0,
                '',
                null,
                null,
                [],
                [],
                null,
                [MOD_BOOKING_STATUSPARAM_BOOKED],
                '',
                '',
                $table
            );
            $this->assertStringNotContainsString('booking_answers', $from);
            $table->set_filter_sql($fields, $from, $where, $filter, $params);
            // Key without sorting and pages, as used for the table id (recreateidstring).
            $cachekeys[] = $table->create_cachekey(true);
        }
        $this->assertSame($cachekeys[0], $cachekeys[1]);
    }

    /**
     * Shortened description: plain text preview, no collapse link, placeholders per user (never cached).
     *
     * @covers \mod_booking\table\bookingoptions_wbtable::col_description
     */
    public function test_shortened_description(): void {
        set_config('collapsedescriptionmaxlength', 100, 'booking');
        set_config('shortendescription', 1, 'booking');
        $table = new bookingoptions_wbtable('shortdescriptiontest');
        $values = fn() => (object)['id' => $this->option->id, 'description' => $this->option->description];

        $this->setUser($this->usera);
        $resulta = $table->col_description($values());
        $this->assertStringContainsString('Hallo Anna', $resulta);
        $this->assertStringContainsString('…', $resulta);
        $this->assertStringNotContainsString('collapseDescription', $resulta);

        $this->setUser($this->userb);
        $resultb = $table->col_description($values());
        $this->assertStringContainsString('Hallo Bert', $resultb);
        $this->assertStringNotContainsString('Anna', $resultb);

        // Without the setting the description collapses as before.
        set_config('shortendescription', 0, 'booking');
        $resultcollapsed = $table->col_description($values());
        $this->assertStringContainsString('collapseDescription', $resultcollapsed);
    }
}
