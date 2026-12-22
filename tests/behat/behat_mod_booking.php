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
 * Defines message providers (types of messages being sent)
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Georg Maißer
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Exception\DriverException;
use mod_booking\booking;
use mod_booking\singleton_service;
use mod_booking\booking_rules\booking_rules;
use mod_booking\booking_rules\rules_info;
use mod_booking\bo_availability\conditions\maxoptionsfromcategory;
use mod_booking\local\wizard\options\skills\diagnose_cancellation_issue_skill;
use Behat\Gherkin\Node\TableNode;
use Moodle\BehatExtension\Exception\SkippedException;

/**
 * To create booking specific behat scearios.
 */
class behat_mod_booking extends behat_base {
    /** @var array Last direct cancellation diagnosis task result. */
    private array $lastdiagnosecancellationresult = [];

    /**
     * Disable the TinyMCE autosave for every booking scenario.
     *
     * The autosave plugin fires AJAX requests (resumeAutosaveSession, autosave) whenever the option or
     * instance form with an editor is opened. Moodle's pending-JS guard waits for them before every step,
     * which is wasted time and, on slow CI runners, a known source of "Javascript code and/or AJAX
     * requests are not ready after 10 seconds" failures. Runs after the core reset of each scenario.
     *
     * @BeforeScenario @mod_booking
     * @return void
     */
    public function disable_tiny_autosave_before_scenario(): void {
        set_config('disabled', 1, 'tiny_autosave');
    }

    /**
     * Set the userdefined slot editor's start time field to an HH:MM value, deterministically.
     *
     * The field is a <select> whose option VALUES are unix timestamps and whose labels are 24h
     * "HH:MM" (the renderer formats them with hour12: false, so they never depend on the site
     * locale). Selecting therefore means finding the option carrying the wanted label and writing
     * its timestamp - setting the visible time as the value would match no option at all.
     * The events are dispatched explicitly because a programmatic value assignment fires none,
     * and the editor only syncs its hidden start field on 'change'.
     *
     * @When /^I set the slot start time field to "(?P<timevalue_string>\d{2}:\d{2})"$/
     * @param string $timevalue HH:MM, 24h
     * @return void
     */
    public function i_set_the_slot_start_time_field_to(string $timevalue): void {
        $js = <<<EOF
            (function() {
                const field = document.querySelector(
                    '[data-region="slot-custom-editor"] select.booking-slot-time-input'
                );
                if (!field) {
                    throw new Error('slot start time field not found');
                }
                const wanted = Array.from(field.options)
                    .find(option => option.textContent.trim() === '{$timevalue}');
                if (!wanted) {
                    const offered = Array.from(field.options).map(option => option.textContent.trim()).join(', ');
                    throw new Error('start time {$timevalue} is not selectable; offered: ' + offered);
                }
                field.value = wanted.value;
                field.dispatchEvent(new Event('input', {bubbles: true}));
                field.dispatchEvent(new Event('change', {bubbles: true}));
            })();
        EOF;
        $this->execute_script($js);
    }

    /**
     * Assert the userdefined slot editor's start time field shows the given HH:MM.
     *
     * Reads the selected option's label rather than the field value: the value is a unix
     * timestamp, so a plain "the field ... matches value" step could only compare against a
     * timestamp that changes with every run.
     *
     * @Then /^the slot start time field should be "(?P<timevalue_string>\d{2}:\d{2})"$/
     * @param string $timevalue HH:MM, 24h
     * @return void
     */
    public function the_slot_start_time_field_should_be(string $timevalue): void {
        $js = <<<EOF
            (function() {
                const field = document.querySelector(
                    '[data-region="slot-custom-editor"] select.booking-slot-time-input'
                );
                if (!field) {
                    throw new Error('slot start time field not found');
                }
                return field.options[field.selectedIndex] ? field.options[field.selectedIndex].textContent.trim() : '';
            })();
        EOF;
        $actual = (string)$this->evaluate_script($js);
        if ($actual !== $timevalue) {
            throw new ExpectationException(
                'The slot start time field shows "' . $actual . '" instead of "' . $timevalue . '".',
                $this->getSession()
            );
        }
    }

    /**
     * Skip equipment scenarios when the installed local_entities lacks the equipment feature.
     *
     * The equipment UI (location-scoped quantity fields and the "Show equipment for the
     * selected location" reload button) lives in local_entities. On checkouts without that
     * feature — e.g. CI pulling local_entities `main` while the equipment work is still on
     * its feature branch — the button never renders and the scenario would fail instead of
     * skip. The lang string is the feature marker: it ships with the equipment code.
     *
     * @Given /^the local_entities equipment feature is available$/
     * @return void
     */
    public function the_local_entities_equipment_feature_is_available(): void {
        if (!get_string_manager()->string_exists('refreshequipment', 'local_entities')) {
            throw new SkippedException(
                'Skipping equipment scenario: the installed local_entities does not provide the equipment feature.'
            );
        }
    }

