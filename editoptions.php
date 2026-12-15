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
 * Edit options form
 *
 * @package mod_booking
 * @copyright 2021 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php'); // phpcs:ignore moodle.Files.RequireLogin.Missing
require_once($CFG->dirroot . '/mod/booking/locallib.php');
require_once($CFG->libdir . '/formslib.php');

use mod_booking\booking_option;
use mod_booking\local\option_edit_access;
use mod_booking\option\dates_handler;
use mod_booking\singleton_service;
use mod_booking\utils\wb_payment;

global $DB, $OUTPUT, $PAGE, $USER;

$cmid = required_param('id', PARAM_INT); // Course Module ID.
$optionid = required_param('optionid', PARAM_INT);
$copyoptionid = optional_param('copyoptionid', 0, PARAM_INT);
$createfromoptiondates = optional_param('createfromoptiondates', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($cmid);

// Course login (enrolment or guest access) by default; a site login is enough if the
// setting "editoptionsrequirecourselogin" is disabled. The capability checks below still apply.
booking_require_editoptions_login($course, $cm);

// The passed returnurl, or the booking instance if there is none. Users who are not enrolled in the course
// get a page without course login instead of view.php (see booking_editoptions_returnurl()).
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);
$returnurl = booking_editoptions_returnurl($course, $cmid, $returnurl)->out(false);

$url = new moodle_url('/mod/booking/editoptions.php', ['id' => $cmid, 'optionid' => $optionid]);
$PAGE->set_url($url);

// In Moodle 4.0+ we want to turn the instance description off on every page except view.php.
$PAGE->activityheader->disable();

$PAGE->set_pagelayout('admin');
$PAGE->add_body_class('limitedwidth');

// Initialize bookingid.
$bookingid = (int) $cm->instance;
$groupmode = groups_get_activity_groupmode($cm);

if (!$booking = singleton_service::get_instance_of_booking_by_cmid($cmid)) {
    throw new invalid_parameter_exception("Course module id is incorrect");
}

if (!$context = context_module::instance($cmid)) {
    throw new moodle_exception('badcontext');
}

// The three editing layers live in \mod_booking\local\option_edit_access so they can be unit-tested.
option_edit_access::require_edit_option((int)$cmid, (int)$optionid, (int)$copyoptionid);

// We don't need this anymore.
$optionid = $optionid < 0 ? 0 : $optionid;

// The ids are sent by the client, so the option, the booking instance and the copied
// option have to belong to the course module whose context the capabilities were checked in.
if (!booking_option_form_ids_match_cm($cm, $optionid, $bookingid, $copyoptionid)) {
    throw new moodle_exception('invalidcontext', 'error');
}

// For each option date create a new option: split the option into one option per date.
if ($createfromoptiondates === 1 && !empty($optionid)) {
    // The options menu shows the entry only with this capability, the rights for own options are not enough.
    option_edit_access::require_split_option((int)$cmid);

    $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
    if (!booking_option::can_be_split_into_optiondates($settings)) {
        redirect(
            $returnurl,
            get_string('createoptionsfromoptiondatenotpossible', 'mod_booking'),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }

    if ($confirm === 1) {
        // The split changes data, so it is only done with the sesskey of the confirmation button.
        require_sesskey();
        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $newoptionids = $option->create_booking_options_from_optiondates();
        redirect(
            $returnurl,
            get_string('createoptionsfromoptiondatedone', 'mod_booking', count($newoptionids) + 1),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    // Ask first: the split cannot be undone.
    $PAGE->set_url(new moodle_url(
        '/mod/booking/editoptions.php',
        ['id' => $cmid, 'optionid' => $optionid, 'createfromoptiondates' => 1, 'returnurl' => $returnurl]
    ));
    $PAGE->set_title(get_string('createoptionsfromoptiondate', 'mod_booking'));

    $dates = array_values(array_filter($settings->sessions, fn($session) => !empty($session->id)));
    $info = (object)[
        'title' => format_string($settings->get_title_with_prefix()),
        'firstdate' => dates_handler::prettify_optiondates_start_end(
            (int)$dates[0]->coursestarttime,
            (int)$dates[0]->courseendtime,
            current_language()
        ),
        'count' => count($dates) - 1,
    ];
    $message = get_string('confirmoptioncreation', 'mod_booking')
        . html_writer::span(get_string('confirmoptioncreationinfo', 'mod_booking', $info), 'd-block mt-2');

    // Warn, but do not block: the bookings stay on this option, which keeps only its first date.
    $answers = singleton_service::get_instance_of_booking_answers($settings);
    $bookings = count($answers->get_usersonlist()) + count($answers->get_usersonwaitinglist())
        + count($answers->get_usersreserved());
    if ($bookings > 0) {
        $message .= html_writer::span(
            get_string('confirmoptioncreationbookings', 'mod_booking', $bookings),
            'd-block alert alert-warning mt-3 mb-0'
        );
    }

    $confirmurl = new moodle_url('/mod/booking/editoptions.php', [
        'id' => $cmid,
        'optionid' => $optionid,
        'createfromoptiondates' => 1,
        'confirm' => 1,
        'sesskey' => sesskey(),
        'returnurl' => $returnurl,
    ]);

    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        $message,
        $confirmurl,
        $returnurl,
        ['confirmtitle' => get_string('createoptionsfromoptiondate', 'mod_booking')]
    );
    echo $OUTPUT->footer();
    die();
}

// New code.
$params = [
    'cmid' => $cmid,
    'id' => $optionid, // In the context of option_form class, id always refers to optionid.
    'optionid' => $optionid, // Just kept on for legacy reasons.
    'bookingid' => $bookingid,
    'copyoptionid' => $copyoptionid,
    'returnurl' => $returnurl,
];

// In this example the form has arguments ['arg1' => 'val1'].
$form = new mod_booking\form\option_form(null, null, 'post', '', [], true, $params);
// Set the form data with the same method that is called when loaded from JS.
// It should correctly set the data for the supplied arguments.
$form->set_data_for_dynamic_submission();

echo $OUTPUT->header();

if (!empty($optionid)) {
    $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
    echo html_writer::div(
        get_string('youareediting', 'mod_booking', $settings->get_title_with_prefix()),
        'alert alert-info editoption-youareediting-alert'
    );
    if (!wb_payment::pro_version_is_activated()) {
        echo html_writer::div(get_string('optionformconfiggetpro', 'mod_booking'), 'small mt-2');
    }
}

// Render the form in a specific container, there should be nothing else in the same container.
echo html_writer::div($form->render(), '', ['id' => 'editoptionsformcontainer']);
$PAGE->requires->js_call_amd('mod_booking/dynamiceditoptionform', 'init', $params);

echo $OUTPUT->footer();
