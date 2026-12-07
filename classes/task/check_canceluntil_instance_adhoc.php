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

namespace mod_booking\task;

use mod_booking\local\canceluntil_tracker;

/**
 * Checks the cancellation deadlines of all options of a booking instance after its settings changed (#2640).
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_canceluntil_instance_adhoc extends \core\task\adhoc_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskcheckcanceluntilinstance', 'mod_booking');
    }

    /**
     * Checks the options of the instance given in the custom data.
     */
    public function execute() {
        $bookingid = (int)($this->get_custom_data()->bookingid ?? 0);
        $fired = canceluntil_tracker::check_instance($bookingid);
        mtrace("check_canceluntil_instance_adhoc: $fired changed booking options.");
    }
}