    /**
     * Skip opt-in real LLM scenarios unless explicitly enabled.
     *
     * @Given /^real LLM mode is enabled$/
     * @return void
     */
    public function real_llm_mode_is_enabled(): void {
        if ((string)getenv('BOOKING_AI_REAL_LLM') !== '1') {
            throw new SkippedException(
                'Skipping real LLM Behat scenario because BOOKING_AI_REAL_LLM=1 is not set.'
            );
        }
    }

    /**
     * Ensure non-real-LLM scenario runs only when real LLM mode is not requested.
     *
     * @Given /^real LLM mode is disabled$/
     * @return void
     */
    public function real_llm_mode_is_disabled(): void {
        if ((string)getenv('BOOKING_AI_REAL_LLM') === '1') {
            throw new SkippedException(
                'Skipping non-real-LLM Behat scenario because BOOKING_AI_REAL_LLM=1 is enabled.'
            );
        }
    }

    /**
     * Create booking option in booking instance
     * @Given /^I create booking option "(?P<optionname_string>(?:[^"]|\\")*)" in "(?P<instancename_string>(?:[^"]|\\")*)"$/
     * @param string $optionname
     * @param string $instancename
     * @return void
     */
    public function i_create_booking_option($optionname, $instancename) {

        $cm = $this->get_cm_by_booking_name($instancename);

        $booking = singleton_service::get_instance_of_booking_by_cmid((int)$cm->id);

        $record = new stdClass();
        $record->bookingid = $booking->id;
        $record->text = $optionname;
        $record->courseid = $cm->course;
        $record->description = 'Test description';

        $datagenerator = \testing_util::get_data_generator();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = $datagenerator->get_plugin_generator('mod_booking');
        $bookingoption1 = $plugingenerator->create_option($record);
    }

    /**
     * Follow a certain link
     * @Given /^I open the link "(?P<linkurl_string>(?:[^"]|\\")*)"$/
     * @param string $linkurl
     * @return void
     */
    public function i_open_the_link($linkurl) {
        $this->getSession()->visit($linkurl);
    }

    /**
     * Get a booking by booking instance name.
     *
     * @param string $name booking instance name.
     * @return stdClass the corresponding DB row.
     */
    protected function get_booking_by_name(string $name): stdClass {
        global $DB;
        return $DB->get_record('booking', ['name' => $name], '*', MUST_EXIST);
    }

    /**
     * Get a booking coursemodule object from the name.
     *
     * @param string $name name.
     * @return stdClass cm from get_coursemodule_from_instance.
     */
    protected function get_cm_by_booking_name(string $name): stdClass {
        $booking = $this->get_booking_by_name($name);
        return get_coursemodule_from_instance('booking', $booking->id, $booking->course);
    }

    /**
     * Open the edit page for a booking option identified by option text and booking name.
     *
     * @Given /^I open the edit booking option page for option "([^"]*)" in booking "([^"]*)"$/
     * @param string $optiontext
     * @param string $bookingname
     * @return void
     */
    public function i_open_the_edit_booking_option_page_for_option_in_booking(
        string $optiontext,
        string $bookingname
    ): void {
        global $DB;

        $booking = $DB->get_record('booking', ['name' => $bookingname], '*', IGNORE_MISSING);
        if (!$booking) {
            throw new \dml_missing_record_exception('booking', ['name' => $bookingname]);
        }

        // Name collisions can happen across sequential scenarios; prefer the newest instance.
        $booking = $DB->get_records('booking', ['name' => $bookingname], 'id DESC', '*', 0, 1);
        $booking = reset($booking);
        $cm = get_coursemodule_from_instance('booking', (int)$booking->id, (int)$booking->course, false, MUST_EXIST);
        $option = $DB->get_record('booking_options', [
            'bookingid' => $booking->id,
            'text' => $optiontext,
        ], '*', MUST_EXIST);

        $url = new \moodle_url('/mod/booking/editoptions.php', [
            'id' => (int)$cm->id,
            'optionid' => (int)$option->id,
        ]);
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
    }

