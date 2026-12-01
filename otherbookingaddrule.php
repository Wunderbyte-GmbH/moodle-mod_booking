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
 * Add new rule.
 *
 * @package mod_booking
 * @copyright 2016 Andraž Prinčič www.princic.net
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/booking/locallib.php');
require_once('otherbookingaddrule_form.php');

$id = required_param('id', PARAM_INT); // Course Module ID.
$optionid = required_param('optionid', PARAM_INT);
$bookingotherid = optional_param('bookingotherid', 0, PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);

$url = new moodle_url(
    '/mod/booking/otherbookingaddrule.php',
    ['id' => $id, 'optionid' => $optionid, 'bookingotherid' => $bookingotherid]
);
$urlredirect = new moodle_url(
    '/mod/booking/otherbooking.php',
    ['id' => $id, 'optionid' => $optionid]
);
$PAGE->set_url($url);

[$course, $cm] = get_course_and_cm_from_cmid($id);

require_course_login($course, false, $cm);
$groupmode = groups_get_activity_groupmode($cm);

if (!$context = context_module::instance($cm->id)) {
    throw new moodle_exception('badcontext');
}

require_capability('mod/booking:updatebooking', $context);

// The rights were checked in this booking instance, so the option has to be one of its options.
\mod_booking\singleton_service::require_option_of_cm((int)$cm->id, (int)$optionid);

if ($delete == 1) {
    // Only a rule of this option is deleted.
    $DB->delete_records("booking_other", ["id" => $bookingotherid, "optionid" => $optionid]);
    redirect($urlredirect, get_string("deletedrule", "booking"), 5);
}

$PAGE->navbar->add(get_string("otherbookingaddrule", "booking"));
$PAGE->set_title(format_string(get_string("otherbookingaddrule", "booking")));
$PAGE->set_heading(get_string("otherbookingaddrule", "booking"));
$PAGE->set_pagelayout('standard');

$mform = new otherbookingaddrule_form(
    $url->out(false),
    ['bookingotherid' => $bookingotherid, 'optionid' => $optionid]
);

if ($mform->is_cancelled()) {
    // Handle form cancel operation, if cancel button is present on form.
    redirect($urlredirect, '', 0);
    die();
} else if ($data = $mform->get_data()) {
    // Add new record.
    $bookingother = new stdClass();
    $bookingother->id = $data->bookingotherid;
    $bookingother->optionid = $optionid;
    $bookingother->otheroptionid = (int) $data->otheroptionid;
    $bookingother->userslimit = $data->userslimit;

    if ($bookingother->id > 0) {
        // Only a rule of this option is changed.
        if (!$DB->record_exists('booking_other', ['id' => $bookingother->id, 'optionid' => $optionid])) {
            throw new moodle_exception('invalidrecord', 'error', '', 'booking_other');
        }
        $DB->update_record("booking_other", $bookingother);
    } else {
        $DB->insert_record("booking_other", $bookingother);
    }

    redirect($urlredirect, get_string('otherbookingsuccessfullysaved', 'booking'), 5);
} else {
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string("otherbookingaddrule", "booking"), 3, 'helptitle', 'uniqueid');

    $defaultvalues = new stdClass();
    if ($bookingotherid > 0) {
        // Only a rule of this option is shown.
        $defaultvalues = $DB->get_record('booking_other', ['id' => $bookingotherid, 'optionid' => $optionid], '*', MUST_EXIST);
        // Must not use course module id here but id of booking_other table.
        $defaultvalues->bookingotherid = $bookingotherid;
        unset($defaultvalues->id);
    }

    // Processed if form submitted data not validated and form should be redisplayed or first form-display.
    $mform->set_data($defaultvalues);
    $mform->display();
}

echo $OUTPUT->footer();
