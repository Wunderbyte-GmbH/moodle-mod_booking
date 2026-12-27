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
 * Shortcodes for mod_booking
 *
 * @package mod_booking
 * @subpackage db
 * @since Moodle 4.1
 * @copyright 2023 Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use cache_helper;
use context_module;
use context_system;
use Exception;
use html_writer;
use local_wunderbyte_table\filters\types\customfieldfilter;
use local_wunderbyte_table\filters\types\datepicker;
use local_wunderbyte_table\filters\types\hierarchicalfilter;
use local_wunderbyte_table\filters\types\intrange;
use local_wunderbyte_table\filters\types\standardfilter;
use local_wunderbyte_table\local\helper\actforuser;
use local_wunderbyte_table\wunderbyte_table;
use mod_booking\booking;
use mod_booking\booking_bookit;
use mod_booking\customfield\hierarchy_manager;
use mod_booking\form\dynamicdeputyselect;
use mod_booking\local\certificateclass;
use mod_booking\local\shortcode_filterfield;
use mod_booking\output\booked_users;
use mod_booking\performance\performance_facade;
use mod_booking\performance\performance_measurer;
use mod_booking\shortcodes_handler;
use mod_booking\customfield\booking_handler;
use mod_booking\local\modechecker;
use mod_booking\output\view;
use mod_booking\singleton_service;
use mod_booking\table\bookingoptions_wbtable;
use mod_booking\table\bulkoperations_table;
use moodle_url;
use Throwable;
use mod_booking\output\renderer;
use mod_booking\utils\wb_payment;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Deals with local_shortcodes regarding booking.
 */
class shortcodes {
    /**
     * Reserve a unique SQL named-parameter key in the target params array.
     *
     * @param array $params
     * @param string $prefix
     * @return string
     */
    private static function reserve_param_key(array &$params, string $prefix): string {
        $index = 0;
        do {
            $candidate = $prefix . $index;
            $index++;
        } while (array_key_exists($candidate, $params));

        return $candidate;
    }

    /**
     * Generate a prefix that does not collide with existing named params.
     *
     * @param array $params
     * @param string $baseprefix
     * @return string
     */
    private static function reserve_param_prefix(array $params, string $baseprefix): string {
        $index = 0;
        do {
            $prefix = $baseprefix . $index . '_';
            $index++;
            $collision = false;
            foreach (array_keys($params) as $key) {
                if (strpos((string)$key, $prefix) === 0) {
                    $collision = true;
                    break;
                }
            }
        } while ($collision);

        return $prefix;
    }

    /**
     * Merge named parameters into target params and rename collisions in SQL.
     *
     * @param string $sql
     * @param array $targetparams
     * @param array $incomingparams
     * @return string
     */
    private static function merge_params_into_sql(string $sql, array &$targetparams, array $incomingparams): string {
        foreach ($incomingparams as $key => $value) {
            $key = (string)$key;
            if (!array_key_exists($key, $targetparams)) {
                $targetparams[$key] = $value;
                continue;
            }

            $newkey = self::reserve_param_key($targetparams, $key . '_');
            $targetparams[$newkey] = $value;

            $pattern = '/:' . preg_quote($key, '/') . '(?![A-Za-z0-9_])/';
            $sql = preg_replace($pattern, ':' . $newkey, $sql);
        }

        return $sql;
    }

    /**
     * This shortcode shows a list of booking options, which have a booking customfield...
     * ... with the shortname "recommendedin" and the value set to the shortname of the course...
     * ... in which they should appear.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function recommendedin($shortcode, $args, $content, $env, $next) {

        global $PAGE, $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }

        $course = $PAGE->course;
        $perpage = self::check_perpage($args);
        $pageurl = $course->shortname . $PAGE->url->out();
        $table = self::init_table_for_courses(null, md5($pageurl), $args);

        // These are all possible options to be displayed in the bookingtable.
        $possibleoptions = [
            "description",
            "statusdescription",
            "attachment",
            "teacher",
            "responsiblecontact",
            "showdates",
            "dayofweektime",
            "location",
            "institution",
            "minanswers",
            "bookingopeningtime",
            "bookingclosingtime",
            "coursestarttime",
            "bookingconfirmation",
            "booknow",
        ];
        // When calling recommendedin in the frontend we can define exclude params to set options, we don't want to display.

        if (!empty($args['exclude'])) {
            $exclude = explode(',', $args['exclude']);
            $optionsfields = array_diff($possibleoptions, $exclude);
        } else {
            $optionsfields = $possibleoptions;
        }

        // Set common table options requirelogin, sortorder, sortby.
        self::set_common_table_options_from_arguments($table, $args);

        $showfilter = !empty($args['filter']) ? true : false;
        $showsort = !empty($args['sort']) ? true : false;
        $showsearch = !empty($args['search']) ? true : false;

        view::apply_standard_params_for_bookingtable(
            $table,
            $optionsfields,
            $showfilter,
            $showsearch,
            $showsort,
            false,
            true,
            MOD_BOOKING_VIEW_PARAM_LIST,
            0,
            $args
        );

        // If "rightside" is in the "exclude" array, then we do not show the rightside area (containing the "Book now" button).
        if (!empty($exclude) && in_array('rightside', $exclude)) {
            unset($table->subcolumns['rightside']);
        }

        $recommendedparams = [];
        $recommendedeq = self::reserve_param_key($recommendedparams, 'recommendedin_eq_');
        $recommendedstart = self::reserve_param_key($recommendedparams, 'recommendedin_start_');
        $recommendedend = self::reserve_param_key($recommendedparams, 'recommendedin_end_');
        $recommendedmiddle = self::reserve_param_key($recommendedparams, 'recommendedin_middle_');

        $recommendedparams[$recommendedeq] = $course->shortname;
        $recommendedparams[$recommendedstart] = $course->shortname . ',%';
        $recommendedparams[$recommendedend] = '%,' . $course->shortname;
        $recommendedparams[$recommendedmiddle] = '%,' . $course->shortname . ',%';

        $additionalwhere = " (recommendedin = :$recommendedeq
                    OR recommendedin LIKE :$recommendedstart
                    OR recommendedin LIKE :$recommendedend
                    OR recommendedin LIKE :$recommendedmiddle) ";

        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    null,
                    [],
                    [],
                    null,
                    [],
                    $additionalwhere,
                    '',
                    $table
                );

        self::applyallarg($args, $where);
        $where = self::merge_params_into_sql($where, $params, $recommendedparams);

        $table->set_filter_sql($fields, $from, $where, $filter, $params);

        try {
            $out = $table->outhtml($perpage, true);
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * This shortcode shows a list of booking options, which have a booking customfield...
     * ... with the shortname "recommendedin" and the value set to the shortname of the course...
     * ... in which they should appear.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function courselist($shortcode, $args, $content, $env, $next) {

        global $PAGE, $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = ['cmid'];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }
        $course = $PAGE->course;
        $perpage = self::check_perpage($args);
        $pageurl = isset($PAGE->url) ? $PAGE->url->out() : ''; // This is for unit tests.
        $pageurl = $course->shortname . $pageurl;
        $viewparam = self::get_viewparam($args);
        $cmid = (int)$args['cmid'];

        try {
            $booking = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);
        } catch (Throwable $e) {
            return $error['warning'] . get_string('shortcode:cmidnotexisting', 'mod_booking', $cmid);
        }

        if (empty($booking->id)) {
            return $error['warning'] . get_string('definecmidforshortcode', 'mod_booking');
        }

        $table = self::init_table_for_courses(null, md5($pageurl), $args);

        $wherearray['bookingid'] = (int)$booking->id;

        $columnfilters = self::get_columnfilters($args);
        // Additional where condition for both card and list views.
        $foo = [];
        $additionalwhere = self::set_customfield_wherearray($args, $wherearray, $foo, $columnfilters) ?? '';

        // These are all possible options to be displayed in the bookingtable.
        $possibleoptions = [
            "description",
            "statusdescription",
            "attachment",
            "teacher",
            "responsiblecontact",
            "showdates",
            "dayofweektime",
            "location",
            "institution",
            "minanswers",
            "bookingopeningtime",
            "bookingclosingtime",
            "competencies",
            "coursestarttime",
            "bookingconfirmation",
            "booknow",
        ];
        // When calling recommendedin in the frontend we can define exclude params to set options, we don't want to display.

        if (!empty($args['exclude'])) {
            $exclude = explode(',', $args['exclude']);
            $optionsfields = array_diff($possibleoptions, $exclude);
        } else {
            $optionsfields = $possibleoptions;
        }

        // Set common table options requirelogin, sortorder, sortby.
        self::set_common_table_options_from_arguments($table, $args);

        $showfilter = !empty($args['filter']) ? true : false;
        $showsort = !empty($args['sort']) ? true : false;
        $showsearch = !empty($args['search']) ? true : false;
        $inactivefilter = empty($args['filteronloadactive']) ? true : false;

        view::apply_standard_params_for_bookingtable(
            $table,
            $optionsfields,
            $showfilter,
            $showsearch,
            $showsort,
            false,
            $inactivefilter,
            $viewparam,
            0,
            $args
        );

        // Possibility to add customfieldfilter.
        $customfieldfilter = explode(',', ($args['customfieldfilter'] ?? ''));
        if (!empty($customfieldfilter)) {
            self::apply_customfieldfilter($table, $customfieldfilter);
        }

        $table->showcountlabel = $showfilter ? true : false;

        if (
            isset($args['filterontop'])
            && (
                $args['filterontop'] == '1'
                || $args['filterontop'] == 'true'
            )
        ) {
            $table->showfilterontop = true;
        } else {
            $table->showfilterontop = false;
        }

        // If "rightside" is in the "exclude" array, then we do not show the rightside area (containing the "Book now" button).
        if (!empty($exclude) && in_array('rightside', $exclude)) {
            unset($table->subcolumns['rightside']);
        }

        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    context_module::instance($cmid),
                    [],
                    $wherearray,
                    null,
                    [MOD_BOOKING_STATUSPARAM_BOOKED],
                    $additionalwhere,
                    "",
                    $table
                );

        self::applyallarg($args, $where);

        $table->set_filter_sql($fields, $from, $where, $filter, $params);

        try {
            $out = $table->outhtml($perpage, true);
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * Add customfield filter as defined shortnames in args to table.
     *
     * @param wunderbyte_table $table
     * @param array $args
     *
     * @return void
     *
     */
    public static function apply_customfieldfilter(&$table, $args) {
        if (empty($args)) {
            return;
        }
        $customfields = booking_handler::get_customfields();
        if (empty($customfields)) {
            return;
        }
        foreach ($customfields as $customfield) {
            if (!isset($customfield->shortname)) {
                continue;
            }
            if (!in_array($customfield->shortname, $args)) {
                continue;
            }
            // Dynamicformat fields managed by taskflowadapter_tuines carry a stored parent/child
            // hierarchy. Render those as a hierarchical filter (like local_urise does for its
            // competency field) so ticking a parent matches every option in its subtree.
            $hierarchyoptions = self::get_dynamicformat_hierarchy_options($customfield);
            if (!empty($hierarchyoptions)) {
                $hierarchicalfilter = new hierarchicalfilter($customfield->shortname, format_string($customfield->name));
                $hierarchicalfilter->set_sql_for_fieldid($customfield->id);
                $hierarchicalfilter->add_options($hierarchyoptions);
                $table->add_filter($hierarchicalfilter);
                continue;
            }
            // Check for multi fields, explode values as settings for standardfilter.
            $customfieldfilter = new customfieldfilter($customfield->shortname, format_string($customfield->name));
            $customfieldfilter->set_sql_for_fieldid($customfield->id);
            $table->add_filter($customfieldfilter);
        }
    }

