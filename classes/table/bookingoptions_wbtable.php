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
 * Search results for managers are shown in a table (student search results use the template searchresults_student).
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\table;

use mod_booking\hook\option_cancel_refund;
use mod_booking\local\bookingstracker\responses_url;
use core_completion\progress;
use mod_booking\bo_availability\conditions\alreadybooked;
use mod_booking\bo_availability\conditions\slotmove;
use mod_booking\booking_answers\booking_answers;
use core_plugin_manager;
use mod_booking\local\connectedcourse;
use mod_booking\local\modechecker;
use mod_booking\local\override_user_field;
use mod_booking\output\col_responsiblecontacts;
use mod_booking\output\renderer;
use mod_booking\output\view;
use mod_booking\placeholders\placeholders_info;

defined('MOODLE_INTERNAL') || die();

global $CFG;

use cache;
use coding_exception;
use context_system;
use context_module;
use dml_exception;
use html_writer;
use local_wunderbyte_table\output\table;
use local_wunderbyte_table\wunderbyte_table;
use moodle_exception;
use moodle_url;
use stdClass;
use mod_booking\booking;
use mod_booking\booking_bookit;
use mod_booking\booking_option;
use mod_booking\option\dates_handler;
use mod_booking\output\col_availableplaces;
use mod_booking\output\col_teacher;
use mod_booking\price;
use mod_booking\singleton_service;
use mod_booking\local\slotbooking\slot_availability;
use mod_booking\local\slotbooking\slot_dto;
use mod_booking\local\slotbooking\slot_mover;

defined('MOODLE_INTERNAL') || die();