    /**
     * Open the option detail page (optionview.php) for an option identified by option text and
     * booking name. Visits the URL directly instead of clicking through the booking instance's
     * option list, so it also works for a user who is not logged in: optionview.php deliberately
     * skips require_login() and the option list page does not.
     *
     * @Given /^I am on the option detail page for option "([^"]*)" in booking "([^"]*)"$/
     * @param string $optiontext
     * @param string $bookingname
     * @return void
     */
    public function i_am_on_the_option_detail_page_for_option_in_booking(
        string $optiontext,
        string $bookingname
    ): void {
        global $DB;

        $booking = $DB->get_records('booking', ['name' => $bookingname], 'id DESC', '*', 0, 1);
        $booking = reset($booking);
        if (!$booking) {
            throw new \dml_missing_record_exception('booking', ['name' => $bookingname]);
        }
        $cm = get_coursemodule_from_instance('booking', (int)$booking->id, (int)$booking->course, false, MUST_EXIST);
        $option = $DB->get_record('booking_options', [
            'bookingid' => $booking->id,
            'text' => $optiontext,
        ], '*', MUST_EXIST);

        $url = new \moodle_url('/mod/booking/optionview.php', [
            'cmid' => (int)$cm->id,
            'optionid' => (int)$option->id,
        ]);
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
    }

    /**
     * Point one option's description at the bookingoptionview shortcode for ANOTHER option (both
     * resolved by option text within the same booking instance).
     *
     * This exists so a test can click a "Login to book" button for the target option from a page
     * that is not the target's own detail page. That distinction matters: clicking the button
     * FROM the target's own optionview.php would send the browser's HTTP Referer to
     * /login/index.php as that same optionview.php URL, and login/index.php falls back to the
     * Referer as $SESSION->wantsurl when nothing else set it - so a test driven that way could
     * land back on the target even if the plugin's own deep-link code
     * (bo_info::set_login_returnurl()) did nothing at all. Rendering the target's button on the
     * ORIGIN option's page instead removes that false positive: after login, landing on the
     * target's optionview.php can then only be explained by the plugin explicitly having stored
     * it as the post-login destination. optionview.php runs option descriptions through
     * format_text(), which applies the shortcodes filter same as any other page.
     *
     * @Given /^I make option "([^"]*)" show option "([^"]*)" via shortcode, both in booking "([^"]*)"$/
     * @param string $originoptiontext
     * @param string $targetoptiontext
     * @param string $bookingname
     * @return void
     */
    public function i_make_option_show_option_via_shortcode(
        string $originoptiontext,
        string $targetoptiontext,
        string $bookingname
    ): void {
        global $DB;

        $booking = $DB->get_records('booking', ['name' => $bookingname], 'id DESC', '*', 0, 1);
        $booking = reset($booking);
        if (!$booking) {
            throw new \dml_missing_record_exception('booking', ['name' => $bookingname]);
        }
        $origin = $DB->get_record('booking_options', [
            'bookingid' => $booking->id,
            'text' => $originoptiontext,
        ], '*', MUST_EXIST);
        $target = $DB->get_record('booking_options', [
            'bookingid' => $booking->id,
            'text' => $targetoptiontext,
        ], '*', MUST_EXIST);

        $DB->set_field('booking_options', 'description', '[bookingoptionview optionid="' . (int)$target->id . '"]', [
            'id' => $origin->id,
        ]);
        \mod_booking\booking_option::purge_cache_for_option((int)$origin->id);
        singleton_service::destroy_booking_option_singleton((int)$origin->id);
    }

