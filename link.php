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
 * Link page
 *
 * @package mod_booking
 * @copyright 2021 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_booking\bo_availability\bo_info;
use mod_booking\booking_option;
use mod_booking\booking_utils;
use mod_booking\singleton_service;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/booking/locallib.php');

global $CFG, $OUTPUT, $PAGE;

$id = required_param('id', PARAM_INT); // Course Module ID.
$action = optional_param('action', '', PARAM_ALPHA);
$optionid = optional_param('optionid', 0, PARAM_INT);
$sessionid = optional_param('sessionid', 0, PARAM_INT);
$fieldid = optional_param('fieldid', 0, PARAM_INT);
$meetingtype = optional_param('meetingtype', '', PARAM_ALPHA);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'booking');

if ($action !== 'join') {
    die();
}

// This page is opened from mails and calendars by users who booked via a shortcode and are often not
// enrolled in the course of the booking instance. So it never asks for access to the course (no
// require_login($course)): it lives in the system context, like optionview.php, and who gets the link is
// decided by the booking alone. The context is set before the option is loaded, as loading it runs
// the text filters, which may set up the theme.
$PAGE->set_context(context_system::instance());
$url = new moodle_url('/mod/booking/link.php', array_filter([
    'id' => $cm->id,
    'action' => 'join',
    'optionid' => $optionid,
    'sessionid' => $sessionid,
    'fieldid' => $fieldid,
    'meetingtype' => $meetingtype,
]));
$PAGE->set_url($url);

// A login is needed, but none of a guest: only a real user can be booked.
require_login(0, false);
bo_info::force_real_login($url);

if (!$bookingoption = singleton_service::get_instance_of_booking_option($cm->id, $optionid)) {
    die();
}

$explanationstring = null;

// Only if the user is booked and the date is open, we redirect.
$status = $bookingoption->get_conference_link_status($sessionid);
if ($status === booking_option::CONFERENCELINK_OPEN) {
    // We can find the actual link. It is always a link of this option and this session, the ids
    // from the request cannot point to the link of another option.
    $link = $bookingoption->get_conference_link($sessionid, $fieldid, $meetingtype);

    // Check if it's actually a link.
    if (filter_var($link, FILTER_VALIDATE_URL)) {
        header("Location: $link");
        exit();
    }
    // The value is entered by everybody who may edit the option, so it is escaped.
    $explanationstring = "Check your link, it doesn't seem to be valid: " . s($link);
}

$PAGE->set_pagelayout('standard');
$PAGE->set_title(format_string($bookingoption->settings->get_title_with_prefix()));

echo $OUTPUT->header();

// Tell the user the real reason why there is no redirect to the meeting.
if (!$explanationstring) {
    switch ($status) {
        case booking_option::CONFERENCELINK_NOTBOOKED:
            $explanationstring = get_string('meetinglinknotbooked', 'mod_booking');
            break;
        case booking_option::CONFERENCELINK_NOTOPENYET:
            $bu = new booking_utils($bookingoption->booking, $bookingoption);
            $explanationstring = get_string(
                'bookingnotopenyet',
                'mod_booking',
                $bu->get_pretty_duration($bookingoption->secondstostart)
            );
            break;
        case booking_option::CONFERENCELINK_OVER:
            $explanationstring = get_string('bookingpassed', 'mod_booking');
            break;
        default:
            $explanationstring = get_string('meetinglinkdatenotfound', 'mod_booking');
            break;
    }
}

$contents = html_writer::tag('p', $explanationstring);
// The button leads to the page of the option that needs no access to the course either.
$contents .= $OUTPUT->single_button(
    new moodle_url('/mod/booking/optionview.php', [
        'cmid' => booking_option::get_cmid_from_optionid($optionid),
        'optionid' => $optionid,
    ]),
    get_string('continue'),
    'get'
);
echo $OUTPUT->box($contents, 'box generalbox', 'notice');
echo $OUTPUT->footer();
