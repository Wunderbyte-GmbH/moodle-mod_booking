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
 * Handling the booking process.
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use cache;
use context_module;
use context_system;
use mod_booking\bo_availability\bo_info;
use mod_booking\bo_availability\bo_subinfo;
use mod_booking\bo_availability\conditions\cancelmyself;
use mod_booking\enrollink;
use mod_booking\local\credits\user_credits;
use mod_booking\local\modechecker;
use mod_booking\output\bookingoption_description;
use mod_booking\output\bookit_button;
use mod_booking\output\prepagemodal;
use mod_booking\output\prepageinlinestart;
use mod_booking\output\renderer;
use mod_booking\subbookings\subbookings_info;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Class for handling the booking process.
 *
 * In the most simple case, this class provides a button for a user to book a booking option.
 * But this class handles the process, together with bo_conditions, prices and further functionalities...
 * ... as an integrative process.
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class booking_bookit {
    /** @var booking_option_settings $settings */
    public $settings = null;

    /**
     * Renders the book it button for a given user and returns the rendered html as string.
     * This also includes a top and a bottom section which can be rendered seperately.
     *
     * @param booking_option_settings $settings
     * @param int $userid
     * @param string $inlinestartpage optional condition shortname to render inline (e.g. 'slotbooking')
     * @param int|null $viewparam the view currently being rendered (MOD_BOOKING_VIEW_PARAM_*), null if unknown
     * @param array $additionaloptionids additional option ids to be passed to the button (e.g. for elective booking)
     * @param bool $hidesidebar if true, the sidebar is hidden
     * @param string $calendarstyle 'compact' shows the compact calendar in the slot booking
     * @return string
     */
    public static function render_bookit_button(
        booking_option_settings $settings,
        int $userid = 0,
        string $inlinestartpage = '',
        ?int $viewparam = null,
        array $additionaloptionids = [],
        bool $hidesidebar = false,
        string $calendarstyle = ''
    ) {

        global $PAGE;

        /** @var renderer $output */
        $output = $PAGE->get_renderer('mod_booking');
        [$templates, $datas] = self::render_bookit_template_data(
            $settings,
            $userid,
            true,
            $inlinestartpage,
            $viewparam,
            $additionaloptionids,
            $hidesidebar,
            $calendarstyle
        );

        $html = '';

        foreach ($templates as $template) {
            $data = array_shift($datas);
            if ($template == 'mod_booking/bookingpage/prepagemodal') {
                $html .= $output->render_prepagemodal($data);
            } else if ($template == 'mod_booking/bookingpage/prepageinline') {
                $html .= $output->render_prepageinline($data);
            } else if ($template == 'mod_booking/bookingpage/prepageinlinestart') {
                $html .= $output->render_prepageinlinestart($data);
            } else {
                $html .= $output->render_bookit_button($data, $template);
            }
        }

        return $html;
    }

    /**
     * This is used to get template name & data as an array to render bookit-button (component).
     *
     * @param booking_option_settings $settings
     * @param int $userid
     * @param bool $renderprepagemodal
     * @param string $inlinestartpage optional condition shortname to render inline (e.g. 'slotbooking')
     * @param int|null $viewparam the view currently being rendered (MOD_BOOKING_VIEW_PARAM_*), null if unknown
     * @param array $additionaloptionids additional option ids to be passed to the button (e.g. for elective booking)
     * @param bool $hidesidebar if true, the sidebar is hidden
     * @param string $calendarstyle 'compact' shows the compact calendar in the slot booking
     * @return array
     */
    public static function render_bookit_template_data(
        booking_option_settings $settings,
        int $userid = 0,
        bool $renderprepagemodal = true,
        string $inlinestartpage = '',
        ?int $viewparam = null,
        array $additionaloptionids = [],
        bool $hidesidebar = false,
        string $calendarstyle = ''
    ) {
        global $PAGE;

        // Get blocking conditions, including prepages$prepages etc.
        $results = bo_info::get_condition_results($settings->id, $userid);
        // Decide, wether to show the direct booking button or a modal.

        $datas = [];
        $showinmodalbutton = true;
        $extrabuttoncondition = '';
        $justmyalert = null;
        foreach ($results as $result) {
            switch ($result['button']) {
                case MOD_BOOKING_BO_BUTTON_MYBUTTON:
                    $buttoncondition = $result['classname'];
                    break;
                case MOD_BOOKING_BO_BUTTON_MYALERT:
                    // Here we could use a more sophisticated way of rights management.
                    // Right now, the logic is just linked to one right.
                    $context = context_module::instance(($settings->cmid));
                    if (has_capability('mod/booking:bookforothers', $context)) {
                        // We still render the alert, but just in supplement to the other button.
                        $extrabuttoncondition = $result['classname'];
                    } else {
                        $buttoncondition = $result['classname'];
                        $renderprepagemodal = false;
                    }
                    break;
                case MOD_BOOKING_BO_BUTTON_NOBUTTON:
                    // The no button marker can override all the other conditions.
                    // It is only relevant for the modal, not the rest.
                    $showinmodalbutton = false;
                    break;
                case MOD_BOOKING_BO_BUTTON_JUSTMYALERT:
                    // The JUST MY ALERT prevents other buttons to be displayed.
                    if ($justmyalert === null) {
                        $justmyalert = true;
                        $renderprepagemodal = false;
                    } else if ($justmyalert === false) {
                        // If we already have an other alert, we just override it with the new one.
                        $renderprepagemodal = false;
                    }
                    $buttoncondition = $result['classname'];
                    break;
                case MOD_BOOKING_BO_BUTTON_CANCEL:
                    // Slot-booking options suppress this generic cancel button only in the
                    // persistent-calendar context (inlinestartpage='slotbooking') - there,
                    // cancelling happens via the link inside the user's booked slot instead (per
                    // Georg, 2026-08-25, see slot_persistent_calendar_test.php). Everywhere else
                    // (e.g. the plain option list row, which never shows a calendar) a slot option
                    // must surface "Undo my booking" exactly like any other option - the guard used
                    // to suppress it unconditionally for every slot option in every context, which
                    // meant it could never appear anywhere for a slot option, including the list
                    // view (booking_slotbooking_fixed.feature scenario "cancelling a booked slot
                    // frees it up for booking again").
                    if (
                        modechecker::use_special_details_page_treatment()
                        && (empty($settings->slotconfig) || strcasecmp($inlinestartpage, 'slotbooking') !== 0)
                    ) {
                        // When we show the cancel button, we can't have "just my alert", it would suppress this.
                        $justmyalert = false;
                        $extrabuttoncondition = $result['classname'];
                    }
                    break;
            }
        }

        $prepages = bo_info::return_sorted_conditions($results);

        $context = context_module::instance($settings->cmid);
        if (has_capability('mod/booking:bookforothers', $context)) {
            $full = true;
        } else {
            $full = false;
        }

        // Do we really want to render a modal?
        $showprepagemodal = (!$justmyalert && (count($prepages) > 0) && $renderprepagemodal);

        // Inline-start rendering.
        // When $inlinestartpage is set and there is a matching condition in the prepage list,
        // render that condition server-side and display it inline.  Remaining pages open via
        // the normal modal/inline collapse when the user clicks "Continue".
        if ($showprepagemodal && !empty($inlinestartpage)) {
            $skipconditionclass = null;
            foreach ($prepages as $page) {
                $classparts = explode('\\', $page['classname']);
                $conditionshortname = array_pop($classparts);
                if (strcasecmp($conditionshortname, $inlinestartpage) === 0) {
                    $skipconditionclass = $page['classname'];
                    break;
                }
            }

            if ($skipconditionclass !== null && class_exists($skipconditionclass)) {
                // Instantiate the condition and render its page data.
                if (method_exists($skipconditionclass, 'instance')) {
                    $skipcondition = $skipconditionclass::instance();
                } else {
                    $skipcondition = new $skipconditionclass();
                }
                // The slotbooking condition is usually still "blocking" (no selection made yet) on
                // a user's first visit, so it gets picked up here rather than by the persistent-
                // calendar branch further down - thread the multi-option sidebar params through
                // here too, or a merged calendar would silently fall back to single-option
                // rendering for every not-yet-booked user.
                if (strcasecmp($inlinestartpage, 'slotbooking') === 0) {
                    $conditionrenderdata = $skipcondition->render_page(
                        $settings->id,
                        $userid,
                        $additionaloptionids,
                        $hidesidebar,
                        $calendarstyle
                    );
                } else {
                    $conditionrenderdata = $skipcondition->render_page($settings->id, $userid);
                }

                // Render the condition HTML via the Moodle template engine (server-side).
                /** @var renderer $output */
                $output = $PAGE->get_renderer('mod_booking');
                $conditiontmpldata = $conditionrenderdata['data'][0]['data'] ?? [];
                $conditionhtml = $output->render_from_template($conditionrenderdata['template'], $conditiontmpldata);

                // Remaining pages = all prepage pages minus the one shown inline.
                $remainingpages = count($prepages) - 1;

                // Determine inline vs modal for the remaining pages container.
                $turnoffmodals = self::use_inline_prepages($settings, $viewparam);

                $data = new prepageinlinestart(
                    $settings->id,
                    $userid,
                    $conditionhtml,
                    $inlinestartpage,
                    $remainingpages,
                    $turnoffmodals
                );

                $datas[] = $data;
                $templates[] = 'mod_booking/bookingpage/prepageinlinestart';

                // Surface the "Cancel purchase" button (if applicable) alongside the inline
                // calendar. Without this, this early return skips it entirely: the standard
                // prepagemodal cancel-button merge (see the $showprepagemodal branch below) is
                // never reached from here, since this branch returns before it.
                if (!$justmyalert && !empty($extrabuttoncondition)) {
                    if (method_exists($extrabuttoncondition, 'instance')) {
                        $cancelcondition = $extrabuttoncondition::instance();
                    } else {
                        $cancelcondition = new $extrabuttoncondition();
                    }
                    [$canceltemplate, $canceldata] = $cancelcondition->render_button(
                        $settings,
                        $userid,
                        $full,
                        false,
                        true
                    );
                    $datas[] = new bookit_button($canceldata);
                    $templates[] = $canceltemplate;
                }

                return [$templates, $datas];
            }
        }
        // End inline-start rendering.

        // Persistent slot calendar: slot booking is designed to stay visible/stable throughout
        // the whole flow (see bo_availability\conditions\slotbooking::is_available()), including
        // after the option is booked - unlike a normal prepage, which stops being offered once it
        // is no longer blocking. The inline-start block above already covers the still-bookable
        // case (and returns early); this covers everything after that, so users keep an overview
        // of the calendar (with their own booked slots) instead of just a bare Book/Cancel button.
        //
        // Kept out of $templates/$datas until the very end (see the two `return` statements
        // below): the else-branch below reads $datas to detect and merge an "extra button"
        // condition, and seeding it here would make that logic pick up this calendar entry
        // instead of the intended button entry.
        $persistentcalendartemplate = null;
        $persistentcalendardata = null;
        if (
            !empty($inlinestartpage)
            && strcasecmp($inlinestartpage, 'slotbooking') === 0
            && !empty($settings->slotconfig)
        ) {
            $slotbookingcondition = new \mod_booking\bo_availability\conditions\slotbooking();
            $conditionrenderdata = $slotbookingcondition->render_page(
                $settings->id,
                $userid,
                $additionaloptionids,
                $hidesidebar,
                $calendarstyle
            );

            /** @var renderer $output */
            $output = $PAGE->get_renderer('mod_booking');
            $conditiontmpldata = $conditionrenderdata['data'][0]['data'] ?? [];
            $conditionhtml = $output->render_from_template($conditionrenderdata['template'], $conditiontmpldata);

            // No remaining pages to collapse into a "Continue" button - just the calendar.
            $persistentcalendardata = new prepageinlinestart($settings->id, $userid, $conditionhtml, $inlinestartpage, 0);
            $persistentcalendartemplate = 'mod_booking/bookingpage/prepageinlinestart';
        }
        // End persistent slot calendar.

        // Big decision: can we render the button right away, or do we need to introduce a modal.
        if ($showprepagemodal) {
            // We render the button only from the highest relevant blocking condition.

            $data = new prepagemodal(
                $settings, // We pass on the optionid.
                count($prepages), // The total number of pre booking pages.
                $buttoncondition, // This is the button we need to render twice.
                !$justmyalert ? $extrabuttoncondition : '', // There might be a second button to render.
                $userid, // The userid for which all this will be rendered.
                json_encode(array_keys($results)), // Keep button condition metadata parity with non-modal rendering.
            );

            $datas[] = $data;

            if (self::use_inline_prepages($settings, $viewparam)) {
                $templates[] = 'mod_booking/bookingpage/prepageinline';
            } else {
                $templates[] = 'mod_booking/bookingpage/prepagemodal';
            }

            if ($persistentcalendartemplate !== null) {
                array_unshift($templates, $persistentcalendartemplate);
                array_unshift($datas, $persistentcalendardata);
            }

            return [$templates, $datas];
        } else {
            // The extra button condition is used to show Alert & Button, if this is allowed for a user.
            if (!$justmyalert && !empty($extrabuttoncondition)) {
                if (method_exists($extrabuttoncondition, 'instance')) {
                    $condition = $extrabuttoncondition::instance();
                } else {
                    $condition = new $extrabuttoncondition();
                }

                [$template, $data] = $condition->render_button($settings, $userid, $full, false, true);

                // This supports multiple templates as well.
                $datas[] = new bookit_button($data);

                $templates[] = $template;
            }

            if (method_exists($buttoncondition, 'instance')) {
                $condition = $buttoncondition::instance();
            } else {
                $condition = new $buttoncondition();
            }

            [$template, $data] = $condition->render_button($settings, $userid, $full, false, true);
            $data['results'] = json_encode(array_keys($results));

            // If there is an extra button condition, we don't use two templates but one.
            // We just move the extra condition to a different area.
            if (!empty($extrabuttoncondition && !empty($datas) && isset($data['main']))) {
                $extrabutton = reset($datas);
                $extrabutton->data['top'] = $extrabutton->data["main"];
                $extrabutton->data['main'] = $data['main'];
                // Make sure that JS is turned on.
                $extrabutton->data['nojs'] = false;
                $extrabutton->data['overrideids'] = $data['overrideids'] ?? '';
                $extrabutton->data['results'] = $data['results'] ?? '';
                $datas = [$extrabutton];
                $templates = [$template];
            } else {
                $data['fullwidth'] = true;
                $datas[] = new bookit_button($data);
                $templates[] = $template;
            }

            if ($persistentcalendartemplate !== null) {
                array_unshift($templates, $persistentcalendartemplate);
                array_unshift($datas, $persistentcalendardata);
            }

            return [$templates, $datas];
        }
    }

    /**
     * Decides if the pre booking pages are shown inline instead of in a modal.
     *
     * This is controlled by the site setting booking/turnoffmodals. Inline pre booking pages are
     * currently only supported by the list views, so the cards view keeps using modals.
     *
     * IMPORTANT: The decision has to be made for the view which is ACTUALLY rendered right now.
     * The same booking instance can be rendered as a list by a shortcode (e.g. [courselist] or
     * shortcodes of external plugins) even if the instance itself is configured to use the cards
     * view - and the other way round. Callers which know the rendered view therefore pass it in
     * via $viewparam. Only when the rendered view is unknown (e.g. the bookit webservice which
     * re-renders the button, or the booking option detail page) we fall back to the configuration
     * of the booking instance.
     *
     * @param booking_option_settings $settings
     * @param int|null $viewparam the view currently being rendered (MOD_BOOKING_VIEW_PARAM_*), null if unknown
     * @return bool true if the pre booking pages have to be rendered inline
     */
    public static function use_inline_prepages(booking_option_settings $settings, ?int $viewparam = null): bool {

        if (empty(get_config('booking', 'turnoffmodals'))) {
            return false;
        }

        if ($viewparam === null) {
            return self::instance_supports_inline_prepages($settings);
        }

        // Todo: Implement inline pre booking pages for the cards view.
        return $viewparam !== MOD_BOOKING_VIEW_PARAM_CARDS;
    }

    /**
     * Fallback for use_inline_prepages when the currently rendered view is not known.
     *
     * We look at the booking instance itself: if it is configured to show the cards view - or if
     * the template switcher offers the cards view - we cannot be sure that we are not in a cards
     * view right now, so we stay with modals.
     *
     * @param booking_option_settings $settings
     * @return bool
     */
    private static function instance_supports_inline_prepages(booking_option_settings $settings): bool {

        $viewparam = booking::get_value_of_json_by_key($settings->bookingid, 'viewparam');

        if (is_numeric($viewparam) && (int)$viewparam === MOD_BOOKING_VIEW_PARAM_CARDS) {
            return false;
        }

        $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($settings->cmid);

        if (
            !empty($bookingsettings->switchtemplates)
            && in_array(MOD_BOOKING_VIEW_PARAM_CARDS, (array)$bookingsettings->switchtemplatesselection)
        ) {
            return false;
        }

        return true;
    }

    /**
     * Handles booking via the webservice. Checks access and right area to execute functions.
     *
     * @param string $area
     * @param int $itemid
     * @param int $userid
     * @param string $data
     * @return array
     */
    public static function bookit(string $area, int $itemid, int $userid = 0, string $data = ''): array {

        global $USER;

        $requestoverrides = bookit_request_overrides::from_data($data);

        // Make sure the user has the right to book in principle.
        if ($area === 'option') {
            $settings = singleton_service::get_instance_of_booking_option_settings($itemid);
            $context = context_module::instance($settings->cmid);
        } else {
            $context = context_system::instance();
        }

        if (!empty($userid) && $userid != $USER->id) {
            // A subbooking belongs to a booking option: the same check as for the option itself
            // (e.g. a cashier with the capability in the course of the option).
            $subbooking = strpos($area, 'subbooking') === 0
                ? subbookings_info::get_subbooking_by_area_and_id($area, $itemid) : null;
            if ($area === 'option') {
                [$allowedtobook, ] = \mod_booking\local\bookingworkflow\bookforothers::check_booking_capability(
                    $itemid,
                    $USER->id,
                    $userid
                );
            } else if (!empty($subbooking->optionid)) {
                [$allowedtobook, ] = \mod_booking\local\bookingworkflow\bookforothers::check_booking_capability(
                    (int)$subbooking->optionid,
                    $USER->id,
                    $userid
                );
            } else {
                $allowedtobook = has_capability('mod/booking:bookforothers', $context);
            }

            if (!$allowedtobook) {
                throw new moodle_exception('norighttoaccess', 'mod_booking');
            }
        } else if (empty($userid)) {
            $userid = $USER->id;
        }

        if ($area === 'option') {
            $settings = singleton_service::get_instance_of_booking_option_settings($itemid);
            $boinfo = new bo_info($settings);
            $ignoredconditionids = $requestoverrides->consume_option_ignored_condition_ids($settings);

            // There are two cases where we can actually book.
            // We call thefunction with hadblock set to true.
            // This means that we only get those blocks that actually should prevent booking.
            [$id, $isavailable, $description] = $boinfo->is_available(
                $itemid,
                $userid,
                true,
                false,
                $ignoredconditionids
            );

            // If isavailable is true, there is actually no blocking condition at all.
            // This might never be the case, as we use this to introduce prepages and buttons (add to cart or bookit).
            // Therefore, we have to override it to make this functionality useful.
            // If the id is 1, this means that only the bookit button is blocking, this means we are allowed to book.

            /* TODO: Refactor this.
             First, we need a switch.
             Second the reaction code should be included in the condition classes themselves, to improve maintainability. */
            $confirmationarmed = false;
            if ($id < MOD_BOOKING_BO_COND_BOOKITBUTTON) {
                $isavailable = true;
            } else if ($id === MOD_BOOKING_BO_COND_BOOKITBUTTON) {
                $cache = cache::make('mod_booking', 'confirmbooking');
                $cachekey = $userid . "_" . $settings->id . "_bookit";
                $now = time();
                $cache->set($userid, [$cachekey => $now]);

                // The click DID change something - it armed the two-step confirmation, so the
                // button has to be re-rendered (Wunderbyte-GmbH/Wunderbyte-GmbH#2306).
                $confirmationarmed = true;
                $isavailable = false;
            } else if ($id === MOD_BOOKING_BO_COND_BOOKWITHCREDITS) {
                $cache = cache::make('mod_booking', 'confirmbooking');
                $cachekey = $userid . "_" . $settings->id . "_bookwithcredits";
                $now = time();
                $cache->set($userid, [$cachekey => $now]);

                // The click DID change something - it armed the two-step confirmation, so the
                // button has to be re-rendered (Wunderbyte-GmbH/Wunderbyte-GmbH#2306).
                $confirmationarmed = true;
                $isavailable = false;
            } else if ($id === MOD_BOOKING_BO_COND_BOOKWITHSUBSCRIPTION) {
                $cache = cache::make('mod_booking', 'confirmbooking');
                $cachekey = $userid . "_" . $settings->id . "_bookwithsubscription";
                $now = time();
                $cache->set($userid, [$cachekey => $now]);

                // The click DID change something - it armed the two-step confirmation, so the
                // button has to be re-rendered (Wunderbyte-GmbH/Wunderbyte-GmbH#2306).
                $confirmationarmed = true;
                $isavailable = false;
            } else if ($id === MOD_BOOKING_BO_COND_CONFIRMBOOKIT) {
                // Make sure cache is not blocking anymore.
                $cache = cache::make('mod_booking', 'confirmbooking');
                $cachekey = $userid . "_" . $settings->id . '_bookit';
                $cache->delete($userid);

                // This means we can actuall book.
                $isavailable = true;
            } else if ($id === MOD_BOOKING_BO_COND_CONFIRMBOOKWITHCREDITS) {
                // Make sure the first click (cache) is not blocking anymore.
                user_credits::clear_confirm_marker($userid, (int)$settings->id);

                if (user_credits::get_profilefield() === '') {
                    throw new moodle_exception('nocreditsfielddefined', 'mod_booking');
                }

                // A slot booking option costs the credits per selected slot.
                if (user_credits::get_user_credits($userid) < user_credits::get_required_credits($settings, $userid)) {
                    throw user_credits::not_enough_credits_exception($settings, $userid);
                }

                // The credits are taken only when the booking is saved (see user_credits::charge_answer()),
                // so a booking that fails on the way (e.g. the slot was taken meanwhile) costs nothing.
                user_credits::confirm_payment($userid, $settings);

                // This means we can actually book.
                $isavailable = true;
            } else if ($id === MOD_BOOKING_BO_COND_ASKFORCONFIRMATION) {
                $cache = cache::make('mod_booking', 'confirmbooking');
                $cachekey = $userid . "_" . $settings->id . "_confirmation";
                $now = time();
                $cache->set($userid, [$cachekey => $now]);

                // The click DID change something - it armed the two-step confirmation, so the
                // button has to be re-rendered (Wunderbyte-GmbH/Wunderbyte-GmbH#2306).
                $confirmationarmed = true;
                $isavailable = false;
            } else if ($id === MOD_BOOKING_BO_COND_CONFIRMASKFORCONFIRMATION) {
                // Make sure cache is not blocking anymore.
                $cache = cache::make('mod_booking', 'confirmbooking');
                $cachekey = $userid . "_" . $settings->id . '_confirmation';
                $cache->delete($userid);

                // This means we can actuall book on waitinglist.
                $isavailable = true;
            } else if (
                in_array($id, MOD_BOOKING_BO_COND_BOOKED_STATES, true)
                || $id === MOD_BOOKING_BO_COND_ONWAITINGLIST
                || $id === MOD_BOOKING_BO_COND_CANCELMYSELF
            ) {
                // BOOKED_STATES includes SLOTMOVE: when a booked, self-rebookable user is the top
                // hard-blocker it must still be able to cancel (otherwise the cancel button is dead).
                $cancelmyself = new cancelmyself();
                // Add a layer of security to not cancel just because of unintentional double click.
                // A booking via whose enrollink somebody else is booked cannot be cancelled at all
                // (cancelmyself renders the explanation instead of the cancel button), so it is
                // never marked for cancellation either.
                if (
                    !cancelmyself::apply_coolingoff_period($settings, $userid) &&
                    !$cancelmyself->is_available($settings, $userid) &&
                    !enrollink::cancellation_blocked($userid, $settings->id)
                ) {
                     // If the cancel condition is blocking here, we can actually mark the option for cancelation.
                    $cache = cache::make('mod_booking', 'confirmbooking');
                    $cachekey = $userid . "_" . $settings->id . "_cancel";
                    $now = time();
                    $cache->set($userid, [$cachekey => $now]);

                    // Same as for booking: the click armed the confirmation, so the button has to
                    // be re-rendered to say "click again" (Wunderbyte-GmbH/Wunderbyte-GmbH#2306).
                    $confirmationarmed = true;
                }
            } else if ($id === MOD_BOOKING_BO_COND_CONFIRMCANCEL) {
                // Make sure cache is not blocking anymore.
                $cache = cache::make('mod_booking', 'confirmbooking');
                $cachekey = $userid . "_" . $settings->id . '_cancel';
                $cache->delete($userid);

                // Last line of defence (stale button, direct webservice call): somebody is booked
                // via the enrollink of this booking, so it cannot be cancelled anymore. The
                // re-rendered button shows the explanation.
                if (enrollink::cancellation_blocked($userid, $settings->id)) {
                    return [
                        'status' => 0,
                        'message' => 'cancellationblockedbyenrollink',
                    ];
                }

                // Here we are already one step further and only confirm the cancelation.
                self::answer_booking_option($area, $itemid, MOD_BOOKING_STATUSPARAM_DELETED, $userid);

                return [
                    'status' => 1,
                    'message' => 'cancelled',
                ];
            } else if ($id === MOD_BOOKING_BO_COND_ALREADYRESERVED) {
                // We only react on this if we are in cancelation.
                $booking = singleton_service::get_instance_of_booking_settings_by_cmid($settings->cmid);

                if (!empty($booking->iselective)) {
                    // Here we are already one step further and only confirm the cancelation.
                    self::answer_booking_option($area, $itemid, MOD_BOOKING_STATUSPARAM_NOTBOOKED, $userid);

                    $cmid = (int)$booking->cmid;
                    $cache = cache::make('mod_booking', 'electivebookingorder');
                    if ($cachearray = $cache->get($cmid)) {
                        $list = [];
                        foreach ($cachearray['arrayofoptions'] as $item) {
                            if ($item == $itemid) {
                                continue;
                            }
                            array_push($list, $item);
                        }

                        if (count($list) == 0) {
                            $cachearray = false;
                        } else {
                            $cachearray['arrayofoptions'] = $list;
                            $cachearray['expirationtime'] = strtotime('+ 3 days', time());
                        }

                        $cache->set($cmid, $cachearray);
                    }

                    return [
                        'status' => 1,
                        'message' => 'notbooked',
                    ];
                }
            } else if ($id === MOD_BOOKING_BO_COND_ELECTIVEBOOKITBUTTON) {
                // Here we are already one step further and only confirm the cancelation.
                self::answer_booking_option($area, $itemid, MOD_BOOKING_STATUSPARAM_RESERVED, $userid);

                // For the elective, we need to record the booking order.

                $cache = cache::make('mod_booking', 'electivebookingorder');
                $cmid = (int)$settings->cmid;
                if ($cachearray = $cache->get($cmid)) {
                    $list = $cachearray['arrayofoptions'];
                    array_push($list, $itemid);
                } else {
                    $list = [$itemid];
                }

                $cachearray = [
                    'expirationtime' => strtotime('+ 3 days', time()),
                    'arrayofoptions' => $list,
                ];

                $cache->set($cmid, $cachearray);

                return [
                    'status' => 1,
                    'message' => 'reserved',
                ];
            }

            if (!$isavailable) {
                // Two situations share this branch and the client has to tell them apart: nothing
                // changed at all (the button must stay as it is, see #2277), or the two-step
                // confirmation was just armed (the button must switch to "click again").
                return [
                    'status' => 0,
                    'message' => $confirmationarmed ? 'confirmationarmed' : 'notallowedtobook',
                ];
            }
            try {
                $bookingresult = self::answer_booking_option($area, $itemid, MOD_BOOKING_STATUSPARAM_BOOKED, $userid);
            } finally {
                // A confirmed credit payment is valid for this one booking only.
                user_credits::forget_payment($userid, $itemid);
            }
            return array_merge($bookingresult, ['status' => 1, 'message' => 'booked']);
        } else if (strpos($area, 'subbooking') === 0) {
            if (!self::subbooking_can_be_booked_directly($area, $itemid, $userid)) {
                // Nothing changed, so the client leaves the button as it is.
                return [
                    'status' => 0,
                    'message' => 'notallowedtobook',
                ];
            }
            // As a subbooking can have different slots, we use the area to provide the subbooking id.
            // The syntax is "subbooking-1" for the subbooking id 1.
            return array_merge(
                self::answer_subbooking_option($area, $itemid, MOD_BOOKING_STATUSPARAM_BOOKED, $userid),
                ['status' => 1, 'message' => 'booked']
            );
        } else if ($area === 'elective') {
            $jsonobject = json_decode($data);

            $list = $jsonobject->list ?? null;

            $cache = cache::make('mod_booking', 'electivebookingorder');

            // If there is no list, we just book in the currently saved order.
            $booking = singleton_service::get_instance_of_booking_settings_by_cmid($itemid);

            if (!empty($booking->enforceteacherorder)) {
                $arrayofoptions = elective::return_sorted_array_of_options_from_cache($itemid);
            } else if (!$list) {
                // We use itemid as cmid.
                $cachearray = $cache->get($itemid);
                $arrayofoptions = $cachearray['arrayofoptions'];
            } else {
                $list = json_decode($list);

                $arrayofoptions = $list;
            }

            foreach ($arrayofoptions as $item) {
                // We need to delete the previous entry.
                self::answer_booking_option('option', $item, MOD_BOOKING_STATUSPARAM_NOTBOOKED, $userid);

                // Book it again.
                self::answer_booking_option('option', $item, MOD_BOOKING_STATUSPARAM_BOOKED, $userid);
            }

            $cache->set($itemid, null);

            return [
                'status' => 0,
                'message' => 'novalidarea',
            ];
        } else {
            return [
                'status' => 0,
                'message' => 'novalidarea',
            ];
        }
    }

    /**
     * Helper function to create cartitem for optionid.
     *
     * @param string $area
     * @param int $itemid
     * @param int $status
     * @param int $userid
     * @param bool $openruleexecution
     * @param int $onlybaid restrict a deletion to this one booking answer (0 = every active answer
     *            of this user on the option, the previous behaviour)
     * @return array
     */
    public static function answer_booking_option(
        string $area,
        int $itemid,
        int $status,
        int $userid = 0,
        bool $openruleexecution = false,
        int $onlybaid = 0
    ): array {
        global $PAGE, $USER;

        $bookingoption = booking_option::create_option_from_optionid($itemid);

        $settings = singleton_service::get_instance_of_booking_option_settings($itemid);

        $user = price::return_user_to_buy_for($userid);

        if (!$user) {
            $user = $USER;
        }

        if (empty($userid)) {
            $userid = $user->id;
        }

        // Probably not necessary anymore, as we got the description from below.
        $price = price::get_price('option', $itemid, $user);

        // Now we reserve the place for the user.
        switch ($status) {
            case MOD_BOOKING_STATUSPARAM_BOOKED:
                if (!$bookingoption->user_submit_response($user, 0, 0, 0, MOD_BOOKING_VERIFIED)) {
                    return [];
                }
                break;
            case MOD_BOOKING_STATUSPARAM_RESERVED:
                if (!$bookingoption->user_submit_response($user, 0, 0, 1, MOD_BOOKING_VERIFIED)) {
                    return [];
                }
                break;
            case MOD_BOOKING_STATUSPARAM_NOTBOOKED:
                if (!$bookingoption->user_delete_response($user->id, true)) {
                    return [];
                }
                break;
            case MOD_BOOKING_STATUSPARAM_DELETED:
                if (
                    !$bookingoption->user_delete_response(
                        $user->id,
                        false,
                        false,
                        true,
                        false,
                        $openruleexecution,
                        onlybaid: $onlybaid
                    )
                ) {
                    return [];
                }
                break;
            case MOD_BOOKING_STATUSPARAM_NOTIFYMELIST:
                if (!$bookingoption::toggle_notify_user($user->id, $itemid)) {
                    return [];
                }
                break;
        }

        // We need to register this action as a booking answer, where we only reserve, not actually book.

        $user = singleton_service::get_instance_of_user($userid);
        $booking = singleton_service::get_instance_of_booking_by_optionid($itemid);

        // With shortcodes & webservice we might not have a valid context object.
        booking_context_helper::fix_booking_page_context($PAGE, $booking->cmid);

        /** @var renderer $output */
        $output = $PAGE->get_renderer('mod_booking');
        $data = new bookingoption_description($itemid, null, MOD_BOOKING_DESCRIPTION_CARTITEM, false, null, $user);
        $description = $output->render_bookingoption_description_cartitem($data);

        $optiontitle = $bookingoption->option->text;
        if (!empty($bookingoption->option->titleprefix)) {
            $optiontitle = $bookingoption->option->titleprefix . ' - ' . $optiontitle;
        }

        $canceluntil = booking_option::return_cancel_until_date($itemid);

        $item = [
            'itemid' => $itemid,
            'title' => $optiontitle,
            'price' => $price['price'] ?? 0,
            'currency' => $price['currency'] ?? '',
            'description' => $description,
            'imageurl' => $settings->imageurl ?? '',
            'canceluntil' => $canceluntil,
            'coursestarttime' => $settings->coursestarttime ?? null,
            'courseendtime' => $settings->courseendtime ?? null,
            'costcenter' => $settings->costcenter ?? '',
        ];

        return $item;
    }

    /**
     * Checks if a subbooking may be booked directly (without the shopping cart) by the bookit webservice.
     *
     * This is only the case when the book button is the only condition left, which is also the only case
     * in which the book button is shown. A subbooking with a price has to go through the shopping cart, a
     * subbooking of an option the user has not booked must not be booked and a booked one not again.
     * The add to cart button of a subbooking calls the webservice as well: without this check, a
     * subbooking with a price was booked at once (without paying) next to the reservation in the cart.
     *
     * @param string $area
     * @param int $itemid
     * @param int $userid
     * @return bool
     */
    private static function subbooking_can_be_booked_directly(string $area, int $itemid, int $userid): bool {
        $subbooking = subbookings_info::get_subbooking_by_area_and_id($area, $itemid);
        if (empty($subbooking->optionid)) {
            return false;
        }

        $results = bo_subinfo::get_subcondition_results((int)$subbooking->optionid, (int)$subbooking->id, $userid);

        return array_keys($results) === [MOD_BOOKING_BO_COND_BOOKITBUTTON];
    }

    /**
     * Helper function to create cartitem for subbooking.
     *
     * @param string $area
     * @param int $itemid
     * @param int $status
     * @param int $userid
     * @return array
     */
    public static function answer_subbooking_option(string $area, int $itemid, int $status, int $userid = 0): array {

        $subbooking = subbookings_info::get_subbooking_by_area_and_id($area, $itemid);

        // We reserve this subbooking option for a few minutes, during checkout.
        subbookings_info::save_response($area, $itemid, $status, $userid);

        $settings = singleton_service::get_instance_of_booking_option_settings($subbooking->optionid);

        // Price, description and user of the cart item are those of the user who books (e.g. for a cashier).
        $user = empty($userid) ? null : singleton_service::get_instance_of_user($userid);
        $cartinformation = $settings->return_subbooking_option_information($itemid, $user);

        return $cartinformation;
    }
}
