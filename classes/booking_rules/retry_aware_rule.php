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
 * Interface for booking rules that can re-validate a task which is retried after a failure.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\booking_rules;

/**
 * A rule that re-validates its tasks by the run time it computed implements this interface.
 *
 * When an adhoc task fails, Moodle core moves its next run time to "now + fail delay". A rule
 * that demands exactly the computed time back would then drop the retried task. The task tells
 * such a rule that it is a retry, see rules_info::flag_task_retry().
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface retry_aware_rule {
    /**
     * Tells the rule that the task it validates next is retried after a failure.
     *
     * @param int $duedate The value of the date field when the task was scheduled, 0 if unknown.
     * @return void
     */
    public function set_task_retry(int $duedate = 0): void;
}
