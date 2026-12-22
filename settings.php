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
 * Global settings
 *
 * @package mod_booking
 * @copyright 2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_booking\customfield\booking_handler;
use mod_booking\local\admin\setting_shortcodespassword;
use mod_booking\local\htmlcomponents;
use mod_booking\local\search\searchconfig;
use mod_booking\placeholders\placeholders_info;

defined('MOODLE_INTERNAL') || die();

global $CFG, $DB, $ADMIN, $DB;

require_once($CFG->dirroot . '/mod/booking/lib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');

use mod_booking\booking;
use mod_booking\plugininfo\bookingextension_interface;
use mod_booking\local\checkanswers\checkanswers;
use mod_booking\local\bookingstracker\optiondate_level;
use mod_booking\local\bookingstracker\responses_url;
use mod_booking\price;
use mod_booking\settings\optionformconfig\optionformconfig_info;
use mod_booking\signinsheet\signinsheet_config;
use mod_booking\utils\wb_payment;

/** @var \admin_settingpage $settings */
$settings;

$handler = booking_handler::create();
echo $handler->check_for_forbidden_shortnames_and_return_warning();

$ADMIN->add(
    'modsettings',
    new admin_category(
        'modbookingfolder',
        new lang_string(
            'pluginname',
            'mod_booking'
        ),
        $module->is_enabled() === false
    )
);

// Naming: every page of the category starts with "Booking: " (pages of booking extensions with
// "Booking extension: "), so the pages are recognised on the overview of all plugin settings
// (admin/search.php) and in the search. Strings that are also used as headings or link texts do not
// carry the prefix themselves, they get it here through the string "adminpagename".
// The PRO activation has a page of its own, so that it opens the category, followed by the links to
// the other booking pages and only then by the general settings.
$licensesettings = new admin_settingpage(
    'modbookinglicense',
    get_string('adminpagename', 'mod_booking', get_string('licensekeycfg', 'mod_booking'))
);
$ADMIN->add('modbookingfolder', $licensesettings);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookinginstancetemplatessettings',
        get_string(
            'bookinginstancetemplatessettings',
            'mod_booking'
        ),
        new moodle_url('/mod/booking/instancetemplatessettings.php')
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingoptionformconfig',
        get_string('adminpagename', 'mod_booking', get_string('optionformconfig', 'mod_booking')),
        new moodle_url('/mod/booking/optionformconfig.php', [
            'cmid' => 0,
        ])
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingcachereport',
        get_string('cachereport', 'mod_booking'),
        new moodle_url('/mod/booking/cachereport.php')
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingpricecategories',
        get_string('pricecategories', 'mod_booking'),
        new moodle_url('/mod/booking/pricecategories.php')
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingsemesters',
        get_string('booking:semesters', 'mod_booking'),
        new moodle_url('/mod/booking/semesters.php')
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingcustomfield',
        get_string('customfieldconfigure', 'mod_booking'),
        new moodle_url('/mod/booking/customfield.php')
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingmanagecustomfieldoptions',
        get_string('adminpagename', 'mod_booking', get_string('managecustomfieldoptions', 'mod_booking')),
        new moodle_url('/mod/booking/managecustomfieldoptions.php'),
        'mod/booking:managecustomfieldoptions'
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingavailabilityconditions',
        get_string('availabilityconditionsdashboard', 'mod_booking'),
        new moodle_url('/mod/booking/availabilityconditions.php')
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingeditrules',
        get_string('adminpagename', 'mod_booking', get_string('bookingrules', 'mod_booking')),
        new moodle_url('/mod/booking/edit_rules.php')
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingbulkcheck',
        get_string('adminpagename', 'mod_booking', get_string('bulkcheckparked', 'mod_booking')),
        new moodle_url('/mod/booking/bulkcheck.php'),
        'mod/booking:managebulkcheck'
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingbulkoperations',
        get_string('adminpagename', 'mod_booking', get_string('bulkoperationspro', 'mod_booking')),
        new moodle_url('/mod/booking/bulkoperations.php'),
        'mod/booking:executebulkoperations'
    )
);

if (!empty(get_config('booking', 'certificateoptions'))) {
    $ADMIN->add(
        'modbookingfolder',
        new admin_externalpage(
            'modbookingeditcertificateconditions',
            get_string('adminpagename', 'mod_booking', get_string('certificateconditions', 'mod_booking')),
            new moodle_url('/mod/booking/edit_certificateconditions.php')
        )
    );
}

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingeditcampaigns',
        get_string('bookingcampaigns', 'mod_booking'),
        new moodle_url('/mod/booking/edit_campaigns.php')
    )
);

$ADMIN->add(
    'modbookingfolder',
    new admin_externalpage(
        'modbookingdocumentation',
        get_string('booking:documentation', 'mod_booking'),
        new moodle_url('/mod/booking/documentation.php'),
        'mod/booking:viewdocumentation'
    )
);

// The settings pages follow the block of links, so the category page does not render them in its middle.
$conditionssettings = new admin_settingpage(
    'modbookingconditions',
    get_string('conditionssettings', 'mod_booking')
);
$ADMIN->add('modbookingfolder', $conditionssettings);

// Core names the main settings page after the plugin ("Booking"), like the category it is listed in.
// Every page of the category starts with "Booking: ", so this one says what it holds.
$settings->visiblename = get_string('adminpagename', 'mod_booking', get_string('generalsettings', 'mod_booking'));
$ADMIN->add('modbookingfolder', $settings);

