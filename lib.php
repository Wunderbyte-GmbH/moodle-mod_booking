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
 * Library of common module functions and constants.
 *
 * @package     mod_booking
 * @copyright   2023 Georg Maißer <georg.maisser@wunderbyte.at>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;

require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/group/lib.php');
require_once($CFG->dirroot . '/user/selector/lib.php');
require_once($CFG->dirroot . '/mod/booking/locallib.php');
require_once($CFG->dirroot . '/course/externallib.php');

use local_entities\entitiesrelation_handler;
use mod_booking\booking;
use mod_booking\booking_answers\booking_answers;
use mod_booking\output\coursepage_shortinfo_and_button;
use mod_booking\signinsheet\signinsheet_config;
use mod_booking\singleton_service;
use mod_booking\teachers_handler;
use mod_booking\utils\wb_payment;
use mod_booking\booking_rules\rules_info;
use mod_booking\booking_rules\booking_rules;
use local_wunderbyte_table\local\customfield\wbt_field_controller_info;
use mod_booking\customfield\booking_handler;
use mod_booking\local\autocreateoption;

// Default fields for bookingoptions in view.php and for download.
define('MOD_BOOKING_BOOKINGOPTION_DEFAULTFIELDS', "identifier,titleprefix,text,description,teacher,responsiblecontact," .
"showdates,dayofweektime,location,institution,course,courseshortname," .
"minanswers,bookings,bookingopeningtime,bookingclosingtime,coursestarttime,bookingconfirmation");

// Default fields (columns) for the manage responses page (report.php).
define('MOD_BOOKING_RESPONSES_DEFAULTFIELDS', "completed,status,rating,numrec,places,fullname," .
"timecreated,timebooked,institution,waitinglist,city,department,notes,userpic,indexnumber,email," .
"certificate,allusercertificates,completeddate");

// Default fields for the download of booked users (report.php download).
define('MOD_BOOKING_REPORT_DEFAULTFIELDS', "optionid,booking,institution,location,coursestarttime," .
"city,department,courseendtime,numrec,userid,username,firstname,lastname,email,completed," .
"waitinglist,status,groups,notes,idnumber,timecreated,timebooked,completeddate");

// Default fields for the sign-in sheet.
define('MOD_BOOKING_SIGNINSHEET_DEFAULTFIELDS', "fullname,firstname,lastname,institution,description," .
"city,country,idnumber,email,phone1,department,address,role,userpic,places,timecreated,signature," .
"signinextracols1,signinextracols2,signinextracols3");

// Default views (tabs) shown on the booking options overview (view.php).
define('MOD_BOOKING_SHOWVIEWS_DEFAULTFIELDS', "showall,mybooking,myoptions,optionsiamresponsiblefor," .
"showactive,myinstitution,showvisible,showinvisible,bulkoperations");

// View params.
define('MOD_BOOKING_VIEW_PARAM_LIST', 0); // List view.
define('MOD_BOOKING_VIEW_PARAM_CARDS', 1); // Cards view.
define('MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT', 2); // List view with image on the left.
define('MOD_BOOKING_VIEW_PARAM_LIST_IMG_RIGHT', 3); // List view with image on the right.
define('MOD_BOOKING_VIEW_PARAM_LIST_IMG_LEFT_HALF', 4); // List view with image on the left taking 50% of the width.

// Currently up to 9 different price categories can be set.
define('MOD_BOOKING_MAX_PRICE_CATEGORIES', 9);

// Time to confirm booking or cancellation in seconds.
define('MOD_BOOKING_TIME_TO_CONFIRM', 20);

// Define description parameters.
define('MOD_BOOKING_DESCRIPTION_WEBSITE', 1); // Shows link button with text "book now" and no link to TeamsMeeting etc.
define('MOD_BOOKING_DESCRIPTION_CALENDAR', 2); // Shows link button with text "go to bookingoption" and meeting links via link.php.
define('MOD_BOOKING_DESCRIPTION_ICAL', 3); // Shows link with text "go to bookingoption" and meeting links via link.php for iCal.
define('MOD_BOOKING_DESCRIPTION_MAIL', 4); // Shows link with text "go to bookingoption" and meeting links via link.php...
                            // ...for mail placeholder {bookingdetails}.
define('MOD_BOOKING_DESCRIPTION_OPTIONVIEW', 5); // Description for booking option preview page.
define('MOD_BOOKING_DESCRIPTION_CARTITEM', 6); // Description for a reduced description we use in bookingbookit.

// Lists of placeholders, see placeholders_info::return_list_of_placeholders().
define('MOD_BOOKING_PLACEHOLDERS_ALL', 0); // Every applicable placeholder.
define('MOD_BOOKING_PLACEHOLDERS_POLLURL', 1); // Only the placeholders usable in poll urls (for_pollurl()).
define('MOD_BOOKING_PLACEHOLDERS_SIGNINSHEET', 2); // Sign-in sheet HTML template: no custom user profile fields.

// Define message parameters.
define('MOD_BOOKING_MSGPARAM_CONFIRMATION', 1);
define('MOD_BOOKING_MSGPARAM_WAITINGLIST', 2);
define('MOD_BOOKING_MSGPARAM_REMINDER_PARTICIPANT', 3);
define('MOD_BOOKING_MSGPARAM_REMINDER_TEACHER', 4);
define('MOD_BOOKING_MSGPARAM_STATUS_CHANGED', 5);
define('MOD_BOOKING_MSGPARAM_CANCELLED_BY_PARTICIPANT', 6);
define('MOD_BOOKING_MSGPARAM_CANCELLED_BY_TEACHER_OR_SYSTEM', 7);
define('MOD_BOOKING_MSGPARAM_CHANGE_NOTIFICATION', 8);
define('MOD_BOOKING_MSGPARAM_POLLURL_PARTICIPANT', 9);
define('MOD_BOOKING_MSGPARAM_POLLURL_TEACHER', 10);
define('MOD_BOOKING_MSGPARAM_COMPLETED', 11);
define('MOD_BOOKING_MSGPARAM_SESSIONREMINDER', 12); // Note: Only kept for legacy. Replaced by Booking Rule.
define('MOD_BOOKING_MSGPARAM_REPORTREMINDER', 13); // Reminder sent from report.php.
define('MOD_BOOKING_MSGPARAM_CUSTOM_MESSAGE', 14);

// Define booking status parameters.
define('MOD_BOOKING_STATUSPARAM_BOOKED', 0);
define('MOD_BOOKING_STATUSPARAM_WAITINGLIST', 1);
define('MOD_BOOKING_STATUSPARAM_RESERVED', 2);
define('MOD_BOOKING_STATUSPARAM_NOTIFYMELIST', 3); // Get message when place is open.
define('MOD_BOOKING_STATUSPARAM_NOTBOOKED', 4);
define('MOD_BOOKING_STATUSPARAM_DELETED', 5);
define('MOD_BOOKING_STATUSPARAM_PREVIOUSLYBOOKED', 6);

// Values for Booking history.
define('MOD_BOOKING_STATUSPARAM_BOOKED_DELETED', 10);
define('MOD_BOOKING_STATUSPARAM_WAITINGLIST_DELETED', 11);
define('MOD_BOOKING_STATUSPARAM_WAITINGLIST_CONFIRMED', 12);
define('MOD_BOOKING_STATUSPARAM_RESERVED_DELETED', 13);
define('MOD_BOOKING_STATUSPARAM_NOTIFYMELIST_DELETED', 14);
define('MOD_BOOKING_STATUSPARAM_PRESENCE_CHANGED', 15);
define('MOD_BOOKING_STATUSPARAM_BOOKINGOPTION_MOVED', 16);
define('MOD_BOOKING_STATUSPARAM_BOOKOTHEROPTIONS', 17);
define('MOD_BOOKING_STATUSPARAM_COMPLETION_CHANGED', 18);
define('MOD_BOOKING_STATUSPARAM_NOTES_EDITED', 19);
define('MOD_BOOKING_STATUSPARAM_CONFIRMATION_DELETED', 20);
define('MOD_BOOKING_STATUSPARAM_CUSTOMFORM_EDITED', 21);

// Values for Booking Option Types.
define('MOD_BOOKING_OPTIONTYPE_DEFAULT', 0);
define('MOD_BOOKING_OPTIONTYPE_SELFLEARNINGCOURSE', 1);
// NOTE: the value 2 here is an *option type*. It is unrelated to the availability
// condition MOD_BOOKING_BO_COND_SLOTBOOKING (also 2) defined below; the two live in
// separate enums (option types vs. bo conditions) and just happen to share the number.
define('MOD_BOOKING_OPTIONTYPE_SLOTBOOKING', 2);

// Define booking presence status parameters.
define('MOD_BOOKING_PRESENCE_STATUS_NOTSET', 0);
define('MOD_BOOKING_PRESENCE_STATUS_COMPLETE', 1);
define('MOD_BOOKING_PRESENCE_STATUS_INCOMPLETE', 2);
define('MOD_BOOKING_PRESENCE_STATUS_NOSHOW', 3);
define('MOD_BOOKING_PRESENCE_STATUS_FAILED', 4);
define('MOD_BOOKING_PRESENCE_STATUS_UNKNOWN', 5);
define('MOD_BOOKING_PRESENCE_STATUS_ATTENDING', 6);
define('MOD_BOOKING_PRESENCE_STATUS_EXCUSED', 7);
// Ticket entry control: participant was admitted at the door (scanned in). Distinct from COMPLETE/ATTENDING
// so a check-in scan never triggers activity completion or presence-coupled certificate issuance (see the entry tickets).
define('MOD_BOOKING_PRESENCE_STATUS_CHECKEDIN', 8);

// Params to define behavior of booking_option::update.
define('MOD_BOOKING_UPDATE_OPTIONS_PARAM_DEFAULT', 1);
define('MOD_BOOKING_UPDATE_OPTIONS_PARAM_REDUCED', 2);
define('MOD_BOOKING_UPDATE_OPTIONS_PARAM_IMPORT', 3);

// Define message controller parameters.
define('MOD_BOOKING_MSGCONTRPARAM_SEND_NOW', 1);
define('MOD_BOOKING_MSGCONTRPARAM_QUEUE_ADHOC', 2);
define('MOD_BOOKING_MSGCONTRPARAM_DO_NOT_SEND', 3);
define('MOD_BOOKING_MSGCONTRPARAM_VIEW_CONFIRMATION', 4);

// Define booking availability condition ids.
define('MOD_BOOKING_BO_COND_CONFIRMCANCEL', 170);
define('MOD_BOOKING_BO_COND_ALREADYBOOKED', 150);
define('MOD_BOOKING_BO_COND_SLOTMOVE', 155); // Self-service slot rebooking; above alreadybooked (150).
define('MOD_BOOKING_BO_COND_ISCANCELLED', 130);
define('MOD_BOOKING_BO_COND_ISBOOKABLEINSTANCE', 125);
define('MOD_BOOKING_BO_COND_OPTIONPURCHASABLE', 124); // Blocked through the hook option_purchasable (seller).
define('MOD_BOOKING_BO_COND_ISBOOKABLE', 120);
define('MOD_BOOKING_BO_COND_EXTENSIONRESTRICTION', 121); // A booking extension does not let the user book.
define('MOD_BOOKING_BO_COND_ONWAITINGLIST', 110);

define('MOD_BOOKING_BO_COND_CANCELMYSELF', 105);
define('MOD_BOOKING_BO_COND_BOOKONDETAIL', 104);
define('MOD_BOOKING_BO_COND_ALREADYRESERVED', 102);

define('MOD_BOOKING_BO_COND_NOTIFYMELIST', 100);
define('MOD_BOOKING_BO_COND_FULLYBOOKED', 90);
define('MOD_BOOKING_BO_COND_MAX_NUMBER_OF_BOOKINGS', 80);

define('MOD_BOOKING_BO_COND_ISLOGGEDINPRICE', 75);
define('MOD_BOOKING_BO_COND_ISLOGGEDIN', 74);

define('MOD_BOOKING_BO_COND_CAMPAIGN_BLOCKBOOKING', 71);
define('MOD_BOOKING_BO_COND_OPTIONHASSTARTED', 70);
define('MOD_BOOKING_BO_COND_BOOKING_TIME', 60);
define('MOD_BOOKING_BO_COND_BOOKINGPOLICY', 50);
define('MOD_BOOKING_BO_COND_SUBBOOKINGBLOCKS', 45);
define('MOD_BOOKING_BO_COND_SUBBOOKING', 40);

// Careful with changing these JSON COND values! They are stored.
// If changed, DB Values need to be updated.
define('MOD_BOOKING_BO_COND_OTHEROPTIONSAVAILABLE', 31);
define('MOD_BOOKING_BO_COND_JSON_NOOVERLAPPING', 30);
define('MOD_BOOKING_BO_COND_JSON_NOOVERLAPPINGPROXY', 29);
define('MOD_BOOKING_BO_COND_JSON_MAXOPTIONSFROMCATEGORY', 28);
define('MOD_BOOKING_BO_COND_JSON_ALLOWEDTOBOOKININSTANCE', 18); // We might want to moove this up?
define('MOD_BOOKING_BO_COND_JSON_ENROLLEDINCOHORTS', 17);
define('MOD_BOOKING_BO_COND_JSON_CUSTOMFORM', 16);
define('MOD_BOOKING_BO_COND_JSON_ENROLLEDINCOURSE', 15);
define('MOD_BOOKING_BO_COND_JSON_SELECTUSERS', 14);
define('MOD_BOOKING_BO_COND_JSON_PREVIOUSLYBOOKED', 13);
define('MOD_BOOKING_BO_COND_JSON_CUSTOMUSERPROFILEFIELD', 12);
define('MOD_BOOKING_BO_COND_JSON_USERPROFILEFIELD', 11);
define('MOD_BOOKING_BO_COND_JSON_HASCOMPETENCY', 10);

define('MOD_BOOKING_BO_COND_INSTANCEAVAILABILITY', 5);
define('MOD_BOOKING_BO_COND_CAPBOOKINGCHOOSE', 4);

// NOTE: the value 2 here is a *bo availability condition*, separate from the option type
// MOD_BOOKING_OPTIONTYPE_SLOTBOOKING (also 2) above. Same number, different enum.
define('MOD_BOOKING_BO_COND_SLOTBOOKING', 2);

// Checks whether the current user may book the option for the (other) user it is rendered for.
// Must stay ABOVE the flow conditions (bookit button, price, confirmation, askforconfirmation,
// slotbooking - all <= 2), otherwise the always failing bookit button would hide its label,
// and BELOW every real restriction, so that their messages take precedence.
define('MOD_BOOKING_BO_COND_ALLOWEDTOBOOKFORUSER', 3);

define('MOD_BOOKING_BO_COND_CONFIRMASKFORCONFIRMATION', 1);
define('MOD_BOOKING_BO_COND_ASKFORCONFIRMATION', 0);

// Blocking conditions whose presence as top blocker means the user already holds a booked answer.
// SLOTMOVE only ever blocks for an actually-booked, self-rebookable user (see slot_mover::
// get_self_rebookable_answer), so it represents the same "already booked" state as ALREADYBOOKED.
define('MOD_BOOKING_BO_COND_BOOKED_STATES', [
    MOD_BOOKING_BO_COND_ALREADYBOOKED,
    MOD_BOOKING_BO_COND_SLOTMOVE,
]);

define('MOD_BOOKING_BO_COND_ELECTIVENOTBOOKABLE', -5);
define('MOD_BOOKING_BO_COND_ELECTIVEBOOKITBUTTON', -10);

define('MOD_BOOKING_BO_COND_CONFIRMBOOKWITHSUBSCRIPTION', -20);
define('MOD_BOOKING_BO_COND_BOOKWITHSUBSCRIPTION', -30);

define('MOD_BOOKING_BO_COND_CONFIRMBOOKWITHCREDITS', -40);
define('MOD_BOOKING_BO_COND_BOOKWITHCREDITS', -50);

define('MOD_BOOKING_BO_COND_NOSHOPPINGCART', -60);
define('MOD_BOOKING_BO_COND_PRICEISSET', -70);

define('MOD_BOOKING_BO_COND_CONFIRMBOOKIT', -80);
define('MOD_BOOKING_BO_COND_BOOKITBUTTON', -90); // This is only used to show the book it button.
define('MOD_BOOKING_BO_COND_CONFIRMATION', -100); // This is the last page after booking.

// Modes of the global setting "bookotherusersavailability": how the "book other users" page
// (subscribeusers.php) treats availability conditions that the selected users do not meet.
define('MOD_BOOKING_BOOKOTHERUSERS_COND_IGNORE', 0);
define('MOD_BOOKING_BOOKOTHERUSERS_COND_WARN', 1);
define('MOD_BOOKING_BOOKOTHERUSERS_COND_BLOCK', 2);

// Define conditions parameters.
define('MOD_BOOKING_CONDPARAM_ALL', 0);
define('MOD_BOOKING_CONDPARAM_HARDCODED_ONLY', 1);
define('MOD_BOOKING_CONDPARAM_JSON_ONLY', 2);
define('MOD_BOOKING_CONDPARAM_MFORM_ONLY', 3);
define('MOD_BOOKING_CONDPARAM_CANBEOVERRIDDEN', 4);

// Define status for booking & subbooking options.
define('MOD_BOOKING_UNVERIFIED', 0);
define('MOD_BOOKING_PENDING', 1);
define('MOD_BOOKING_VERIFIED', 2);

// Define common bookin settings.
define('MOD_BOOKING_PAGINATIONDEF', 25);

// Define campaign types.
define('MOD_BOOKING_CAMPAIGN_TYPE_CUSTOMFIELD', 0);
define('MOD_BOOKING_CAMPAIGN_TYPE_BLOCKBOOKING', 1);