    /**
     * Returns hierarchicalfilter options for a dynamicformat customfield, or [] when not applicable.
     *
     * The hierarchy lives in taskflowadapter_tuines; the dependency is soft (guarded by class_exists)
     * so booking keeps working when that adapter is not installed.
     *
     * @param object $customfield a record from booking_handler::get_customfields()
     * @return array
     */
    protected static function get_dynamicformat_hierarchy_options($customfield): array {
        if (($customfield->type ?? '') !== 'dynamicformat') {
            return [];
        }
        return hierarchy_manager::get_filter_options((int) $customfield->id);
    }

    /**
     * Create potential columnfilters to be handled along with customfield filters.
     * Each desired column filter should be defined as an argument in the shortcode like: bofilter_columnname=value.
     * For example columnfilter_prefix=123.
     *
     * @param array $args
     * @param bool $verify
     *
     * @return array
     *
     */
    public static function get_columnfilters($args, $verify = true): array {
        if (empty($args)) {
            return [];
        }

        // Make sure to add the column you want to filter to the accepted filters.
        $acceptedfilters = [
            'competencies' => ['multiple' => true],
        ];
        $returnfilters = [];
        foreach ($args as $key => $value) {
            // Match keys like "columnfilter_firstname".
            if (strpos($key, 'columnfilter_') === 0) {
                $shortname = substr($key, strlen('columnfilter_'));

                // Check if this shortname is accepted.
                if (array_key_exists($shortname, $acceptedfilters)) {
                    $multiple = !empty($acceptedfilters[$shortname]['multiple']);

                    // Create instance of shortcode_filterfield.
                    $filter = new shortcode_filterfield($shortname, $multiple);

                    // Since the verification includes a DB call, it can also be turned off.
                    if ($verify && !$filter->verify_field()) {
                        continue;
                    }
                    $returnfilters[] = $filter;
                }
            }
        }
        return $returnfilters;
    }