    /**
     * Like "I make option ... show option ... via shortcode", but with further arguments of the
     * bookingoptionview shortcode, given as space separated key=value pairs without quotes
     * (e.g. "inlinestartpage=slotbooking calendar=compact").
     *
     * @Given /^I make option "([^"]*)" show option "([^"]*)" via shortcode with "([^"]*)", both in booking "([^"]*)"$/
     * @param string $originoptiontext
     * @param string $targetoptiontext
     * @param string $arguments
     * @param string $bookingname
     * @return void
     */
    public function i_make_option_show_option_via_shortcode_with(
        string $originoptiontext,
        string $targetoptiontext,
        string $arguments,
        string $bookingname
    ): void {
        global $DB;

        $this->i_make_option_show_option_via_shortcode($originoptiontext, $targetoptiontext, $bookingname);

        $cm = $this->get_cm_by_booking_name($bookingname);
        $origin = $DB->get_record('booking_options', [
            'bookingid' => (int)$cm->instance,
            'text' => $originoptiontext,
        ], '*', MUST_EXIST);

        $extra = '';
        foreach (preg_split('/\s+/', trim($arguments), -1, PREG_SPLIT_NO_EMPTY) as $pair) {
            [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $extra .= ' ' . $key . '="' . $value . '"';
        }
        $description = str_replace('"]', '"' . $extra . ']', (string)$origin->description);
        $DB->set_field('booking_options', 'description', $description, ['id' => $origin->id]);
        \mod_booking\booking_option::purge_cache_for_option((int)$origin->id);
        singleton_service::destroy_booking_option_singleton((int)$origin->id);
    }

    /**
     * Open the "new booking option" form page for a booking instance by name.
     *
     * @Given /^I open the new booking option page for booking "([^"]*)"$/
     * @param string $bookingname
     * @return void
     */
    public function i_open_the_new_booking_option_page_for_booking(string $bookingname): void {
        $cm = $this->get_cm_by_booking_name($bookingname);
        $url = new \moodle_url('/mod/booking/editoptions.php', [
            'id' => (int)$cm->id,
            'optionid' => 0,
        ]);
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
    }

    /**
     * Visit a page of mod_booking with the ids of a booking option filled in.
     *
     * Placeholders in the url: {cmid} and {optionid} of the option in the booking
     * instance, {optiondateid} of the first date of the option (0 if it has none),
     * {userid} of the logged in user.
     *
     * @Given /^I visit the booking page "([^"]*)" for option "([^"]*)" in booking "([^"]*)"$/
     * @param string $url local url with placeholders
     * @param string $optiontext
     * @param string $bookingname
     * @return void
     */
    public function i_visit_the_booking_page_for_option_in_booking(string $url, string $optiontext, string $bookingname): void {
        global $DB;

        $cm = $this->get_cm_by_booking_name($bookingname);
        $option = $DB->get_record('booking_options', [
            'bookingid' => (int)$cm->instance,
            'text' => $optiontext,
        ], '*', MUST_EXIST);

        $optiondates = $DB->get_records(
            'booking_optiondates',
            ['optionid' => (int)$option->id],
            'coursestarttime ASC, id ASC',
            'id',
            0,
            1
        );

        $url = str_replace(
            ['{cmid}', '{optionid}', '{optiondateid}', '{userid}'],
            [(int)$cm->id, (int)$option->id, (int)(key($optiondates) ?? 0), (int)$this->get_session_user()->id],
            $url
        );
        $this->getSession()->visit($this->locate_path($url));
    }

    /**
     * Fill specified HTMLQuickForm element by its number under given xpath with a value.
     * @When /^I click on the element with the number "([^"]*)" with the dynamic identifier "([^"]*)" and action "([^"]*)"$/
     * @param mixed $numberofitem
     * @param mixed $containeridentifier
     * @param mixed $actionidentifier
     * @return void
     * @throws RuntimeException
     * @throws InvalidArgumentException
     * @throws UnsupportedDriverActionException
     * @throws DriverException
     */
    public function i_click_on_element($numberofitem, $containeridentifier, $actionidentifier) {
        // Use $dynamicIdentifier to locate and fill in the corresponding form field.
        // Use $value to set the desired value in the form field.

        // First we need to open all collapsibles.
        // We should probably have a single fuction for that.
        $xpathtarget = "//tr[starts-with(@id, '" . $containeridentifier . "')]//a[@data-methodname='" . $actionidentifier . "']";
        $fields = $this->getSession()->getPage()->findAll('xpath', $xpathtarget);

        $counter = 1;
        foreach ($fields as $field) {
            if ($counter == $numberofitem) {
                $field->click();
            }
            $counter++;
        }
    }

    /**
     * Clean bookig singleton cache
     * @Given /^I clean booking cache$/
     * @return void
     */
    public function i_clean_booking_cache() {
        // Use phpunit's teardown() to ensure clean up the booking cache.
        $datagenerator = \testing_util::get_data_generator();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = $datagenerator->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * Rename bookingoption children
     * @Given /^I rename my bookingoption children$/
     * @return void
     */
    public function i_rename_my_bookingoption_children() {
        global $DB;
        $sql = "
            SELECT * FROM {booking_options}
            WHERE parentid > 0
            ORDER BY coursestarttime ASC
        ";
        $children = $DB->get_records_sql($sql, []);

        $i = 1;
        foreach ($children as $child) {
            $data = [
                'text' => 'child ' . $i,
                'id' => $child->id,
            ];
            $DB->update_record('booking_options', $data);
            $i++;
        };
    }

    /**
     * Create single booking rule form "vertical" description
     *
     * @Given the following booking rule exists:
     * @param TableNode $table
     * @return void
     */
    public function the_following_booking_rule_exists(TableNode $table) {
        $pairs = $table->getRows();
        $data = [];
        foreach ($pairs as $row) {
            if (count($row) >= 2) {
                $data[trim($row[0])] = $row[1];
            }
        }
        // Create via your plugin generator.
        /** @var \mod_booking_generator $gen */
        $gen = \testing_util::get_data_generator()->get_plugin_generator('mod_booking');
        $gen->create_rule($data);
    }

    /**
     * Create page activity with given shortcode text (must contains cmid=<booking name>) which refers given booking instance
     * // phpcs:ignore
     * @Given /^I create a page "(?P<pageid>[^"]*)" in course "(?P<coursename>[^"]*)" that refers booking "(?P<bookingname>[^"]*)" with shortcode "(?P<shortcode>(?:[^"]|\\")*)"$/
     * @param string $pageid
     * @param string $coursename
     * @param string $bookingname
     * @param string $shortcode
     * @return void
     */
    public function i_create_page_ref_booking(string $pageid, string $coursename, string $bookingname, string $shortcode) {
        global $DB, $CFG;
        require_once($CFG->libdir . '/testing/generator/lib.php');

        // 1) Validate page is unique.
        $modid = $DB->get_field('modules', 'id', ['name' => 'page'], MUST_EXIST);
        if ($DB->record_exists('course_modules', ['module' => $modid, 'idnumber' => $pageid])) {
            throw new \moodle_exception('Page with idnumber ' . $pageid . ' already exists.');
        }
        // 2) Get course.
        $course = $DB->get_record('course', ['shortname' => $coursename], '*', MUST_EXIST);

        // 3) Find cmid of booking by name (краще використовувати idnumber, якщо є).
        $modid = $DB->get_field('modules', 'id', ['name' => 'booking'], MUST_EXIST);
        $cm = $DB->get_record_sql(
            "SELECT cm.id
               FROM {course_modules} cm
               JOIN {booking} b ON b.id = cm.instance
              WHERE cm.course = ? AND cm.module = ? AND b.name = ?",
            [$course->id, $modid, $bookingname],
            MUST_EXIST
        );

        // 4) Build content with resolved cmid.
        $content = str_replace($bookingname, $cm->id, $shortcode);

        // 5) Create mod_page via data generator.
        /** @var testing_data_generator $dg */
        $dg = testing_util::get_data_generator();
        /** @var mod_page_generator $pg */
        $pg = $dg->get_plugin_generator('mod_page');

        $page = (object)[
            'course'        => $course->id,
            'name'          => ucfirst($pageid),
            'intro'         => 'Booking Options Shortcode Page',
            'introformat'   => FORMAT_HTML,
            'content'       => $content,
            'contentformat' => FORMAT_HTML,
            'idnumber'      => $pageid,
            'visible'       => 1,
        ];
        $pg->create_instance($page);
    }

    // AI instructions chat steps.

    /**
     * Open the AI instructions of a named booking instance.
     *
     * The AI instructions have no page of their own: view.php renders them in a tab next to the
     * classic view. The step opens the activity and shows that tab.
     *
     * @Given /^I am on the AI instructions page for booking "(?P<bookingname_string>[^"]*)"$/
     * @param string $bookingname
     * @return void
     */
    public function i_am_on_the_ai_instructions_page_for_booking(string $bookingname): void {
        $cm = $this->get_cm_by_booking_name($bookingname);
        $url = new \moodle_url('/mod/booking/view.php', ['id' => $cm->id]);
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
        $this->show_ai_instructions_tab();
    }

    /**
     * Show the tab of the booking view that holds the AI instructions.
     *
     * Without JavaScript all tab panes are part of the page anyway, so only a running browser needs the click.
     *
     * @return void
     */
    protected function show_ai_instructions_tab(): void {
        $page = $this->getSession()->getPage();
        $pane = $page->find('xpath', "//div[contains(concat(' ', normalize-space(@class), ' '), ' tab-pane ')]"
            . "[.//*[@id='booking-ai-wrapper']]");
        if (!$pane) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '#booking-ai-wrapper'
            );
        }
        if (!$this->running_javascript() || $pane->hasClass('active')) {
            return;
        }
        $tablink = $page->find('css', 'a.nav-link[aria-controls="' . $pane->getAttribute('id') . '"]');
        if ($tablink) {
            $tablink->click();
            $this->wait_for_pending_js();
        }
    }