// Categories for option fields.
define('MOD_BOOKING_OPTION_FIELD_NECESSARY', 1);
define('MOD_BOOKING_OPTION_FIELD_STANDARD', 2); // This field is part of standard.
define('MOD_BOOKING_OPTION_FIELD_EASY', 3); // This field is part of easy.

// Define IDs of Fields.
define('MOD_BOOKING_OPTION_FIELD_PREPARE_IMPORT', 1); // Has to be the first field class.
define('MOD_BOOKING_OPTION_FIELD_ID', 10);
define('MOD_BOOKING_OPTION_FIELD_JSON', 11);
define('MOD_BOOKING_OPTION_FIELD_DUPLICATION', 12); // Needed for duplication to work.
define('MOD_BOOKING_OPTION_FIELD_USERCREATED', 18);
define('MOD_BOOKING_OPTION_FIELD_USERMODIFIED', 19);
define('MOD_BOOKING_OPTION_FIELD_RETURNURL', 20);
define('MOD_BOOKING_OPTION_FIELD_TIMECREATED', 22);
define('MOD_BOOKING_OPTION_FIELD_TIMEMODIFIED', 23);
define('MOD_BOOKING_OPTION_FIELD_FORMCONFIG', 25);
define('MOD_BOOKING_OPTION_FIELD_MOVEOPTION', 28);
define('MOD_BOOKING_OPTION_FIELD_TEMPLATE', 30);
define('MOD_BOOKING_OPTION_FIELD_TEXT', 40);
define('MOD_BOOKING_OPTION_FIELD_IDENTIFIER', 50);
define('MOD_BOOKING_OPTION_FIELD_OPTIONTYPE', 55);
define('MOD_BOOKING_OPTION_FIELD_TITLEPREFIX', 60);
define('MOD_BOOKING_OPTION_FIELD_EASY_TEXT', 61);
define('MOD_BOOKING_OPTION_FIELD_EASY_BOOKINGOPENINGTIME', 62);
define('MOD_BOOKING_OPTION_FIELD_EASY_BOOKINGCLOSINGTIME', 63);
define('MOD_BOOKING_OPTION_FIELD_EASY_AVAILABILITY_SELECTUSERS', 64);
define('MOD_BOOKING_OPTION_FIELD_EASY_AVAILABILITY_PREVIOUSLYBOOKED', 65);
define('MOD_BOOKING_OPTION_FIELD_DESCRIPTION', 70);
define('MOD_BOOKING_OPTION_FIELD_INVISIBLE', 80);
define('MOD_BOOKING_OPTION_FIELD_ANNOTATION', 90);
define('MOD_BOOKING_OPTION_FIELD_LOCATION', 100);
define('MOD_BOOKING_OPTION_FIELD_INSTITUTION', 110);
define('MOD_BOOKING_OPTION_FIELD_ADDRESS', 120);
define('MOD_BOOKING_OPTION_FIELD_OPTIONIMAGES', 130);
define('MOD_BOOKING_OPTION_FIELD_MAXANSWERS', 140);
define('MOD_BOOKING_OPTION_FIELD_MAXOVERBOOKING', 150);
define('MOD_BOOKING_OPTION_FIELD_MINANSWERS', 160);
define('MOD_BOOKING_OPTION_FIELD_MULTIPLEBOOKINGS', 165);
define('MOD_BOOKING_OPTION_FIELD_POLLURL', 170);
define('MOD_BOOKING_OPTION_FIELD_COURSEID', 180); // Course to enrol to.
define('MOD_BOOKING_OPTION_FIELD_ENROLMENTSTATUS', 185);
define('MOD_BOOKING_OPTION_FIELD_GROUPID', 189);
define('MOD_BOOKING_OPTION_FIELD_ADDTOGROUP', 190);
define('MOD_BOOKING_OPTION_FIELD_DURATION', 195);
define('MOD_BOOKING_OPTION_FIELD_ENTITIES', 200);
define('MOD_BOOKING_OPTION_FIELD_SHOPPPINGCART', 205);
define('MOD_BOOKING_OPTION_FIELD_OPTIONDATES', 210);
define('MOD_BOOKING_OPTION_FIELD_COURSESTARTTIME', 220); // Replaced with optiondates class.
define('MOD_BOOKING_OPTION_FIELD_COURSEENDTIME', 230); // Replaced with optiondates class.
define('MOD_BOOKING_OPTION_FIELD_ADDTOCALENDAR', 240);
define('MOD_BOOKING_OPTION_FIELD_TEACHERS', 250);
define('MOD_BOOKING_OPTION_FIELD_RESPONSIBLECONTACT', 260);
define('MOD_BOOKING_OPTION_FIELD_PRICE', 270);
define('MOD_BOOKING_OPTION_FIELD_PRICEFORMULAADD', 280);
define('MOD_BOOKING_OPTION_FIELD_PRICEFORMULAMULTIPLY', 290);
define('MOD_BOOKING_OPTION_FIELD_PRICEFORMULAOFF', 300);
define('MOD_BOOKING_OPTION_FIELD_CREDITS', 310);
define('MOD_BOOKING_OPTION_FIELD_ELECTIVE', 320);
// 321-329 is reserved for booking extensions!
// 321 - MOD_BOOKING_OPTION_FIELD_EVASYSTESTFIELD.
define('MOD_BOOKING_OPTION_FIELD_COSTUMFIELDS', 330);
define('MOD_BOOKING_OPTION_FIELD_COMPETENCIES', 331);
define('MOD_BOOKING_OPTION_FIELD_AVAILABILITY', 340);
define('MOD_BOOKING_OPTION_FIELD_BOOKINGOPENINGTIME', 350);
define('MOD_BOOKING_OPTION_FIELD_BOOKINGCLOSINGTIME', 360);
define('MOD_BOOKING_OPTION_FIELD_SUBBOOKINGS', 370);
define('MOD_BOOKING_OPTION_FIELD_ACTIONS', 380);
define('MOD_BOOKING_OPTION_FIELD_ADVANCED', 390);
define('MOD_BOOKING_OPTION_FIELD_WAITFORCONFIRMATION', 391);
// 392-399 are reserved for confirmation workflows by bookingextension/confirmation_trainer/lib.php
// (392) and bookingextension/confirmation_supervisor/lib.php (393) - do not reuse here.
define('MOD_BOOKING_OPTION_FIELD_DISABLEBOOKINGUSERS', 400);
// 401 is the next free id (401-409 are otherwise unused; 501 below is separately reserved by
// bookingextension/respondapi/lib.php).
define('MOD_BOOKING_OPTION_FIELD_WAITLISTRECYCLING', 401);
define('MOD_BOOKING_OPTION_FIELD_DISABLECANCEL', 410);
define('MOD_BOOKING_OPTION_FIELD_CANCELUNTIL', 420);
define('MOD_BOOKING_OPTION_FIELD_ATTACHMENT', 430);
define('MOD_BOOKING_OPTION_FIELD_NOTIFICATIONTEXT', 440);
define('MOD_BOOKING_OPTION_FIELD_REMOVEAFTERMINUTES', 450);
define('MOD_BOOKING_OPTION_FIELD_HOWMANYUSERS', 470);
define('MOD_BOOKING_OPTION_FIELD_APPLYBOOKINGRULE', 475);
define('MOD_BOOKING_OPTION_FIELD_BEFOREBOOKEDTEXT', 480);
define('MOD_BOOKING_OPTION_FIELD_BEFORECOMPLETEDTEXT', 490);
define('MOD_BOOKING_OPTION_FIELD_AFTERCOMPLETEDTEXT', 500);
// 501-504 is reserved for booking extensions!
// 501 - MOD_BOOKING_OPTION_FIELD_RESPONDAPI.
define('MOD_BOOKING_OPTION_FIELD_CERTIFICATE', 505);
define('MOD_BOOKING_OPTION_FIELD_TICKET', 506);
define('MOD_BOOKING_OPTION_FIELD_RECURRINGOPTIONS', 510);
define('MOD_BOOKING_OPTION_FIELD_BOOKUSERS', 520);
define('MOD_BOOKING_OPTION_FIELD_TEMPLATESAVE', 600);
define('MOD_BOOKING_OPTION_FIELD_EVENTSLIST', 700);
define('MOD_BOOKING_OPTION_FIELD_RULES', 800);
define('MOD_BOOKING_OPTION_FIELD_SHAREDPLACES', 810);
define('MOD_BOOKING_OPTION_FIELD_AFTERSUBMITACTION', 999);

// To define execution of field methods.
define('MOD_BOOKING_EXECUTION_NORMAL', 0);
define('MOD_BOOKING_EXECUTION_POSTSAVE', 1);

// Definition of Header sections in option form.
define('MOD_BOOKING_HEADER_GENERAL', 'general');
define('MOD_BOOKING_HEADER_DATES', 'datesheader');
define('MOD_BOOKING_HEADER_TEACHERS', 'bookingoptionteachers');
define('MOD_BOOKING_HEADER_RESPONSIBLECONTACT', 'responsiblecontactheader');
define('MOD_BOOKING_HEADER_ADVANCEDOPTIONS', 'advancedoptions');
define('MOD_BOOKING_HEADER_BOOKINGOPTIONTEXT', 'textdependingonstatus');
define('MOD_BOOKING_HEADER_RECURRINGOPTIONS', 'recurringheader');
define('MOD_BOOKING_HEADER_TEMPLATES', 'templateheader');
define('MOD_BOOKING_HEADER_PRICE', 'bookingoptionprice');
define('MOD_BOOKING_HEADER_ELECTIVE', 'electivesettings');
define('MOD_BOOKING_HEADER_ACTIONS', 'bookingactionsheader');
define('MOD_BOOKING_HEADER_AVAILABILITY', 'availabilityconditionsheader');
define('MOD_BOOKING_HEADER_SUBBOOKINGS', 'bookingsubbookingsheader');
define('MOD_BOOKING_HEADER_CUSTOMFIELDS', 'category_'); // There can be multiple headers, with custom names.
define('MOD_BOOKING_HEADER_TEMPLATESAVE', 'templateheader');
define('MOD_BOOKING_HEADER_COURSES', 'coursesheader');
define('MOD_BOOKING_HEADER_RULES', 'rulesheader');
define('MOD_BOOKING_HEADER_CERTIFICATE', 'certificateheader');
define('MOD_BOOKING_HEADER_TICKET', 'ticketheader');
define('MOD_BOOKING_HEADER_COMPETENCIES', 'competenciesheader');
define('MOD_BOOKING_HEADER_ASKFORCONFIRMATION', 'askforconfirmationheader');
define('MOD_BOOKING_HEADER_SHAREDPLACES', 'sharedplaces');

define('MOD_BOOKING_MAX_CUSTOM_FIELDS', 3);
define('MOD_BOOKING_FORM_OPTIONDATEID', 'optiondateid_');
define('MOD_BOOKING_FORM_DAYSTONOTIFY', 'daystonotify_');
define('MOD_BOOKING_FORM_COURSESTARTTIME', 'coursestarttime_');
define('MOD_BOOKING_FORM_COURSEENDTIME', 'courseendtime_');
define('MOD_BOOKING_FORM_DELETEDATE', 'deletedate_');

// SQL Filter.
define('MOD_BOOKING_SQL_FILTER_INACTIVE', 0);
define('MOD_BOOKING_SQL_FILTER_ACTIVE_JSON_BO', 1);
define('MOD_BOOKING_SQL_FILTER_ACTIVE_BO_TIME', 2);

// Tracking of changes can be excluded for classes (fields).
// Implement this as setting if needed.
define('MOD_BOOKING_CLASSES_EXCLUDED_FROM_CHANGES_TRACKING', [
]);

// Overlapping handling.
define('MOD_BOOKING_COND_OVERLAPPING_HANDLING_EMPTY', 0);
define('MOD_BOOKING_COND_OVERLAPPING_HANDLING_WARN', 1);
define('MOD_BOOKING_COND_OVERLAPPING_HANDLING_BLOCK', 2);

// Autoenrol status.
define('MOD_BOOKING_AUTOENROL_STATUS_EXCEPTION', 0);
define('MOD_BOOKING_AUTOENROL_STATUS_ALREADY_ENROLLED', 1);
define('MOD_BOOKING_AUTOENROL_STATUS_SUCCESS', 2);
define('MOD_BOOKING_AUTOENROL_STATUS_LINK_NOT_VALID', 3);
define('MOD_BOOKING_AUTOENROL_STATUS_NO_MORE_SEATS', 4);
define('MOD_BOOKING_AUTOENROL_STATUS_LOGGED_IN_AS_GUEST', 5);
define('MOD_BOOKING_AUTOENROL_STATUS_WAITINGLIST', 6);
define('MOD_BOOKING_AUTOENROL_STATUS_BLOCKED_BY_CONDITION', 7);
// The booking answer the enrollink bundle belongs to was cancelled - the link is dead.
define('MOD_BOOKING_AUTOENROL_STATUS_BUNDLE_CANCELLED', 8);

// Status for user submit response (enrolment into bookingoption).
// 1 if we just added this booking option to the shopping cart, 2 for confirmation.
define('MOD_BOOKING_BO_SUBMIT_STATUS_DEFAULT', 0);
define('MOD_BOOKING_BO_SUBMIT_STATUS_ADDED_TO_CART', 1);
define('MOD_BOOKING_BO_SUBMIT_STATUS_CONFIRMATION', 2);
define('MOD_BOOKING_BO_SUBMIT_STATUS_UN_CONFIRM', 3);
define('MOD_BOOKING_BO_SUBMIT_STATUS_AUTOENROL', 4);
define('MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_CONDITIONS_BLOCKING', 5);
define('MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_NOOVERBOOKING', 6);
define('MOD_BOOKING_BO_SUBMIT_STATUS_BOOKOTHEROPTION_FORCE', 7);

// Instance specific settings for cancellation.
define('MOD_BOOKING_CANCANCELBOOK_ABSOLUTE', 0);
define('MOD_BOOKING_CANCANCELBOOK_RELATIVE', 1);
define('MOD_BOOKING_CANCANCELBOOK_UNLIMITED', 2);

// Enrol multiple users form mode.
define('MOD_BOOKING_ENROLMULTIPLEUSERS_CHECKBOX', 0);
define('MOD_BOOKING_ENROLMULTIPLEUSERS_ALSOBOOKMYSELF', 1);
define('MOD_BOOKING_ENROLMULTIPLEUSERS_DONOTBOOKMYSELF', 2);

// Enrol into group of current course.
define('MOD_BOOKING_ENROL_INTO_GROUP_OF_BOOKINGOPTION', -1);
define('MOD_BOOKING_ENROL_GROUPTYPE_SOURCECOURSE', 'sourcecourseboid_');
define('MOD_BOOKING_ENROL_GROUPTYPE_TARGETCOURSE', 'targetcourseboid_');

// Recurring options.
define('MOD_BOOKING_ALL_CHILDRED_UNLINK', 1);
define('MOD_BOOKING_ALL_CHILDRED_DELETE', 2);
define('MOD_BOOKING_RECURRING_UPDATE_CHILDREN', 1);
define('MOD_BOOKING_RECURRING_UPDATE_SIBLINGS', 2);
define('MOD_BOOKING_RECURRING_DONTUPDATE', 0);
define('MOD_BOOKING_RECURRING_APPLY_TO_CHILDREN', 1);
define('MOD_BOOKING_RECURRING_OVERWRITE_CHILDREN', 2);
define('MOD_BOOKING_RECURRING_APPLY_TO_SIBLINGS', 3);
define('MOD_BOOKING_RECURRING_OVERWRITE_SIBLINGS', 4);

// Define booking option visibility status.
define('MOD_BOOKING_OPTION_VISIBLE', 0);
define('MOD_BOOKING_OPTION_INVISIBLE', 1);
define('MOD_BOOKING_OPTION_VISIBLEWITHLINK', 2);

// Define visibility override modes for option listing contexts (e.g. teacher own page).
define('MOD_BOOKING_VISIBILITY_OVERRIDE_DEFAULT', 0);
define('MOD_BOOKING_VISIBILITY_OVERRIDE_FULLYINVISIBLE', 1);
define('MOD_BOOKING_VISIBILITY_OVERRIDE_DIRECTLINKONLY', 2);
define('MOD_BOOKING_VISIBILITY_OVERRIDE_BOTH', 3);

/**
 * Booking get coursemodule info.
 *
 * @param stdClass $cm
 * @return cached_cm_info
 */
function booking_get_coursemodule_info($cm) {
    $info = new cached_cm_info();
    $booking = singleton_service::get_instance_of_booking_by_cmid((int)$cm->id);
    $booking->apply_tags();
    if (!empty($booking->settings->name)) {
        $info->name = $booking->settings->name;
    }

    // Populate the custom completion rules as key => value pairs, but only if the completion mode is 'automatic'.
    if (
        $cm->completion == COMPLETION_TRACKING_AUTOMATIC
        && !empty($booking->settings)
    ) {
        $info->customdata['customcompletionrules']['completionoptioncompleted'] = $booking->settings->enablecompletion;
    }
    return $info;
}

/**
 * Serves the booking / option files.
 *
 * @package  mod_booking
 * @category files
 * @param stdClass $course course object
 * @param stdClass $cm course module object
 * @param stdClass $context context object
 * @param string $filearea file area
 * @param array $args extra arguments
 * @param bool $forcedownload whether or not force download
 * @param array $options additional options affecting the file serving
 * @return ?bool false if file not found, does not return if found - justsend the file
 *
 * @throws coding_exception
 * @throws moodle_exception
 * @throws require_login_exception
 */
