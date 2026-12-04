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
 * Manage bookings for a booking option
 *
 * @package     mod_booking
 * @copyright   2021 Wunderbyte GmbH <info@wunderbyte.at>
 * @author      David Bogner
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_booking\bo_availability\conditions\customform;
use mod_booking\booking_answers\booking_answers;
use mod_booking\booking_option;
use mod_booking\local\certificate_conditions\certificate_conditions;
use mod_booking\local\report_access;
use mod_booking\option\fields\sharedplaces;
use mod_booking\output\booked_users;
use mod_booking\output\eventslist;
use mod_booking\singleton_service;
use mod_booking\subbookings\additional_persons;

require_once(__DIR__ . '/../../config.php'); // phpcs:ignore moodle.Files.RequireLogin.Missing
require_once($CFG->dirroot . '/mod/booking/locallib.php');
require_once("{$CFG->libdir}/tablelib.php");
require_once("{$CFG->dirroot}/mod/booking/classes/all_userbookings.php");
require_once("{$CFG->dirroot}/user/profile/lib.php");
require_once($CFG->dirroot . '/rating/lib.php');

$id = required_param('id', PARAM_INT); // Course module id.
$optionid = required_param('optionid', PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHANUM);
$confirm = optional_param('confirm', '', PARAM_INT);
$page = optional_param('page', '0', PARAM_INT);
$orderby = optional_param('orderby', 'lastname', PARAM_ALPHANUM);
$orientation = optional_param('orientation', 'L', PARAM_ALPHA);
$pdfsessions = optional_param('pdfsessions', 0, PARAM_INT);
$signinextrasessioncols = optional_param('signinextrasessioncols', -1, PARAM_INT);
$pdftitle = optional_param('pdftitle', 1, PARAM_INT);
$addemptyrows = optional_param('addemptyrows', 0, PARAM_INT);
$includeteachers = optional_param('includeteachers', 0, PARAM_INT);
$saveasformat = optional_param('saveasformat', '', PARAM_TEXT);

// Search.
$searchdate = optional_param('searchdate', 0, PARAM_INT);
$searchdateday = optional_param('searchdateday', null, PARAM_INT);
$searchdatemonth = optional_param('searchdatemonth', null, PARAM_INT);
$searchdateyear = optional_param('searchdateyear', null, PARAM_INT);
$searchcompleted = optional_param('searchcompleted', 0, PARAM_INT) - 1;
$searchwaitinglist = optional_param('searchwaitinglist', 0, PARAM_INT) - 1;

// Params from view.php.
$searchtext = optional_param('searchtext', '', PARAM_TEXT);
$searchlocation = optional_param('searchlocation', '', PARAM_TEXT);
$searchinstitution = optional_param('searchinstitution', '', PARAM_TEXT);
$whichview = optional_param('whichview', '', PARAM_ALPHA);

// Form valus.
$ratingarea = optional_param('ratingarea', '', PARAM_ALPHAEXT);
$scaleid = optional_param('scaleid', '', PARAM_INT);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);
$aggregation = optional_param('aggregate', '', PARAM_INT);
$searching = false;

$urlparams = [];
$urlparams['id'] = $id;
$urlparams['page'] = $page;

$sqlvalues = [];
$addsqlwhere = '';

if ($optionid > 0) {
    $urlparams['optionid'] = $optionid;
    $sqlvalues['optionid'] = $optionid;
}

$timestamp = time();

$urlparams['searchdateday'] = "";
if ($searchdateday > 0) {
    $urlparams['searchdateday'] = $searchdateday;
}

$urlparams['searchdatemonth'] = "";
if (!is_null($searchdatemonth)) {
    $urlparams['searchdatemonth'] = $searchdatemonth;
}

$urlparams['searchdateyear'] = "";
if (!is_null($searchdateyear)) {
    $urlparams['searchdateyear'] = $searchdateyear;
}

$checked = false;
$urlparams['searchdate'] = "";
if ($searchdate == 1) {
    $urlparams['searchdate'] = $searchdate;
    $checked = true;
    $beginofday = strtotime("{$urlparams['searchdateday']}-{$urlparams['searchdatemonth']}-{$urlparams['searchdateyear']}");
    $endofday = strtotime("tomorrow", $beginofday) - 1;
    $addsqlwhere .= " AND ba.timecreated BETWEEN :beginofday AND :endofday";
    $sqlvalues['beginofday'] = $beginofday;
    $sqlvalues['endofday'] = $endofday;
    $searching = true;
}

$urlparams['searchcompleted'] = "";
if ($searchcompleted > -1) {
    $urlparams['searchcompleted'] = $searchcompleted + 1;
    $sqlvalues['completed'] = $searchcompleted;
    $addsqlwhere .= ' AND ba.completed = :completed ';
    $searching = true;
}

$urlparams['searchwaitinglist'] = "";
if ($searchwaitinglist > -1) {
    $urlparams['searchwaitinglist'] = $searchwaitinglist + 1;
    $sqlvalues['searchwaitinglist'] = $searchwaitinglist;
    $addsqlwhere .= ' AND ba.waitinglist = :searchwaitinglist ';
    $searching = true;
}

$urlparams['searchtext'] = "";
if (strlen($searchtext) > 0) {
    $urlparams['searchtext'] = $searchtext;
}

$urlparams['searchlocation'] = "";
if (strlen($searchlocation) > 0) {
    $urlparams['searchlocation'] = $searchlocation;
}

$urlparams['searchinstitution'] = "";
if (strlen($searchinstitution) > 0) {
    $urlparams['searchinstitution'] = $searchinstitution;
}

if (!empty($whichview)) {
    $urlparams['whichview'] = $whichview;
} else {
    $urlparams['whichview'] = 'showactive';
}

if ($action !== '') {
    $urlparams['action'] = $action;
}

$baseurl = new moodle_url('/mod/booking/report.php', ['id' => $id, 'optionid' => $optionid]);
$url = new moodle_url('/mod/booking/report.php', $urlparams);
$currenturl = new moodle_url('/mod/booking/report.php', $urlparams);

$PAGE->set_url($url);
$PAGE->requires->js_call_amd('mod_booking/view_actions', 'setup');
$PAGE->force_settings_menu(true);
$PAGE->requires->js_call_amd('mod_booking/signinsheetdownload', 'init');

[$course, $cm] = get_course_and_cm_from_cmid($id);

// Course login (enrolment or guest access) by default; a site login is enough if the
// setting "reportrequirecourselogin" is disabled. The capability checks below still apply.
booking_require_report_login($course, $cm);

// In Moodle 4.0+ we want to turn the instance description off on every page except view.php.
$PAGE->activityheader->disable();

$context = context_module::instance($cm->id);

$bookingoption = singleton_service::get_instance_of_booking_option($cm->id, $optionid);
$bookingoption->urlparams = $urlparams;
$bookingoption->apply_tags();
$bookingoption->get_url_params();
$optionteachers = $bookingoption->get_teachers();

// Paging.
$paging = 100; // Currently hardcoded. We might need a new setting for this in a future release.

// Capability checks. The entry rule lives in \mod_booking\local\report_access
// so it can be unit-tested; $isteacher is still needed by the actions below.
$isteacher = booking_check_if_teacher($bookingoption->option);
report_access::require_report_access((int)$cm->id, (int)$optionid);

