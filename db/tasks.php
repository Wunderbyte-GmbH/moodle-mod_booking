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
 * Booking module scheduled tasks definition
 *
 * @package    mod_booking
 * @copyright  2009-2023 David Bogner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    ['classname' => 'mod_booking\task\remove_activity_completion',
        'blocking' => 0,
        'minute' => '*',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    ['classname' => 'mod_booking\task\enrol_bookedusers_tocourse',
        'blocking' => 0,
        'minute' => '*',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    ['classname' => 'mod_booking\task\send_reminder_mails',
        'blocking' => 0,
        'minute' => '7',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    ['classname' => 'mod_booking\task\send_notification_mails',
        'blocking' => 0,
        'minute' => '30',
        'hour' => '7',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    // Clean the DB every sunday at 03:42 (the task removes unncessary artifacts).
    ['classname' => 'mod_booking\task\clean_booking_db',
        'blocking' => 0,
        'minute' => '42',
        'hour' => '3',
        'day' => '*',
        'dayofweek' => '0',
        'month' => '*',
    ],
    // Cleanup invalid scheduled mails every day at 02:00 AM.
    ['classname' => 'mod_booking\task\cleanup_invalid_scheduled_mails',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '2',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    // Bulk send checker: remind about parked mails every day at 07:30 AM.
    ['classname' => 'mod_booking\task\bulk_check_reminder',
        'blocking' => 0,
        'minute' => '30',
        'hour' => '7',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    // Bulk send checker: tidy up orphaned and stale rows every day at 03:15 AM.
    ['classname' => 'mod_booking\task\bulk_check_cleanup',
        'blocking' => 0,
        'minute' => '15',
        'hour' => '3',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    // Aggregated snapshot of the booking cache report metrics every day at 03:30 AM.
    ['classname' => 'mod_booking\task\create_cachereport_snapshot',
        'blocking' => 0,
        'minute' => '30',
        'hour' => '3',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    // Course enrolment => booking option sync: re-sync all synced courses every night at 02:xx.
    ['classname' => 'mod_booking\task\reconcile_course_enrolment_sync',
        'blocking' => 0,
        'minute' => 'R',
        'hour' => '2',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    ['classname' => 'mod_booking\task\waitlist_heartbeat_task',
        'blocking' => 0,
        'minute' => '*/5',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    // Remove data kept for cart reservations after its lifetime, every hour.
    ['classname' => 'mod_booking\task\cleanup_pending_prebooking_data',
        'blocking' => 0,
        'minute' => '17',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
    // Find changed cancellation deadlines the save hooks missed (#2640), every night.
    ['classname' => 'mod_booking\task\check_canceluntil',
        'blocking' => 0,
        'minute' => '43',
        'hour' => '2',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*',
    ],
];
