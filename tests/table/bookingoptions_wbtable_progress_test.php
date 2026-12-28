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
use completion_info;
use mod_booking\table\bookingoptions_wbtable;

/**
 * Progress column (shortcode parameter "progress") of the booking options table.
 *
 * @package mod_booking
 * @category test
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class bookingoptions_wbtable_progress_test extends advanced_testcase {
    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Without completion tracking in the connected course the core API returns null.
     * The column shows nothing instead of a misleading 0 % (and does not pass null to round(),
     * which is deprecated since PHP 8.1).
     *
     * @covers \mod_booking\table\bookingoptions_wbtable::col_progress
     */
    public function test_progress_without_completion_tracking(): void {
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 0]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        $this->setUser($user);

        $table = new bookingoptions_wbtable('progressnocompletion');
        $this->assertSame('', $table->col_progress((object)['courseid' => $course->id]));
    }

    /**
     * With completion tracking the progress of the user is shown, rounded to two decimals.
     *
     * @covers \mod_booking\table\bookingoptions_wbtable::col_progress
     */
    public function test_progress_with_completion_tracking(): void {
        [$course, $usera, $userb] = $this->create_course_with_progress();

        $this->setUser($usera);
        $table = new bookingoptions_wbtable('progresswithcompletion');
        $this->assertSame($this->progress_string('33.33'), $table->col_progress((object)['courseid' => $course->id]));

        // A tracked user without completed activities has 0 %.
        $this->setUser($userb);
        $this->assertSame($this->progress_string('0'), $table->col_progress((object)['courseid' => $course->id]));

        // No connected course: no progress.
        $this->assertSame('', $table->col_progress((object)['courseid' => 0]));
    }

    /**
     * Acting for another user (foruserid): the progress of that user is shown, not the one of the current user.
     *
     * @covers \mod_booking\table\bookingoptions_wbtable::col_progress
     */
    public function test_progress_for_user_acted_for(): void {
        [$course, $usera, $userb] = $this->create_course_with_progress();

        $this->setUser($userb);
        $table = new bookingoptions_wbtable('progressforusera', (int)$usera->id);
        $this->assertSame($this->progress_string('33.33'), $table->col_progress((object)['courseid' => $course->id]));

        $this->setUser($usera);
        $table = new bookingoptions_wbtable('progressforuserb', (int)$userb->id);
        $this->assertSame($this->progress_string('0'), $table->col_progress((object)['courseid' => $course->id]));
    }

    /**
     * Course with completion tracking and three manual activities. User A completed one of them, user B none.
     *
     * @return array the course, user A and user B
     */
    private function create_course_with_progress(): array {
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $usera = $this->getDataGenerator()->create_user();
        $userb = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($usera->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($userb->id, $course->id, 'student');

        $pages = [];
        for ($i = 0; $i < 3; $i++) {
            $pages[] = $this->getDataGenerator()->create_module(
                'page',
                ['course' => $course->id],
                ['completion' => COMPLETION_TRACKING_MANUAL]
            );
        }
        $completion = new completion_info($course);
        $completion->update_state(get_coursemodule_from_id('page', $pages[0]->cmid), COMPLETION_COMPLETE, $usera->id);

        return [$course, $usera, $userb];
    }

    /**
     * Expected content of the progress column.
     *
     * @param string $percentage the rounded percentage
     * @return string
     */
    private function progress_string(string $percentage): string {
        return '| ' . $percentage . get_string('postprogressstring', 'mod_booking');
    }
}