if ($ADMIN->fulltree) {
    $notsupported = false;
    $version = $CFG->version;
    switch ($version) {
        // Moodle 4.0 - Absolutely not supported. ok.
        case ($version < 2022042000):
            $notsupported = true;
            break;
        // Moodle 4.1 - Not supported without patch. ok.
        case ($version < 2022112900):
            if ($version < 2022112801) {
                $notsupported = true;
            }
            break;
        // Moodle 4.2 - Not supported without patch. ok.
        case ($version < 2023042500):
            if ($version < 2023042401) {
                $notsupported = true;
            }
            break;
        default:
            // Moodle 4.3+ - Fully supported.
            $notsupported = false;
    }

    if ($notsupported) {
        $settings->add(
            new admin_setting_heading(
                'installmoodlebugfix',
                get_string('installmoodlebugfix', 'mod_booking'),
                get_string('infotext:installmoodlebugfix', 'mod_booking')
            )
        );
    }

    // Has PRO version been activated?
    $proversion = wb_payment::pro_version_is_activated();

    // Code snippet to choose user profile fields.
    $userprofilefieldsarray[0] = get_string('choose...', 'mod_booking');
    $userprofilefields = profile_get_custom_fields();
    if (!empty($userprofilefields)) {
        // Create an array of key => value pairs for the dropdown.
        foreach ($userprofilefields as $userprofilefield) {
            $userprofilefieldsarray[$userprofilefield->shortname] = "$userprofilefield->name ($userprofilefield->shortname)";
        }
    }
    // This will be used multiple times.
    $records = booking_handler::get_customfields();
    $customfieldsarray["-1"] = get_string('choose...', 'mod_booking');
    foreach ($records as $record) {
        $customfieldsarray[$record->shortname] = format_string("$record->name ($record->shortname)");
    }

    // The page itself is titled with the activation, so the heading only carries its description.
    $licensesettings->add(
        new admin_setting_heading(
            'licensekeycfgheading',
            '',
            $proversion ? get_string('licensekeycfgdesc:active', 'mod_booking') :
            get_string('licensekeycfgdesc', 'mod_booking')
        )
    );

    // Dynamically change the license info text.
    $licensekeydesc = get_string('licensekeydesc', 'mod_booking');

    // Get license key which has been set in text field.
    $pluginconfig = get_config('booking');
    if (!empty($pluginconfig->licensekey)) {
        $licensekey = $pluginconfig->licensekey;

        $license = wb_payment::parse_license_content(wb_payment::decryptlicensekey($licensekey));
        $expirationdate = $license['expirationdate'];
        // An agent-only key ('wbagent') does not unlock Booking PRO — treat as invalid here.
        if ($license['product'] !== '' && $license['product'] !== wb_payment::PRODUCT_BOOKING_AGENT) {
            $expirationdate = '';
        }
        if (!empty($expirationdate)) {
            $expirationdatetimestamp = strtotime($expirationdate, time());
            $now = time();
            if ($expirationdatetimestamp < $now) {
                // License has expired.
                $licensekeydesc = "<p style='color: red; font-weight: bold'>"
                    . get_string(
                        'licenseexpired',
                        'mod_booking',
                        $expirationdate
                    ) . "</p>";
            } else {
                // License is valid.
                $licensekeydesc = "<p style='color: green; font-weight: bold'>"
                    . get_string(
                        'licenseactivated',
                        'mod_booking',
                        $expirationdate
                    ) . "</p>";
            }
        } else {
            // License key is invalid.
            $licensekeydesc = "<p style='color: red; font-weight: bold'>"
                . get_string('licenseinvalid', 'mod_booking')
                . "</p>";
        }
    }

    $licensesettings->add(
        new admin_setting_configtext(
            'booking/licensekey',
            get_string('licensekey', 'mod_booking'),
            $licensekeydesc,
            ''
        )
    );

    // PRO feature: Appearance settings.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'appearancesettings',
                get_string('appearancesettings', 'mod_booking'),
                get_string('appearancesettings_desc', 'mod_booking')
            )
        );

        // Turn off wunderbyte branding.
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/turnoffwunderbytelogo',
                get_string('turnoffwunderbytelogo', 'mod_booking'),
                get_string('turnoffwunderbytelogo_desc', 'mod_booking'),
                0
            )
        );

        // Collapse descriptions.
        $collapsedescriptionoptions = [
            0 => get_string('collapsedescriptionoff', 'mod_booking'),
            100 => "100",
            125 => "125",
            150 => "150",
            175 => "175",
            200 => "200",
            300 => "300",
            400 => "400",
            500 => "500",
            600 => "600",
            700 => "700",
            800 => "800",
            900 => "900",
        ];
        $settings->add(
            new admin_setting_configselect(
                'booking/collapsedescriptionmaxlength',
                get_string('collapsedescriptionmaxlength', 'mod_booking'),
                get_string('collapsedescriptionmaxlength_desc', 'mod_booking'),
                300,
                $collapsedescriptionoptions
            )
        );

        // Read on every request by col_description, so the cached tables need no purge.
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/shortendescription',
                get_string('shortendescription', 'mod_booking'),
                get_string('shortendescription_desc', 'mod_booking'),
                0
            )
        );

        $description = $collapsedescriptionoptions;
        $description[0] = get_string('nodescriptionmaxlength', 'mod_booking');
        $settings->add(
            new admin_setting_configselect(
                'booking/descriptionmaxlength',
                get_string('descriptionmaxlength', 'mod_booking'),
                get_string('descriptionmaxlength_desc', 'mod_booking'),
                0,
                $description
            )
        );

        $customfields = booking_handler::get_customfields();
        if (!empty($customfields)) {
            $customfieldshortnames = [0 => get_string('showdescriptionnormally', 'mod_booking')];
            foreach ($customfields as $cf) {
                $customfieldshortnames[$cf->shortname] = "$cf->name ($cf->shortname)";
            }
            $settings->add(
                new admin_setting_configselect(
                    'booking/changedescriptionfield',
                    get_string('changedescriptionfield', 'mod_booking'),
                    get_string('changedescriptionfield_desc', 'mod_booking'),
                    0,
                    $customfieldshortnames
                )
            );
        }

        $options = [
            1 => "1",
            2 => "2",
            3 => "3",
            4 => "4",
            5 => "5",
            6 => "6",
            7 => "7",
            8 => "8",
            9 => "9",
            10 => "10",
        ];
        $settings->add(
            new admin_setting_configselect(
                'booking/collapseshowsettings',
                get_string('collapseshowsettings', 'mod_booking'),
                get_string('collapseshowsettings_desc', 'mod_booking'),
                2,
                $options
            )
        );

        // Limit the change log ("Show recent updates") in the edit forms to a time window,
        // so the log table query stays fast on large sites.
        $settings->add(
            new admin_setting_configselect(
                'booking/eventslogtimefilter',
                get_string('eventslogtimefilter', 'mod_booking'),
                get_string('eventslogtimefilter_desc', 'mod_booking'),
                3,
                [
                    0 => get_string('eventslogtimefilternolimit', 'mod_booking'),
                    1 => get_string('eventslogtimefiltermonths', 'mod_booking', 1),
                    3 => get_string('eventslogtimefiltermonths', 'mod_booking', 3),
                    6 => get_string('eventslogtimefiltermonths', 'mod_booking', 6),
                    12 => get_string('eventslogtimefiltermonths', 'mod_booking', 12),
                ]
            )
        );

        // Show extra information (custom fields, comments...) for optiondates in the booking options overview list.
        $showoptiondatesextrainfo = new admin_setting_configcheckbox(
            'booking/showoptiondatesextrainfo',
            get_string('showoptiondatesextrainfo', 'mod_booking'),
            get_string('showoptiondatesextrainfo_desc', 'mod_booking'),
            0
        );
        $showoptiondatesextrainfo->set_updatedcallback(function () {
            cache_helper::purge_by_event('setbackencodedtables');
            cache_helper::purge_by_event('changesinwunderbytetable');
        });
        $settings->add($showoptiondatesextrainfo);

        // Setting to change steps in timeselector to 5 minutes.
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/timeintervalls',
                get_string('timeintervalls', 'mod_booking'),
                get_string('timeintervalls_desc', 'mod_booking'),
                0
            )
        );

        // Turn off modals.
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/turnoffmodals',
                get_string('turnoffmodals', 'mod_booking'),
                get_string('turnoffmodals_desc', 'mod_booking'),
                0
            )
        );

        // Choose which presence options should be availabile.

        $presenceoptions = [
            5 => get_string('statusunknown', 'booking'),
            6 => get_string('statusattending', 'booking'),
            1 => get_string('statuscomplete', 'booking'),
            2 => get_string('statusincomplete', 'booking'),
            3 => get_string('statusnoshow', 'booking'),
            4 => get_string('statusfailed', 'booking'),
            7 => get_string('statusexcused', 'booking'),
            8 => get_string('statuscheckedin', 'booking'),
        ];

        $settings->add(
            new admin_setting_configmultiselect(
                'booking/presenceoptions',
                get_string('presenceoptions', 'booking'),
                get_string('presenceoptions_desc', 'booking'),
                [5, 6, 1, 2, 3, 4, 7, 8],
                $presenceoptions
            )
        );

        if (class_exists('local_shopping_cart\shopping_cart')) {
            // Display shoppingcart history.
            $settings->add(
                new admin_setting_configcheckbox(
                    'booking/displayshoppingcarthistory',
                    get_string('displayshoppingcarthistory', 'mod_booking'),
                    get_string('displayshoppingcarthistory_desc', 'mod_booking'),
                    1
                )
            );
        }

        // The multilevel location filter needs local_entities: without the plugin the settings
        // would be visible but without any effect (the code falls back to the plain-text location
        // filter, see entities_tree_provider::is_active()), so the whole block is hidden then.
        if (class_exists('local_entities\entitiesrelation_handler')) {
            // All four settings change the cached booking options tables (the location filter json
            // lives in the tables' raw caches, the rendered location cells in the encoded tables),
            // so the caches are purged on change — same events as for showoptiondatesextrainfo and
            // local_wunderbyte_table's allowedittable.
            $purgetablecaches = function () {
                cache_helper::purge_by_event('setbackfilters');
                cache_helper::purge_by_event('setbackencodedtables');
                cache_helper::purge_by_event('changesinwunderbytetable');
            };

            // Multilevel entity (location) tree filter. Opt-in, default off: existing installations
            // keep the plain-text location filter until this is switched on.
            $entitytreefilter = new admin_setting_configcheckbox(
                'booking/entitytreefilter',
                get_string('entitytreefilter', 'mod_booking'),
                get_string('entitytreefilter_desc', 'mod_booking'),
                0
            );
            $entitytreefilter->set_updatedcallback($purgetablecaches);
            $settings->add($entitytreefilter);

            // The following three settings belong to the multilevel location filter: they are
            // indented via styles.css (#admin-entitytreefilter...) plus a "⤷ " label prefix and
            // hidden while the filter is off — analogous to bookingopeningtimerelativeautoapply.
            // Restrict the multilevel location filter to the top level: only first-level entities
            // are offered and a selection filters the whole branch (sub-levels stay filterable via
            // the tree when this is off).
            $entitytreefiltertoplevelonly = new admin_setting_configcheckbox(
                'booking/entitytreefiltertoplevelonly',
                get_string('entitytreefiltertoplevelonly', 'mod_booking'),
                get_string('entitytreefiltertoplevelonly_desc', 'mod_booking'),
                0
            );
            $entitytreefiltertoplevelonly->set_updatedcallback($purgetablecaches);
            $settings->add($entitytreefiltertoplevelonly);

            // Hover card with the superordinate levels for deep (3+ levels) location hierarchies.
            // Default on; when off, deep locations render as a plain "direct parent (name)" link.
            $entitytreefiltershowlocationhovercard = new admin_setting_configcheckbox(
                'booking/entitytreefiltershowlocationhovercard',
                get_string('entitytreefiltershowlocationhovercard', 'mod_booking'),
                get_string('entitytreefiltershowlocationhovercard_desc', 'mod_booking'),
                1
            );
            $entitytreefiltershowlocationhovercard->set_updatedcallback($purgetablecaches);
            $settings->add($entitytreefiltershowlocationhovercard);

            // Small entity images in the location hover card (3+ level hierarchies only). Opt-in.
            // Renamed from showlocationimages (migrated in db/upgrade.php).
            $entitytreefiltershowlocationimages = new admin_setting_configcheckbox(
                'booking/entitytreefiltershowlocationimages',
                get_string('entitytreefiltershowlocationimages', 'mod_booking'),
                get_string('entitytreefiltershowlocationimages_desc', 'mod_booking'),
                0
            );
            $entitytreefiltershowlocationimages->set_updatedcallback($purgetablecaches);
            $settings->add($entitytreefiltershowlocationimages);
        }
    } else {
        $settings->add(
            new admin_setting_heading(
                'appearancesettings',
                get_string('appearancesettings', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:appearance', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // General settings.
    $settings->add(
        new admin_setting_heading(
            'generalsettings',
            get_string('generalsettings', 'mod_booking'),
            ''
        )
    );

    // Whether the attachments of booking options are public material of the catalogue. Until this
    // setting existed they were delivered to everybody, so a site that already has booking options
    // keeps this behaviour by default. A new installation starts with the safe value.
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/optionattachmentspublic',
            get_string('optionattachmentspublic', 'mod_booking'),
            get_string('optionattachmentspublic_desc', 'mod_booking'),
            $DB->record_exists('booking_options', []) ? 1 : 0
        )
    );

    if (!empty($customfields)) {
        // Custom fields to be shown for each booking option in the options overview (view.php)
        // of all booking instances that do not define customfieldsforview themselves.
        $customfieldsforviewoptions = [];
        foreach ($customfields as $customfield) {
            $customfieldsforviewoptions[$customfield->shortname] = format_string("$customfield->name ($customfield->shortname)");
        }
        $settings->add(
            new admin_setting_configmultiselect(
                'booking/customfieldsforview',
                get_string('customfieldsforview', 'mod_booking'),
                get_string('customfieldsforview_desc', 'mod_booking'),
                [],
                $customfieldsforviewoptions
            )
        );

        // Custom fields that get a filter in the bulk operations table (bulkoperations.php, the tab
        // "Bulk operations" of a booking instance and the [bulkoperations] shortcode without
        // an own customfieldfilter argument).
        $bulkoperationscustomfieldfilter = new admin_setting_configmultiselect(
            'booking/bulkoperationscustomfieldfilter',
            get_string('bulkoperationscustomfieldfilter', 'mod_booking') . ' ' . get_string('badge:pro', 'mod_booking'),
            get_string('bulkoperationscustomfieldfilter_desc', 'mod_booking'),
            [],
            $customfieldsforviewoptions
        );
        // The filters of a table are cached, so a changed selection needs fresh table caches.
        $bulkoperationscustomfieldfilter->set_updatedcallback(function () {
            cache_helper::purge_by_event('setbackfilters');
            cache_helper::purge_by_event('setbackencodedtables');
            cache_helper::purge_by_event('changesinwunderbytetable');
        });
        $settings->add($bulkoperationscustomfieldfilter);

        // Custom fields to be shown on detail page (optionview.php).
        $settings->add(
            new admin_setting_configmultiselect(
                'booking/optionviewcustomfields',
                get_string('optionviewcustomfields', 'mod_booking'),
                get_string('optionviewcustomfieldsdesc', 'mod_booking'),
                [],
                $customfieldshortnames
            )
        );
        // Custom fields to be shown in the card on the detail page (optionview.php).
        $settings->add(
            new admin_setting_configmultiselect(
                'booking/cardoptionviewcustomfields',
                get_string('cardoptionviewcustomfields', 'mod_booking'),
                get_string('cardoptionviewcustomfieldsdesc', 'mod_booking'),
                [],
                $customfieldshortnames
            )
        );
        // Font Awesome icon shown in front of each custom field (shared by detail page and card).
        foreach ($customfields as $customfield) {
            $settings->add(
                new admin_setting_configtext(
                    'booking/customfieldicon_' . $customfield->shortname,
                    get_string('customfieldicon', 'mod_booking', $customfield),
                    get_string('customfieldicondesc', 'mod_booking'),
                    '',
                    PARAM_TEXT
                )
            );
        }
    }

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/alloptionsinreport',
            get_string('alloptionsinreport', 'mod_booking'),
            get_string('alloptionsinreportdesc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/showchecklistdownloadbutton',
            get_string('showchecklistdownloadbutton', 'mod_booking'),
            get_string('showchecklistdownloadbutton_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/responsiblecontactcanedit',
            get_string('responsiblecontactcanedit', 'mod_booking'),
            get_string('responsiblecontactcanedit_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/responsiblecontactshowfirstteacher',
            get_string('responsiblecontactshowfirstteacher', 'mod_booking'),
            '',
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/responsiblecontactenroltocourse',
            get_string('responsiblecontactenroltocourse', 'mod_booking'),
            get_string('responsiblecontactenroltocourse_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/enrollimitbysemester',
            get_string('enrollimitbysemester', 'mod_booking'),
            get_string('enrollimitbysemester_desc', 'mod_booking'),
            1
        )
    );

    $courseroleids = [0 => ''];
    $allrolenames = role_get_names();
    $assignableroles = get_roles_for_contextlevels(CONTEXT_COURSE);
    foreach ($allrolenames as $value) {
        if (in_array($value->id, $assignableroles)) {
            $courseroleids[$value->id] = $value->localname;
        }
    }

    $settings->add(
        new admin_setting_configselect(
            'booking/definedresponsiblecontactrole',
            get_string('definedresponsiblecontactrole', 'mod_booking'),
            get_string('definedresponsiblecontactrole_desc', 'mod_booking'),
            0,
            $courseroleids
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/maxperuserdontcountpassed',
            get_string('maxperuserdontcountpassed', 'mod_booking'),
            get_string('maxperuserdontcountpassed_desc', 'mod_booking'),
            1
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/maxperuserdontcountcompleted',
            get_string('maxperuserdontcountcompleted', 'mod_booking'),
            get_string('maxperuserdontcountcompleted_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/maxperuserdontcountnoshow',
            get_string('maxperuserdontcountnoshow', 'mod_booking'),
            get_string('maxperuserdontcountnoshow_desc', 'mod_booking'),
            1
        )
    );
    $customfields = booking_handler::get_customfields();
    if (!empty($customfields)) {
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/maxoptionsfromcategory',
                get_string('maxoptionsfromcategory', 'mod_booking'),
                get_string('maxoptionsfromcategorydesc', 'mod_booking'),
                0
            )
        );
        $maxoptionsfromcategory = get_config('booking', 'maxoptionsfromcategory') == 1;
        if ($maxoptionsfromcategory) {
            $customfieldshortnames = [];
            foreach ($customfields as $cf) {
                $name = format_string($cf->name);
                $customfieldshortnames[$cf->shortname] = "$name ($cf->shortname)";
            }
            $settings->add(
                new admin_setting_configselect(
                    'booking/maxoptionsfromcategoryfield',
                    get_string('maxoptionsfromcategoryfield', 'mod_booking'),
                    get_string('maxoptionsfromcategoryfielddesc', 'mod_booking'),
                    '',
                    $customfieldshortnames
                )
            );
        }
    }

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/displayloginbuttonforbookingoptions',
            get_string('displayloginbuttonforbookingoptions', 'mod_booking'),
            get_string('displayloginbuttonforbookingoptions_desc', 'mod_booking'),
            1
        )
    );

    // Hide timezone strings in all dates rendered by the plugin (e.g. date-related placeholders).
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/hidetimezonesindates',
            get_string('hidetimezonesindates', 'mod_booking'),
            get_string('hidetimezonesindates_desc', 'mod_booking'),
            0
        )
    );

    $slotbookingsdisplaymodes = [
        'availableforuser' => get_string('slot_bookings_display_mode_availableforuser', 'mod_booking'),
        'bookedvscapacity' => get_string('slot_bookings_display_mode_bookedvscapacity', 'mod_booking'),
    ];
    if ($proversion) {
        // Global on/off switch for the whole slot booking feature (default on, so existing PRO
        // sites keep it). When off, slot booking is hidden everywhere: option type, prepage
        // condition, agent skill and the slot entry scripts/webservices (see slot_feature).
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/slotbookingactive',
                get_string('slotbookingactive', 'mod_booking'),
                get_string('slotbookingactive_desc', 'mod_booking'),
                1
            )
        );
        $settings->add(
            new admin_setting_configselect(
                'booking/slot_bookings_display_mode',
                get_string('slot_bookings_display_mode', 'mod_booking'),
                get_string('slot_bookings_display_mode_desc', 'mod_booking'),
                'availableforuser',
                $slotbookingsdisplaymodes
            )
        );
        $settings->add(
            new admin_setting_configselect(
                'booking/slot_custom_time_input',
                get_string('slot_custom_time_input', 'mod_booking'),
                get_string('slot_custom_time_input_desc', 'mod_booking'),
                'durationstart',
                [
                    'durationstart' => get_string('slot_custom_time_input_durationstart', 'mod_booking'),
                    'startend' => get_string('slot_custom_time_input_startend', 'mod_booking'),
                ]
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'slot_bookings_display_mode',
                get_string('slot_bookings_display_mode', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:slotbooking', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/bookonlyondetailspage',
            get_string('bookonlyondetailspage', 'mod_booking'),
            get_string('bookonlyondetailspage_desc', 'mod_booking'),
            0
        )
    );

    if (get_config('booking', 'bookonlyondetailspage')) {
        // Display of detail dots is only enabled for options bookable on detailspage.
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/showdetaildotsnextbookedalert',
                get_string('showdetaildotsnextbookedalert', 'mod_booking'),
                get_string('showdetaildotsnextbookedalert_desc', 'mod_booking'),
                0
            )
        );
    }

    // The completion column is part of the cached table definitions (cards and list views),
    // so they are purged when this setting changes.
    $showcompletionincard = new admin_setting_configcheckbox(
        'booking/showcompletionincard',
        get_string('showcompletionincard', 'mod_booking'),
        get_string('showcompletionincard_desc', 'mod_booking'),
        0
    );
    $showcompletionincard->set_updatedcallback(function () {
        cache_helper::purge_by_event('setbackfilters');
        cache_helper::purge_by_event('setbackencodedtables');
        cache_helper::purge_by_event('changesinwunderbytetable');
    });
    $settings->add($showcompletionincard);

    $coloroptions = [
        'primary' => get_string('cdo:buttoncolor:primary', 'mod_booking'),
        'secondary' => get_string('cdo:buttoncolor:secondary', 'mod_booking'),
        'success' => get_string('cdo:buttoncolor:success', 'mod_booking'),
        'warning' => get_string('cdo:buttoncolor:warning', 'mod_booking'),
        'danger' => get_string('cdo:buttoncolor:danger', 'mod_booking'),
    ];

    $settings->add(
        new admin_setting_configselect(
            'booking/loginbuttonforbookingoptionscoloroptions',
            get_string('loginbuttonforbookingoptionscoloroptions', 'mod_booking'),
            get_string('loginbuttonforbookingoptionscoloroptions_desc', 'mod_booking'),
            'primary',
            $coloroptions
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/linktomoodlecourseonbookedbutton',
            get_string('linktomoodlecourseonbookedbutton', 'mod_booking'),
            get_string('linktomoodlecourseonbookedbutton', 'mod_booking'),
            1
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/conditionsoverwritingbillboard',
            get_string('conditionsoverwritingbillboard', 'mod_booking'),
            get_string('conditionsoverwritingbillboard_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/bookonlyondetailspage',
            get_string('bookonlyondetailspage', 'mod_booking'),
            get_string('bookonlyondetailspage_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configselect(
            'booking/openbookingdetailinsametab',
            get_string('openbookingdetailinsametab', 'mod_booking'),
            get_string('openbookingdetailinsametab_desc', 'mod_booking'),
            0,
            [
                0 => get_string('openbookingdetailinsametabnewwindow', 'mod_booking'),
                1 => get_string('openbookingdetailinsametabsamewindow', 'mod_booking'),
                2 => get_string('openbookingdetailinsametabnolink', 'mod_booking'),
            ]
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/customformprefillenabled',
            get_string('customformprefillenabled', 'mod_booking'),
            get_string('customformprefillenabled_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/showbookingdetailstoall',
            get_string('showbookingdetailstoall', 'mod_booking'),
            get_string('showbookingdetailstoall_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/redirectonlogintocourse',
            get_string('redirectonlogintocourse', 'mod_booking'),
            get_string('redirectonlogintocourse_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/automaticbookingoptioncompletion',
            get_string('automaticbookingoptioncompletion', 'mod_booking'),
            get_string('automaticbookingoptioncompletion_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/bookingdebugmode',
            get_string('bookingdebugmode', 'mod_booking'),
            get_string('bookingdebugmode_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/shortcodesoff',
            get_string('shortcodesoff', 'mod_booking'),
            get_string('shortcodesoff_desc', 'mod_booking'),
            0
        )
    );
    if ($proversion) {
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/certificateon',
                get_string('certificateon', 'mod_booking'),
                get_string('certificateon_desc', 'mod_booking'),
                0,
            )
        );
        $settings->add(
            new admin_setting_configselect(
                'booking/certificateoptions',
                get_string('certificateoptions', 'mod_booking'),
                get_string('certificateoptions_desc', 'mod_booking'),
                0,
                [
                    0 => get_string('simplecertificateoption', 'mod_booking'),
                1 => get_string('certificateconditions', 'mod_booking')]
            )
        );
        if (get_config('booking', 'certificateon')) {
            $settings->add(
                new admin_setting_configcheckbox(
                    'booking/certificatemanualtrigger',
                    get_string('certificatemanualtrigger', 'mod_booking'),
                    get_string('certificatemanualtrigger_desc', 'mod_booking'),
                    0
                )
            );
        }
        if (!empty(get_config('booking', 'certificateoptions'))) {
            $settings->add(
                new admin_setting_configcheckbox(
                    'booking/issuemultiplecertificates',
                    get_string('issuemultiplecertificates', 'mod_booking'),
                    get_string('issuemultiplecertificates_desc', 'mod_booking'),
                    0
                )
            );
        }

        if (get_config('booking', 'certificateon') && get_config('booking', 'certificateoptions') == 0) {
            $settings->add(
                new admin_setting_configselect(
                    'booking/presencestatustoissuecertificate',
                    get_string('presencestatustoissuecertificate', 'mod_booking'),
                    get_string('presencestatustoissuecertificate_desc', 'mod_booking'),
                    0,
                    booking::get_possible_presences(true)
                )
            );
        }

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/usecompetencies',
                get_string('usecompetencies', 'mod_booking'),
                get_string('usecompetencies_desc', 'mod_booking'),
                0
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/restrictavailabilityforinstance',
                get_string('restrictavailabilityforinstance', 'mod_booking'),
                get_string('restrictavailabilityforinstance_desc', 'mod_booking'),
                0
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/alwaysbookanyone',
                get_string('alwaysbookanyone', 'mod_booking'),
                get_string('alwaysbookanyone_desc', 'mod_booking'),
                0
            )
        );

        $settings->add(
            new admin_setting_configselect(
                'booking/bookotherusersavailability',
                get_string('bookotherusersavailability', 'mod_booking'),
                get_string('bookotherusersavailability_desc', 'mod_booking'),
                MOD_BOOKING_BOOKOTHERUSERS_COND_IGNORE,
                [
                    MOD_BOOKING_BOOKOTHERUSERS_COND_IGNORE =>
                        get_string('bookotherusersavailability:ignore', 'mod_booking'),
                    MOD_BOOKING_BOOKOTHERUSERS_COND_WARN =>
                        get_string('bookotherusersavailability:warn', 'mod_booking'),
                    MOD_BOOKING_BOOKOTHERUSERS_COND_BLOCK =>
                        get_string('bookotherusersavailability:block', 'mod_booking'),
                ]
            )
        );

        $conditionsdashboardurl = new moodle_url('/mod/booking/availabilityconditions.php');
        $conditionsheadingdesc = get_string('conditionssettings_desc', 'mod_booking') .
            '<br>' . get_string('conditionssettingslinkdashboard', 'mod_booking', $conditionsdashboardurl->out(false));
        $conditionssettings->add(
            new admin_setting_heading(
                'conditionsheadnig',
                get_string('conditionssettings', 'mod_booking') . " " . get_string('badge:pro', 'mod_booking'),
                $conditionsheadingdesc
            )
        );

        $conditionssettings->add(
            new admin_setting_configcheckbox(
                'booking/conditionwarningatbottom',
                get_string('conditionwarningatbottom', 'mod_booking'),
                get_string('conditionwarningatbottom_desc', 'mod_booking'),
                0
            )
        );

        // Use SQL for availability conditions.
        $conditionssettings->add(
            new admin_setting_configcheckbox(
                'booking/usesqlfilteravailability',
                get_string('usesqlfilteravailability', 'mod_booking'),
                get_string('usesqlfilteravailability_desc', 'mod_booking'),
                0
            )
        );
        $conditionssettings->add(
            new admin_setting_configcheckbox(
                'booking/sqlfilterbookingtimeonlypast',
                get_string('sqlfilterbookingtimeonlypast', 'mod_booking'),
                get_string('sqlfilterbookingtimeonlypast_desc', 'mod_booking'),
                0
            )
        );

        $defaultnooverlappingoptions = [
            MOD_BOOKING_COND_OVERLAPPING_HANDLING_EMPTY => get_string('defaultnooverlappingoncreate:disabled', 'mod_booking'),
            MOD_BOOKING_COND_OVERLAPPING_HANDLING_WARN  => get_string('defaultnooverlappingoncreate:warning', 'mod_booking'),
            MOD_BOOKING_COND_OVERLAPPING_HANDLING_BLOCK => get_string('defaultnooverlappingoncreate:blocking', 'mod_booking'),
        ];
        $conditionssettings->add(
            new admin_setting_configselect(
                'booking/defaultnooverlappingoncreate',
                get_string('defaultnooverlappingoncreate', 'mod_booking'),
                get_string('defaultnooverlappingoncreate_desc', 'mod_booking'),
                MOD_BOOKING_COND_OVERLAPPING_HANDLING_EMPTY,
                $defaultnooverlappingoptions
            )
        );

        $enrolmultipleusersformmodeoptions = [
            MOD_BOOKING_ENROLMULTIPLEUSERS_CHECKBOX =>
                get_string('enrolmultipleusersformmode:checkbox', 'mod_booking'),
            MOD_BOOKING_ENROLMULTIPLEUSERS_ALSOBOOKMYSELF =>
                get_string('enrolmultipleusersformmode:alsobookmyself', 'mod_booking'),
            MOD_BOOKING_ENROLMULTIPLEUSERS_DONOTBOOKMYSELF =>
                get_string('enrolmultipleusersformmode:donotbookmyself', 'mod_booking'),
        ];
        $conditionssettings->add(
            new admin_setting_configselect(
                'booking/enrolmultipleusersformmode',
                get_string('enrolmultipleusersformmode', 'mod_booking'),
                get_string('enrolmultipleusersformmode_desc', 'mod_booking'),
                MOD_BOOKING_ENROLMULTIPLEUSERS_CHECKBOX,
                $enrolmultipleusersformmodeoptions
            )
        );

        // Developer note:
        // If you add new condition-specific admin settings in this section,
        // also add/update the matching link mapping in
        // mod/booking/availabilityconditions.php ($conditionsettingsanchors)
        // so the "Specific Settings" column points to the correct setting anchor.
        $conditionssettings->add(
            new admin_setting_configcheckbox(
                'booking/bookingtimerelativeenabled',
                get_string('bookingtimerelativeenabled', 'mod_booking'),
                get_string('bookingtimerelativeenabled_desc', 'mod_booking'),
                0
            )
        );
        // Opening time settings.
        $conditionssettings->add(
            new admin_setting_configcheckbox(
                'booking/bookingopeningtimerelativeautoapply',
                get_string('bookingopeningtimerelativeautoapply', 'mod_booking'),
                get_string('bookingopeningtimerelativeautoapply_desc', 'mod_booking'),
                0 // Auto-apply is turned off by default.
            )
        );
        $conditionssettings->hide_if(
            'booking/bookingopeningtimerelativeautoapply',
            'booking/bookingtimerelativeenabled',
            'eq',
            0
        );
        $conditionssettings->add(
            new admin_setting_configduration(
                'booking/bookingtimerelativedefaultopeningduration',
                get_string('bookingtimerelativedefaultopeningduration', 'mod_booking'),
                get_string('bookingtimerelativedefaultopeningduration_desc', 'mod_booking'),
                86400 * 7 // Default: Booking possible starting 7 days before the event.
            )
        );
        $conditionssettings->hide_if(
            'booking/bookingtimerelativedefaultopeningduration',
            'booking/bookingtimerelativeenabled',
            'eq',
            0
        );
        $conditionssettings->add(
            new admin_setting_configselect(
                'booking/bookingtimerelativedefaultopeningbeforeafter',
                get_string('bookingtimerelativedefaultopeningbeforeafter', 'mod_booking'),
                get_string('bookingtimerelativedefaultopeningbeforeafter_desc', 'mod_booking'),
                1,
                [
                    1 => get_string('before', 'mod_booking'),
                    -1 => get_string('after', 'mod_booking'),
                ]
            )
        );
        $conditionssettings->hide_if(
            'booking/bookingtimerelativedefaultopeningbeforeafter',
            'booking/bookingtimerelativeenabled',
            'eq',
            0
        );
        $bookingtimerelativepossibledatefields = [
            'coursestarttime' => get_string('bookingoptionstart', 'mod_booking'),
            'courseendtime' => get_string('bookingoptionend', 'mod_booking'),
        ];
        $conditionssettings->add(
            new admin_setting_configselect(
                'booking/bookingtimerelativedefaultopeningdatefield',
                get_string('bookingtimerelativedefaultopeningdatefield', 'mod_booking'),
                get_string('bookingtimerelativedefaultopeningdatefield_desc', 'mod_booking'),
                'coursestarttime',
                $bookingtimerelativepossibledatefields
            )
        );
        $conditionssettings->hide_if(
            'booking/bookingtimerelativedefaultopeningdatefield',
            'booking/bookingtimerelativeenabled',
            'eq',
            0
        );
        // Closing time settings.
        $conditionssettings->add(
            new admin_setting_configcheckbox(
                'booking/bookingclosingtimerelativeautoapply',
                get_string('bookingclosingtimerelativeautoapply', 'mod_booking'),
                get_string('bookingclosingtimerelativeautoapply_desc', 'mod_booking'),
                0 // Auto-apply is turned off by default.
            )
        );
        $conditionssettings->hide_if(
            'booking/bookingclosingtimerelativeautoapply',
            'booking/bookingtimerelativeenabled',
            'eq',
            0
        );
        $conditionssettings->add(
            new admin_setting_configduration(
                'booking/bookingtimerelativedefaultclosingduration',
                get_string('bookingtimerelativedefaultclosingduration', 'mod_booking'),
                get_string('bookingtimerelativedefaultclosingduration_desc', 'mod_booking'),
                86400 // Default: Booking possible until 1 day before the event.
            )
        );
        $conditionssettings->hide_if(
            'booking/bookingtimerelativedefaultclosingduration',
            'booking/bookingtimerelativeenabled',
            'eq',
            0
        );
        $conditionssettings->add(
            new admin_setting_configselect(
                'booking/bookingtimerelativedefaultclosingbeforeafter',
                get_string('bookingtimerelativedefaultclosingbeforeafter', 'mod_booking'),
                get_string('bookingtimerelativedefaultclosingbeforeafter_desc', 'mod_booking'),
                1,
                [
                    1 => get_string('before', 'mod_booking'),
                    -1 => get_string('after', 'mod_booking'),
                ]
            )
        );
        $conditionssettings->hide_if(
            'booking/bookingtimerelativedefaultclosingbeforeafter',
            'booking/bookingtimerelativeenabled',
            'eq',
            0
        );
        $conditionssettings->add(
            new admin_setting_configselect(
                'booking/bookingtimerelativedefaultclosingdatefield',
                get_string('bookingtimerelativedefaultclosingdatefield', 'mod_booking'),
                get_string('bookingtimerelativedefaultclosingdatefield_desc', 'mod_booking'),
                'coursestarttime',
                $bookingtimerelativepossibledatefields
            )
        );
        $conditionssettings->hide_if(
            'booking/bookingtimerelativedefaultclosingdatefield',
            'booking/bookingtimerelativeenabled',
            'eq',
            0
        );

        // Entry tickets (PRO), built on tool_certificate. Kept in a section of its own, after the
        // general settings, so that no general setting is shown as part of it.
        $settings->add(new admin_setting_heading(
            'booking/bookingticketheading',
            get_string('bookingticketheading', 'mod_booking') . ' ' . get_string('badge:pro', 'mod_booking')
                . ' ' . get_string('badge:booking10', 'mod_booking'),
            get_string('bookingticketheading_desc', 'mod_booking')
        ));
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/bookingticketon',
                get_string('bookingticketon', 'mod_booking'),
                get_string('bookingticketon_desc', 'mod_booking'),
                0
            )
        );
        if (get_config('booking', 'bookingticketon')) {
            // The ticket design itself is chosen per booking option, in the "Ticketing" section
            // of the option form. Only site wide entry-control behaviour is configured here.
            if (class_exists('tool_certificate\\template')) {
                $templatename = get_string('tickettemplatename', 'mod_booking');
                if (\tool_certificate\template::find_by_name($templatename)) {
                    $templatehtml = get_string('bookingticketcreatetemplatedone', 'mod_booking', $templatename);
                } else {
                    $templatehtml = html_writer::link(
                        new moodle_url('/mod/booking/createtickettemplate.php', ['sesskey' => sesskey()]),
                        get_string('bookingticketcreatetemplatebutton', 'mod_booking'),
                        ['class' => 'btn btn-secondary']
                    );
                }
                $settings->add(
                    new admin_setting_description(
                        'booking/bookingticketcreatetemplate',
                        get_string('bookingticketcreatetemplate', 'mod_booking'),
                        get_string('bookingticketcreatetemplate_desc', 'mod_booking') . '<br>' . $templatehtml
                    )
                );
            }
            $settings->add(
                new admin_setting_configselect(
                    'booking/bookingticketcheckinstatus',
                    get_string('bookingticketcheckinstatus', 'mod_booking'),
                    get_string('bookingticketcheckinstatus_desc', 'mod_booking'),
                    MOD_BOOKING_PRESENCE_STATUS_CHECKEDIN,
                    booking::get_array_of_possible_presence_statuses()
                )
            );
            // Presence status the tracker counts per date: scanned dates only show up in the
            // "presence count" column when it equals the check-in status.
            $checkinstatus = \mod_booking\local\ticket\ticket_manager::get_checkin_status();
            $countedstatus = (int) get_config('booking', 'bookingstrackerpresencecountervaluetocount');
            if (optiondate_level::presence_counter_enabled() && $countedstatus !== $checkinstatus) {
                $settings->add(
                    new admin_setting_description(
                        'booking/bookingticketcounterhint',
                        '',
                        html_writer::div(get_string('bookingticketcounterhint', 'mod_booking'), 'alert alert-warning')
                    )
                );
            }
            $settings->add(
                new admin_setting_configmultiselect(
                    'booking/bookingticketidentityfields',
                    get_string('bookingticketidentityfields', 'mod_booking'),
                    get_string('bookingticketidentityfields_desc', 'mod_booking'),
                    ['picture', 'fullname'],
                    \mod_booking\local\ticket\ticket_manager::get_identity_field_choices()
                )
            );
            $settings->add(
                new admin_setting_configcheckbox(
                    'booking/bookingticketserialscan',
                    get_string('bookingticketserialscan', 'mod_booking'),
                    get_string('bookingticketserialscan_desc', 'mod_booking'),
                    1
                )
            );
            $settings->add(
                new admin_setting_configtext(
                    'booking/bookingticketduplicatewindow',
                    get_string('bookingticketduplicatewindow', 'mod_booking'),
                    get_string('bookingticketduplicatewindow_desc', 'mod_booking'),
                    5,
                    PARAM_INT
                )
            );
        }

        // PRO feature: Favorites toggle.
        $settings->add(
            new admin_setting_heading(
                'enablefavoritestoggleheading',
                get_string('enablefavoritestoggle', 'mod_booking') . " " . get_string('badge:pro', 'mod_booking'),
                get_string('enablefavoritestoggle_desc', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/enablefavoritestoggle',
                get_string('enablefavoritestoggle', 'mod_booking'),
                '',
                0
            )
        );

        // PRO feature: "What's new" tab.
        $settings->add(
            new admin_setting_heading(
                'tabwhatsnewheading',
                get_string('tabwhatsnew', 'mod_booking') . " " . get_string('badge:pro', 'mod_booking'),
                get_string('tabwhatsnew_desc', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/tabwhatsnew',
                get_string('tabwhatsnew', 'mod_booking'),
                '',
                0
            )
        );
        $tabwhatsnewdaysarr = array_combine(range(0, 365), array_map('strval', range(0, 365)));
        $settings->add(
            new admin_setting_configselect(
                'booking/tabwhatsnewdays',
                get_string('tabwhatsnewdays', 'mod_booking'),
                get_string('tabwhatsnewdays_desc', 'mod_booking'),
                30,
                $tabwhatsnewdaysarr
            )
        );
        // PRO feature: Teacher settings.
        $settings->add(
            new admin_setting_heading(
                'teachersettings',
                get_string('teachersettings', 'mod_booking'),
                get_string('teachersettings_desc', 'mod_booking')
            )
        );
        // Reduce teachers selection to those with a specific user profile field.
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/selectteacherswithprofilefieldonly',
                get_string('selectteacherswithprofilefieldonly', 'mod_booking'),
                get_string('selectteacherswithprofilefieldonlydesc', 'mod_booking'),
                0
            )
        );
        if (get_config('booking', 'selectteacherswithprofilefieldonly')) {
            // Custom user profile field which defines teachers of booking options.
            $settings->add(
                new admin_setting_configselect(
                    'booking/selectteacherswithprofilefieldonlyfield',
                    get_string('selectteacherswithprofilefieldonlyfield', 'mod_booking'),
                    '',
                    0,
                    $userprofilefieldsarray
                )
            );
            // Value of custom user profile field. Can also be a list of comma-separated values.
            $settings->add(
                new admin_setting_configtext(
                    'booking/selectteacherswithprofilefieldonlyvalue',
                    get_string('selectteacherswithprofilefieldonlyvalue', 'mod_booking'),
                    get_string('selectteacherswithprofilefieldonlyvaluedesc', 'mod_booking'),
                    '',
                    PARAM_TEXT
                )
            );
        }

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/teacherslinkonteacher',
                get_string('teacherslinkonteacher', 'mod_booking'),
                get_string('teacherslinkonteacher_desc', 'mod_booking'),
                1
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/teachersnologinrequired',
                get_string('teachersnologinrequired', 'mod_booking'),
                get_string('teachersnologinrequired_desc', 'mod_booking'),
                0
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/reportrequirecourselogin',
                get_string('reportrequirecourselogin', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
                get_string('reportrequirecourselogin_desc', 'mod_booking'),
                1
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/editoptionsrequirecourselogin',
                get_string('editoptionsrequirecourselogin', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
                get_string('editoptionsrequirecourselogin_desc', 'mod_booking'),
                1
            )
        );
        $settings->add(
            new admin_setting_configtext(
                'booking/editoptionsreturnurl',
                get_string('editoptionsreturnurl', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
                get_string('editoptionsreturnurl_desc', 'mod_booking'),
                '',
                PARAM_LOCALURL
            )
        );
        $settings->hide_if(
            'booking/editoptionsreturnurl',
            'booking/editoptionsrequirecourselogin',
            'checked'
        );
        $optionformfallbackchoices = ['' => get_string('none')];
        foreach (optionformconfig_info::CAPABILITIES as $capability) {
            $optionformfallbackchoices[$capability] = get_string($capability, 'mod_booking');
        }
        $settings->add(
            new admin_setting_configselect(
                'booking/optionformfallbackcapability',
                get_string('optionformfallbackcapability', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
                get_string('optionformfallbackcapability_desc', 'mod_booking'),
                '',
                $optionformfallbackchoices
            )
        );
        $records = $DB->get_records_sql("SELECT b.id, b.name FROM {booking} b ORDER BY b.name");
        if (empty($records)) {
            $bookinginstances[0] = get_string('nobookinginstancesexist', 'mod_booking');
        } else {
            $bookinginstances[0] = get_string('noselection', 'mod_booking');
            foreach ($records as $record) {
                $bookinginstances[$record->id] = "$record->name ($record->id)";
            }
        }
        $settings->add(
            new admin_setting_configmultiselect(
                'booking/allteacherspagebookinginstances',
                get_string('allteacherspagebookinginstances', 'mod_booking'),
                '',
                [0],
                $bookinginstances
            )
        );
        $settings->add(
            new admin_setting_configmultiselect(
                'booking/teacherpageshiddenbookingids',
                get_string('teacherpageshiddenbookingids', 'mod_booking'),
                '',
                [0],
                $bookinginstances
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/teachersshowemails',
                get_string('teachersshowemails', 'mod_booking'),
                get_string('teachersshowemails_desc', 'mod_booking'),
                0
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/bookedteachersshowemails',
                get_string('bookedteachersshowemails', 'mod_booking'),
                get_string('bookedteachersshowemails_desc', 'mod_booking'),
                0
            )
        );
        $settings->add(
            new admin_setting_configselect(
                'booking/teacherpagevisibilitymode',
                get_string('teacherpagevisibilitymode', 'mod_booking'),
                get_string('teacherpagevisibilitymode_desc', 'mod_booking'),
                MOD_BOOKING_VISIBILITY_OVERRIDE_DEFAULT,
                [
                    MOD_BOOKING_VISIBILITY_OVERRIDE_DEFAULT => get_string('teacherpagevisibilitymode:default', 'mod_booking'),
                    MOD_BOOKING_VISIBILITY_OVERRIDE_FULLYINVISIBLE =>
                        get_string('teacherpagevisibilitymode:fullyinvisible', 'mod_booking'),
                    MOD_BOOKING_VISIBILITY_OVERRIDE_DIRECTLINKONLY =>
                        get_string('teacherpagevisibilitymode:directlinkonly', 'mod_booking'),
                    MOD_BOOKING_VISIBILITY_OVERRIDE_BOTH => get_string('teacherpagevisibilitymode:both', 'mod_booking'),
                ]
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/teachersallowmailtobookedusers',
                get_string('teachersallowmailtobookedusers', 'mod_booking'),
                get_string('teachersallowmailtobookedusers_desc', 'mod_booking'),
                0
            )
        );

        $settings->add(
            new admin_setting_configselect(
                'booking/definedteacherrole',
                get_string('definedteacherrole', 'mod_booking'),
                get_string('definedteacherrole_desc', 'mod_booking'),
                0,
                $courseroleids
            )
        );
        $conditionssettings->add(
            new admin_setting_heading(
                'selectusersheading',
                get_string('bocondselectusers', 'mod_booking'),
                ''
            )
        );
        $conditionssettings->add(
            new admin_setting_configcheckbox(
                'booking/selectusersremoveafterbooking',
                get_string('selectusersremoveafterbooking', 'mod_booking'),
                get_string('selectusersremoveafterbooking_desc', 'mod_booking'),
                0
            )
        );
    } else {
        $conditionssettings->add(
            new admin_setting_heading(
                'conditionsheadnig',
                get_string('conditionssettings', 'mod_booking') . " " . get_string('badge:pro', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:conditionssettings', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_heading(
                'enablefavoritestoggleheading',
                get_string('enablefavoritestoggle', 'mod_booking') . " " . get_string('badge:pro', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:enablefavoritestoggle', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_heading(
                'tabwhatsnew',
                get_string('tabwhatsnew', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:tabwhatsnew', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_heading(
                'teachersettings',
                get_string('teachersettings', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:teachers', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // Bookings tracker (report2.php) - a regular feature, always active
    // (access is controlled purely by capabilities).
    $settings->add(
        new admin_setting_heading(
            'bookingstrackerheading',
            get_string('bookingstracker', 'mod_booking'),
            ""
        )
    );
    // Links to the booked users lead to the Bookings tracker instead of "Manage bookings" (report.php).
    // New installations use the Bookings tracker; upgrades keep what the site had activated (see db/upgrade.php).
    $bookingstrackerdefault = new admin_setting_configcheckbox(
        'booking/bookingstrackerdefault',
        get_string('bookingstrackerdefault', 'mod_booking'),
        get_string('bookingstrackerdefault_desc', 'mod_booking'),
        1
    );
    $bookingstrackerdefault->set_updatedcallback(function () {
        responses_url::purge_caches();
    });
    $settings->add($bookingstrackerdefault);
    // Switches off the level of a single date (optiondate) in the Bookings tracker: presence is then only
    // tracked for the whole booking option. Not ticked by default, so the Bookings tracker keeps all levels.
    $disableoptiondatelevel = new admin_setting_configcheckbox(
        'booking/' . optiondate_level::SETTING,
        get_string('bookingstrackerdisableoptiondatelevel', 'mod_booking'),
        get_string('bookingstrackerdisableoptiondatelevel_desc', 'mod_booking'),
        0
    );
    // The tables of the Bookings tracker are cached with their columns (presence counter).
    $disableoptiondatelevel->set_updatedcallback(function () {
        responses_url::purge_caches();
    });
    $settings->add($disableoptiondatelevel);
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/bookingstrackerpresencecounter',
            get_string('bookingstrackerpresencecounter', 'mod_booking'),
            get_string('bookingstrackerpresencecounter_desc', 'mod_booking'),
            0
        )
    );
    // The presence counter counts the presences of the dates, so it needs the level of a date.
    $settings->hide_if(
        'booking/bookingstrackerpresencecounter',
        'booking/' . optiondate_level::SETTING,
        'checked'
    );
    $settings->add(
        new admin_setting_configselect(
            'booking/bookingstrackerpresencecountervaluetocount',
            get_string('bookingstrackerpresencecountervaluetocount', 'mod_booking'),
            get_string('bookingstrackerpresencecountervaluetocount_desc', 'mod_booking'),
            0,
            booking::get_possible_presences(true)
        )
    );
    $settings->hide_if(
        'booking/bookingstrackerpresencecountervaluetocount',
        'booking/' . optiondate_level::SETTING,
        'checked'
    );
    $settings->add(
        new admin_setting_configselect(
            'booking/bookingstrackermessagesender',
            get_string('bookingstrackermessagesender', 'mod_booking'),
            get_string('bookingstrackermessagesender_desc', 'mod_booking'),
            0,
            [
                0 => get_string('bookingstrackermessagesender:bookingmanager', 'mod_booking'),
                1 => get_string('bookingstrackermessagesender:currentuser', 'mod_booking'),
            ]
        )
    );
    // Transfer users modal: default state of the checkbox "Only future booking options" of the target option
    // search. The checkbox itself always stays free to choose.
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/transferonlyfuture',
            get_string('transferonlyfutureglobal', 'mod_booking'),
            get_string('transferonlyfutureglobal_desc', 'mod_booking'),
            0
        )
    );

    // PRO feature: Workflow confirmation settings.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'approvalsettingsheader',
                get_string('approvalsettings', 'mod_booking'),
                get_string('approvalsettings_desc', 'mod_booking'),
            )
        );

        // Checkbox: Use confirmation workflow header.
        $settings->add(new admin_setting_configcheckbox(
            'booking/useconfirmationworkflowheader',
            get_string('useconfirmationworkflowheader', 'mod_booking'),
            get_string('useconfirmationworkflowheader_desc', 'mod_booking'),
            0 // Default: off.
        ));
    } else {
        $settings->add(
            new admin_setting_heading(
                'tabwhatsnew',
                get_string('tabwhatsnew', 'mod_booking') . " " . get_string('badge:pro', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:tabwhatsnew', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );

         $settings->add(
             new admin_setting_heading(
                 'approvalsettings',
                 get_string('approvalsettings', 'mod_booking') . " " . get_string('badge:pro', 'mod_booking'),
                 get_string('prolicensefeatures', 'mod_booking') .
                 get_string('profeatures:approval', 'mod_booking') .
                 get_string('infotext:prolicensenecessary', 'mod_booking')
             )
         );
    }

    // PRO feature: Cancellation settings.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'pollurltemplateheading',
                get_string('pollurltemplateheading', 'mod_booking'),
                ''
            )
        );

        $description = htmlcomponents::render_bootstrap_collapsible(
            get_string('pollurltemplate_desc', 'mod_booking'),
            trim(placeholders_info::return_list_of_placeholders(MOD_BOOKING_PLACEHOLDERS_POLLURL))
        );

        $settings->add(
            new admin_setting_configtext(
                'booking/pollurltemplate',
                get_string('pollurltemplate', 'mod_booking'),
                trim($description), // HTML will render correctly.
                '',
                PARAM_RAW
            )
        );

        $settings->add(
            new admin_setting_configtext(
                'booking/pollurlteacherstemplate',
                get_string('pollurlteacherstemplate', 'mod_booking'),
                trim($description), // HTML will render correctly.
                '',
                PARAM_RAW
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'pollurltemplateheading',
                get_string('pollurltemplateheading', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:pollurltemplateheading', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // PRO feature: Cancellation settings.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'cancellationsettings',
                get_string('cancellationsettings', 'mod_booking'),
                ''
            )
        );

        // Calculate canceluntil from chosen date field.
        $canceldependentonarr = [
            'coursestarttime' => get_string('cdo:coursestarttime', 'mod_booking'),
            'semesterstart' => get_string('cdo:semesterstart', 'mod_booking'),
            'bookingopeningtime' => get_string('cdo:bookingopeningtime', 'mod_booking'),
            'bookingclosingtime' => get_string('cdo:bookingclosingtime', 'mod_booking'),
        ];
        $settings->add(
            new admin_setting_configselect(
                'booking/canceldependenton',
                get_string('canceldependenton', 'mod_booking'),
                get_string('canceldependenton_desc', 'mod_booking'),
                'coursestarttime',
                $canceldependentonarr
            )
        );
        $settings->add(
            new admin_setting_configtext(
                'booking/coolingoffperiod',
                get_string('coolingoffperiod', 'mod_booking'),
                get_string('coolingoffperiod_desc', 'mod_booking'),
                0,
                PARAM_INT
            )
        );

        $canceloptions = [
            MOD_BOOKING_CANCANCELBOOK_ABSOLUTE => get_string('cancancelbookabsolute', 'mod_booking'),
            MOD_BOOKING_CANCANCELBOOK_RELATIVE => get_string('cancancelbookrelativedesc', 'mod_booking'),
            MOD_BOOKING_CANCANCELBOOK_UNLIMITED => get_string('cancancelbookunlimited', 'mod_booking'),
        ];
        $settings->add(
            new admin_setting_configselect(
                'booking/defaultcanceldate',
                get_string('defaultcanceldate', 'mod_booking'),
                get_string('defaultcanceldate_desc', 'mod_booking'),
                0,
                $canceloptions
            )
        );

        // Slot booking: ultimate default for the relative per-slot move/cancel deadline (minutes,
        // signed: positive = before slot start, 0 = until start, negative = after start). Instance
        // and option settings override this.
        $settings->add(
            new admin_setting_configtext(
                'booking/slot_change_deadline_minutes',
                get_string('slot_change_deadline_minutes', 'mod_booking'),
                get_string('slot_change_deadline_minutes_desc', 'mod_booking'),
                0,
                PARAM_INT
            )
        );
        // Slot booking: site default for the minimum notice before slot start for new bookings
        // (minutes, 0 = none). Booking instances and options can override this.
        $settings->add(
            new admin_setting_configtext(
                'booking/slot_booking_notice_minutes',
                get_string('slot_booking_notice_minutes', 'mod_booking'),
                get_string('slot_booking_notice_minutes_desc', 'mod_booking'),
                0,
                PARAM_INT
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'cancellationsettings',
                get_string('cancellationsettings', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:cancellationsettings', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // Pro feature: Overbooking of booking options.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'allowoverbookingheader',
                get_string('allowoverbookingheader', 'mod_booking'),
                get_string('allowoverbookingheader_desc', 'mod_booking')
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/allowoverbooking',
                get_string('allowoverbooking', 'mod_booking'),
                '',
                0
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'allowoverbookingheader',
                get_string('allowoverbookingheader', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:overbooking', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // PRO feature: Unenrol users without access.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'unenroluserswithoutaccessheader',
                get_string('unenroluserswithoutaccess', 'mod_booking') . " " . get_string('badge:pro', 'mod_booking'),
                get_string('unenroluserswithoutaccessheader_desc', 'mod_booking')
            )
        );
        // Additional safety, only after activation of the first checkbox, the second one will be shown.
        $unenroluserswithoutaccessareyousure = new admin_setting_configcheckbox(
            'booking/unenroluserswithoutaccessareyousure',
            get_string('unenroluserswithoutaccessareyousure', 'mod_booking'),
            get_string('unenroluserswithoutaccessareyousure_desc', 'mod_booking'),
            0
        );
        $settings->add($unenroluserswithoutaccessareyousure);
        if (get_config('booking', 'unenroluserswithoutaccessareyousure')) {
            // Unenrol users without access.
            $unenroluserswithoutaccess = new admin_setting_configcheckbox(
                'booking/unenroluserswithoutaccess',
                get_string('unenroluserswithoutaccess', 'mod_booking'),
                get_string('unenroluserswithoutaccess_desc', 'mod_booking'),
                0
            );
            // Make sure, we immediately start this task when the checkbox is activated.
            $unenroluserswithoutaccess->set_updatedcallback(function () {
                if (
                    // For safety, we check for both settings.
                    get_config('booking', 'unenroluserswithoutaccessareyousure')
                    && get_config('booking', 'unenroluserswithoutaccess')
                ) {
                    // This will create tasks for ALL affected booking answers (system-wide).
                    checkanswers::create_bookinganswers_check_tasks(
                        context_system::instance()->id, // System context, so everywhere.
                        checkanswers::CHECK_ALL,
                        checkanswers::ACTION_DELETE,
                        0 // Do it for all users.
                    );
                }
            });
            $settings->add($unenroluserswithoutaccess);
        }
    } else {
        $settings->add(
            new admin_setting_heading(
                'unenroluserswithoutaccessheader',
                get_string('unenroluserswithoutaccess', 'mod_booking') . " " . get_string('badge:pro', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:unenroluserswithoutaccess', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // PRO feature: Automatic creation of Moodle course.
    if ($proversion) {
        /* Booking option custom field to be used as course category
        for automatically created courses. */
        $settings->add(
            new admin_setting_heading(
                'newcoursecategorycfieldheading',
                get_string('automaticcoursecreation', 'mod_booking'),
                ''
            )
        );
        $coursecategoryarray = $customfieldsarray;
        $coursecategoryarray['currentcategory'] = get_string('currentcategory', 'mod_booking');
        $settings->add(
            new admin_setting_configselect(
                'booking/newcoursecategorycfield',
                get_string('newcoursecategorycfield', 'mod_booking'),
                get_string('newcoursecategorycfielddesc', 'mod_booking'),
                "-1",
                $coursecategoryarray
            )
        );

        $sql = "SELECT DISTINCT t.id, t.name
        FROM {tag} t
        LEFT JOIN {tag_instance} ti ON t.id=ti.tagid
        WHERE ti.component=:component AND ti.itemtype=:itemtype AND t.isstandard=1";

        $params = [
            'component' => 'core',
            'itemtype' => 'course',
        ];

        $records = $DB->get_records_sql($sql, $params);
        $options = [0 => 'notags'];
        foreach ($records as $record) {
            $options[$record->id] = $record->name;
        }
        $settings->add(
            new admin_setting_configmultiselect(
                'booking/templatetags',
                get_string('choosetags', 'mod_booking'),
                get_string('choosetags_desc', 'mod_booking'),
                [],
                $options
            )
        );

        // phpcs:disable
        // $settings->add(
        //     new admin_setting_configcheckbox('booking/usecoursecategorytemplates',
        //             get_string('usecoursecategorytemplates', 'mod_booking'),
        //             get_string('usecoursecategorytemplates_desc', 'mod_booking'), 0));

        // $settings->add(
        //     new admin_setting_configtext('booking/templatecategoryname',
        //         get_string('templatecategoryname', 'mod_booking'),
        //         get_string('templatecategoryname_desc', 'mod_booking'), '', PARAM_TEXT));
        // phpcs:enable
    } else {
        $settings->add(
            new admin_setting_heading(
                'newcoursecategorycfieldheading',
                get_string('automaticcoursecreation', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:automaticcoursecreation', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // PRO-Feature: Self-learning courses - Booking options with fixed duration.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'selflearningcoursesettingsheader',
                get_string('selflearningcoursesettingsheader', 'mod_booking'),
                get_string('selflearningcoursesettingsheaderdesc', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/selflearningcourseactive',
                get_string('selflearningcourseactive', 'mod_booking'),
                '',
                0
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/selflearningcoursehideduration',
                get_string('selflearningcoursehideduration', 'mod_booking'),
                '',
                0
            )
        );
        $settings->add(
            new admin_setting_configtext(
                'booking/selflearningcourselabel',
                get_string('selflearningcourselabel', 'mod_booking'),
                get_string('selflearningcourselabeldesc', 'mod_booking'),
                ''
            )
        );
        $selflearnshortcodeoptions = [
            0 => get_string('selflearncoursesnotdisplayed', 'mod_booking'),
            1 => get_string('selflearncoursessortingdateinfuture', 'mod_booking'),
            2 => get_string('selflearncoursesall', 'mod_booking'),
        ];
        $settings->add(
            new admin_setting_configselect(
                'booking/selflearningcoursedisplayinshortcode',
                get_string('selflearningcoursedisplayinshortcode', 'mod_booking'),
                get_string('selflearningcoursedisplayinshortcodedesc', 'mod_booking'),
                1,
                $selflearnshortcodeoptions
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'selflearningcoursesettingsheader',
                get_string('selflearningcoursesettingsheader', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:selflearningcourse', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // Waiting list settings.
    $settings->add(
        new admin_setting_heading(
            'waitinglistheader',
            get_string('waitinglistheader', 'mod_booking'),
            get_string('waitinglistheader_desc', 'mod_booking')
        )
    );

    $waitinglistshowplaceonwaitinglist = new admin_setting_configcheckbox(
        'booking/waitinglistshowplaceonwaitinglist',
        get_string('waitinglistshowplaceonwaitinglist', 'mod_booking'),
        get_string('waitinglistshowplaceonwaitinglistinfo', 'mod_booking'),
        0
    );
    $waitinglistshowplaceonwaitinglist->set_updatedcallback(function () {
        cache_helper::purge_by_event('setbackencodedtables');
        cache_helper::purge_by_event('changesinwunderbytetable');
    });
    $settings->add($waitinglistshowplaceonwaitinglist);

    $waitinglistsortonlyinoption = new admin_setting_configcheckbox(
        'booking/waitinglistsortonlyinoption',
        get_string('waitinglistsortonlyinoption', 'mod_booking'),
        get_string('waitinglistsortonlyinoption_desc', 'mod_booking'),
        0
    );
    $waitinglistsortonlyinoption->set_updatedcallback(function () {
        cache_helper::purge_by_event('setbackencodedtables');
        cache_helper::purge_by_event('changesinwunderbytetable');
    });
    $settings->add($waitinglistsortonlyinoption);

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/turnoffwaitinglist',
            get_string('turnoffwaitinglist', 'mod_booking'),
            get_string('turnoffwaitinglist_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/turnoffwaitinglistaftercoursestart',
            get_string('turnoffwaitinglistaftercoursestart', 'mod_booking'),
            '',
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/keepusersbookedonreducingmaxanswers',
            get_string('keepusersbookedonreducingmaxanswers', 'mod_booking'),
            get_string('keepusersbookedonreducingmaxanswers_desc', 'mod_booking'),
            1
        )
    );

    // Notification list settings.
    $settings->add(
        new admin_setting_heading(
            'notificationlist',
            get_string('notificationlist', 'mod_booking'),
            get_string('notificationlistdesc', 'mod_booking')
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/usenotificationlist',
            get_string('usenotificationlist', 'mod_booking'),
            '',
            0
        )
    );
    $shownotificationlistplaces = new admin_setting_configcheckbox(
        'booking/shownotificationlistplaces',
        get_string('shownotificationlistplaces', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
        get_string('shownotificationlistplaces_desc', 'mod_booking'),
        0
    );
    $shownotificationlistplaces->set_updatedcallback(function () {
        cache_helper::purge_by_event('setbackencodedtables');
        cache_helper::purge_by_event('changesinwunderbytetable');
        cache_helper::purge_by_event('setbackoptionsanswers');
    });
    $settings->add($shownotificationlistplaces);

    // Rules settings.
    $url = new moodle_url('/mod/booking/edit_rules.php');
    $linktorules = $url->out();
    $settings->add(
        new admin_setting_heading(
            'rulessettings',
            get_string('rulessettings', 'mod_booking'),
            get_string('rulessettingsdesc', 'mod_booking', $linktorules)
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/sendmessagesforinvisibleoptions',
            get_string('sendmessagesforinvisibleoptions', 'mod_booking'),
            get_string('sendmessagesforinvisibleoptions_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/bookingruletemplatesactive',
            get_string('bookingruletemplatesactive', 'mod_booking'),
            '',
            1
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/displayinfoaboutrules',
            get_string('displayinfoaboutrules', 'mod_booking'),
            '',
            1
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/limitchangestrackinginrules',
            get_string('limitchangestrackinginrules', 'mod_booking'),
            get_string('limitchangestrackinginrulesdesc', 'mod_booking'),
            1
        )
    );

    $limitchangestrackinginrules = get_config('booking', 'limitchangestrackinginrules') == 1;
    if ($limitchangestrackinginrules) {
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/listentotextchange',
                get_string('listentotextchange', 'mod_booking'),
                '',
                1
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/listentotimestampchange',
                get_string('listentotimestampchange', 'mod_booking'),
                '',
                1
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/listentoteacherschange',
                get_string('listentoteacherschange', 'mod_booking'),
                '',
                1
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/listentoresponsiblepersonchange',
                get_string('listentoresponsiblepersonchange', 'mod_booking'),
                '',
                1
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/listentoaddresschange',
                get_string('listentoaddresschange', 'mod_booking'),
                '',
                1
            )
        );
    }
    $bulkcheckurl = new moodle_url('/mod/booking/bulkcheck.php');
    $settings->add(
        new admin_setting_heading(
            'booking/bulkchecklink',
            get_string('bulkcheckparked', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
            html_writer::link($bulkcheckurl, get_string('bulkcheckparkeddescription', 'mod_booking'))
        )
    );
    // Bulk send checker: guards the mails of booking rules against accidental mass sending.
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/bulkcheckenabled',
            get_string('bulkcheckenabled', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
            get_string('bulkcheckenabled_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configduration(
            'booking/bulkcheckdelay',
            get_string('bulkcheckdelay', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
            get_string('bulkcheckdelay_desc', 'mod_booking'),
            2 * MINSECS,
            MINSECS
        )
    );

    $settings->add(
        new admin_setting_configduration(
            'booking/bulkcheckperiod',
            get_string('bulkcheckperiod', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
            get_string('bulkcheckperiod_desc', 'mod_booking'),
            HOURSECS,
            MINSECS
        )
    );

    $settings->add(
        new admin_setting_users_with_capability(
            'booking/bulkchecknotifyusers',
            get_string('bulkchecknotifyusers', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
            get_string('bulkchecknotifyusers_desc', 'mod_booking'),
            [],
            'mod/booking:managebulkcheck'
        )
    );

    $settings->add(
        new admin_setting_heading(
            'educationalunitinminutes',
            get_string('educationalunitinminutes', 'mod_booking'),
            ''
        )
    );

    $allowedlengthsofunit = [
        '60' => '60 min', // Default value.
        '55' => '55 min',
        '50' => '50 min',
        '45' => '45 min',
        '40' => '40 min',
    ];
    $settings->add(
        new admin_setting_configselect(
            'booking/educationalunitinminutes',
            get_string('educationalunitinminutes', 'mod_booking'),
            get_string('educationalunitinminutes_desc', 'mod_booking'),
            '60',
            $allowedlengthsofunit
        )
    );
    $settings->add(
        new admin_setting_heading(
            'bookingpricesettings_heading',
            get_string('bookingpricesettings', 'mod_booking'),
            get_string('bookingpricesettings_desc', 'mod_booking')
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/priceisalwayson',
            get_string('priceisalwayson', 'mod_booking'),
            get_string('priceisalwayson_desc', 'mod_booking'),
            0
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/showpriceifnotloggedin',
            get_string('showpriceifnotloggedin', 'mod_booking'),
            '',
            1
        )
    );

    $settings->add(
        new admin_setting_configselect(
            'booking/pricecategoryfield',
            get_string('pricecategoryfield', 'mod_booking'),
            get_string('pricecategoryfielddesc', 'mod_booking'),
            0,
            $userprofilefieldsarray
        )
    );

    $defaultbehaviours = [
        0 => get_string('fallbackonlywhenempty', 'booking'),
        1 => get_string('fallbackonlywhennotmatching', 'booking'),
        2 => get_string('fallbackturnedoff', 'booking'),
    ];

    $settings->add(
        new admin_setting_configselect(
            'booking/pricecategoryfallback',
            get_string('pricecategoryfallback', 'mod_booking'),
            get_string('pricecategoryfallback_desc', 'mod_booking'),
            0,
            $defaultbehaviours
        )
    );

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/pricecategorychoosehighest',
            get_string('pricecategorychoosehighest', 'mod_booking'),
            get_string('pricecategorychoosehighest_desc', 'mod_booking'),
            0
        )
    );

    // Currency dropdown.
    $currencies['EUR'] = 'Euro (EUR)';
    $currencieslangstrings = price::get_possible_currencies();
    foreach ($currencieslangstrings as $key => $currencieslangstring) {
        $currencies[$key] = $currencieslangstring->out(current_language()) . ' (' . $key . ')';
    }

    $settings->add(
        new admin_setting_configselect(
            'booking/globalcurrency',
            get_string('globalcurrency', 'booking'),
            get_string('globalcurrencydesc', 'booking'),
            'EUR',
            $currencies
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/bookwithcreditsactive',
            get_string('bookwithcreditsactive', 'mod_booking'),
            get_string('bookwithcreditsactive_desc', 'mod_booking'),
            0
        )
    );
    $settings->add(
        new admin_setting_configselect(
            'booking/bookwithcreditsprofilefield',
            get_string('bookwithcreditsprofilefield', 'mod_booking'),
            get_string('bookwithcreditsprofilefield_desc', 'mod_booking'),
            0,
            $userprofilefieldsarray
        )
    );
    $settings->add(
        new admin_setting_configselect(
            'booking/cfcostcenter',
            get_string('cfcostcenter', 'mod_booking'),
            get_string('cfcostcenter_desc', 'mod_booking'),
            "-1",
            $customfieldsarray
        )
    );
    $settings->add(
        new admin_setting_configtextarea(
            'booking/sccartdescription',
            get_string('sccartdescription', 'mod_booking'),
            get_string('sccartdescription_desc', 'mod_booking'),
            ''
        )
    );

    if (class_exists('local_shopping_cart\shopping_cart')) {
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/screstoreitemfromreserved',
                get_string('screstoreitemfromreserved', 'mod_booking'),
                get_string('screstoreitemfromreserved_desc', 'mod_booking'),
                0
            )
        );
    }

    $settings->add(
        new admin_setting_configcheckbox(
            'booking/displayemptyprice',
            get_string('displayemptyprice', 'mod_booking'),
            get_string('displayemptyprice_desc', 'mod_booking'),
            1
        )
    );

    // PRO feature: Price forumla.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'priceformulaheader',
                get_string('priceformulaheader', 'mod_booking'),
                get_string('priceformulaheader_desc', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_configtextarea(
                'booking/defaultpriceformula',
                get_string('defaultpriceformula', 'booking'),
                get_string('defaultpriceformuladesc', 'booking'),
                '',
                PARAM_TEXT,
                60,
                10
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/applyunitfactor',
                get_string('applyunitfactor', 'mod_booking'),
                get_string('applyunitfactor_desc', 'mod_booking'),
                1
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/roundpricesafterformula',
                get_string('roundpricesafterformula', 'mod_booking'),
                get_string('roundpricesafterformula_desc', 'mod_booking'),
                1
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'priceformulaheader',
                get_string('priceformulaheader', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:priceformula', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // Booking instances.
    $settings->add(
        new admin_setting_heading(
            'duplicationrestore',
            get_string('duplicationrestore', 'mod_booking'),
            get_string('duplicationrestoredesc', 'mod_booking')
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/duplicationrestoreteachers',
            get_string('duplicationrestoreteachers', 'mod_booking'),
            '',
            1
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/duplicationrestoreprices',
            get_string('duplicationrestoreprices', 'mod_booking'),
            '',
            1
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/duplicationrestoreentities',
            get_string('duplicationrestoreentities', 'mod_booking'),
            '',
            1
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/duplicationrestoresubbookings',
            get_string('duplicationrestoresubbookings', 'mod_booking'),
            '',
            1
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/duplicationrestorerules',
            get_string('duplicationrestorerules', 'mod_booking'),
            '',
            1
        )
    );

    // PRO feature: Duplication settings.
    if ($proversion) {
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/duplicationrestorebookings',
                get_string('duplicationrestorebookingoptions', 'mod_booking'),
                '',
                1
            )
        );
    }

    $settings->add(
        new admin_setting_heading(
            'duplicationrestoreoption',
            get_string('duplicationrestoreoption', 'mod_booking'),
            get_string('duplicationrestoreoption_desc', 'mod_booking')
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/duplicatemoodlecourses',
            get_string('duplicatemoodlecourses', 'mod_booking'),
            get_string('duplicatemoodlecourses_desc', 'mod_booking'),
            0
        )
    );

    // PRO feature: Naming of the Moodle courses connected to booking options.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'connectedcoursenaming',
                get_string('connectedcoursenaming', 'mod_booking'),
                get_string('connectedcoursenaming_desc', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_configtext(
                'booking/connectedcoursefullname',
                get_string('connectedcoursefullname', 'mod_booking'),
                get_string('connectedcoursefullname_desc', 'mod_booking'),
                '',
                PARAM_TEXT
            )
        );
        $settings->add(
            new admin_setting_configtext(
                'booking/connectedcourseshortname',
                get_string('connectedcourseshortname', 'mod_booking'),
                get_string('connectedcourseshortname_desc', 'mod_booking'),
                '',
                PARAM_TEXT
            )
        );
        $settings->add(
            new admin_setting_configtext(
                'booking/connectedcourseidnumber',
                get_string('connectedcourseidnumber', 'mod_booking'),
                get_string('connectedcourseidnumber_desc', 'mod_booking'),
                '',
                PARAM_TEXT
            )
        );
    }

    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'recurringsettingsheader',
                get_string('recurringsettingsheader', 'mod_booking'),
                get_string('recurringsettingsheader_desc', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/recurringmultiparenting',
                get_string('recurringmultiparenting', 'mod_booking'),
                get_string('recurringmultiparenting_desc', 'mod_booking'),
                0
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'recurringsettingsheader',
                get_string('recurringsettingsheader', 'mod_booking'),
                get_string('infotext:prolicensenecessarytextandlink', 'mod_booking')
            )
        );
    }

    $settings->add(
        new admin_setting_heading(
            'optiontemplatessettings_heading',
            get_string('optiontemplatessettings', 'mod_booking'),
            ''
        )
    );

    $alltemplates = ['0' => get_string('dontusetemplate', 'booking')];
    $alloptiontemplates = $DB->get_records('booking_options', ['bookingid' => 0], '', $fields = 'id, text', 0, 0);

    foreach ($alloptiontemplates as $key => $value) {
        $alltemplates[$value->id] = $value->text;
    }

    $settings->add(
        new admin_setting_configselect(
            'booking/defaulttemplate',
            get_string('defaulttemplate', 'mod_booking'),
            get_string('defaulttemplatedesc', 'mod_booking'),
            0,
            $alltemplates
        )
    );

    // PRO feature: Availability info text.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'availabilityinfotexts_heading',
                get_string('availabilityinfotextsheading', 'mod_booking'),
                ''
            )
        );

        $settings->add(
            new admin_setting_configselect(
                'booking/bookingplacesinfotexts',
                get_string('bookingplacesinfotexts', 'mod_booking'),
                get_string('bookingplacesinfotextsinfo', 'mod_booking'),
                0,
                [
                    0 => get_string('placesinfoshowbooked', 'mod_booking'),
                    1 => get_string('placesinfoshowinfotexts', 'mod_booking'),
                    2 => get_string('placesinfoshowfreeonly', 'mod_booking'),
                ]
            )
        );

        $bookingplaceslowpercentages = [
            0 => ' 0%',
            5 => ' 5%',
            10 => '10%',
            15 => '15%',
            20 => '20%',
            30 => '30%',
            40 => '40%',
            50 => '50%',
            60 => '60%',
            70 => '70%',
            80 => '80%',
            90 => '90%',
            100 => '100%',
        ];

        $settings->add(
            new admin_setting_configselect(
                'booking/bookingplaceslowpercentage',
                get_string('bookingplaceslowpercentage', 'booking'),
                get_string('bookingplaceslowpercentagedesc', 'booking'),
                20,
                $bookingplaceslowpercentages
            )
        );

        $settings->add(
            new admin_setting_configselect(
                'booking/waitinglistinfotexts',
                get_string('waitinglistinfotexts', 'mod_booking'),
                get_string('waitinglistinfotextsinfo', 'mod_booking'),
                0,
                [
                    0 => get_string('placesinfoshowbooked', 'mod_booking'),
                    1 => get_string('placesinfoshowinfotexts', 'mod_booking'),
                    2 => get_string('placesinfoshowfreeonly', 'mod_booking'),
                ]
            )
        );

        $waitinglistlowpercentages = [
            5 => ' 5%',
            10 => '10%',
            15 => '15%',
            20 => '20%',
            30 => '30%',
            40 => '40%',
            50 => '50%',
            60 => '60%',
            70 => '70%',
            80 => '80%',
            90 => '90%',
            100 => '100%',
        ];

        $settings->add(
            new admin_setting_configselect(
                'booking/waitinglistlowpercentage',
                get_string('waitinglistlowpercentage', 'booking'),
                get_string('waitinglistlowpercentagedesc', 'booking'),
                20,
                $waitinglistlowpercentages
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'availabilityinfotexts_heading',
                get_string('availabilityinfotextsheading', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:availabilityinfotexts', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // PRO feature: Subbookings.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'subbookings',
                get_string('subbookingsheader', 'mod_booking'),
                get_string('subbookings_desc', 'mod_booking')
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/showsubbookings',
                get_string('showsubbookings', 'mod_booking'),
                '',
                0
            )
        );

        // Maximum number of persons for every additional person subbooking without its own maximum.
        $settings->add(
            new admin_setting_configtext(
                'booking/subbookingadditionalpersonmaxpersons',
                get_string('subbookingadditionalpersonmaxpersonssetting', 'mod_booking'),
                get_string('subbookingadditionalpersonmaxpersonssetting_desc', 'mod_booking'),
                \mod_booking\subbookings\sb_types\subbooking_additionalperson::DEFAULT_MAXPERSONS,
                '/^[1-9][0-9]*$/',
                5
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'subbookings',
                get_string('subbookingsheader', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:subbookings', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // We currently do not show actions as they do not work yet.
    // PRO feature: Booking actions.
    // Booking actions are not yet finished, so we do not show them yet.
    // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'boactions',
                get_string('boactions', 'mod_booking'),
                get_string('boactions_desc', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/showboactions',
                get_string('showboactions', 'mod_booking'),
                '',
                0
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'boactions',
                get_string('boactions', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:boactions', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // PRO feature: Progress bars.
    if ($proversion) {
        $settings->add(
            new admin_setting_heading(
                'progressbars',
                get_string('progressbars', 'mod_booking'),
                get_string('progressbars_desc', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/showprogressbars',
                get_string('showprogressbars', 'mod_booking'),
                '',
                0
            )
        );
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/progressbarscollapsible',
                get_string('progressbarscollapsible', 'mod_booking'),
                '',
                1
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'progressbars',
                get_string('progressbars', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:progressbars', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    $settings->add(
        new admin_setting_heading(
            'mod_booking_icalcfg',
            get_string('icalcfg', 'mod_booking'),
            get_string('icalcfgdesc', 'mod_booking')
        )
    );
    $dontaddpersonalevents = new admin_setting_configcheckbox(
        'booking/dontaddpersonalevents',
        get_string('dontaddpersonalevents', 'mod_booking'),
        get_string('dontaddpersonaleventsdesc', 'mod_booking'),
        0
    );
    // When the personal events are switched on again, the events missing for future sessions are created
    // by an adhoc task chain (Wunderbyte-GmbH/moodle-mod_booking#1613). Only one chain is pending at a time.
    $dontaddpersonalevents->set_updatedcallback(function () {
        if (empty(get_config('booking', 'dontaddpersonalevents'))) {
            \mod_booking\task\backfill_user_calendar_events_adhoc::queue();
        }
    });
    $settings->add($dontaddpersonalevents);
    // Default of the "Add to Moodle calendar" dropdown for NEW booking options.
    // "Site event" (2) is only applied for users holding mod/booking:createcalendarsiteevents,
    // see \mod_booking\option\fields\addtocalendar::instance_form_definition().
    $settings->add(
        new admin_setting_configselect(
            'booking/addtocalendardefault',
            get_string('addtocalendardefault', 'mod_booking'),
            get_string('addtocalendardefault_desc', 'mod_booking'),
            \mod_booking\calendar::ADDTOCALENDAR_NONE,
            [
                \mod_booking\calendar::ADDTOCALENDAR_NONE => get_string('caldonotadd', 'mod_booking'),
                \mod_booking\calendar::ADDTOCALENDAR_COURSE => get_string('caladdascourseevent', 'mod_booking'),
                \mod_booking\calendar::ADDTOCALENDAR_SITE => get_string('caladdassiteevent', 'mod_booking'),
            ]
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/addtocalendar_locked',
            get_string('addtocalendar_locked', 'mod_booking'),
            get_string('addtocalendar_locked_desc', 'mod_booking'),
            0
        )
    );

    $options = [
        1 => get_string('courseurl', 'mod_booking'),
        2 => get_string('location', 'mod_booking'),
        3 => get_string('institution', 'mod_booking'),
        4 => get_string('address'),
    ];
    $settings->add(
        new admin_setting_configselect(
            'booking/icalfieldlocation',
            get_string('icalfieldlocation', 'mod_booking'),
            get_string('icalfieldlocationdesc', 'mod_booking'),
            1,
            $options
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/usenonnativemailer',
            get_string('usenonnativemailer', 'mod_booking'),
            get_string('usenonnativemailer_desc', 'mod_booking'),
            0
        )
    );

    $icaldescriptionoptions = $customfieldsarray;
    $coursecategoryarray['currentcategory'] = get_string('currentcategory', 'mod_booking');
    if ($proversion) {
            $settings->add(
                new admin_setting_configselect(
                    'booking/icaldescriptionfield',
                    get_string('icaldescriptionfield', 'mod_booking'),
                    get_string('icaldescriptionfielddesc', 'mod_booking'),
                    "-1",
                    $icaldescriptionoptions
                )
            );
            $settings->add(
                new admin_setting_configselect(
                    'booking/calendareventdescriptionfield',
                    get_string('caleventdescriptionfield', 'mod_booking'),
                    get_string('caleventdescriptionfielddesc', 'mod_booking'),
                    "-1",
                    $icaldescriptionoptions
                )
            );
    } else {
            $settings->add(
                new admin_setting_heading(
                    'calcustomdescriptions',
                    get_string('calcustomdescriptions', 'mod_booking'),
                    get_string('prolicensefeatures', 'mod_booking') .
                    get_string('profeatures:calendarcustomdescriptions', 'mod_booking') .
                    get_string('infotext:prolicensenecessary', 'mod_booking')
                )
            );
    }

    $settings->add(
        new admin_setting_heading(
            'mod_booking_signinsheet',
            get_string('cfgsignin', 'mod_booking'),
            get_string('cfgsignin_desc', 'mod_booking')
        )
    );

    // The classic mode ("legacy mode") is deprecated: warn as long as it is active.
    $signinsheetlegacywarning = signinsheet_config::legacy_mode_warning();
    if ($signinsheetlegacywarning !== '') {
        $settings->add(
            new admin_setting_description(
                'booking/signinsheetlegacywarning',
                '',
                html_writer::div($signinsheetlegacywarning, 'alert alert-warning')
            )
        );
    }
    // New sites start with the HTML template. Sites that never saved the mode keep the classic one,
    // see the upgrade step 2026121600.
    $signinsheetmodes = [
        'legacy' => get_string('signinsheet_legacy', 'mod_booking'),
        'htmltemplate' => get_string('signinsheet_htmltemplate', 'mod_booking'),
    ];
    $settings->add(
        new admin_setting_configselect(
            'booking/signinsheetmode',
            get_string('signinsheetmode', 'mod_booking'),
            get_string('signinsheetmode_desc', 'mod_booking'),
            'htmltemplate',
            $signinsheetmodes
        )
    );
    // Confirming the removal of the classic mode hides the warning. Only offered in classic mode.
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/signinsheetlegacyremovalacknowledged',
            get_string('signinsheetlegacyremovalacknowledged', 'mod_booking'),
            get_string('signinsheetlegacyremovalacknowledged_desc', 'mod_booking'),
            0
        )
    );
    $settings->hide_if(
        'booking/signinsheetlegacyremovalacknowledged',
        'booking/signinsheetmode',
        'eq',
        'htmltemplate'
    );
    $settings->add(
        new admin_setting_configtextarea(
            'booking/signinsheethtml',
            get_string('signinsheethtml', 'mod_booking'),
            get_string('signinsheethtmldescription', 'mod_booking') . '<br>' . get_string('pdfahint', 'mod_booking')
                . htmlcomponents::render_bootstrap_collapsible(
                    get_string('signinsheethtmlallplaceholders', 'mod_booking'),
                    // Outside of [[users]] the template resolves the placeholders of the booking rules,
                    // written with double square brackets instead of the curly braces.
                    trim(str_replace(
                        ['{', '}'],
                        ['[[', ']]'],
                        placeholders_info::return_list_of_placeholders(MOD_BOOKING_PLACEHOLDERS_SIGNINSHEET)
                    )),
                    'signinsheetplaceholders'
                ),
            '', /* $defaultsigninsheethtml */
            PARAM_RAW
        )
    );
    $settings->add(
        new admin_setting_configtextarea(
            'booking/signinsheethtmlfooter',
            get_string('signinsheethtmlfooter', 'mod_booking'),
            get_string('signinsheethtmlfooterdescription', 'mod_booking'),
            '',
            PARAM_RAW
        )
    );
    $settings->add(
        new admin_setting_configtextarea(
            'booking/checklisthtml',
            get_string('checklisthtml', 'mod_booking'),
            get_string('checklisthtmldescription', 'mod_booking') . '<br>' . get_string('pdfahint', 'mod_booking'),
            '', /* $defaultsigninsheethtml */
            PARAM_RAW
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/numberrows',
            get_string('numberrows', 'mod_booking'),
            get_string('numberrowsdesc', 'mod_booking'),
            0
        )
    );

    $name = 'booking/signinlogo';
    $title = get_string('signinlogoheader', 'mod_booking');
    $description = $title;
    // TCPDF cannot render SVG (needs Imagick), so only allow raster formats.
    $fileoptions = ['maxfiles' => 1, 'accepted_types' => ['.jpg', '.jpeg', '.png', '.gif']];
    $setting = new admin_setting_configstoredfile(
        $name,
        $title,
        $description,
        'mod_booking_signinlogo',
        0,
        $fileoptions
    );
    $settings->add($setting);

    $name = 'booking/signinlogofooter';
    $title = get_string('signinlogofooter', 'mod_booking');
    $description = $title;
    $fileoptions = ['maxfiles' => 1, 'accepted_types' => ['.jpg', '.jpeg', '.png', '.gif']];
    $setting = new admin_setting_configstoredfile(
        $name,
        $title,
        $description,
        'mod_booking_signinlogo_footer',
        0,
        $fileoptions
    );
    $settings->add($setting);

    $name = 'booking/showcustfields';
    $visiblename = get_string('showcustomfields', 'mod_booking');
    $description = get_string('showcustomfields_desc', 'mod_booking');
    $customfields = \mod_booking\booking_option::get_customfield_settings();
    $choices = [];
    if (!empty($customfields)) {
        foreach ($customfields as $cfgname => $value) {
            $choices[$cfgname] = $value['value'];
        }
        $setting = new admin_setting_configmulticheckbox(
            $name,
            $visiblename,
            $description,
            [],
            $choices
        );
        $settings->add($setting);
    }

    $settings->add(
        new admin_setting_heading(
            'mod_booking_signinheading',
            get_string('signinextracolsheading', 'mod_booking'),
            ''
        )
    );

    for ($i = 1; $i < 4; $i++) {
        $name = 'booking/signinextracols' . $i;
        $visiblename = get_string('signinextracols', 'mod_booking') . " $i";
        $description = get_string('signinextracols_desc', 'mod_booking') . " $i";
        $setting = new admin_setting_configtext($name, $visiblename, $description, '');
        $settings->add($setting);
    }

    // Default settings for the sign-in sheet download (used unless overridden
    // in the booking instance or persisted in the booking option).
    $settings->add(
        new admin_setting_heading(
            'mod_booking_signinsheetdefaults',
            get_string('signinsheetdefaults', 'mod_booking'),
            get_string('signinsheetdefaults_desc', 'mod_booking')
        )
    );
    $settings->add(
        new admin_setting_configselect(
            'booking/signinsheetorientation',
            get_string('pdforientation', 'mod_booking'),
            '',
            'P',
            [
                'P' => get_string('pdfportrait', 'mod_booking'),
                'L' => get_string('pdflandscape', 'mod_booking'),
            ]
        )
    );
    $settings->add(
        new admin_setting_configselect(
            'booking/signinsheetorderby',
            get_string('sortby', 'mod_booking'),
            '',
            'lastname',
            [
                'lastname' => get_string('sortbylastname', 'grades'),
                'firstname' => get_string('sortbyfirstname', 'grades'),
            ]
        )
    );
    // The empty rows setting is only applied in the classic (PDF) mode.
    if (!signinsheet_config::is_htmlmode()) {
        $emptyrowsoptions = array_combine(range(0, 10), range(0, 10)) + [20 => 20, 40 => 40, 80 => 80];
        $settings->add(
            new admin_setting_configselect(
                'booking/signinsheetaddemptyrows',
                get_string('signinaddemptyrows', 'mod_booking'),
                '',
                0,
                $emptyrowsoptions
            )
        );
    }
    $settings->add(
        new admin_setting_configselect(
            'booking/signinsheetpdftitle',
            get_string('choosepdftitle', 'mod_booking'),
            '',
            1,
            [
                1 => get_string('pdftitleinstanceoption', 'mod_booking'),
                2 => get_string('pdftitleoption', 'mod_booking'),
                3 => get_string('pdftitleinstance', 'mod_booking'),
            ]
        )
    );
    $settings->add(
        new admin_setting_configselect(
            'booking/signinsheetpdfsessions',
            get_string('signinonesession', 'mod_booking'),
            '',
            -2,
            signinsheet_config::pdfsessions_choices()
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/signinsheetincludeteachers',
            get_string('includeteachers', 'mod_booking'),
            '',
            0
        )
    );
    $settings->add(
        new admin_setting_configselect(
            'booking/signinsheetextrasessioncols',
            get_string('signinextrasessioncols', 'mod_booking'),
            '',
            0,
            [
                -1 => get_string('none'),
                0 => get_string('all'),
            ]
        )
    );
    // The save-as format is only applied in HTML template mode.
    if (signinsheet_config::is_htmlmode()) {
        $settings->add(
            new admin_setting_configselect(
                'booking/signinsheetsaveasformat',
                get_string('signinformat', 'mod_booking'),
                '',
                'pdf',
                [
                    'pdf' => 'PDF',
                    'word' => 'Word',
                ]
            )
        );
    }

    if ($proversion) {
        // Global mail templates (PRO).
        $settings->add(
            new admin_setting_heading(
                'cachesettings_heading',
                get_string('cachesettings', 'mod_booking'),
                get_string('cachesettings_desc', 'mod_booking')
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/cacheturnoffforbookingsettings',
                get_string('cacheturnoffforbookingsettings', 'mod_booking'),
                get_string('cacheturnoffforbookingsettings_desc', 'mod_booking', $linktorules),
                0
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/cacheturnoffforbookinganswers',
                get_string('cacheturnoffforbookinganswers', 'mod_booking'),
                get_string('cacheturnoffforbookinganswers_desc', 'mod_booking', $linktorules),
                0
            )
        );

        // Option to skip purging the setbackoptionstable event. Only for very high performance environments.
        $settings->add(
            new admin_setting_configcheckbox(
                'booking/skipsetbackoptionstable',
                get_string('skipsetbackoptionstable', 'mod_booking'),
                get_string('skipsetbackoptionstable_desc', 'mod_booking'),
                0
            )
        );
    } else {
        $settings->add(
            new admin_setting_heading(
                'cachesettings_heading',
                get_string('cachesettings', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:cachesettings', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    if ($proversion) {
        // Mobile settings (PRO).
        $settings->add(
            new admin_setting_heading(
                'mobile_settings',
                get_string('mobilesettings', 'mod_booking'),
                get_string('mobilesettings_desc', 'mod_booking')
            )
        );

        $whichviewopts = [
            'showall' => get_string('showallbookingoptions', 'booking'),
            'mybooking' => get_string('showmybookingsonly', 'booking'),
            'myfavorites' => get_string('showmyfavoritesonly', 'booking'),
            'myoptions' => get_string('optionsiteach', 'booking'),
            'optionsiamresponsiblefor' => get_string('optionsiamresponsiblefor', 'mod_booking'),
            'showactive' => get_string('activebookingoptions', 'booking'),
            'myinstitution' => get_string('myinstitution', 'booking'),
            'showvisible' => get_string('visibleoptions', 'booking'),
            'showinvisible' => get_string('invisibleoptions', 'booking'),
        ];
        $settings->add(new admin_setting_configmultiselect(
            'booking/mobileviewoptions',
            get_string('mobileviewoptionstext', 'booking'),
            get_string('mobileviewoptionsdesc', 'booking'),
            [],
            $whichviewopts
        ));
    }

    if ($proversion) {
        // Shortcode settings.
        $settings->add(
            new admin_setting_heading(
                'shortcodesettingsheading',
                get_string('shortcodesettings', 'mod_booking'),
                get_string('shortcodesettings_desc', 'mod_booking')
            )
        );

        $settings->add(
            new admin_setting_configcheckbox(
                'booking/shortcodesoff',
                get_string('shortcodesoff', 'mod_booking'),
                get_string('shortcodesoff_desc', 'mod_booking'),
                0
            )
        );

        $settings->add(new setting_shortcodespassword(
            'booking/shortcodespassword',
            get_string('shortcodespassword', 'mod_booking'),
            get_string('shortcodespassword_desc', 'mod_booking'),
            '' // Default is empty.
        ));
    } else {
        $settings->add(
            new admin_setting_heading(
                'tabwhatsnew',
                get_string('tabwhatsnew', 'mod_booking'),
                get_string('prolicensefeatures', 'mod_booking') .
                get_string('profeatures:shortcodes', 'mod_booking') .
                get_string('infotext:prolicensenecessary', 'mod_booking')
            )
        );
    }

    // Global mail templates (PRO).
    $settings->add(
        new admin_setting_heading(
            'globalmailtemplates_heading',
            get_string('globalmailtemplates', 'mod_booking'),
            get_string('globalmailtemplates_desc', 'mod_booking')
        )
    );

    $url = new moodle_url('/mod/booking/edit_rules.php');
    $linktorules = $url->out();
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/uselegacymailtemplates',
            get_string('uselegacymailtemplates', 'mod_booking'),
            get_string('uselegacymailtemplates_desc', 'mod_booking', $linktorules),
            0
        )
    );
    $settings->add(
        new admin_setting_configcheckbox(
            'booking/legacymailremovalacknowledged',
            get_string('legacymailremovalacknowledged', 'mod_booking'),
            get_string('legacymailremovalacknowledged_desc', 'mod_booking', $linktorules),
            0
        )
    );
    $settings->hide_if(
        'booking/legacymailremovalacknowledged',
        'booking/uselegacymailtemplates',
        'eq',
        0
    );

    if (!empty(get_config('booking', 'uselegacymailtemplates'))) {
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globalbookedtext',
                get_string('globalbookedtext', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globalwaitingtext',
                get_string('globalwaitingtext', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globalnotifyemail',
                get_string('globalnotifyemail', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globalnotifyemailteachers',
                get_string('globalnotifyemailteachers', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globalstatuschangetext',
                get_string('globalstatuschangetext', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globaluserleave',
                get_string('globaluserleave', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globaldeletedtext',
                get_string('globaldeletedtext', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globalbookingchangedtext',
                get_string('globalbookingchangedtext', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globalpollurltext',
                get_string('globalpollurltext', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_confightmleditor(
                'booking/globalpollurlteacherstext',
                get_string('globalpollurlteacherstext', 'booking'),
                '',
                ''
            )
        );
        $settings->add(
            new admin_setting_heading(
                'waitlistheartbeat_heading',
                get_string('waitlistheartbeatheading', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
                get_string('waitlistheartbeatheading_desc', 'mod_booking')
            )
        );
        $settings->add(
            new admin_setting_configduration(
                'booking/waitlistheartbeatinterval',
                get_string('waitlistheartbeatinterval', 'mod_booking'),
                get_string('waitlistheartbeatinterval_desc', 'mod_booking'),
                900 // Default: 15 minutes. Never actually runs more often than every 5 minutes
                // (db/tasks.php cron entry + waitlist_heartbeat_task's own floor).
            )
        );
    }

    // Global search: which content of a booking option flows into the search index.
    $settings->add(
        new admin_setting_heading(
            'bookingglobalsearchheading',
            get_string('globalsearchsettings', 'mod_booking') . ' ' . get_string('badge:booking10', 'mod_booking'),
            get_string('globalsearchsettings_desc', 'mod_booking')
        )
    );

    $searchsourcechoices = [];
    foreach (searchconfig::get_all_sources() as $searchsource) {
        $searchsourcechoices[$searchsource] = get_string('globalsearchsource:' . $searchsource, 'mod_booking');
    }
    $searchsourcedefaults = array_fill_keys(searchconfig::get_default_sources(), 1);

    $searchsourcesetting = new admin_setting_configmulticheckbox(
        'booking/searchindexsources',
        get_string('globalsearchsources', 'mod_booking'),
        get_string('globalsearchsources_desc', 'mod_booking'),
        $searchsourcedefaults,
        $searchsourcechoices
    );
    $searchsourcesetting->set_updatedcallback('mod_booking_search_settings_updated');
    $settings->add($searchsourcesetting);

    $searchcustomfieldchoices = [];
    foreach (booking_handler::get_customfields() as $searchcustomfield) {
        $searchcustomfieldchoices[$searchcustomfield->shortname] = format_string($searchcustomfield->name);
    }
    if (!empty($searchcustomfieldchoices)) {
        $searchcustomfieldsetting = new admin_setting_configmultiselect(
            'booking/searchindexcustomfields',
            get_string('globalsearchcustomfields', 'mod_booking'),
            get_string('globalsearchcustomfields_desc', 'mod_booking'),
            [],
            $searchcustomfieldchoices
        );
        $searchcustomfieldsetting->set_updatedcallback('mod_booking_search_settings_updated');
        $settings->add($searchcustomfieldsetting);
    }

    $searchinvisiblesetting = new admin_setting_configselect(
        'booking/searchinvisibleoptions',
        get_string('globalsearchinvisibleoptions', 'mod_booking'),
        get_string('globalsearchinvisibleoptions_desc', 'mod_booking'),
        searchconfig::INVISIBLE_RESTRICT,
        [
            searchconfig::INVISIBLE_RESTRICT => get_string('globalsearchinvisible:restrict', 'mod_booking'),
            searchconfig::INVISIBLE_NEVER => get_string('globalsearchinvisible:never', 'mod_booking'),
        ]
    );
    $searchinvisiblesetting->set_updatedcallback('mod_booking_search_settings_updated');
    $settings->add($searchinvisiblesetting);
}

// Load all settings from booking extensions. This runs regardless of the Booking PRO license:
// booking extensions (e.g. the Wunderbyte Agent) ship their own settings and license handling,
// so their settings page must always appear and their defaults must be seeded on install even
// when no Booking PRO key is present. It also runs without the full tree, so that their pages are
// listed in the admin navigation; each extension builds its settings only for the full tree.
foreach (core_plugin_manager::instance()->get_plugins_of_type('bookingextension') as $plugin) {
    $fullclassname = "\\bookingextension_{$plugin->name}\\{$plugin->name}";
    if (!class_exists($fullclassname)) {
        continue; // Skip if the class does not exist.
    }
    $plugin = new $fullclassname();
    if (!$plugin instanceof bookingextension_interface) {
        continue; // Skip if the plugin does not implement the interface.
    }
    $plugin->load_settings($ADMIN, 'modbookingfolder', $hassiteconfig);
}

$settings = null;
