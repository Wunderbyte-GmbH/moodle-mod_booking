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
 * Add dates to option.
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Bernhard Fischer, Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_booking\bo_availability\bo_info;
use mod_booking\booking_option;
use mod_booking\local\connectedcourse;
use mod_booking\local\override_user_field;
use mod_booking\local\customform_prefill;
use mod_booking\output\bookingoption_description;
use mod_booking\singleton_service;

require_once(__DIR__ . '/../../config.php'); // phpcs:ignore moodle.Files.RequireLogin.Missing
require_once($CFG->dirroot . '/mod/booking/locallib.php');

global $DB, $PAGE, $OUTPUT, $USER;

// We do not want to check login here...
// ...as this page should also be available for not logged in users!

$cmid = required_param('cmid', PARAM_INT); // Course Module ID.
$optionid = required_param('optionid', PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);

$returnto = optional_param('returnto', '', PARAM_ALPHA);
$returnurl = optional_param('returnurl', '', PARAM_URL);
$redirecttocourse = optional_param('redirecttocourse', 0, PARAM_INT);
$justbooked = optional_param('justbooked', 0, PARAM_INT);
$forcelogin = optional_param('forcelogin', 0, PARAM_INT);

$cvpwd = optional_param('cvpwd', '', PARAM_TEXT);
$cvfield = optional_param('cvfield', '', PARAM_TEXT);


// The booking instance is the one of the option, whatever course module the link names: all rights
// on this page are checked in the instance the option belongs to.
$optioncmid = booking_option::get_cmid_from_optionid_before_login((int)$optionid);
if (!empty($optioncmid)) {
    $cmid = $optioncmid;
}

$modcontext = context_module::instance($cmid);
$syscontext = context_system::instance();

// A foreign userid param is only respected for users who may book for others.
// The bookforothers capability matches the enforcement in booking_bookit.
if (
    $userid != $USER->id
    && !has_capability('mod/booking:updatebooking', $modcontext)
    && !has_capability('mod/booking:bookforothers', $modcontext)
) {
    $userid = $USER->id;
}
$overridefield = new override_user_field($cmid);
if ($overridefield->password_is_valid($cvpwd)) {
    $overridefield->set_userprefs($cvfield, $userid);
}

$PAGE->set_context($syscontext);

$url = new moodle_url('/mod/booking/optionview.php', ['cmid' => $cmid, 'optionid' => $optionid]);
$PAGE->set_url($url);

// Where a user who has to log in first returns to afterwards. $PAGE->url only holds cmid and
// optionid, so the redirecttocourse flag of the login button has to be added again: without it
// the user would stay on this page after login instead of being sent on to the course.
$loginreturnurl = new moodle_url($url);
if ($redirecttocourse === 1) {
    $loginreturnurl->param('redirecttocourse', 1);
}

// A login button on a booking option (the bo_availability isloggedin condition) links here with
// forcelogin=1 so clicking it sends a logged-out user to the login page and back to this option
// afterwards. This click is the correct moment to set $SESSION->wantsurl - unlike writing the
// session while rendering a whole list of cards, where every card would overwrite it and a plain
// login would jump to the last one rendered.
// require_login() is not enough here: a guest counts as logged in, and with autologinguests a
// logged-out visitor is silently turned into a guest, so the same page would be shown again.
if ($forcelogin) {
    bo_info::force_real_login($loginreturnurl);
}

// Another plugin can keep the option from being shown, e.g. while its provider is not published. The page then tells
// nothing about it, not even the title.
if (!booking_option::is_shown_to_user($optionid, isguestuser() ? 0 : (int)$USER->id)) {
    $PAGE->set_title(get_string('optionnotshown', 'mod_booking'));
    $PAGE->set_pagelayout('base');
    header('HTTP/1.1 404 Not Found');
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('optionnotshown', 'mod_booking'), \core\output\notification::NOTIFY_INFO, false);
    if (!isloggedin() || isguestuser()) {
        // Who may see it, e.g. because of a booking, gets there by logging in.
        echo html_writer::link(new moodle_url($url, ['forcelogin' => 1]), get_string('login'), ['class' => 'btn btn-secondary']);
    }
    echo $OUTPUT->footer();
    exit;
}