function booking_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []): ?bool {

    // Check the contextlevel is as expected - if your plugin is a block.
    // We need context course if wee like to acces template files.
    if (!in_array($context->contextlevel, [CONTEXT_MODULE, CONTEXT_COURSE, CONTEXT_SYSTEM], true)) {
        return false;
    }

    // Every file area has its audience: images and logos are public, attachments need a login and
    // the right to view the booking instance, areas without a rule are not delivered.
    if (!\mod_booking\local\file_access::can_access_area((string)$filearea, $context)) {
        return false;
    }

    // Leave this line out if you set the itemid to null in make_pluginfile_url (set $itemid to 0 instead).
    $itemid = array_shift($args); // The first item in the $args array.
                                  // Use the itemid to retrieve any relevant data records and
                                  // perform any security checks to see if the
                                  // user really does have access to the file in question.
                                  // Extract the filename / filepath from the $args array.
    $filename = array_pop($args); // The last item in the $args array.
    if (!$args) {
        // Var $args is empty => the path is '/'.
        $filepath = '/';
    } else {
        // Var $args contains elements of the filepath.
        $filepath = '/' . implode('/', $args) . '/';
    }

    // Entry tickets are personal documents: their own authorization, and no caching, so a browser
    // shared by several accounts never hands the PDF of one user to the next one logged in.
    $lifetime = null;
    if ($filearea === 'tickets') {
        global $DB;
        require_login($course, false, $cm);
        $ticket = $DB->get_record('booking_tickets', ['id' => $itemid]);
        if (empty($ticket) || !\mod_booking\local\ticket\ticket_manager::can_download($ticket, (int) $cm->id)) {
            return false;
        }
        $lifetime = 0;
    }

    // Retrieve the file from the Files API.
    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'mod_booking', $filearea, $itemid, $filepath, $filename);
    if (!$file) {
        return false; // The file does not exist.
    }

    // Send the file back to the browser (default cache lifetime, no filtering; tickets uncached).
    send_stored_file($file, $lifetime, 0, true, $options);
}

/**
 * Booking user outline.
 *
 * @param object $course
 * @param object $user
 * @param object $mod
 * @param object $booking
 *
 * @return stdClass|null
 *
 */
function booking_user_outline($course, $user, $mod, $booking) {
    global $DB;
    if (
        $answer = $DB->get_record(
            'booking_answers',
            ['bookingid' => $booking->id, 'userid' => $user->id, 'waitinglist' => 0]
        )
    ) {
        $result = new stdClass();
        $result->info = "'" . format_string(booking_get_option_text($booking, $answer->optionid)) .
                 "'";
        $result->time = $answer->timemodified;
        return $result;
    }
    return null;
}

/**
 * Callback for the "Complete" report - prints the activity summary for the given user.
 *
 * @param stdClass $course
 * @param stdClass $user
 * @param stdClass $mod
 * @param object $booking
 *
 * @throws coding_exception
 * @throws dml_exception
 *
 * @return void
 */
function booking_user_complete($course, $user, $mod, $booking) {
    global $DB;
    if (
        $answer = $DB->get_record(
            'booking_answers',
            ["bookingid" => $booking->id, "userid" => $user->id]
        )
    ) {
        $result = new stdClass();
        $result->info = "'" . format_string(booking_get_option_text($booking, $answer->optionid)) .
                 "'";
        $result->time = $answer->timemodified;
        echo get_string("answered", "booking") . ": $result->info. " .
                 get_string("updated", '', userdate($result->time));
    } else {
        print_string("notanswered", "booking");
    }
}

/**
 * Booking supports.
 *
 * @param bool $feature
 *
 * @return bool|null|string
 *
 */
function booking_supports($feature) {
    switch ($feature) {
        case FEATURE_GROUPS:
            return true;
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return false;
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return true;
        case FEATURE_RATE:
            return true;
        case FEATURE_GRADE_OUTCOMES:
            return false;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_COMMENT:
            return true;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_ADMINISTRATION;
        default:
            return null;
    }
}

/**
 * Running addtional permission check on plugin, for example, plugins may have switch to turn on/off comments option,
 * this callback will affect UI display, not like pluginname_comment_validate only throw exceptions.
 *
 * @package mod_booking
 * @category comment
 *
 * @param object $commentparam
 *
 * @return array
 *
 * @throws dml_exception
 */
function booking_comment_permissions($commentparam): array {
    global $DB, $USER;

    $odata = $DB->get_record('booking_options', ['id' => $commentparam->itemid]);
    $bdata = $DB->get_record('booking', ['id' => $odata->bookingid]);

    switch ($bdata->comments) {
        case 0:
            return ['post' => false, 'view' => false];
        case 1:
            return ['post' => true, 'view' => true];
        case 2:
            $udata = $DB->get_record(
                'booking_answers',
                ['userid' => $USER->id, 'optionid' => $commentparam->itemid]
            );
            if ($udata) {
                return ['post' => true, 'view' => true];
            } else {
                return ['post' => false, 'view' => true];
            }
        case 3:
            $udata = $DB->get_record(
                'booking_answers',
                ['userid' => $USER->id, 'optionid' => $commentparam->itemid]
            );
            if ($udata && $udata->completed == 1) {
                return ['post' => true, 'view' => true];
            } else {
                return ['post' => false, 'view' => true];
            }
    }
    return [];
}

/**
 * Validate comment parameter before perform other comments actions.
 *
 * @param stdClass $commentparam { context => context the context object
 *                                  courseid => int course id
 *                                  cm => stdClass course module object
 *                                  commentarea => string comment area
 *                                  itemid => int itemid }
 * @return bool
 * @throws coding_exception
 * @throws comment_exception
 * @throws dml_exception
 * @category comment
 * @package mod_booking
 */
function booking_comment_validate(stdClass $commentparam): bool {
    global $DB;

    if ($commentparam->commentarea != 'booking_option') {
        throw new comment_exception('invalidcommentarea');
    }
    if (!$record = $DB->get_record('booking_options', ['id' => $commentparam->itemid])) {
        throw new comment_exception('invalidcommentitemid');
    }
    if ($record->id) {
        $booking = $DB->get_record('booking', ['id' => $record->bookingid]);
    }
    if (!$booking) {
        throw new comment_exception('invalidid', 'data');
    }
    if (!$course = $DB->get_record('course', ['id' => $booking->course])) {
        throw new comment_exception('coursemisconf');
    }
    if (!$cm = get_coursemodule_from_instance('booking', $booking->id, $course->id)) {
        throw new comment_exception('invalidcoursemodule');
    }
    $context = context_module::instance($cm->id);

    // Validate context id.
    if ($context->id != $commentparam->context->id) {
        throw new comment_exception('invalidcontext');
    }
    return true;
}

/**
 * Store the instance default for the relative per-slot move/cancel deadline in the booking JSON.
 *
 * An empty value (or unset) means "inherit the site default" and removes the key, so the policy
 * falls back to the plugin admin default.
 *
 * @param object $booking the booking instance data (modified by reference via the json field)
 * @return void
 */
function booking_store_slot_change_deadline_default($booking) {
    $value = $booking->slot_change_deadline_minutes ?? '';
    if ($value === '' || $value === null) {
        booking::remove_key_from_json($booking, 'slot_change_deadline_minutes');
    } else {
        booking::add_data_to_json($booking, 'slot_change_deadline_minutes', (int)$value);
    }
}

/**
 * Store the instance default for the slot minimum notice before slot start in the booking JSON.
 *
 * An empty value (or unset) means "inherit the site default" and removes the key.
 *
 * @param object $booking the booking instance data (modified by reference via the json field)
 * @return void
 */
function booking_store_slot_booking_notice_default($booking) {
    $value = $booking->slot_booking_notice_minutes ?? '';
    if ($value === '' || $value === null) {
        booking::remove_key_from_json($booking, 'slot_booking_notice_minutes');
    } else {
        booking::add_data_to_json($booking, 'slot_booking_notice_minutes', max(0, (int)$value));
    }
}

/**
 * Store the settings of the course => booking option auto-creation in the booking JSON.
 *
 * Only runs when the setting was part of the submitted data, so programmatic updates (e.g. from instance
 * templates or the wizard) never touch the keys. A category of 0 switches the feature off and removes all keys.
 *
 * @param object $booking the booking instance data (modified by reference via the json field)
 * @return void
 */
function booking_store_autocreateoption_settings($booking) {
    if (!isset($booking->autocreateoptioncategoryid)) {
        return;
    }
    $categoryid = (int)$booking->autocreateoptioncategoryid;
    if ($categoryid <= 0) {
        booking::remove_key_from_json($booking, autocreateoption::JSONKEY_CATEGORY);
        booking::remove_key_from_json($booking, autocreateoption::JSONKEY_TEMPLATE);
        booking::remove_key_from_json($booking, autocreateoption::JSONKEY_LINKCOURSE);
        booking::remove_key_from_json($booking, autocreateoption::JSONKEY_SYNCENROLMENTS);
        booking::remove_key_from_json($booking, autocreateoption::JSONKEY_SYNCCOMPLETION);
        return;
    }
    booking::add_data_to_json($booking, autocreateoption::JSONKEY_CATEGORY, $categoryid);
    $templateid = (int)($booking->autocreateoptiontemplateid ?? 0);
    if ($templateid > 0) {
        booking::add_data_to_json($booking, autocreateoption::JSONKEY_TEMPLATE, $templateid);
    } else {
        booking::remove_key_from_json($booking, autocreateoption::JSONKEY_TEMPLATE);
    }
    // The checkbox always submits 0 or 1 when it is part of the form. Programmatic calls that leave it out get the
    // default: the created option is connected to the new course.
    if (!isset($booking->autocreateoptionlinkcourse)) {
        $linkcourse = 1;
    } else {
        $linkcourse = empty($booking->autocreateoptionlinkcourse) ? 0 : 1;
    }
    booking::add_data_to_json($booking, autocreateoption::JSONKEY_LINKCOURSE, $linkcourse);
    // Book the users enrolled in the course into the created option, and complete the booking when the course is
    // completed. Both off unless explicitly switched on, programmatic calls that leave a checkbox out keep its
    // stored value.
    if (isset($booking->autocreateoptionsyncenrolments)) {
        if (empty($booking->autocreateoptionsyncenrolments)) {
            booking::remove_key_from_json($booking, autocreateoption::JSONKEY_SYNCENROLMENTS);
        } else {
            booking::add_data_to_json($booking, autocreateoption::JSONKEY_SYNCENROLMENTS, 1);
        }
    }
    if (isset($booking->autocreateoptionsynccompletion)) {
        if (empty($booking->autocreateoptionsynccompletion)) {
            booking::remove_key_from_json($booking, autocreateoption::JSONKEY_SYNCCOMPLETION);
        } else {
            booking::add_data_to_json($booking, autocreateoption::JSONKEY_SYNCCOMPLETION, 1);
        }
    }
}

/**
 * Whether the course enrolment sync of the option auto-creation is switched on in a booking JSON.
 *
 * @param string|null $json the JSON column of a booking instance
 * @return bool
 */
function booking_autocreateoption_syncs_enrolments(?string $json): bool {
    $json = empty($json) ? null : json_decode($json);
    return !empty($json->{autocreateoption::JSONKEY_CATEGORY})
        && !empty($json->{autocreateoption::JSONKEY_SYNCENROLMENTS});
}

/**
 * Store the instance defaults for the sign-in sheet download in the booking JSON.
 *
 * Only runs when the sign-in sheet section of mod_form was part of the submitted
 * data, so programmatic updates (e.g. from instance templates) never touch the key.
 *
 * @param object $booking the booking instance data (modified by reference via the json field)
 * @return void
 */
function booking_store_signinsheet_instance_settings($booking) {
    if (!isset($booking->signinsheetusepluginconfig)) {
        return;
    }

    $config = ['usepluginconfig' => empty($booking->signinsheetusepluginconfig) ? 0 : 1];
    $formfields = [
        'orientation' => 'signinsheetorientation',
        'orderby' => 'signinsheetorderby',
        'addemptyrows' => 'signinsheetaddemptyrows',
        'pdftitle' => 'signinsheetpdftitle',
        'pdfsessions' => 'signinsheetpdfsessions',
        'signinextrasessioncols' => 'signinsheetextrasessioncols',
        'includeteachers' => 'signinsheetincludeteachers',
        'saveasformat' => 'signinsheetsaveasformat',
    ];
    // Keep previously stored values for fields the current mode does not show
    // (e.g. addemptyrows in HTML template mode), so switching modes loses nothing.
    $stored = (array)(booking::get_value_of_json_by_key((int)($booking->id ?? 0), signinsheet_config::JSONKEY) ?? []);
    foreach ($formfields as $key => $field) {
        if (isset($booking->$field)) {
            $config[$key] = $booking->$field;
        } else if (isset($stored[$key])) {
            $config[$key] = $stored[$key];
        }
    }
    booking::add_data_to_json($booking, signinsheet_config::JSONKEY, (object)$config);
}

/**
 * Normalizes one of the field list settings (multi selects) to a clean comma separated string.
 *
 * The field lists are consumed with explode(',', ...) without trimming, so a value carrying
 * whitespace (e.g. a line wrapped string literal) would silently lose every field behind the
 * first blank. Values that are missing or empty fall back to the given default, so instances
 * created outside mod_form (webservices, wizard, generators) still render their standard columns.
 *
 * @param mixed $value the value as passed by the caller: array, comma separated string or nothing
 * @param string $default the default list to fall back to when nothing usable was given
 * @return string
 */
function booking_normalize_fieldlist($value, string $default): string {
    $values = is_array($value) ? $value : explode(',', (string) $value);
    $values = array_filter(array_map('trim', $values), fn($field) => $field !== '');
    return empty($values) ? $default : implode(',', $values);
}

/**
 * Given an object containing all the necessary data this will create a new instance and return the id number of the new instance.
 *
 * @param object $booking
 * @return number $bookingid
 */
