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
 * Compares the run time a rule computes with the run time of the task that is validated.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\booking_rules\local;

/**
 * Implementation of retry_aware_rule for rules that schedule their tasks at a computed time.
 *
 * A task that runs for the first time has to carry exactly the time the rule computes. A task
 * that is retried after a failure carries a later time, because Moodle core postpones it. It is
 * accepted when the computed time lies before that postponed time, and when the date it was
 * scheduled for has not changed in the meantime.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait retried_task_runtime {
    /** @var bool True when the task that is validated is retried after a failure. */
    private bool $taskretry = false;

    /** @var int The value of the date field when the task was scheduled, 0 if unknown. */
    private int $taskretryduedate = 0;

    /**
     * Tells the rule that the task it validates next is retried after a failure.
     *
     * @param int $duedate The value of the date field when the task was scheduled, 0 if unknown.
     * @return void
     */
    public function set_task_retry(int $duedate = 0): void {
        $this->taskretry = true;
        $this->taskretryduedate = $duedate;
    }

    /**
     * Checks if the run time the rule computes now is the one the task was scheduled for.
     *
     * @param int $computedruntime The run time the rule computes now.
     * @param int $nextruntime The run time of the task.
     * @param int $datefield The current value of the date field the run time is computed from.
     * @return bool
     */
    private function runtime_matches(int $computedruntime, int $nextruntime, int $datefield): bool {
        if ($computedruntime === $nextruntime) {
            return true;
        }
        if (!$this->taskretry) {
            return false;
        }
        // The date was changed after the task was scheduled: this task is outdated.
        if (!empty($this->taskretryduedate) && $this->taskretryduedate !== $datefield) {
            return false;
        }
        // Core postponed the task to "time of the failure + fail delay", so the time it was
        // scheduled for always lies before the time it carries now.
        return $computedruntime < $nextruntime;
    }
}