// Administrators can switch all links of the site to the Bookings tracker from here (Wunderbyte-GmbH/Wunderbyte-GmbH#2332).
if ($action === 'switchtobookingstracker') {
    require_sesskey();
    \mod_booking\local\bookingstracker\responses_url::switch_site_to_bookingstracker();
    redirect(
        \mod_booking\local\bookingstracker\responses_url::for_option((int)$cm->id, (int)$optionid),
        get_string('switchedtobookingstracker', 'mod_booking'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

// A booking extension can limit the answers the current user may see (e.g. a supervisor who
// only sees their own team). Both the displayed table and its download use $addsqlwhere and
// $sqlvalues, so the restriction only has to be added once, here.
$addsqlwhere .= (new booking_answers())->return_class_for_scope('option')
    ->get_answers_restriction_sql('ba.userid', $optionid, $sqlvalues);

// Trigger report_viewed event.
$event = \mod_booking\event\report_viewed::create(
    ['objectid' => $optionid, 'context' => $context]
);
$event->trigger();

if ($action == 'downloadsigninsheethtml') {
    $pdfoptions = new stdClass();
    $pdfoptions->orientation = $orientation;
    $pdfoptions->orderby = $orderby;
    $pdfoptions->title = $pdftitle;
    $pdfoptions->sessions = $pdfsessions;
    $pdfoptions->extrasessioncols = $signinextrasessioncols;
    $pdfoptions->addemptyrows = $addemptyrows;
    $pdfoptions->includeteachers = $includeteachers;
    $pdfoptions->saveasformat = $saveasformat;
    $pdf = new mod_booking\signinsheet\signinsheet_generator($pdfoptions, $bookingoption);
    $pdf->prepare_html();
    die();
}

if ($action == 'downloadsigninsheet') {
    $pdfoptions = new stdClass();
    $pdfoptions->orientation = $orientation;
    $pdfoptions->orderby = $orderby;
    $pdfoptions->title = $pdftitle;
    $pdfoptions->sessions = $pdfsessions;
    $pdfoptions->extrasessioncols = $signinextrasessioncols;
    $pdfoptions->addemptyrows = $addemptyrows;
    $pdfoptions->includeteachers = $includeteachers;
    $pdf = new mod_booking\signinsheet\signinsheet_generator($pdfoptions, $bookingoption);
    $pdf->download_signinsheet();
    die();
}

if ($action == 'downloadchecklist') {
    $pdf = new mod_booking\checklist\checklist_generator($bookingoption);
    $pdf->generate_pdf();
    die();
}

if (
    $action == 'deletebookingoption' && $confirm == 1 &&
         has_capability('mod/booking:updatebooking', $context) && confirm_sesskey()
) {
             $bookingoption->delete_booking_option();
    redirect("view.php?id=$cm->id");
} else if (
    $action == 'deletebookingoption' && has_capability('mod/booking:updatebooking', $context) &&
         confirm_sesskey()
) {
    echo $OUTPUT->header();
    $confirmarray['action'] = 'deletebookingoption';
    $confirmarray['confirm'] = 1;
    $confirmarray['optionid'] = $optionid;
    $continue = $url;
    $cancel = new moodle_url('/mod/booking/report.php', ['id' => $id, 'optionid' => $optionid]);
    $continue->params($confirmarray);
    $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
    $ba = singleton_service::get_instance_of_booking_answers($settings);
    $booked = booking_answers::count_places($ba->get_usersonlist());
    $title = $settings->get_title_with_prefix();
    if ($booked > 0) {
        $title .= ' (' . get_string('xusersarebooked', 'booking', $booked) . ')';
    }
    echo $OUTPUT->confirm(get_string('confirmdeletebookingoption', 'booking', $title), $continue, $cancel);
    echo $OUTPUT->footer();
    die();
}

// Create title string and add prefix if one exists.
$titlestring = $bookingoption->option->text;
if (!empty($bookingoption->option->titleprefix)) {
    $titlestring = $bookingoption->option->titleprefix . ' - ' . $titlestring;
}

$PAGE->navbar->add(format_string($titlestring));
$PAGE->set_title(format_string($bookingoption->booking->settings->name) . ": " . format_string($titlestring));
$PAGE->set_heading(format_string($course->fullname));

if (
    isset($action) && $action == 'sendpollurlteachers' &&
         has_capability('mod/booking:communicate', $context)
) {
    // Send the Poll URL to the teacher(s).
    $bookingoption->sendmessage_pollurlteachers();

    $url->remove_params('action');
    redirect($url, get_string('allmailssend', 'booking'), 5);
}

$bookingoption->option->courseurl = new moodle_url(
    '/course/view.php',
    ['id' => $bookingoption->option->courseid]
);
$bookingoption->option->urltitle = $DB->get_field(
    'course',
    'shortname',
    ['id' => $bookingoption->option->courseid]
);
$bookingoption->option->cmid = $cm->id;
$bookingoption->option->autoenrol = $bookingoption->booking->settings->autoenrol;

$tableallbookings = new \mod_booking\all_userbookings('mod_booking_all_users_sort_new', $bookingoption, $cm, $optionid);

// Bugfix: Replace special characters to prevent errors.
$filename = str_replace(' ', '_', $titlestring ?? ''); // Replaces all spaces with underscores.
$filename = preg_replace('/[^A-Za-z0-9\_]/', '', $filename); // Removes special chars.
$filename = preg_replace('/\_+/', '_', $filename); // Replace multiple underscores with exactly one.
$filename = format_string($filename);
$sheetname = $filename; // Use the same name for the sheet as for the file.

$tableallbookings->is_downloading($download, $filename, $sheetname);

// Remove page number from url otherwise empty results are shown when searching via first/lastname letters.
$tablebaseurl = $currenturl;
$tablebaseurl->remove_params('page');
$tableallbookings->define_baseurl($tablebaseurl);
$tableallbookings->sortable(true, 'firstname');
if (has_capability('mod/booking:downloadresponses', $context)) {
    $tableallbookings->is_downloadable(true);
} else {
    $tableallbookings->is_downloadable(false);
}
$tableallbookings->show_download_buttons_at([TABLE_P_BOTTOM]);
$tableallbookings->no_sorting('selected');
$tableallbookings->no_sorting('rating');
$tableallbookings->no_sorting('indexnumber');
$tableallbookings->no_sorting('certificate');
$tableallbookings->no_sorting('allusercertificates');
$tableallbookings->no_sorting('ticket');

if (!$tableallbookings->is_downloading()) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
        // Submit buttons of the form below the report table. We only need to know if one of them was pressed.
        $generaterecnum = optional_param('generaterecnum', '', PARAM_TEXT);
        $deleteusersactivitycompletion = optional_param('deleteusersactivitycompletion', '', PARAM_TEXT);
        $deleteusers = optional_param('deleteusers', '', PARAM_TEXT);
        $subscribetocourse = optional_param('subscribetocourse', '', PARAM_TEXT);
        $sendpollurl = optional_param('sendpollurl', '', PARAM_TEXT);
        $sendcustommsg = optional_param('sendcustommsg', '', PARAM_TEXT);
        $activitycompletion = optional_param('activitycompletion', '', PARAM_TEXT);
        $postratingsubmit = optional_param('postratingsubmit', '', PARAM_TEXT);
        $sendreminderemail = optional_param('sendreminderemail', '', PARAM_TEXT);
        $booktootherbooking = optional_param('booktootherbooking', '', PARAM_TEXT);
        $transfersubmit = optional_param('transfersubmit', '', PARAM_TEXT);
        $changepresencestatus = optional_param('changepresencestatus', '', PARAM_TEXT);

        // Values submitted with the form.
        $selectoptionid = optional_param('selectoptionid', 0, PARAM_INT);
        $transferoption = optional_param('transferoption', 0, PARAM_INT);
        $selectpresencestatus = optional_param('selectpresencestatus', 0, PARAM_INT);

        // The user checkboxes are submitted as user[][<userid>], a nested array which
        // optional_param_array() cannot process. So we take the values from the
        // data_submitted() API and clean every single user id.
        $allselectedusers = booking_get_selected_userids(data_submitted());

        if ($generaterecnum !== '' && (($isteacher) || has_capability('mod/booking:updatebooking', $context))) {
            booking_generatenewnumbers($bookingoption->booking->settings, $cm->id, $optionid, $allselectedusers);
            redirect($url, get_string('generaterecnumnotification', 'booking'), 5);
        }

        if (
            $deleteusersactivitycompletion !== '' &&
                 has_capability('mod/booking:deleteresponses', $context)
        ) {
            $res = $bookingoption->delete_responses_activitycompletion();

            $data = new stdClass();
            $data->all = count($res);
            $data->del = 0;
            foreach ($res as $value) {
                if ($value == true) {
                    $data->del++;
                }
            }
            redirect($url, get_string('delnotificationactivitycompletion', 'booking', $data), 5);
        }

        // Check when separated groups are activated, all users are same group of current user.
        if (
            !empty($allselectedusers) &&
                groups_get_activity_groupmode($cm) == SEPARATEGROUPS &&
                !has_capability(
                    'moodle/site:accessallgroups',
                    \context_course::instance($course->id)
                )
        ) {
            [$groupsql, $groupparams] = \mod_booking\booking::booking_get_groupmembers_sql(
                $course->id
            );
            $groupusers = $DB->get_fieldset_sql($groupsql, $groupparams);
            $allselectedusers = array_intersect($groupusers, $allselectedusers);
        }

        if (empty($allselectedusers)) {
            redirect(
                $url,
                get_string(
                    'selectatleastoneuser',
                    'booking',
                    $bookingoption->option->howmanyusers
                ),
                5
            );
        }

        if ($deleteusers !== '' && has_capability('mod/booking:deleteresponses', $context)) {
            $res = $bookingoption->delete_responses($allselectedusers);

            $data = new stdClass();

            $data->all = count($res);
            $data->del = 0;
            foreach ($res as $value) {
                if ($value == true) {
                    $data->del++;
                }
            }

            redirect($url, get_string('delnotification', 'booking', $data), 5);
        } else if ($subscribetocourse !== '') {
            // Subscription submitted.
            if ($bookingoption->option->courseid != 0) {
                foreach ($allselectedusers as $selecteduserid) {
                    $bookingoption->enrol_user($selecteduserid, true);
                }
                redirect($url, get_string('userssuccessfullenrolled', 'booking'), 5);
            } else {
                redirect($url, get_string('nocourse', 'booking'), 5);
            }
            die();
        } else if (
            $sendpollurl !== '' &&
                 has_capability('mod/booking:communicate', $context)
        ) {
            // Send the poll URL to all selected users.
            $bookingoption->sendmessage_pollurl($allselectedusers);
            redirect($url, get_string('allmailssend', 'booking'), 5);
        } else if (
            $sendcustommsg !== '' &&
                 has_capability('mod/booking:communicate', $context)
        ) {
            $sendmessageurl = new moodle_url(
                '/mod/booking/sendmessage.php',
                ['id' => $id, 'optionid' => $optionid, 'uids' => implode(',', $allselectedusers)]
            );
            redirect($sendmessageurl);
        } else if (
            $activitycompletion !== '' && (booking_check_if_teacher(
                $bookingoption->option
            ) || has_capability('mod/booking:readresponses', $context))
        ) {
            $bookingoption->toggle_users_completion($allselectedusers);
            // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
            /* booking_activitycompletion($allselectedusers, $bookingoption->booking->settings, $cm->id, $optionid); */
            redirect(
                $url,
                (empty($bookingoption->option->notificationtext) ? get_string(
                    'activitycompletionsuccess',
                    'booking'
                ) : $bookingoption->option->notificationtext),
                5
            );
        } else if (
            $postratingsubmit !== '' && (booking_check_if_teacher(
                $bookingoption->option
            ) || has_capability('moodle/rating:rate', $context))
        ) {
            $allusers = $bookingoption->get_all_users();
            $ratings = [];
            foreach ($allusers as $userid => $user) {
                if (in_array($user->userid, $allselectedusers) && $user->userid != $USER->id) {
                    $rating = new stdClass();
                    $baid = $user->baid;
                    $bookinganswerid = "rating" . $baid;
                    $rating->rateduserid = $user->userid;
                    $rating->itemid = $baid;
                    $rating->rating = optional_param($bookinganswerid, RATING_UNSET_RATING, PARAM_INT);
                    $ratings[$baid] = $rating;
                    // Params valid for all ratings.
                    $params = new stdClass();
                    $params->contextid = $context->id;
                    $params->scaleid = $scaleid;
                    $params->returnurl = $returnurl;
                }
            }
            if (!empty($ratings)) {
                booking_rate($ratings, $params);
                redirect(
                    $url,
                    (empty($bookingoption->option->notificationtext) ? get_string(
                        'ratingsuccessful',
                        'booking'
                    ) : $bookingoption->option->notificationtext),
                    5
                );
            }
        } else if (
            $sendreminderemail !== '' &&
                 has_capability('mod/booking:communicate', $context)
        ) {
            // Send a custom reminder email.
            $bookingoption->sendmessage_notification(MOD_BOOKING_MSGPARAM_REPORTREMINDER, $allselectedusers);

            redirect($url, get_string('sendreminderemailsuccess', 'booking'), 5);
        } else if (
            $booktootherbooking !== '' && (booking_check_if_teacher(
                $bookingoption->option
            ) || has_capability('mod/booking:readresponses', $context))
        ) {
            if (empty($selectoptionid)) {
                redirect($url, get_string('selectoptionid', 'booking'), 5);
            }

            if (
                count($allselectedusers) > $bookingoption->calculate_how_many_can_book_to_other(
                    $selectoptionid
                )
            ) {
                redirect(
                    $url,
                    get_string(
                        'toomuchusersbooked',
                        'booking',
                        $bookingoption->calculate_how_many_can_book_to_other(
                            $selectoptionid
                        )
                    ),
                    5
                );
            }

            $connectedbooking = $DB->get_record(
                "booking",
                ['conectedbooking' => $bookingoption->booking->settings->id],
                'id',
                IGNORE_MULTIPLE
            );

            $tmpcmid = $DB->get_record_sql(
                "SELECT cm.id FROM {course_modules} cm
                    JOIN {modules} md ON md.id = cm.module
                    JOIN {booking} m ON m.id = cm.instance
                    WHERE md.name = 'booking' AND cm.instance = ?",
                [$connectedbooking->id]
            );
            $tmpbooking = singleton_service::get_instance_of_booking_option($tmpcmid->id, $selectoptionid);

            foreach ($allselectedusers as $value) {
                $user = new stdClass();
                $user->id = $value;
                if (!$tmpbooking->user_submit_response($user, $optionid, 0, 0, MOD_BOOKING_VERIFIED)) {
                    redirect($url, get_string('bookingfulldidntregister', 'mod_booking'), 5);
                }
            }

            redirect($url, get_string('userssuccessfullybooked', 'booking'), 5);
        } else if ($transfersubmit !== '') {
            if (empty($transferoption)) {
                redirect($url, get_string('selectanoption', 'mod_booking'), 5);
            }
            $result = $bookingoption->transfer_users_to_otheroption(
                $transferoption,
                $allselectedusers
            );
            if ($result->success) {
                redirect($url, get_string('transfersuccess', 'mod_booking', $result), 5);
            } else {
                $output = '<br>';
                if (!empty($result->no)) {
                    foreach ($result->no as $user) {
                        $output .= $user->firstname . " $user->lastname <br>";
                    }
                }
                redirect($url, get_string('transferproblem', 'mod_booking', $output), 5, 'error');
            }
        } else if (
            $changepresencestatus !== '' && (booking_check_if_teacher(
                $bookingoption->option
            ) || has_capability('mod/booking:readresponses', $context))
        ) {
            // Change presence status.
            if (empty($allselectedusers)) {
                redirect(
                    $url,
                    get_string(
                        'selectatleastoneuser',
                        'booking',
                        $bookingoption->option->howmanyusers
                    ),
                    5
                );
            }
            if (empty($selectpresencestatus)) {
                redirect($url, get_string('selectpresencestatus', 'booking'), 5);
            }
            $bookingoption->changepresencestatus($allselectedusers, $selectpresencestatus);
            redirect($url, get_string('userssucesfullygetnewpresencestatus', 'booking'), 5);
        }
    }

    $columns = [];
    $headers = [];

    $columns[] = 'selected';
    $headers[] = '<input type="checkbox" id="usercheckboxall" name="selectall" value="0" aria-label="' .
        s(get_string('selectallusers', 'mod_booking')) . '" />';

    $responsesfields = explode(',', $bookingoption->booking->settings->responsesfields);
    [$addquoted, $addquotedparams] = $DB->get_in_or_equal($responsesfields);

    $userprofilefields = $DB->get_records_select(
        'user_info_field',
        'id > 0 AND shortname ' . $addquoted,
        $addquotedparams,
        'id',
        'id, shortname, name'
    );

    $optionhascertificate = !empty(booking_option::get_value_of_json_by_key($optionid, 'certificate'));
    $optionistargetedbycondition = certificate_conditions::option_is_targeted_by_condition((int)$optionid);
    $optionhasissuedcertificates = false;
    if (class_exists('tool_certificate\certificate')) {
        $databasetype = $DB->get_dbfamily();
        switch ($databasetype) {
            case 'postgres':
                $existssql = "
                    SELECT 1
                      FROM {tool_certificate_issues} tci
                     WHERE (tci.data::jsonb ->> 'bookingoptionid') ~ '^[0-9]+$'
                       AND (tci.data::jsonb ->> 'bookingoptionid')::int = :optionid
                ";
                $optionhasissuedcertificates = $DB->record_exists_sql($existssql, ['optionid' => (int)$optionid]);
                break;
            case 'mysql':
                $existssql = "
                    SELECT 1
                      FROM {tool_certificate_issues} tci
                     WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(tci.data, '$.bookingoptionid')) AS UNSIGNED) = :optionid
                ";
                $optionhasissuedcertificates = $DB->record_exists_sql($existssql, ['optionid' => (int)$optionid]);
                break;
        }
    }
    $showcertificatecolumns = $optionhascertificate || $optionistargetedbycondition || $optionhasissuedcertificates;

    foreach ($responsesfields as $value) {
        switch ($value) {
            case 'completed':
                $columns[] = 'completed';
                $headers[] = get_string('completed', 'mod_booking');
                break;
            case 'status':
                $columns[] = 'status';
                $headers[] = get_string('presence', 'mod_booking');
                break;
            case 'rating':
                if ($bookingoption->booking->settings->assessed != RATING_AGGREGATE_NONE) {
                    $columns[] = 'rating';
                    $headers[] = get_string('rating', 'core_rating');
                }
                break;
            case 'numrec':
                if ($bookingoption->booking->settings->numgenerator) {
                    $columns[] = 'numrec';
                    $headers[] = get_string('numrec', 'mod_booking');
                }
                break;
            case 'fullname':
                $columns[] = 'fullname';
                $headers[] = get_string('fullname', 'mod_booking');
                break;
            case 'timecreated':
                $columns[] = 'timecreated';
                $headers[] = get_string('timecreated', 'mod_booking');
                break;
            case 'timebooked':
                $columns[] = 'timebooked';
                $headers[] = get_string('bookingdate', 'mod_booking');
                break;
            case 'institution':
                $columns[] = 'institution';
                if (empty($bookingoption->booking->settings->lblinstitution)) {
                    $headers[] = get_string('institution', 'booking');
                } else {
                    $headers[] = $bookingoption->booking->settings->lblinstitution;
                }
                break;
            case 'notes':
                $columns[] = 'notes';
                $headers[] = get_string('notes', 'mod_booking');
                break;
            case 'city':
                $columns[] = 'city';
                $headers[] = get_string('city');
                break;
            case 'department':
                $columns[] = 'department';
                $headers[] = get_string('department');
                break;
            case 'waitinglist':
                if (
                    !empty($bookingoption->option->waitforconfirmation)
                    || $bookingoption->option->limitanswers == 1
                    // Also check for "-1" as maxoverbooking "-1" means unlimited waiting list.
                    && ($bookingoption->option->maxoverbooking > 0 || $bookingoption->option->maxoverbooking == -1)
                ) {
                    $columns[] = 'waitinglist';
                    $headers[] = get_string('searchwaitinglist', 'mod_booking');
                }
                break;
            case 'userpic':
                $columns[] = 'userpic';
                $headers[] = get_string('userpic');
                break;
            case 'places':
                $columns[] = 'places';
                $headers[] = get_string('places', 'mod_booking');
                break;
            case 'indexnumber':
                $columns[] = 'indexnumber';
                $headers[] = get_string('indexnumber', 'mod_booking');
                break;
            case 'price': // This is only possible, if local shoppingcart is installed.
                $columns[] = 'price';
                $headers[] = get_string('price', 'mod_booking');
                $columns[] = 'currency';
                $headers[] = get_string('currency', 'local_shopping_cart');
                break;
            case 'email':
                $columns[] = 'email';
                $headers[] = get_string('email', 'mod_booking');
                break;
            case 'certificate':
                if ($showcertificatecolumns) {
                    $headers[] = get_string('certificatecolheader', 'mod_booking');
                    $columns[] = 'certificate';
                }
                break;
            case 'allusercertificates':
                if ($showcertificatecolumns) {
                    $headers[] = get_string('allusercertificates', 'mod_booking');
                    $columns[] = 'allusercertificates';
                }
                break;
            case 'ticket':
                if (\mod_booking\local\ticket\ticket_manager::is_enabled()) {
                    $headers[] = get_string('ticketbutton', 'mod_booking');
                    $columns[] = 'ticket';
                }
                break;
            case 'completeddate':
                $headers[] = get_string('completeddate', component: 'mod_booking');
                $columns[] = 'completeddate';
                break;
        }
    }
    $customfields = '';
    if ($userprofilefields) {
        foreach ($userprofilefields as $profilefield) {
            $columns[] = "cust" . strtolower($profilefield->shortname);
            $headers[] = format_string($profilefield->name);
            $customfields .= ", (SELECT " . $DB->sql_concat('uif.datatype', "'|'", 'uid.data') . " as custom
                FROM {user_info_data} uid
                LEFT JOIN {user_info_field}  uif ON uid.fieldid = uif.id
                WHERE userid = ba.userid
                AND uif.shortname = '{$profilefield->shortname}') AS cust" .
                     strtolower($profilefield->shortname);
        }
    }

    // Add responses from forms.
    $settings = singleton_service::get_instance_of_booking_option_settings((int)$optionid);
    $customform = customform::return_formelements($settings);

    foreach ($customform as $counter => $customformfield) {
        if ($customformfield->formtype === 'enrolusersaction') {
            $columns[] = 'enrollink';
            $headers[] = get_string('enrollink', 'booking');
            $tableallbookings->no_sorting('enrollink');
            $columns[] = 'enrollinkreceivedfrom';
            $headers[] = get_string('enrollinkreceivedfrom', 'mod_booking');
            $tableallbookings->no_sorting('enrollinkreceivedfrom');
        }

        $formfieldid = (int)($customformfield->elementid ?? $counter);
        $label = !empty($customformfield->label) ? $customformfield->label : 'label_' . $formfieldid;
        $columns[] = 'formfield_' . $formfieldid;
        $headers[] = format_string($label);
        $tableallbookings->no_sorting('formfield_' . $formfieldid);
    }

    if (booking_option::get_value_of_json_by_key($optionid, 'slot_enabled')) {
        $columns[] = 'slotstarttime';
        $headers[] = get_string('starttime', 'mod_booking');
        $columns[] = 'slotendtime';
        $headers[] = get_string('endtime', 'mod_booking');
        $columns[] = 'slotnumslots';
        $headers[] = get_string('slot_report_numslots', 'mod_booking');
        $columns[] = 'slotteachers';
        $headers[] = get_string('slot_report_teachers', 'mod_booking');
        $columns[] = 'slotprice';
        $headers[] = get_string('slot_report_price', 'mod_booking');
        if (has_capability('mod/booking:updatebooking', $context)) {
            $columns[] = 'moveslot';
            $headers[] = get_string('slot_move_action', 'mod_booking');
        }
    }

    // The persons of the additional person subbookings.
    if (additional_persons::option_has_additional_persons((int)$optionid)) {
        $columns[] = 'additionalpersons';
        $headers[] = get_string('additionalpersons', 'mod_booking');
        $tableallbookings->no_sorting('additionalpersons');
    }

    $strbooking = get_string("modulename", "booking");
    $strbookings = get_string("modulenameplural", "booking");
    $strresponses = get_string("responses", "booking");
    if (
        groups_get_activity_groupmode($cm) == SEPARATEGROUPS &&
            !has_capability('moodle/site:accessallgroups', \context_course::instance($course->id))
    ) {
        [$groupsql, $groupparams] = \mod_booking\booking::booking_get_groupmembers_sql(
            $course->id
        );
        $addsqlwhere .= " AND u.id IN ($groupsql)";
        $sqlvalues = array_merge($sqlvalues, $groupparams);
    }

    $mainuserfields = \core_user\fields::for_name()->get_sql('u')->selects;
    $mainuserfields = trim($mainuserfields, ', ');

    if (class_exists('local_shopping_cart\shopping_cart')) {
        $shoppingcartfields = ",
            s2.price price,
            s2.currency currency ";
        $shoppingcartfrom = "
            LEFT JOIN (
                SELECT sch.itemid, sch.price, sch.userid, sch.currency, sch.timecreated
                FROM {local_shopping_cart_history} sch
                JOIN (
                    SELECT userid, MAX(timecreated) AS timecreated
                    FROM {local_shopping_cart_history}
                    WHERE itemid = :shitemid1
                    AND componentname = 'mod_booking'
                    AND paymentstatus = 2
                    GROUP BY userid
                ) latest
                ON sch.userid = latest.userid AND sch.timecreated = latest.timecreated
                WHERE itemid = :shitemid2
                AND componentname LIKE 'mod_booking'
                AND paymentstatus = 2
            ) AS s2 ON s2.itemid = ba.optionid AND s2.userid = ba.userid ";
        $sqlvalues['shitemid1'] = $sqlvalues['optionid'];
        $sqlvalues['shitemid2'] = $sqlvalues['optionid'];
    } else {
        $shoppingcartfields = "";
        $shoppingcartfrom = "";
    }
    if (class_exists('tool_certificate\certificate')) {
        $certificatefields = ", cert.certificate";
        $databasetype = $DB->get_dbfamily();
        switch ($databasetype) {
            case 'postgres':
                $certificatefrom = "
                LEFT JOIN (
                    SELECT
                        tci.userid,
                        (tci.data::jsonb ->> 'bookingoptionid')::int AS optionid,
                        json_agg(
                            json_build_object(
                                'id', tci.id,
                                'code', tci.code,
                                'expires', tci.expires,
                                'timecreated', timecreated
                            )
                        ) AS certificate
                    FROM
                        {tool_certificate_issues} tci
                    GROUP BY
                        tci.userid, optionid
                ) cert ON cert.optionid = ba.optionid AND cert.userid = ba.userid
                ";

                break;
            case 'mysql':
                    $certificatefrom = "
                    LEFT JOIN (
                        SELECT
                            tci.userid,
                            CAST(JSON_UNQUOTE(JSON_EXTRACT(tci.data, '$.bookingoptionid')) AS UNSIGNED) AS optionid,
                            JSON_ARRAYAGG(
                                JSON_OBJECT(
                                    'id', tci.id,
                                    'code', tci.code,
                                    'expires', tci.expires,
                                    'timecreated', tci.timecreated
                                )
                            ) AS certificate
                        FROM
                            {tool_certificate_issues} tci
                        GROUP BY
                            tci.userid, optionid
                    ) cert ON cert.optionid = ba.optionid AND cert.userid = ba.userid
                    ";
                break;
            default:
                throw new \moodle_exception('Unsupported database type for JSON key extraction.');
        }
    } else {
            $certificatefields = "";
            $certificatefrom = "";
    }

    // ALL USERS.
    $fields = 'ba.id, ' . $mainuserfields . ',
            ba.optionid,
            u.username,
            u.institution,
            u.city,
            u.department,
            u.email,
            ba.completed,
            ba.status,
            ba.timecreated,
            ba.timebooked,
            ba.userid,
            ba.waitinglist,
            ba.notes,
            ba.startdate,
            ba.enddate,
            ba.json,
            ba.places,
            ba.completeddate,
            \'\' otheroptions,
            ba.numrec' . $customfields . $shoppingcartfields . $certificatefields;
    $from = ' {booking_answers} ba
            JOIN {user} u ON u.id = ba.userid
            JOIN {booking_options} bo ON bo.id = ba.optionid
            LEFT JOIN {booking_options} otherbookingoption ON otherbookingoption.id = ba.frombookingid ' . $shoppingcartfrom
            . $certificatefrom;

    // With the shared places feature, we get more than one option.
    // Therefore, we use IN.
    // First, we see if this option shares with any other option.
    $spinorequal = sharedplaces::return_shared_places_where_sql($optionid, $sqlvalues);
    $where = " ba.optionid $spinorequal ";
    $where .= ' AND ba.waitinglist < 2 ' . $addsqlwhere;

    $tableallbookings->set_sql($fields, $from, $where, $sqlvalues);

    // Sort order of columns & headers.
    $desiredsortorder = ['selected', 'indexnumber', 'userpic'];
    $orderedcol = [];
    $orderedheaders = [];
    $remainingcol = $columns;
    $remaininghead = $headers;
    foreach ($desiredsortorder as $value) {
        $index = array_search($value, $columns);
        if ($index !== false) {
            $orderedcol[] = $value;
            $orderedheaders[] = $headers[$index];
            unset($remainingcol[$index]);
            unset($remaininghead[$index]);
        }
    }
    $remainingcol = array_values($remainingcol);
    $remaininghead = array_values($remaininghead);
    $columns = array_merge($orderedcol, $remainingcol);
    $headers = array_merge($orderedheaders, $remaininghead);

    $tableallbookings->define_columns($columns);
    $tableallbookings->define_headers($headers);

    // ALL USERS - STOP.

    echo $OUTPUT->header();

    echo $OUTPUT->heading(
        html_writer::link(
            new moodle_url('/mod/booking/view.php', ['id' => $cm->id]),
            format_string($bookingoption->booking->settings->name)
        ) . ' > ' .
        html_writer::link(
            new moodle_url(
                '/mod/booking/view.php',
                [
                    'id' => $cm->id,
                    'optionid' => $bookingoption->id,
                    'whichview' => 'showonlyone',
                ]
            ),
            format_string($titlestring),
        ),
        4
    );

    // Deprecation notice: this page will be replaced by the bookings tracker
    // (report2.php). Link to the option scope of the new report.
    $report2url = new moodle_url('/mod/booking/report2.php', ['optionid' => $optionid]);
    echo '<div class="alert alert-warning">'
        . html_writer::tag('p', get_string('report1deprecated', 'mod_booking'))
        . html_writer::tag('p', get_string('report1deprecationwarning', 'mod_booking', $report2url->out(false)));
    // Administrators can switch the whole site to the Bookings tracker; it can be undone in the site administration.
    if (has_capability('moodle/site:config', context_system::instance())) {
        $switchbutton = new single_button(
            new moodle_url('/mod/booking/report.php', [
                'id' => $cm->id,
                'optionid' => $optionid,
                'action' => 'switchtobookingstracker',
                'sesskey' => sesskey(),
            ]),
            get_string('switchtobookingstracker', 'mod_booking'),
            'post',
            single_button::BUTTON_PRIMARY
        );
        $switchbutton->add_confirm_action(get_string('switchtobookingstrackerconfirm', 'mod_booking'));
        echo $OUTPUT->render($switchbutton);
    }
    echo '</div>';

    // We need this on top, so we have the action to download the sign-in-sheet.
    echo '<input name="action" type="hidden" value="downloadsigninsheet">';

    $teachers = [];

    foreach ($bookingoption->teachers as $value) {
        $teachers[] = html_writer::link(
            new moodle_url('/mod/booking/teacher.php', ['teacherid' => $value->userid]),
            "{$value->firstname} {$value->lastname}"
        );
    }

    $isteacherofthisoption = booking_check_if_teacher($bookingoption->settings);

    $linkst = '';
    if (
        has_capability('mod/booking:communicate', $context) ||
             has_capability('mod/booking:updatebooking', $context)
    ) {
        $linkst = [];

        $haspollurl = (!empty($bookingoption->booking->settings->pollurlteachers) ||
            !empty($bookingoption->option->pollurlteachers));

        if (has_capability('mod/booking:communicate', $context) && $haspollurl) {
            $linkst[] = html_writer::link(
                new moodle_url(
                    '/mod/booking/report.php',
                    ['id' => $cm->id, 'optionid' => $optionid, 'action' => 'sendpollurlteachers']
                ),
                (empty($bookingoption->booking->settings->lblsputtname) ? get_string(
                    'sendpollurltoteachers',
                    'booking'
                ) : $bookingoption->booking->settings->lblsputtname),
                []
            );
        }

        $linkst = empty($linkst) ? "" : "(" . implode(", ", $linkst) . ")";
    }

    // Action buttons on top.
    $actionbuttonstop = '';

    // Slot booking options manage their participants per slot, so users cannot be
    // booked here directly. The "book other users" button is therefore hidden.
    $isslotoption = (int)($bookingoption->option->type ?? MOD_BOOKING_OPTIONTYPE_DEFAULT)
        === MOD_BOOKING_OPTIONTYPE_SLOTBOOKING;

    if (
        !$isslotoption &&
        has_capability('mod/booking:bookforothers', $context) &&
                (has_capability('mod/booking:subscribeusers', $context) ||
                $isteacherofthisoption)
    ) {
        $url = new moodle_url(
            '/mod/booking/subscribeusers.php',
            ['id' => $cm->id, 'optionid' => $optionid]
        );
        $actionbuttonstop .= "<span>" .
            html_writer::link($url, '<i class="fa fa-users fa-fw" aria-hidden="true"></i>&nbsp;' .
                get_string('bookotherusers', 'booking'), ['class' => 'btn btn-primary btn-sm me-2']) .
        "</span>";
    }

    if (
        get_config('booking', 'teachersallowmailtobookedusers') && (
        has_capability('mod/booking:updatebooking', $context) ||
        (has_capability('mod/booking:sendmailownoption', $context) && $isteacherofthisoption) ||
        (has_capability('mod/booking:limitededitownoption', $context) && $isteacherofthisoption)
        )
    ) {
        $mailtolink = booking_option::get_mailto_link_for_partipants($optionid);
        if (!empty($mailtolink)) {
            $actionbuttonstop .= "<span>" .
                html_writer::link($mailtolink, '<i class="fa fa-envelope fa-fw" aria-hidden="true"></i>&nbsp;' .
                    get_string('sendmailtoallbookedusers', 'booking'), ['class' => 'btn btn-primary btn-sm me-2']) .
            "</span>";
        }
    }

    if (
        $isslotoption && (
            $isteacherofthisoption
            || is_siteadmin()
            || has_capability('mod/booking:manageslotunavailability', $context)
            || has_capability('mod/booking:updatebooking', $context)
        )
    ) {
        $teacherunavailabilityurl = new moodle_url('/mod/booking/teacherunavailability.php', [
            'id' => $cm->id,
            'optionid' => $optionid,
            'scopeoptionid' => 0,
        ]);
        $actionbuttonstop .= "<span>" .
            html_writer::link(
                $teacherunavailabilityurl,
                '<i class="fa fa-calendar-times-o fa-fw" aria-hidden="true"></i>&nbsp;' .
                get_string('slot_teacher_unavailability', 'mod_booking'),
                ['class' => 'btn btn-primary btn-sm me-2']
            ) .
        "</span>";
    }

    if ($isslotoption) {
        $slotteacherassignmenturl = new moodle_url('/mod/booking/slotteacherassignments.php', [
            'id' => $cm->id,
            'optionid' => $optionid,
        ]);
        $actionbuttonstop .= "<span>" .
            html_writer::link(
                $slotteacherassignmenturl,
                '<i class="fa fa-users fa-fw" aria-hidden="true"></i>&nbsp;' .
                get_string('slot_student_teacher_assignments', 'mod_booking'),
                ['class' => 'btn btn-primary btn-sm me-2']
            ) .
        "</span>";

        $slotcalendarurl = new moodle_url('/mod/booking/slotcalendar.php', [
            'id' => $cm->id,
            'optionid' => $optionid,
        ]);
        $actionbuttonstop .= "<span>" .
            html_writer::link(
                $slotcalendarurl,
                '<i class="fa fa-calendar fa-fw" aria-hidden="true"></i>&nbsp;' .
                get_string('slot_calendar_title', 'mod_booking'),
                ['class' => 'btn btn-primary btn-sm me-2']
            ) .
        "</span>";
    }

    // Button to download signin sheet.
    $actionbuttonstop .=
        '<button class="btn btn-primary btn-sm me-2" id="downloadsigninsheet-top-btn" buttonaction='
        . $bookingoption->booking->settings->toporientation . '>
            <i class="fa fa-download fa-fw" aria-hidden="true"></i>&nbsp;' .
            get_string('signinsheetdownload', 'mod_booking') .
        '</button>';

    echo "<p>" .
             ($bookingoption->option->coursestarttime == 0 ? get_string('datenotset', 'booking') : userdate(
                 $bookingoption->option->coursestarttime,
                 get_string('strftimedatetime', 'langconfig')
             ) . " - " .
             userdate($bookingoption->option->courseendtime, get_string('strftimedatetime', 'langconfig'))) . " | " .
             (empty($bookingoption->booking->settings->lblteachname) ? get_string('teachers', 'booking') . ': ' :
                $bookingoption->booking->settings->lblteachname . ': ') .
                    implode(', ', $teachers) . " {$linkst}</p>";

    echo "<div class='report-actionbuttons-top'>$actionbuttonstop</div>";

    $links = [];

    $links[] = '<a href="#" style="float:right;" id="showHideSearch">' . get_string('search') .
             '</a>';

    echo implode("<br>", $links);

    if ($bookingoption->option->courseid != 0) {
        echo '<br>' . html_writer::start_span('') . get_string('associatedcourse', 'booking') . ': ' . html_writer::link(
            new moodle_url($bookingoption->option->courseurl, []),
            $bookingoption->option->urltitle,
            []
        ) . html_writer::end_span();
    }

    // We call the template render to display how many users are currently reserved.
    $data = new booked_users('option', $optionid, false, false, true);
    $renderer = $PAGE->get_renderer('mod_booking');
    echo $renderer->render_booked_users($data);

    $hidden = "";

    foreach ($urlparams as $key => $value) {
        $arr = ['searchdate', 'searchcompleted'];
        if (!in_array($key, $arr)) {
            $hidden .= '<input value="' . $value . '" type="hidden" name="' . $key . '">';
        }
    }

    $row = new html_table_row(
        [
            get_string('searchdate', "booking"),
            $hidden . html_writer::checkbox(
                'searchdate',
                '1',
                $checked,
                '',
                ['id' => 'searchdate']
            ) .
                 html_writer::select_time('days', 'searchdateday', $timestamp, 5) . ' ' .
                 html_writer::select_time('months', 'searchdatemonth', $timestamp, 5) . ' ' .
                 html_writer::select_time('years', 'searchdateyear', $timestamp, 5),
            "",
            "",
        ]
    );
    $tabledata[] = $row;
    $rowclasses[] = "";

    $row = new html_table_row(
        [
            get_string('completed', 'mod_booking'),
            html_writer::select(
                ['1' => get_string('no', "booking"), '2' => get_string('yes', "booking")],
                'searchcompleted',
                $urlparams['searchcompleted']
            ),
            "",
            "",
        ],
    );
    $tabledata[] = $row;
    $rowclasses[] = "";

    $row = new html_table_row(
        [
            get_string('searchwaitinglist', "booking"),
            html_writer::select(
                ['1' => get_string('no', "booking"), '2' => get_string('yes', "booking")],
                'searchwaitinglist',
                $urlparams['searchwaitinglist']
            ),
            "",
            "",
        ]
    );
    $tabledata[] = $row;
    $rowclasses[] = "";

    $row = new html_table_row(
        [
            "",
            '<div class="singlebutton"><input class="btn btn-primary" type="submit" id="searchButton" value="' .
                get_string('search') . '"></div><div class="singlebutton"><input class="btn btn-secondary" id="buttonclear"
                type="button" value="' . get_string('reset', 'booking') . '"></div>',
            "",
            "",
        ]
    );
    $tabledata[] = $row;
    $rowclasses[] = "";

    $table = new html_table();
    $table->head = ['', '', '', ''];
    $table->data = $tabledata;
    $table->id = "tableSearch";
    if (!$searching) {
        $table->attributes = ['style' => "display: none;"];
    }
    echo html_writer::tag('form', html_writer::table($table));

    echo '<h5>' . get_string('bookedusers', 'booking') . '</h5>';

    $tableallbookings->setup();
    $tableallbookings->query_db($paging, true);
    if (
        $bookingoption->booking->settings->assessed != RATING_AGGREGATE_NONE &&
             !empty($tableallbookings->rawdata)
    ) {
        // Get all bookings from all booking options: only that guarantees correct use of rating.

        $ratingoptions = new stdClass();
        $ratingoptions->context = $bookingoption->booking->get_context();
        $ratingoptions->component = 'mod_booking';
        $ratingoptions->ratingarea = 'bookingoption';
        $ratingoptions->items = $tableallbookings->rawdata;
        $ratingoptions->aggregate = $bookingoption->booking->settings->assessed; // The aggregation method.
        $ratingoptions->scaleid = $bookingoption->booking->settings->scale;
        $ratingoptions->userid = $USER->id;
        $ratingoptions->returnurl = "$CFG->wwwroot/mod/booking/report.php?id=$cm->id&optionid=$optionid";
        $ratingoptions->assesstimestart = $bookingoption->booking->settings->assesstimestart;
        $ratingoptions->assesstimefinish = $bookingoption->booking->settings->assesstimefinish;

        $rm = new rating_manager();
        $tableallbookings->rawdata = $rm->get_ratings($ratingoptions);

        // Hidden input fields for the rating.
        $ratinginputs = [];
        $ratinginputs['ratingarea'] = $ratingoptions->ratingarea;
        $ratinginputs['scaleid'] = $ratingoptions->scaleid;
        $ratinginputs['returnurl'] = $ratingoptions->returnurl;
        $ratinginputs['aggregation'] = $ratingoptions->aggregate;
        $ratinginputs['sesskey'] = sesskey();
        $tableallbookings->set_ratingoptions($ratinginputs);

        // Set menu for modifying all ratings at once. Get an example rating and modify it.
        $newarray = array_values($tableallbookings->rawdata);
        $firstentry = array_shift($newarray);

        $strrate = get_string("rate", "rating");
        $scalearray = [RATING_UNSET_RATING => $strrate . '...'] + $firstentry->rating->settings->scale->scaleitems;
        $scaleattrs = ['class' => 'postratingmenu ratinginput', 'id' => 'menuratingall'];
        $menuhtml = html_writer::label(
            get_string('rating', 'core_rating'),
            'menuratingall',
            false,
            ['class' => 'accesshide']
        );
        $menuhtml .= html_writer::select(
            $scalearray,
            'rating',
            $scalearray[RATING_UNSET_RATING],
            false,
            $scaleattrs
        );
        foreach ($columns as $key => $value) {
            if ($value == "rating") {
                $tableallbookings->headers[$key] .= $menuhtml;
            }
        }
    }
    $otheroptions = $bookingoption->get_other_options();
    if (!empty($otheroptions)) {
        if (!empty($tableallbookings->rawdata)) {
            foreach ($tableallbookings->rawdata as $answer) {
                foreach ($otheroptions as $option) {
                    if ($answer->userid == $option->userid) {
                        $otheroptiontitle = $option->text;
                        if (!empty($option->titleprefix)) {
                            $otheroptiontitle = $option->titleprefix . " - " . $otheroptiontitle;
                        }
                        $answer->otheroptions .= format_string($otheroptiontitle) . ", ";
                    }
                }
                $answer->otheroptions = trim($answer->otheroptions, ', ');
            }
        }
    }

    $tableallbookings->build_table();
    $tableallbookings->finish_output();

    // Area for bottom links.
    echo "<div class='mod-booking-report-links-at-bottom mt-3'>";

    $onlyoneurl = new moodle_url(
        '/mod/booking/view.php',
        [
            'id' => booking_option::get_cmid_from_optionid($optionid),
            'optionid' => $optionid,
            'whichview' => 'showonlyone',
        ]
    );

    // PHP 8.1 compatibility with extra safety if poolurl has changed outside option form.
    $pollurl = '';
    if (!empty($bookingoption->option->pollurl)) {
        $pollurl = trim($bookingoption->option->pollurl);
    }
    if (!empty($pollurl)) {
        echo html_writer::link(
            $pollurl,
            '<i class="fa fa-link fa-fw" aria-hidden="true"></i>&nbsp;' .
            get_string('copypollurl', 'booking'),
            ['onclick' => 'copyToClipboard("' . $pollurl . '"); return false;']
        ) .
                 ($bookingoption->option->pollsend ? ' &#x2713;' : '') . ' | ';
    }

    echo html_writer::link($onlyoneurl, $OUTPUT->pix_icon('i/publish', get_string('onlythisbookingoption', 'mod_booking')) .
        get_string('onlythisbookingoption', 'mod_booking'));

    echo ' | ' . html_writer::link(
        $onlyoneurl,
        '<i class="fa fa-link fa-fw" aria-hidden="true"></i>&nbsp;' .
        get_string('copyonlythisbookingurl', 'booking'),
        ['onclick' => 'copyToClipboard("' . htmlspecialchars_decode($onlyoneurl, ENT_QUOTES) . '"); return false;']
    );

    echo ' | ' . html_writer::link(
        "#",
        '<i class="fa fa-list fa-fw" aria-hidden="true"></i>&nbsp;' .
        get_string('signinsheetconfigure', 'mod_booking'),
        ['id' => 'sign_in_sheet_download']
    );

    echo "</div>";

    echo "<script>
    function copyToClipboard(text) {
        window.prompt('" . get_string('copytoclipboard', 'booking') . "', text);
    }
    </script>";

    // Area to configure signin sheet.
    $signinform = new mod_booking\output\signin_downloadform($bookingoption, $baseurl);
    $renderer = $PAGE->get_renderer('mod_booking');
    echo $renderer->render_signin_pdfdownloadform($signinform);

    // Messages can only be view by users with viewreports permission.
    if (has_capability('mod/booking:viewreports', $context)) {
        // For the messages report show the recipient (relateduserid) instead of the generic "user"
        // column, so it is unambiguous who each message was sent to (the sender is in the description).
        $messagecolumns = [
            'relateduserid' => get_string('messagerecipient', 'mod_booking'),
            'eventname' => get_string('eventname', 'core'),
            'description' => get_string('description', 'core'),
            'timecreated' => get_string('timecreated', 'core'),
        ];
        $eventslist = new eventslist(
            $optionid,
            ['\mod_booking\event\message_sent'],
            'messagescountlabel',
            $messagecolumns,
            0,
            '',
            [],
            \mod_booking\local\table_access::any_capability($context, ['mod/booking:viewreports'])
        );
        $eventslist->icon = 'fa fa-envelope-o';
        $eventslist->title = get_string('showmessages', 'mod_booking');
        echo $OUTPUT->render_from_template('mod_booking/eventslist', (array) $eventslist);
    }

    // We call the template render to display how many users are in previously booked list.
    $data = new booked_users('option', $optionid, false, false, false, false, false, false, false, true);
    if (!empty($data->previouslybooked)) {
        $previouslybooked = $renderer->render_booked_users($data);
    } else {
        $previouslybooked = '';
    }

    if (!empty($previouslybooked)) {
        $contents = html_writer::tag(
            'button',
            '<i class="fa fa-users" aria-hidden="true"></i>' . get_string('bookingstatuspreviouslybooked', 'mod_booking'),
            [
                'data-toggle' => "collapse",
                'data-target' => "#collapsePreviouslybookedlist",
                'data-bs-toggle' => "collapse",
                'data-bs-target' => "#collapsePreviouslybookedlist",
                'role' => "button",
                'aria-expanded' => "false",
                'aria-controls' => "collapsePreviouslybookedlist",
                'class' => "btn btn-link showrecentupdates-btn",
            ]
        );
        echo html_writer::tag('div', $contents);
        echo html_writer::tag(
            'div',
            $previouslybooked,
            [
                'class' => "collapse",
                'id' => "collapsePreviouslybookedlist",
            ]
        );
    }

    // We call the template render to display how many users are currently reserved.
    $data = new booked_users('option', $optionid, false, false, false, false, true);
    $deletedlist = $renderer->render_booked_users($data);

    if (!empty($deletedlist)) {
        $contents = html_writer::tag(
            'button',
            '<i class="fa fa-users" aria-hidden="true"></i>' . get_string('deletedusers', 'mod_booking'),
            [
                'data-toggle' => "collapse",
                'data-target' => "#collapseDeletedlist",
                'data-bs-toggle' => "collapse",
                'data-bs-target' => "#collapseDeletedlist",
                'role' => "button",
                'aria-expanded' => "false",
                'aria-controls' => "collapseDeletedlist",
                'class' => "btn btn-link showrecentupdates-btn",
            ]
        );
        echo html_writer::tag('div', $contents);
        echo html_writer::tag(
            'div',
            $deletedlist,
            [
                'class' => "collapse",
                'id' => "collapseDeletedlist",
            ]
        );
    }

    echo $OUTPUT->footer();
} else {
    $columns = [];
    $headers = [];

    $customfields = '';

    [$columns, $headers, $userprofilefields] = $bookingoption->booking->get_manage_responses_fields();

    if ($userprofilefields) {
        foreach ($userprofilefields as $profilefield) {
            $columns[] = "cust" . strtolower($profilefield->shortname);
            $headers[] = format_string($profilefield->name);
            $customfields .= ", (SELECT " . $DB->sql_concat('uif.datatype', "'|'", 'uid.data') . " as custom
            FROM {user_info_data} uid
            LEFT JOIN {user_info_field}  uif ON uid.fieldid = uif.id
            WHERE userid = ba.userid
            AND uif.shortname = '{$profilefield->shortname}') AS cust" .
            strtolower($profilefield->shortname);
        }
    }

    // Add responses from forms.
    $settings = singleton_service::get_instance_of_booking_option_settings((int)$optionid);
    $customform = customform::return_formelements($settings);

    foreach ($customform as $counter => $customformfield) {
        if ($customformfield->formtype === 'enrolusersaction') {
            $columns[] = 'enrollink';
            $headers[] = get_string('enrollink', 'booking');
            $columns[] = 'enrollinkreceivedfrom';
            $headers[] = get_string('enrollinkreceivedfrom', 'mod_booking');
        }
        $formfieldid = (int)($customformfield->elementid ?? $counter);
        $columns[] = 'formfield_' . $formfieldid;
        $headers[] = !empty($customformfield->label) ? $customformfield->label : 'label_' . $formfieldid;
    }

    if (booking_option::get_value_of_json_by_key($optionid, 'slot_enabled')) {
        $columns[] = 'slotstarttime';
        $headers[] = get_string('starttime', 'mod_booking');
        $columns[] = 'slotendtime';
        $headers[] = get_string('endtime', 'mod_booking');
        $columns[] = 'slotnumslots';
        $headers[] = get_string('slot_report_numslots', 'mod_booking');
        $columns[] = 'slotteachers';
        $headers[] = get_string('slot_report_teachers', 'mod_booking');
        $columns[] = 'slotprice';
        $headers[] = get_string('slot_report_price', 'mod_booking');
        if (has_capability('mod/booking:updatebooking', $context)) {
            $columns[] = 'moveslot';
            $headers[] = get_string('slot_move_action', 'mod_booking');
        }
    }

    // The persons of the additional person subbookings.
    if (additional_persons::option_has_additional_persons((int)$optionid)) {
        $columns[] = 'additionalpersons';
        $headers[] = get_string('additionalpersons', 'mod_booking');
    }

    if (
        groups_get_activity_groupmode($cm) == SEPARATEGROUPS &&
            !has_capability('moodle/site:accessallgroups', \context_course::instance($course->id))
    ) {
        [$groupsql, $groupparams] = \mod_booking\booking::booking_get_groupmembers_sql(
            $course->id
        );
        $addsqlwhere .= " AND u.id IN ($groupsql)";
        $sqlvalues = array_merge($sqlvalues, $groupparams);
    }

    if (class_exists('local_shopping_cart\shopping_cart')) {
        $shoppingcartfields = ",
            s2.price price,
            s2.currency currency ";
        $shoppingcartfrom = "
        LEFT JOIN (
            SELECT sch.itemid, sch.price, sch.userid, sch.currency, sch.timecreated
            FROM {local_shopping_cart_history} sch
            JOIN (
                SELECT userid, MAX(timecreated) AS timecreated
                FROM {local_shopping_cart_history}
                WHERE itemid = :shitemid1
                AND componentname = 'mod_booking'
                AND paymentstatus = 2
                GROUP BY userid
            ) latest
            ON sch.userid = latest.userid AND sch.timecreated = latest.timecreated
            WHERE itemid = :shitemid2
            AND componentname LIKE 'mod_booking'
            AND paymentstatus = 2
        ) AS s2
        ON s2.itemid = ba.optionid AND s2.userid = ba.userid ";
        $sqlvalues['shitemid1'] = $sqlvalues['optionid'];
        $sqlvalues['shitemid2'] = $sqlvalues['optionid'];
    } else {
        $shoppingcartfields = "";
        $shoppingcartfrom = "";
    }

    $fields = "ba.id uniqueid, u.id AS userid,
                    ba.optionid AS optionid,
                    bo.text AS booking,
                    u.institution AS institution,
                    bo.location AS location,
                    bo.coursestarttime AS coursestarttime,
                    bo.courseendtime AS courseendtime,
                    ba.numrec AS numrec,
                    u.firstname AS firstname,
                    u.lastname AS lastname,
                    u.username AS username,
                    u.email AS email,
                    u.city,
                    u.department,
                    ba.completed AS completed,
                    ba.numrec,
                    ba.waitinglist AS waitinglist,
                    ba.status,
                    ba.notes,
                    ba.startdate,
                    ba.enddate,
                    ba.json,
                    ba.places,
                    ba.timecreated,
                    ba.timebooked,
                    u.idnumber as idnumber
                    {$customfields} " . $shoppingcartfields;
    $from = '{booking_answers} ba
            JOIN {user}  u ON u.id = ba.userid
            JOIN {booking_options} bo ON bo.id = ba.optionid' . $shoppingcartfrom;

    if (!get_config('booking', 'alloptionsinreport')) {
        // With the shared places feature, we get more than one option.
        // Therefore, we use IN.
        // First, we see if this option shares with any other option.
        $spinorequal = sharedplaces::return_shared_places_where_sql($optionid, $sqlvalues);
        $individualbookingoption = " ba.optionid $spinorequal AND ";
    } else {
        $individualbookingoption = " bo.bookingid = :bookingid AND ";
        $sqlvalues['bookingid'] = (int)$bookingoption->bookingid;
    }

    $where = ($individualbookingoption ?? '') . ' ba.waitinglist < 2 ' . $addsqlwhere;
    $tableallbookings->define_columns($columns);
    $tableallbookings->define_headers($headers);
    $tableallbookings->set_sql($fields, $from, $where, $sqlvalues);
    $tableallbookings->setup();
    $tableallbookings->query_db(10);
    if (!empty($tableallbookings->rawdata)) {
        foreach ($tableallbookings->rawdata as $option) {
            $option->groups = "";
            $groups = groups_get_user_groups($course->id, $option->userid);
            if (!empty($groups[0])) {
                 [$insql, $paramsin] = $DB->get_in_or_equal($groups[0]);
                $groupnames = $DB->get_fieldset_select(
                    'groups',
                    'name',
                    ' id ' . $insql,
                    $paramsin
                );
                $option->groups = implode(', ', $groupnames);
            }
        }
    }

    $tableallbookings->build_table();
    $tableallbookings->finish_output();
}