function booking_add_instance($booking) {
    global $DB, $CFG;

    $booking->timemodified = time();

    // Nothing (or an empty selection) given: fall back to the defaults, an empty
    // string would render the manage responses page without any standard columns.
    $booking->responsesfields = booking_normalize_fieldlist(
        $booking->responsesfields ?? null,
        MOD_BOOKING_RESPONSES_DEFAULTFIELDS
    );

    if (isset($booking->additionalfields) && is_array($booking->additionalfields) && count($booking->additionalfields) > 0) {
        $booking->additionalfields = implode(',', $booking->additionalfields);
    } else if (!isset($booking->additionalfields) || is_array($booking->additionalfields)) {
        // Keep an already imploded string as it is (e.g. when a DB record is passed).
        $booking->additionalfields = null;
    }

    if (isset($booking->categoryid) && is_array($booking->categoryid) && count($booking->categoryid) > 0) {
        $booking->categoryid = implode(',', $booking->categoryid);
    } else if (!isset($booking->categoryid) || is_array($booking->categoryid)) {
        // Keep an already imploded string as it is (e.g. when a DB record is passed).
        $booking->categoryid = null;
    }

    if (empty($booking->templateid)) {
        $booking->templateid = 0;
    }

    $booking->iselective = !empty($booking->iselective) ? $booking->iselective : 0;

    if (empty($booking->timerestrict)) {
        $booking->timeopen = $booking->timeclose = 0;
    }

    $booking->showviews = booking_normalize_fieldlist($booking->showviews ?? null, MOD_BOOKING_SHOWVIEWS_DEFAULTFIELDS);

    $booking->reportfields = booking_normalize_fieldlist($booking->reportfields ?? null, MOD_BOOKING_REPORT_DEFAULTFIELDS);

    $booking->optionsfields = booking_normalize_fieldlist(
        $booking->optionsfields ?? null,
        MOD_BOOKING_BOOKINGOPTION_DEFAULTFIELDS
    );

    $booking->optionsdownloadfields = booking_normalize_fieldlist(
        $booking->optionsdownloadfields ?? null,
        MOD_BOOKING_BOOKINGOPTION_DEFAULTFIELDS
    );

    $booking->signinsheetfields = booking_normalize_fieldlist(
        $booking->signinsheetfields ?? null,
        MOD_BOOKING_SIGNINSHEET_DEFAULTFIELDS
    );

    // Copy the text fields out.
    $booking->bookedtext = $booking->bookedtext['text'] ?? $booking->bookedtext ?? null;
    $booking->notificationtext = $booking->notificationtext['text'] ?? $booking->notificationtext ?? null;
    $booking->waitingtext = $booking->waitingtext['text'] ?? $booking->waitingtext ?? null;
    $booking->notifyemail = $booking->notifyemail['text'] ?? $booking->notifyemail ?? null;
    $booking->notifyemailteachers = $booking->notifyemailteachers['text'] ?? $booking->notifyemailteachers ?? null;
    $booking->statuschangetext = $booking->statuschangetext['text'] ?? $booking->statuschangetext ?? null;
    $booking->deletedtext = $booking->deletedtext['text'] ?? $booking->deletedtext ?? null;
    $booking->bookingchangedtext = $booking->bookingchangedtext['text'] ?? $booking->bookingchangedtext ?? null;
    $booking->pollurltext = $booking->pollurltext['text'] ?? $booking->pollurltext ?? null;
    $booking->pollurlteacherstext = $booking->pollurlteacherstext['text'] ?? $booking->pollurlteacherstext ?? null;
    $booking->activitycompletiontext = $booking->activitycompletiontext['text'] ?? $booking->activitycompletiontext ?? null;
    $booking->userleave = $booking->userleave['text'] ?? $booking->userleave ?? null;
    $booking->beforebookedtext = $booking->beforebookedtext['text'] ?? null;
    $booking->beforecompletedtext = $booking->beforecompletedtext['text'] ?? null;
    $booking->aftercompletedtext = $booking->aftercompletedtext['text'] ?? null;

    if (!empty($booking->disablecancel)) {
        booking::add_data_to_json($booking, "disablecancel", 1);
    }
    if (!empty($booking->cancancelbook)) {
        if (isset($booking->cancelrelativedate)) {
            // We need to store the chosen value (absolute, relative, unlimited) in the JSON.
            booking::add_data_to_json($booking, "cancelrelativedate", $booking->cancelrelativedate);
            if ($booking->cancelrelativedate == MOD_BOOKING_CANCANCELBOOK_ABSOLUTE && isset($booking->allowupdatetimestamp)) {
                // Add relative cancelling days to JSON.
                booking::add_data_to_json($booking, "allowupdatetimestamp", $booking->allowupdatetimestamp);
            }
        }
    }
    // Slot booking: instance default for the relative per-slot move/cancel deadline ('' = inherit).
    booking_store_slot_change_deadline_default($booking);
    // Slot booking: instance default for the minimum notice before slot start ('' = inherit).
    booking_store_slot_booking_notice_default($booking);
    // Instance defaults for the sign-in sheet download are stored in the JSON.
    booking_store_signinsheet_instance_settings($booking);
    // Course => booking option auto-creation for a linked course category is stored in the JSON.
    booking_store_autocreateoption_settings($booking);

    if (isset($booking->viewparam)) {
        // Save list view as default value.
        booking::add_data_to_json($booking, "viewparam", MOD_BOOKING_VIEW_PARAM_LIST);
    }
    if (empty($booking->switchtemplates)) {
        // By default, template switcher is turned off.
        booking::add_data_to_json($booking, 'switchtemplates', 0);
    } else {
        booking::add_data_to_json($booking, 'switchtemplates', $booking->switchtemplates);
        // Only if template switcher is active, we store values for selected templates.
        if (empty($booking->switchtemplatesselection)) {
            // By default, use all possible templates.
            booking::add_data_to_json($booking, 'switchtemplatesselection', array_keys(booking::get_array_of_possible_views()));
        } else {
                booking::add_data_to_json($booking, 'switchtemplatesselection', $booking->switchtemplatesselection);
        }
    }
    if (isset($booking->disablebooking)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::add_data_to_json($booking, "disablebooking", $booking->disablebooking);
    }
    if (isset($booking->overwriteblockingwarnings)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::add_data_to_json($booking, "overwriteblockingwarnings", $booking->overwriteblockingwarnings);
    }
    if (isset($booking->billboardtext)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::add_data_to_json($booking, "billboardtext", $booking->billboardtext);
    }

    if (!empty($booking->maxoptionsfromcategoryvalue)) {
        $submitdata = [];
        $field = get_config('booking', 'maxoptionsfromcategoryfield');
        $fieldcontroller = wbt_field_controller_info::get_instance_by_shortname($field, 'mod_booking', 'booking');
        foreach ($booking->maxoptionsfromcategoryvalue as $id) {
            $localizedstring = $fieldcontroller->get_option_value_by_key($id, false);
            $submitdata[$id] = [
                        'count' => $booking->maxoptionsfromcategorycount,
                        'localizedstring' => $localizedstring,
                ];
        }
        booking::add_data_to_json($booking, "maxoptionsfromcategory", json_encode($submitdata));
        booking::add_data_to_json($booking, "maxoptionsfrominstance", $booking->maxoptionsfrominstance);
    }

    if (isset($booking->customfieldsforfilter)) {
        $customfields = booking_handler::get_customfields($booking->customfieldsforfilter);
        $fieldsfordb = [];
        foreach ($customfields as $field) {
            $fieldsfordb[$field->shortname] = $field->name;
        }
        booking::add_data_to_json($booking, "customfieldsforfilter", $fieldsfordb);
    }

    if (!empty($booking->customfieldsforview)) {
        $customfields = booking_handler::get_customfields($booking->customfieldsforview);
        $fieldsfordb = array_values(array_map(fn($field) => $field->shortname, $customfields));
        booking::add_data_to_json($booking, "customfieldsforview", $fieldsfordb);
    }

    if (!empty($booking->fulltextsearchcolumns)) {
        booking::add_data_to_json($booking, "fulltextsearchcolumns", array_values($booking->fulltextsearchcolumns));
    }

    // Priority of the search results. The form of a new instance presets "titleprefix,text".
    $searchprioritycolumns = booking::prepare_searchprioritycolumns($booking->searchprioritycolumns ?? []);
    if (!empty($searchprioritycolumns)) {
        booking::add_data_to_json($booking, "searchprioritycolumns", $searchprioritycolumns);
    }

    if (isset($booking->addtogroupofcurrentcourse)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::add_data_to_json($booking, "addtogroupofcurrentcourse", $booking->addtogroupofcurrentcourse);
    }
    if (!empty($booking->unenrolfromgroupofcurrentcourse)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::add_data_to_json($booking, "unenrolfromgroupofcurrentcourse", 1);
    }

    // If no policy was entered, we still have to check for HTML tags.
    if (!isset($booking->bookingpolicy) || empty(strip_tags($booking->bookingpolicy))) {
        $booking->bookingpolicy = '';
    }

    if (isset($booking->circumventavailabilityconditions) && !empty($booking->circumventavailabilityconditions)) {
        $data = [
            'cvpwd' => $booking->circumventpassword ?? '',
        ];
        // This will store the correct JSON to $optionvalues->json.
        booking::add_data_to_json($booking, "circumventcond", $data);
    }

    // Insert answer options from mod_form.
    $booking->id = $DB->insert_record("booking", $booking);

    $cmid = $booking->coursemodule;
    $context = context_module::instance($cmid);

    if ($draftitemid = file_get_submitted_draft_itemid('myfilemanager')) {
        file_save_draft_area_files(
            $draftitemid,
            $context->id,
            'mod_booking',
            'myfilemanager',
            $booking->id,
            ['subdirs' => false, 'maxfiles' => 50]
        );
    }

    if ($draftitemid = file_get_submitted_draft_itemid('bookingimages')) {
        file_save_draft_area_files(
            $draftitemid,
            $context->id,
            'mod_booking',
            'bookingimages',
            $booking->id,
            ['subdirs' => false, 'maxfiles' => 500]
        );
    }

    if ($draftitemid = file_get_submitted_draft_itemid('signinlogoheader')) {
        file_save_draft_area_files(
            $draftitemid,
            $context->id,
            'mod_booking',
            'signinlogoheader',
            $booking->id,
            ['subdirs' => false, 'maxfiles' => 1]
        );
    }

    if ($draftitemid = file_get_submitted_draft_itemid('signinlogofooter')) {
        file_save_draft_area_files(
            $draftitemid,
            $context->id,
            'mod_booking',
            'signinlogofooter',
            $booking->id,
            ['subdirs' => false, 'maxfiles' => 1]
        );
    }

    if (isset($booking->tags)) {
        core_tag_tag::set_item_tags('mod_booking', 'booking', $booking->id, $context, $booking->tags);
    }

    if (!empty($booking->option)) {
        foreach ($booking->option as $key => $value) {
            $value = trim($value);
            if (!empty($value)) {
                $option = new stdClass();
                $option->text = $value;
                $option->bookingid = $booking->id;
                if (isset($booking->limit[$key])) {
                    $option->maxanswers = $booking->limit[$key];
                }
                $option->timemodified = time();
                $DB->insert_record("booking_options", $option);
            }
        }
    }

    booking_grade_item_update($booking);

    // When adding an instance, we need to invalidate the cache for booking instances.
    booking::purge_cache_for_booking_instance_by_cmid($cmid, false, false, false);

    return $booking->id;
}

/**
 * Given an object containing all the necessary data this will update an existing instance.
 *
 * @param stdClass|booking $booking
 * @return bool
 */