    /**
     * Log in as a given user and navigate to the AI instructions chat page.
     *
     * @Given /^I am on the AI instructions page for booking "(?P<bookingname_string>[^"]*)" logged in as (?P<username_string>\w+)$/
     * @param string $bookingname
     * @param string $username
     * @return void
     */
    public function i_am_on_the_ai_instructions_page_for_booking_logged_in_as(
        string $bookingname,
        string $username
    ): void {
        $this->execute('behat_auth::i_log_in_as', [$username]);
        $this->i_am_on_the_ai_instructions_page_for_booking($bookingname);
    }

    /**
     * Assert whether the AI instructions report the capability to use them as granted.
     *
     * The readiness list links its capability row to the capability check page of
     * bookingextension/agent:useaiinstructions; the row icon tells whether the check is done.
     * Without the capability the chat is not offered, so the readiness list is always shown then.
     *
     * @Then /^the AI instructions should report the use capability as (granted|missing)$/
     * @param string $state
     * @return void
     */
    public function the_ai_instructions_should_report_the_use_capability_as(string $state): void {
        $page = $this->getSession()->getPage();
        $wrapper = $page->find('css', '#booking-ai-wrapper');
        if (!$wrapper) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '#booking-ai-wrapper'
            );
        }

        $row = $wrapper->find('xpath', "//ul[contains(@class, 'booking-ai-readiness-list')]/li"
            . "[.//a[contains(@href, 'useaiinstructions')]]");
        if ($state === 'missing') {
            if ($wrapper->getAttribute('data-ready-for-chat') === '1') {
                throw new \Behat\Mink\Exception\ExpectationException(
                    'Expected the AI chat not to be offered without the use capability.',
                    $this->getSession()
                );
            }
            if (!$row) {
                throw new \Behat\Mink\Exception\ElementNotFoundException(
                    $this->getSession(),
                    'readiness row',
                    'xpath',
                    'booking-ai-readiness-list capability row'
                );
            }
        }
        if (!$row) {
            // Granted and ready for chat: the readiness list is not rendered at all.
            if ($wrapper->getAttribute('data-ready-for-chat') === '1') {
                return;
            }
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'readiness row',
                'xpath',
                'booking-ai-readiness-list capability row'
            );
        }

        $done = (bool)$row->find('css', '.fa-check-square');
        if ($done !== ($state === 'granted')) {
            throw new \Behat\Mink\Exception\ExpectationException(
                'Expected the use capability of the AI instructions to be reported as ' . $state . '.',
                $this->getSession()
            );
        }
    }

    /**
     * Type a message into the AI chat input and click send.
     *
     * @When /^I send the AI message "(?P<message_string>[^"]*)"$/
     * @param string $message
     * @return void
     */
    public function i_send_the_ai_message(string $message): void {
        $page   = $this->getSession()->getPage();
        $input  = $page->find('css', '#booking-ai-input');
        if (!$input) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '#booking-ai-input'
            );
        }
        $input->setValue($message);

        $sendbtn = $page->find('css', '#booking-ai-send');
        if (!$sendbtn) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '#booking-ai-send'
            );
        }
        $sendbtn->click();
    }

    /**
     * Click the "Confirm" button in the AI command confirmation panel.
     *
     * @When /^I confirm the AI action$/
     * @return void
     */
    public function i_confirm_the_ai_action(): void {
        $btn = $this->getSession()->getPage()->find('css', '#booking-ai-btn-confirm');
        if (!$btn) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '#booking-ai-btn-confirm'
            );
        }
        $btn->click();
    }

    /**
     * Click the "Cancel" button in the AI command confirmation panel.
     *
     * @When /^I cancel the AI action$/
     * @return void
     */
    public function i_cancel_the_ai_action(): void {
        $btn = $this->getSession()->getPage()->find('css', '#booking-ai-btn-cancel');
        if (!$btn) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '#booking-ai-btn-cancel'
            );
        }
        $btn->click();
    }

    /**
     * Wait until at least one assistant message appears in the AI chat thread.
     *
     * Times out after 15 seconds.
     *
     * @Then /^I wait for the AI response$/
     * @return void
     */
    public function i_wait_for_the_ai_response(): void {
        $this->spin(function () {
            $el = $this->getSession()->getPage()->find('css', '.booking-ai-msg.assistant');
            return $el !== null;
        }, false, 15);
    }

    /**
     * Execute cancellation diagnosis task directly for deterministic non-real-LLM validation.
     *
     * @When /^I run cancellation diagnosis task in booking "([^"]*)" for option "([^"]*)" with question "([^"]*)"$/
     * @param string $bookingname
     * @param string $optionquery
     * @param string $question
     * @return void
     */
    public function i_run_cancellation_diagnosis_task_in_booking_for_option_with_question(
        string $bookingname,
        string $optionquery,
        string $question
    ): void {
        global $USER;

        $cm = $this->get_cm_by_booking_name($bookingname);
        // The engine alias layer is registered by the active engine, not vendored; a direct
        // skill instantiation outside engine discovery needs it bootstrapped first.
        \mod_booking\local\wizard\engine_component::ensure_engine_aliases();
        $task = new diagnose_cancellation_issue_skill();
        // Skills run in a context: execute() takes the id of the module context, not the cmid.
        $this->lastdiagnosecancellationresult = $task->execute([
            'question' => $question,
            'optionquery' => $optionquery,
        ], (int)context_module::instance((int)$cm->id)->id, (int)$USER->id);
    }

    /**
     * Assert direct cancellation diagnosis reports expected issue and concrete reason marker.
     *
     * @Then /^the cancellation diagnosis result should report issue "([^"]*)" and reason containing "([^"]*)"$/
     * @param string $expectedissue
     * @param string $reasonneedle
     * @return void
     */
    public function the_cancellation_diagnosis_result_should_report_issue_and_reason_containing(
        string $expectedissue,
        string $reasonneedle
    ): void {
        $result = $this->lastdiagnosecancellationresult;
        if (empty($result)) {
            throw new \Behat\Mink\Exception\ExpectationException(
                'No cancellation diagnosis result is available. Run the diagnosis step first.',
                $this->getSession()
            );
        }

        if ((string)($result['status'] ?? '') !== 'executed') {
            throw new \Behat\Mink\Exception\ExpectationException(
                'Expected diagnosis status "executed", got: ' . (string)($result['status'] ?? '(missing)'),
                $this->getSession()
            );
        }

        $actualissue = (string)($result['diagnosis']['issue'] ?? '');
        if ($actualissue !== $expectedissue) {
            throw new \Behat\Mink\Exception\ExpectationException(
                'Expected diagnosis issue "' . $expectedissue . '", got: "' . $actualissue . '".',
                $this->getSession()
            );
        }

        $reasons = (array)($result['diagnosis']['reasons'] ?? []);
        $reasonstext = implode("\n", $reasons);
        if (strpos($reasonstext, $reasonneedle) === false) {
            throw new \Behat\Mink\Exception\ExpectationException(
                'Expected diagnosis reasons to contain "' . $reasonneedle . '", got: ' . $reasonstext,
                $this->getSession()
            );
        }
    }

    /**
     * Assert that AI instructions page renders the correct UI for its readiness state.
     *
     * @Then /^the AI instructions page should render the expected readiness UI$/
     * @return void
     */
    public function the_ai_instructions_page_should_render_the_expected_readiness_ui(): void {
        $page = $this->getSession()->getPage();
        $wrapper = $page->find('css', '#booking-ai-wrapper');
        if (!$wrapper) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '#booking-ai-wrapper'
            );
        }

        $readyforchat = trim((string)$wrapper->getAttribute('data-ready-for-chat')) === '1';
        if ($readyforchat) {
            foreach (['#booking-ai-input', '#booking-ai-send', '#booking-ai-messages', '#booking-ai-thinking'] as $selector) {
                if (!$page->find('css', $selector)) {
                    throw new \Behat\Mink\Exception\ElementNotFoundException(
                        $this->getSession(),
                        'element',
                        'css',
                        $selector
                    );
                }
            }
            return;
        }

        if (!$page->find('css', '.booking-ai-onboarding-card')) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '.booking-ai-onboarding-card'
            );
        }
        if (!$page->find('css', '.booking-ai-readiness-list')) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '.booking-ai-readiness-list'
            );
        }
    }

    /**
     * Assert confirmation controls when chat is ready; otherwise assert onboarding view.
     *
     * @Then /^the AI instructions page should render confirmation controls when chat is ready$/
     * @return void
     */
    public function the_ai_instructions_page_should_render_confirmation_controls_when_chat_is_ready(): void {
        $page = $this->getSession()->getPage();
        $wrapper = $page->find('css', '#booking-ai-wrapper');
        if (!$wrapper) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '#booking-ai-wrapper'
            );
        }

        $readyforchat = trim((string)$wrapper->getAttribute('data-ready-for-chat')) === '1';
        if ($readyforchat) {
            foreach (['#booking-ai-confirm-panel', '#booking-ai-btn-confirm', '#booking-ai-btn-cancel'] as $selector) {
                if (!$page->find('css', $selector)) {
                    throw new \Behat\Mink\Exception\ElementNotFoundException(
                        $this->getSession(),
                        'element',
                        'css',
                        $selector
                    );
                }
            }
            return;
        }

        if (!$page->find('css', '.booking-ai-onboarding-card')) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '.booking-ai-onboarding-card'
            );
        }
    }

    /**
     * Confirm panel must be hidden on first load when chat is ready.
     *
     * @Then /^the AI confirmation panel should be hidden on initial load when chat is ready$/
     * @return void
     */
    public function the_ai_confirmation_panel_should_be_hidden_on_initial_load_when_chat_is_ready(): void {
        $page = $this->getSession()->getPage();
        $wrapper = $page->find('css', '#booking-ai-wrapper');
        if (!$wrapper) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '#booking-ai-wrapper'
            );
        }

        $readyforchat = trim((string)$wrapper->getAttribute('data-ready-for-chat')) === '1';
        if ($readyforchat) {
            $panel = $page->find('css', '#booking-ai-confirm-panel');
            if (!$panel) {
                throw new \Behat\Mink\Exception\ElementNotFoundException(
                    $this->getSession(),
                    'element',
                    'css',
                    '#booking-ai-confirm-panel'
                );
            }
            $classes = trim((string)$panel->getAttribute('class'));
            if (strpos(' ' . $classes . ' ', ' d-none ') === false) {
                throw new \Behat\Mink\Exception\ExpectationException(
                    'Expected confirmation panel to be hidden on initial page load.',
                    $this->getSession()
                );
            }
            return;
        }

        if (!$page->find('css', '.booking-ai-onboarding-card')) {
            throw new \Behat\Mink\Exception\ElementNotFoundException(
                $this->getSession(),
                'element',
                'css',
                '.booking-ai-onboarding-card'
            );
        }
    }

    /**
     * Run all queued adhoc tasks in the behat process with fresh booking singletons.
     *
     * Adhoc tasks queued by the web requests of a scenario (rule mails, confirmation mails, ...) run inside
     * the behat CLI process, whose booking singletons may be stale from an earlier step of the same scenario.
     * Reset them first, then delegate to the core step. Much cheaper than "I trigger cron", which loads
     * admin/cron.php in the browser and runs every scheduled task.
     *
     * @Given /^I run all booking adhoc tasks$/
     * @return void
     */
    public function i_run_all_booking_adhoc_tasks(): void {
        global $DB;
        $this->i_clean_booking_cache();

        // Rule actions queue their adhoc task with nextruntime = time(), and the task manager only hands
        // out tasks whose nextruntime is STRICTLY smaller than the requested time. Asking for the tasks
        // of the NEXT second makes every task queued by the previous steps due, even when this step runs
        // within the same second as the event that queued them (slow CI runners failed exactly there,
        // reruns included). Unlike behat_general::i_run_all_adhoc_tasks() the loop does not stop when a
        // task cleared the static caches (every mail task does), so queued follow-up tasks run as well,
        // as cron would.
        \core\cron::setup_user();
        ob_start();
        $timenow = time() + 1;
        while ($task = \core\task\manager::get_next_adhoc_task($timenow)) {
            ob_clean();
            \core\cron::run_inner_adhoc_task($task);
            // A successful task is removed, a failed one is still there.
            if ($DB->record_exists('task_adhoc', ['id' => $task->get_id()])) {
                ob_end_flush();
                throw new \Behat\Mink\Exception\DriverException('An adhoc task failed', 0);
            }
        }
        ob_end_clean();
    }

    /**
     * Assert that the standard log store contains an event whose name and description contain the text.
     *
     * Deterministic replacement for visiting report/loglive as admin: reads the same event name and
     * description that loglive renders, directly from the log reader. Buffered writes of the standard
     * store in this process (e.g. events triggered by "I run all booking adhoc tasks") are flushed first.
     *
     * @Then /^the events log should contain "(?P<text_string>(?:[^"]|\\")*)"$/
     * @param string $text expected text; quotes may be escaped as in Gherkin
     * @return void
     */
    public function the_events_log_should_contain(string $text): void {
        $expected = $this->normalise_log_text(str_replace('\"', '"', $text));

        // Force-reload the log manager: disposing the old one flushes the standard store buffer.
        $manager = get_log_manager(true);
        $readers = $manager->get_readers('\core\log\sql_reader');
        if (empty($readers)) {
            throw new \Behat\Mink\Exception\ExpectationException(
                'No SQL log reader is enabled, cannot inspect the events log.',
                $this->getSession()
            );
        }
        /** @var \core\log\sql_reader $reader */
        $reader = reset($readers);
        $events = $reader->get_events_select('id > :minid', ['minid' => 0], 'id DESC', 0, 1000);
        foreach ($events as $event) {
            $line = $this->normalise_log_text($event->get_name() . ' ' . $event->get_description());
            if (strpos($line, $expected) !== false) {
                return;
            }
        }
        throw new \Behat\Mink\Exception\ExpectationException(
            'The events log does not contain "' . $text . '"',
            $this->getSession()
        );
    }

    /**
     * Collapse whitespace and decode entities so log text compares like rendered loglive text.
     *
     * @param string $text
     * @return string
     */
    private function normalise_log_text(string $text): string {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
