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
 * This file contains the definition for the renderable classes for bookingoption dates.
 *
 * @package   mod_booking
 * @copyright 2022 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author    Bernhard Fischer
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\output;

use coding_exception;
use context_module;
use context_system;
use dml_exception;
use local_wunderbyte_table\filters\types\customfieldfilter;
use local_wunderbyte_table\filters\types\datepicker;
use local_wunderbyte_table\filters\types\standardfilter;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\booking;
use mod_booking\booking_option;
use mod_booking\booking_settings;
use mod_booking\customfield\booking_handler;
use mod_booking\elective;
use mod_booking\filters\available_places;
use mod_booking\filters\bookable_startingsoon;
use mod_booking\option\fields\competencies;
use mod_booking\shortcodes;
use mod_booking\shortcodes_handler;
use mod_booking\singleton_service;
use mod_booking\table\bookingoptions_wbtable;
use mod_booking\table\bulkoperations_table;
use mod_booking\utils\wb_payment;
use moodle_exception;
use moodle_url;
use renderer_base;
use renderable;
use templatable;

/**
 * This file contains the definition for the renderable classes for booked users.
 *
 * It is used to display a slightly configurable list of booked users for a given booking option.
 *
 * @package     mod_booking
 * @copyright   2022 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author      Bernhard Fischer
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class view implements renderable, templatable {
    /** @var int $cmid course module id */
    private $cmid = null;

    /** @var int $bookingid id of the booking instance */
    private $bookingid = null;

    /** @var int $defaultoptionsort */
    private $defaultoptionsort = null;

    /** @var int $defaultsortorder */
    private $defaultsortorder = null;

    /** @var string $renderedactiveoptionstable the rendered active options table */
    private $renderedactiveoptionstable = null;

    /** @var string $renderedalloptionstable the rendered all options table */
    private $renderedalloptionstable = null;

    /** @var string $renderedmyoptionstable the rendered my options table */
    private $renderedmyoptionstable = null;

    /** @var string $renderedmyfavoritestable the rendered favorites table */
    private $renderedmyfavoritestable = null;

    /** @var string $renderedoptionsiteachtable the rendered table of options I teach */
    private $renderedoptionsiteachtable = null;

    /** @var string $renderedresponsiblecontacttable the rendered table of options I teach */
    private $renderedresponsiblecontacttable = null;

    /** @var string $renderedshowonlyonetable the rendered table of one specific option */
    private $renderedshowonlyonetable = null;

    /** @var string $renderedmyinstitutiontable the rendered table of all options of a specific institution */
    private $renderedmyinstitutiontable = null;

    /** @var string $renderedvisibleoptionstable the rendered table of all options which are visible */
    private $renderedvisibleoptionstable = null;

    /** @var string $renderedinvisibleoptionstable the rendered table of all options which are invisible */
    private $renderedinvisibleoptionstable = null;

    /** @var string $renderedfieldofstudyoptionstable the rendered table of all options from my field of study */
    private $renderedfieldofstudyoptionstable = null;

    /** @var string $renderedwhatsnewtable the rendered "What's new?" table */
    private $renderedwhatsnewtable = null;

    /** @var string $renderedbulkoperationstable the rendered bulk operations table */
    private $renderedbulkoperationstable = null;

    /** @var string $myinstitutionname */
    private $myinstitutionname = null;

    /** @var string $showall */
    private $showall = null; // We kept this name for backwards compatibility!

    /** @var string $mybooking */
    private $mybooking = null; // We kept this name for backwards compatibility!

    /** @var string $myfavorites */
    private $myfavorites = null;

    /** @var string $myoptions */
    private $myoptions = null; // We kept this name for backwards compatibility!

    /** @var string $optionsiamresponsiblefor */
    private $optionsiamresponsiblefor = null;

    /** @var string $myinstitution */
    private $myinstitution = null; // We kept this name for backwards compatibility!

    /** @var string $showactive */
    private $showactive = null; // We kept this name for backwards compatibility!

    /** @var string $showonlyone */
    private $showonlyone = null; // We kept this name for backwards compatibility!

    /** @var string $showvisible */
    private $showvisible = null;

    /** @var string $showinvisible */
    private $showinvisible = null;

    /** @var string $showfieldofstudy */
    private $showfieldofstudy = null;

    /** @var string $showwhatsnew */
    private $showwhatsnew = null;

    /** @var string $bulkoperations */
    private $bulkoperations = null;

    /** @var string $renderelectivetable */
    private $renderelectivetable = null;

    /** @var array $electivemodal */
    private $electivemodal = null;

    /** @var bool $showheaderimageleft */
    private $showheaderimageleft = null;

    /** @var bool $showheaderimageright */
    private $showheaderimageright = null;

    /** @var bool $showheaderimagelefthalf */
    private $showheaderimagelefthalf = null;

    /** @var bool $noheaderimage */
    private $noheaderimage = null;

    /** @var string $whatsnewtabtitle */
    private $whatsnewtabtitle = null;

    /**
     * Constructor
     *
     * @param int $cmid
     * @param string $whichview
     * @param int $optionid
     * @param bool $onlywhichview
     */
    public function __construct(int $cmid, string $whichview = '', int $optionid = 0, bool $onlywhichview = false) {
        global $USER, $PAGE;

        $this->cmid = $cmid;

        $context = context_system::instance();
        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);
        $this->bookingid = $bookingsettings->id;

        // Default sort column and sort order from booking settings.
        $this->defaultoptionsort = $bookingsettings->defaultoptionsort;
        $this->defaultsortorder = $bookingsettings->defaultsortorder;

        // If we do not have a whichview from URL, we use the default from instance settings.
        if (empty($whichview)) {
            if (!empty($bookingsettings->whichview)) {
                $whichview = $bookingsettings->whichview;
                $showviews = explode(',', $bookingsettings->showviews);
            } else {
                $whichview = 'showall'; // Fallback.
            }
        }

        if ($onlywhichview) {
            $showviews = [$whichview];
        } else {
            $showviews = explode(',', $bookingsettings->showviews);
        }

        // These params are used to determine the active tabs in the mustache template.
        switch ($whichview) {
            case 'showactive':
                $this->showactive = true;
                break;
            case 'showonlyone':
                if (!empty($optionid)) {
                    $this->showonlyone = true;
                    $this->renderedshowonlyonetable = $this->get_rendered_showonlyone_table($optionid);
                    return;
                } else {
                    $this->showall = true;
                }
                break;
            case 'mybooking':
                $this->mybooking = true;
                break;
            case 'myfavorites':
                $this->myfavorites = true;
                break;
            case 'myoptions':
                $this->myoptions = true;
                break;
            case 'optionsiamresponsiblefor':
                $this->optionsiamresponsiblefor = true;
                break;
            case 'myinstitution':
                $this->myinstitution = true;
                break;
            case 'showvisible':
                // Tab will only be shown to users with the 'canseeinvisibleoptions' capability.
                // For participants we use the "showall" table as they will only see visible options anyway.
                if (has_capability('mod/booking:canseeinvisibleoptions', $context)) {
                    $this->showvisible = true;
                }
                break;
            case 'showinvisible':
                // Tab will only be shown to users with the 'canseeinvisibleoptions' capability.
                if (has_capability('mod/booking:canseeinvisibleoptions', $context)) {
                    $this->showinvisible = true;
                }
                break;
            case 'bulkoperations':
                // Tab will only be shown to users with the 'executebulkoperations' capability in module context.
                if (has_capability('mod/booking:executebulkoperations', context_module::instance($cmid))) {
                    $this->bulkoperations = true;
                }
                break;
            case 'showfieldofstudy':
                $this->showfieldofstudy = true;
                break;
            case 'showwhatsnew':
                // The "What's new?" tab is a PRO feature.
                if (wb_payment::pro_version_is_activated()) {
                    $this->showwhatsnew = true;
                }
                break;
            case 'shownothing':
                // Don't do anything.
                $showviews = [];
                break;
            case 'showall':
            default:
                $this->showall = true;
                break;
        }

        // Special case: Elective table. This is only shown when the elective feature is enabled...
        // ... and the user is logged in (and not a guest).
        // When the elective table is active, no other tab is shown.
        if (
            isloggedin()
            && !isguestuser()
            && !empty($bookingsettings->iselective)
        ) {
            [$tablestring, $rawdata] = $this->get_rendered_elective_table();

            $this->renderelectivetable = $tablestring;
            $modal = new elective_modal($bookingsettings, $rawdata);
            $this->electivemodal = $modal->return_as_array();

            // Get booking settings.
            $booking = singleton_service::get_instance_of_booking_settings_by_cmid($bookingsettings->cmid);

            $this->electivemodal['maxcredits'] = $booking->maxcredits;
            $this->electivemodal['creditsleft'] = elective::return_credits_left($booking);
            $this->electivemodal['isteacherorderforced'] = empty($booking->enforceteacherorder) ? false : true;

            $PAGE->requires->js_call_amd('mod_booking/elective-sorting', 'electiveSorting');

            return; // Elective tab only.
        }

        // All options (also shown to guest users).
        if (in_array('showall', $showviews)) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'showall';
            $this->renderedalloptionstable = $this->get_rendered_all_options_table($lazy);
        }

        // The following tables must only be shown to users who are logged in. Not to guests.
        if (isguestuser() || !isloggedin()) {
            return;
        }

        // Active options.
        if (in_array('showactive', $showviews)) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'showactive';
            $this->renderedactiveoptionstable = $this->get_rendered_active_options_table($lazy);
        }

        // My bookings.
        if (in_array('mybooking', $showviews)) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'mybooking';
            $this->renderedmyoptionstable = $this->get_rendered_my_booked_options_table($lazy);
        }

        // My favorites (PRO feature, requires enablefavoritestoggle setting).
        if (
            in_array('myfavorites', $showviews) &&
            wb_payment::pro_version_is_activated() &&
            get_config('booking', 'enablefavoritestoggle')
        ) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'myfavorites';
            $this->renderedmyfavoritestable = $this->get_rendered_my_favorite_options_table($lazy);
        }

        // Options I teach.
        if (in_array('myoptions', $showviews) && booking_check_if_teacher()) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'myoptions';
            $this->renderedoptionsiteachtable = $this->get_rendered_table_for_teacher($USER->id, true, true, true, $lazy);
        }

        // Options I am responsible for (as responsible contact).
        if (in_array('optionsiamresponsiblefor', $showviews)) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'optionsiamresponsiblefor';
            // Note: the method takes no userid (it resolves $USER itself); the first
            // three parameters are the tfilter/tsearch/tsort booleans (issue #2212).
            $this->renderedresponsiblecontacttable =
                $this->get_rendered_table_for_responsible_contact(true, true, true, $lazy);
        }

        // Only the booking options of my institution.
        if (in_array('myinstitution', $showviews) && !empty($USER->institution)) {
            $this->myinstitutionname = $USER->institution;
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'myinstitution';
            $this->renderedmyinstitutiontable = $this->get_rendered_myinstitution_table($USER->institution, $lazy);
        }

        // Only show visible options.
        if (in_array('showvisible', $showviews) && has_capability('mod/booking:canseeinvisibleoptions', $context)) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'showvisible';
            $this->renderedvisibleoptionstable = $this->get_rendered_visible_options_table($lazy);
        }

        // Only show invisible options.
        if (in_array('showinvisible', $showviews) && has_capability('mod/booking:canseeinvisibleoptions', $context)) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'showinvisible';
            $this->renderedinvisibleoptionstable = $this->get_rendered_invisible_options_table($lazy);
        }

        // Bulk operations (gated by capability in module context).
        if (
            in_array('bulkoperations', $showviews)
            && has_capability('mod/booking:executebulkoperations', context_module::instance($cmid))
        ) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'bulkoperations';
            $this->renderedbulkoperationstable = $this->get_rendered_bulkoperations_table($lazy);
        }

        // Field of study options.
        if (in_array('showfieldofstudy', $showviews)) {
            // If we show this table first, we don't load it lazy.
            $lazy = $whichview !== 'showfieldofstudy';
            // This tab renders via the shortcode, so the favorites star is passed on as shortcode argument.
            $favoritesarg = self::favoritestoggle_is_enabled() ? ' favorites=1' : '';
            // The shortcode is rendered by this page itself, so it needs no shortcode password.
            $this->renderedfieldofstudyoptionstable = shortcodes_handler::render_trusted(
                '[fieldofstudyoptions sortby="coursestarttime" sortorder="asc"' . $favoritesarg . ']'
            );
        }

        // PRO feature: "What's new?" tab.
        if (wb_payment::pro_version_is_activated()) {
            if (in_array('showwhatsnew', $showviews)) {
                // If we show this table first, we don't load it lazy.
                $lazy = $whichview !== 'showwhatsnew';
                $this->renderedwhatsnewtable = $this->get_rendered_whatsnew_table($lazy);

                // Get the tab title.
                $this->whatsnewtabtitle = get_string('whatsnew', 'mod_booking');
            }
        }
    }

    /**
     * Render table for elective.
     * @return array the rendered table
     */
    public function get_rendered_elective_table(): array {
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $electivetable = new bookingoptions_wbtable("cmid_{$cmid} electivetable");
        self::declare_table_access($electivetable, $cmid);

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($electivetable, true, true, true);

        $wherearray = ['bookingid' => (int)$booking->id];
        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    $booking->context,
                    [],
                    $wherearray,
                    null,
                    [MOD_BOOKING_STATUSPARAM_BOOKED],
                    '',
                    '',
                    $electivetable
                );
        $electivetable->set_filter_sql($fields, $from, $where, $filter, $params);

        $out = $electivetable->outhtml($booking->get_pagination_setting(), true);

        return [$out, $electivetable->rawdata];
    }

    /**
     * Render table for all booking options.
     * @param bool $lazy
     * @return string
     * @throws coding_exception
     * @throws dml_exception
     * @throws moodle_exception
     */
    public function get_rendered_all_options_table($lazy = false): string {
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $allbookingoptionstable = new bookingoptions_wbtable("cmid_{$cmid} allbookingoptionstable");
        self::declare_table_access($allbookingoptionstable, $cmid);

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($allbookingoptionstable, true, true, true);

        $wherearray = ['bookingid' => (int)$booking->id];
        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    $booking->context,
                    [],
                    $wherearray,
                    null,
                    [MOD_BOOKING_STATUSPARAM_BOOKED],
                    '',
                    '',
                    $allbookingoptionstable
                );
        $allbookingoptionstable->set_filter_sql($fields, $from, $where, $filter, $params);

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $allbookingoptionstable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $allbookingoptionstable->outhtml($booking->get_pagination_setting(), true);
        }

        return $out;
    }

    /**
     * Render table for active booking options.
     * @param bool $lazy for lazy-loading
     * @return string the rendered table
     */
    public function get_rendered_active_options_table($lazy = false) {
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $activebookingoptionstable = new bookingoptions_wbtable("cmid_{$cmid} activebookingoptionstable");
        self::declare_table_access($activebookingoptionstable, $cmid);

        $wherearray = [
            'bookingid' => (int)$booking->id,
            'status' => 0, // Active. Not cancelled.
        ];
        $additionalwhere = '(COALESCE(courseendtime, 0) = 0 OR courseendtime > :timenow)';

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($activebookingoptionstable, true, true, true);

        [$fields, $from, $where, $params, $filter] =
            booking::get_options_filter_sql(
                0,
                0,
                '',
                null,
                $booking->context,
                [],
                $wherearray,
                null,
                [MOD_BOOKING_STATUSPARAM_BOOKED],
                $additionalwhere,
                '',
                $activebookingoptionstable
            );

        // Timenow is today at at 00.00.
        // The test is on courseendtime, if it has finished not already yesterday.
        $params['timenow'] = strtotime('today 00:00');
        $activebookingoptionstable->set_filter_sql($fields, $from, $where, $filter, $params);

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $activebookingoptionstable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $activebookingoptionstable->outhtml($booking->get_pagination_setting(), true);
        }
        return $out;
    }

    /**
     * Render table for my own booked options.
     * @param bool $lazy for lazy-loading
     * @return string the rendered table
     */
    public function get_rendered_my_booked_options_table($lazy = false) {
        global $USER;

        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $mybookingoptionstable = new bookingoptions_wbtable("cmid_{$cmid}_userid_{$USER->id} mybookingoptionstable");
        self::declare_table_access($mybookingoptionstable, $cmid, 'mod/booking:view', (int)$USER->id);

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($mybookingoptionstable, true, true, true);

        $wherearray = ['bookingid' => (int)$booking->id];
        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    $booking->context,
                    [],
                    $wherearray,
                    $USER->id,
                    [MOD_BOOKING_STATUSPARAM_BOOKED],
                    '',
                    '',
                    $mybookingoptionstable
                );

        $mybookingoptionstable->set_filter_sql($fields, $from, $where, $filter, $params);

        // For mybookingstable we need to apply a different cache, because it changes with every booking of a user.
        $mybookingoptionstable->define_cache('mod_booking', 'mybookingoptionstable');

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $mybookingoptionstable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $mybookingoptionstable->outhtml($booking->get_pagination_setting(), true);
        }

        return $out;
    }

    /**
     * Render table for my favorite options.
     *
     * @param bool $lazy for lazy-loading
     * @return string the rendered table
     */
    public function get_rendered_my_favorite_options_table($lazy = false): string {
        global $USER;

        $cmid = $this->cmid;
        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $myfavoritestable = new bookingoptions_wbtable("cmid_{$cmid}_userid_{$USER->id} myfavoritestable");
        self::declare_table_access($myfavoritestable, $cmid, 'mod/booking:view', (int)$USER->id);

        // Initialize the default columns, headers, settings and layout for the table.
        // The favorites toggle is set in there (the tab is only reachable when the feature is enabled).
        $this->wbtable_initialize_layout($myfavoritestable, true, true, true);

        $wherearray = ['bookingid' => (int)$booking->id];

        [$fields, $from, $where, $params, $filter] =
            booking::get_options_filter_sql(
                0,
                0,
                '',
                null,
                $booking->context,
                [],
                $wherearray,
                null,
                [MOD_BOOKING_STATUSPARAM_BOOKED],
                '',
                '',
                $myfavoritestable
            );

        $myfavoritestable->set_filter_sql($fields, $from, $where, $filter, $params);
        /* We can use the same cache as for mybooking, because the favorite status
        is stored in the user session and not in the table itself. */
        $myfavoritestable->define_cache('mod_booking', 'mybookingoptionstable');

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $myfavoritestable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $myfavoritestable->outhtml($booking->get_pagination_setting(), true);
        }

        return $out;
    }

    /**
     * Render table all options a specified teacher is teaching.
     * @param int $teacherid
     * @param bool $tfilter turn on filter in wunderbyte table
     * @param bool $tsearch turn on search in wunderbyte table
     * @param bool $tsort turn on sorting in wunderbyte table
     * @param bool $lazy for lazy-loading
     * @return string the rendered table
     */
    public function get_rendered_table_for_teacher(
        int $teacherid,
        bool $tfilter = true,
        bool $tsearch = true,
        bool $tsort = true,
        bool $lazy = false
    ) {
        global $USER;

        $cmid = $this->cmid;
        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $teacheroptionstable = new bookingoptions_wbtable("cmid_{$cmid}_teacherid_{$teacherid} teacheroptionstable");

        // Initialize the default columns, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($teacheroptionstable, $tfilter, $tsearch, $tsort);

        $wherearray = [
            'bookingid' => (int)$booking->id,
            'teacherobjects' => '%"id":' . $teacherid . ',%',
        ];

        $visibilityoverridemode = MOD_BOOKING_VISIBILITY_OVERRIDE_DEFAULT;
        $bypassteacherid = 0;
        if (isloggedin() && !isguestuser() && (int)$USER->id === (int)$teacherid) {
            // Visibility override applies only on the teacher's own page.
            $visibilityoverridemode = (int)get_config('booking', 'teacherpagevisibilitymode');
            // The teacher sees the own options even if the availability SQL filter would hide them.
            $bypassteacherid = (int)$teacherid;
        }

        [$fields, $from, $where, $params, $filter] =
            booking::get_options_filter_sql(
                0,
                0,
                '',
                null,
                $booking->context,
                [],
                $wherearray,
                null,
                [MOD_BOOKING_STATUSPARAM_BOOKED],
                '',
                '',
                $teacheroptionstable,
                $visibilityoverridemode,
                $bypassteacherid
            );

        $teacheroptionstable->set_filter_sql($fields, $from, $where, $filter, $params);

        $teacheroptionstable->showreloadbutton = false; // No reload button on teacher pages.
        if ($bypassteacherid > 0) {
            // On the own page the teacher also sees options that are hidden from others.
            self::declare_table_access($teacheroptionstable, $cmid, 'mod/booking:view', $bypassteacherid);
        } else {
            // Teacher pages need to be accessible without login.
            $teacheroptionstable->declare_public_access();
        }

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $teacheroptionstable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $teacheroptionstable->outhtml($booking->get_pagination_setting(), true);
        }

        return $out;
    }

    /**
     * Render table for options where I'm a responsible contact.
     * @param bool $tfilter turn on filter in wunderbyte table
     * @param bool $tsearch turn on search in wunderbyte table
     * @param bool $tsort turn on sorting in wunderbyte table
     * @param bool $lazy for lazy-loading
     * @return string|null the rendered table
     */
    public function get_rendered_table_for_responsible_contact(
        bool $tfilter = true,
        bool $tsearch = true,
        bool $tsort = true,
        bool $lazy = false
    ) {
        global $USER;
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $responsiblecontacttable = new bookingoptions_wbtable("cmid_{$cmid} responsiblecontacttable");
        self::declare_table_access($responsiblecontacttable, $cmid, 'mod/booking:view', (int)$USER->id);

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($responsiblecontacttable, $tfilter, $tsearch, $tsort);

        $wherearray = ['bookingid' => (int)$booking->id];
        $additionalwhere = "CONCAT(',', responsiblecontact, ',') LIKE '%," . $USER->id . ",%'";

        [$fields, $from, $where, $params, $filter] =
            booking::get_options_filter_sql(
                0,
                0,
                '',
                null,
                $booking->context,
                [],
                $wherearray,
                null,
                [MOD_BOOKING_STATUSPARAM_BOOKED],
                $additionalwhere,
                '',
                $responsiblecontacttable
            );
        $responsiblecontacttable->set_filter_sql($fields, $from, $where, $filter, $params);

        $responsiblecontacttable->showreloadbutton = false; // No reload button on teacher pages.

        if ($lazy) {
            global $DB;
            // Hide the tab without building the whole table: the previous full
            // printtable() run (including the filter value counts over the whole
            // instance) was only needed for the rawdata empty check below - a
            // cheap existence check answers that question too (issue #2212).
            if (!$DB->record_exists_sql("SELECT 'x' FROM {$from} WHERE {$where}", $params)) {
                return null;
            }

            [$idstring, $encodedtable, $out]
                = $responsiblecontacttable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $responsiblecontacttable->outhtml($booking->get_pagination_setting(), true);

            // Return null if no rows are there, so no tab will be rendered.
            if (empty($responsiblecontacttable->rawdata)) {
                return null;
            }
        }

        return $out;
    }

    /**
     * Render table for one specific booked option.
     * @param int $optionid
     * @param int|null $forceviewparam optional MOD_BOOKING_VIEW_PARAM_* to force (e.g. cards) instead of the instance default
     * @param bool $tablechrome whether to render the surrounding table chrome (search, pagination, etc.)
     * @return string the rendered table
     */
    public function get_rendered_showonlyone_table(int $optionid, ?int $forceviewparam = null, bool $tablechrome = true) {
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table. A forced view gets its own unique id so it never returns a cached render
        // of the default (e.g. list) view that was produced for the same option under the shared id.
        $tablesuffix = $forceviewparam !== null ? "_view{$forceviewparam}" : '';
        $showonlyonetable = new bookingoptions_wbtable("cmid_{$cmid}_optionid_{$optionid}{$tablesuffix} showonlyonetable");
        self::declare_table_access($showonlyonetable, $cmid);

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($showonlyonetable, false, false, false, $forceviewparam);

        if (!$tablechrome) {
            // Compact single-option embed (e.g. the AI agent renders one preview card per option):
            // a count label, reload and download button on every one-row card are pure noise.
            $showonlyonetable->showcountlabel = false;
            $showonlyonetable->showreloadbutton = false;
            $showonlyonetable->showdownloadbutton = false;
            $showonlyonetable->showdownloadbuttonatbottom = false;
        }

        $wherearray = [
            'bookingid' => (int) $booking->id,
            'id' => $optionid,
        ];
        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    $booking->context,
                    [],
                    $wherearray,
                    null,
                    [MOD_BOOKING_STATUSPARAM_BOOKED],
                    '',
                    '',
                    $showonlyonetable
                );
        $showonlyonetable->set_filter_sql($fields, $from, $where, $filter, $params);

        $out = $showonlyonetable->outhtml(1, true);

        return $out;
    }

    /**
     * Render table for all options with a specific institution.
     * @param string $institution
     * @param bool $lazy for lazy-loading
     * @return string the rendered table
     */
    public function get_rendered_myinstitution_table(string $institution, $lazy = false) {
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $myinstitutiontable = new bookingoptions_wbtable("cmid_{$cmid} myinstitutiontable");
        self::declare_table_access($myinstitutiontable, $cmid);

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($myinstitutiontable, true, true, true);

        $wherearray = [
            'bookingid' => (int) $booking->id,
            'institution' => $institution,
        ];
        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    $booking->context,
                    [],
                    $wherearray,
                    null,
                    [MOD_BOOKING_STATUSPARAM_BOOKED],
                    '',
                    '',
                    $myinstitutiontable
                );
        $myinstitutiontable->set_filter_sql($fields, $from, $where, $filter, $params);

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $myinstitutiontable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $myinstitutiontable->outhtml($booking->get_pagination_setting(), true);
        }

        return $out;
    }

    /**
     * Render table for all options which are visible.
     * @param bool $lazy for lazy-loading
     * @return string the rendered table
     */
    public function get_rendered_visible_options_table($lazy = false) {
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $visibleoptionstable = new bookingoptions_wbtable("cmid_{$cmid} visibleoptionstable");
        self::declare_table_access($visibleoptionstable, $cmid, 'mod/booking:canseeinvisibleoptions');

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($visibleoptionstable, true, true, true);

        $wherearray = [
            'bookingid' => (int) $booking->id,
            'invisible' => 0,
        ];
        [$fields, $from, $where, $params, $filter] =
            booking::get_options_filter_sql(
                0,
                0,
                '',
                null,
                $booking->context,
                [],
                $wherearray,
                null,
                [MOD_BOOKING_STATUSPARAM_BOOKED],
                '',
                '',
                $visibleoptionstable
            );
        $visibleoptionstable->set_filter_sql($fields, $from, $where, $filter, $params);

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $visibleoptionstable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $visibleoptionstable->outhtml($booking->get_pagination_setting(), true);
        }

        return $out;
    }

    /**
     * Render table for all options which are invisible.
     * @param bool $lazy for lazy-loading
     * @return string the rendered table
     */
    public function get_rendered_invisible_options_table($lazy = false) {
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $invisibleoptionstable = new bookingoptions_wbtable("cmid_{$cmid} invisibleoptionstable");
        self::declare_table_access($invisibleoptionstable, $cmid, 'mod/booking:canseeinvisibleoptions');

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($invisibleoptionstable, true, true, true);

        $wherearray = [
            'bookingid' => (int) $booking->id,
            'invisible' => 1,
        ];
        [$fields, $from, $where, $params, $filter] =
            booking::get_options_filter_sql(
                0,
                0,
                '',
                null,
                $booking->context,
                [],
                $wherearray,
                null,
                [MOD_BOOKING_STATUSPARAM_BOOKED],
                '',
                '',
                $invisibleoptionstable
            );
        $invisibleoptionstable->set_filter_sql($fields, $from, $where, $filter, $params);

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $invisibleoptionstable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $invisibleoptionstable->outhtml($booking->get_pagination_setting(), true);
        }

        return $out;
    }

    /**
     * Render the bulk operations table for the current booking instance.
     *
     * Unlike the [bulkoperations] shortcode (system context, all instances),
     * this table runs in module context and only shows options of this instance.
     *
     * @param bool $lazy for lazy-loading
     * @return string the rendered table
     */
    public function get_rendered_bulkoperations_table($lazy = false) {
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        $bulkoperationstable = bulkoperations_table::create_table(
            "cmid_{$cmid} bulkoperationstable",
            $booking->context,
            [],
            (int) $booking->id,
            $cmid
        );

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $bulkoperationstable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $bulkoperationstable->outhtml($booking->get_pagination_setting(), true);
        }

        return $out;
    }

    /**
     * Render table for the "What's new?" tab.
     * @param bool $lazy for lazy-loading
     * @return string the rendered table
     */
    public function get_rendered_whatsnew_table($lazy = false) {
        $cmid = $this->cmid;

        $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);

        // Create the table.
        $whatsnewtable = new bookingoptions_wbtable("cmid_{$cmid} whatsnewtable");
        self::declare_table_access($whatsnewtable, $cmid);

        // Initialize the default columnes, headers, settings and layout for the table.
        // In the future, we can parametrize this function so we can use it on many different places.
        $this->wbtable_initialize_layout($whatsnewtable, true, true, true);

        $wherearray = [
            'bookingid' => (int)$booking->id,
            'status' => 0, // Active. Not cancelled.
            'invisible' => 0, // Never show invisible options in this table.
        ];
        $additionalwhere = '(timemadevisible > :comparedate)';

        [$fields, $from, $where, $params, $filter] =
            booking::get_options_filter_sql(
                0,
                0,
                '',
                null,
                $booking->context,
                [],
                $wherearray,
                null,
                [MOD_BOOKING_STATUSPARAM_BOOKED],
                $additionalwhere,
                '',
                $whatsnewtable
            );

        // Timenow is today at at 00.00.
        $params['comparedate'] = (int)strtotime('today 00:00') - (int)get_config('booking', 'tabwhatsnewdays') * 86400;
        $whatsnewtable->set_filter_sql($fields, $from, $where, $filter, $params);

        if ($lazy) {
            [$idstring, $encodedtable, $out]
                = $whatsnewtable->lazyouthtml($booking->get_pagination_setting(), true);
        } else {
            $out = $whatsnewtable->outhtml($booking->get_pagination_setting(), true);
        }
        return $out;
    }

    /**
     * Check whether the favorites star toggle is enabled (PRO feature, requires the enablefavoritestoggle setting).
     *
     * @return bool
     */
    public static function favoritestoggle_is_enabled(): bool {
        return wb_payment::pro_version_is_activated() && get_config('booking', 'enablefavoritestoggle');
    }

    /**
     * Declares on a table with the options of a booking instance who may load it. The table is
     * cached and reloaded by its hash (paging, filters, lazy loading), so it has to repeat the
     * check of the page that shows it.
     *
     * @param wunderbyte_table $table
     * @param int $cmid course module id of the booking instance
     * @param string $capability capability the user needs in the booking instance
     * @param int $userid if set, the table is personal and only delivered to this user
     * @return void
     */
    public static function declare_table_access(
        wunderbyte_table $table,
        int $cmid,
        string $capability = 'mod/booking:view',
        int $userid = 0
    ): void {
        $table->declare_access_by_callback(
            [self::class, 'table_access_callback'],
            ['cmid' => $cmid, 'capability' => $capability, 'userid' => $userid]
        );
    }

    /**
     * Access check of the tables with booking options, called by the table for the current user.
     *
     * @param wunderbyte_table $table
     * @param array $args cmid, capability and userid, see declare_table_access()
     * @return bool
     */
    public static function table_access_callback(wunderbyte_table $table, array $args): bool {
        global $USER;

        $userid = (int)($args['userid'] ?? 0);
        if ($userid > 0 && $userid !== (int)$USER->id) {
            return false;
        }
        $capability = (string)($args['capability'] ?? '');
        if ($capability === '') {
            return false;
        }
        $context = context_module::instance((int)($args['cmid'] ?? 0), IGNORE_MISSING);
        if (empty($context)) {
            // The booking instance does not exist any more.
            return false;
        }
        return has_capability($capability, $context);
    }

    /**
     * Helper function to initialize the layout for the table.
     * @param bookingoptions_wbtable $bowbtable reference to the table class that should be initialized
     * @param bool $filter
     * @param bool $search
     * @param bool $sort
     * @param int|null $forceviewparam optional MOD_BOOKING_VIEW_PARAM_* to force, overriding the instance default
     */
    public function wbtable_initialize_layout(
        bookingoptions_wbtable &$bowbtable,
        bool $filter = true,
        bool $search = true,
        bool $sort = true,
        ?int $forceviewparam = null
    ) {

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($this->cmid);
        $optionsfields = explode(',', $bookingsettings->optionsfields);

        if (!in_array('booknow', $optionsfields)) {
            $optionsfields[] = 'booknow'; // We always need the booknow field for the buttons.
        }

        // The favorites star must be available on every table (tab) of view.php, not just on "All booking options".
        // It only renders for logged-in non-guest users (see col_action), so setting it here is safe for guests.
        if (self::favoritestoggle_is_enabled()) {
            $bowbtable->showfavoritestoggle = true;
        }

        $sortorder = $bookingsettings->defaultsortorder === "desc" ? SORT_DESC : SORT_ASC;

        // Set default sort order.
        switch ($this->defaultoptionsort) {
            case 'titleprefix':
                $bowbtable->sortable(true, 'titleprefix', $sortorder);
                break;
            case 'coursestarttime':
                // Show newest first.
                $bowbtable->sortable(true, 'coursestarttime', $sortorder);
                break;
            case 'location':
                if (in_array('location', $optionsfields)) {
                    $bowbtable->sortable(true, 'location', $sortorder);
                } else {
                    $bowbtable->sortable(true, 'text', $sortorder); // Fallback.
                }
                break;
            case 'institution':
                if (in_array('institution', $optionsfields)) {
                    $bowbtable->sortable(true, 'institution', $sortorder);
                } else {
                    $bowbtable->sortable(true, 'text', $sortorder); // Fallback.
                }
                break;
            case 'text':
            default:
                $bowbtable->sortable(true, 'text', $sortorder);
                break;
        }

        // Only admins can download.
        if (has_capability('mod/booking:updatebooking', context_module::instance($this->cmid))) {
            $baseurl = new moodle_url('/mod/booking/download.php', ['cmid' => $this->cmid]);
            $bowbtable->define_baseurl($baseurl);
            $bowbtable->showdownloadbutton = true;
        }

        // Get cd param from JSON of booking instance settings.
        $viewparam = (int)booking::get_value_of_json_by_key($bookingsettings->id, 'viewparam');
        if (empty($viewparam)) {
            $viewparam = MOD_BOOKING_VIEW_PARAM_LIST; // List view is the default view.
        }
        if ($forceviewparam !== null) {
            // Callers (e.g. the AI booking-option preview) can force a specific view regardless of the
            // instance default — the agent always shows option previews as cards.
            $viewparam = $forceviewparam;
        }

        // A forced view must not be reverted by the template switcher / a stored user preference,
        // so skip the switcher wiring entirely in that case.
        if ($bookingsettings->switchtemplates && $forceviewparam === null) {
            $selectedtemplates = $bookingsettings->switchtemplatesselection ?? [];
            // If template switcher is turned on, we add it.
            // Only add templates that have been selected in instance.
            if (in_array(MOD_BOOKING_VIEW_PARAM_LIST, $selectedtemplates)) {
                $bowbtable->add_template_to_switcher(
                    'mod_booking/table_list',
                    get_string('viewparam:list', 'mod_booking'),
                    $viewparam === MOD_BOOKING_VIEW_PARAM_LIST ? true : false,
                    MOD_BOOKING_VIEW_PARAM_LIST
                );
            }
            if (in_array(MOD_BOOKING_VIEW_PARAM_CARDS, $selectedtemplates)) {
                $bowbtable->add_template_to_switcher(
                    'mod_booking/table_cards',
                    get_string('viewparam:cards', 'mod_booking'),
                    $viewparam === MOD_BOOKING_VIEW_PARAM_CARDS ? true : false,
                    MOD_BOOKING_VIEW_PARAM_CARDS
                );
            }
            if (in_array(MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT, $selectedtemplates)) {
                $bowbtable->add_template_to_switcher(
                    'mod_booking/table_list',
                    get_string('viewparam:listimgleft', 'mod_booking'),
                    $viewparam === MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT ? true : false,
                    MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT
                );
            }
            if (in_array(MOD_BOOKING_VIEW_PARAM_LIST_IMG_RIGHT, $selectedtemplates)) {
                $bowbtable->add_template_to_switcher(
                    'mod_booking/table_list',
                    get_string('viewparam:listimgright', 'mod_booking'),
                    $viewparam === MOD_BOOKING_VIEW_PARAM_LIST_IMG_RIGHT ? true : false,
                    MOD_BOOKING_VIEW_PARAM_LIST_IMG_RIGHT
                );
            }
            if (in_array(MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT_HALF, $selectedtemplates)) {
                $bowbtable->add_template_to_switcher(
                    'mod_booking/table_list',
                    get_string('viewparam:listimglefthalf', 'mod_booking'),
                    $viewparam === MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT_HALF ? true : false,
                    MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT_HALF
                );
            }
        }

        // Add customfields configured in the instance settings (or the global
        // plugin setting as fallback) to the table.
        // Shortcode args have precedence, as apply_standard_params_for_bookingtable overrides
        // the info array whenever the includecustomfields arg is present.
        if (!empty($customfieldsinfoarray = self::get_customfieldsforview_info_array($bookingsettings))) {
            $bowbtable->set_customfields_info_array($customfieldsinfoarray);
        }

        self::apply_standard_params_for_bookingtable(
            $bowbtable,
            $optionsfields,
            $filter,
            $search,
            $sort,
            true,
            true,
            $viewparam,
            $this->cmid
        );
    }

    /**
     * Build the customfields info array from the instance setting customfieldsforview.
     *
     * If the instance does not define any fields, the global plugin setting
     * customfieldsforview is used as fallback. If the instance defines fields,
     * only those are shown and the global setting is ignored.
     *
     * Uses the same structure as shortcodes_handler::get_includecustomfields_info_array.
     * The region is left empty, so prepare_customfields can resolve it depending on the
     * rendered template (list or cards). The icon is taken from the global plugin setting
     * customfieldicon_<shortname> (same icons as on the option detail page). If no icon
     * is configured, the default icon fa-puzzle-piece is used.
     *
     * @param booking_settings $bookingsettings settings of the booking instance
     * @return array an info array keyed by customfield shortname
     */
    public static function get_customfieldsforview_info_array(booking_settings $bookingsettings): array {
        $selectedfields = (array)($bookingsettings->customfieldsforview ?? []);
        if (empty($selectedfields)) {
            // Fall back to the fields defined in the global plugin setting.
            $selectedfields = array_filter(array_map(
                'trim',
                explode(',', (string)get_config('booking', 'customfieldsforview'))
            ));
        }
        if (empty($selectedfields)) {
            return [];
        }

        // We ignore customfields that do not exist (anymore).
        $validcustomfields = array_map(fn($cf) => $cf->shortname, booking_handler::get_customfields());
        if (empty($validcustomfields)) {
            return [];
        }

        // Older instances stored shortname => fullname pairs instead of a plain list of shortnames.
        $selectedfields = array_is_list($selectedfields) ? $selectedfields : array_keys($selectedfields);

        $cfinfoarray = [];
        foreach ($selectedfields as $shortname) {
            if (!in_array($shortname, $validcustomfields)) {
                continue;
            }
            // If no icon is configured for the customfield, we fall back to the default icon.
            $iconclass = 'fa fa-fw fa-puzzle-piece';
            $icon = trim((string)get_config('booking', 'customfieldicon_' . $shortname));
            // Only accept a valid CSS-class string (letters, digits, dashes, underscores, spaces).
            if (!empty($icon) && preg_match('/^[a-z0-9 _-]+$/i', $icon)) {
                $iconclass = 'fa fa-fw ' . $icon;
            }
            $cfinfoarray[$shortname] = [
                'colname' => $shortname,
                'region' => null,
                'iconclass' => $iconclass,
                'class' => null,
            ];
        }
        return $cfinfoarray;
    }


    /**
     * This standard functions sets important params for booking options.
     * It should be kept generic to be usable on the view as well as in shortcodes etc.
     * @param bookingoptions_wbtable $bowbtable
     * @param array $optionsfields
     * @param bool $filter
     * @param bool $search
     * @param bool $sort
     * @param bool $reload
     * @param bool $filterinactive
     * @param int $viewparam list view or card view
     * @param int $cmid optional cmid of booking instance
     * @param array $args optional passing of shortcode args
     * @return void
     * @throws moodle_exception
     * @throws coding_exception
     */
    public static function apply_standard_params_for_bookingtable(
        bookingoptions_wbtable &$bowbtable,
        array $optionsfields = [],
        bool $filter = true,
        bool $search = true,
        bool $sort = true,
        bool $reload = true,
        bool $filterinactive = true,
        int $viewparam = MOD_BOOKING_VIEW_PARAM_LIST,
        int $cmid = 0,
        array $args = []
    ): void {

        global $PAGE, $DB;

        if (!empty($cmid)) {
            $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);
            $selectedtemplates = $bookingsettings->switchtemplatesselection ?? [];
        }

        // Activate sorting.
        $bowbtable->cardsort = true;

        // Buttons of the action column, configured in the instance setting "Bookings overview - page".
        $bowbtable->showbookingconfirmation = in_array('bookingconfirmation', $optionsfields);
        $bowbtable->showticketbutton = in_array('ticket', $optionsfields)
            && \mod_booking\local\ticket\ticket_manager::is_enabled();

        // Without defining sorting won't work!
        $bowbtable->define_columns(['titleprefix', 'coursestarttime', 'courseendtime']);

        // Check if there are additional customfields included.
        if (!empty($customfieldsinfoarray = shortcodes_handler::get_includecustomfields_info_array($args))) {
            $bowbtable->set_customfields_info_array($customfieldsinfoarray);
        }

        // The table definition is cached once for everybody, so it is always built with the view of the
        // instance (or of the shortcode). The view a user has chosen in the template switcher is applied
        // by the table on every request, see bookingoptions_wbtable::apply_template_layout().

        // Store the view which is actually rendered, so that col_booknow knows if the pre booking
        // pages can be shown inline (only supported by the list views) - see turnoffmodals setting.
        $bowbtable->viewparam = $viewparam;
        $bowbtable->optionsfields = $optionsfields;

        // Switch view type (cards view or list view).
        self::arrange_table_for_viewparam($bowbtable, $viewparam, $optionsfields);

        // Header column.
        $bowbtable->define_header_column('text');

        $bowbtable->pageable(true);
        $bowbtable->stickyheader = true;
        $bowbtable->showcountlabel = true;
        $bowbtable->showreloadbutton = $reload;

        $bowbtable->define_cache('mod_booking', 'bookingoptionstable');

        // Additional fulltext search columns can come from the shortcode argument or from the instance setting.
        $additionalsearchcolumns = [];
        if (!empty($args['fulltextsearchcolumns'])) {
            // The fulltextsearchcolumns argument implicitly enables search.
            $search = true;
            $additionalsearchcolumns = explode(',', $args['fulltextsearchcolumns']);
        }
        if (!empty($cmid)) {
            $additionalsearchcolumns = array_merge(
                $additionalsearchcolumns,
                (array)($bookingsettings->fulltextsearchcolumns ?? [])
            );
        }

        if ($search) {
            $fulltextsearchcolumns = [];
            $fulltextsearchcolumns[] = 'titleprefix';
            $fulltextsearchcolumns[] = 'text';
            if (in_array('description', $optionsfields)) {
                $fulltextsearchcolumns[] = 'description';
            }
            if (in_array('location', $optionsfields)) {
                $fulltextsearchcolumns[] = 'location';
            }
            if (in_array('institution', $optionsfields)) {
                $fulltextsearchcolumns[] = 'institution';
            }
            if (in_array('teacher', $optionsfields)) {
                // Only the names: teacherobjects is JSON, a search in it also finds user ids and the keys of the JSON.
                $fulltextsearchcolumns[] = 'teachernames';
            }
            if (!empty($additionalsearchcolumns)) {
                // Additional search columns can be either columns of booking_options or customfield shortnames.
                $fulltextsearchcolumns = array_values(array_unique(array_merge(
                    $fulltextsearchcolumns,
                    booking::get_valid_fulltextsearchcolumns($additionalsearchcolumns)
                )));
            }
            $bowbtable->define_fulltextsearchcolumns($fulltextsearchcolumns);

            // Order of the search results: the instance setting applies, unless the shortcode argument priority
            // already defined the columns (see shortcodes::set_common_table_options_from_arguments()).
            if (
                !empty($cmid)
                && empty($bowbtable->prioritycolumns)
                && empty($args['priority'])
                && !empty($bookingsettings->searchprioritycolumns)
            ) {
                $bowbtable->define_priority_columns(
                    booking::get_valid_fulltextsearchcolumns(
                        (array)$bookingsettings->searchprioritycolumns,
                        'searchprioritycolumns'
                    )
                );
            }
        }

        if ($filter) {
            // Booking availability filter.
            $bowbtable->add_filter(available_places::get());

            // Toggle filter showing only bookable options starting within the next days.
            // It is added via the shortcode argument 'filterbookablenextdays', e.g. filterbookablenextdays="28".
            $bookablenextdays = (int)($args['filterbookablenextdays'] ?? 0);
            if ($bookablenextdays > 0) {
                $bowbtable->add_filter(bookable_startingsoon::get($bookablenextdays));
            }

            if (in_array('teacher', $optionsfields)) {
                $standardfilter = new standardfilter('teacherobjects', get_string('teachers', 'mod_booking'));
                $standardfilter->add_options(['jsonattribute' => 'name']);
                $bowbtable->add_filter($standardfilter);
            }
            if (in_array('location', $optionsfields)) {
                // Multilevel entity tree filter when opted in and local_entities is present; otherwise
                // the unchanged plain-text location filter (BC-2/BC-3).
                $bowbtable->add_filter(
                    \mod_booking\local\entities_tree_provider::get_location_filter(get_string('location', 'mod_booking'))
                );
            }
            if (in_array('institution', $optionsfields)) {
                $standardfilter = new standardfilter('institution', get_string('institution', 'mod_booking'));
                $bowbtable->add_filter($standardfilter);
            }

            if (in_array('coursestarttime', $optionsfields)) {
                $datepicker = new datepicker(
                    'coursestarttime',
                    get_string('timefilter:coursetime', 'mod_booking'),
                    'courseendtime'
                );
                $datepicker->add_options(
                    'in between',
                    '<',
                    get_string('apply_filter', 'local_wunderbyte_table'),
                    'now',
                    'now + 1 year'
                );
                $bowbtable->add_filter($datepicker);
            }

            if (in_array('bookingopeningtime', $optionsfields)) {
                $datepicker = new datepicker(
                    'bookingopeningtime',
                    get_string('timefilter:bookingtime', 'mod_booking'),
                    'bookingclosingtime'
                );
                $datepicker->add_options(
                    'in between',
                    '<',
                    get_string('apply_filter', 'local_wunderbyte_table'),
                    'now',
                    'now + 1 year'
                );
                $bowbtable->add_filter($datepicker);
            }

            $url = ($PAGE->has_set_url()) ? $PAGE->url : false;
            if (
                $url
                && !empty($path = $url->get_path(true))
                && strpos($path, 'mod/booking/view.php') !== false
            ) {
                $requestcmid = optional_param('id', 0, PARAM_INT) ?? 0;
                $resolvedcmid = !empty($cmid) ? (int)$cmid : (int)$requestcmid;
                if (!empty($resolvedcmid)) {
                    $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($resolvedcmid);
                    $jsonsettings = $bookingsettings->jsonobject ?? [];
                    if (!empty($jsonsettings->customfieldsforfilter)) {
                        // Fetch customs fileds with their ID from database.
                        $shortnames = array_keys(get_object_vars($jsonsettings->customfieldsforfilter));

                        [$insql, $params] = $DB->get_in_or_equal($shortnames, SQL_PARAMS_NAMED);
                        $sql = "SELECT cf.id, cf.shortname
                              FROM {customfield_field} cf
                              JOIN {customfield_category} cc ON cf.categoryid = cc.id
                             WHERE cf.shortname $insql
                               AND cc.component = 'mod_booking'
                               AND cc.area = 'booking'";
                        $records = $DB->get_records_sql($sql, $params);
                        $shortnamesid = [];
                        foreach ($records as $record) {
                            $shortnamesid[$record->shortname] = (int)$record->id;
                        }
                        foreach ($jsonsettings->customfieldsforfilter as $shortname => $localizedname) {
                            if (!isset($shortnamesid[$shortname])) {
                                // The instance config can reference fields missing on this site,
                                // e.g. after restoring a backup from another site.
                                continue;
                            }
                            $localizedname = format_string($localizedname);
                            $customfieldfilter = new customfieldfilter($shortname, $localizedname);
                            $customfieldfilter->set_sql_for_fieldid($shortnamesid[$shortname]);
                            $bowbtable->add_filter($customfieldfilter);
                        }
                    }
                }
            }
            if (in_array('competencies', $optionsfields)) {
                $standardfilter = new standardfilter('competencies', get_string('competencies', 'mod_booking'));
                $comptencyoptions = competencies::get_filter_options();
                $standardfilter->add_options($comptencyoptions);
                $bowbtable->add_filter($standardfilter);
            }
            // Add the option type filter if 'typefilter' arg is true.
            if (shortcodes_handler::arg_is_true($args['typefilter'] ?? false)) {
                shortcodes::apply_bookingoptiontype_filter($bowbtable, $cmid);
            }
        }

        if ($sort) {
            $sortablecolumns = [];
            $sortablecolumns['coursestarttime'] = get_string('optiondatestart', 'mod_booking');
            $sortablecolumns['titleprefix'] = get_string('titleprefix', 'mod_booking');
            $sortablecolumns['text'] = get_string('bookingoptionnamewithoutprefix', 'mod_booking');
            if (in_array('location', $optionsfields)) {
                $sortablecolumns['location'] = get_string('location', 'mod_booking');
            }
            if (in_array('institution', $optionsfields)) {
                $sortablecolumns['institution'] = get_string('institution', 'mod_booking');
            }
            if (in_array('bookingopeningtime', $optionsfields)) {
                $sortablecolumns['bookingopeningtime'] = get_string('bookingopeningtime', 'mod_booking');
            }
            if (in_array('bookingclosingtime', $optionsfields)) {
                $sortablecolumns['bookingclosingtime'] = get_string('bookingclosingtime', 'mod_booking');
            }
            $bowbtable->define_sortablecolumns($sortablecolumns);
        }

        // Let's collapse filters per default.
        $bowbtable->filteronloadinactive = $filterinactive;
    }

    /**
     * Arrange the columns of a booking options table for one of the views (list, cards, list with image...).
     *
     * @param bookingoptions_wbtable $bowbtable
     * @param int $viewparam one of the MOD_BOOKING_VIEW_PARAM_* constants
     * @param array $optionsfields
     * @return void
     */
    public static function arrange_table_for_viewparam(
        bookingoptions_wbtable &$bowbtable,
        int $viewparam,
        array $optionsfields
    ): void {
        switch ($viewparam) {
            case MOD_BOOKING_VIEW_PARAM_CARDS:
                self::generate_table_for_cards($bowbtable, $optionsfields);
                break;
            case MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT:
                $bowbtable->set_template_data('showheaderimageleft', true);
                self::generate_table_for_list($bowbtable, $optionsfields);
                break;
            case MOD_BOOKING_VIEW_PARAM_LIST_IMG_RIGHT:
                $bowbtable->set_template_data('showheaderimageright', true);
                self::generate_table_for_list($bowbtable, $optionsfields);
                break;
            case MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT_HALF:
                $bowbtable->set_template_data('showheaderimagelefthalf', true);
                self::generate_table_for_list($bowbtable, $optionsfields);
                break;
            case MOD_BOOKING_VIEW_PARAM_LIST:
            default:
                $bowbtable->set_template_data('noheaderimage', true);
                self::generate_table_for_list($bowbtable, $optionsfields);
                break;
        }
    }

    /**
     * Helper function to generate cards table.
     * @param bookingoptions_wbtable $bowbtable reference to table instance
     * @param array $optionsfields
     * @return void
     */
    public static function generate_table_for_cards(bookingoptions_wbtable &$bowbtable, array $optionsfields) {
        // We define it here so we can pass it with the mustache template.
        $bowbtable->add_subcolumns('optionid', ['id']);
        $bowbtable->add_subcolumns('cardimage', ['image']);
        $bowbtable->add_classes_to_subcolumns('cardimage', ['columnvalueclass' => 'w-100'], ['image']);
        $bowbtable->add_subcolumns('optioninvisible', ['invisibleoption']);

        // 1. Card body.
        $cardbody = ['coursestarttime', 'courseendtime'];
        $cardbody[] = 'action';
        $cardbody[] = 'invisibleoption';
        $cardbody[] = 'text';
        if (in_array('teacher', $optionsfields)) {
            $cardbody[] = 'teacher';
        }
        if (in_array('description', $optionsfields)) {
            $cardbody[] = 'description';
        }
        if (in_array('statusdescription', $optionsfields)) {
            $cardbody[] = 'statusdescription';
        }
        if (in_array('attachment', $optionsfields)) {
            $cardbody[] = 'attachment';
        }

        $bowbtable->add_subcolumns('cardbody', $cardbody);
        $bowbtable->add_classes_to_subcolumns('cardbody', ['columnkeyclass' => 'd-none']);
        $bowbtable->add_classes_to_subcolumns('cardbody', ['columnvalueclass' => 'd-none'], ['coursestarttime', 'courseendtime']);
        $bowbtable->add_classes_to_subcolumns('cardbody', ['columnvalueclass' => 'float-end'], ['action']);
        $bowbtable->add_classes_to_subcolumns(
            'cardbody',
            ['columnvalueclass' => 'text-center booking-option-info-invisible'],
            ['invisibleoption']
        );
        $bowbtable->add_classes_to_subcolumns('cardbody', ['columnvalueclass' => 'h5'], ['text']);
        $bowbtable->add_classes_to_subcolumns('cardbody', ['columnvalueclass' => 'd-block pt-1'], ['description']);
        $bowbtable->add_classes_to_subcolumns('cardbody', ['columnvalueclass' => 'd-block pt-1'], ['statusdescription']);
        if (in_array('attachment', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'cardbody',
                ['columnvalueclass' => 'd-block pt-1'],
                ['attachment']
            );
        }
        $bowbtable->add_classes_to_subcolumns('cardbody', ['columnalt' => get_string('teacher', 'mod_booking')], ['teacher']);

        // 2. Cardlist.
        $cardlist = [];
        $cardlist[] = 'bookings';
        if (in_array('minanswers', $optionsfields)) {
            $cardlist[] = 'minanswers';
        }
        if (in_array('dayofweektime', $optionsfields)) {
            $cardlist[] = 'dayofweektime';
        }
        if (in_array('location', $optionsfields)) {
            $cardlist[] = 'location';
        }
        if (in_array('institution', $optionsfields)) {
            $cardlist[] = 'institution';
        }
        if (in_array('responsiblecontact', $optionsfields)) {
            $cardlist[] = 'responsiblecontact';
        }
        if (in_array('bookingopeningtime', $optionsfields)) {
            $cardlist[] = 'bookingopeningtime';
        }
        if (in_array('bookingclosingtime', $optionsfields)) {
            $cardlist[] = 'bookingclosingtime';
        }
        // Customfields without an explicit region are shown in the card list, right above the dates.
        foreach ($bowbtable->get_customfields_info_array() as $cfshortname => $cfinfoarray) {
            if (empty($cfinfoarray['region'])) {
                $cardlist[] = $cfshortname;
            }
        }
        if (in_array('showdates', $optionsfields)) {
            $cardlist[] = 'showdates';
        }
        $cardlist[] = 'comments';
        // Completion of the user the table is rendered for. Computed on every request, see col_completion.
        if (get_config('booking', 'showcompletionincard')) {
            $cardlist[] = 'completion';
        }

        $bowbtable->add_subcolumns('cardlist', $cardlist);
        $bowbtable->add_classes_to_subcolumns('cardlist', ['columnkeyclass' => 'd-none']);
        if (get_config('booking', 'showcompletionincard')) {
            $bowbtable->add_classes_to_subcolumns('cardlist', ['columnclass' => 'text-start pe-2'], ['completion']);
        }

        if (in_array('dayofweektime', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columnclass' => 'text-start text-gray pe-2'],
                ['dayofweektime']
            );
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columniclassbefore' => 'fa fa-clock-o fa-fw text-gray'],
                ['dayofweektime']
            );
        }
        if (in_array('responsiblecontact', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columnclass' => 'text-start pe-2 text-gray d-block'],
                ['responsiblecontact']
            );
        }
        if (in_array('bookingopeningtime', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columnclass' => 'text-start pe-2 text-gray d-block'],
                ['bookingopeningtime']
            );
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columniclassbefore' => 'fa fa-forward fa-fw text-gray'],
                ['bookingopeningtime']
            );
        }
        if (in_array('bookingclosingtime', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columnclass' => 'text-start pe-2 text-gray d-block'],
                ['bookingclosingtime']
            );
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columniclassbefore' => 'fa fa-step-forward fa-fw text-gray'],
                ['bookingclosingtime']
            );
        }
        if (in_array('showdates', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columnclass' => 'text-start pe-2 text-gray'],
                ['showdates']
            );
        }
        if (in_array('location', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columnclass' => 'text-start text-gray  pe-2'],
                ['location']
            );
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columniclassbefore' => 'fa fa-map-marker fa-fw text-gray'],
                ['location']
            );
        }
        if (in_array('institution', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columnclass' => 'text-start text-gray  pe-2'],
                ['institution']
            );
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columniclassbefore' => 'fa fa-building-o fa-fw text-gray'],
                ['institution']
            );
        }
        $bowbtable->add_classes_to_subcolumns(
            'cardlist',
            ['columnclass' => 'text-start text-gray pe-2'],
            ['bookings']
        );
        $bowbtable->add_classes_to_subcolumns(
            'cardlist',
            ['columniclassbefore' => 'fa fa-ticket fa-fw text-gray'],
            ['bookings']
        );
        if (in_array('minanswers', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columnclass' => 'text-start text-gray pe-2'],
                ['minanswers']
            );
            $bowbtable->add_classes_to_subcolumns(
                'cardlist',
                ['columniclassbefore' => 'fa fa-arrow-up fa-fw text-gray'],
                ['minanswers']
            );
        }

        // 3. Cardfooter.

        if (in_array('booknow', $optionsfields)) {
            $bowbtable->add_subcolumns('cardfooter', ['booknow', 'course', 'progressbar', 'ratings']);
        } else {
            $bowbtable->add_subcolumns('cardfooter', ['course', 'progressbar', 'ratings']);
        }

        $bowbtable->add_classes_to_subcolumns('cardfooter', ['columnkeyclass' => 'd-none']);
        if (in_array('booknow', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns('cardfooter', ['columnclass' => 'text-end'], ['booknow']);
        }

        $bowbtable->add_classes_to_subcolumns(
            'cardfooter',
            ['columnclass' => 'text-start mt-1 text-gray'],
            ['progressbar']
        );
        $bowbtable->add_classes_to_subcolumns('cardfooter', ['columnclass' => 'mt-1'], ['ratings']);
        $bowbtable->add_classes_to_subcolumns('cardfooter', ['columnclass' => 'theme-text-color bold '], ['price']);

        // Override naming for columns.
        $bowbtable->add_classes_to_subcolumns(
            'leftside',
            ['keystring' => get_string('tableheadertext', 'booking')],
            ['text']
        );
        $bowbtable->add_classes_to_subcolumns(
            'leftside',
            ['keystring' => get_string('tableheaderteacher', 'booking')],
            ['teacher']
        );

        // Additional descriptions.
        $bowbtable->add_classes_to_subcolumns(
            'cardlist',
            ['columnalt' => get_string('location', 'mod_booking')],
            ['location']
        );
        $bowbtable->add_classes_to_subcolumns(
            'cardlist',
            ['columnalt' => get_string('dayofweektime', 'mod_booking')],
            ['dayofweektime']
        );
        $bowbtable->add_classes_to_subcolumns(
            'cardlist',
            ['columnalt' => get_string('bookings', 'mod_booking')],
            ['bookings']
        );
        $bowbtable->add_classes_to_subcolumns(
            'cardimage',
            ['cardimagealt' => get_string('bookingoptionimage', 'mod_booking')],
            ['image']
        );

        // Prepare possible custom fields.
        // In the card list, each customfield is rendered on its own line, styled like institution.
        self::prepare_customfields($bowbtable, 'cardlist', 'text-start text-gray pe-2', 'text-gray');

        // At last, we set the correct template!
        $bowbtable->tabletemplate = 'mod_booking/table_cards';
    }

    /**
     * Helper function to add configured customfield columns to the table.
     *
     * Customfields with an explicit region (e.g. from the includecustomfields shortcode argument)
     * are added to that region as given - regions may also come from templates of other plugins.
     * Customfields without a region (instance setting customfieldsforview) go to the default
     * region of the rendered template, where they get the standard look and position.
     *
     * @param bookingoptions_wbtable $bowbtable reference to table instance
     * @param string $defaultregion default region of the rendered template
     * @param string $defaultcolumnclass columnclass applied in the default region (same look as institution)
     * @param string $defaulticonclass extra classes appended to the icon in the default region (e.g. text-gray)
     * @return void
     */
    public static function prepare_customfields(
        bookingoptions_wbtable &$bowbtable,
        string $defaultregion = 'cardbody',
        string $defaultcolumnclass = '',
        string $defaulticonclass = ''
    ) {
        $customfieldsinfoarray = $bowbtable->get_customfields_info_array();
        if (empty($customfieldsinfoarray)) {
            return;
        }
        foreach ($customfieldsinfoarray as $cfshortname => $cfinfoarray) {
            // Only fields without an explicit region get the standard look (styled like institution).
            $isdefaultregion = empty($cfinfoarray['region']);
            $region = $isdefaultregion ? $defaultregion : $cfinfoarray['region'];
            // The generators already position the customfields of the default region.
            if (!isset($bowbtable->subcolumns[$region][$cfshortname])) {
                $bowbtable->add_subcolumns($region, [$cfshortname]);
            }
            if ($isdefaultregion && $defaultcolumnclass !== '') {
                $bowbtable->add_classes_to_subcolumns(
                    $region,
                    ['columnclass' => $defaultcolumnclass],
                    [$cfshortname]
                );
            }
            if (!empty($cfinfoarray['class'])) {
                $bowbtable->add_classes_to_subcolumns(
                    $region,
                    ['columnvalueclass' => $cfinfoarray['class']],
                    [$cfshortname]
                );
            }
            if (!empty($cfinfoarray['iconclass'])) {
                $iconclass = $cfinfoarray['iconclass'];
                if ($isdefaultregion && $defaulticonclass !== '') {
                    $iconclass .= ' ' . $defaulticonclass;
                }
                $bowbtable->add_classes_to_subcolumns(
                    $region,
                    ['columniclassbefore' => $iconclass],
                    [$cfshortname]
                );
            }
            $bowbtable->add_classes_to_subcolumns($region, ['columnkeyclass' => 'd-none'], [$cfshortname]);
        }
    }

    /**
     * Helper function to generate list table.
     * @param bookingoptions_wbtable $bowbtable reference to table instance
     * @param array $optionsfields
     * @return void
     */
    public static function generate_table_for_list(bookingoptions_wbtable &$bowbtable, array $optionsfields) {
        $columnsleftside = [];
        $columnsleftside[] = 'invisibleoption';
        $columnsleftside[] = 'text';
        $columnsleftside[] = 'action';
        if (in_array('teacher', $optionsfields)) {
            $columnsleftside[] = 'teacher';
        }
        if (in_array('statusdescription', $optionsfields)) {
            $columnsleftside[] = 'statusdescription';
        }
        if (in_array('description', $optionsfields)) {
            $columnsleftside[] = 'description';
        }
        if (in_array('attachment', $optionsfields)) {
            $columnsleftside[] = 'attachment';
        }

        $bowbtable->add_subcolumns('leftside', $columnsleftside);

        $columnsfooter = [];
        $columnsfooter[] = 'bookings';
        if (in_array('minanswers', $optionsfields)) {
            $columnsfooter[] = 'minanswers';
        }
        if (in_array('dayofweektime', $optionsfields)) {
            $columnsfooter[] = 'dayofweektime';
        }
        if (in_array('location', $optionsfields)) {
            $columnsfooter[] = 'location';
        }
        if (in_array('institution', $optionsfields)) {
            $columnsfooter[] = 'institution';
        }
        // Customfields without an explicit region are shown right next to institution, before the dates.
        foreach ($bowbtable->get_customfields_info_array() as $cfshortname => $cfinfoarray) {
            if (empty($cfinfoarray['region'])) {
                $columnsfooter[] = $cfshortname;
            }
        }
        if (in_array('responsiblecontact', $optionsfields)) {
            $columnsfooter[] = 'responsiblecontact';
        }
        if (in_array('bookingopeningtime', $optionsfields)) {
            $columnsfooter[] = 'bookingopeningtime';
        }
        if (in_array('bookingclosingtime', $optionsfields)) {
            $columnsfooter[] = 'bookingclosingtime';
        }
        if (in_array('showdates', $optionsfields)) {
            $columnsfooter[] = 'showdates';
        }
        if (in_array('competencies', $optionsfields)) {
            $columnsfooter[] = 'competencies';
        }
        $columnsfooter[] = 'comments';
        // Completion of the user the table is rendered for. Computed on every request, see col_completion.
        if (get_config('booking', 'showcompletionincard')) {
            $columnsfooter[] = 'completion';
        }

        $bowbtable->add_subcolumns('footer', $columnsfooter);

        if (in_array('booknow', $optionsfields)) {
            $bowbtable->add_subcolumns('rightside', ['booknow', 'course', 'progressbar', 'ratings']);
        } else {
            $bowbtable->add_subcolumns('rightside', ['course', 'progressbar', 'ratings']);
        }

        // Add header image.
        $bowbtable->add_subcolumns('headerimage', ['image']);
        $bowbtable->add_classes_to_subcolumns('headerimage', ['columnvalueclass' => 'w-100'], ['image']);
        $bowbtable->add_classes_to_subcolumns(
            'headerimage',
            ['headerimagealt' => get_string('bookingoptionimage', 'mod_booking')],
            ['image']
        );

        $bowbtable->add_classes_to_subcolumns('leftside', ['columnkeyclass' => 'd-none']);
        $bowbtable->add_classes_to_subcolumns(
            'leftside',
            ['columnvalueclass' => 'booking-option-info-invisible'],
            ['invisibleoption']
        );
        $bowbtable->add_classes_to_subcolumns('leftside', ['columnclass' => 'text-start m-0 mb-1 h5'], ['text']);
        $bowbtable->add_classes_to_subcolumns('leftside', ['columnclass' => 'text-end'], ['action']);
        if (in_array('teacher', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns('leftside', ['columnclass' => 'text-start font-size-sm'], ['teacher']);
        }
        $bowbtable->add_classes_to_subcolumns('footer', ['columnkeyclass' => 'd-none']);
        if (get_config('booking', 'showcompletionincard')) {
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columnclass' => 'text-start pe-2 font-size-sm'],
                ['completion']
            );
        }
        if (in_array('dayofweektime', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columnclass' => 'text-start text-gray pe-2 font-size-sm'],
                ['dayofweektime']
            );
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columniclassbefore' => 'fa fa-clock-o fa-fw text-gray font-size-sm'],
                ['dayofweektime']
            );
        }
        if (in_array('responsiblecontact', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns('footer', ['columnclass' => 'text-start font-size-sm'], ['responsiblecontact']);
        }
        if (in_array('bookingopeningtime', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columnclass' => 'text-start pe-2 text-gray font-size-sm d-block'],
                ['bookingopeningtime']
            );
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columniclassbefore' => 'fa fa-forward fa-fw text-gray font-size-sm'],
                ['bookingopeningtime']
            );
        }
        if (in_array('bookingclosingtime', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columnclass' => 'text-start pe-2 text-gray font-size-sm d-block'],
                ['bookingclosingtime']
            );
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columniclassbefore' => 'fa fa-step-forward fa-fw text-gray font-size-sm'],
                ['bookingclosingtime']
            );
        }
        if (in_array('showdates', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columnclass' => 'text-start pe-2 text-gray font-size-sm'],
                ['showdates']
            );
        }
        if (in_array('location', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columnclass' => 'text-start text-gray  pe-2 font-size-sm'],
                ['location']
            );
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columniclassbefore' => 'fa fa-map-marker fa-fw text-gray font-size-sm'],
                ['location']
            );
        }
        if (in_array('institution', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columnclass' => 'text-start text-gray  pe-2 font-size-sm'],
                ['institution']
            );
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columniclassbefore' => 'fa fa-building-o fa-fw text-gray font-size-sm'],
                ['institution']
            );
        }
        $bowbtable->add_classes_to_subcolumns(
            'footer',
            ['columnclass' => 'text-start text-gray pe-2 font-size-sm'],
            ['bookings']
        );
        $bowbtable->add_classes_to_subcolumns(
            'footer',
            ['columniclassbefore' => 'fa fa-ticket fa-fw text-gray font-size-sm'],
            ['bookings']
        );
        if (in_array('minanswers', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columnclass' => 'text-start text-gray pe-2 font-size-sm'],
                ['minanswers']
            );
            $bowbtable->add_classes_to_subcolumns(
                'footer',
                ['columniclassbefore' => 'fa fa-arrow-up fa-fw text-gray font-size-sm'],
                ['minanswers']
            );
        }

        if (in_array('booknow', $optionsfields)) {
            $bowbtable->add_classes_to_subcolumns('rightside', ['columnclass' => 'text-end'], ['booknow']);
        }
        $bowbtable->add_classes_to_subcolumns(
            'rightside',
            ['columnclass' => 'text-start mt-1 text-gray font-size-sm'],
            ['progressbar']
        );
        $bowbtable->add_classes_to_subcolumns('rightside', ['columnclass' => 'mt-1'], ['ratings']);

        // Override naming for columns.
        $bowbtable->add_classes_to_subcolumns(
            'leftside',
            ['keystring' => get_string('tableheadertext', 'booking')],
            ['text']
        );
        $bowbtable->add_classes_to_subcolumns(
            'leftside',
            ['keystring' => get_string('tableheaderteacher', 'booking')],
            ['teacher']
        );

        // Now we prepare possible custom fields, styled like institution.
        self::prepare_customfields(
            $bowbtable,
            'footer',
            'text-start text-gray pe-2 font-size-sm',
            'text-gray font-size-sm'
        );

        // At last, we set the correct template!
        $bowbtable->tabletemplate = 'mod_booking/table_list';
    }

    /**
     * Export for template.
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output) {

        return [
            'alloptionstable' => $this->renderedalloptionstable,
            'whatsnewtable' => $this->renderedwhatsnewtable,
            'activeoptionstable' => $this->renderedactiveoptionstable,
            'myoptionstable' => $this->renderedmyoptionstable,
            'myfavoritestable' => $this->renderedmyfavoritestable,
            'responsiblecontacttable' => $this->renderedresponsiblecontacttable,
            'optionsiteachtable' => $this->renderedoptionsiteachtable,
            'showonlyonetable' => $this->renderedshowonlyonetable,
            'myinstitutiontable' => $this->renderedmyinstitutiontable,
            'visibleoptionstable' => $this->renderedvisibleoptionstable,
            'invisibleoptionstable' => $this->renderedinvisibleoptionstable,
            'fieldofstudytable' => $this->renderedfieldofstudyoptionstable,
            'bulkoperationstable' => $this->renderedbulkoperationstable,
            'electivetable' => $this->renderelectivetable,
            'showonlyone' => $this->showonlyone,
            'showactive' => $this->showactive,
            'showall' => $this->showall,
            'mybooking' => $this->mybooking, // My booked options. We kept the name for backward compatibility.
            'myfavorites' => $this->myfavorites,
            'myoptions' => $this->myoptions, // Options I teach. We kept the name for backward compatibility.
            'optionsiamresponsiblefor' => $this->optionsiamresponsiblefor, // Options where I am a responsible contact.
            'myinstitution' => $this->myinstitution,
            'myinstitutionname' => $this->myinstitutionname,
            'showvisible' => $this->showvisible,
            'showinvisible' => $this->showinvisible,
            'showfieldofstudy' => $this->showfieldofstudy,
            'showwhatsnew' => $this->showwhatsnew,
            'bulkoperations' => $this->bulkoperations,
            'elective' => empty($this->renderelectivetable) ? false : $this->electivemodal,
            'showheaderimageleft' => $this->showheaderimageleft,
            'showheaderimagelefthalf' => $this->showheaderimagelefthalf,
            'showheaderimageright' => $this->showheaderimageright,
            'noheaderimage' => $this->noheaderimage,
            'whatsnewtabtitle' => $this->whatsnewtabtitle,
        ];
    }
}