$booking = singleton_service::get_instance_of_booking_by_cmid($cmid);
$settings = singleton_service::get_instance_of_booking_option_settings($optionid);
$ba = singleton_service::get_instance_of_booking_answers($settings);
$bausersonlist = $ba->get_usersonlist();
$courseid = $settings->courseid;

// Booked users are sent on to the course after login - unless the course is hidden for them.
if (
    $redirecttocourse === 1
    && isset($bausersonlist[$USER->id])
    && connectedcourse::can_user_see_connected_course((int)$courseid, $USER->id)
) {
    $url = new moodle_url('/course/view.php', ['id' => $courseid]);
    redirect($url->out());
}

if ($settings && !empty($settings->id)) {
    if ($userid == $USER->id || $userid == 0) {
        $user = $USER;
    } else {
        $user = singleton_service::get_instance_of_user($userid);
    }

    $ba = singleton_service::get_instance_of_booking_answers($settings);

    if (isloggedin() && !isguestuser() && customform_prefill::is_enabled()) {
        // Prefill belongs to the buy-for target user (matches the cashier customform storage).
        customform_prefill::prefill_from_request($settings, (int)$user->id);
    }

    // Central access rule, shared with the option title link in bookingoptions_wbtable.
    // Booked users (booked, waiting list, reserved) can always see their own booking's details.
    // Access is always judged for the VIEWER, even when the buy-for target is someone else.
    if (!booking_option::can_view_option_details($optionid, (int)$USER->id)) {
        // Not logged in (or guest): send the user to the login page. Guests pass require_login(),
        // so they would get a missing capability error below instead of the login form.
        bo_info::force_real_login($loginreturnurl);

        require_capability('mod/booking:view', $modcontext);
    }

    // If the user is logged-in, we check if (s)he has accepted the site policy.
    if (isloggedin() && !isguestuser()) {
        $currentpolicyversionids = \tool_policy\api::get_current_versions_ids();
        if (!empty($currentpolicyversionids)) {
            foreach ($currentpolicyversionids as $currentpolicyversionid) {
                if (\tool_policy\api::get_agreement_optional($currentpolicyversionid)) {
                    continue;
                }
                $acceptance = \tool_policy\api::get_user_version_acceptance($USER->id, $currentpolicyversionid);
                if (empty($acceptance)) {
                    // If the user did not yet accept, we redirect to the policy page.
                    $policyurl = new moodle_url('/admin/tool/policy/index.php', ['returnurl' => $url]);
                    redirect($policyurl);
                }
            }
        }
    }

    $PAGE->set_title(format_string($settings->get_title_with_prefix()));
    $PAGE->set_pagelayout('base');

    if ($justbooked) {
        \core\notification::success(get_string('slot_justbooked_notification', 'mod_booking'));
    }


    echo $OUTPUT->header();
    // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
    // TODO: The following lines change the context of the PAGE object...
    // ... and have therefore to be called after printing the header.
    // This needs to be fixed.

    $output = $PAGE->get_renderer('mod_booking');
    $data = new bookingoption_description($settings->id, null, MOD_BOOKING_DESCRIPTION_OPTIONVIEW, true, null, $user, true);
    $data->returnurl = $returnurl ?? false;

    // The isinvisible check ONLY checks the "real" invisible option, not the "visible only with direct link".
    // As the option here is only possible with direct link, we don't need to check this.


    if ($data->is_invisible()) {
        // If the user does have the capability to see invisible options...
        if (has_capability('mod/booking:canseeinvisibleoptions', $modcontext)) {
            // ... then show it.
            echo $output->render_bookingoption_description_view($data);
        } else {
            // User is not entitled to see invisible options.
            echo get_string('invisibleoption:notallowed', 'mod_booking');
        }
    } else {
        echo $output->render_bookingoption_description_view($data);
    }

    if (array_key_exists('local_shopping_cart', \core_plugin_manager::instance()->get_installed_plugins('local'))) {
        $PAGE->requires->js_call_amd('local_shopping_cart/cart', 'buttoninit', [$modalcounter, 'mod_booking']);
    }
} else {
    $url = new moodle_url('/mod/booking/view.php', ['id' => $cmid]);
    redirect($url);
}

echo $OUTPUT->footer();