    /**
     * This shortcode covers a special case.
     * It shows all the booking options of a field of study...
     * ... regardless if they are in one or many booking instances.
     * The "field of study" has to be defined in the following way.
     * All courses of a study field use the cohort sync method with the same cohort.
     * The list depends on cohorts the user is subscribed to...
     * ... as well as on the course the user is looking at.
     * Only in course 1, all the booking options will be shown.
     * The setting of the course can be overriden via the argument course=5 etc.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function fieldofstudyoptions($shortcode, $args, $content, $env, $next) {

        global $COURSE, $USER, $DB, $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if (($error['error'] === 1)) {
            return $error['message'];
        }
        $perpage = self::check_perpage($args);

        // First: determine the cohort we want to use.
        // If not specified in the shortcode, we take the one the user is subscribed to.

        if (empty($args['group'])) {
            // We see in which the current user is subscribed in thecurrent course.

            $sql = "SELECT DISTINCT g.name, g.courseid
                    FROM {groups_members} gm
                    JOIN {groups} g
                    ON g.id = gm.groupid
                    WHERE userid = :userid
                    AND g.courseid = :course";
            $records = $DB->get_records_sql($sql, ['userid' => $USER->id, 'course' => $COURSE->id]);
            $groupnames = array_map(fn($a) => $a->name, $records);
            $courseids = array_map(fn($a) => $a->courseid, $records);
        } else {
            $courseids = $DB->get_fieldset_select('groups', 'courseid', 'name = :groupname', ['groupname' => $args['group']]);
        }

        if (empty($courseids)) {
            return $error['warning'] . get_string('definefieldofstudy', 'mod_booking');
        }

        [$inorequal, $params] = $DB->get_in_or_equal($groupnames);

        $sql = "SELECT DISTINCT c.id, c.shortname
                FROM {course} c
                JOIN {groups} g
                ON g.courseid = c.id
                WHERE g.name $inorequal";

        $courses = $DB->get_records_sql($sql, $params);

        $courseshortnames = array_map(fn($a) => "%$a->shortname%", $courses);

        // Second: Get the courses that are affected.
        // Third: Create the json to obtain the booking options.

        $table = self::init_table_for_courses(null, "courses_" . implode("_", $courseids), $args);

        // These are all possible options to be displayed in the bookingtable.
        $possibleoptions = [
            "description",
            "statusdescription",
            "attachment",
            "teacher",
            "responsiblecontact",
            "showdates",
            "dayofweektime",
            "location",
            "institution",
            "minanswers",
            "bookingopeningtime",
            "bookingclosingtime",
            "coursestarttime",
            "bookingconfirmation",
            "booknow",
        ];
        // When calling recommendedin in the frontend we can define exclude params to set options, we don't want to display.

        if (isset($args['exclude'])) {
            $exclude = explode(',', $args['exclude']);
            $optionsfields = array_diff($possibleoptions, $exclude);
        } else {
            $optionsfields = $possibleoptions;
        }

        view::apply_standard_params_for_bookingtable(
            $table,
            $optionsfields,
            true,
            true,
            true,
            true,
            true,
            MOD_BOOKING_VIEW_PARAM_LIST,
            0,
            $args
        );

        // Set common table options requirelogin, sortorder, sortby.
        self::set_common_table_options_from_arguments($table, $args);

        // If "rightside" is in the "exclude" array, then we do not show the rightside area (containing the "Book now" button).
        if (!empty($exclude) && in_array('rightside', $exclude)) {
            unset($table->subcolumns['rightside']);
        }

        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(0, 0, '', null, null, [], ['recommendedin' => $courseshortnames], null, [], '');

        $table->set_filter_sql($fields, $from, $where, $filter, $params);

        $table->sort_default_column = 'coursestarttime';
        $table->sort_default_order = SORT_ASC;

        try {
            $out = $table->outhtml($perpage, true);
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * Returns the id of the current user, e.g. to build links like
     * <a href="/mod/booking/teacher.php?teacherid=[userid]">.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function userid($shortcode, $args, $content, $env, $next) {
        global $USER;
        return (string) (int) $USER->id;
    }

    /**
     * A small shortcode to add links to the booking options which link to this course.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function bookingoptionview($shortcode, $args, $content, $env, $next) {

        global $USER, $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = ['optionid'];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }

        // Support a comma-separated list: optionid="6,7,8". The first id is always the "primary"
        // option that drives availability/booking-button logic; any further ids only feed the
        // slotbooking sidebar/filter (see booking_bookit::render_bookit_button()).
        $optionids = array_values(array_unique(array_filter(
            array_map('intval', explode(',', (string)$args['optionid'])),
            fn($id) => $id > 0
        )));
        if (empty($optionids)) {
            return $error['warning'] . get_string('shortcode:error', 'mod_booking');
        }
        $optionid = $optionids[0];
        $additionaloptionids = array_slice($optionids, 1);

        $inlinestartpage = !empty($args['inlinestartpage']) ? (string)$args['inlinestartpage'] : '';
        $hidesidebar = !empty($args['hidesidebar']);
        // The flag calendar="compact" shows the compact calendar instead of the month grid and day
        // timeline of the slot booking. Unknown values are dropped in slotbooking::render_page().
        $calendarstyle = !empty($args['calendar']) ? (string)$args['calendar'] : '';
        $userid = $USER->id;

        try {
            $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        } catch (Throwable $e) {
            return $error['warning'] . get_string('shortcode:error', 'mod_booking');
        }

        if (empty($settings->id)) {
            return $error['warning'] . get_string('shortcode:error', 'mod_booking');
        }

        // Another plugin can keep an option from being shown. Further options are left out silently.
        $viewerid = isguestuser() ? 0 : (int)$USER->id;
        if (!booking_option::is_shown_to_user($optionid, $viewerid)) {
            return $error['warning'] . get_string('optionnotshown', 'mod_booking');
        }
        $additionaloptionids = array_values(array_filter(
            $additionaloptionids,
            fn(int $id): bool => booking_option::is_shown_to_user($id, $viewerid)
        ));

        // All option ids must share the same slot_type (e.g. 'fixed', 'rolling', 'session',
        // 'userdefined'). Mixing types in one merged calendar isn't supported - rather than
        // silently dropping the mismatched ones, refuse to render and explain why.
        if (!empty($additionaloptionids)) {
            $referencetype = (string)($settings->slotconfig->slot_type ?? 'fixed');
            foreach ($additionaloptionids as $additionalid) {
                try {
                    $additionalsettings = singleton_service::get_instance_of_booking_option_settings($additionalid);
                } catch (Throwable $e) {
                    return $error['warning'] . get_string('shortcode:error', 'mod_booking');
                }
                if (empty($additionalsettings->id)) {
                    return $error['warning'] . get_string('shortcode:error', 'mod_booking');
                }
                $additionaltype = (string)($additionalsettings->slotconfig->slot_type ?? 'fixed');
                if ($additionaltype !== $referencetype) {
                    return $error['warning'] . get_string('shortcode:slotbookingtypemismatch', 'mod_booking');
                }
            }
        }

        try {
            $out = booking_bookit::render_bookit_button(
                $settings,
                $userid,
                $inlinestartpage,
                null,
                $additionaloptionids,
                $hidesidebar,
                $calendarstyle
            );
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * A small shortcode to add links to the booking options which link to this course.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function linkbacktocourse($shortcode, $args, $content, $env, $next) {

        global $COURSE, $USER, $DB, $PAGE;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }
        $out = '';
        $optionids = $DB->get_records(
            'booking_options',
            ['courseid' => $COURSE->id]
        );

        foreach ($optionids as $option) {
            // Only if the user has the right to see the link back, we show it.
            $settings = singleton_service::get_instance_of_booking_option_settings($option->id);
            $cmid = (int) $settings->cmid;

            if ($option->invisible == MOD_BOOKING_OPTION_INVISIBLE) {
                /** @var \context $context */
                $context = context_module::instance($cmid);
                if (!has_capability('mod/booking:view', $context)) {
                    continue;
                }
            }

            if (!modechecker::is_ajax_or_webservice_request()) {
                $returnurl = $PAGE->url->out();
            } else {
                $returnurl = '/';
            }

            // The current page is not /mod/booking/optionview.php.
            $url = new moodle_url("/mod/booking/optionview.php", [
                "optionid" => (int)$settings->id,
                "cmid" => $cmid,
                "userid" => $USER->id,
                'returnto' => 'url',
                'returnurl' => $returnurl,
            ]);
            $out .= html_writer::tag(
                'a',
                $settings->get_title_with_prefix(),
                [
                    'class' => 'mod-booking-linkbacktocourse btn btn-nolabel',
                    'href' => $url->out(false),
                ]
            );
        }
        return $error['warning'] . $out;
    }

    /**
     * Shortcode to show all Booking Options.
     *
     * @param mixed $shortcode
     * @param mixed $args
     * @param mixed $content
     * @param mixed $env
     * @param mixed $next
     *
     * @return string $out
     *
     */
    public static function allbookingoptions($shortcode, $args, $content, $env, $next) {
        global $PAGE, $DB, $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $operator = 'AND';
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }

        $course = $PAGE->course;
        $perpage = self::check_perpage($args);
        $pageurl = isset($PAGE->url) ? $PAGE->url->out() : ''; // This is for unit tests.
        $pageurl = $course->shortname . $pageurl;
        $viewparam = self::get_viewparam($args);
        $wherearray = [];

        $table = self::init_table_for_courses(null, md5($pageurl), $args);
        $additionalparams = [];

        // Additional where condition for both card and list views.
        $tempparams = [];
        $tempwherearray = [];
        if (!empty($args['cfinclude'])) {
            $operator = "OR";
        }
        $columnfilters = self::get_columnfilters($args);
        // Additional where condition for both card and list views.
        $additionalwhere = self::set_customfield_wherearray($args, $wherearray, $tempparams, $columnfilters) ?? '';

        if ($cfwhere = self::set_customfield_wherearray($args, $wherearray, $tempparams, $columnfilters) ?? '') {
            $tempwherearray[] = $cfwhere;
        }
        $cmidsfromcourse = [];
        if (isset($args['courseid'])) {
            $courseid = $args['courseid'];
            try {
                $modinfo = get_fast_modinfo($courseid);
                if (isset($modinfo->instances['booking'])) {
                    foreach ($modinfo->instances['booking'] as $bookinginstance) {
                        $cmidsfromcourse[] = $bookinginstance->id;
                    }
                }
            } catch (Throwable $e) {
                return $error['warning'] . get_string('shortcode:courseidnotexisting', 'mod_booking', $args['courseid']);
            }
        }

        try {
            if ($cmidwhere = self::set_cmid_wherearray($args, $wherearray, $tempparams, $cmidsfromcourse)) {
                $tempwherearray[] = $cmidwhere;
            }
        } catch (Throwable $e) {
            return $error['warning'] . get_string('shortcode:cmidnotexisting', 'mod_booking', $args['cmid']);
        }
        if (!empty($args['optionid'])) {
            // Let get_options_filter_sql treat this as a precise record lookup.
            $tempwherearray[] = "id = :optionid";
            $additionalparams['optionid'] = (int)$args['optionid'];
        }

        if (!empty($tempwherearray)) {
            $additionalwhere = " ( " . implode(" $operator ", $tempwherearray) . " ) ";
        } else {
            $additionalwhere = ''; // Or null, or '1=1', depending on how your SQL logic handles empty conditions.
        }

        // These are all possible options to be displayed in the bookingtable.
        $possibleoptions = [
            "description",
            "statusdescription",
            "attachment",
            "teacher",
            "responsiblecontact",
            "showdates",
            "dayofweektime",
            "location",
            "institution",
            "minanswers",
            "bookingopeningtime",
            "bookingclosingtime",
            "coursestarttime",
            "bookingconfirmation",
            "booknow",
        ];
        // When calling recommendedin in the frontend we can define exclude params to set options, we don't want to display.

        if (!empty($args['exclude'])) {
            $exclude = explode(',', $args['exclude']);
            $optionsfields = array_diff($possibleoptions, $exclude);
        } else {
            $optionsfields = $possibleoptions;
        }

        // Set common table options requirelogin, sortorder, sortby.
        self::set_common_table_options_from_arguments($table, $args);

        // If inlinestartpage is set, pass it to the table so col_booknow renders inline.
        if (!empty($args['inlinestartpage'])) {
            $table->inlinestartpage = $args['inlinestartpage'];
        }

        $showfilter = !empty($args['filter']) ? true : false;
        $showsort = !empty($args['sort']) ? true : false;
        $showsearch = !empty($args['search']) ? true : false;

        $inactivefilter = empty($args['filteronloadactive']) ? true : false;

        view::apply_standard_params_for_bookingtable(
            $table,
            $optionsfields,
            $showfilter,
            $showsearch,
            $showsort,
            false,
            $inactivefilter,
            $viewparam,
            0,
            $args
        );

        // Possibility to add customfieldfilter.
        $customfieldfilter = explode(',', ($args['customfieldfilter'] ?? ''));
        if (!empty($customfieldfilter)) {
            self::apply_customfieldfilter($table, $customfieldfilter);
        }

        // If "rightside" is in the "exclude" array, then we do not show the rightside area (containing the "Book now" button).
        if (!empty($exclude) && in_array('rightside', $exclude)) {
            unset($table->subcolumns['rightside']);
        }

        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    null,
                    [],
                    $wherearray,
                    null,
                    [MOD_BOOKING_STATUSPARAM_BOOKED],
                    $additionalwhere,
                    "",
                    $table
                );

        $where = self::merge_params_into_sql($where, $params, $tempparams);
        // A direct option lookup should not be hidden by the default "future only" time filter.
        if (empty($args['optionid'])) {
            self::applyallarg($args, $where);
        }

        if (!empty($additionalparams)) {
            $where = self::merge_params_into_sql($where, $params, $additionalparams);
        }
        $table->set_filter_sql($fields, $from, $where, $filter, $params);

        $table->showcountlabel = $showfilter ? true : false;

        if (
            isset($args['filterontop'])
            && (
                $args['filterontop'] == '1'
                || $args['filterontop'] == 'true'
            )
        ) {
            $table->showfilterontop = true;
        } else {
            $table->showfilterontop = false;
        }

        try {
            $out = $table->outhtml($perpage, true);
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
                $out .= $e->getTraceAsString();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * Shortcode to show your booked Bookingoptions.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function mycourselist($shortcode, $args, $content, $env, $next) {
        global $USER, $PAGE, $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }

        // The bookings of another user are only listed for users who may act for others.
        // Everybody else gets the own bookings.
        $userid = (int)$USER->id;
        if (!empty($args['userid']) && self::may_see_list_of_user((int)$args['userid'])) {
            $userid = (int)$args['userid'];
        }
        $wherearray = [];
        $course = $PAGE->course;
        $pageurl = $course->shortname . $PAGE->url->out();
        $perpage = self::check_perpage($args);

        if (!empty($args['cmid'])) {
            $booking = singleton_service::get_instance_of_booking_settings_by_cmid((int)$args['cmid']);
            $wherearray['bookingid'] = (int)$booking->id;
        }

        $viewparam = self::get_viewparam($args);
        $table = self::init_table_for_courses(null, md5($pageurl), $args);

        // Additional where condition for both card and list views.
        $additionalwhere = self::set_customfield_wherearray($args, $wherearray) ?? '';

        if (!empty($args['completed'])) {
            $wherearray['completed'] = 1;
        }

        $statusarray = [MOD_BOOKING_STATUSPARAM_BOOKED];
        if (!empty($args['statuswaitinglist'])) {
            $statusarray[] = MOD_BOOKING_STATUSPARAM_WAITINGLIST;
        }

        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    null,
                    [],
                    $wherearray,
                    $userid,
                    $statusarray,
                    $additionalwhere
                );
        $table->set_filter_sql($fields, $from, $where, $filter, $params);
        $possibleoptions = [
            "description",
            "statusdescription",
            "attachment",
            "teacher",
            "responsiblecontact",
            "showdates",
            "dayofweektime",
            "location",
            "institution",
            "minanswers",
            "bookingopeningtime",
            "bookingclosingtime",
            "coursestarttime",
            "ticket",
            "bookingconfirmation",
            "booknow",
        ];
        // When calling recommendedin in the frontend we can define exclude params to set options, we don't want to display.

        if (!empty($args['exclude'])) {
            $exclude = explode(',', $args['exclude']);
            $optionsfields = array_diff($possibleoptions, $exclude);
        } else {
            $optionsfields = $possibleoptions;
        }

        $showfilter = !empty($args['filter']) ? true : false;
        $showsort = !empty($args['sort']) ? true : false;
        $showsearch = !empty($args['search']) ? true : false;

        view::apply_standard_params_for_bookingtable(
            $table,
            $optionsfields,
            $showfilter,
            $showsearch,
            $showsort,
            false,
            true,
            $viewparam,
            0,
            $args
        );

        // Possibility to add customfieldfilter.
        $customfieldfilter = explode(',', ($args['customfieldfilter'] ?? ''));
        if (!empty($customfieldfilter)) {
            self::apply_customfieldfilter($table, $customfieldfilter);
        }

        $table->showcountlabel = $showfilter ? true : false;

        if (
            isset($args['filterontop'])
            && (
                $args['filterontop'] == '1'
                || $args['filterontop'] == 'true'
            )
        ) {
            $table->showfilterontop = true;
        } else {
            $table->showfilterontop = false;
        }

        // Set common table options requirelogin, sortorder, sortby.
        self::set_common_table_options_from_arguments($table, $args);
        // The list shows the bookings of one user.
        if ($userid > 0) {
            self::declare_personal_table_access($table, $userid);
        }
        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    null,
                    [],
                    $wherearray,
                    $userid,
                    $statusarray,
                    $additionalwhere,
                    '',
                    $table
                );
        if (!empty($args['futureonly'])) {
            $startoftoday = time();
            $where .= " AND courseendtime > $startoftoday ";
        }
        $table->set_filter_sql($fields, $from, $where, $filter, $params);

        $table->define_cache('mod_booking', 'mybookingoptionstable');

        try {
            $out = $table->outhtml($perpage, true);
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * Shortcode to show the booking options the current (or a specified) user teaches.
     * With responsiblecontactcanedit active, also the options (s)he is responsible contact of.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function mymanagedcourselist($shortcode, $args, $content, $env, $next) {
        global $USER, $PAGE, $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }

        if (!empty($args['userid'])) {
            $teacherid = (int) $args['userid'];
        } else {
            $teacherid = (int) $USER->id;
        }

        // Only booking options where the given user is assigned as teacher
        // or - if responsible contacts may edit - as responsible contact.
        $wherearray = [];
        $managedwhere = "teacherobjects LIKE '%\"id\":" . $teacherid . ",%'";
        if (get_config('booking', 'responsiblecontactcanedit')) {
            $managedwhere .= " OR CONCAT(',', responsiblecontact, ',') LIKE '%," . $teacherid . ",%'";
        }
        $managedwhere = "($managedwhere)";
        $context = null;
        $course = $PAGE->course;
        $pageurl = $course->shortname . $PAGE->url->out();
        $perpage = self::check_perpage($args);

        if (!empty($args['cmid'])) {
            $booking = singleton_service::get_instance_of_booking_settings_by_cmid((int)$args['cmid']);
            $wherearray['bookingid'] = (int)$booking->id;
            // With the instance context, mod/booking:canseeinvisibleoptions is respected.
            $context = context_module::instance((int)$args['cmid']);
        }

        $viewparam = self::get_viewparam($args);
        $table = self::init_table_for_courses(null, md5($pageurl), $args);

        // Additional where condition for both card and list views.
        $additionalwhere = self::set_customfield_wherearray($args, $wherearray) ?? '';
        $additionalwhere = empty($additionalwhere) ? $managedwhere : "$managedwhere AND $additionalwhere";

        // A teacher looking at the own list sees the options (s)he teaches even if the availability SQL filter
        // (usesqlfilteravailability) would hide them.
        $bypassteacherid = (isloggedin() && !isguestuser() && (int)$USER->id === $teacherid) ? $teacherid : 0;

        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    $context,
                    [],
                    $wherearray,
                    null,
                    [],
                    $additionalwhere,
                    '',
                    null,
                    MOD_BOOKING_VISIBILITY_OVERRIDE_DEFAULT,
                    $bypassteacherid
                );
        $table->set_filter_sql($fields, $from, $where, $filter, $params);
        $possibleoptions = [
            "description",
            "statusdescription",
            "attachment",
            "teacher",
            "responsiblecontact",
            "showdates",
            "dayofweektime",
            "location",
            "institution",
            "minanswers",
            "bookingopeningtime",
            "bookingclosingtime",
            "coursestarttime",
            "booknow",
        ];

        if (!empty($args['exclude'])) {
            $exclude = explode(',', $args['exclude']);
            $optionsfields = array_diff($possibleoptions, $exclude);
        } else {
            $optionsfields = $possibleoptions;
        }

        $showfilter = !empty($args['filter']) ? true : false;
        $showsort = !empty($args['sort']) ? true : false;
        $showsearch = !empty($args['search']) ? true : false;

        view::apply_standard_params_for_bookingtable(
            $table,
            $optionsfields,
            $showfilter,
            $showsearch,
            $showsort,
            false,
            true,
            $viewparam,
            0,
            $args
        );

        // Possibility to add customfieldfilter.
        $customfieldfilter = explode(',', ($args['customfieldfilter'] ?? ''));
        if (!empty($customfieldfilter)) {
            self::apply_customfieldfilter($table, $customfieldfilter);
        }

        $table->showcountlabel = $showfilter ? true : false;

        if (
            isset($args['filterontop'])
            && (
                $args['filterontop'] == '1'
                || $args['filterontop'] == 'true'
            )
        ) {
            $table->showfilterontop = true;
        } else {
            $table->showfilterontop = false;
        }

        // Set common table options requirelogin, sortorder, sortby.
        self::set_common_table_options_from_arguments($table, $args);
        if ($bypassteacherid > 0) {
            // In the own list the teacher also sees options that are hidden from others.
            self::declare_personal_table_access($table, $bypassteacherid);
        }
        // This second call is the one the table actually runs: it overwrites the filter sql set above,
        // so it must carry the teacher bypass as well.
        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    $context,
                    [],
                    $wherearray,
                    null,
                    [],
                    $additionalwhere,
                    '',
                    $table,
                    MOD_BOOKING_VISIBILITY_OVERRIDE_DEFAULT,
                    $bypassteacherid
                );
        if (!empty($args['futureonly'])) {
            $now = time();
            $where .= " AND courseendtime > $now ";
        }
        $table->set_filter_sql($fields, $from, $where, $filter, $params);

        try {
            $out = $table->outhtml($perpage, true);
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * Shortcode to show the favorite booking options of the current (or a specified) user.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function myfavorites($shortcode, $args, $content, $env, $next) {
        global $USER, $PAGE, $CFG;

        if (!wb_payment::pro_version_is_activated()) {
            return get_string('infotext:prolicensenecessarytextandlink', 'mod_booking');
        }

        if (!get_config('booking', 'enablefavoritestoggle')) {
            $settingsurl = new moodle_url(
                '/admin/settings.php',
                ['section' => 'modsettingbooking'],
                'admin-enablefavoritestoggle'
            );
            return get_string('infotext:favoritestoggleisdisabled', 'mod_booking', $settingsurl->out(false));
        }

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }

        if (isset($args['userid']) && !empty($args['userid'])) {
            $userid = (int)$args['userid'];
        } else {
            $userid = (int)$USER->id;
        }

        $wherearray = [];
        $course = $PAGE->course;
        $pageurl = $course->shortname . $PAGE->url->out();
        $perpage = self::check_perpage($args);

        if (!empty($args['cmid'])) {
            $booking = singleton_service::get_instance_of_booking_settings_by_cmid((int)$args['cmid']);
            $wherearray['bookingid'] = (int)$booking->id;
        }

        $viewparam = self::get_viewparam($args);
        // Append 'myfavoritestable' so query_db_cached injects the favorites filter dynamically.
        $table = self::init_table_for_courses(null, md5($pageurl) . ' myfavoritestable', $args);

        // Additional where condition from customfields.
        $additionalcfwhere = self::set_customfield_wherearray($args, $wherearray) ?? '';

        // Favorites are filtered dynamically in query_db_cached — no baked-in IN clause needed.
        $additionalwhere = $additionalcfwhere;

        // These are all possible options to be displayed in the bookingtable.
        $possibleoptions = [
            "description",
            "statusdescription",
            "attachment",
            "teacher",
            "responsiblecontact",
            "showdates",
            "dayofweektime",
            "location",
            "institution",
            "minanswers",
            "bookingopeningtime",
            "bookingclosingtime",
            "coursestarttime",
            "bookingconfirmation",
            "booknow",
        ];

        if (!empty($args['exclude'])) {
            $exclude = explode(',', $args['exclude']);
            $optionsfields = array_diff($possibleoptions, $exclude);
        } else {
            $optionsfields = $possibleoptions;
        }

        $showfilter = !empty($args['filter']) ? true : false;
        $showsort   = !empty($args['sort']) ? true : false;
        $showsearch = !empty($args['search']) ? true : false;

        view::apply_standard_params_for_bookingtable(
            $table,
            $optionsfields,
            $showfilter,
            $showsearch,
            $showsort,
            false,
            true,
            $viewparam,
            0,
            $args
        );

        // Possibility to add customfieldfilter.
        $customfieldfilter = explode(',', ($args['customfieldfilter'] ?? ''));
        if (!empty($customfieldfilter)) {
            self::apply_customfieldfilter($table, $customfieldfilter);
        }

        // If "rightside" is in the "exclude" array, then we do not show the rightside area (containing the "Book now" button).
        if (!empty($exclude) && in_array('rightside', $exclude)) {
            unset($table->subcolumns['rightside']);
        }

        // Always enable favorites toggle for the [myfavoritescards] shortcode.
        $args['favorites'] = '1';

        // Set common table options requirelogin, sortorder, sortby.
        self::set_common_table_options_from_arguments($table, $args);

        [$fields, $from, $where, $params, $filter] =
            booking::get_options_filter_sql(
                0,
                0,
                '',
                null,
                null,
                [],
                $wherearray,
                null,
                [],
                $additionalwhere,
                '',
                $table
            );

        $params['userid'] = $userid;

        $table->set_filter_sql($fields, $from, $where, $filter, $params);

        // Favorites are filtered dynamically in query_db_cached — no SESSION caching needed.

        try {
            $out = $table->outhtml($perpage, true);
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * This shortcode covers a special case.
     * It shows all the booking options of a field of study...
     * ... regardless if they are in one or many booking instances.
     * The "field of study" has to be defined in the following way.
     * All courses of a study field use the cohort sync method with the same cohort.
     * The list depends on cohorts the user is subscribed to...
     * ... as well as on the course the user is looking at.
     * Only in course 1, all the booking options will be shown.
     * The setting of the course can be overriden via the argument course=5 etc.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function fieldofstudycohortoptions($shortcode, $args, $content, $env, $next) {

        global $PAGE, $USER, $DB, $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }

        $supporteddbs = [
        'pgsql_native_moodle_database',
        'mariadb_native_moodle_database',
        ];

        if (!in_array(get_class($DB), $supporteddbs)) {
            return $error['warning'] . get_string('shortcodenotsupportedonyourdb', 'mod_booking');
        }

        $perpage = self::check_perpage($args);

        // First: determine the cohort we want to use.
        // If not specified in the shortcode, we take the one the user is subscribed to.

        if (!empty($args['cohort'])) {
            $cohortids = $DB->get_field('cohort', 'id', ['name' => $args['cohort']]);
        }

        if (empty($cohortids)) {
            require_once($CFG->dirroot . '/cohort/lib.php');

            $cohorts = cohort_get_user_cohorts($USER->id);
            if (!empty($cohorts)) {
                $cohortids = array_map(fn($a) => $a->id, $cohorts);
            }
        }

        // If we still have no cohort specified, we will output a warning.
        if (empty($cohortids)) {
            return $error['warning'] . get_string('nofieldofstudyfound', 'mod_booking');
        }

         [$inorequal, $params] = $DB->get_in_or_equal($cohortids);

        $sql = "SELECT e.courseid
                FROM {enrol} e
                WHERE e.customint1 $inorequal
                AND e.enrol = 'cohort'";

        $courses = $DB->get_fieldset_sql($sql, $params);
        if (empty($courses)) {
            return $error['warning'] . get_string('nofieldofstudyfound', 'mod_booking');
        }

        // Second: Get the courses that are affected.
        // Third: Create the json to obtain the booking options.

        $table = self::init_table_for_courses(null, "courses_" . implode("_", $courses), $args);

        $innerfrom = booking::get_sql_for_fieldofstudy(get_class($DB), $courses);

        // These are all possible options to be displayed in the bookingtable.
        $possibleoptions = [
        "description",
        "statusdescription",
        "attachment",
        "teacher",
        "responsiblecontact",
        "showdates",
        "dayofweektime",
        "location",
        "institution",
        "minanswers",
        "bookingopeningtime",
        "bookingclosingtime",
        "bookingconfirmation",
        "booknow",
        ];
        // When calling recommendedin in the frontend we can define exclude params to set options, we don't want to display.

        if (isset($args['exclude'])) {
            $exclude = explode(',', $args['exclude']);
            $optionsfields = array_diff($possibleoptions, $exclude);
        } else {
            $optionsfields = $possibleoptions;
        }

        view::apply_standard_params_for_bookingtable(
            $table,
            $optionsfields,
            true,
            true,
            true,
            true,
            true,
            MOD_BOOKING_VIEW_PARAM_LIST,
            0,
            $args
        );

        // Set common table options requirelogin, sortorder, sortby.
        self::set_common_table_options_from_arguments($table, $args);

        unset($table->subcolumns['rightside']);

        [$fields, $from, $where, $params, $filter] =
                booking::get_options_filter_sql(
                    0,
                    0,
                    '',
                    null,
                    null,
                    [],
                    [],
                    null,
                    [MOD_BOOKING_STATUSPARAM_BOOKED],
                    '',
                    $innerfrom
                );

        $table->set_filter_sql($fields, $from, $where, $filter, $params);

        try {
            $out = $table->outhtml($perpage, true);
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * List bookingoptions with checkboxes and buttons to trigger bulkoperations.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function bulkoperations($shortcode, $args, $content, $env, $next): string {

        global $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }
        /** @var \context $syscontext */
        $syscontext = context_system::instance();
        if (!has_capability('mod/booking:executebulkoperations', $syscontext)) {
            return $error['warning'] . get_string('nopermissiontoaccesscontent', 'mod_booking');
        }

        $perpage = self::check_perpage($args);

        cache_helper::purge_by_event('changesinwunderbytetable');
        // Add the arguments to make sure cache is built correctly.
        $argsstring = bin2hex(implode($args));

        try {
            $table = bulkoperations_table::create_table(
                bin2hex(random_bytes(8)) . '_optionbulkoperationstable_' . $argsstring,
                context_system::instance(),
                $args
            );
        } catch (Exception $e) {
            return $error['warning'] . '<div class="alert alert-danger p-1 mt-1 text-center">' . $e->getMessage() . '</div>';
        }

        try {
            $out = $table->outhtml($perpage, true);
        } catch (Throwable $e) {
            $out = get_string('shortcode:error', 'mod_booking');
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if ($CFG->debug > 0 && has_capability('moodle/site:config', $syscontext)) {
                $out .= $e->getMessage();
            }
        }

        return $error['warning'] . $out;
    }

    /**
     * List bookingoptions with checkboxes and buttons to trigger executeservice.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     */
    public static function executeservice($shortcode, $args, $content, $env, $next): string {
        global $CFG;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if ($error['error'] === 1) {
            return $error['message'];
        }

        // We really only allow admins to do this.
        if (
            !is_siteadmin()
            || empty($args['service'])
        ) {
            return $error['warning'] . get_string('nopermissiontoaccesscontent', 'mod_booking');
        }

        $serviceclass = $args['service'];
        unset($args['service']);

        $serviceclass::execute(...array_values($args));

        return $error['warning'];
    }

    /**
     * Renders all completed booking options of a condition as a list.
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     *
     */
    public static function bookingoptionsfromcondition($shortcode, $args, $content, $env, $next) {
        return self::render_bookingoptionsfromcondition(false);
    }

    /**
     * Renders all completed booking options of a condition as a list, each with its completion date.
     *
     * Same as [bookingoptionsfromcondition], but every option is followed by the date it was completed on,
     * in the format of the "Awarded on" date (timeawardedformat).
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     *
     */
    public static function bookingoptionsfromconditionwithdate($shortcode, $args, $content, $env, $next) {
        return self::render_bookingoptionsfromcondition(true);
    }

    /**
     * Renders all completed booking options of a condition as an HTML list or table.
     *
     * Arguments:
     * - type: "ul" (default) renders one list item per option, "table" one table row per option.
     * - fields: comma separated list of what is shown per option, in this order. Possible entries are
     *   "title", "date" (completion date), "teachers" and the shortnames of booking option customfields.
     *   Default: title,date,teachers.
     * - headings: "1" adds a heading row to the table (type=table only). Customfields are headed by their
     *   name, the other fields by the certificate strings "bookingoptioncertificate",
     *   "completeddatecertificate" and "teacherscertificate" of mod_booking.
     * - widths: comma separated column widths in percent (type=table only), one per displayed column,
     *   e.g. widths=30,50,20. Without it the widths follow the length of the texts of every column.
     *
     * The options are listed in the order of their completion, like in [bookingoptionsfromcondition].
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param Closure $next
     * @return string
     *
     */
    public static function bookingoptionsfromconditionlist($shortcode, $args, $content, $env, $next) {
        $tempvalues = singleton_service::get_temp_values_for_certificates();
        [$userid, $optionid, $conditionid] = array_pad($tempvalues, 3, null);
        if (empty($userid)) {
            return "PLACEHOLDER";
        }

        $args = is_array($args) ? $args : [];
        $fields = [];
        foreach (explode(',', (string)($args['fields'] ?? '')) as $field) {
            $field = trim($field);
            if ($field !== '' && !in_array($field, $fields, true)) {
                $fields[] = $field;
            }
        }
        if (empty($fields)) {
            $fields = ['title', 'date', 'teachers'];
        }

        // Collect the values of every option, keyed by field. Labels are only needed for customfields.
        $completions = certificateclass::get_completions_for_certificate((int)$userid, (int)$optionid, (int)$conditionid);
        $rows = [];
        $labels = [];
        $known = [];
        foreach ($completions as $completedoptionid => $completeddate) {
            $settings = singleton_service::get_instance_of_booking_option_settings($completedoptionid);
            if (empty($settings->id)) {
                continue;
            }
            $row = [];
            foreach ($fields as $field) {
                switch ($field) {
                    case 'title':
                        $row[$field] = format_string((string)$settings->text);
                        break;
                    case 'date':
                        $row[$field] = empty($completeddate) ? '' :
                            userdate((int)$completeddate, get_string('timeawardedformat', 'mod_booking'), 99, false);
                        break;
                    case 'teachers':
                        $teachers = [];
                        foreach ($settings->teachers ?? [] as $teacher) {
                            $teachers[] = s("$teacher->firstname $teacher->lastname");
                        }
                        $row[$field] = implode(', ', $teachers);
                        break;
                    default:
                        $customfield = $settings->customfieldsfortemplates[$field] ?? null;
                        if ($customfield === null) {
                            // Not a customfield of this option. Kept as an empty cell if another option knows it.
                            $row[$field] = '';
                            continue 2;
                        }
                        $value = $customfield['value'] ?? '';
                        $row[$field] = is_array($value) ? implode(', ', $value) : (string)$value;
                        $labels[$field] = format_string((string)($customfield['label'] ?? $field));
                        break;
                }
                $known[$field] = true;
            }
            $rows[] = $row;
        }

        // Unknown entries are ignored. The teachers are left out when no listed option has any.
        $fields = array_values(array_filter($fields, function ($field) use ($known, $rows) {
            if (empty($known[$field])) {
                return false;
            }
            return $field !== 'teachers' || !empty(array_filter(array_column($rows, 'teachers')));
        }));
        if (empty($rows) || empty($fields)) {
            return '';
        }

        if (($args['type'] ?? 'ul') === 'table') {
            // Customfields are headed by their name, the other fields by the certificate strings.
            $headings = [];
            if (!empty($args['headings']) && $args['headings'] !== 'false') {
                $headings = $labels + [
                    'title' => get_string('bookingoptioncertificate', 'mod_booking'),
                    'date' => get_string('completeddatecertificate', 'mod_booking'),
                    'teachers' => get_string('teacherscertificate', 'mod_booking'),
                ];
            }
            $widths = self::get_widths_for_conditionlist($fields, $rows, $headings, (string)($args['widths'] ?? ''));

            // Plain attributes only: the certificate is rendered by TCPDF, which supports little CSS.
            // TCPDF knows no vertical padding, so a thin spacer row keeps the distance between the rows.
            $spacer = '<tr><td colspan="' . count($fields) . '" style="font-size:8px;">&nbsp;</td></tr>';
            $html = '<table border="0" cellpadding="3" cellspacing="0" width="100%">';
            if (!empty($headings)) {
                $html .= '<tr nobr="true">';
                foreach ($fields as $field) {
                    $html .= '<td width="' . $widths[$field] . '%"><b>' . $headings[$field] . '</b></td>';
                }
                $html .= '</tr>' . $spacer;
            }
            $tablerows = [];
            foreach ($rows as $row) {
                $tablerow = '<tr nobr="true">';
                foreach ($fields as $field) {
                    $tablerow .= '<td width="' . $widths[$field] . '%">' . $row[$field] . '</td>';
                }
                $tablerows[] = $tablerow . '</tr>';
            }
            $html .= implode($spacer, $tablerows);
            return $html . '</table>';
        }

        $html = '<ul>';
        foreach ($rows as $row) {
            $parts = [];
            foreach ($fields as $field) {
                if ($row[$field] === '') {
                    continue;
                }
                if ($field === 'teachers') {
                    $parts[] = get_string('teachersbookingoptionsfromcondition', 'mod_booking') . $row[$field];
                } else if (isset($labels[$field])) {
                    $parts[] = $labels[$field] . ': ' . $row[$field];
                } else {
                    $parts[] = $row[$field];
                }
            }
            $html .= '<li>' . implode(get_string('separatorbookingoptionsfromconditionlist', 'mod_booking'), $parts) . '</li>';
        }
        return $html . '</ul>';
    }

    /**
     * Returns the column widths (in percent) of the table rendered by [bookingoptionsfromconditionlist].
     *
     * The widths given in the shortcode are used when there is exactly one per displayed column. Otherwise
     * the widths follow the longest text of every column (heading included), so that short columns
     * stay narrow and a long heading is not broken in the middle of a word.
     *
     * @param array $fields the displayed fields
     * @param array $rows the values of every option, keyed by field
     * @param array $headings the headings keyed by field, empty when no heading row is shown
     * @param string $widthsarg the "widths" argument of the shortcode, e.g. "30,50,20"
     * @return array the width of every column in percent, keyed by field
     */
    private static function get_widths_for_conditionlist(array $fields, array $rows, array $headings, string $widthsarg): array {
        $weights = [];
        foreach (explode(',', $widthsarg) as $width) {
            if ((float)$width > 0) {
                $weights[] = (float)$width;
            }
        }
        if (count($weights) !== count($fields)) {
            $weights = [];
            foreach ($fields as $field) {
                $longest = 0;
                foreach (array_merge([$headings[$field] ?? ''], array_column($rows, $field)) as $text) {
                    $longest = max($longest, \core_text::strlen(html_entity_decode(strip_tags((string)$text))));
                }
                // No column gets too narrow, and a long text (usually the title) wraps instead of taking all the space.
                $weights[] = min(max($longest, 8), 30);
            }
        }
        $sum = array_sum($weights);
        $widths = [];
        foreach ($fields as $index => $field) {
            $widths[$field] = (int)round($weights[$index] * 100 / $sum);
        }
        // Rounding differences go to the last column.
        $widths[$field] += 100 - array_sum($widths);
        return $widths;
    }

    /**
     * Renders the completed booking options of the certificate currently being issued.
     *
     * @param bool $withdate whether to show the completion date of each option
     * @return string
     */
    private static function render_bookingoptionsfromcondition(bool $withdate): string {
        $tempvalues = singleton_service::get_temp_values_for_certificates();
        [$userid, $optionid, $conditionid] = array_pad($tempvalues, 3, null);
        if (empty($userid)) {
            return "PLACEHOLDER";
        }
        $completions = certificateclass::get_completions_for_certificate((int)$userid, (int)$optionid, (int)$conditionid);
        $texts = [];
        foreach ($completions as $optionid => $completeddate) {
            $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
            if (empty($settings->id)) {
                continue;
            }
            $text = $settings->text;
            if ($withdate && !empty($completeddate)) {
                $text = get_string('optionwithdatebookingoptionsfromcondition', 'mod_booking', (object)[
                    'text' => $settings->text,
                    'date' => userdate((int)$completeddate, get_string('timeawardedformat', 'mod_booking'), 99, false),
                ]);
            }
            $certificateteachers = [];
            if (!empty($settings->teachers)) {
                foreach ($settings->teachers as $teacher) {
                    $certificateteachers[] = "$teacher->firstname $teacher->lastname";
                }
                $texts[] = $text
                . "<br>" . get_string('teachersbookingoptionsfromcondition', 'mod_booking')
                . implode(", ", $certificateteachers);
            } else {
                $texts[] = $text;
            }
        }
        return implode(get_string('delimiterbookingoptionsfromcondition', 'mod_booking'), $texts);
    }

    /**
     * The booking options a certificate lists, in the order of their completion.
     *
     * @see certificateclass::get_completions_for_certificate()
     *
     * @param int $userid
     * @param int $optionid the option whose completion issued the certificate
     * @param int $conditionid the certificate condition, 0 for the certificate stored on the option
     * @return int[]
     */
    public static function get_optionids_for_certificate(int $userid, int $optionid, int $conditionid): array {
        return array_keys(certificateclass::get_completions_for_certificate($userid, $optionid, $conditionid));
    }

    /**
     * Modifies table and returns filtercolumns
     *
     * @param wunderbyte_table $table
     * @param array $columns
     * @param array $args
     * @param bool $addinstancefilter whether to add the booking instance filter (pointless within a single instance)
     *
     * @return array
     *
     */
    public static function apply_bulkoperations_filter(
        wunderbyte_table &$table,
        array $columns,
        array $args,
        bool $addinstancefilter = true
    ) {

        // Add defined intrange filter. You might need to purge your caches to make this work.
        if (isset($args['intrangefilter'])) {
            $intrangecolumns = explode(",", $args['intrangefilter']);
            foreach ($intrangecolumns as $colname) {
                if (get_string_manager()->string_exists($colname, 'mod_booking')) {
                    $localizedstring = get_string($colname, 'mod_booking');
                } else {
                    $localizedstring = "";
                }
                $intrangefilter = new intrange($colname, $localizedstring);
                $table->add_filter($intrangefilter);
                // Since columns are used as base for filter we need to remove the intrange columns.
                if (isset($columns[$colname])) {
                    unset($columns[$colname]);
                }
            }
        }
        $datepickerfiltercolumns = ['coursestarttime', 'courseendtime', 'bookingopeningtime'];
        /* Exclude the column action from filter, sorting and search.
        It is rendered only and does not exist as SQL field. */
        $filtercolumns = array_diff_key($columns, array_flip(['action']));

        if (isset($args['filter'])) {
            $filterargs = explode(",", $args['filter']);
            $stringmanager = get_string_manager();
            foreach ($filterargs as $key => $colname) {
                // Check if it's an intrangefilter.
                if (in_array($colname, $datepickerfiltercolumns)) {
                    if ($stringmanager->string_exists($colname, 'mod_booking')) {
                        $localizedstring = get_string($colname, 'mod_booking');
                    } else {
                        $localizedstring = "";
                    }
                    $datepicker = new datepicker($colname, $localizedstring);
                    $datepicker->add_options(
                        'in between',
                        '<',
                        get_string('apply_filter', 'local_wunderbyte_table'),
                        'now',
                        'now + 1 year'
                    );
                    $table->add_filter($datepicker);
                    unset($filterargs[$key]);
                } else {
                    // Prepare standardfilter.
                    $localized = $stringmanager->string_exists($colname, 'mod_booking')
                    ? get_string($colname, 'mod_booking') : $colname;
                    $filtercolumns[$colname] = $localized;
                }
            }
        }

        $dcfshortnamesarray = [];
        $definedcustomfields = booking_handler::get_customfields();
        foreach ($definedcustomfields as $dcf) {
            $dcfshortnamesarray[$dcf->shortname] = $dcf->id;
        }
        $dcfshortnames = array_column($definedcustomfields, 'shortname');
        // Defined custom fields shortnames.
        foreach ($filtercolumns as $colname => $localized) {
            // If the $colname is a customfiled, we need to use customfiledfilter.
            if (in_array($colname, $dcfshortnames)) {
                $customfieldfilter = new customfieldfilter($colname, $localized);
                $customfieldfilter->set_sql_for_fieldid($dcfshortnamesarray[$colname]);
                $table->add_filter($customfieldfilter);
            } else if ($colname === 'text') {
                // No dropdown filter on the title. It stays searchable and sortable.
                continue;
            } else if ($colname === 'location') {
                // Multilevel entity tree filter when opted in; otherwise the unchanged text filter (BC-2/BC-3).
                $table->add_filter(\mod_booking\local\entities_tree_provider::get_location_filter($localized));
            } else {
                $standardfilter = new standardfilter($colname, $localized);
                if ($colname === 'invisible') {
                    $standardfilter->add_options([
                    "0" => get_string('optionvisible', 'mod_booking'),
                    "1" => get_string('optioninvisible', 'mod_booking'),
                    "2" => get_string('optionvisibledirectlink', 'mod_booking'),
                    ]);
                }
                $table->add_filter($standardfilter);
            }
        }

        if ($addinstancefilter) {
            self::apply_bookinginstance_filter($table);
        }

        $customfieldfilter = explode(',', ($args['customfieldfilter'] ?? ''));
        if (!empty($customfieldfilter)) {
            self::apply_customfieldfilter($table, $customfieldfilter);
        }

        return $filtercolumns;
    }
    /**
     * Base function for standard table configuration
     *
     * @param ?booking $booking
     * @param ?string $uniquetablename
     * @param array $args
     * @return bookingoptions_wbtable
     */
    public static function init_table_for_courses(
        ?booking $booking = null,
        ?string $uniquetablename = null,
        array $args = []
    ) {
        if ($booking && !empty($booking->cmid)) {
            /** @var \context $context */
            $context = context_module::instance($booking->cmid);
        } else {
            /** @var \context $context */
            $context = context_system::instance();
        }
        // Important security check.
        // Only users with one of these capabilities may fetch data of other users. The helper checks
        // them before it accepts the id of another user from the url.
        // Check if rendering is for another user id.
        $userid = actforuser::get_foruserid($args, 0, self::capabilities_to_act_for_others($context));

        $tablename = $uniquetablename ?? bin2hex(random_bytes(12));
        // This is required to differentiate between instances when the table is rendered for a specific user.
        // The cashier page is an example where the cashier may render the table from another user's perspective.
        // If no user is specified, $userid will be 0.
        $tablename .= $userid;

        $table = new bookingoptions_wbtable($tablename, $userid);

        // Without defining sorting won't work!
        // phpcs:ignore
        //$table->define_columns(['titleprefix']);
        return $table;
    }

    /**
     * The capabilities that allow rendering a list from the perspective of another user.
     *
     * @param \context $context context of the booking instance, or the system context
     * @return array capability => context
     */
    private static function capabilities_to_act_for_others(\context $context): array {
        $capabilities = [
            // This check actually corresponds to the check in booking_bookit currently line 126.
            // It allows overriding a blocking condition under some circumstances.
            'mod/booking:bookforothers' => $context,
            // Team bookers (eg. supervisors) may book for some users only.
            // The allowedtobookforuser condition decides per option and shows a label if not allowed.
            'mod/booking:bookmyteam' => $context,
        ];
        if (class_exists('local_shopping_cart\shopping_cart')) {
            // The cashier of the shopping cart.
            $capabilities['local/shopping_cart:cashier'] = context_system::instance();
        }
        return $capabilities;
    }

    /**
     * Whether the current user may see a list that is built for the given user: the user
     * themselves and users who may act for others.
     *
     * @param int $userid
     * @return bool
     */
    public static function may_see_list_of_user(int $userid): bool {
        global $USER;

        if ($userid > 0 && $userid === (int)$USER->id) {
            return true;
        }
        foreach (self::capabilities_to_act_for_others(context_system::instance()) as $capability => $context) {
            if (has_capability($capability, $context)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Declares that a table is personal: it shows data of one user and is only delivered to this
     * user and to users who may act for others. The table is cached and reloaded by its hash, so
     * it has to do this check itself.
     *
     * @param wunderbyte_table $table
     * @param int $userid the user the table is built for
     * @return void
     */
    public static function declare_personal_table_access(wunderbyte_table $table, int $userid): void {
        $table->declare_access_by_callback([self::class, 'personal_table_access_callback'], ['userid' => $userid]);
    }

    /**
     * Access check of personal tables, called by the table for the current user.
     *
     * @param wunderbyte_table $table
     * @param array $args userid, see declare_personal_table_access()
     * @return bool
     */
    public static function personal_table_access_callback(wunderbyte_table $table, array $args): bool {
        return self::may_see_list_of_user((int)($args['userid'] ?? 0));
    }

    /**
     * Add filter displaying the possible instances of mod booking.
     *
     * @param wunderbyte_table $table reference to table
     *
     * @return void
     *
     */
    public static function apply_bookinginstance_filter(&$table) {
        global $DB;

        /* Ordered by id, and only instances that still have a course module: the options of an
        orphaned instance are not in the table (see bulkoperations_table::create_table()). */
        $sql = "SELECT b.id, b.name
                  FROM {booking} b
                  JOIN {course_modules} cm ON cm.instance = b.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modulename
              ORDER BY b.id ASC";
        $bookinginstances = $DB->get_records_sql($sql, ['modulename' => 'booking']);

        // Option templates (bookingid 0) first, then the instances ordered by id.
        $filterarray = [0 => get_string('optiontemplates', 'mod_booking')];
        foreach ($bookinginstances as $b) {
            $filterarray[$b->id] = $b->name . " (ID: $b->id)";
        }

        $instancefilter = new standardfilter('bookingid', get_string('bookingidfilter', 'mod_booking'));
        $instancefilter->add_options($filterarray);
        $table->add_filter($instancefilter);
    }

    /**
     * Add filter for booking option types.
     *
     * @param wunderbyte_table $table reference to table
     * @param int $cmid cmid of the booking instance
     *
     * @return void
     *
     */
    public static function apply_bookingoptiontype_filter(&$table, $cmid): void {
        $optiontypefilter = new standardfilter('type', get_string('type', 'mod_booking'));
        $selflearningcourselabel = get_config('booking', 'selflearningcourselabel');
        if (empty(trim($selflearningcourselabel))) {
            $selflearningcourselabel = get_string('selflearningcourse', 'mod_booking');
        }
        $optiontypefilter->add_options(
            [
                0 => get_string('optiontypefilternormal', 'mod_booking'),
                1 => $selflearningcourselabel,
                2 => get_string('optiontypefilterslotbooking', 'mod_booking'),
            ]
        );
        $table->add_filter($optiontypefilter);
    }

    /**
     * Setting options from shortcodes arguments common for all children of bookingoptions_wbtable .
     *
     * @param bookingoptions_wbtable $table reference to table
     * @param array $args
     *
     * @return void
     */
    public static function set_common_table_options_from_arguments(&$table, $args): void {

        // Display options for the columns, e.g. "shownotificationlist".
        if (method_exists($table, 'set_display_options')) {
            $table->set_display_options($args);
        }

        $defaultorder = SORT_ASC; // Default.
        $sortby = null;
        if (!empty($args['sortorder'])) {
            if (strtolower($args['sortorder']) === "desc") {
                $defaultorder = SORT_DESC;
            }
        }
        if (!empty($args['sortby'])) {
            $sortby = clean_param((string)$args['sortby'], PARAM_ALPHANUMEXT);
        }

        if (!empty($sortby)) {
            if (
                !isset($table->columns[$sortby])
            ) {
                $table->define_columns([$sortby]);
            }
            $table->sortable(true, $sortby, $defaultorder);
        } else {
            $table->sortable(true, 'text', $defaultorder);
        }

        // Columns that decide the order of the search results, e.g. priority="titleprefix,text".
        // The column names end up in the SQL of the table, so only known names pass.
        // Without the argument, a shortcode of exactly one booking instance (cmid="42") uses the instance setting
        // "Priority of the search results". The argument replaces the setting, its columns are not appended.
        if (!empty($args['priority'])) {
            $table->define_priority_columns(
                booking::get_valid_fulltextsearchcolumns(explode(',', (string)$args['priority']), 'priority')
            );
        } else if (
            !empty($args['cmid'])
            && is_number(trim((string)$args['cmid']))
            && get_coursemodule_from_id('booking', (int)$args['cmid'])
        ) {
            $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid((int)$args['cmid']);
            if (!empty($bookingsettings->searchprioritycolumns)) {
                $table->define_priority_columns(
                    booking::get_valid_fulltextsearchcolumns(
                        (array)$bookingsettings->searchprioritycolumns,
                        'searchprioritycolumns'
                    )
                );
            }
        }

        // Who may load the table. The lists of booking options are for all logged in users, wherever
        // the shortcode is used, and public if the shortcode says so. A list that is rendered from the
        // perspective of another user (e.g. by a cashier) is personal.
        if (!empty($table->foruserid)) {
            self::declare_personal_table_access($table, (int)$table->foruserid);
        } else if (isset($args['requirelogin']) && $args['requirelogin'] == "false") {
            $table->declare_public_access();
        } else {
            $table->declare_access_for_logged_in_users();
        }
        // Show count label by default. Only hide it when it is turned off explicitly.
        if (!isset($args['countlabel'])) {
            $table->showcountlabel = true;
        } else if ($args['countlabel'] === 'false' || $args['countlabel'] === '0') {
            $table->showcountlabel = false;
        } else {
            $table->showcountlabel = true;
        }
        if (isset($args['progress'])) {
            $table->add_subcolumns('progress', ['progress']);
        }

        if (isset($args['favorites']) && ($args['favorites'] == '1' || $args['favorites'] == 'true')) {
            $table->showfavoritestoggle = true;
        }

        if (!isset($args['perpage']) || $args['perpage'] == 0 || $args['perpage'] == "false" || $args['perpage'] == false) {
            $infinitescrollpage = is_numeric($args['infinitescrollpage'] ?? '') ? (int)$args['infinitescrollpage'] : 30;
            // This allows us to use infinite scrolling, No pages will be used.
            $table->infinitescroll = $infinitescrollpage;
            $table->pageable(false);
        } else {
            $table->pageable(true);
        }
        if (
            isset($args['showpagination'])
            && (
                $args['showpagination'] == "false"
                || $args['showpagination'] == "0"
            )
        ) {
            $table->showpagination = false;
        } else {
            // By default, showpagination is turned on.
            $table->showpagination = true;
        }
    }
    /**
     * Checking Perpage Argument from Shortcode for all children of wunderbyte_table .
     *
     * @param array $args
     *
     * @return int $perapage
     *
     */
    public static function check_perpage($args) {
        if (
            !isset($args['perpage'])
            || !is_int((int)$args['perpage'])
            || !$perpage = ($args['perpage'])
        ) {
            return $perpage = 100;
        }
        return $perpage = (int)$args['perpage'];
    }

    /**
     * Modify there wherearray via arguments.
     *
     * @param array $args reference to args
     * @param array $wherearray reference to wherearray
     * @param array $tempparamsarray
     * @param array $columnfilters
     * @return string
     */
    public static function set_customfield_wherearray(
        array &$args,
        array &$wherearray,
        array &$tempparamsarray = [],
        array $columnfilters = []
    ) {
        $customfields = booking_handler::get_customfields();
        $filterfields = array_merge($customfields, $columnfilters);
        $newparamname = static function (string $prefix) use (&$tempparamsarray): string {
            return self::reserve_param_key($tempparamsarray, $prefix);
        };

        // Set given customfields (shortnames) as arguments.
        $additionalconditions = [];
        if (!empty($filterfields) && !empty($args)) {
            foreach ($args as $key => $value) {
                foreach ($filterfields as $customfield) {
                    $shortname = (string)($customfield->shortname ?? '');
                    if ($shortname === '') {
                        continue;
                    }
                    // Only allow safe identifier characters for dynamic SQL field names.
                    if (clean_param($shortname, PARAM_ALPHANUMEXT) !== $shortname) {
                        continue;
                    }

                    // The notkey is for exclusion rather than inclusion.
                    $notkey = $shortname . '-not' == $key;
                    if (
                        $shortname == $key
                        || $notkey // Also povide for excluding a value via -not.
                        || 'columnfilter_' . $shortname == $key
                    ) {
                        $configdata = json_decode($customfield->configdata ?? '[]');

                        if (
                            !empty($configdata->multiselect)
                            || (isset($customfield->type) && $customfield->type == 'multiselect')
                        ) {
                            $values = explode(',', (string)$value);
                            $multiselectconditions = [];

                            foreach ($values as $vkey => $vvalue) {
                                $vvalue = trim($vvalue);
                                if ($vvalue === '') {
                                    continue;
                                }

                                $operator = $notkey ? 'AND' : 'OR';
                                $like = $notkey ? 'NOT LIKE' : 'LIKE';
                                $equals = $notkey ? '<>' : '=';

                                $eqparam = $newparamname('cfms_eq_');
                                $startparam = $newparamname('cfms_start_');
                                $endparam = $newparamname('cfms_end_');
                                $midparam = $newparamname('cfms_mid_');

                                $tempparamsarray[$eqparam] = $vvalue;
                                $tempparamsarray[$startparam] = $vvalue . ',%';
                                $tempparamsarray[$endparam] = '%,' . $vvalue;
                                $tempparamsarray[$midparam] = '%,' . $vvalue . ',%';

                                $multiselectconditions[] = "(
                                    $shortname $equals :$eqparam
                                    $operator $shortname $like :$startparam
                                    $operator $shortname $like :$endparam
                                    $operator $shortname $like :$midparam
                                )";
                            }

                            if (!empty($multiselectconditions)) {
                                $joinoperator = $notkey ? ' AND ' : ' OR ';
                                $additionalconditions[] = '( ' . implode($joinoperator, $multiselectconditions) . ' )';
                            }
                        } else if ($notkey == true) {
                            $argument = strip_tags((string)$value);
                            $argument = trim($argument);
                            $paramname = $newparamname('cfnot_');
                            $tempparamsarray[$paramname] = $argument;
                            $additionalconditions[] = " ($shortname <> :$paramname) ";
                        } else {
                            $argument = strip_tags((string)$value);
                            $argument = trim($argument);
                            if (
                                !empty($args['cfinclude'])
                            ) {
                                $paramname = $newparamname('cfinc_');
                                $tempparamsarray[$paramname] = $argument;
                                $additionalconditions[] = " ($shortname = :$paramname) ";
                            } else {
                                $wherearray[$shortname] = $argument;
                            }
                        }
                        break;
                    }
                }
            }
        }
        $additionalwhere = '';
        if (!empty($additionalconditions)) {
            $additionalwhere = ' ( ' . implode(' AND ', $additionalconditions) . ' ) ';
        }

        return $additionalwhere;
    }

    /**
     * Create Outerwherearray to contain all CMID's.
     *
     * @param array $args
     * @param array $wherearray
     * @param array $params
     * @param array $cmidsfromcourse
     *
     * @return string
     *
     */
    public static function set_cmid_wherearray(
        array &$args,
        array &$wherearray,
        array &$params = [],
        array $cmidsfromcourse = []
    ) {
        global $DB;
        if (empty($args['cmid']) && !empty($args['id'])) {
            $args['cmid'] = $args['id'];
        }

        if (!empty($args['cmid']) && !empty($cmidsfromcourse)) {
            $cmids = explode(',', $args['cmid'] ?? '');
            $cmidsfromcourse = array_merge($cmids, array_values($cmidsfromcourse));
            $args['cmid'] = implode(',', $cmidsfromcourse);
        } else if (!empty($cmidsfromcourse)) {
            $args['cmid'] = implode(',', $cmidsfromcourse);
        }

        $additionalwhere = "";
        if (!empty($args['cmid'])) {
            $bookings = [];
            $cmids = array_map('intval', explode(',', $args['cmid']));
            foreach ($cmids as $cmid) {
                $booking = singleton_service::get_instance_of_booking_settings_by_cmid((int)$cmid);
                if (isset($booking->id)) {
                    $bookings[] = $booking->id;
                }
            }
            $prefix = self::reserve_param_prefix($params ?? [], 'cmid_');
            [$inorequal, $tempparams] = $DB->get_in_or_equal($bookings, SQL_PARAMS_NAMED, $prefix);
            $additionalwhere = " (bookingid $inorequal) ";
            $params = array_merge($params ?? [], $tempparams);
        }
        if (empty($additionalwhere)) {
            $additionalwhere = " ( bookingid > 0 ) ";
        }
        return $additionalwhere;
    }

    /**
     * Helper function to remove quotation marks from args.
     *
     * @param array $args reference to arguments array
     *
     * @return void
     */
    public static function fix_args(array &$args): void {
        foreach ($args as $key => &$value) {
            // Get rid of quotation marks.
            $value = str_replace('"', '', $value);
            $value = str_replace("'", "", $value);
        }
        unset($value); // Important: Break the reference after the loop!
    }

    /**
     * Helperfunction to get the Viewparam.
     *
     * @param array $args
     *
     * @return int $viewparam if no viewparam is found, the default is MOD_BOOKING_VIEW_PARAM_LIST
     *
     */
    public static function get_viewparam($args) {
        // Default is list.
        $viewparam = MOD_BOOKING_VIEW_PARAM_LIST;
        if (!isset($args['type'])) {
            return $viewparam;
        }
        switch ($args['type']) {
            case 'cards':
                $viewparam = MOD_BOOKING_VIEW_PARAM_CARDS;
                break;
            case 'imageleft':
                $viewparam = MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT;
                break;
            case 'imageright':
                $viewparam = MOD_BOOKING_VIEW_PARAM_LIST_IMG_RIGHT;
                break;
            case 'imagelefthalf':
                $viewparam = MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT_HALF;
                break;
            case 'list':
                break;
        }
        return $viewparam;
    }

    /**
     * Returns the rows per page from the shortcode args, 100 if not set or invalid.
     *
     * @param array $args
     *
     * @return int
     *
     */
    private static function get_perpage_from_args(array $args): int {
        $perpage = (int)($args['perpage'] ?? 0);
        return $perpage > 0 ? $perpage : 100;
    }

    /**
     * List to approve shortcode.
     *
     * @param mixed $shortcode
     * @param mixed $args
     * @param mixed $content
     * @param mixed $env
     * @param mixed $next
     *
     * @return string
     *
     */
    public static function listtoapprove($shortcode, $args, $content, $env, $next) {

        global $PAGE;

        $requiredargs = [];

        // Get rid of quotation marks.
        self::fix_args($args);

        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if (
            isset($error['error'])
            && $error['error'] === 1
        ) {
            return $error['message'];
        }
        if (!empty($args['reduced'])) {
            $scope = 'optionstoconfirmreduced';
        } else {
            $scope = 'optionstoconfirm';
        }
        if (!empty($args['cfinclude'])) {
            $customfields = explode(',', $args['cfinclude']);
        } else {
            $customfields = [];
        }
        $perpage = self::get_perpage_from_args($args);
        $data = new booked_users(
            $scope,
            0,
            false, // Booked users.
            false, // Users on waiting list.
            false, // Reserved answers (e.g. in shopping cart).
            false, // Users on notify list.
            false, // Deleted users.
            false, // Booking history.
            true, // Options to confirm.
            false,
            0,
            true,
            $customfields,
            false, // Sent messages.
            $perpage,
            true // Lazy load the table so the page can be sent before the query runs.
        );

        // Without values in the config setting deputyselect makes no sense.
        if (
            isset($args['deputyselect'])
            && !empty($args['deputyselect'])
            && !empty(get_config('bookingextension_confirmation_supervisor', 'deputy'))
        ) {
            /** @var \context $syscontext */
            $syscontext = context_system::instance();
            if (has_capability('mod/booking:assigndeputies', $syscontext)) {
                $data->deputyselect = 1;
            }
            $data->deputydisplay = dynamicdeputyselect::get_display_deputies_data();
        }
        if (!empty($args['reduced'])) {
            $data->reduced = 1;
        }
        /** @var renderer $renderer */
        $renderer = $PAGE->get_renderer('mod_booking');

        return $error['warning'] . $renderer->render_booked_users($data);
    }

    /**
     * By default, we do not show booking options that lie in the past.
     * Shortcode arg values get transmitted as string, so also check for "false" and "0".
     * And apply setting for selflearningcourse.
     *
     * @param mixed $args
     * @param mixed $where
     *
     * @return void
     *
     */
    public static function applyallarg($args, &$where) {
        $startoftoday = strtotime('today'); // Will be 00:00:00 of the current day.
        $selflearncoursesetting = get_config('booking', 'selflearningcoursedisplayinshortcode');
        if (empty($args['all']) || $args['all'] == "false" || $args['all'] == "0") {
            switch ($selflearncoursesetting) {
                case "0":
                    $where .= " AND (courseendtime > $startoftoday AND courseendtime <> coursestarttime) ";
                    break;
                case false:
                case "1":
                    $where .= " AND courseendtime > $startoftoday ";
                    break;
                case "2":
                    $where .= " AND (courseendtime > $startoftoday OR courseendtime = coursestarttime)";
                    break;
            }
        } else if (isset($args['all']) && $args['all'] == 'past') {
            switch ($selflearncoursesetting) {
                case "0":
                    $where .= " AND (courseendtime < $startoftoday AND courseendtime <> coursestarttime) ";
                    break;
                case false:
                case "1":
                    $where .= " AND courseendtime < $startoftoday ";
                    break;
                case "2":
                    $where .= " AND (courseendtime < $startoftoday OR courseendtime = coursestarttime)";
                    break;
            }
        }
        return;
    }

    /**
     * Shortcode: Supervisor's team.
     * Table of the answers with status booked, reserver & on waiting list.
     *
     * @param mixed $shortcode
     * @param mixed $args
     * @param mixed $content
     * @param mixed $env
     * @param mixed $next
     *
     * @return string
     *
     */
    public static function supervisorteam($shortcode, $args, $content, $env, $next) {
        global $PAGE;

        // Get rid of quotation marks.
        self::fix_args($args);

        $requiredargs = [];
        $error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
        if (
            isset($error['error'])
            && $error['error'] === 1
        ) {
            return $error['message'];
        }
        if (!empty($args['reduced'])) {
            $scope = 'supervisorteamreduced';
        } else {
            $scope = 'supervisorteam';
        }
        if (!empty($args['cfinclude'])) {
            $customfields = explode(',', $args['cfinclude']);
        } else {
            $customfields = [];
        }
        // Booking options can be excluded by the value of a customfield, via shortname-not=value.
        $customfieldexclude = [];
        foreach ($args as $key => $value) {
            if (!is_string($key) || !str_ends_with($key, '-not')) {
                continue;
            }
            $shortname = substr($key, 0, -4);
            if ($shortname === '' || empty(booking_handler::get_customfields([$shortname]))) {
                continue;
            }
            $customfieldexclude[$shortname] = trim(strip_tags((string)$value));
        }
        $perpage = self::get_perpage_from_args($args);
        $data = new booked_users(
            $scope,
            0,
            true, // Booked users.
            true, // Users on waiting list.
            true, // Reserved answers (e.g. in shopping cart).
            false, // Users on notify list.
            false, // Deleted users.
            false, // Booking history.
            false, // Options to confirm.
            false,
            0,
            false,
            $customfields,
            false, // Sent messages.
            $perpage,
            true, // Lazy load the tables so the page can be sent before the queries run.
            !empty($args['futureonly']), // Only booking options which have not ended yet.
            $customfieldexclude // Booking options with these customfield values are not shown.
        );

        /** @var renderer $renderer */
        $renderer = $PAGE->get_renderer('mod_booking');

        return $error['warning'] . $renderer->render_booked_users($data);
    }
}