function booking_update_instance($booking) {
    global $DB, $CFG;
    // We have to prepare the bookingclosingtimes as an $arrray, currently they are in $booking as $key (string).
    $booking->id = $booking->instance;
    $bookingid = $booking->id;
    $bookingsettings = singleton_service::get_instance_of_booking_settings_by_bookingid($bookingid);

    $booking->timemodified = time();
    $cm = get_coursemodule_from_instance('booking', $booking->id);
    $context = context_module::instance($cm->id);

    if (isset($booking->showviews) && is_array($booking->showviews) && count($booking->showviews) > 0) {
        $booking->showviews = implode(',', $booking->showviews);
    } else if (!isset($booking->showviews) || is_array($booking->showviews)) {
        // Keep an already imploded string as it is (e.g. when a DB record is passed).
        $booking->showviews = '';
    }

    // Only touch the field lists that were actually submitted: a property left unset means
    // the element was not part of the form, so update_record() keeps the stored value.
    // An explicitly empty selection falls back to the defaults, an empty string would
    // render the manage responses page without any standard columns.
    if (isset($booking->responsesfields)) {
        $booking->responsesfields = booking_normalize_fieldlist(
            $booking->responsesfields,
            MOD_BOOKING_RESPONSES_DEFAULTFIELDS
        );
    }

    if (isset($booking->reportfields)) {
        $booking->reportfields = booking_normalize_fieldlist($booking->reportfields, MOD_BOOKING_REPORT_DEFAULTFIELDS);
    }

    if (isset($booking->signinsheetfields)) {
        $booking->signinsheetfields = booking_normalize_fieldlist(
            $booking->signinsheetfields,
            MOD_BOOKING_SIGNINSHEET_DEFAULTFIELDS
        );
    }

    if (empty($booking->templateid)) {
        $booking->templateid = 0;
    }

    // The elective settings are only part of the form with an active PRO license.
    // As iselective is an advcheckbox, it always submits 0 or 1 when rendered: a missing
    // key means the element was not part of the form (e.g. no PRO license), so the
    // property is left unset and update_record() keeps the stored value.
    if (isset($booking->iselective)) {
        $booking->iselective = !empty($booking->iselective) ? $booking->iselective : 0;
    }

    $booking->optionsfields = booking_normalize_fieldlist(
        $booking->optionsfields ?? null,
        MOD_BOOKING_BOOKINGOPTION_DEFAULTFIELDS
    );

    $booking->optionsdownloadfields = booking_normalize_fieldlist(
        $booking->optionsdownloadfields ?? null,
        MOD_BOOKING_BOOKINGOPTION_DEFAULTFIELDS
    );

    if (isset($booking->categoryid) && is_array($booking->categoryid) && count($booking->categoryid) > 0) {
        $booking->categoryid = implode(',', $booking->categoryid);
    } else if (!isset($booking->categoryid) || is_array($booking->categoryid)) {
        // Keep an already imploded string as it is (e.g. when a DB record is passed).
        $booking->categoryid = null;
    }

    if (empty($booking->assessed)) {
        $booking->assessed = 0;
    }

    if (empty($booking->ratingtime) || empty($booking->assessed)) {
        $booking->assesstimestart = 0;
        $booking->assesstimefinish = 0;
    }

    if (isset($booking->tags)) {
        core_tag_tag::set_item_tags('mod_booking', 'booking', $booking->id, $context, $booking->tags);
    }

    if (!empty($booking->signinlogoheader)) {
        file_save_draft_area_files(
            $booking->signinlogoheader,
            $context->id,
            'mod_booking',
            'signinlogoheader',
            $booking->id,
            ['subdirs' => false, 'maxfiles' => 1]
        );
    }

    if (!empty($booking->signinlogofooter)) {
        file_save_draft_area_files(
            $booking->signinlogofooter,
            $context->id,
            'mod_booking',
            'signinlogofooter',
            $booking->id,
            ['subdirs' => false, 'maxfiles' => 1]
        );
    }

    if (!empty($booking->myfilemanager)) {
        file_save_draft_area_files(
            $booking->myfilemanager,
            $context->id,
            'mod_booking',
            'myfilemanager',
            $booking->id,
            ['subdirs' => 0, 'maxbytes' => 0, 'maxfiles' => 50]
        );
    }

    if (!empty($booking->bookingimages)) {
        file_save_draft_area_files(
            $booking->bookingimages,
            $context->id,
            'mod_booking',
            'bookingimages',
            $booking->id,
            ['subdirs' => 0, 'maxbytes' => 0, 'maxfiles' => 500]
        );
    }

    if (empty($booking->timerestrict)) {
        $booking->timeopen = 0;
        $booking->timeclose = 0;
    }

    // If no policy was entered, we still have to check for HTML tags.
    // NOTE: $booking->bookingpolicy is a string! So we never use ['text'] here!
    if (!isset($booking->bookingpolicy) || empty(strip_tags($booking->bookingpolicy))) {
        $booking->bookingpolicy = '';
    }

    $booking->bookedtext = $booking->bookedtext['text'] ?? $booking->bookedtext ?? null;
    $booking->waitingtext = $booking->waitingtext['text'] ?? $booking->waitingtext ?? null;
    $booking->notifyemail = $booking->notifyemail['text'] ?? $booking->notifyemail ?? null;
    $booking->notifyemailteachers = $booking->notifyemailteachers['text'] ?? $booking->notifyemailteachers ?? null;
    $booking->statuschangetext = $booking->statuschangetext['text'] ?? $booking->statuschangetext ?? null;
    $booking->deletedtext = $booking->bookingchangedtext['text'] ?? $booking->bookingchangedtext ?? null;
    $booking->bookingchangedtext = $booking->bookingchangedtext['text'] ?? $booking->bookingchangedtext ?? null;
    $booking->pollurltext = $booking->pollurltext['text'] ?? $booking->pollurltext ?? null;
    $booking->pollurlteacherstext = $booking->pollurlteacherstext['text'] ?? $booking->pollurlteacherstext ?? null;
    $booking->activitycompletiontext = $booking->activitycompletiontext['text'] ?? $booking->activitycompletiontext ?? null;
    $booking->userleave = $booking->userleave['text'] ?? $booking->userleave ?? null;
    $booking->beforebookedtext = $booking->beforebookedtext['text'] ?? null;
    $booking->beforecompletedtext = $booking->beforecompletedtext['text'] ?? null;
    $booking->aftercompletedtext = $booking->aftercompletedtext['text'] ?? null;

    // Get JSON from bookingsettings.
    $booking->json = $bookingsettings->json;

    // We store the information if a booking option can be cancelled in the JSON.
    // So this has to happen BEFORE JSON is saved!
    if (empty($booking->disablecancel)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::remove_key_from_json($booking, "disablecancel");
    } else {
        booking::add_data_to_json($booking, "disablecancel", 1);
    }
    // Slot booking: instance default for the relative per-slot move/cancel deadline ('' = inherit).
    booking_store_slot_change_deadline_default($booking);
    // Slot booking: instance default for the minimum notice before slot start ('' = inherit).
    booking_store_slot_booking_notice_default($booking);
    // Instance defaults for the sign-in sheet download are stored in the JSON.
    booking_store_signinsheet_instance_settings($booking);
    // Course => booking option auto-creation for a linked course category is stored in the JSON.
    booking_store_autocreateoption_settings($booking);
    // View param (list view or card view) is stored in JSON.
    if (empty($booking->viewparam)) {
        // Save list view as default value.
        booking::add_data_to_json($booking, "viewparam", MOD_BOOKING_VIEW_PARAM_LIST);
    } else {
        booking::add_data_to_json($booking, "viewparam", $booking->viewparam);
    }
    // Template switcher value is stored in JSON: 0 is off, 1 is on.
    // The checkbox is only part of the form with an active PRO license (an advcheckbox
    // always submits 0 or 1 when rendered). If the key is missing entirely, keep the
    // stored values instead of switching the feature off.
    if (isset($booking->switchtemplates)) {
        if (empty($booking->switchtemplates)) {
            // By default, template switcher is turned off.
            booking::add_data_to_json($booking, 'switchtemplates', 0);
            // When template switcher is off, we don't need to store selected templates.
            booking::remove_key_from_json($booking, 'switchtemplatesselection');
        } else {
            booking::add_data_to_json($booking, 'switchtemplates', $booking->switchtemplates);
            // Only if template switcher is active, we store values for selected templates.
            if (empty($booking->switchtemplatesselection)) {
                // By default, use all possible templates.
                booking::add_data_to_json($booking, 'switchtemplatesselection', array_keys(booking::get_array_of_possible_views()));
            } else {
                booking::add_data_to_json($booking, 'switchtemplatesselection', $booking->switchtemplatesselection);
            }
        }
    }
    if (empty($booking->disablebooking)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::remove_key_from_json($booking, "disablebooking");
    } else {
        booking::add_data_to_json($booking, "disablebooking", 1);
    }
    if (empty($booking->overwriteblockingwarnings)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::remove_key_from_json($booking, "overwriteblockingwarnings");
    } else {
        booking::add_data_to_json($booking, "overwriteblockingwarnings", 1);
    }
    if (empty($booking->billboardtext)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::remove_key_from_json($booking, "billboardtext");
    } else {
        booking::add_data_to_json($booking, "billboardtext", $booking->billboardtext);
    }
    if (empty($booking->cancancelbook)) {
        $booking->allowupdatedays = 0;
        booking::remove_key_from_json($booking, "allowupdatetimestamp");
        booking::remove_key_from_json($booking, "cancelrelativedate");
    } else {
        // We need to store the chosen value (absolute, relative, unlimited) in the JSON.
        booking::add_data_to_json($booking, "cancelrelativedate", $booking->cancelrelativedate);
        // Depending on chosen cancel mode (absolute, relative, unlimited) we need to set the JSON correctly.
        switch ($booking->cancelrelativedate) {
            case MOD_BOOKING_CANCANCELBOOK_ABSOLUTE:
                $booking->allowupdatedays = 0; // Only relevant if relative.
                // Add absolute cancelling date to JSON.
                booking::add_data_to_json($booking, "allowupdatetimestamp", $booking->allowupdatetimestamp);
                break;
            case MOD_BOOKING_CANCANCELBOOK_RELATIVE:
                // Remove absolute cancelling date from JSON.
                booking::remove_key_from_json($booking, "allowupdatetimestamp");
                break;
            case MOD_BOOKING_CANCANCELBOOK_UNLIMITED:
                $booking->allowupdatedays = 0; // Only relevant if relative.
                // Remove absolute cancelling date from JSON.
                booking::remove_key_from_json($booking, "allowupdatetimestamp");
                break;
        }
    }

    if (empty($booking->maxoptionsfromcategorycount)) {
        booking::remove_key_from_json($booking, "maxoptionsfromcategory");
        booking::remove_key_from_json($booking, "maxoptionsfrominstance");
    } else if (!empty($booking->maxoptionsfromcategoryvalue)) {
        $submitdata = [];
        $field = get_config('booking', 'maxoptionsfromcategoryfield');
        $fieldcontroller = wbt_field_controller_info::get_instance_by_shortname($field, 'mod_booking', 'booking');
        foreach ($booking->maxoptionsfromcategoryvalue as $id) {
            $localizedstring = $fieldcontroller->get_option_value_by_key($id, false, true);
            $submitdata[$id] = [
                        'count' => $booking->maxoptionsfromcategorycount,
                        'localizedstring' => $localizedstring,
                ];
        }
        booking::add_data_to_json($booking, "maxoptionsfromcategory", json_encode($submitdata));
        booking::add_data_to_json($booking, "maxoptionsfrominstance", $booking->maxoptionsfrominstance);
    }

    if (empty($booking->customfieldsforfilter)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::remove_key_from_json($booking, "customfieldsforfilter");
    } else {
        $customfields = booking_handler::get_customfields($booking->customfieldsforfilter);
        $fieldsfordb = [];
        foreach ($customfields as $field) {
            $fieldsfordb[$field->shortname] = $field->name;
        }
        booking::add_data_to_json($booking, "customfieldsforfilter", $fieldsfordb);
    }

    if (empty($booking->customfieldsforview)) {
        booking::remove_key_from_json($booking, "customfieldsforview");
    } else {
        $customfields = booking_handler::get_customfields($booking->customfieldsforview);
        $fieldsfordb = array_values(array_map(fn($field) => $field->shortname, $customfields));
        booking::add_data_to_json($booking, "customfieldsforview", $fieldsfordb);
    }

    if (empty($booking->fulltextsearchcolumns)) {
        booking::remove_key_from_json($booking, "fulltextsearchcolumns");
    } else {
        booking::add_data_to_json($booking, "fulltextsearchcolumns", array_values($booking->fulltextsearchcolumns));
    }

    // Priority of the search results: only changed when the setting was submitted (the instance form always
    // submits it), so updates from other code never change the search of an existing instance.
    if (isset($booking->searchprioritycolumns)) {
        $searchprioritycolumns = booking::prepare_searchprioritycolumns($booking->searchprioritycolumns);
        if (empty($searchprioritycolumns)) {
            booking::remove_key_from_json($booking, "searchprioritycolumns");
        } else {
            booking::add_data_to_json($booking, "searchprioritycolumns", $searchprioritycolumns);
        }
    }

    if (empty($booking->addtogroupofcurrentcourse)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::remove_key_from_json($booking, "addtogroupofcurrentcourse");
    } else {
        booking::add_data_to_json($booking, "addtogroupofcurrentcourse", $booking->addtogroupofcurrentcourse);
    }

    if (empty($booking->unenrolfromgroupofcurrentcourse)) {
        // This will store the correct JSON to $optionvalues->json.
        booking::remove_key_from_json($booking, "unenrolfromgroupofcurrentcourse");
    } else {
        booking::add_data_to_json($booking, "unenrolfromgroupofcurrentcourse", 1);
    }

    if (isset($booking->circumventavailabilityconditions) && !empty($booking->circumventavailabilityconditions)) {
        $data = [
            'cvpwd' => $booking->circumventpassword ?? '',
        ];
        // This will store the correct JSON to $optionvalues->json.
        booking::add_data_to_json($booking, "circumventcond", $data);
    } else if (empty($booking->circumventavailabilityconditions)) {
        booking::remove_key_from_json($booking, "circumventcond");
    }

    // Update, delete or insert answers.
    if (!empty($booking->option)) {
        foreach ($booking->option as $key => $value) {
            $value = trim($value);
            $option = new stdClass();
            $option->text = $value;
            $option->bookingid = $booking->id;
            if (isset($booking->limit[$key])) {
                $option->maxanswers = $booking->limit[$key];
            }
            $option->timemodified = time();
            if (isset($booking->optionid[$key]) && !empty($booking->optionid[$key])) {
                // Existing booking record.
                $option->id = $booking->optionid[$key];
                if (!empty($value)) {
                    $DB->update_record("booking_options", $option);
                } else {
                    // Empty old option - needs to be deleted.
                    $DB->delete_records("booking_options", ["id" => $option->id]);
                }
            } else {
                if (!empty($value)) {
                    $DB->insert_record("booking_options", $option);
                }
            }
        }
    }

    booking_grade_item_update($booking);

    $oldrecord = $DB->get_record('booking', ['id' => $booking->id]);
    $changes = booking::booking_instance_get_changes($oldrecord, $booking);

    // We trigger the right event.
    $event = \mod_booking\event\bookinginstance_updated::create([
        'context' => $context,
        'objectid' => $cm->id,
        'other' => [
            'changes' => $changes ?? '',
        ],
    ]);
    $event->trigger();

    // Bugfix: If source of mail templates is global templates, we do not need to save instance mail templates.
    if (
        isset($booking->mailtemplatessource)
        && $booking->mailtemplatessource == 1
    ) {
        unset($booking->bookedtext);
        unset($booking->waitingtext);
        unset($booking->notifyemail);
        unset($booking->notifyemailteachers);
        unset($booking->statuschangetext);
        unset($booking->deletedtext);
        unset($booking->bookingchangedtext);
        unset($booking->pollurltext);
        unset($booking->pollurlteacherstext);
        unset($booking->activitycompletiontext);
        unset($booking->userleave);
    }

    $updated = $DB->update_record('booking', $booking);

    // The course enrolment sync was switched on or off: create or disable the sync rules of the auto-created options.
    // This can touch many options, so it runs in an adhoc task.
    if (
        $updated
        && booking_autocreateoption_syncs_enrolments($bookingsettings->json ?? null)
            !== booking_autocreateoption_syncs_enrolments($booking->json ?? null)
    ) {
        $task = new \mod_booking\task\enrolmentsync_instance_adhoc();
        $task->set_custom_data(['bookingid' => (int)$bookingid]);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    if ($updated) {
        // Refresh plugin and course-module caches after the new instance name is persisted.
        booking::purge_cache_for_booking_instance_by_cmid($cm->id);
        \course_modinfo::purge_course_module_cache($cm->course, $cm->id);
        rebuild_course_cache($cm->course, false, true);

        // Settings may change the cancellation deadline of every option (#2640).
        $task = new \mod_booking\task\check_canceluntil_instance_adhoc();
        $task->set_custom_data(['bookingid' => (int)$bookingid]);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    return $updated;
}

/**
 * Extend booking user navigation
 *
 * @param core_user\output\myprofile\tree $tree
 * @param stdClass $user
 * @param bool $iscurrentuser
 * @param stdClass $course
 *
 * @return void
 *
 */
function booking_myprofile_navigation(core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course) {
    if ($iscurrentuser) {
        $url = new moodle_url('/mod/booking/mybookings.php');
        $string = get_string('mybookingoptions', 'mod_booking');
        $node = new core_user\output\myprofile\node('miscellaneous', 'booking', $string, null, $url);

        $tree->add_node($node);
    }

    // Entry tickets are deliberately separate from certificates, so they get their own node.
    if (\mod_booking\local\ticket\ticket_manager::is_enabled()) {
        $canseeforeign = has_capability('mod/booking:viewticketreport', context_system::instance());
        if ($iscurrentuser || $canseeforeign) {
            $params = $iscurrentuser ? [] : ['userid' => $user->id];
            $tree->add_node(new core_user\output\myprofile\node(
                'miscellaneous',
                'bookingmytickets',
                get_string('mytickets', 'mod_booking'),
                null,
                new moodle_url('/mod/booking/mytickets.php', $params)
            ));
        }
    }
}

/**
 * Extend booking navigation settings
 *
 * @param settings_navigation $settings
 * @param navigation_node $navref
 * @return void
 */
function booking_extend_settings_navigation(settings_navigation $settings, navigation_node $navref) {
    global $PAGE, $DB;

    $cm = $PAGE->cm;
    if (!$cm) {
        return;
    }
    $cmid = $cm->id;

    $context = $cm->context;
    $course = $PAGE->course;
    $optionid = $PAGE->url->get_param('optionid');

    $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);

    $bookingisteacher = false; // Set to false by default.
    if (!is_null($optionid) && $optionid > 0) {
        $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
        $bookingisteacher = booking_check_if_teacher($option->option);
    }

    if (!$course) {
        return;
    }

    // Set the returnurl to navigate back to after form is saved.
    $viewphpurl = new moodle_url('/mod/booking/view.php', ['id' => $cmid]);
    $returnurl = $viewphpurl->out();

    // Entry scanner for staff at the door: for the option on the page, else instance-wide.
    // Lives in the "More" menu of the secondary navigation, it is no everyday tab.
    if (
        \mod_booking\local\ticket\ticket_manager::is_enabled()
        && \mod_booking\local\ticket\ticket_manager::can_scan((int) $cmid, (int) $optionid)
    ) {
        $scannerurl = !empty($optionid)
            ? new moodle_url('/mod/booking/scan.php', ['optionid' => $optionid])
            : new moodle_url('/mod/booking/scan.php', ['id' => $cmid]);
        $scannernode = $navref->add(
            get_string('ticketscanner', 'mod_booking'),
            $scannerurl,
            navigation_node::TYPE_CUSTOM,
            null,
            'bookingticketscanner',
            new pix_icon('i/scheduled', '')
        );
        $scannernode->set_force_into_more_menu(true);
    }

    if (
        // Either the user has the capability to update booking options in general...
        has_capability('mod/booking:updatebooking', $context)
        // ...or the user has the capability to add new booking options.
        || has_capability('mod/booking:addoption', $context)
    ) {
        $navref->add(
            get_string('createnewbookingoption', 'booking'),
            // For a new booking option, optionid needs to be empty.
            new moodle_url(
                '/mod/booking/editoptions.php',
                [
                    'id' => $cmid,
                    'optionid' => '',
                    'returnto' => 'url',
                    'returnurl' => $returnurl,
                ]
            ),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_createnewbookingoption'
        );
    }

    if (
        has_capability('mod/booking:manageoptiontemplates', $context)
        || has_capability('mod/booking:updatebooking', $context)
        || has_capability('mod/booking:editownoption', $context)
        || has_capability('mod/booking:subscribeusers', $context)
        || has_capability('mod/booking:readresponses', $context)
        || $bookingisteacher
    ) {
        if (has_capability('mod/booking:manageoptiontemplates', $context)) {
            if (empty($optionid)) {
                // We only want to show this in instance mode.
                $navref->add(
                    get_string('saveinstanceastemplate', 'mod_booking'),
                    new moodle_url(
                        '/mod/booking/instancetemplateadd.php',
                        ['id' => $cmid]
                    ),
                    navigation_node::TYPE_CUSTOM,
                    null,
                    'nav_saveinstanceastemplate'
                );
            }
        }
    }

    $urlparam = ['id' => $cmid, 'optionid' => -1];
    if (!$templateid = $DB->get_field('booking', 'templateid', ['id' => $cm->instance])) {
        $templateid = get_config('booking', 'defaulttemplate');
    }
    if (!empty($templateid) && $DB->record_exists('booking_options', ['id' => $templateid])) {
        $urlparam['copyoptionid'] = $templateid;
    }

    if (has_capability('mod/booking:updatebooking', $context)) {
        $navref->add(
            get_string('importcsvbookingoption', 'mod_booking'),
            new moodle_url('/mod/booking/importoptions.php', ['id' => $cmid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_importcsvbookingoption'
        );
        $navref->add(
            get_string('tagtemplates', 'mod_booking'),
            new moodle_url('/mod/booking/tagtemplates.php', ['id' => $cmid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_tagtemplates'
        );
        $navref->add(
            get_string('importexcelbutton', 'mod_booking'),
            new moodle_url('/mod/booking/importexcel.php', ['id' => $cmid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_importexcelbutton'
        );
        // Sync the courses already in the linked course category (option auto-creation), only when one is linked.
        if (
            !empty($bookingsettings->jsonobject->{autocreateoption::JSONKEY_CATEGORY})
            && wb_payment::pro_version_is_activated()
        ) {
            $navref->add(
                get_string('autocreateoption:syncnow', 'mod_booking'),
                new moodle_url('/mod/booking/syncautocreatecategory.php', ['id' => $cmid]),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_syncautocreatecategory'
            );
        }
        // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
        // TODO: Add capability for changesemester. Only admins should be allowed to do this!
        $navref->add(
            get_string('changesemester', 'mod_booking'),
            new moodle_url('/mod/booking/semesters.php', ['id' => $cmid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_changesemester'
        );
        $navref->add(
            get_string('recalculateprices', 'mod_booking'),
            new moodle_url('/mod/booking/recalculateprices.php', ['id' => $cmid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_recalculateprices'
        );
        $navref->add(
            get_string('teachersinstancereport', 'mod_booking') . " (" . format_string($bookingsettings->name) . ")",
            new moodle_url('/mod/booking/teachers_instance_report.php', ['cmid' => $cmid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_teachers_instance_report'
        );
        // Pro version entries - visible to all, but greyed out for non-pro users.
        $proversion = wb_payment::pro_version_is_activated();

        // Option Form Config.
        $optionformconfignode = $navref->add(
            get_string('optionformconfig', 'mod_booking') . " (" . format_string($bookingsettings->name) . ")",
            new moodle_url(
                '/mod/booking/optionformconfig.php',
                ['cmid' => $cmid]
            ),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_optionformconfig'
        );

        if (!$proversion) {
            $optionformconfignode->add_class('disabled-profeature');  // Add a custom class for non-pro users.
        }

        // Booking Rules.
        if (has_capability('mod/booking:editbookingrules', $context)) {
            $bookingrulesnode = $navref->add(
                get_string('bookingrules', 'mod_booking') . " (" . format_string($bookingsettings->name) . ")",
                new moodle_url(
                    '/mod/booking/edit_rules.php',
                    ['cmid' => $cmid]
                ),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_editbookingrules'
            );

            if (!$proversion) {
                $bookingrulesnode->add_class('disabled-profeature');  // Add a custom class for non-pro users.
            }
        }
        // Certificate Conditions.
        if (
            has_capability('mod/booking:editcertificateconditions', $context)
            && !empty(get_config('booking', 'certificateoptions'))
        ) {
            $certcondnode = $navref->add(
                get_string('certificateconditions', 'mod_booking') . " (" . format_string($bookingsettings->name) . ")",
                new moodle_url(
                    '/mod/booking/edit_certificateconditions.php',
                    ['cmid' => $cmid]
                ),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_editcertificateconditions'
            );

            if (!$proversion) {
                $certcondnode->add_class('disabled-profeature');
            }
        }

        // Bookings Tracker.
        if (has_capability('mod/booking:managebookedusers', $context)) {
            $navref->add(
                get_string('bookingstracker', 'mod_booking') . " (" . format_string($bookingsettings->name) . ")",
                new moodle_url(
                    '/mod/booking/report2.php',
                    ['cmid' => $cmid]
                ),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_bookingstracker'
            );
        }
        if (has_capability('mod/booking:managebookedusers', context_system::instance())) {
            $navref->add(
                get_string('bookingstracker', 'mod_booking') . " (" . get_string('report2labelsystem', 'mod_booking') . ")",
                new moodle_url(
                    '/mod/booking/report2.php'
                ),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_bookingstrackersystem'
            );
        }
    }

    // We currently never show these entries as we are not sure if they work correctly.
    // Filters, Permissions, Backup, Restore - will not be shown in "More..." menu.
    // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
    /* $keys = $navref->get_children_key_list();
    foreach ($keys as $key => $name) {
        if ($name == 'roleassign' || $name == 'roleoverride' || $name == 'rolecheck' ||
            $name == 'filtermanage' || $name == 'logreport' ||
            $name == 'backup' || $name == 'restore') {
            $navref->get($name)->remove();
        }
    } */

    if (!is_null($optionid) && $optionid > 0) {
        // In previous booking versions Filters, Permissions, Backup, Restore where only hidden for booking options.
        // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
        /* $keys = $navref->get_children_key_list();
        foreach ($keys as $key => $name) {
            if ($name == 'roleassign' || $name == 'roleoverride' ||
                        $name == 'rolecheck' || $name == 'filtermanage' || $name == 'logreport' ||
                        $name == 'backup' || $name == 'restore') {
                $node = $navref->get($name)->remove();
            }
        } */

        $option = $DB->get_record('booking_options', ['id' => $optionid]);
        $booking = $DB->get_record('booking', ['id' => $option->bookingid]);

        if (
            has_capability('mod/booking:updatebooking', $context)
            || has_capability('mod/booking:editownoption', $context)
        ) {
            $navref->add(
                get_string('editbookingoption', 'mod_booking'),
                new moodle_url(
                    '/mod/booking/editoptions.php',
                    ['id' => $cmid, 'optionid' => $optionid]
                ),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_edit'
            );
        }
        if (
            has_capability('mod/booking:updatebooking', $context)
            || has_capability('mod/booking:managebookingsownoption', $context)
        ) {
            $navref->add(
                \mod_booking\local\bookingstracker\responses_url::uses_bookingstracker()
                    ? get_string('bookingstracker', 'mod_booking')
                    : get_string('manageresponses', 'mod_booking'),
                \mod_booking\local\bookingstracker\responses_url::for_option((int) $cmid, (int) $optionid),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_manageresponses'
            );
        }
        if (
            has_capability('mod/booking:updatebooking', $context)
            || (has_capability('mod/booking:duplicateownoption', $context)
                && booking_check_if_teacher($optionid))
        ) {
            $navref->add(
                get_string('duplicatebookingoption', 'booking'),
                new moodle_url(
                    '/mod/booking/editoptions.php',
                    ['id' => $cmid, 'optionid' => -1, 'copyoptionid' => $optionid]
                ),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_duplicatebookingoption'
            );
        }

        if (has_capability('mod/booking:subscribeusers', $context)) {
            $navref->add(
                get_string('bookotherusers', 'booking'),
                new moodle_url(
                    '/mod/booking/subscribeusers.php',
                    ['id' => $cmid, 'optionid' => $optionid]
                ),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_bookotherusers'
            );
            $completion = new \completion_info($course);
            if ($completion->is_enabled($cm)) {
                $navref->add(
                    get_string('bookuserswithoutcompletedactivity', 'booking'),
                    new moodle_url(
                        '/mod/booking/subscribeusersactivity.php',
                        ['id' => $cmid, 'optionid' => $optionid]
                    ),
                    navigation_node::TYPE_CUSTOM,
                    null,
                    'nav_bookuserswithoutcompletedactivity'
                );
            }
        }
        // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
        // TODO: Move booking options to another option currently does not work correcly.
        // We temporarily remove it from booking until we are sure, it works.
        // We need to make sure it works for: teachers, optiondates, prices, answers customfields etc.
        // phpcs:ignore Squiz.PHP.CommentedOutCode.Found
        /* $modinfo = get_fast_modinfo($course);
        $bookinginstances = isset($modinfo->instances['booking']) ? count($modinfo->instances['booking']) : 0;
        if (has_capability('mod/booking:updatebooking', context_course::instance($course->id)) && $bookinginstances > 1) {
            $navref->add(get_string('moveoptionto', 'booking'),
                new moodle_url('/mod/booking/moveoption.php',
                    array('id' => $cmid, 'optionid' => $optionid, 'sesskey' => sesskey())),
                    navigation_node::TYPE_CUSTOM, null, 'nav_moveoptionto');
        } */

        // Won't be checked if it's a template.
        if ($booking) {
            if (
                has_capability('mod/booking:readresponses', $context)
                || booking_check_if_teacher($option)
            ) {
                $completion = new \completion_info($course);
                if (
                    $booking->enablecompletion > 0
                    && (
                        $completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC
                        || $completion->is_enabled($cm) == COMPLETION_TRACKING_MANUAL
                    )
                ) {
                    $navref->add(
                        get_string('confirmuserswith', 'booking'),
                        new moodle_url(
                            '/mod/booking/confirmactivity.php',
                            ['id' => $cmid, 'optionid' => $optionid]
                        ),
                        navigation_node::TYPE_CUSTOM,
                        null,
                        'nav_confirmuserswith'
                    );
                }
            }
            if (
                has_capability('mod/booking:updatebooking', context_module::instance($cmid))
                && $booking->conectedbooking > 0
            ) {
                $navref->add(
                    get_string('editotherbooking', 'booking'),
                    new moodle_url(
                        '/mod/booking/otherbooking.php',
                        ['id' => $cmid, 'optionid' => $optionid]
                    ),
                    navigation_node::TYPE_CUSTOM,
                    null,
                    'nav_editotherbooking'
                );
            }
        }

        if (has_capability('mod/booking:updatebooking', $context)) {
            // The delete action runs through the delete confirmation modal (webservice
            // call), which replaced the old action=deletebookingoption URL flow on
            // report.php. The URL of the node is only the fallback without JS: the
            // detail view of the option, whose action menu has the delete entry.
            $deletefallbackurl = new moodle_url(
                '/mod/booking/view.php',
                ['id' => $cmid, 'optionid' => $optionid, 'whichview' => 'showonlyone']
            );
            $navref->add(
                get_string('deletethisbookingoption', 'mod_booking'),
                $deletefallbackurl,
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_deletebookingoption'
            );
            $deletesettings = singleton_service::get_instance_of_booking_option_settings($optionid);
            $deleteanswers = singleton_service::get_instance_of_booking_answers($deletesettings);
            $deletetitle = $deletesettings->get_title_with_prefix();
            $deletebookedcount = booking_answers::count_places($deleteanswers->get_usersonlist());
            if ($deletebookedcount > 0) {
                $deletetitle .= ' (' . get_string('xusersarebooked', 'mod_booking', $deletebookedcount) . ')';
            }
            $PAGE->requires->js_call_amd(
                'mod_booking/deletebookingoptionmodal',
                'initNavItem',
                [
                    $cmid,
                    $optionid,
                    $deletetitle,
                    (new moodle_url('/mod/booking/view.php', ['id' => $cmid]))->out(false),
                ]
            );
        }
    }

    if (has_capability('mod/booking:manageoptiontemplates', $context)) {
        if (!empty($optionid)) {
            $navref->add(
                get_string('copytotemplate', 'mod_booking'),
                new moodle_url(
                    '/mod/booking/optiontemplatessettings.php',
                    [
                        'id' => $cmid,
                        'optionid' => $optionid,
                        'action' => 'copytotemplate',
                        'sesskey' => sesskey(),
                    ]
                ),
                navigation_node::TYPE_CUSTOM,
                null,
                'nav_copytotemplate'
            );
        }

        $navref->add(
            get_string("manageoptiontemplates", "mod_booking"),
            new moodle_url(
                '/mod/booking/optiontemplatessettings.php',
                ['id' => $cmid]
            ),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_manageoptiontemplates'
        );
    }

    if (has_capability('mod/booking:viewdocumentation', context_system::instance())) {
        $navref->add(
            get_string('documentation', 'mod_booking'),
            new moodle_url('/mod/booking/documentation.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'nav_documentation'
        );
    }
}

/**
 * Login check for the booked users reports (report.php and report2.php).
 *
 * By default (setting "reportrequirecourselogin" enabled), the user has to be enrolled in the course
 * (or the course must allow guest access), like require_course_login() does.
 * If the setting is disabled, a site login is enough. Users who can access the course get the same page
 * setup as with require_course_login(). For users who are not enrolled (e.g. teachers of a booking option),
 * the page context is the system context: the wunderbyte tables of the reports are loaded via web service
 * (local_wunderbyte_table_load_data), which validates the page context with require_login(), so a module or
 * course context would return empty tables. The capability checks of the reports use the module or course
 * context explicitly, so they are not affected; the course is still set for $COURSE.
 *
 * @param stdClass $course the course record
 * @param cm_info|stdClass|null $cm the course module (null for course scope)
 * @return void
 */
function booking_require_report_login(stdClass $course, $cm = null): void {
    global $PAGE;

    if (get_config('booking', 'reportrequirecourselogin') !== '0') {
        require_course_login($course, false, $cm);
        return;
    }

    require_login(0, false);

    if (!can_access_course($course)) {
        $PAGE->set_context(context_system::instance());
        $PAGE->set_course($course);
        return;
    }

    if ($cm) {
        $PAGE->set_cm($cm, $course);
        $PAGE->set_pagelayout('incourse');
    } else {
        $PAGE->set_course($course);
    }
}

/**
 * Whether the course and the course module are visible to the current user, like require_login() checks it:
 * a hidden course needs moodle/course:viewhiddencourses, the course module has to be visible to the user
 * (visible flag, section visibility and availability restrictions, see cm_info::$uservisible).
 *
 * @param stdClass $course the course record
 * @param cm_info|stdClass|null $cm the course module (null for course scope)
 * @return bool
 */
function booking_report_is_visible(stdClass $course, $cm = null): bool {
    if (
        empty($course->visible)
        && !has_capability('moodle/course:viewhiddencourses', context_course::instance($course->id))
    ) {
        return false;
    }

    if ($cm && !get_fast_modinfo($course)->get_cm($cm->id)->uservisible) {
        return false;
    }

    return true;
}

/**
 * Context to validate in the dynamic forms of the booked users reports (report.php and report2.php).
 *
 * The dynamic form web service validates the context of the form with require_login(), so a module context
 * fails with "Not enrolled" for users who are not enrolled in the course. If the setting
 * "reportrequirecourselogin" is disabled, booking_require_report_login() lets these users open the reports,
 * so their forms get the system context instead (unless the course or activity is hidden from them). The forms
 * have to check their capabilities in the module context explicitly, the returned context is only meant for the
 * login check.
 *
 * @param context $context the context of the form (usually the module context of the booking instance)
 * @return context
 */
function booking_report_validation_context(context $context): context {
    if ($context->contextlevel != CONTEXT_MODULE || get_config('booking', 'reportrequirecourselogin') !== '0') {
        return $context;
    }

    [$course, $cm] = get_course_and_cm_from_cmid($context->instanceid);
    if (can_access_course($course)) {
        return $context;
    }

    // Hidden or restricted courses and activities keep the module context, so the login check fails for
    // these users, like booking_require_report_login() does.
    if (!booking_report_is_visible($course, $cm)) {
        return $context;
    }

    return context_system::instance();
}

/**
 * Login check for the booking option form (editoptions.php).
 *
 * By default (setting "editoptionsrequirecourselogin" enabled), the user has to be enrolled in the course
 * (or the course must allow guest access), like require_course_login() does.
 * If the setting is disabled, a site login is enough. Users who can access the course get the same page
 * setup as with require_course_login(). For users who are not enrolled, the page context is the system
 * context: the javascript of the page sends the page context to web services (e.g. core_get_user_dates
 * for the calendar of every date selector), which validate it with require_login(), so a module or course
 * context would fail with "Not enrolled" as soon as a date is changed. The capability checks of the form
 * use the module context explicitly, so they are not affected; the course is still set for $COURSE.
 *
 * @param stdClass $course the course record
 * @param cm_info|stdClass $cm the course module
 * @return void
 */
function booking_require_editoptions_login(stdClass $course, $cm): void {
    global $PAGE;

    if (get_config('booking', 'editoptionsrequirecourselogin') !== '0') {
        require_course_login($course, false, $cm);
        return;
    }

    require_login(0, false);

    if (can_access_course($course)) {
        $PAGE->set_cm($cm, $course);
        return;
    }

    $PAGE->set_context(context_system::instance());
    $PAGE->set_course($course);
}

/**
 * Return url of the booking option form (editoptions.php).
 *
 * By default this is the url passed by the caller, or the booking instance (view.php) if there is none.
 * If the setting "editoptionsrequirecourselogin" is disabled, users who are not enrolled in the course
 * may edit their options, but view.php still requires the course login, so they would land on the
 * enrolment page after saving or cancelling the form. Callers like the action menu of the options table
 * pass view.php even then, so for these users a missing return url or one to view.php is replaced by
 * the page of the setting "editoptionsreturnurl", or if it is empty by their teacher page,
 * or the dashboard if they are not a teacher.
 *
 * The page of the setting is used for teachers and, if the setting "responsiblecontactenroltocourse" is
 * disabled (so they are not enrolled in the course by the plugin), for responsible contacts.
 *
 * @param stdClass $course the course record
 * @param int $cmid the course module id of the booking instance
 * @param string $returnurl the return url passed by the caller (local url), empty if none
 * @return moodle_url
 */
function booking_editoptions_returnurl(stdClass $course, int $cmid, string $returnurl = ''): moodle_url {
    global $DB, $USER;

    $viewurl = new moodle_url('/mod/booking/view.php', ['id' => $cmid]);
    if (get_config('booking', 'editoptionsrequirecourselogin') !== '0' || can_access_course($course)) {
        return empty($returnurl) ? $viewurl : new moodle_url($returnurl);
    }

    if (!empty($returnurl) && (new moodle_url($returnurl))->get_path() !== $viewurl->get_path()) {
        return new moodle_url($returnurl);
    }

    $configreturnurl = (string)get_config('booking', 'editoptionsreturnurl');
    if (booking_check_if_teacher()) {
        return empty($configreturnurl)
            ? new moodle_url('/mod/booking/teacher.php', ['teacherid' => $USER->id])
            : new moodle_url($configreturnurl);
    }

    // Responsible contacts are only enrolled in the course by the plugin if "responsiblecontactenroltocourse"
    // is enabled. If it is disabled, responsible contacts of any option get the page of the setting too.
    if (
        !empty($configreturnurl)
        && !get_config('booking', 'responsiblecontactenroltocourse')
        && $DB->record_exists_select(
            'booking_options',
            $DB->sql_like($DB->sql_concat("','", 'responsiblecontact', "','"), ':responsiblecontact'),
            ['responsiblecontact' => '%,' . (int)$USER->id . ',%']
        )
    ) {
        return new moodle_url($configreturnurl);
    }

    return new moodle_url('/my/');
}

/**
 * Checks if the current user may edit (or create) a booking option in the booking option form.
 *
 * Used by editoptions.php and by the dynamic submission of the option form, so both apply the same rules.
 *
 * The rule itself lives in \mod_booking\local\option_edit_access so it can be unit-tested.
 *
 * @param context $context the module context of the booking instance
 * @param int $optionid the id of the option, 0 for a new option
 * @param int $copyoptionid the id of the option that is duplicated, 0 if none
 * @return bool
 */
function booking_can_edit_option(context $context, int $optionid, int $copyoptionid = 0): bool {
    return \mod_booking\local\option_edit_access::can_edit_option_in_context($context, $optionid, $copyoptionid);
}

/**
 * Checks that the ids passed to the booking option form belong to the given booking instance.
 *
 * The ids of the ajax calls of the option form are sent by the client, so we must not trust them:
 * the capabilities are checked in the context of the course module, so the edited option, the booking instance
 * and the copied option have to belong to it (copying templates, which belong to no instance, is allowed).
 *
 * @param cm_info|stdClass $cm the course module of the booking instance
 * @param int $optionid the id of the edited option, 0 for a new option
 * @param int $bookingid the id of the booking instance sent with the form, 0 if none
 * @param int $copyoptionid the id of the option (or template) to copy, 0 if none
 * @return bool
 */
function booking_option_form_ids_match_cm($cm, int $optionid, int $bookingid, int $copyoptionid): bool {
    if (!empty($bookingid) && $bookingid != $cm->instance) {
        return false;
    }
    if (!empty($optionid)) {
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        if (!empty($settings->cmid) && $settings->cmid != $cm->id) {
            return false;
        }
    }
    if (!empty($copyoptionid)) {
        $settings = singleton_service::get_instance_of_booking_option_settings($copyoptionid);
        if (!empty($settings->bookingid) && $settings->cmid != $cm->id) {
            return false;
        }
    }
    return true;
}

/**
 * Check if logged in user is a teacher, responsible contact, or the creator of the passed option.
 *
 * Called without argument it answers whether the user is teacher of ANY option. A given
 * option id that is empty or not positive is no option, the answer is false.
 *
 * @param mixed|int $optionoroptionid optional option class or optionid, leave out for "any option"
 * @param int $userid optional userid, if none is provided, we use the logged-in $USER->id
 * @return bool true if user is assigned as teacher, responsible contact (if enabled), or the creator of the option
 */
function booking_check_if_teacher($optionoroptionid = null, int $userid = 0) {
    global $DB, $USER;

    // If no userid is provided, we use the logged-in user.
    if (empty($userid)) {
        $userid = $USER->id;
    }

    // Only a call WITHOUT argument asks "is the user teacher of ANY option?" (e.g. the "my options" tab).
    // A given id that is empty or not positive is no option - callers that pass an id from the request
    // must not open for a teacher of some other option (Wunderbyte-GmbH/moodle-mod_booking#1608).
    if (
        func_num_args() > 0
        && (
            empty($optionoroptionid)
            || (is_number($optionoroptionid) && (int)$optionoroptionid <= 0)
        )
    ) {
        return false;
    }

    if (empty($optionoroptionid)) {
        // If we have no option, we check, if the teacher is a teacher of ANY option.
        $user = $DB->get_records(
            'booking_teachers',
            ['userid' => $userid]
        );
        if (empty($user)) {
            return false;
        } else {
            return true;
        }
    } else {
        if (is_object($optionoroptionid)) {
            $optionid = (int) $optionoroptionid->id;
        } else if (is_number($optionoroptionid)) {
            $optionid = (int) $optionoroptionid;
        } else {
            return false;
        }
        // A negative id is no option, e.g. the -1 of the duplicate link. It must not mean "any option" and
        // must not reach the option settings cache (Wunderbyte-GmbH/moodle-mod_booking#1604).
        if ($optionid < 0) {
            return false;
        }
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $isresponsiblecontact = false;
        if (!empty($settings->responsiblecontact) && in_array($userid, $settings->responsiblecontact)) {
            $isresponsiblecontact = true;
        }
        if (in_array($userid, $settings->teacherids)) {
            return true;
        } else if (
            get_config('booking', 'responsiblecontactcanedit')
            && $isresponsiblecontact
        ) {
            return true;
        } else if (!empty($settings->usercreated) && $settings->usercreated == $userid) {
            return true;
        } else {
            return false;
        }
    }
}

/**
 * This inverts the completion status of the selected users.
 *
 * @param array $selectedusers
 * @param mixed $booking
 * @param int $cmid
 * @param int $optionid
 */
function booking_activitycompletion_teachers($selectedusers, $booking, $cmid, $optionid) {
    global $DB, $CFG;
    [$course, $cm] = get_course_and_cm_from_cmid($cmid, "booking");

    require_once($CFG->libdir . '/completionlib.php');
    $completion = new \completion_info($course);

    foreach ($selectedusers as $uid) {
        foreach ($uid as $ui) {
            // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
            // Todo: Optimization of db query: instead of loop, one get_records query.
            $userdata = $DB->get_record(
                'booking_teachers',
                ['optionid' => $optionid, 'userid' => $ui]
            );

            if ($userdata->completed == '1') {
                $userdata->completed = '0';

                $DB->update_record('booking_teachers', $userdata);
                $countcomplete = $DB->count_records(
                    'booking_teachers',
                    ['bookingid' => $booking->id, 'userid' => $ui, 'completed' => '1']
                );

                if ($completion->is_enabled($cm) && $booking->enablecompletion > $countcomplete) {
                    $completion->update_state($cm, COMPLETION_INCOMPLETE, $ui);
                }
            } else {
                $userdata->completed = '1';

                $DB->update_record('booking_teachers', $userdata);
                $countcomplete = $DB->count_records(
                    'booking_teachers',
                    ['bookingid' => $booking->id, 'userid' => $ui, 'completed' => '1']
                );

                if ($completion->is_enabled($cm) && $booking->enablecompletion <= $countcomplete) {
                    $completion->update_state($cm, COMPLETION_COMPLETE, $ui);
                }
            }
        }
    }
}

/**
 * Generate new numbers for users
 *
 * @param mixed $bookingdatabooking
 * @param int $cmid
 * @param int $optionid
 * @param array $allselectedusers
 */
function booking_generatenewnumbers($bookingdatabooking, $cmid, $optionid, $allselectedusers) {
    global $DB, $CFG;

    $answerscount = $DB->get_field_sql(
        "SELECT COUNT(*) AS answerscount
           FROM {booking_answers}
          WHERE optionid = :optionid
            AND waitinglist < 2",
        ['optionid' => $optionid]
    );

    if (!empty($allselectedusers)) {
        $tmprecnum = $DB->get_record_sql(
            "SELECT numrec
               FROM {booking_answers}
              WHERE optionid = :optionid
                AND waitinglist < 2
           ORDER BY numrec DESC
              LIMIT 1",
            ['optionid' => $optionid]
        );

        // If NO users or ALL users are selected, we always want to start with 1.
        if ($tmprecnum->numrec == 0 || count($allselectedusers) == $answerscount) {
            $recnum = 1;
        } else {
            $recnum = $tmprecnum->numrec + 1;
        }

        foreach ($allselectedusers as $userid) {
            // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
            // TODO: Optimize DB query: get_records instead of loop.
            $userdata = $DB->get_record_sql(
                "SELECT *
                   FROM {booking_answers}
                  WHERE optionid = :optionid
                    AND userid = :userid
                    AND waitinglist < 2",
                ['optionid' => $optionid, 'userid' => $userid]
            );

            $userdata->numrec = $recnum++;
            $DB->update_record('booking_answers', $userdata);
        }
    } else {
        // Mysql and MariaDB use RAND().
        $random = "RAND()";
        // Postgres uses RANDOM().
        if (isset($CFG->dbfamily) && $CFG->dbfamily == "postgres") {
            $random = "RANDOM()";
        }

        $allusers = $DB->get_records_sql(
            "SELECT *
               FROM {booking_answers}
              WHERE optionid = :optionid
                AND waitinglist < 2
           ORDER BY {$random}",
            ['optionid' => $optionid]
        );

        $recnum = 1;

        foreach ($allusers as $user) {
            $user->numrec = $recnum++;
            $DB->update_record('booking_answers', $user);
        }
    }
}

/**
 * Invert activity completion status of selected users
 *
 * @param array $selectedusers array of userids
 * @param stdClass $booking booking instance
 * @param int $cmid course module id
 * @param int $optionid
 */
function booking_activitycompletion($selectedusers, $booking, $cmid, $optionid) {
    global $DB, $CFG, $USER;

    $course = $DB->get_record('course', ['id' => $booking->course]);
    require_once($CFG->libdir . '/completionlib.php');
    $completion = new \completion_info($course);

    $cm = get_coursemodule_from_id('booking', $cmid, 0, false, MUST_EXIST);

    foreach ($selectedusers as $selecteduser) {
        $userdata = $DB->get_record_sql(
            "SELECT *
               FROM {booking_answers}
              WHERE optionid = :optionid
                AND userid = :selecteduser
                AND waitinglist <> 5", // Waitinglist 5 means deleted.
            ['optionid' => $optionid, 'selecteduser' => $selecteduser]
        );

        $countcomplete = $DB->count_records(
            'booking_answers',
            ['bookingid' => $booking->id, 'userid' => $selecteduser, 'completed' => '1']
        );

        // Important: $userdata->completed already contains the NEW state, as booking_option::toggle_user_completion
        // has written it to the DB before triggering the event which leads us here. So $countcomplete already
        // includes (or excludes) the answer which has just been toggled.
        if ($userdata->completed == '1') {
            // User has just been marked as completed for this option.
            if ($completion->is_enabled($cm) && $booking->enablecompletion <= $countcomplete) {
                $completion->update_state($cm, COMPLETION_COMPLETE, $selecteduser);
            }
        } else {
            // Completion for this option has just been undone.
            if ($completion->is_enabled($cm) && $booking->enablecompletion > $countcomplete) {
                $completion->update_state($cm, COMPLETION_INCOMPLETE, $selecteduser);
            }
        }
    }
}

// GRADING AND RATING.

/**
 * Return grade for given user or all users.
 *
 * @param stdClass $booking
 * @param int $userid optional user id, 0 means all users
 * @return array array of grades, false if none
 */
function booking_get_user_grades($booking, $userid = 0) {
    global $CFG;

    require_once($CFG->dirroot . '/rating/lib.php');

    $ratingoptions = new stdClass();
    $ratingoptions->component = 'mod_booking';
    $ratingoptions->ratingarea = 'bookingoption';

    // Need these to work backwards to get a context id. Is there a better way to get contextid from a module instance.
    $ratingoptions->modulename = 'booking';
    $ratingoptions->moduleid = $booking->id;
    $ratingoptions->userid = $userid;
    $ratingoptions->aggregationmethod = $booking->assessed;
    $ratingoptions->scaleid = $booking->scale;
    $ratingoptions->itemtable = 'booking_answers';
    $ratingoptions->itemtableusercolumn = 'userid';

    $rm = new rating_manager();
    return $rm->get_user_grades($ratingoptions);
}

/**
 * Update activity grades
 *
 * @category grade
 * @param stdClass $booking
 * @param int $userid specific user only, 0 means all
 * @param bool $nullifnone return null if grade does not exist
 * @return void
 */
function booking_update_grades($booking, $userid = 0, $nullifnone = true) {
    global $CFG, $DB;
    require_once($CFG->libdir . '/gradelib.php');

    if (!$booking->assessed) {
        booking_grade_item_update($booking);
    } else if ($grades = booking_get_user_grades($booking, $userid)) {
        booking_grade_item_update($booking, $grades);
    } else if ($userid && $nullifnone) {
        $grade = new stdClass();
        $grade->userid = $userid;
        $grade->rawgrade = null;
        booking_grade_item_update($booking, $grade);
    } else {
        booking_grade_item_update($booking);
    }
}

/**
 * Create/update grade item
 *
 * @category grade
 * @uses GRADE_TYPE_NONE
 * @uses GRADE_TYPE_VALUE
 * @uses GRADE_TYPE_SCALE
 * @param stdClass $booking Booking object with extra cmidnumber
 * @param mixed $grades Optional array/object of grade(s); 'reset' means reset grades in gradebook
 * @return int 0 if ok
 */
function booking_grade_item_update($booking, $grades = null) {
    global $CFG;
    if (!function_exists('grade_update')) {
        // Workaround for buggy PHP versions.
        require_once($CFG->libdir . '/gradelib.php');
    }

    $params = ['itemname' => $booking->name, 'idnumber' => $booking->cmidnumber ?? ''];

    if (!$booking->assessed || $booking->scale == 0) {
        $params['gradetype'] = GRADE_TYPE_NONE;
    } else if ($booking->scale > 0) {
        $params['gradetype'] = GRADE_TYPE_VALUE;
        $params['grademax'] = $booking->scale;
        $params['grademin'] = 0;
    } else if ($booking->scale < 0) {
        $params['gradetype'] = GRADE_TYPE_SCALE;
        $params['scaleid'] = -$booking->scale;
    }

    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }

    return grade_update(
        'mod/booking',
        $booking->course,
        'mod',
        'booking',
        $booking->id,
        0,
        $grades,
        $params
    );
}

/**
 * Delete grade item
 *
 * @param object $booking
 *
 * @return int
 *
 */
function booking_grade_item_delete($booking) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    return grade_update(
        'mod/booking',
        $booking->course,
        'mod',
        'booking',
        $booking->id,
        0,
        null,
        ['deleted' => 1]
    );
}

/**
 * This function returns if a scale is being used by the booking instance
 *
 * @param int $bookingid
 * @param int $scaleid negative number
 *
 * @return bool
 *
 */
function booking_scale_used($bookingid, $scaleid) {
    global $DB;
    $return = false;
    $rec = $DB->get_record("booking", ["id" => $bookingid, "scale" => "-$scaleid"]);

    if (!empty($rec) && !empty($scaleid)) {
        $return = true;
    }

    return $return;
}

/**
 * Checks if scale is being used by any instance of forum This is used to find out if scale used anywhere
 *
 * @param int $scaleid
 *
 * @return bool True if the scale is used by any booking instance
 */
function booking_scale_used_anywhere($scaleid) {
    global $DB;
    if ($scaleid && $DB->record_exists('booking', ['scale' => -$scaleid])) {
        return true;
    } else {
        return false;
    }
}

/**
 * Return rating related permissions
 *
 * @param int $contextid
 * @param string $component
 * @param string $ratingarea
 *
 * @return array|null an associative array of the user's rating permissions
 *
 */
function booking_rating_permissions($contextid, $component, $ratingarea) {
    $context = context::instance_by_id($contextid, MUST_EXIST);
    if ($component != 'mod_booking' || $ratingarea != 'bookingoption') {
        // Know nothing about component/ratingarea: return null for default perms.
        return null;
    }
    return [
        'view' => has_capability('mod/booking:viewrating', $context),
        'viewany' => has_capability('mod/booking:viewanyrating', $context),
        'viewall' => has_capability('mod/booking:viewallratings', $context),
        'rate' => has_capability('mod/booking:rate', $context),
    ];
}

/**
 * Validates a submitted rating. OBSOLETE?
 *
 * @param array $params submitted data context => object the context in which the rated items exists [required]
 * component => The component for this module - should always be mod_forum [required]
 * ratingarea => object the context in which the rated items exists [required]
 * itemid => int the ID of the object being rated [required]
 * scaleid => int the scale from which the user can select a rating. Used for bounds checking. [required]
 * rating => int the submitted rating [required]
 * rateduserid => int the id of the user whose items have been rated.
 *      NOT the user who submitted the ratings. 0 to update all. [required]
 * aggregation => int the aggregation method to apply when calculating grades i.e. RATING_AGGREGATE_AVERAGE [required]
 * @return bool true if the rating is valid. Will throw rating_exception if not
 * @throws coding_exception
 * @throws dml_exception
 * @throws rating_exception
 */
function booking_rating_validate($params) {
    global $DB, $USER;

    // Check the component is mod_booking.
    if ($params['component'] != 'mod_booking') {
        throw new rating_exception('invalidcomponent');
    }

    // Check the ratingarea is post (the only rating area in booking).
    if ($params['ratingarea'] != 'bookingoption') {
        throw new rating_exception('invalidratingarea');
    }

    // Check the rateduserid is not the current user .. you can't rate your own posts.
    if ($params['rateduserid'] == $USER->id) {
        throw new rating_exception('nopermissiontorate');
    }

    // Fetch all the related records.
    $answer = $DB->get_record(
        'booking_answers',
        ['id' => $params['itemid'], 'userid' => $params['rateduserid']],
        '*',
        MUST_EXIST
    );
    $booking = $DB->get_record('booking', ['id' => $answer->bookingid], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $booking->course], '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('booking', $booking->id, $course->id, false, MUST_EXIST);
    $context = context_module::instance($cm->id);

    // Make sure the context provided is the context of the booking.
    if ($context->id != $params['context']->id) {
        throw new rating_exception('invalidcontext');
    }

    if ($booking->scale != $params['scaleid']) {
        // The scale being submitted doesnt match the one in the database.
        throw new rating_exception('invalidscaleid');
    }

    // Check the item we're rating was created in the assessable time window.
    if (!empty($booking->assesstimestart) && !empty($booking->assesstimefinish)) {
        if (
            $answer->timecreated < $booking->assesstimestart
            || $answer->timecreated > $booking->assesstimefinish
        ) {
            throw new rating_exception('notavailable');
        }
    }

    // Check that the submitted rating is valid for the scale.
    if ($params['rating'] < 0 && $params['rating'] != RATING_UNSET_RATING) {
        throw new rating_exception('invalidnum');
    }

    // Upper limit.
    if ($booking->scale < 0) {
        // It is a custom scale.
        $scalerecord = $DB->get_record('scale', ['id' => -$booking->scale]);
        if ($scalerecord) {
            $scalearray = explode(',', $scalerecord->scale);
            if ($params['rating'] > count($scalearray)) {
                throw new rating_exception('invalidnum');
            }
        } else {
            throw new rating_exception('invalidscaleid');
        }
    } else if ($params['rating'] > $booking->scale) {
        // If its numeric and submitted rating is above maximum.
        throw new rating_exception('invalidnum');
    }
    return true;
}

/**
 * Rate users.
 *
 * @param stdClass $ratings
 * @param stdClass $params
 * @throws coding_exception
 * @throws dml_exception
 * @throws moodle_exception
 * @throws require_login_exception
 */
function booking_rate($ratings, $params) {
    global $CFG, $USER, $DB;
    require_once($CFG->dirroot . '/rating/lib.php');

    $contextid = $params->contextid;
    $component = 'mod_booking';
    $ratingarea = 'bookingoption';
    $scaleid = $params->scaleid;
    $returnurl = $params->returnurl;

    $result = new stdClass();

    [$context, $course, $cm] = get_context_info_array($params->contextid);
    require_login($course, false, $cm);

    $contextid = null; // Now we have a context object, throw away the id from the user.

    $rm = new rating_manager();

    // Check the module rating permissions.
    // Doing this check here rather than within rating_manager::get_ratings() so we can choose how to handle the error.
    $pluginpermissionsarray = $rm->get_plugin_permissions_array(
        $context->id,
        'mod_booking',
        $ratingarea
    );

    if (!$pluginpermissionsarray['rate']) {
        throw new moodle_exception('ratepermissiondenied', 'rating');
    } else {
        foreach ($ratings as $rating) {
            $checks = [
                'context' => $context,
                'component' => $component,
                'ratingarea' => $ratingarea,
                'itemid' => $rating->itemid,
                'scaleid' => $scaleid,
                'rating' => $rating->rating,
                'rateduserid' => $rating->rateduserid,
            ];
            if (!$rm->check_rating_is_valid($checks)) {
                // Throw like the other error paths here: echo + die() would kill
                // a PHPUnit run silently (exit code 0) and CI would stay green.
                throw new moodle_exception('ratinginvalid', 'rating');
            }

            if ($rating->rating != RATING_UNSET_RATING) {
                $ratingoptions = new stdClass();
                $ratingoptions->context = $context;
                $ratingoptions->component = $component;
                $ratingoptions->ratingarea = $ratingarea;
                $ratingoptions->itemid = $rating->itemid;
                $ratingoptions->scaleid = $scaleid;
                $ratingoptions->userid = $USER->id;

                $newrating = new rating($ratingoptions);
                $newrating->update_rating($rating->rating);
            } else {
                // Delete the rating if the user set to "Rate...".
                $options = new stdClass();
                $options->contextid = $context->id;
                $options->component = $component;
                $options->ratingarea = $ratingarea;
                $options->userid = $USER->id;
                $options->itemid = $rating->itemid;

                $rm->delete_ratings($options);
            }
        }
    }
    if (!empty($cm) && $context->contextlevel == CONTEXT_MODULE) {
        // Tell the module that its grades have changed.
        $modinstance = $DB->get_record($cm->modname, ['id' => $cm->instance], '*', MUST_EXIST);
        $modinstance->cmidnumber = $cm->id; // MDL-12961.
        $functionname = $cm->modname . '_update_grades';
        require_once($CFG->dirroot . "/mod/{$cm->modname}/lib.php");
        foreach ($ratings as $rating) {
            if (function_exists($functionname)) {
                $functionname($modinstance, $rating->rateduserid);
            }
        }
    }
}
// END RATING AND GRADES.

/**
 * Given an ID of an instance of this module, will permanently delete the instance and data.
 *
 * @param int $id this is the bookingid - not the cmid!
 * @return bool
 */
function booking_delete_instance($id) {
    global $DB;

    if (!$booking = $DB->get_record("booking", ["id" => "$id"])) {
        $msg = "booking_delete_instance - Error: No booking record exists for bookingid {$id}.";
        mtrace($msg);
        debugging($msg, DEBUG_DEVELOPER);
        return true;
    }

    if (!$cm = get_coursemodule_from_instance('booking', $id)) {
        $msg = "booking_delete_instance - Error: No course module record exists for corresponding bookingid {$id} (not cmid!)";
        mtrace($msg);
        debugging($msg, DEBUG_DEVELOPER);
        return true;
    }

    if (!$context = context_module::instance($cm->id, IGNORE_MISSING)) {
        $msg = "booking_delete_instance - Error: Module context for cmid {$cm->id} could not be created.";
        mtrace($msg);
        debugging($msg, DEBUG_DEVELOPER);
        return true;
    }

    $alloptionids = booking::get_all_optionids($id);
    foreach ($alloptionids as $optionid) {
        $bookingoption = singleton_service::get_instance_of_booking_option($cm->id, $optionid);
        $bookingoption->delete_booking_option();
    }

    // Delete option header images.
    // Delete image files belonging to the option.
    $imgfilesql = "SELECT id, contextid, filepath, filename, userid, source, author, license
    FROM {files}
    WHERE component = 'mod_booking'
    AND filearea = 'bookingimages'
    AND filesize > 0
    AND mimetype LIKE 'image%'
    AND itemid = :bookingid";

    $imgfileparams = [
        'bookingid' => $booking->id,
    ];

    if ($imgfilerecords = $DB->get_records_sql($imgfilesql, $imgfileparams)) {
        foreach ($imgfilerecords as $imgfilerecord) {
            $fs = get_file_storage();
            $fileinfo = [
                'component' => 'mod_booking',
                'filearea' => 'bookingimages',
                'itemid' => $booking->id,
                'contextid' => $imgfilerecord->contextid,
                'filepath' => $imgfilerecord->filepath,
                'filename' => $imgfilerecord->filename,
            ];
            // Get file.
            $imgfile = $fs->get_file(
                $fileinfo['contextid'],
                $fileinfo['component'],
                $fileinfo['filearea'],
                $fileinfo['itemid'],
                $fileinfo['filepath'],
                $fileinfo['filename']
            );
            // Delete it if it exists.
            if ($imgfile) {
                $imgfile->delete();
                // Also delete remaining artifacts.
                $DB->delete_records('files', [
                    'component' => 'mod_booking',
                    'filearea' => 'bookingimages',
                    'itemid' => $booking->id,
                    'contextid' => $imgfilerecord->contextid,
                    'filepath' => $imgfilerecord->filepath,
                ]);
            }
        }
    }

    if (!$DB->delete_records("booking_answers", ["bookingid" => "$booking->id"])) {
        $msg = "booking_delete_instance - Error: Booking answers for bookingid {$booking->id} could not be deleted.";
        debugging($msg, DEBUG_DEVELOPER);
        mtrace($msg);
    }

    if (!$DB->delete_records('booking_optiondates', ["bookingid" => "$booking->id"])) {
        $msg = "booking_delete_instance - Error: Booking optionsdates for bookingid {$booking->id} could not be deleted.";
        debugging($msg, DEBUG_DEVELOPER);
        mtrace($msg);
    } else {
        // If optiondates are deleted we also have to delete the associated entries in booking_optiondates_teachers.
        // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
        // TODO: this should be moved into delete_booking_option.
        teachers_handler::delete_booking_optiondates_teachers_by_bookingid($booking->id);
    }

    // We also need to delete the booking teachers in the booking_teachers table!
    if (!$DB->delete_records('booking_teachers', ["bookingid" => "$booking->id"])) {
        $msg = "booking_delete_instance - Error: Booking teachers for bookingid {$booking->id} could not be deleted.";
        debugging($msg, DEBUG_DEVELOPER);
        mtrace($msg);
    }

    // Delete any entity relations for the booking instance.
    // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
    // TODO: this should be moved into delete_booking_option.
    if (class_exists('local_entities\entitiesrelation_handler')) {
        if (!entitiesrelation_handler::delete_entities_relations_by_bookingid($booking->id)) {
            $msg = "booking_delete_instance - Error: Entities relations for bookingid {$booking->id} could not be deleted.";
            debugging($msg, DEBUG_DEVELOPER);
            mtrace($msg);
        }
    }

    if (!$DB->delete_records("event", ["instance" => "$booking->id"])) {
        $msg = "booking_delete_instance - Error: Events for bookingid {$booking->id} could not be deleted.";
        debugging($msg, DEBUG_DEVELOPER);
        mtrace($msg);
    }

    if (!$DB->delete_records("booking", ["id" => "$booking->id"])) {
        $msg = "booking_delete_instance - Error: Record in table booking for bookingid {$booking->id} could not be deleted.";
        debugging($msg, DEBUG_DEVELOPER);
        mtrace($msg);
    }

    // When deleting an instance, we need to invalidate the cache for booking instances.
    booking::purge_cache_for_booking_instance_by_cmid($cm->id);

    // Delete rules of this instance.
    booking_rules::delete_rules_by_context($context->id);
    // Delete certificate conditions of this instance.
    \mod_booking\local\certificate_conditions\certificate_conditions::delete_conditions_by_context($context->id);

    return true;
}

/**
 * Booking get option text.
 *
 * @param object $booking
 * @param int $id
 *
 * @return string
 *
 */
function booking_get_option_text($booking, $id) {
    global $DB, $USER;
    // Returns text string which is the answer that matches the id.
    if (
        $result = $DB->get_records_sql(
            "SELECT bo.text
               FROM {booking_options} bo
          LEFT JOIN {booking_answers} ba
                 ON ba.optionid = bo.id
              WHERE bo.bookingid = :bookingid
                AND ba.userid = :userid;",
            ["bookingid" => $booking->id, "userid" => $USER->id]
        )
    ) {
        $tmptxt = [];
        foreach ($result as $value) {
            $tmptxt[] = $value->text;
        }
        return implode(', ', $tmptxt);
    } else {
        return get_string("notanswered", "booking");
    }
}

/**
 * Implementation of the function for printing the form elements that control whether the course reset
 * functionality affects the booking.
 *
 * @param object $mform form passed by reference
 *
 * @return void
 */
function booking_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'bookingheader', get_string('modulenameplural', 'booking'));
    $mform->addElement('advcheckbox', 'reset_booking', get_string('removeresponses', 'booking'));
}

/**
 * Course reset form defaults.
 *
 * @param stdClass $course
 *
 * @return array
 *
 */
function booking_reset_course_form_defaults($course) {
    return ['reset_booking' => 1];
}

/**
 * Booking pretty duration.
 *
 * @param int $seconds
 *
 * @return string
 */
function booking_pretty_duration($seconds) {
    $measures = ['days' => 24 * 60 * 60, 'hours' => 60 * 60, 'minutes' => 60];
    $durationparts = [];
    foreach ($measures as $label => $amount) {
        if ($seconds >= $amount) {
            $howmany = floor($seconds / $amount);
            $durationparts[] = get_string($label, 'mod_booking', $howmany);
            $seconds -= $howmany * $amount;
        }
    }
    return implode(' ', $durationparts);
}

/**
 * Format user date/time and append timezone abbreviation when required.
 *
 * Appends the timezone abbreviation only if:
 * - The setting booking/hidetimezonesindates is NOT active, and
 * - Users can choose their own timezone (forcetimezone = 99), and
 * - The user's timezone differs from the site's timezone.
 *
 * Falls back to the city name if the abbreviation is non-informative.
 *
 * @param int $time Unix timestamp (UTC/GMT).
 * @param string $format Moodle strftime format string.
 * @param stdClass|null $user User object (defaults to current user).
 * @return string
 */
function booking_format_userdate_with_timezone_abbr(int $time, string $format, ?stdClass $user = null): string {
    global $USER;

    if ($user === null) {
        $user = $USER;
    }

    // As we need the real timestampt of user, we try to get user's timezone from $user object
    // as get_user_timezone returns forced timezone if forcetimezone is set.
    $usertz = !empty($user->timezone)
        ? $user->timezone
        : \core_date::get_user_timezone($user); // Fallback to core_date if user timezone is not set.

    $forcetimezone = get_config('core', 'forcetimezone');

    $sitetz = get_config('core', 'timezone');
    if (empty($sitetz)) {
        throw new coding_exception('sitetimezoneisnotset', 'core');
    }

    // Determine which timezone the time is rendered in.
    $rendertz = ((string)$forcetimezone === '99') ? $usertz : $forcetimezone;
    $datestr = userdate($time, $format, $rendertz);

    // Site admins can hide timezone strings in rendered dates entirely.
    if (get_config('booking', 'hidetimezonesindates')) {
        return $datestr;
    }

    $forcetimezone = (string)$forcetimezone;

    // Decide whether to append timezone info.
    $shouldappend = false;

    // When forcetimezone is set to a specific timezone and it's different from timezone regardless of users's timezone,
    // or when forcetimezone is set to "Users can choose their own timezone" and the user has a different timezone,
    // we append the timezone information.
    if ($forcetimezone !== '99' && $sitetz !== $forcetimezone) {
        $shouldappend = true;
    } else if ($forcetimezone === '99' && $usertz !== $sitetz) {
        $shouldappend = true;
    }

    if (!$shouldappend || !is_string($rendertz)) {
        return $datestr;
    }

    try {
        $dt = new DateTime('@' . $time);
        $dt->setTimezone(new DateTimeZone($rendertz));

        $abbr = $dt->format('T');
        if (preg_match('/^(GMT.*|\\+\\d{4}|-\\d{4})$/', $abbr)) {
            $parts = explode('/', $dt->getTimezone()->getName());
            $abbr = str_replace('_', ' ', end($parts));
        }
    } catch (Exception $e) {
        return $datestr;
    }

    return $datestr . ' (' . $abbr . ')';
}

/**
 * Returns all other caps used in module
 */
function booking_get_extra_capabilities() {
    return ['moodle/site:accessallgroups'];
}

/**
 * Build the nested booking category tree for the mod_booking/category_list template.
 *
 * @param int $catid id of the parent category, 0 for the root level
 * @param int $courseid
 *
 * @return array
 *
 */
function booking_get_category_tree(int $catid, int $courseid): array {
    global $DB;
    $tree = [];
    $categories = $DB->get_records('booking_category', ['course' => $courseid, 'cid' => $catid]);
    foreach ($categories as $category) {
        $subcategories = booking_get_category_tree($category->id, $courseid);
        $tree[] = [
            'name' => format_string($category->name),
            'editurl' => (new moodle_url(
                '/mod/booking/categoryadd.php',
                ['courseid' => $courseid, 'cid' => $category->id]
            ))->out(false),
            'deleteurl' => (new moodle_url(
                '/mod/booking/categoryadd.php',
                ['courseid' => $courseid, 'cid' => $category->id, 'delete' => 1, 'sesskey' => sesskey()]
            ))->out(false),
            'hascategories' => !empty($subcategories),
            'categories' => $subcategories,
        ];
    }
    return $tree;
}

/**
 * Booking show subcategories.
 *
 * @param int $catid
 * @param int $courseid
 *
 * @return void
 *
 * @deprecated use booking_get_category_tree() with the mod_booking/category_list template instead.
 */
function booking_show_subcategories($catid, $courseid) {
    global $OUTPUT;
    debugging(
        'booking_show_subcategories() is deprecated. Use booking_get_category_tree() ' .
        'with the mod_booking/category_list template instead.',
        DEBUG_DEVELOPER
    );
    $categories = booking_get_category_tree($catid, $courseid);
    echo $OUTPUT->render_from_template('mod_booking/category_list', [
        'hascategories' => !empty($categories),
        'categories' => $categories,
    ]);
}

/**
 * This will create the options list on the coursepage.
 *
 * @param cm_info $cm
 * @return void
 */
function mod_booking_cm_info_view(cm_info $cm) {
    global $PAGE;
    $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cm->id);
    $html = '';
    if (
        isset($bookingsettings->showlistoncoursepage)
        && ($bookingsettings->showlistoncoursepage == 1 || $bookingsettings->showlistoncoursepage == 2)
    ) {
        /* NOTE: For backwards compatibility, we kept both values (1 and 2).
        Coursepage_available_options are no longer supported! */

        // Show course name, a short info text and a button redirecting to available booking options.
        $data = new coursepage_shortinfo_and_button($cm);
        /** @var  \mod_booking\output\renderer $output */
        $output = $PAGE->get_renderer('mod_booking');
        $html .= $output->render_coursepage_shortinfo_and_button($data);
    }

    if ($html !== '') {
        $cm->set_content($html);
    }
}

/**
 * Helper function to check if a string is valid JSON.
 *
 * @param string $string the string to check
 *
 * @return bool true if valid json
 */
function booking_is_json($string) {
    json_decode($string);
    return json_last_error() === JSON_ERROR_NONE;
}

/**
 * Helper function to get a list of all booking events to be shown in a select (dropdown).
 * @return array a list containing the full paths of all booking events as key
 *               and the event names as values
 */
function booking_get_list_of_booking_events() {
    $eventinformation = [];
    $events = core_component::get_component_classes_in_namespace('mod_booking', 'event');
    foreach (array_keys($events) as $event) {
        $event = (string) $event; // Just for linting.
        // We need to filter all classes that extend event base, or the base class itself.
        if (is_a($event, \core\event\base::class, true)) {
            $parts = explode('\\', $event);
            $eventwithnamespace = "\\{$event}";
            $eventinformation[$eventwithnamespace] = $eventwithnamespace::get_name() .
                " (" . array_pop($parts) . ")";
        }
    }
    return $eventinformation;
}

/**
 * Callback for tool_certificate - the fields available for the certificates
 */
function mod_booking_tool_certificate_fields() {
    global $CFG;

    if (!class_exists('tool_certificate\customfield\issue_handler')) {
        return;
    }
    $handler = tool_certificate\customfield\issue_handler::create();
    $handler->ensure_field_exists(
        'bookingoptionid',
        'text',
        "",
        false,
        0
    );
    $handler->ensure_field_exists(
        'bookingoptionname',
        'text',
        get_string('bookingoptionname', 'mod_booking'),
        true,
        get_string('bookingoptionname', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'bookinginstancename',
        'text',
        get_string('bookinginstancename', 'mod_booking'),
        true,
        get_string('bookinginstancename', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'bookingoptiondescription',
        'textarea',
        get_string('bookingoptiondescription', 'mod_booking'),
        true,
        get_string('bookingoptiondescription', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'teachers',
        'textarea',
        get_string('teachers', 'mod_booking'),
        true,
        get_string('teachers', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'teacherscommaseparated',
        'text',
        get_string('teacherscommaseparated', 'mod_booking'),
        true,
        get_string('teacherscommaseparated', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'sessions',
        'textarea',
        get_string('sessions', 'mod_booking'),
        true,
        get_string('sessions', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'daterange',
        'text',
        get_string('daterange', 'mod_booking'),
        true,
        get_string('daterange', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'duration',
        'textarea',
        get_string('duration', 'mod_booking'),
        true,
        get_string('duration', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'dateswithduration',
        'text',
        get_string('dateswithduration', 'mod_booking'),
        true,
        get_string('dateswithduration', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'location',
        'text',
        get_string('location', 'mod_booking'),
        true,
        get_string('location', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'institution',
        'text',
        get_string('institution', 'mod_booking'),
        true,
        get_string('institution', 'mod_booking'),
    );
    // Additional free text an admin can print on the entry tickets of a booking option.
    $handler->ensure_field_exists(
        'ticketextrainfo',
        'textarea',
        get_string('ticketextrainfo', 'mod_booking'),
        true,
        get_string('ticketextrainfo', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'timeawarded',
        'text',
        get_string('timeawarded', 'mod_booking'),
        true,
        get_string('timeawarded', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'startdate',
        'text',
        get_string('certificatestartdate', 'mod_booking'),
        true,
        get_string('certificatestartdate', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'competencies',
        'text',
        get_string('competencies', 'mod_booking'),
        true,
        get_string('competencies', 'mod_booking'),
    );
    $handler->ensure_field_exists(
        'bookingnotes',
        'text',
        get_string('certificatebookingnotes', 'mod_booking'),
        true,
        get_string('certificatebookingnotes', 'mod_booking'),
    );
    $customfields = booking_handler::get_customfields();
    foreach ($customfields as $customfield) {
        if (!in_array($customfield->type, ['text', 'textarea'])) {
            continue;
        }

        $handler->ensure_field_exists(
            'cf' . $customfield->shortname,
            $customfield->type,
            $customfield->shortname,
            $customfield->name,
        );
    }
}

/**
 * Helper function to check if the database is MariaDB and at least version 10.6.
 * @return bool True if MariaDB 10.6 or higher, false otherwise.
 */
function booking_db_is_at_least_mariadb_106_or_mysql_8() {
    global $DB;

    // The DB server version cannot change within a request, so cache the result.
    // This avoids firing "SELECT VERSION()" once per availability condition per options query.
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $versionstring = $DB->get_field_sql(
        "SELECT VERSION() AS version"
    );
    if (strpos($versionstring, 'MariaDB') !== false) {
        // Extract the version number from the string.
        preg_match('/\d+\.\d+\.\d+/', $versionstring, $matches);
        if (empty($matches)) {
            return $cache = false; // If we cannot extract the version, return false.
        }
        if (version_compare($matches[0], '10.6', '>=')) {
            // If it's a MariaDB and the version is 10.6 or higher, return true.
            return $cache = true;
        }
    } else if ($DB->get_dbfamily() == 'mysql') {
        if (version_compare($versionstring, '8.0', '>=')) {
            // If it's MySQL and the version is 8.0 or higher, return true.
            return $cache = true;
        }
    }
    // No MariaDB >= 10.6 or MySQL > 8.0.
    return $cache = false;
}

/**
 * Callback of the global search settings of mod_booking.
 *
 * Changing which content is indexed changes every existing document, so core search is asked
 * to index the areas of this plugin again.
 *
 * @return void
 */
function mod_booking_search_settings_updated(): void {
    \mod_booking\local\search\reindex::request_full_reindex();
}

// With this function, we can execute code at the last moment.
register_shutdown_function(function () {
    // Bugfix: Make sure this does not break the update process if class is not existing yet.
    if (!class_exists('\mod_booking\booking_rules\rules_info')) {
        return;
    }

    // To avoid infinite loops, we need a counter.
    $counter = 0;
    $rules = rules_info::$rulestoexecute;
    while (
        (count(rules_info::$rulestoexecute) > 0
        || count(rules_info::$eventstoexecute) > 0)
        && $counter < 10
    ) {
        rules_info::filter_rules_and_execute();

        rules_info::events_to_execute();
        $counter++;
    }
});