/**
 * Class to handle search results for managers are shown in a table.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bookingoptions_wbtable extends wunderbyte_table {
    /** @var string component for customfields */
    public $customfieldcomponent = 'mod_booking';

    /** @var string area used for customfields */
    public $customfieldarea = 'booking';

    /**
     * Condition shortname to render inline instead of behind the "Book" button.
     * When set (e.g. 'slotbooking'), that condition's page is displayed directly on the page
     * and a "Continue" button opens the remaining prepage modal/collapse.
     * @var string
     */
    public $inlinestartpage = '';

    /**
     * The view this table renders (one of the MOD_BOOKING_VIEW_PARAM_* constants).
     *
     * This is the view which is ACTUALLY rendered - it can differ from the view configured in the
     * booking instance, because shortcodes (e.g. [courselist] or shortcodes from external plugins)
     * define their own view. It is used to decide whether pre booking pages can be shown inline.
     *
     * NOTE: The default is written as a literal on purpose. Property defaults are evaluated when
     * the class is declared, and this table is also instantiated in contexts where mod/booking/lib.php
     * (which defines the MOD_BOOKING_VIEW_PARAM_* constants) is not loaded - e.g. the
     * local_wunderbyte_table load_data webservice used for search, filter and reload.
     *
     * @var int 0 = MOD_BOOKING_VIEW_PARAM_LIST
     */
    public int $viewparam = 0;

    /**
     * The fields of the options the table was built with. Needed to arrange the columns again
     * when a user has chosen another view in the template switcher.
     * @var array|null
     */
    public ?array $optionsfields = null;

    /**
     * Customfield columns.
     * @var array
     */
    public $customfieldsinfoarray = [];

    /**
     * Display options coming from shortcode arguments.
     * @var array
     */
    public $displayoptions = [];

    /**
     * Whether to show the favorites toggle button. Default false (hidden in shortcode context).
     * @var bool
     */
    public bool $showfavoritestoggle = false;

    /** @var bool Show the entry ticket download button in the action column (instance setting "ticket"). */
    public bool $showticketbutton = false;

    /** @var bool Show the booking confirmation button in the action column (instance setting "bookingconfirmation"). */
    public bool $showbookingconfirmation = true;

    /**
     * Set display options for the table.
     *
     * Arguments which are not set at all are left out on purpose,
     * so the global settings stay in charge for them.
     *
     * @param array $displayoptions
     * @return void
     */
    public function set_display_options(array $displayoptions) {

        // Number of places on the notification list, shown as bell icon + number, e.g. "(bell 4)".
        $shownotificationlist = col_availableplaces::normalize_bool_option($displayoptions['shownotificationlist'] ?? null);
        if (isset($shownotificationlist)) {
            $this->displayoptions['shownotificationlist'] = $shownotificationlist;
        }
    }

    /**
     * Store additional columns information.
     * Structure:
     * keys => shortname of the column or customfield
     * values => array of arrays with keys:
     *    'colname' => shortname of the column or customfield,
     *    'class' => classes for the column, e.g. "text-center",
     *    'region' => region where the column should be displayed, e.g. "cardbody",
     *    'iconclass' => iconclass of the icon, e.g. "far fa-wrench",
     *
     * @param array $customfieldsinfoarray array of customfield column information
     */
    public function set_customfields_info_array(array $customfieldsinfoarray = []): void {
        $this->customfieldsinfoarray = $customfieldsinfoarray;
    }

    /**
     * Get additional customfield columns information.
     *
     * @return array of customfield column information
     */
    public function get_customfields_info_array(): array {
        return $this->customfieldsinfoarray ?? [];
    }

    /**
     * This function is called for each data row to allow processing of the
     * invisible value. It's called 'invisibleoption' so it does not interfere with
     * the bootstrap class 'invisible'.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $invisible Returns visibility of the booking option as string.
     * @throws coding_exception
     */
    public function col_invisibleoption($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_invisibleoption: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        if (!empty($settings->invisible)) {
            return get_string('invisibleoption', 'mod_booking');
        } else {
            return '';
        }
    }

    /**
     * Column for image.
     *
     * @param object $values
     *
     * @return string
     *
     */
    public function col_image($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_image: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        if (empty($settings->imageurl)) {
            return null;
        }

        return $settings->imageurl;
    }

    /**
     * This function is called for each data row to allow processing of the
     * teacher value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $string Return name of the booking option.
     * @throws dml_exception
     */
    public function col_teacher($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_teacher: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id);
        $ret = '';

        if ($this->is_downloading()) {
            // When we download, we want to render teachers as plain text.
            if (!empty($settings->teachers)) {
                $teacherstrings = [];
                foreach ($settings->teachers as $teacher) {
                    $teacherstrings[] = "$teacher->firstname $teacher->lastname ($teacher->email)";
                }
                $ret = implode(' | ', $teacherstrings);
            }
        } else {
            // Render col_teacher using a template.
            $data = new col_teacher($values->id, $settings);
            /** @var \mod_booking\output\renderer $output */
            $output = singleton_service::get_renderer('mod_booking');
            $ret = $output->render_col_teacher($data);
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * responsiblecontact value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $string Return a link to the responsible contact's user profile.
     * @throws dml_exception
     */
    public function col_responsiblecontact($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_responsiblecontact: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id);
        if (empty($settings->responsiblecontact)) {
            return '';
        }
        $responsiblestrings = [];
        foreach ($settings->responsiblecontact as $contactid) {
            $user = singleton_service::get_instance_of_user((int) $contactid);
            if (empty($user)) {
                continue;
            }
            if (empty($user->firstname)) {
                debugging(
                    " musi_table function col_responsiblecontact: " .
                    "firstname is missing for user with id $contactid in bookingoption $values->id ",
                    DEBUG_DEVELOPER
                );
                $user->firstname = '';
            }
            if (empty($user->lastname)) {
                debugging(
                    " musi_table function col_responsiblecontact: " .
                    "lastname is missing for user with id $contactid in bookingoption $values->id ",
                    DEBUG_DEVELOPER
                );
                $user->lastname = '';
            }
            if (empty($user->email)) {
                debugging(
                    " musi_table function col_responsiblecontact: " .
                    "email is missing for user with id $contactid in bookingoption $values->id ",
                    DEBUG_DEVELOPER
                );
                $user->email = '';
            }
            $responsiblestrings[] = "$user->firstname $user->lastname ($user->email)";
        }
        if ($this->is_downloading()) {
            $ret = implode(', ', $responsiblestrings);
        } else {
            $data = new col_responsiblecontacts($values->id, $settings);
            /** @var renderer $output */
            $output = singleton_service::get_renderer('mod_booking');
            $ret = $output->render_col_responsiblecontacts($data);
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * booknow value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $string Return name of the booking option.
     * @throws dml_exception
     */
    public function col_booknow($values) {
        global $USER;
        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_booknow: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        // We get the user ID from the table instance.
        // It is 0 by default but can be set, for example,
        // when rendering booking options for a specific user via the cashier page.
        $buyforuser = $this->foruserid;

        // We need to make sure that a user is set for the rendering of the button. When it is equal to 0,
        // we use the logged-in user. Leaving it as 0 may cause problems in the booking process,
        // for example when a pre-form is involved.
        if ($buyforuser == 0) {
            $buyforuser = $USER->id;
        }

        return booking_bookit::render_bookit_button(
            $settings,
            $buyforuser,
            $this->inlinestartpage,
            $this->return_current_viewparam()
        );
    }

    /**
     * Shows "Completed" if the user the table is rendered for has completed the booking option
     * (setting booking/showcompletionincard).
     *
     * Important: the rows of this table are cached for all users (the options) and the table object itself
     * is shared as well. So the completion is never taken from the rows ($values->completed) and never cached:
     * it is read on every request from the answers of the option, for the logged-in user, or for the user
     * acted for (foruserid).
     *
     * @param object $values Contains object with all the values of record.
     * @return string
     */
    public function col_completion($values) {
        global $USER;

        if ($this->is_downloading() || empty($values->id)) {
            return '';
        }

        $userid = !empty($this->foruserid) ? (int)$this->foruserid : (int)$USER->id;
        if (empty($this->foruserid) && (!isloggedin() || isguestuser())) {
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);
        $bookinganswers = singleton_service::get_instance_of_booking_answers($settings);
        if (empty($bookinganswers->is_activity_completed($userid))) {
            return '';
        }

        return html_writer::span(
            html_writer::tag('i', '', ['class' => 'fa fa-circle-check text-success me-1', 'aria-hidden' => 'true'])
                . get_string('completed', 'mod_booking'),
            'booking-option-completed'
        );
    }

    /**
     * Arrange the columns for the view the current user has chosen in the template switcher.
     * Runs on every request; the cached table definition keeps the view of the instance.
     *
     * @param string $template
     * @param int $viewparam one of the MOD_BOOKING_VIEW_PARAM_* constants
     * @return void
     */
    public function apply_template_layout(string $template, int $viewparam): void {
        // Only tables with a template switcher change their view at runtime, and only between the views of mod_booking.
        if (
            empty($this->switchtemplates['templates'])
            || !in_array($template, ['mod_booking/table_list', 'mod_booking/table_cards'], true)
        ) {
            return;
        }
        // The definition is already arranged for this view.
        if ($viewparam === (int)$this->viewparam) {
            return;
        }

        // Important: Remove the template data of the old view before switching.
        $this->templatedata = [];
        $this->viewparam = $viewparam;

        $table = $this;
        view::arrange_table_for_viewparam($table, $viewparam, $this->optionsfields ?? array_keys($this->columns));
    }

    /**
     * Returns the view which is currently rendered by this table.
     *
     * When the template switcher is active, the user can change the view at runtime. The choice is
     * stored in a user preference, so we have to read it here instead of relying on the viewparam
     * that was set when the table was built (the table object itself is cached and reused for the
     * ajax reloads).
     *
     * @return int one of the MOD_BOOKING_VIEW_PARAM_* constants
     */
    public function return_current_viewparam(): int {

        if (!empty($this->switchtemplates['templates'])) {
            $chosenviewparam = get_user_preferences('wbtable_chosen_template_viewparam_' . $this->uniqueid);
            if (is_number($chosenviewparam)) {
                return (int)$chosenviewparam;
            }
        }

        return $this->viewparam;
    }

    /**
     * This function is called for each data row to allow processing of the
     * price value.
     *
     * @param object $values
     * @return string
     */
    public function col_price($values) {
        if (!$this->is_downloading()) {
            return '';
        }

        $prices = price::get_prices_from_cache_or_db('option', $values->id);
        if (empty($prices)) {
            return '';
        }
        $formattedprices = array_map(fn($a) => $a->name . ': ' . format_float($a->price, 2) . ' ' . $a->currency . ' ', $prices);

        return implode(PHP_EOL, $formattedprices);
    }

    /**
     * This function is called for each data row to allow processing of the
     * invisible value.
     *
     * @param object $values
     * @return string
     */
    public function col_invisible($values) {
        if (!$this->is_downloading()) {
            return '';
        }
        switch ($values->invisible) {
            case MOD_BOOKING_OPTION_VISIBLE:
                $status = get_string('optionvisible', 'mod_booking');
                break;
            case MOD_BOOKING_OPTION_INVISIBLE:
                $status = get_string('optioninvisible', 'mod_booking');
                break;
            case MOD_BOOKING_OPTION_VISIBLEWITHLINK:
                $status = get_string('optionvisibledirectlink', 'mod_booking');
                break;
        }
        return $status;
    }

    /**
     * This function is called for each data row to allow processing of the
     * text value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $string Return name of the booking option.
     * @throws dml_exception
     */
    public function col_text($values) {

        global $PAGE, $USER;

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_text: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $title = format_string($values->text);

        // If we download, we return the raw title without link or prefix.
        if ($this->is_downloading()) {
            return $title;
        }

        // NOTE: Do not use $this->cmid and $this->context because it might be that booking options come from different instances!
        // So we always need to retrieve them via singleton service for the current booking option ($values->id).
        $optionid = $values->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        // If $settings->cmid is missing, we show the settings object in debug mode, so we can investigate what happens.
        if (empty($settings->cmid)) {
            $debugmessage = "bookingoptions_wbtable function col_text: ";
            $debugmessage .= "cmid is missing from settings object - settings: ";
            $debugmessage .= json_encode($settings);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        // Use the same target user as col_booknow/col_action: the foruserid stored
        // on the table instance (e.g. set on the cashier page), falling back to
        // the logged-in user. This keeps all columns of a row consistent.
        $buyforuserid = !empty($this->foruserid) ? (int)$this->foruserid : (int)$USER->id;
        $cmid = $settings->cmid;
        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        if ($booking) {
            if (!modechecker::is_ajax_or_webservice_request()) {
                $returnurl = $PAGE->url->out();
            } else {
                $returnurl = '/';
            }

            // The current page is not /mod/booking/optionview.php.
            $url = new moodle_url("/mod/booking/optionview.php", [
                "optionid" => (int) $settings->id,
                "cmid" => (int) $cmid,
                "userid" => $buyforuserid,
                'returnto' => 'url',
                'returnurl' => $returnurl,
            ]);
        } else {
            $url = '#';
        }

        if (!empty($values->titleprefix)) {
            $titleprefix = format_string($values->titleprefix);
            $title = $titleprefix . ' - ' . $title;
        }

        // Users who are not allowed to see the detail page (same rule as in optionview.php)
        // don't get a link to it either. Checked for the viewing user, not the buy-for user.
        if (!booking_option::can_view_option_details((int)$optionid)) {
            return "<div class='bookingoptions-wbtable-option-title'>$title</div>";
        }

        $title = match ((int) get_config('booking', 'openbookingdetailinsametab')) {
            // 1 is with link in same window.
            1 => "<div class='bookingoptions-wbtable-option-title'><a href='$url'>$title</a></div>",
            // 2 is no link.
            2 => "<div class='bookingoptions-wbtable-option-title'>$title</div>",
            // Default is with link in new window.
            default => "<div class='bookingoptions-wbtable-option-title'><a href='$url' target='_blank'>$title</a></div>",
        };

        return $title;
    }

    /**
     * This function is called for each data row to allow processing of the
     * progressbar value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string the progress bar HTML
     * @throws dml_exception
     */
    public function col_progressbar($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_progressbar: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        // Progress bar showing the consumed quota visually.
        $progressbarhtml = '';
        if (get_config('booking', 'showprogressbars')) {
            $collapsible = false;
            if (get_config('booking', 'progressbarscollapsible')) {
                $collapsible = true;
            }
            $progressbarhtml = booking_option::get_progressbar_html($values->id, 'primary', 'white', $collapsible);
        }
        return $progressbarhtml;
    }

    /**
     * This function is called for each data row to allow processing of the
     * comments value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string the comments HTML
     * @throws dml_exception
     */
    public function col_comments($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_comments: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $commentshtml = '';

        // NOTE: Do not use $this->cmid and $this->context because it might be that booking options come from different instances!
        // So we always need to retrieve them via singleton service for the current booking option ($values->id).

        // phpcs:disable
        // TODO: We still need to figure out how we can fix comments in combination with wb-table-search.
        // Notice: We already have a webservice called init_comments which might help us!
        //     // Important: Without init commenting won't work.
        //     global $CFG;
        //     require_once($CFG->dirroot. '/comment/lib.php');

        //     comment::init();

        // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
        /* if (!empty($this->cm) && !empty($this->cmid) && !empty($this->context)) {

            // Important: Without init commenting won't work.
            comment::init();

            // Comment booking options.
            $commentoptions = new stdClass();
            $commentoptions->area = 'booking_option';
            $commentoptions->context = $this->context;
            $commentoptions->itemid = $values->id;
            $commentoptions->component = 'mod_booking';
            $commentoptions->showcount = true;
            $commentoptions->displaycancel = true;
            $comment = new comment($commentoptions);
            if (!empty($comment)) {
                $commentshtml = $comment->output(true);
            }
        }*/
        // phpcs:enable

        return $commentshtml;
    }

    /**
     * This function is called for each data row to allow processing of the
     * ratings value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string the ratings HTML
     * @throws dml_exception
     */
    public function col_ratings($values) {
        global $DB, $USER;

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_ratings: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        // NOTE: Do not use $this->cmid and $this->context because it might be that booking options come from different instances!
        // So we always need to retrieve them via singleton service for the current booking option ($values->id).
        $optionid = $values->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        // If $settings->cmid is missing, we show the settings object in debug mode, so we can investigate what happens.
        if (empty($settings->cmid)) {
            $debugmessage = "bookingoptions_wbtable function col_ratings: ";
            $debugmessage .= "cmid is missing from settings object - settings: ";
            $debugmessage .= json_encode($settings);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $cmid = $settings->cmid;
        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);

        if (empty($bookingsettings->ratings)) {
            return '';
        }

        // Todo: Ratings need to be cached for acceptable performance.
        $context = context_module::instance($cmid);

        $ratingshtml = '';

        $isteacher = booking_check_if_teacher($values);

        $params = ['optionid' => $values->id];

        $sql = "SELECT AVG(rate) AS rating, COUNT(rate) AS ratingcount
        FROM {booking_ratings} br
        WHERE br.optionid = :optionid";

        if ($record = $DB->get_record_sql($sql, $params)) {
            $rating = $record->rating;
            $ratingcount = $record->ratingcount;
        } else {
            $rating = null;
            $ratingcount = null;
        }

        // Now add userid to params.
        $params['userid'] = $USER->id;

        $sql = "SELECT rate AS myrating
            FROM {booking_ratings} br
            WHERE br.optionid = :optionid
            AND br.userid = :userid";

        if ($record = $DB->get_record_sql($sql, $params)) {
            $myrating = $record->myrating;
        } else {
            $myrating = null;
        }

        if (!empty($cmid)) {
            $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);
            if (!empty($context) && !empty($bookingsettings)) {
                if ($bookingsettings->ratings > 0) {
                    $ratingshtml =
                        "<div>
                        <select class='starrating' id='rate$values->id' data-current-rating='$myrating' data-itemid='$values->id'>
                            <option value='1'>1</option>
                            <option value='2'>2</option>
                            <option value='3'>3</option>
                            <option value='4'>4</option>
                            <option value='5'>5</option>
                        </select>
                    </div>";

                    if (has_capability('mod/booking:readresponses', $context) || $isteacher) {
                        $ratingshtml .= get_string('aggregateavg', 'rating') . ' ' .
                            number_format((float) $rating, 2, '.', '') . " ($ratingcount)";
                    }
                }
            }
        }

        return $ratingshtml;
    }

    /**
     * This function is called for each data row to allow processing of the
     * coursestarttime value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $coursestarttime Returns course start time as a readable string.
     * @throws coding_exception
     */
    public function col_bookings($values) {
        global $DB, $USER;

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_bookings: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        /** @var \mod_booking\output\renderer $output */
        $output = singleton_service::get_renderer('mod_booking');

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        $targetuserid = (int)$this->foruserid;
        if ($targetuserid <= 0) {
            $targetuserid = (int)$USER->id;
        }
        $buyforuser = singleton_service::get_instance_of_user($targetuserid);

        $isslotoption = (int)($settings->type ?? MOD_BOOKING_OPTIONTYPE_DEFAULT) === MOD_BOOKING_OPTIONTYPE_SLOTBOOKING;
        if ($isslotoption) {
            $displaymode = (string)get_config('booking', 'slot_bookings_display_mode');
            if (!in_array($displaymode, ['availableforuser', 'bookedvscapacity'], true)) {
                $displaymode = 'availableforuser';
            }

            $slots = slot_availability::get_slots_with_status((int)$values->id, $targetuserid);
            $slottype = (string)($settings->slotconfig->slot_type ?? 'fixed');

            $slotcounttext = '';
            if ($displaymode === 'bookedvscapacity') {
                if ($slottype === 'session') {
                    // Session-based slots map 1:1 to option sessions, so we display slot counts (booked / total slots).
                    $bookedslots = 0;
                    $totalslots = count($slots);
                    foreach ($slots as $slot) {
                        if ((int)($slot['bookings'] ?? 0) > 0) {
                            $bookedslots++;
                        }
                    }
                    $slotcounttext = $bookedslots . ' / ' . $totalslots;
                } else {
                    // Keep legacy places-based display for generated fixed/rolling slots.
                    $bookedslots = 0;
                    $bookableslots = 0;
                    foreach ($slots as $slot) {
                        if (($slot['status'] ?? '') === 'unavailable') {
                            continue;
                        }
                        $bookedslots += max(0, (int)($slot['bookings'] ?? 0));
                        $bookableslots += max(0, (int)($slot['capacity'] ?? 0));
                    }
                    $slotcounttext = $bookedslots . ' / ' . $bookableslots;
                }
            } else {
                // Report what is still available ON THE OPTION, not what this particular user may
                // still book. get_slots_with_status() otherwise downgrades every remaining slot to
                // 'unavailable' once the user has used up max_slots_per_user, so somebody who is at
                // their limit saw a bare "0" next to an option that still has hundreds of free
                // slots. Passing $ignoreuserslotcap = true skips that per-user gate only - per-slot
                // capacity, opening hours and overlap rules all still apply, so a genuinely full
                // option still counts 0.
                $availableslots = slot_availability::get_slots_with_status((int)$values->id, $targetuserid, true);

                $availableuserslots = 0;
                foreach ($availableslots as $slot) {
                    if (in_array((string)($slot['status'] ?? 'unavailable'), ['open', 'warning'], true)) {
                        $availableuserslots++;
                    }
                }
                $slotcounttext = (string)$availableuserslots;
            }

            if ($this->is_downloading()) {
                return $slotcounttext;
            }

            $cmid = (int)($settings->cmid ?? 0);
            if ($cmid > 0) {
                $syscontext = context_system::instance();
                $modcontext = context_module::instance($cmid);
                $canviewreport = (
                    has_capability('mod/booking:viewreports', $syscontext)
                    || has_capability('mod/booking:updatebooking', $modcontext)
                    || has_capability('mod/booking:updatebooking', $syscontext)
                    || booking_check_if_teacher((int)$settings->id)
                );

                if ($canviewreport) {
                    $reporturl = responses_url::for_option((int) $cmid, (int) (int)$settings->id);

                    return html_writer::link($reporturl, $slotcounttext, ['style' => 'text-decoration: none;']);
                }
            }

            return $slotcounttext;
        }

        // Render col_bookings using a template.
        $data = new col_availableplaces($values, $settings, $buyforuser);
        $data->apply_display_options($this->displayoptions);

        $ret = '';
        if ($this->is_downloading()) {
            $bookinginformation = $data->get_bookinginformation();

            $booked = $bookinginformation['booked'] ?? 0;
            $maxanswers = $bookinginformation['maxanswers'] ?? 0;
            $waiting = $bookinginformation['waiting'] ?? 0;
            $maxoverbooking = $bookinginformation['maxoverbooking'] ?? 0;

            $ret .= "$booked / ";
            $ret .= $maxanswers ?? get_string('unlimitedplaces', 'mod_booking');
            if ($maxoverbooking > 0) {
                $ret .= " (" . get_string('waitinglist', 'mod_booking') . ": $waiting / $maxoverbooking)";
            } else if ($maxoverbooking < 0) {
                $ret .= " ("
                    . get_string('waitinglist', 'mod_booking')
                    . ": $waiting / " . get_string('unlimitedplaces', 'mod_booking')
                    . ")";
            }
        } else {
            $ret = $output->render_col_availableplaces($data);
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * location value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string location
     * @throws coding_exception
     */
    public function col_location($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_location: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        if (isset($settings->entity) && (count($settings->entity) > 0)) {
            // Shared renderer: byte-identical to the historical output for 1–2 levels; for 3+ levels
            // "direct parent (name)", with the superordinate levels in an accessible hover card.
            return \mod_booking\local\entities_tree_provider::render_location_cell(
                $settings->entity,
                $this->is_downloading()
            );
        }

        // If no entity is set, we show the value stored in location.
        return $settings->location;
    }

    /**
     * This function is called for each data row to render the entry ticket of the current user.
     *
     * Only shown in "my bookings" style lists, where the table is rendered for one specific user.
     *
     * @param object $values Contains object with all the values of record.
     * @return string ticket download link, or an empty string when there is no ticket
     */
    public function col_ticket($values) {
        global $USER;

        if (empty($values->id) || !\mod_booking\local\ticket\ticket_manager::is_enabled()) {
            return '';
        }

        // Same convention as col_booknow: foruserid is 0 unless the list is rendered for someone else.
        $userid = (int) $this->foruserid;
        if ($userid <= 0) {
            $userid = (int) $USER->id;
        }
        // A booking made before the ticket design was chosen has no ticket yet: create it on first sight.
        $ticket = \mod_booking\local\ticket\ticket_manager::find_or_create_for_booked_user((int) $values->id, $userid);
        return \mod_booking\local\ticket\ticket_manager::render_download_button($ticket);
    }

    /**
     * This function is called for each data row to allow processing of the
     * institution value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string institution
     * @throws coding_exception
     */
    public function col_institution($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_institution: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);
        return format_string($settings->institution);
    }

    /**
     * This function is called for each data row to allow processing of the
     * associated Moodle course.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a link to the Moodle course - if there is one
     * @throws coding_exception
     */
    public function col_course($values) {
        global $USER;

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_course: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        // No link without a course, and none to a hidden course for users who may not see it.
        if (
            empty($settings->courseid)
            || !connectedcourse::can_user_see_connected_course($settings->courseid, $USER->id)
        ) {
            return '';
        }

        $ret = '';

        $moodleurl = new moodle_url('/course/view.php', ['id' => $settings->courseid]);
        $courseurl = $moodleurl->out(false);
        // If we download, we want to return the plain URL.
        if ($this->is_downloading()) {
            return $courseurl;
        }

        $isteacherofthisoption = booking_check_if_teacher($values);

        if (!empty($settings->cmid)) {
            $context = context_module::instance($settings->cmid);
        } else {
            $context = $this->get_context();
        }
        $settings = singleton_service::get_instance_of_booking_option_settings($values->id);
        // When we have this seeting, we never show the link here.
        if (
            get_config('booking', 'linktomoodlecourseonbookedbutton')
            && (!has_capability('mod/booking:updatebooking', $context)
                && !$isteacherofthisoption)
            && empty($settings->jsonobject->multiplebookings)
        ) {
            return '';
        }

        $answersobject = singleton_service::get_instance_of_booking_answers($settings);
        $status = $answersobject->user_status($USER->id);

        $isteacherofthisoption = booking_check_if_teacher($values);
        // We get the user ID from the table instance.
        // It is 0 by default but can be set, for example,
        // when rendering booking options for a specific user via the cashier page.
        $buyforuser = $this->foruserid;

        // We need to make sure that a user is set for the rendering of the button. When it is equal to 0,
        // we use the logged-in user. Leaving it as 0 may cause problems in the booking process,
        // for example when a pre-form is involved.
        if ($buyforuser == 0) {
            $buyforuser = $USER->id;
        }
        $alreadybooked = new alreadybooked();
        $isavailable = $alreadybooked->is_available($settings, $buyforuser);
        if (
            $status == MOD_BOOKING_STATUSPARAM_BOOKED
            && get_config('booking', 'linktomoodlecourseonbookedbutton')
            && !$isavailable
        ) {
            return '';
        }

        if (
            !empty($settings->courseid)
            && (
                $status == MOD_BOOKING_STATUSPARAM_BOOKED
                || has_capability('mod/booking:updatebooking', $context)
                || $isteacherofthisoption
            )
        ) {
            // The link will be shown to everyone who...
            // ...has booked this option.
            // ...is a teacher of this option.
            // ...has the "updatebooking" capability (admins).
            $gotomoodlecourse = get_string('gotomoodlecourse', 'mod_booking');
            $ret = "<a href='$courseurl' target='_self' class='btn btn-primary p-1 mt-2 mb-2 w-100'>
                <i class='fa fa-graduation-cap fa-fw' aria-hidden='true'></i>&nbsp;&nbsp;$gotomoodlecourse
            </a>";
        }

        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * associated Moodle course's shortname.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a link to the Moodle course - if there is one
     * @throws coding_exception
     */
    public function col_courseshortname($values) {
        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_courseshortname: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        $ret = '';

        $courseid = $settings->courseid;
        if (empty($courseid)) {
            // If there is no courseid, we return an empty string.
            return '';
        }
        $course = get_course($courseid);
        $shortname = $course->shortname;
        if (empty($shortname)) {
            // If there is no shortname, we return an empty string.
            return '';
        }
        return $shortname;
    }

    /**
     * This function is called for each data row to allow processing of the
     * dayofweektime value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $dayofweektime String for date series, e.g. "Mon, 16:00 - 17:00"
     * @throws coding_exception
     */
    public function col_dayofweektime($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_dayofweektime: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $ret = '';
        $settings = singleton_service::get_instance_of_booking_option_settings($values->id, $values);

        if (!empty($settings->dayofweektime)) {
            $ret = dates_handler::render_dayofweektime_strings($settings->dayofweektime, ' | ');
        }

        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * showdates value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing collapsible dates
     * @throws coding_exception
     */
    public function col_showdates($values) {
        global $USER, $PAGE, $OUTPUT;

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_showdates: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        // NOTE: Do not use $this->cmid and $this->context because it might be that booking options come from different instances!
        // So we always need to retrieve them via singleton service for the current booking option ($values->id).
        $optionid = $values->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        // If $settings->cmid is missing, we show the settings object in debug mode, so we can investigate what happens.
        if (empty($settings->cmid)) {
            $debugmessage = "bookingoptions_wbtable function col_showdates: ";
            $debugmessage .= "cmid is missing from settings object - settings: ";
            $debugmessage .= json_encode($settings);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $cmid = $settings->cmid;
        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        $isslotoption = (int)($settings->type ?? MOD_BOOKING_OPTIONTYPE_DEFAULT) === MOD_BOOKING_OPTIONTYPE_SLOTBOOKING;
        if ($isslotoption) {
            // A user can hold more than one active answer for a slot option (buying several slots
            // up to max_slots_per_user), and each answer carries its slots as ranges - the helper
            // aggregates across all of them, where usersonlist would only expose the newest answer
            // per user. Shared with the booking option detail page (see
            // output\bookingoption_description) so the two views can never name different slots.
            // At the cashier the list is rendered for the selected buyer, so we show the buyer's slots.
            $buyforuser = price::return_user_to_buy_for();
            $slotrows = slot_dto::build_booked_slot_rows($optionid, (int)$buyforuser->id);

            if (!$this->is_downloading()) {
                // Load the per-slot cancel module for EVERY slot option row - even rows without
                // booked slots or buttons. The options table re-renders rows via AJAX (e.g. right
                // after booking), where $PAGE->requires no longer executes; only the document-level
                // delegated listener bound during the initial page load catches the buttons that
                // appear in such a re-render. The module is tiny and no-ops without buttons.
                $PAGE->requires->js_call_amd('mod_booking/slotbooking/slot_release', 'init');
            }

            if (empty($slotrows)) {
                return '';
            }

            $slotlines = array_column($slotrows, 'label');
            $label = get_string('slot_report_numslots', 'mod_booking');
            $examinerlabel = get_string('slot_booked_examiners', 'mod_booking');

            // The examiner is part of what was booked, so a download that names the slot but not
            // the person the user is meeting is missing half the booking.
            $slotlines = [];
            foreach ($slotrows as $slotrow) {
                $slotlines[] = empty($slotrow['hasteachers'])
                    ? $slotrow['label']
                    : $slotrow['label'] . ' (' . $examinerlabel . ': ' . $slotrow['teacherlabel'] . ')';
            }

            if ($this->is_downloading()) {
                return $label . ': ' . implode(' | ', $slotlines);
            }

            $ret = html_writer::start_div('booking-showdates-area');
            $ret .= html_writer::start_div('booking-showdates-title');
            $ret .= html_writer::span(html_writer::tag('i', '', [
                'class' => 'fa fa-calendar fa-fw',
                'aria-hidden' => 'true',
            ]));
            $ret .= html_writer::span(html_writer::tag('b', s($label) . ':'));
            $ret .= html_writer::end_div();

            // Per-slot cancel buttons, same gate and same AMD module as the option detail page
            // (bookingoption_description_bookedslots.mustache): self-service only, option opted
            // into self-rebooking, cancellation policy allows it; per row the relative deadline
            // decides. Read-only rows stay plain text.
            // Not at the cashier: the rows belong to the selected buyer, the release is self-service only.
            $releaseavailable = (int)$buyforuser->id === (int)$USER->id
                && slot_mover::per_slot_release_available($optionid, (int)$USER->id);

            foreach ($slotrows as $slotrow) {
                $line = s($slotrow['label']);
                if (!empty($slotrow['hasteachers'])) {
                    $line .= html_writer::span(
                        html_writer::tag('i', '', [
                            'class' => 'fa fa-user-o fa-fw',
                            'aria-hidden' => 'true',
                        ]) . '&nbsp;' . s($slotrow['teacherlabel']),
                        'bo_bookedslot_teachers text-muted ms-2',
                        ['title' => $examinerlabel]
                    );
                }
                if ($releaseavailable && !empty($slotrow['cancelable'])) {
                    $releaselabel = get_string('slot_release_action', 'mod_booking');
                    $line .= html_writer::tag(
                        'button',
                        $OUTPUT->pix_icon('t/delete', ''),
                        [
                            'type' => 'button',
                            'class' => 'btn btn-sm btn-outline-danger icon-no-margin ms-auto booking-slot-release',
                            'data-action' => 'booking-slot-release',
                            'data-optionid' => $slotrow['optionid'],
                            'data-baid' => $slotrow['baid'],
                            'data-slotkey' => $slotrow['key'],
                            'data-slotlabel' => $slotrow['label'],
                            'aria-label' => $releaselabel,
                            'title' => $releaselabel,
                        ]
                    );
                }
                $ret .= html_writer::div($line, 'd-flex align-items-center flex-wrap gap-2');
            }

            $ret .= html_writer::end_div();

            // Same hidden data carrier the option detail page emits (see
            // bookingoption_description_slotoverview.mustache): when the user has no allowance
            // left, the booking button and the slot picker are blocked, so clicking the "Booked"
            // bar opens the option's remaining availability in a modal instead. The list itself is
            // drawn by the shared JS renderer; only the slot data travels in the page.
            // Skipped when the slotmove condition owns the button (self-rebooking enabled and
            // possible): its move prepage shows the same list interactively, and opening the
            // read-only overview on top would stack two modals whose focus traps fight.
            $slotmovecondition = new slotmove();
            if (
                $slotmovecondition->is_available($settings, (int)$USER->id)
                && !slot_availability::has_remaining_slot_capacity($optionid, (int)$USER->id)
            ) {
                $overviewslots = slot_dto::build_picker_slots($optionid, (int)$USER->id, true);
                if (!empty($overviewslots)) {
                    $ret .= html_writer::div('', '', [
                        'data-region' => 'slot-overview-source',
                        'data-optionid' => $optionid,
                        'data-slots' => json_encode($overviewslots),
                        'hidden' => 'hidden',
                    ]);
                    $PAGE->requires->js_call_amd('mod_booking/slotbooking/slot_overview_modal', 'init');
                }
            }

            return $ret;
        }

        $ret = '';
        if ($this->is_downloading()) {
            $datestrings = dates_handler::return_array_of_sessions_datestrings($optionid);
            $ret = implode(' | ', $datestrings);
        } else {
            // Use the renderer to output this column.
            $lang = current_language();
            $timezone = \core_date::get_user_timezone($USER);
            $timezonetoken = str_replace('/', '_', $timezone);

            $cachekey = "sessiondates{$optionid}{$lang}{$timezonetoken}";
            $cache = cache::make($this->cachecomponent, $this->rawcachename);

            if (
                !empty($settings->selflearningcourse)
                || !$ret = $cache->get($cachekey)
            ) {
                $data = new \mod_booking\output\col_coursestarttime($optionid, $booking);
                /** @var \mod_booking\output\renderer $output */
                $output = singleton_service::get_renderer('mod_booking');
                $ret = $output->render_col_coursestarttime($data);
                if (empty($settings->selflearningcourse)) {
                    $cache->set($cachekey, $ret);
                }
            }
        }
        return $ret;
    }

    /**
     * This function is called for each data row to add a link
     * for managing responses (booking_answers).
     *
     * @param object $values Contains object with all the values of record.
     * @return string $link Returns a link to report.php (manage responses).
     * @throws moodle_exception
     * @throws coding_exception
     */
    public function col_manageresponses($values) {
        global $CFG, $DB;

        // Link is empty on default.
        $link = '';

        $settings = singleton_service::get_instance_of_booking_option_settings($values->optionid, $values);
        $bookinganswers = singleton_service::get_instance_of_booking_answers($settings);

        if (booking_answers::count_places($bookinganswers->get_usersonlist()) > 0) {
            // Add a link to redirect to the booking option.
            $link = responses_url::for_option((int) $values->cmid, (int) $values->optionid);
            // Use html_entity_decode to convert "&amp;" to a simple "&" character.
            if ($CFG->version >= 2023042400) {
                // Moodle 4.2 needs second param.
                $link = html_entity_decode($link->out(), ENT_QUOTES);
            } else {
                // Moodle 4.1 and older.
                $link = html_entity_decode($link->out(), ENT_COMPAT);
            }

            if (!$this->is_downloading()) {
                // Only format as a button if it's not an export.
                $link = '<a href="' . $link . '" class="btn btn-secondary">'
                    . get_string('bstmanageresponses', 'mod_booking')
                    . '</a>';
            }
        }
        // Do not show a link if there are no answers.

        return $link;
    }

    /**
     * This function is called for each data row to allow processing of the
     * action button.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $action Returns formatted action button.
     * @throws moodle_exception
     * @throws coding_exception
     */
    public function col_action($values) {
        global $OUTPUT, $USER;

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_action: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        // NOTE: Do not use $this->cmid and $this->context because it might be that booking options come from different instances!
        // So we always need to retrieve them via singleton service for the current booking option ($values->id).
        $optionid = $values->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        // If $settings->cmid is missing, we show the settings object in debug mode, so we can investigate what happens.
        if (empty($settings->cmid)) {
            $debugmessage = "bookingoptions_wbtable function col_action: ";
            $debugmessage .= "cmid is missing from settings object - settings: ";
            $debugmessage .= json_encode($settings);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $cmid = $settings->cmid;
        $context = context_module::instance($cmid);
        $answersobject = singleton_service::get_instance_of_booking_answers($settings);
        $status = $answersobject->user_status($USER->id);

        // Set the returnurl to navigate back to after form is saved.

        $returnurloptions = ['id' => $cmid];
        if (!empty(optional_param('whichview', '', PARAM_ALPHAEXT))) {
            $returnurloptions['whichview'] = optional_param('whichview', '', PARAM_ALPHAEXT);
        }

        if (!empty(optional_param('optionid', '', PARAM_INT))) {
            $returnurloptions['optionid'] = optional_param('optionid', '', PARAM_INT);
        }

        $viewphpurl = new moodle_url('/mod/booking/view.php', $returnurloptions);
        $returnurl = $viewphpurl->out(false);

        // Capabilities.
        $canupdate = has_capability('mod/booking:updatebooking', $context);
        $isteacher = booking_check_if_teacher($values);
        $isteacherandcanedit = has_capability('mod/booking:editownoption', $context) && $isteacher;
        $isteacherandcanmanagebookings = has_capability('mod/booking:managebookingsownoption', $context) && $isteacher;
        $isteacherandcansendmail = has_capability('mod/booking:sendmailownoption', $context) && $isteacher;
        $isteacherandcaneditteachers = has_capability('mod/booking:editteachersownoption', $context) && $isteacher;
        // The menu itself opens with any of the capabilities for own options.
        $isteacherwithmenu = $isteacherandcanedit || $isteacherandcanmanagebookings
            || $isteacherandcansendmail || $isteacherandcaneditteachers;
        $isteacherandcancancel = has_capability('mod/booking:cancelownoption', $context) && $isteacher;
        $isteacherandcanduplicate = has_capability('mod/booking:duplicateownoption', $context) && $isteacher;

        $ddoptions = [];
        $ret = '<div class="menubar p-1 d-inline-flex flex-wrap align-items-center justify-content-end gap-1 ' .
            'mod-booking-option-actions" id="action-menu-' . $optionid . '-menubar" role="group" aria-label="' .
            get_string('actions') . '">';

        if ($status == MOD_BOOKING_STATUSPARAM_BOOKED) {
            // Entry ticket first, then the booking confirmation - both belong to the booked user.
            if ($this->showticketbutton) {
                $ticket = \mod_booking\local\ticket\ticket_manager::find_or_create_for_booked_user(
                    (int) $optionid,
                    (int) $USER->id
                );
                $ret .= \mod_booking\local\ticket\ticket_manager::render_download_button($ticket);
            }
            if ($this->showbookingconfirmation) {
                $ret .= html_writer::link(
                    new moodle_url(
                        '/mod/booking/viewconfirmation.php',
                        ['id' => $cmid, 'optionid' => $optionid]
                    ),
                    '<i class="icon fa fa-print fa-fw me-1" aria-hidden="true" title="' .
                        get_string('bookedtext', 'mod_booking') . '"></i>',
                    [
                        'target' => '_blank',
                        'class' => 'text-primary mod-booking-confirmation-link',
                        'title' => get_string('bookedtext', 'mod_booking'),
                        'aria-label' => get_string('bookedtext', 'mod_booking'),
                    ]
                );
            }
        }

        $canscan = \mod_booking\local\ticket\ticket_manager::is_enabled_for_option((int) $optionid)
            && \mod_booking\local\ticket\ticket_manager::can_scan((int) $cmid, (int) $optionid);
        if ($canscan && !($canupdate || $isteacherandcanedit)) {
            // Entry staff without editing rights get no dropdown, so the scanner is a button for them.
            $ret .= html_writer::link(
                new moodle_url('/mod/booking/scan.php', ['optionid' => $optionid]),
                '<i class="icon fa fa-qrcode fa-fw" aria-hidden="true" title="' .
                    get_string('ticketscanner', 'mod_booking') . '"></i>' . get_string('ticketscanner', 'mod_booking'),
                [
                    'class' => 'btn btn-outline-secondary btn-sm mod-booking-scanner-link',
                    'role' => 'button',
                    'aria-label' => get_string('ticketscanner', 'mod_booking'),
                ]
            );
        }

        if ($canupdate || $isteacherandcanedit) {
            $ret .= html_writer::link(
                new moodle_url(
                    '/mod/booking/editoptions.php',
                    [
                        'id' => $cmid,
                        'optionid' => $optionid,
                        'returnto' => 'url',
                        'returnurl' => $returnurl,
                    ]
                ),
                '<i class="icon fa fa-pen fa-fw me-1" aria-hidden="true" title="' .
                    get_string('editbookingoption', 'mod_booking') . '"></i>',
                [
                    'target' => '_self',
                    'class' => 'text-primary mod-booking-editoption-link',
                    'title' => get_string('editbookingoption', 'mod_booking'),
                    'aria-label' => get_string('editbookingoption', 'mod_booking'),
                ]
            );
        }

        if ($canupdate || $isteacherwithmenu) {
            if ($canupdate || $isteacherandcanedit) {
                $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(
                    new moodle_url(
                        '/mod/booking/editoptions.php',
                        [
                            'id' => $cmid,
                            'optionid' => $optionid,
                            'returnto' => 'url',
                            'returnurl' => $returnurl,
                        ]
                    ),
                    $OUTPUT->pix_icon('t/editstring', get_string('editbookingoption', 'mod_booking')) .
                    get_string('editbookingoption', 'mod_booking')
                ) . '</div>';
            }

            // The entry to "Manage bookings" is only offered while the site has not switched to the Bookings tracker.
            if (($canupdate || $isteacherandcanmanagebookings) && !responses_url::uses_bookingstracker()) {
                $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(
                    new moodle_url(
                        '/mod/booking/report.php',
                        [
                            'id' => $cmid,
                            'optionid' => $optionid,
                        ]
                    ),
                    '<i class="icon fa fa-ticket fa-fw" aria-hidden="true"
                        aria-label="' . get_string('manageresponses', 'mod_booking') .
                    '" title="' . get_string('manageresponses', 'mod_booking') . '" >
                    </i>' .
                    get_string('manageresponses', 'mod_booking')
                ) . '</div>';
            }

            if ($canupdate || $isteacherandcanmanagebookings) {
                $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(
                    new moodle_url(
                        '/mod/booking/report2.php',
                        [
                            'cmid' => $cmid,
                            'optionid' => $optionid,
                        ]
                    ),
                    '<i class="icon fa fa-sitemap fa-fw" aria-hidden="true"
                        aria-label="' . get_string('bookingstracker', 'mod_booking') .
                    '" title="' . get_string('bookingstracker', 'mod_booking') . '" >
                    </i>' .
                    get_string('bookingstracker', 'mod_booking')
                ) . '</div>';
            }

            if ($canscan) {
                $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(
                    new moodle_url('/mod/booking/scan.php', ['optionid' => $optionid]),
                    '<i class="icon fa fa-qrcode fa-fw" aria-hidden="true"
                        aria-label="' . get_string('ticketscanner', 'mod_booking') .
                    '" title="' . get_string('ticketscanner', 'mod_booking') . '" >
                    </i>' .
                    get_string('ticketscanner', 'mod_booking')
                ) . '</div>';
            }

            if (isloggedin() && !isguestuser() && $this->showfavoritestoggle) {
                $isfavorite = booking_option::user_has_favorite($USER->id, $optionid);
                $ddoptions[] = '<div class="dropdown-item">' . $this->render_toggle_favorite_action_button(
                    $optionid,
                    $USER->id,
                    $isfavorite,
                    '',
                    get_string($isfavorite ? 'removeoptionfromfavorites' : 'addoptiontofavorites', 'mod_booking')
                ) . '</div>';
            }

            // Book other users.
            // Slot booking options manage their participants per slot and cannot have users
            // booked here directly, so the "book other users" action is hidden for them.
            $isslotoption = (int)($settings->type ?? MOD_BOOKING_OPTIONTYPE_DEFAULT)
                === MOD_BOOKING_OPTIONTYPE_SLOTBOOKING;
            if (
                !$isslotoption &&
                has_capability('mod/booking:bookforothers', $context) &&
                (has_capability('mod/booking:subscribeusers', $context) ||
                    booking_check_if_teacher($values))
            ) {
                $subscribeusersurl = new moodle_url(
                    '/mod/booking/subscribeusers.php',
                    [
                        'id' => $cmid,
                        'optionid' => $optionid,
                        'returnto' => 'url',
                        'returnurl' => $returnurl,
                    ]
                );
                $ddoptions[] = '<div class="dropdown-item">' .
                    html_writer::link(
                        $subscribeusersurl,
                        $OUTPUT->pix_icon(
                            'i/users',
                            get_string('bookotherusers', 'mod_booking')
                        ) .
                        get_string('bookotherusers', 'mod_booking')
                    ) . '</div>';
            }

            $bookallstudentscapability = 'mod/booking:bookallstudents';
            if (
                get_capability_info($bookallstudentscapability, false) &&
                has_capability($bookallstudentscapability, $context)
            ) {
                $bookallstudentsurl = new moodle_url(
                    '/mod/booking/bulk_book_handler.php',
                    [
                        'optionid' => $optionid,
                        'sesskey' => sesskey(),
                    ]
                );

                $ddoptions[] = '<div class="dropdown-item">' .
                    html_writer::link(
                        $bookallstudentsurl,
                        $OUTPUT->pix_icon(
                            'i/users',
                            get_string('bookallstudents', 'mod_booking')
                        ) .
                        get_string('bookallstudents', 'mod_booking')
                    ) . '</div>';
            }

            if ($canupdate || $isteacherandcanmanagebookings) {
                $override = new override_user_field($cmid);
                $link = $override->get_circumvent_link($optionid);
                if (!empty($link)) {
                    $ddoptions[] = '<div class="dropdown-item">' .
                        html_writer::link(
                            '#',
                            $OUTPUT->pix_icon(
                                'i/link',
                                get_string('copycircumventlink', 'mod_booking')
                            ) .
                            get_string('copycircumventlink', 'mod_booking'),
                            [
                                'class' => 'copy_to_clipboard',
                                'onclick' => "navigator.clipboard.writeText('$link'); return false;",
                            ]
                        ) . '</div>';
                }
            }

            // Create booking option from each option date. Only options with at least two dates can be split.
            if ($canupdate && booking_option::can_be_split_into_optiondates($settings)) {
                $createfromoptiondateurl = new moodle_url(
                    '/mod/booking/editoptions.php',
                    [
                        'id' => $cmid,
                        'optionid' => $optionid,
                        'createfromoptiondates' => 1,
                        'returnurl' => $returnurl,
                    ]
                );
                $ddoptions[] = '<div class="dropdown-item">' .
                    html_writer::link(
                        $createfromoptiondateurl,
                        $OUTPUT->pix_icon(
                            'i/withsubcat',
                            get_string('createoptionsfromoptiondate', 'mod_booking')
                        ) .
                        get_string('createoptionsfromoptiondate', 'mod_booking')
                    ) . '</div>';
            }

            if (($canupdate || $isteacherandcansendmail) && get_config('booking', 'teachersallowmailtobookedusers')) {
                $mailtolink = booking_option::get_mailto_link_for_partipants($optionid);
                if (!empty($mailtolink)) {
                    $ddoptions[] = '<div class="dropdown-item">' .
                        html_writer::link($mailtolink, $OUTPUT->pix_icon(
                            't/email',
                            get_string('sendmailtoallbookedusers', 'mod_booking')
                        ) .
                            get_string('sendmailtoallbookedusers', 'booking')) .
                        '</div>';
                }
            }

            // Show link to optiondates-teachers-report (teacher substitutions).
            if ($canupdate || $isteacherandcaneditteachers) {
                $optiondatesteachersmoodleurl = new moodle_url(
                    '/mod/booking/optiondates_teachers_report.php',
                    ['cmid' => $cmid, 'optionid' => $optionid, 'returnto' => 'url', 'returnurl' => $returnurl]
                );
                $ddoptions[] = '<div class="dropdown-item">' .
                    html_writer::link(
                        $optiondatesteachersmoodleurl,
                        $OUTPUT->pix_icon(
                            'i/grades',
                            get_string('optiondatesteachersreport', 'mod_booking')
                        ) .
                        get_string('optiondatesteachersreport', 'mod_booking')
                    ) . '</div>';
            }

            // Show only one option.
            $onlyoneurl = new moodle_url(
                '/mod/booking/view.php',
                ['id' => $cmid, 'optionid' => $optionid, 'whichview' => 'showonlyone']
            );
            $ddoptions[] = '<div class="dropdown-item">' .
                html_writer::link(
                    $onlyoneurl,
                    $OUTPUT->pix_icon(
                        'i/publish',
                        get_string('onlythisbookingoption', 'mod_booking')
                    ) .
                    get_string('onlythisbookingoption', 'mod_booking')
                ) . '</div>';

            if ($canupdate) {
                // Save booking option as template.
                if (has_capability('mod/booking:manageoptiontemplates', $context)) {
                    if (!empty($optionid)) {
                        $ddoptions[] = '<div class="dropdown-item">
                            <i class="icon fa fa-fw fa-clipboard" aria-hidden="true"></i>' .
                            html_writer::link(
                                new moodle_url('/mod/booking/optiontemplatessettings.php', [
                                    'id' => $cmid,
                                    'optionid' => $optionid,
                                    'action' => 'copytotemplate',
                                    'sesskey' => sesskey(),
                                    'returnto' => 'url',
                                    'returnurl' => $returnurl,
                                ]),
                                get_string('copytotemplate', 'mod_booking'),
                                ['class' => 'd-inline']
                            ) . '</div>';
                    }
                }

                // Delete booking option: confirmation modal plus webservice call.
                // This replaced the old action=deletebookingoption URL flow on report.php.
                // The empty returnurl makes the modal reload the current page after the
                // deletion, so e.g. a shortcode page listing options of several booking
                // instances stays open and shows the option is gone.
                $deletetitle = $settings->get_title_with_prefix();
                $deletebookedcount = booking_answers::count_places($answersobject->get_usersonlist());
                if ($deletebookedcount > 0) {
                    $deletetitle .= ' (' . get_string('xusersarebooked', 'mod_booking', $deletebookedcount) . ')';
                }
                $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(
                    '#',
                    $OUTPUT->pix_icon('t/delete', get_string('deletethisbookingoption', 'mod_booking')) .
                    get_string('deletethisbookingoption', 'mod_booking'),
                    [
                        'onclick' =>
                            "var deletetrigger = this;
                            require(['mod_booking/deletebookingoptionmodal'], function(modal) {
                                modal.deleteBookingOption(" .
                                    $cmid . ", " .
                                    $optionid . ", " .
                                    json_encode($deletetitle) . ", '', deletetrigger);
                            });
                            return false;",
                    ]
                ) . '</div>';
            }
        }

        if ($canupdate || $isteacherandcanduplicate) {
            // Duplicate booking option.
            $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(new moodle_url(
                '/mod/booking/editoptions.php',
                [
                    'id' => $cmid,
                    'optionid' => -1,
                    'copyoptionid' => $optionid,
                    'returnto' => 'url',
                    'returnurl' => $returnurl,
                ]
            ), $OUTPUT->pix_icon(
                't/copy',
                get_string('duplicatebookingoption', 'mod_booking')
            ) . get_string('duplicatebookingoption', 'mod_booking')) . '</div>';
        } // End - Duplicate booking option.

        if ($canupdate || $isteacherandcancancel) {
            // Cancel booking options.
            // Find out if the booking option has a price or not.
            $optioninfo = $settings->return_booking_option_information($USER, false);
            $optionhasprice = empty($optioninfo['price']) ? false : true;

            if (
                $optionhasprice
                && class_exists('local_shopping_cart\shopping_cart')
                && !option_cancel_refund::is_handled_for((int)$optionid, $context)
            ) {
                // The option costs something and shopping cart is installed:
                // We have to cancel the shopping-cart way!
                if ($values->status == 1) {
                    // If booking option is already cancelled, we want to show the "undo cancel" button.
                    $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(
                        '#',
                        $OUTPUT->pix_icon('i/reload', '') .
                        get_string('undocancelthisbookingoption', 'mod_booking'),
                        [
                            'class' => 'undocancelallusers',
                            'data-id' => $optionid,
                            'data-componentname' => 'mod_booking',
                            'data-area' => 'option',
                            'onclick' =>
                                "require(['mod_booking/confirm_cancel'], function(init) {
                                    init.init('" . $optionid . "', '" . $values->status . "');
                                });",
                        ]
                    ) . "</div>";
                } else {
                    // Else we show the cancel button.
                    $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(
                        '#',
                        $OUTPUT->pix_icon('t/block', '') .
                        get_string('cancelallusers', 'mod_booking'),
                        [
                            'class' => 'cancelallusers',
                            'data-id' => $optionid,
                            'data-componentname' => 'mod_booking',
                            'data-area' => 'option',
                            'onclick' =>
                                "require(['local_shopping_cart/menu'], function(menu) {
                                    menu.confirmCancelAllUsersAndSetCreditModal('" . $optionid . "', 'mod_booking', 'option');
                                });",
                        ]
                    ) . "</div>";
                }
            } else {
                // The option has no price, shopping cart is not installed or another plugin refunds the buyers,
                // so we cancel the default booking way.
                if ($values->status == 1) {
                    // If booking option is already cancelled, we want to show the "undo cancel" button.
                    $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(
                        '#',
                        $OUTPUT->pix_icon('i/reload', '') .
                        get_string('undocancelthisbookingoption', 'mod_booking'),
                        [
                            'onclick' =>
                                "require(['mod_booking/confirm_cancel'], function(init) {
                                    init.init('" . $optionid . "', '" . $values->status . "');
                                });",
                        ]
                    ) . "</div>";
                } else {
                    // Else we show the cancel button.
                    $ddoptions[] = '<div class="dropdown-item">' . html_writer::link(
                        '#',
                        $OUTPUT->pix_icon('t/block', '') .
                        get_string('cancelthisbookingoption', 'mod_booking'),
                        [
                            'onclick' =>
                                "require(['mod_booking/confirm_cancel'], function(init) {
                                    init.init('" . $optionid . "', '" . $values->status . "');
                                });",
                        ]
                    ) . "</div>";
                }
            }
        } // End - Cancel booking options.

        foreach (core_plugin_manager::instance()->get_plugins_of_type('bookingextension') as $plugin) {
            $class = "\\bookingextension_{$plugin->name}\\{$plugin->name}";
            if (!class_exists($class)) {
                continue;
            }
            $ddoptionsfromplugin = $class::add_options_to_col_actions($settings, $context);
            if (!empty($ddoptionsfromplugin)) {
                $ddoptions[] = $ddoptionsfromplugin;
            }
        }

        // Add option to toggle favorite for users who are logged in and not guests.
        // It must be shown for everyone who can see the booking option, so we put it outside of the capability check.
        if (isloggedin() && !isguestuser() && $this->showfavoritestoggle) {
            $isfavorite = booking_option::user_has_favorite($USER->id, $optionid);
            $ret .= $this->render_toggle_favorite_action_button(
                $optionid,
                $USER->id,
                $isfavorite,
                'text-primary',
            );
        }

        if (!empty($ddoptions)) {
            $ret .= '<div class="dropdown d-inline">
                    <button class="bookingoption-edit-button dropdown-toggle btn btn-light btn-sm text-primary ms-1"
                        id="action-menu-toggle-' .
                        $optionid .
                        '" role="button" data-toggle="dropdown" data-bs-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false" aria-label="' . get_string('settings') . '">
                        <i class="icon fa fa-cog me-0" aria-hidden="true"
                            aria-label="' . get_string('settings') . '" title="' . get_string('settings') . '"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right dropdown-menu-end menu align-tr-br" id="action-menu-' .
                $optionid .
                '-menu" data-rel="menu-content"
                        aria-labelledby="action-menu-toggle-' . $optionid . '" role="menu" data-align="tr-br">';
            $ret .= implode($ddoptions);
            $ret .= '</div></div>';
        }

        $ret .= '</div>';

        return $ret;
    }

    /**
     * Render a wunderbyte action button used to toggle favorites.
     *
     * @param int $optionid
     * @param int $userid
     * @param bool $isfavorite
     * @param string $class
     * @param string $label
     * @return string
     */
    protected function render_toggle_favorite_action_button(
        int $optionid,
        int $userid,
        bool $isfavorite,
        string $class,
        string $label = ''
    ): string {
        global $OUTPUT;

        $titlestring = get_string($isfavorite ? 'removeoptionfromfavorites' : 'addoptiontofavorites', 'mod_booking');
        $ontitlestring = get_string('removeoptionfromfavorites', 'mod_booking');
        $offtitlestring = get_string('addoptiontofavorites', 'mod_booking');

        $data[] = [
            'label' => $label,
            'class' => $class,
            'iclass' => 'icon ' .  ($isfavorite ? 'fa-star' : 'fa-star-o'),
            'arialabel' => $titlestring,
            'title' => $titlestring,
            'ontitle' => $ontitlestring,
            'offtitle' => $offtitlestring,
            'id' => $optionid,
            'name' => 'toggle-favorite-' . $optionid,
            'methodname' => 'toggle_favorite',
            'nomodal' => true,
            'selectionmandatory' => false,
            'data' => [
                'userid' => $userid,
                'itemid' => $optionid,
                'favorited' => $isfavorite ? 1 : 0,
            ],
        ];

        table::transform_actionbuttons_array($data);

        return $OUTPUT->render_from_template('mod_booking/actionbutton/bookingfavorite', ['showactionbuttons' => $data]);
    }

    /**
     * This function is called for each data row to allow processing of the
     * minanswers value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing the minanswers description and value
     * @throws coding_exception
     */
    public function col_minanswers($values) {
        $ret = '';
        if (!empty($values->minanswers)) {
            if (!$this->is_downloading()) {
                $ret .= get_string('minanswers', 'mod_booking') . ": ";
            }
            $ret .= $values->minanswers;
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * "text depending on user status (statusdescription)" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing the text depending on userstatus
     * @throws coding_exception
     */
    public function col_statusdescription($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_statusdescription: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $ret = '';
        // NOTE: Do not use $this->cmid and $this->context because it might be that booking options come from different instances!
        // So we always need to retrieve them via singleton service for the current booking option ($values->id).
        $optionid = $values->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        // If $settings->cmid is missing, we show the settings object in debug mode, so we can investigate what happens.
        if (empty($settings->cmid)) {
            $debugmessage = "bookingoptions_wbtable function col_statusdescription: ";
            $debugmessage .= "cmid is missing from settings object - settings: ";
            $debugmessage .= json_encode($settings);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        $cmid = $settings->cmid;
        $bookingoption = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $bookinganswers = singleton_service::get_instance_of_booking_answers($settings);

        $statusdescription = $bookingoption->get_text_depending_on_status($bookinganswers);
        if (!empty($statusdescription)) {
            $ret = $statusdescription;
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * "description" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string $ret the return string
     * @throws coding_exception
     */
    public function col_description($values) {
        $optionid = $values->id;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $cmid = $settings->cmid;
        $values->description = placeholders_info::render_text($values->description, $cmid, $optionid);

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_description: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }
        if (empty(get_config("booking", "changedescriptionfield"))) {
            $description = $values->description;
        } else {
            $customfieldshortname = get_config("booking", "changedescriptionfield");
            $description = $settings->customfields[$customfieldshortname] ?? "";
        }
        // If we download, we want to show text only without HTML tags.
        if ($this->is_downloading()) {
            $description = strip_tags($description, '<br>');
            $description = str_replace('<br>', '\r\n', $description);
            return strip_tags($description);
        }

        $formatted = format_text($description);
        $ret = $formatted;

        // Setting booking/shortendescription: a short plain text preview instead of the collapsible description.
        // Built on every request and never cached, because the text may contain placeholders that were
        // filled with data of the current user (render_text above).
        $maxlength = (int)get_config('booking', 'collapsedescriptionmaxlength');
        if (!empty($maxlength) && get_config('booking', 'shortendescription')) {
            $plaintext = trim(preg_replace('/\s+/u', ' ', html_to_text($formatted, 0, false)));
            if ($plaintext === '') {
                return '';
            }
            return html_writer::div(shorten_text(s($plaintext), $maxlength, false, '…'), 'booking-option-shortdescription');
        }

        if (!empty(get_config('booking', 'collapsedescriptionmaxlength'))) {
            // Use the renderer to output this column.
            $lang = current_language();
            $optionid = $values->id;

            $cachekey = "shortdescription$optionid$lang";
            $cache = cache::make($this->cachecomponent, $this->rawcachename);

            if (
                !$ret = $cache->get($cachekey)
            ) {
                $maxlength = (int) get_config('booking', 'collapsedescriptionmaxlength');
                $ret = $formatted;
                // Show collapsible for long descriptions.
                $shortdescription = strip_tags($ret, '<br>');
                if (strlen($shortdescription) > $maxlength) {
                    $ret =
                        '<div>
                            <a data-toggle="collapse" data-bs-toggle="collapse"
								href="#collapseDescription' . $values->id . '" role="button"
                                aria-expanded="false" aria-controls="collapseDescription">
                                <i class="fa fa-info-circle" aria-hidden="true"></i>&nbsp;' .
                        get_string('showdescription', 'mod_booking') . '...</a>
                        </div>
                        <div class="collapse" id="collapseDescription' . $values->id . '">
                            <div class="card card-body border-1 mt-1 mb-1 me-3">' . $ret . '</div>
                        </div>';
                }

                $cache->set($cachekey, $ret);
            }
        }

        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * "bookingopeningtime" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing the booking opening time
     * @throws coding_exception
     */
    public function col_bookingopeningtime($values) {
        $bookingopeningtime = $values->bookingopeningtime;
        if (empty($bookingopeningtime)) {
            return '';
        }

        // Get userdate for the correct locale and language.
        $renderedbookingopeningtime = booking_format_userdate_with_timezone_abbr(
            $bookingopeningtime,
            get_string('strftimedatetime', 'langconfig')
        );
        if ($this->is_downloading()) {
            $ret = $renderedbookingopeningtime;
        } else {
            $ret = get_string('bookingopeningtime', 'mod_booking') . ": " . $renderedbookingopeningtime;
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * "col_bookingclosingtime" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing the booking closing time
     * @throws coding_exception
     */
    public function col_bookingclosingtime($values) {
        $bookingclosingtime = $values->bookingclosingtime;
        if (empty($bookingclosingtime)) {
            return '';
        }

        // Get userdate for the correct locale and language.
        $renderedbookingclosingtime = booking_format_userdate_with_timezone_abbr(
            $bookingclosingtime,
            get_string('strftimedatetime', 'langconfig')
        );
        if ($this->is_downloading()) {
            $ret = $renderedbookingclosingtime;
        } else {
            $ret = get_string('bookingclosingtime', 'mod_booking') . ": " . $renderedbookingclosingtime;
        }
        return $ret;
    }

    /**
     * This function is called for each data row to allow processing of the
     * "attachment" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing a link to the attachment
     * @throws coding_exception
     */
    public function col_attachment($values) {

        // If $values->id is missing, we show the values object in debug mode, so we can investigate what happens.
        if (empty($values->id)) {
            $debugmessage = "bookingoptions_wbtable function col_attachment: ";
            $debugmessage .= "id (optionid) is missing from values object - values: ";
            $debugmessage .= json_encode($values);
            debugging($debugmessage, DEBUG_DEVELOPER);
            return '';
        }

        return booking_option::render_attachments($values->id, 'mod-booking-option-attachments mb-2');
    }

    /**
     * This function is called for each data row to allow processing of the
     * "attachment" value.
     *
     * @param object $values Contains object with all the values of record.
     * @return string a string containing a link to the attachment
     * @throws coding_exception
     */
    public function col_competencies($values) {
        if (empty($values->competencies)) {
            return '';
        }

        // Button triggers filter for these checkboxes.
        $label = get_string('showsimilaroptions', 'mod_booking');
        return '<button id="loadcompetencybutton_' . $values->id . '"
            class="btn btn-light booking-competencies-trigger-filter-button"
            data-competency-ids="' . $values->competencies . '"
            data-table-uniqueid="' . $this->uniqueid . '"
            data-table-idstring="' . $this->idstring . '"
            data-bookingoptionid="' . $values->id . '">
            ' . $label . '</button>

            <div> Competencies: ' . $values->competencies . '</div>';
    }

    /**
     * Shows course progress if courseid is set.
     * Like col_completion, the progress belongs to the user acted for (foruserid), otherwise to the current user.
     *
     * @param object $values Contains object with all the values of record.
     * @return string the progress in the connected course, empty without course or without completion tracking
     * @throws coding_exception
     */
    public function col_progress($values) {
        global $USER;
        if (empty($values->courseid)) {
            return '';
        }
        $userid = !empty($this->foruserid) ? (int)$this->foruserid : (int)$USER->id;
        $progress = progress::get_course_progress_percentage(get_course($values->courseid), $userid);
        // Null if completion is disabled in the course or the user is not tracked: there is no progress to show.
        if ($progress === null) {
            return '';
        }
        return '| ' . round($progress, 2) . get_string('postprogressstring', 'mod_booking');
    }

    /**
     * This function is called for each data row to allow processing of columns which do not have a *_cols function.
     * @param mixed $colname
     * @param mixed $values
     * @return mixed
     */
    public function other_cols($colname, $values) {
        // Show the values of customfields if they have been added as column.
        $settings = singleton_service::get_instance_of_booking_option_settings($values->id);
        if (isset($settings->customfieldsfortemplates[$colname]['value'])) {
            if (
                is_string($settings->customfieldsfortemplates[$colname]['value'])
                || is_numeric($settings->customfieldsfortemplates[$colname]['value'])
            ) {
                return $settings->customfieldsfortemplates[$colname]['value'];
            } else if (is_array($settings->customfieldsfortemplates[$colname]['value'])) {
                return implode(', ', $settings->customfieldsfortemplates[$colname]['value']);
            }
        }
        return $values->$colname ?? '';
    }

    /**
     * Override recreateidstring to include display-only properties in the APPLICATION cache key.
     *
     * The wunderbyte_table encodedtables APPLICATION cache key is derived from the SQL hash only.
     * Two shortcode invocations with identical SQL but different display settings would therefore
     * collide in the APPLICATION cache (shared across all users/sessions). When the AJAX reload
     * fires after an action (e.g. favorites toggle), it loads the cached table object — which
     * might be the stale version without the correct display settings.
     *
     * By appending all display-only properties to the idstring, each unique display configuration
     * gets its own APPLICATION cache entry, preventing stale AJAX reloads. This includes
     * showdownloadbutton which is capability-based and must not leak between admin and regular users.
     *
     * tabletemplate and templatedata are included ONLY when the template switcher is NOT active.
     * When the template switcher is active, these properties change at runtime via action_switchtemplates
     * which calls return_encoded_table(true) → recreateidstring(). Including them would produce a new
     * tablecachehash on every template change, making the old hash — still held by the JS
     * queries[idstring].encodedtable — point to a deleted cache entry, so reloadAllTables would fail.
     * When there is no switcher (e.g. [myfavorites type=imageright]), these properties are static
     * configuration that must be in the hash to prevent collisions between differently-configured
     * shortcode instances with identical SQL.
     */
    public function recreateidstring(): void {
        parent::recreateidstring();

        /* Append all display-only properties that can differ between shortcode invocations
        with identical SQL but different args (favorites=1, etc.) or capabilities.
        For myfavoritestable we include the full uniqueid rather than just a '1' flag.
        Two myfavoritestable instances can have identical SQL/context/template but live in
        different render contexts (shortcode vs view.php tab). Their uniqueids differ
        (e.g. "{md5pageurl} myfavoritestable0" vs "cmid_N_userid_N myfavoritestable"), so
        including the uniqueid gives each instance its own APPLICATION cache slot and its
        own JS queries[idstring] entry.  Without this, a template-switcher action on one
        table silently overwrites queries[idstring].encodedtable for the other, causing the
        wrong template to be used on the next reloadAllTables call. */
        $myfavoriteskey = strpos($this->uniqueid, 'myfavoritestable') !== false
            ? 'myfavoritestable' : '0';

        $realuniquestring =
            ($this->showfavoritestoggle ? '1' : '0') . '|' .
            ($this->showticketbutton ? '1' : '0') . '|' .
            ($this->showbookingconfirmation ? '1' : '0') . '|' .
            ($this->showreloadbutton ? '1' : '0') . '|' .
            ($this->showdownloadbutton ? '1' : '0') . '|' .
            ($this->showcountlabel ? '1' : '0') . '|' .
            ($this->showfilterontop ? '1' : '0') . '|' .
            ($this->filteronloadinactive ? '1' : '0') . '|' .
            $myfavoriteskey;

        // Only include tabletemplate and templatedata when there is no active template switcher.
        // With a switcher, these change dynamically and must not alter the cache key (see docblock).
        if (empty($this->switchtemplates['templates'])) {
            $realuniquestring .=
                '|' . ($this->tabletemplate ?? '') .
                '|' . json_encode($this->templatedata ?? []);
        }

        $this->idstring = md5($this->idstring . $realuniquestring);
    }

    /**
     * Override query_db_cached to inject the favorites IN-clause from the current
     * user preference just before each query. The myfavoritestable SQL stored in
     * the APPLICATION cache contains no baked-in option IDs; this method supplies
     * them dynamically so the result is always current without any cache patching.
     *
     * bypasscache = true ensures the rawdata SESSION cache is never used for the
     * favorites table (user requirement: "should not be cached").
     *
     * @param int $pagesize
     * @param bool $useinitialsbar
     * @return void
     */
    public function query_db_cached($pagesize, $useinitialsbar = true) {
        global $DB, $USER;

        if (strpos($this->uniqueid, 'myfavoritestable') !== false) {
            // Always query fresh — never serve stale cached results.
            $this->bypasscache = true;

            $favoriteoptionids = booking_option::get_user_favorite_optionids($USER->id);
            if (empty($favoriteoptionids)) {
                // Keep SQL valid for empty favorites.
                $favoriteoptionids = [0];
            }

            [$inoptionids, $inparams] = $DB->get_in_or_equal(
                $favoriteoptionids,
                SQL_PARAMS_NAMED,
                'favopt'
            );

            $this->sql->params = array_merge($this->sql->params, $inparams);

            // Always append a fresh IN-clause for the current user's favorites.
            $this->sql->where .= " AND id $inoptionids";
        }

        parent::query_db_cached($pagesize, $useinitialsbar);
    }

    /**
     * Toggle star favorite state for the current user and option.
     *
     * @param int $optionid
     * @param string $data
     * @return array
     */
    public function action_toggle_favorite(int $optionid, string $data): array {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return [
                'success' => 0,
                'message' => get_string('accessdenied', 'mod_booking'),
            ];
        }

        $dataobject = json_decode($data);
        $userid = (int)($dataobject->userid ?? 0);
        if (empty($userid)) {
            $userid = (int)$USER->id;
        }

        $result = booking_option::toggle_favorite_user($userid, $optionid);

        if (!empty($result['error'])) {
            return [
                'success' => 0,
                'message' => $result['error'],
            ];
        }

        return [
            'success' => 1,
            'message' => '',
        ];
    }
}
