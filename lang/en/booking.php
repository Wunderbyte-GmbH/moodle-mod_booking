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
 * English lang strings of the booking module
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aboutmodaloptiondateform'] = 'Create custom dates
(e.g. for blocked events or for single dates that differ from the date series).';
$string['accept'] = 'Accept';
$string['accessdenied'] = 'Access denied';
$string['action_createcertificate'] = 'Create certificate';
$string['action_createcertificate_certid'] = 'Certificate ID';
$string['action_createcertificate_issuemultiplecertificates'] = 'Issue multiple certificates';
$string['action_createcertificate_issuemultiplecertificates_allow'] = 'Issues a certificate whenever condition is met.(override global)';
$string['action_createcertificate_issuemultiplecertificates_prevent'] = 'Issue only one certificate when condition is met.(override global)';
$string['action_createcertificate_issuemultiplecertificates_useglobal'] = 'Use global setting';
$string['actionbuttonconfirm'] = 'Confirm';
$string['actionbuttondelete'] = 'Delete';
$string['actionbuttondeny'] = 'Deny';
$string['actionoperator'] = 'Action';
$string['actionoperator:adddate'] = 'Add date';
$string['actionoperator:set'] = 'Replace';
$string['actionoperator:subtract'] = 'Subtract';
$string['actions'] = 'Actions';
$string['actionsonbookinganswer'] = 'Actions';
$string['activatemails'] = 'Activate e-mails (confirmations, notifications and more)';
$string['active'] = "Active";
$string['activebookingoptions'] = 'Active booking options';
$string['activitycompletionsuccess'] = 'All selected users have been marked for activity completion';
$string['activitycompletiontext'] = 'Message to be sent to user when booking option is completed';
$string['activitycompletiontextmessage'] = 'You have completed the following booking option:
{$a->bookingdetails}
Go to course: {$a->courselink}
See all booking options: {$a->bookinglink}';
$string['activitycompletiontextsubject'] = 'Booking option completed';
$string['addastemplate'] = 'Add as template';
$string['addastemplatename'] = 'Template name';
$string['addastemplatename_help'] = 'Enter a name for this template. If provided, this name will be used as the display name for the template instead of the booking option name.';
$string['addbookingcampaign'] = 'Add campaign';
$string['addbookingrule'] = 'Add rule';
$string['addcategory'] = 'Edit categories';
$string['addcertificatecondition'] = 'Add certificate condition';
$string['addcomment'] = 'Add a comment...';
$string['addcustomfieldorcomment'] = 'Add a comment or custom field';
$string['adddatebutton'] = "Add date";
$string['adddeputies'] = "Update deputies";
$string['addedrecords'] = '{$a} record(s) added.';
$string['addholiday'] = 'Add holiday(s)';
$string['addingnotehere'] = ' Add any note...';
$string['additionalpersons'] = 'Additional persons';
$string['additionalpricecategories'] = 'Add or edit price categories';
$string['addmorebookings'] = 'Add more bookings';
$string['addnewcategory'] = 'Add new category';
$string['addnewreporttemplate'] = 'Add new report template';
$string['addnewtagtemplate'] = 'Add new tag template';
$string['addnote'] = 'Add note';
$string['addoption'] = 'Add option';
$string['addoptiondate'] = 'Add date';
$string['addoptiondateseries'] = 'Create date series';
$string['addoptiontofavorites'] = 'Add to favorites';
$string['addpricecategory'] = 'Add price category';
$string['addpricecategoryinfo'] = 'You can add another price category';
$string['address'] = 'Address';
$string['addsemester'] = 'Add semester';
$string['addtocalendar'] = 'Add to Moodle calendar';
$string['addtocalendar_locked'] = 'Lock "Add to Moodle calendar"';
$string['addtocalendar_locked_desc'] = 'If enabled, the "Add to Moodle calendar" dropdown in the booking option form is frozen at the default set above and cannot be changed by option editors. User calendar events for booked options are created regardless of this setting.';
$string['addtocalendardefault'] = 'Default for "Add to Moodle calendar" of new booking options';
$string['addtocalendardefault_desc'] = 'Preselected value of the "Add to Moodle calendar" dropdown when a new booking option is created. "Site event" only takes effect for users who have the capability mod/booking:createcalendarsiteevents (site administrators always have it) - for all other users "Course event" is preselected instead. Existing booking options, the CSV import and the web service are not affected by this default.';
$string['addtocalendarlockedhint'] = 'The field "Add to Moodle calendar" is locked for all booking options (plugin setting: Lock "Add to Moodle calendar"). As an administrator you can {$a}.';
$string['addtocalendarlockedhint_link'] = 'unlock it in the plugin settings';
$string['addtogroup'] = 'Automatically enrol users in group of connected course';
$string['addtogroup_help'] = 'Automatically enrol users in a group of the course that is connected in the settings of the booking option. The group will be created automatically with the name: Booking name - Option name';
$string['addtogroupofcurrentcourse'] = 'Automatically enrol users in group(s) of the course in which this booking instance is located';
$string['addtogroupofcurrentcourse_help'] = 'Choose the group(s) of the course in which this booking instance is located. Users will be enrolled in these groups as soon as they book at least one booking option of this instance. The groups need to be created in this course first.<br>
It is also possible to enrol users in a specific group for each booked option: these groups are created automatically and named after the booking option.';
$string['addtogroupofcurrentcoursebookingoption'] = "Enrol in specific group for each booked option";
$string['addtogroupsofconnectedcourse'] = 'Enrol users in group(s) of the connected course';
$string['addtogroupsofconnectedcourse_help'] = 'Choose the group(s) of the connected course in which users will be enrolled when they book this option. Only groups of the currently saved connected course can be chosen - after changing the course, save the option first. This manual selection is only available while "Automatically enrol users in group of connected course" is not active in the settings of the booking instance.';
$string['addtogroupsofconnectedcourseinfo'] = 'The group in the connected course is created automatically for this booking option, because "Automatically enrol users in group of connected course" is active in the settings of the booking instance. Therefore, groups cannot be selected manually here.';
$string['addtogroupsofconnectedcoursenotfound'] = 'The following group(s) do not exist in the connected course: {$a}. Please remove them from the selection.';
$string['addusertogroup'] = 'Add user to group: ';
$string['adminparameter_desc'] = "Use parameter that are set in the admin settings.";
$string['adminparametervalue'] = "Admin parameter";
$string['advancedoptions'] = 'Advanced options';
$string['after'] = 'After';
$string['aftercompletedtext'] = 'After activity completed';
$string['aftercompletedtext_help'] = 'Message shown after activity was completed';
$string['aftersubmitaction'] = 'After saving...';
$string['age'] = 'Age';
$string['agent_booking_add_pricecat_capability_required'] = 'Adding price categories requires moodle/site:config capability.';
$string['agent_booking_blocker_followup_bookingpolicy'] = 'Please confirm how booking policy consent should be transmitted.';
$string['agent_booking_blocker_followup_customform'] = 'Please provide the required custom form values that should be transmitted.';
$string['agent_booking_blocker_followup_customform_bookingpolicy'] = 'Please provide the custom form values and confirm how booking policy consent should be transmitted.';
$string['agent_booking_blocker_followup_generic'] = 'Please provide the required information to satisfy the blocking condition(s).';
$string['agent_booking_book_users_booked'] = 'Booked {$a->count} user(s) into option id={$a->optionid}: {$a->userids}.';
$string['agent_booking_book_users_option_resolve_failed'] = 'Could not resolve booking option.';
$string['agent_booking_book_users_required_bookusersquery'] = 'No users could be resolved from the provided query. Please specify at least one user by name, e-mail, or id.';
$string['agent_booking_book_users_soft_block'] = 'User {$a->userid} cannot book themselves ({$a->descriptions}), but you have the right to book on their behalf.';
$string['agent_booking_book_users_soft_block_confirm'] = 'Do you really want to proceed?';
$string['agent_booking_booked_users_label'] = 'Booked users';
$string['agent_booking_bulk_update_bookusersquery_unsupported'] = 'Field "bookusersquery" is not supported for booking.bulk_update_options. Use booking.update_option for per-option user booking.';
$string['agent_booking_bulk_update_choose_from_candidates'] = 'The options of this booking activity are listed (visible ones first): choose the options meant by their ids, or ask the user which ones are meant.';
$string['agent_booking_bulk_update_completed'] = 'Bulk update completed. Status: {$a}';
$string['agent_booking_bulk_update_failed'] = 'Bulk update failed.';
$string['agent_booking_bulk_update_issue_user_question'] = 'Which options should I update: all options, a query subset, or explicit option ids?';
$string['agent_booking_bulk_update_missing_target'] = 'Provide optionids (array), optionquery (string), or set apply_to_all=true to specify which options should be updated.';
$string['agent_booking_bulk_update_no_matches'] = 'No booking options in this instance match "{$a}".';
$string['agent_booking_bulk_update_no_options'] = 'This booking instance has no options to update.';
$string['agent_booking_bulk_update_no_preview'] = 'No recently previewed booking options are available for this follow-up request.';
$string['agent_booking_bulk_update_option_not_in_instance'] = 'Option id {$a} does not exist in this booking instance.';
$string['agent_booking_bulk_update_optionfield_none_empty'] = 'Every matched booking option already has a value for the field "{$a}".';
$string['agent_booking_cohort_multiple_match'] = 'Multiple cohorts matched "{$a->query}": {$a->candidates}.';
$string['agent_booking_cohort_no_match'] = 'No cohort matched query "{$a}".';
$string['agent_booking_competency_multiple_match'] = 'Multiple competencies matched "{$a->query}": {$a->candidates}.';
$string['agent_booking_competency_no_match'] = 'No competency matched query "{$a}".';
$string['agent_booking_configure_choice_question'] = 'Which option do you mean for "{$a->setting}"? Available: {$a->choices}.';
$string['agent_booking_configure_requires_pro'] = 'The setting "{$a}" needs a Booking PRO license. [Get Booking PRO](https://showroom.wunderbyte.at/course/view.php?id=62)';
$string['agent_booking_configure_unknown_field'] = 'The field "{$a}" is not a configurable setting of the booking activity.';
$string['agent_booking_configure_unknown_field_question'] = 'The setting "{$a}" does not exist for this booking activity. Which of the offered settings do you mean?';
$string['agent_booking_configure_use_list_instance_settings'] = 'This skill only updates booking instance settings. To list the configurable fields and their current values, use the read-only skill mod_booking.list_instance_settings.';
$string['agent_booking_configure_value_invalid'] = 'A value does not have the expected form (a number, or yes/no for an on/off setting). Please state it again.';
$string['agent_booking_course_no_shortname'] = 'Resolved course "{$a}" has no shortname.';
$string['agent_booking_create_normal_missing_duration'] = 'For normal booking type, please provide a duration or end date/time.';
$string['agent_booking_create_normal_missing_location'] = 'For normal booking type, please provide a location or address.';
$string['agent_booking_create_normal_missing_maxanswers'] = 'For normal booking type, please provide the maximum number of participants.';
$string['agent_booking_create_normal_missing_startdate'] = 'For normal booking type, please provide a start date/time or date ranges.';
$string['agent_booking_create_normal_missing_teacher'] = 'For normal booking type, please provide a teacher or teacher email.';
$string['agent_booking_create_option_confirm_missing_values'] = 'Please confirm that missing values may remain empty/default, or provide overrides to proceed.';
$string['agent_booking_create_option_duplicate_exists_multiple_question'] = 'Multiple options with this title pattern already exist. Do you still want to create a new one with the same title?';
$string['agent_booking_create_option_duplicate_exists_single_question'] = 'A booking option with this title already exists (id={$a}). Do you want to create another one with the same title?';
$string['agent_booking_create_option_exists_multiple'] = 'One or more booking options with this exact title already exist: {$a}. Do you want to update one of them instead of creating a new option?';
$string['agent_booking_create_option_exists_single'] = 'A booking option with this exact title already exists (id={$a}). Do you want to update this option instead of creating a new one?';
$string['agent_booking_create_option_location_not_found_question'] = 'If this location cannot be resolved, should I create it and then continue creating the booking option?';
$string['agent_booking_create_option_missing_title'] = 'Please provide a title for the booking option.';
$string['agent_booking_create_option_placeholder_override_required'] = 'The fields "{$a->labels}" appear empty. To proceed, add override: ["{$a->fields}"] in the command.';
$string['agent_booking_create_option_placeholder_override_required_single'] = 'The field "{$a->label}" appears empty. To proceed, add override: ["{$a->field}"] in the command.';
$string['agent_booking_create_option_plan_step_all_sessions'] = 'All sessions belong to this one option';
$string['agent_booking_create_option_plan_step_sessions_question'] = 'This option is step {$a->index} of {$a->total} of a plan and carries {$a->count} sessions. Which session belongs to this step, or do all of them belong to this one option?';
$string['agent_booking_create_option_which_title_question'] = 'What title should the new booking option have?';
$string['agent_booking_create_selflearning_missing_duration'] = 'For self-learning type, please provide a duration (in seconds).';
$string['agent_booking_create_selflearning_missing_maxanswers'] = 'For self-learning type, please provide the maximum number of participants.';
$string['agent_booking_create_selflearning_missing_teacher'] = 'For self-learning type, please provide a teacher or teacher email.';
$string['agent_booking_create_slotbooking_duration_equals_window'] = 'The slot duration ({$a->slotminutes} min) covers the entire daily window {$a->opening}-{$a->closing} ({$a->windowminutes} min), which would create only one slot per day. Did you mean a shorter slot duration (e.g. 30 minutes), or do you really want a single slot covering the whole window?';
$string['agent_booking_create_slotbooking_missing_custom_duration'] = 'For custom slot type, please provide the maximum slot duration in seconds (slot_custom_max_duration).';
$string['agent_booking_create_slotbooking_missing_duration'] = 'For slot booking type, please provide the slot duration in minutes (slot_duration_minutes).';
$string['agent_booking_create_slotbooking_missing_participants'] = 'For slot booking type, please provide how many people can book each slot (slot_max_participants_per_slot).';
$string['agent_booking_create_slotbooking_missing_timewindow'] = 'For slot booking type, please provide the daily opening and closing time window (slot_opening_time, slot_closing_time).';
$string['agent_booking_create_slotbooking_missing_weekday'] = 'For slot booking type, please specify on which weekday(s) slots should be offered (slot_day_1=Monday ... slot_day_7=Sunday). Only set the intended days to true; all others must be false or omitted.';
$string['agent_booking_customformelement_invalid_formtype'] = 'customformelements[{$a->n}].formtype must be one of: {$a->types}.';
$string['agent_booking_customformelement_label_required'] = 'customformelements[{$a->n}].label is required for formtype "{$a->formtype}".';
$string['agent_booking_customformelement_not_object'] = 'customformelements[{$a}] must be an object.';
$string['agent_booking_customformelements_max'] = 'Field "customformelements" supports at most 50 elements.';
$string['agent_booking_details_error_option_out_of_scope'] = 'This booking option does not belong to the booking activity you are working in, so its details are not available here.';
$string['agent_booking_details_option_in_other_activity'] = 'It belongs to the booking activity "{$a->name}" ({$a->url}); its details can be looked up there.';
$string['agent_booking_diagnose_ambiguity_last_preview_multiple'] = 'Your last preview contains multiple options. Please tell me which one you mean.';
$string['agent_booking_diagnose_ambiguity_option_required'] = 'Which booking option do you mean? Please provide the option title or option id.';
$string['agent_booking_diagnose_ambiguity_option_specify'] = 'Please specify the option more precisely.';
$string['agent_booking_diagnose_ambiguity_option_title_or_id'] = 'Please provide the booking option title or id.';
$string['agent_booking_diagnose_cancel_other_user_permission_denied'] = 'You are not allowed to run cancellation diagnostics for other users.';
$string['agent_booking_diagnose_cancel_reason_activity_completed'] = 'Cancellation is disabled because this booking activity is already completed for you.';
$string['agent_booking_diagnose_cancel_reason_activity_completed_other'] = 'Cancellation is disabled because this booking activity is already completed for the selected user.';
$string['agent_booking_diagnose_cancel_reason_cancel_button_available'] = 'cancelmyself (id=105) is currently the highest blocking condition, so the cancel flow should be available.';
$string['agent_booking_diagnose_cancel_reason_concrete_coolingoff_active'] = 'Concrete setting: booking/coolingoffperiod = {$a} seconds. Admin action: reduce cooling-off period or set it to 0.';
$string['agent_booking_diagnose_cancel_reason_concrete_effective_canceluntil_passed'] = 'Concrete setting: Effective cancellation deadline (computed from instance settings) has passed: {$a->timestamp} ({$a->date}). Admin action: adjust allowupdatedays/allowupdatetimestamp or relative cancellation rule.';
$string['agent_booking_diagnose_cancel_reason_concrete_enrollink_used'] = 'Concrete state: another user is booked via the enrolment link of this booking answer (booking_enrollink_items with consumed = 1 belonging to the bundle of the answer). Self-cancellation is blocked on purpose; a cashier or a user with booking management rights has to cancel the booking for the user if needed (users booked via the link stay booked, the link becomes invalid).';
$string['agent_booking_diagnose_cancel_reason_concrete_instance_cancancelbook_disabled'] = 'Concrete setting: booking.cancancelbook != 1. Admin action: In the booking instance, enable "Allow users to cancel their booking themselves".';
$string['agent_booking_diagnose_cancel_reason_concrete_instance_disablecancel'] = 'Concrete setting: booking.json.disablecancel = 1 (instance-wide cancellation block). Admin action: In the booking instance, disable "Disable cancellation for the whole booking instance".';
$string['agent_booking_diagnose_cancel_reason_concrete_notbooked_state'] = 'Concrete state: bookinginformation.notbooked is set. Without an active booking, self-cancel is not available.';
$string['agent_booking_diagnose_cancel_reason_concrete_option_canceluntil_passed'] = 'Concrete setting: booking_option.json.canceluntil = {$a->timestamp} ({$a->date}) is in the past. Admin action: set canceluntil to a future timestamp or remove that restriction.';
$string['agent_booking_diagnose_cancel_reason_concrete_option_disablecancel'] = 'Concrete setting: booking_option.json.disablecancel = 1 (this option only). Admin action: In option advanced settings, disable "Disable cancellation of this booking option".';
$string['agent_booking_diagnose_cancel_reason_coolingoff_active'] = 'A cooling-off period is active ({$a} seconds), so cancellation is temporarily blocked.';
$string['agent_booking_diagnose_cancel_reason_effective_canceluntil_passed'] = 'The effective cancellation deadline has passed (until {$a}).';
$string['agent_booking_diagnose_cancel_reason_elective_reservation'] = 'You currently only have a reservation in an elective context, and this state does not allow self-cancellation.';
$string['agent_booking_diagnose_cancel_reason_elective_reservation_other'] = 'The selected user currently only has a reservation in an elective context, and this state does not allow self-cancellation.';
$string['agent_booking_diagnose_cancel_reason_enrollink_used'] = 'You booked places for other users and somebody already booked via your enrolment link, so you cannot cancel this booking anymore.';
$string['agent_booking_diagnose_cancel_reason_enrollink_used_other'] = 'The selected user booked places for other users and somebody already booked via their enrolment link, so the user cannot cancel this booking anymore.';
$string['agent_booking_diagnose_cancel_reason_instance_cancancelbook_disabled'] = 'Self-cancellation is disabled in this booking instance (cancancelbook is not enabled).';
$string['agent_booking_diagnose_cancel_reason_instance_disablecancel'] = 'Cancellation is disabled for the whole booking instance.';
$string['agent_booking_diagnose_cancel_reason_none'] = 'No specific cancellation blocker could be derived from the current state.';
$string['agent_booking_diagnose_cancel_reason_not_booked'] = 'You are currently not booked for this option.';
$string['agent_booking_diagnose_cancel_reason_not_booked_other'] = 'The selected user is currently not booked for this option.';
$string['agent_booking_diagnose_cancel_reason_option_canceluntil_passed'] = 'This option has its own cancellation deadline, and it has already passed (until {$a}).';
$string['agent_booking_diagnose_cancel_reason_option_disablecancel'] = 'Cancellation is disabled directly on this booking option.';
$string['agent_booking_diagnose_cancel_reason_price_without_shopping_cart'] = 'This option uses pricing, but local_shopping_cart is not available, so cancellation is disabled.';
$string['agent_booking_diagnose_cancel_reason_reserved_state'] = 'You currently only have a reservation state, which does not allow this cancellation flow.';
$string['agent_booking_diagnose_cancel_reason_reserved_state_other'] = 'The selected user currently only has a reservation state, which does not allow this cancellation flow.';
$string['agent_booking_diagnose_cancel_reason_shopping_cart_denies_cancel'] = 'Shopping cart rules currently block cancellation for this option.';
$string['agent_booking_diagnose_cancel_reason_waitinglist_confirmation_pending'] = 'You are on the waiting list with a pending/confirmed waiting-list confirmation state that blocks cancellation.';
$string['agent_booking_diagnose_cancel_reason_waitinglist_no_confirmation_flow'] = 'You are on the waiting list without confirmation flow and the option is not fully booked, so this cancellation action is blocked.';
$string['agent_booking_diagnose_cancel_required_question'] = 'Field "question" is required for diagnose_cancellation_issue.';
$string['agent_booking_diagnose_cancellation_user_resolve_failed'] = 'Could not resolve target user.';
$string['agent_booking_diagnose_check_activityvisible'] = 'Booking activity available';
$string['agent_booking_diagnose_check_banned'] = 'Username not blocked';
$string['agent_booking_diagnose_check_bookingenabled'] = 'Booking enabled for this activity';
$string['agent_booking_diagnose_check_capacity'] = 'Places available';
$string['agent_booking_diagnose_check_conditions'] = 'Booking conditions';
$string['agent_booking_diagnose_check_enrolment'] = 'Course enrolment';
$string['agent_booking_diagnose_check_maxperuser'] = 'Booking limit per person';
$string['agent_booking_diagnose_check_optionvisible'] = 'Option visible';
$string['agent_booking_diagnose_check_rules'] = 'Booking rules applied to this option';
$string['agent_booking_diagnose_check_ruletimewindow'] = 'Time window of the mail rules after the end of the option';
$string['agent_booking_diagnose_check_status'] = 'Booking status';
$string['agent_booking_diagnose_context_rules_restricted'] = 'This option limits which booking rules are applied to it: {$a->applied} of {$a->total} rule(s) apply.';
$string['agent_booking_diagnose_error_last_preview_none'] = 'There is no recent previewed option to refer to.';
$string['agent_booking_diagnose_error_option_not_in_instance'] = 'The provided optionid does not belong to this booking instance.';
$string['agent_booking_diagnose_error_option_resolve'] = 'Could not resolve booking option.';
$string['agent_booking_diagnose_error_user_not_found'] = 'No user matched "{$a}". Please give their exact name, e-mail or user id.';
$string['agent_booking_diagnose_error_user_resolution_failed'] = 'The user could not be resolved from "{$a}". Please give their exact name, e-mail or user id.';
$string['agent_booking_diagnose_finding_activityvisible_fail'] = 'The booking activity is currently not available.';
$string['agent_booking_diagnose_finding_activityvisible_fail_info'] = 'The booking activity is currently not available: {$a}';
$string['agent_booking_diagnose_finding_activityvisible_ok'] = 'The booking activity is available.';
$string['agent_booking_diagnose_finding_banned_fail'] = 'The username is on the blocked list of this activity.';
$string['agent_booking_diagnose_finding_banned_ok'] = 'The username is not on the blocked list.';
$string['agent_booking_diagnose_finding_bookingenabled_fail'] = 'Booking is switched off for the whole activity.';
$string['agent_booking_diagnose_finding_bookingenabled_ok'] = 'Booking is enabled.';
$string['agent_booking_diagnose_finding_capacity_full'] = 'Fully booked, and no waiting list is configured.';
$string['agent_booking_diagnose_finding_capacity_ok'] = 'Places are available.';
$string['agent_booking_diagnose_finding_capacity_waitinglist_available'] = 'Fully booked, but the waiting list still has room.';
$string['agent_booking_diagnose_finding_capacity_waitinglist_full'] = 'Fully booked, and the waiting list is full as well.';
$string['agent_booking_diagnose_finding_conditions_fail'] = '{$a} condition(s) block this booking.';
$string['agent_booking_diagnose_finding_conditions_ok'] = 'No condition blocks this booking.';
$string['agent_booking_diagnose_finding_enrolment_fail'] = 'Not enrolled in the course.';
$string['agent_booking_diagnose_finding_enrolment_ok'] = 'Enrolled in the course.';
$string['agent_booking_diagnose_finding_maxperuser_fail'] = 'Limit reached: {$a->current} of {$a->max} bookings used.';
$string['agent_booking_diagnose_finding_maxperuser_none'] = 'No limit configured.';
$string['agent_booking_diagnose_finding_maxperuser_ok'] = '{$a->current} of {$a->max} bookings used.';
$string['agent_booking_diagnose_finding_optionvisible_hidden'] = 'The option is hidden and cannot be booked without additional rights.';
$string['agent_booking_diagnose_finding_optionvisible_notinlist'] = 'The option is not shown in the list, but can be reached via a direct link.';
$string['agent_booking_diagnose_finding_optionvisible_ok'] = 'The option is visible.';
$string['agent_booking_diagnose_finding_rules_confirmation_off'] = 'Only {$a->applied} of {$a->total} rule(s) apply. Switched off among them: {$a->names}.';
$string['agent_booking_diagnose_finding_rules_ok'] = 'All {$a} rule(s) of this context apply.';
$string['agent_booking_diagnose_finding_rules_restricted'] = 'Only {$a->applied} of {$a->total} rule(s) apply, but every booking confirmation rule is among them.';
$string['agent_booking_diagnose_finding_ruletimewindow_confirmation_expired'] = 'The booking was made after these booking confirmation rule(s) had stopped applying on {$a->date}: {$a->names}.';
$string['agent_booking_diagnose_finding_ruletimewindow_confirmation_expired_now'] = 'These booking confirmation rule(s) stopped applying on {$a->date}, so a booking made now is not confirmed: {$a->names}.';
$string['agent_booking_diagnose_finding_ruletimewindow_ok'] = 'No applied mail rule is past its time window after the end of the option.';
$string['agent_booking_diagnose_finding_ruletimewindow_other_expired'] = '{$a} other mail rule(s) no longer apply because their time window after the end of the option has closed. None of them sends a booking confirmation.';
$string['agent_booking_diagnose_finding_status_booked'] = 'Booked.';
$string['agent_booking_diagnose_finding_status_notbooked'] = 'Not booked.';
$string['agent_booking_diagnose_finding_status_notifylist'] = 'On the notification list only, not booked.';
$string['agent_booking_diagnose_finding_status_reserved'] = 'Reserved, not yet confirmed.';
$string['agent_booking_diagnose_finding_status_waitinglist'] = 'On the waiting list.';
$string['agent_booking_diagnose_intro_checked_option'] = 'I checked your booking situation for "{$a}".';
$string['agent_booking_diagnose_intro_checked_option_other'] = 'I checked the booking situation for the selected user on "{$a}".';
$string['agent_booking_diagnose_other_user_permission_denied'] = 'You are not allowed to run booking diagnostics for other users.';
$string['agent_booking_diagnose_reason_banned_username'] = 'Your username is on the blocked username list for this booking instance.';
$string['agent_booking_diagnose_reason_banned_username_concrete'] = 'Concrete setting: booking.banusernames contains this username. Admin action: Remove the username from the "Banned usernames" field in the booking instance settings.';
$string['agent_booking_diagnose_reason_banned_username_other'] = 'The selected user\'s username is on the blocked username list for this booking instance.';
$string['agent_booking_diagnose_reason_cannot_book_already_booked'] = 'You are already booked, so another normal booking is not available.';
$string['agent_booking_diagnose_reason_cannot_book_already_booked_other'] = 'The selected user is already booked, so another normal booking is not available.';
$string['agent_booking_diagnose_reason_cannot_book_fully_booked'] = 'The option is currently fully booked.';
$string['agent_booking_diagnose_reason_cannot_book_no_waitinglist'] = 'This option does not offer a waiting list.';
$string['agent_booking_diagnose_reason_cannot_book_waitinglist_available'] = 'The main places are full, but there is still room on the waiting list.';
$string['agent_booking_diagnose_reason_cannot_book_waitinglist_full'] = 'The waiting list is also full.';
$string['agent_booking_diagnose_reason_instance_disablebooking'] = 'Booking is currently disabled for this entire booking instance.';
$string['agent_booking_diagnose_reason_instance_disablebooking_concrete'] = 'Concrete setting: booking.json.disablebooking = 1. Admin action: In the booking instance settings, uncheck "Disable booking for this instance".';
$string['agent_booking_diagnose_reason_maxperuser_exceeded'] = 'The maximum number of bookings per user has been reached ({$a} bookings allowed).';
$string['agent_booking_diagnose_reason_maxperuser_exceeded_concrete'] = 'Concrete setting: booking.maxperuser = {$a->max}. Current active bookings for this user in this instance: {$a->current}. Admin action: Cancel one of the existing bookings or increase maxperuser in the booking instance settings.';
$string['agent_booking_diagnose_reason_maxperuser_exceeded_other'] = 'The selected user has reached the maximum number of bookings per user ({$a} bookings allowed).';
$string['agent_booking_diagnose_reason_missing_email_booked'] = 'You are booked for this option, so the missing email is not explained by a missing booking record.';
$string['agent_booking_diagnose_reason_missing_email_booked_other'] = 'The selected user is booked for this option, so the missing email is not explained by a missing booking record.';
$string['agent_booking_diagnose_reason_missing_email_limitations'] = 'This self-service check cannot prove whether an email was actually sent or delivered.';
$string['agent_booking_diagnose_reason_missing_email_manager_check'] = 'If needed, a manager can inspect booking mail templates, rules, and the scheduled mail queue.';
$string['agent_booking_diagnose_reason_missing_email_not_booked'] = 'You are not currently booked for this option.';
$string['agent_booking_diagnose_reason_missing_email_not_booked_other'] = 'The selected user is not currently booked for this option.';
$string['agent_booking_diagnose_reason_missing_email_waitinglist'] = 'You are on the waiting list, which may trigger different notifications than a confirmed booking.';
$string['agent_booking_diagnose_reason_missing_email_waitinglist_other'] = 'The selected user is on the waiting list, which may trigger different notifications than a confirmed booking.';
$string['agent_booking_diagnose_reason_none'] = 'No specific blocking reason could be derived from the current booking state.';
$string['agent_booking_diagnose_reason_not_enrolled'] = 'You are not enrolled in the course that contains this booking activity. This is important context, but not always a blocker by itself.';
$string['agent_booking_diagnose_reason_not_enrolled_concrete'] = 'Concrete state: User (id={$a}) is not enrolled in the course. Admin action: Verify the option conditions and capability setup before concluding this is the blocking reason.';
$string['agent_booking_diagnose_reason_not_enrolled_other'] = 'The selected user is not enrolled in the course that contains this booking activity. This is important context, but not always a blocker by itself.';
$string['agent_booking_diagnose_reason_not_enrolled_supplementary'] = 'Supplementary note: Not being enrolled in the course does not necessarily mean booking is impossible.';
$string['agent_booking_diagnose_reason_option_hidden_from_list'] = 'This booking option is hidden from the booking list (invisible = 2), but is still accessible via a direct link.';
$string['agent_booking_diagnose_reason_option_hidden_from_list_concrete'] = 'Concrete setting: booking_options.invisible = 2. The option can still be booked via direct link — this does not block booking itself.';
$string['agent_booking_diagnose_reason_option_invisible'] = 'This booking option is set to invisible and is not visible to regular users.';
$string['agent_booking_diagnose_reason_option_invisible_concrete'] = 'Concrete setting: booking_options.invisible = 1. Admin action: Change the option visibility to "visible" in the booking option settings.';
$string['agent_booking_diagnose_reason_option_invisible_other'] = 'The selected booking option is set to invisible and is not visible to regular users.';
$string['agent_booking_diagnose_reason_rules_mail_expired'] = 'You booked after the rule(s) that send the booking confirmation had stopped applying on {$a->date}, so no confirmation was sent: {$a->names}.';
$string['agent_booking_diagnose_reason_rules_mail_expired_concrete'] = 'Concrete setting: in the rule settings, "{$a->setting}" is set to {$a->days} day(s), counted from the end of the booking option ({$a->end}). Admin action: increase the value, or leave the field empty so that the rule keeps applying. A mail that was skipped is not sent later automatically.';
$string['agent_booking_diagnose_reason_rules_mail_expired_now'] = 'The rule(s) that send the booking confirmation stopped applying on {$a->date}, so a booking made now is not confirmed: {$a->names}.';
$string['agent_booking_diagnose_reason_rules_mail_expired_other'] = 'The selected user booked after the rule(s) that send the booking confirmation had stopped applying on {$a->date}, so no confirmation was sent: {$a->names}.';
$string['agent_booking_diagnose_reason_rules_mail_skipped'] = 'The rule setting of this option switched off the rule(s) that would have sent you the mail: {$a}.';
$string['agent_booking_diagnose_reason_rules_mail_skipped_concrete'] = 'Concrete setting: in the option settings, section "Rules", "{$a->setting}" is set to "{$a->mode}". Admin action: add the listed rule(s) to the selection there, or change the setting so that the rules apply again.';
$string['agent_booking_diagnose_reason_rules_mail_skipped_other'] = 'The rule setting of this option switched off the rule(s) that would have sent the selected user the mail: {$a}.';
$string['agent_booking_diagnose_reason_rules_othermail_expired'] = '{$a} other mail rule(s) of this option no longer apply because their time window after the end of the option has closed, but none of them would have sent a booking confirmation.';
$string['agent_booking_diagnose_reason_rules_othermail_skipped'] = 'The rule setting of this option also switched off {$a} other mail rule(s), but none of them reacts to a booking, so none of them would have sent a booking confirmation.';
$string['agent_booking_diagnose_reason_status_booked'] = 'You already have a confirmed booking for this option.';
$string['agent_booking_diagnose_reason_status_booked_other'] = 'The selected user already has a confirmed booking for this option.';
$string['agent_booking_diagnose_reason_status_notbooked'] = 'There is no booking record for you on this option right now.';
$string['agent_booking_diagnose_reason_status_notbooked_other'] = 'There is no booking record for the selected user on this option right now.';
$string['agent_booking_diagnose_reason_status_notifylist'] = 'You are on the notify-me list, but not booked for this option.';
$string['agent_booking_diagnose_reason_status_notifylist_other'] = 'The selected user is on the notify-me list, but not booked for this option.';
$string['agent_booking_diagnose_reason_status_reserved'] = 'You currently have only a reservation, not a confirmed booking.';
$string['agent_booking_diagnose_reason_status_reserved_other'] = 'The selected user currently has only a reservation, not a confirmed booking.';
$string['agent_booking_diagnose_reason_status_waitinglist'] = 'You are currently on the waiting list for this option.';
$string['agent_booking_diagnose_reason_status_waitinglist_other'] = 'The selected user is currently on the waiting list for this option.';
$string['agent_booking_diagnose_required_question'] = 'Field "question" is required for diagnose_booking_issue.';
$string['agent_booking_diagnose_rules_more'] = 'and {$a} more';
$string['agent_booking_diagnose_user_enrolled_courses'] = 'Moodle courses ({$a->count}): {$a->list}.';
$string['agent_booking_diagnose_user_notfound'] = 'I could not identify the person you mean. Please give their exact name, e-mail or user id.';
$string['agent_booking_diagnose_user_optionquery_unresolved'] = 'I could not match "{$a}" to exactly one booking option, so this is the overview of all bookings instead. Give the exact option title or the option id to focus the diagnosis.';
$string['agent_booking_diagnose_user_report_option'] = 'Booking diagnosis for "{$a->option}": current status is "{$a->status}".';
$string['agent_booking_diagnose_user_report_overview'] = 'Booking overview: {$a->booked} active booking(s), {$a->completed} completed.';
$string['agent_booking_diagnose_user_required'] = 'Whose booking should I check? Please provide a name, e-mail or user id.';
$string['agent_booking_diagnosed_user_label'] = 'Diagnosed user';
$string['agent_booking_enrolledincoursequery_required'] = 'Please provide enrolledincoursequery to identify course(s).';
$string['agent_booking_hascompetencyquery_required'] = 'Please provide hascompetencyquery.';
$string['agent_booking_invalid_course_module'] = 'Invalid course module.';
$string['agent_booking_list_option_properties_found'] = '{$a} booking option property/properties found.';
$string['agent_booking_location_entity_ambiguous'] = 'Several locations of this site match "{$a}".';
$string['agent_booking_location_entity_not_found'] = 'The location "{$a}" is none of the locations (entities) of this site.';
$string['agent_booking_location_entity_question'] = 'Which of the existing locations should be used for "{$a}"?';
$string['agent_booking_missing_target_activity'] = 'This action needs a target booking activity. Please tell me which booking activity (and course) it applies to.';
$string['agent_booking_no_instance_facts'] = '(cmid: {$a->cmid}, options: {$a->options})';
$string['agent_booking_no_instance_in_course_choose'] = 'The course "{$a}" has several booking activities. Which one do you mean?';
$string['agent_booking_no_instance_in_scope'] = 'There is no booking activity in the current context (for example the dashboard). Please tell me which course or booking activity you mean.';
$string['agent_booking_no_instance_in_scope_courses'] = 'There is no booking activity in the current context — but you can book here:';
$string['agent_booking_no_instance_more'] = '…and {$a} more booking activities.';
$string['agent_booking_no_instance_totals'] = 'In total you can see {$a->options} booking options in {$a->instances} booking activities.';
$string['agent_booking_no_matching_options_to_update'] = 'No matching booking options found to update.';
$string['agent_booking_no_valid_course_enrolled'] = 'No valid course found for enrolledincoursequery.';
$string['agent_booking_option_choose_from_candidates'] = 'The options of this booking activity are listed (name matches first, then visible ones): choose the option that fits by its id; only when none fits, ask the user.';
$string['agent_booking_option_miss_choose_listed'] = 'No booking option in this activity matches that name. Which of the listed options do you mean?';
$string['agent_booking_option_query_notfound_anywhere'] = 'No booking option matched "{$a}" in any booking activity. Please give a different option title - or tell me which booking activity to look in.';
$string['agent_booking_option_resolve_settings_failed'] = 'Could not resolve booking option settings for optionid {$a}.';
$string['agent_booking_option_several_choose_listed'] = 'Several booking options of this activity match that name. Which of the listed options do you mean?';
$string['agent_booking_option_target_ambiguous'] = 'The option "{$a}" exists in several booking activities. Please tell me which activity it should apply to (or use the option id). Candidates:';
$string['agent_booking_optionfield_capability_required'] = 'You need the permission to manage booking option fields for this.';
$string['agent_booking_optionfield_created'] = 'The booking option field "{$a}" was created.';
$string['agent_booking_optionfield_list_found'] = '{$a} booking option field(s) found.';
$string['agent_booking_optionfield_list_one'] = 'Configuration of the booking option field "{$a}".';
$string['agent_booking_optionfield_name_required'] = 'The field needs a display name.';
$string['agent_booking_optionfield_not_found'] = 'There is no booking option field "{$a}".';
$string['agent_booking_optionfield_not_found_question'] = 'I cannot find a booking option field "{$a}". Which existing field do you mean, or should I create it as a new one?';
$string['agent_booking_optionfield_select_options_required'] = 'The field "{$a}" is a selection list, so it needs the values that can be selected. Which values should be available?';
$string['agent_booking_optionfield_shortname_invalid'] = 'The shortname may only contain lowercase letters, digits and underscores.';
$string['agent_booking_optionfield_shortname_required'] = 'The field needs a shortname.';
$string['agent_booking_optionfield_shortname_reserved'] = '"{$a}" is already the name of a booking option property, so a field with this shortname would hide it. Which other shortname should the field get?';
$string['agent_booking_optionfield_shortname_taken'] = 'A booking option field with the shortname "{$a}" already exists. Should it be changed instead, or which other shortname should the new field get?';
$string['agent_booking_optionfield_target_required'] = 'Please say which booking option field should be changed.';
$string['agent_booking_optionfield_type_required'] = 'The field needs a type.';
$string['agent_booking_optionfield_type_unknown'] = 'The field type "{$a->type}" is not installed on this site. Available are: {$a->installed}. Which of them should be used?';
$string['agent_booking_optionfield_updated'] = 'The booking option field "{$a}" was changed.';
$string['agent_booking_optionfield_value_invalid'] = 'The field "{$a->field}" cannot take the value "{$a->value}". Possible values: {$a->allowed}.';
$string['agent_booking_optionfield_value_question'] = 'Which value should the field "{$a->field}" get: {$a->allowed}?';
$string['agent_booking_previouslybookedquery_resolve_failed'] = 'Could not resolve previouslybookedquery.';
$string['agent_booking_price_negative'] = 'Price for category "{$a}" must be non-negative.';
$string['agent_booking_price_not_numeric'] = 'Price for category "{$a}" must be numeric.';
$string['agent_booking_pricecat_created'] = 'Price category "{$a}" was created.';
$string['agent_booking_pricecat_defaultvalue_nonnegative'] = 'The default value must not be negative.';
$string['agent_booking_pricecat_defaultvalue_numeric'] = 'The default value must be a number.';
$string['agent_booking_pricecat_duplicate_user_question'] = 'A price category with this identifier already exists. Do you want to create another one with the same identifier?';
$string['agent_booking_pricecat_identifier_invalid'] = 'The identifier may only contain letters, numbers, hyphens, or underscores.';
$string['agent_booking_pricecat_identifier_required'] = 'Please provide a unique identifier for the price category.';
$string['agent_booking_prices_empty'] = 'Field "prices" must contain at least one category => value pair.';
$string['agent_booking_prices_not_object'] = 'Field "prices" must be an object map like {"default": 10, "student": 20}.';
$string['agent_booking_resolve_user_ambiguous'] = 'Multiple users matched: {$a}. Please provide a more specific user query (for example with e-mail or user id).';
$string['agent_booking_resolve_user_ambiguous_choose'] = 'Several people match. Which one is meant?';
$string['agent_booking_resolve_user_no_match'] = 'No user matched user query "{$a}".';
$string['agent_booking_resolve_user_query_required'] = 'Please provide a user query to identify the user.';
$string['agent_booking_resolve_user_reference_unresolved'] = 'The user reference could not be carried over from the conversation. Please name the person again by name or e-mail address.';
$string['agent_booking_rules_change_required'] = 'What should change on the rule "{$a}"?';
$string['agent_booking_rules_choose_from_candidates'] = 'The rules that exist are listed (current context first, site-wide rules included): choose the rule meant by its id, or ask the user which one is meant.';
$string['agent_booking_rules_choose_template'] = 'The templates that exist are listed with what each rule does (rule type, trigger event, recipients, date field, default days), name matches first: choose the template meant by its id, or ask the user which one is meant. A number of days the user asks for replaces the default days.';
$string['agent_booking_rules_created_rule_load_failed'] = 'Rule was created but could not be loaded.';
$string['agent_booking_rules_current_mail_text'] = 'It currently sends the subject "{$a->subject}" with this text: {$a->body}';
$string['agent_booking_rules_days_not_applicable'] = 'The selected template has no "days before a date" model, so the number of days cannot be applied. Choose a reminder template or leave the days out.';
$string['agent_booking_rules_mail_text_not_applicable'] = 'The rule "{$a}" sends no mail, so it has no mail subject or text to change.';
$string['agent_booking_rules_multiple_rules_match'] = 'Multiple rules match. Please provide a ruleid.';
$string['agent_booking_rules_multiple_templates_match'] = 'Multiple templates match. Please be more specific or provide a templateid.';
$string['agent_booking_rules_no_matching_rule'] = 'No matching rule found.';
$string['agent_booking_rules_no_rule_named'] = 'No rule was named.';
$string['agent_booking_rules_no_rules_in_context'] = 'No booking rules found in the current context. Name the booking activity I should look in - or give the exact rule id.';
$string['agent_booking_rules_no_template_named'] = 'No template was named.';
$string['agent_booking_rules_no_templates_available'] = 'No rule templates available.';
$string['agent_booking_rules_only_current_context_editable'] = 'Only rules of the current booking context may be edited.';
$string['agent_booking_rules_only_predefined_templates_allowed'] = 'Only predefined templates (negative IDs) are allowed.';
$string['agent_booking_rules_only_predefined_templates_supported'] = 'Only predefined templates (negative IDs) are supported.';
$string['agent_booking_rules_provide_ruleid_or_query'] = 'Please provide ruleid or rulequery.';
$string['agent_booking_rules_provide_templateid_or_query'] = 'Please provide a template ID or a template search term.';
$string['agent_booking_rules_rule_data_prepare_failed'] = 'Rule data could not be prepared.';
$string['agent_booking_rules_rule_not_found'] = 'Rule was not found.';
$string['agent_booking_rules_ruleid_not_found_in_context'] = 'Rule ID was not found in the current context.';
$string['agent_booking_rules_saved_rule_not_determined'] = 'Rule was saved but could not be uniquely determined.';
$string['agent_booking_rules_template_data_prepare_failed'] = 'Template data could not be prepared.';
$string['agent_booking_rules_template_load_failed'] = 'Template could not be loaded.';
$string['agent_booking_rules_templateid_not_found'] = 'Template ID was not found.';
$string['agent_booking_rules_updated_rule_load_failed'] = 'Rule was updated but could not be loaded.';
$string['agent_booking_search_options_query_must_be_string'] = 'The search query must be a text value.';
$string['agent_booking_teacher_no_email'] = 'Resolved teacher has no e-mail address. Please provide teacheremail directly.';
$string['agent_booking_unknown_price_categories'] = 'Unknown price category/categories: {$a->unknown}. Existing categories are: {$a->existing}.';
$string['agent_booking_unknown_task'] = 'Unknown task "{$a}".';
$string['agent_booking_update_option_invalid_optionid'] = 'The provided option id {$a} does not belong to this booking instance.';
$string['agent_booking_update_option_invalid_optionid_question'] = 'The option id {$a} is not valid. Please provide a different option id or an option title.';
$string['agent_booking_update_option_missing_preview_context'] = 'The previous preview context is no longer available.';
$string['agent_booking_update_option_missing_preview_question'] = 'Please specify again which booking option should be updated (option title or option id).';
$string['agent_booking_update_option_missing_target'] = 'Please specify which booking option should be updated.';
$string['agent_booking_update_option_no_sessions_to_shift'] = 'This option has no dates yet, so there is nothing to move. Which date should it get?';
$string['agent_booking_update_option_resolution_ambiguous_question'] = 'Several booking options match. Which one should I update? Please provide the exact title or option id.';
$string['agent_booking_update_option_resolution_failed_question'] = 'I could not resolve that booking option. Please provide a more specific option title or an option id.';
$string['agent_booking_update_option_which_option_question'] = 'Which booking option should I update? Please provide option title or option id.';
$string['agent_booking_update_permission_check_failed'] = 'Could not validate update permissions for this booking context.';
$string['agent_booking_update_permission_denied_generic'] = 'You cannot update one or more requested fields.';
$string['agent_booking_update_permission_denied_groups'] = 'You are not allowed to update these field groups in this booking context: {$a}.';
$string['agent_booking_user_booked_completion_failed'] = 'User {$a->userid} booked, but completion toggle failed: {$a->error}.';
$string['agent_booking_user_booked_completion_notonlist'] = 'User {$a} is booked but not on the option\'s user list, so the completion could not be set.';
$string['agent_booking_user_booking_booked_users'] = 'Booked users: {$a}.';
$string['agent_booking_user_booking_failed'] = 'User booking failed: {$a}.';
$string['agent_booking_user_cannot_book_blocked'] = 'User {$a->userid} cannot be booked due to blocking conditions: {$a->conditions} {$a->followup}';
$string['agent_booking_user_cannot_book_error'] = 'User {$a->userid} could not be booked: {$a->message}.';
$string['agent_booking_user_cannot_book_error_rollback'] = 'User {$a->userid} could not be booked: {$a->message}. Blocking conditions: {$a->conditions} {$a->followup}';
$string['agent_booking_user_cannot_book_hard_block'] = 'User {$a->userid} cannot be booked (hard block): {$a->descriptions}.';
$string['agent_booking_user_id_no_email'] = 'User id "{$a}" could not be resolved to a valid user with e-mail.';
$string['agent_booking_user_no_email'] = 'User matched "{$a}" but has no e-mail address.';
$string['agent_booking_verify_field_address_failed'] = 'Field "address" could not be confirmed after save. Requested "{$a->requested}", stored "{$a->actual}".';
$string['agent_booking_verify_field_description_failed'] = 'Field "description" could not be confirmed after save. Requested text was not found in stored description.';
$string['agent_booking_verify_field_headerimage_failed'] = 'The header image could not be confirmed after save. An image was requested, but the option has no stored header image. Try again, or ask the user to re-upload the image.';
$string['agent_booking_verify_field_location_failed'] = 'Field "location" could not be confirmed after save. Requested "{$a->requested}", stored "{$a->actual}". If local_entities is active, this usually means no matching entity exists yet. If you want, create the entity first and run booking.update_option again with the same location.';
$string['agent_booking_verify_field_maxanswers_failed'] = 'Field "maxanswers" could not be confirmed after save. Requested "{$a->requested}", stored "{$a->actual}".';
$string['agent_booking_verify_field_maxoverbooking_failed'] = 'Field "maxoverbooking" could not be confirmed after save. Requested "{$a->requested}", stored "{$a->actual}".';
$string['agent_booking_verify_field_optionfield_failed'] = 'The field "{$a->field}" holds "{$a->actual}" instead of "{$a->requested}".';
$string['agent_booking_verify_field_text_failed'] = 'Field "text" could not be confirmed after save. Requested "{$a->requested}", stored "{$a->actual}".';
$string['agent_booking_verify_field_ticketdesign_failed'] = 'Field "ticketdesign" could not be confirmed after save. Requested "{$a->requested}", stored "{$a->actual}".';
$string['agent_booking_waitinglist_nothing_blocking'] = 'Nothing is blocking the waiting list: the option has a waiting list, no global switch is off and no per-option gate applies. The seat and waiting list numbers show whether a reduction has taken effect.';
$string['agent_booking_waitinglist_reason_aftercoursestart'] = 'The site setting "Turn off automatic moving up from waiting list after a booking option has started" is on and this option has already started, so nobody is moved up anymore.';
$string['agent_booking_waitinglist_reason_keepusersbooked'] = 'The site setting "Keep users booked on limit reduction" (keepusersbookedonreducingmaxanswers) is on - so reducing the number of seats keeps everybody booked and the option simply stays overbooked. Note: this setting is ON by default.';
$string['agent_booking_waitinglist_reason_missingdeleteresponses'] = 'You are saving without the capability mod/booking:deleteresponses, which is required for a limit reduction to demote or remove anybody. Without it the reduction silently changes nothing.';
$string['agent_booking_waitinglist_reason_nowaitinglist'] = 'This option has no waiting list (limit answers is off or the maximum number of participants is 0), so there is nobody to move.';
$string['agent_booking_waitinglist_reason_optionstarted'] = 'The option has already started and the booking instance does not allow booking after the course start ("Allow booking after start"). This stops the whole waiting list sync, including any demotion when you reduce the seats.';
$string['agent_booking_waitinglist_reason_paidoption'] = 'This is a paid option. Users who bought a seat are never moved automatically - they are neither promoted onto a paid option nor demoted or removed when you reduce the seats.';
$string['agent_booking_waitinglist_reason_turnoffglobal'] = 'The site setting "Turn off waiting list globally" (turnoffwaitinglist) is on, so the waiting list does not sync at all.';
$string['agent_booking_waitinglist_reason_turnoffglobalconfirmedonly'] = 'The site setting "Turn off waiting list globally" (turnoffwaitinglist) is on. As this option books only after confirmation, users whose booking was already confirmed still move up as soon as a place is available. Nobody else moves up, and nobody is demoted or removed.';
$string['agent_booking_waitinglist_reason_waitforconfirmation'] = 'This option uses demand confirmation (waitforconfirmation), so it is never reduced automatically and users need manual confirmation before they move up.';
$string['agent_ticket_feature_disabled'] = 'Entry tickets are not enabled on this site. An administrator has to switch on "Enable entry tickets" in the Booking site settings first.';
$string['agent_ticket_no_design'] = 'The ticket settings need a ticket design. Please provide ticketdesign with the name of the certificate template to use as the entry ticket.';
$string['agent_validation_bookingclosingtime_invalid'] = 'Field "bookingclosingtime" must be a valid ISO 8601 date-time string or Unix timestamp.';
$string['agent_validation_bookingopeningtime_invalid'] = 'Field "bookingopeningtime" must be a valid ISO 8601 date-time string or Unix timestamp.';
$string['agent_validation_bookusersquery_exclusive'] = 'When using "bookusersquery" in booking.update_option, no option updates are allowed in the same command. Remove these fields: {$a}.';
$string['agent_validation_bookuserstimebooked_invalid'] = 'Field "bookuserstimebooked" must be a valid ISO 8601 date-time string or Unix timestamp.';
$string['agent_validation_courseendtime_before_starttime'] = '"courseendtime" must be later than "coursestarttime".';
$string['agent_validation_courseendtime_invalid'] = 'Field "courseendtime" must be a valid ISO 8601 date-time string or Unix timestamp.';
$string['agent_validation_coursestarttime_invalid'] = 'Field "coursestarttime" must be a valid ISO 8601 date-time string or Unix timestamp.';
$string['agent_validation_customformelements_not_array'] = 'Field "customformelements" must be an array.';
$string['agent_validation_customformenabled_disabled'] = 'Cannot provide custom form content when customformenabled is false.';
$string['agent_validation_date_end_in_past'] = 'The provided end time appears to be in the past. Please confirm the intended date/time.';
$string['agent_validation_date_range_label'] = 'Date range #{$a}: ';
$string['agent_validation_date_start_in_past'] = 'The provided start time appears to be in the past. Please confirm the intended date/time.';
$string['agent_validation_duration_invalid'] = 'Field "duration" must be a positive integer (seconds).';
$string['agent_validation_enrolledincohortenabled_disabled'] = 'Cannot provide enrolledincohortquery when enrolledincohortenabled is false.';
$string['agent_validation_enrolledincohortoperator_invalid'] = 'Field "enrolledincohortoperator" must be either "OR" or "AND".';
$string['agent_validation_enrolledincourseenabled_disabled'] = 'Cannot provide enrolledincoursequery when enrolledincourseenabled is false.';
$string['agent_validation_enrolledincourseoperator_invalid'] = 'Field "enrolledincourseoperator" must be either "OR" or "AND".';
$string['agent_validation_hascompetencyenabled_disabled'] = 'Cannot provide hascompetencyquery when hascompetencyenabled is false.';
$string['agent_validation_hascompetencyoperator_invalid'] = 'Field "hascompetencyoperator" must be either "OR" or "AND".';
$string['agent_validation_nooverlappingmode_invalid'] = 'Field "nooverlappingmode" must be "block" or "warn".';
$string['agent_validation_optiondates_invalid'] = 'Field "optiondates" must contain at least one valid date range.';
$string['agent_validation_optiondatesmode_invalid'] = 'Field "optiondatesmode" must be either "append" or "replace".';
$string['agent_validation_overrideoperator_invalid'] = 'Field "{$a}" must be "OR" or "AND".';
$string['agent_validation_previouslybookedenabled_disabled'] = 'Cannot provide previouslybookedquery when previouslybookedenabled is false.';
$string['agent_validation_selectusersenabled_disabled'] = 'Cannot provide selectusersquery when selectusersenabled is false.';
$string['agent_validation_userprofile_custom_incomplete'] = 'For custom profile condition, provide userprofilecustomfield and userprofilecustomoperator.';
$string['agent_validation_userprofile_standard_incomplete'] = 'For standard profile condition, provide userprofilestandardfield and userprofilestandardoperator.';
$string['agent_validation_userprofilecustomoperator2_required'] = 'Field "userprofilecustomoperator2" is required when "userprofilecustomfield2" is provided.';
$string['ai_property_bookuserscompleted'] = 'Book users: mark as completed';
$string['ai_property_bookuserstimebooked'] = 'Book users: booking time';
$string['ai_property_bookusersupdateexisting'] = 'Book users: update existing bookings';
$string['ai_property_customform'] = 'Custom form condition';
$string['ai_property_customformdeleteinfoscheckboxadmin'] = 'Custom form: admin delete-info checkbox';
$string['ai_property_customformelements'] = 'Custom form elements';
$string['ai_property_customformjson'] = 'Custom form configuration';
$string['ai_property_optionid'] = 'Target booking option ID';
$string['ai_property_optionquery'] = 'Target booking option';
$string['ai_property_optionwhen'] = 'Target booking option time hint';
$string['ai_property_selectusers'] = 'Selected users condition';
$string['ai_property_selflearningcourse'] = 'Self-learning course';
$string['ai_property_suffix_capabilitynotneeded'] = 'Capability not required';
$string['ai_property_suffix_connectsecondfield'] = 'Connect second field';
$string['ai_property_suffix_deleteinfoscheckboxadmin'] = 'Admin delete-info checkbox';
$string['ai_property_suffix_elements'] = 'Elements';
$string['ai_property_suffix_enabled'] = 'Enabled';
$string['ai_property_suffix_field'] = 'Field';
$string['ai_property_suffix_field2'] = 'Second field';
$string['ai_property_suffix_json'] = 'Configuration';
$string['ai_property_suffix_mode'] = 'Mode';
$string['ai_property_suffix_operator'] = 'Operator';
$string['ai_property_suffix_operator2'] = 'Second operator';
$string['ai_property_suffix_override'] = 'Override';
$string['ai_property_suffix_overrideconditionids'] = 'Override condition IDs';
$string['ai_property_suffix_overrideoperator'] = 'Override operator';
$string['ai_property_suffix_query'] = 'Query';
$string['ai_property_suffix_requirecompletion'] = 'Require completion';
$string['ai_property_suffix_sqlfilter'] = 'SQL filter';
$string['ai_property_suffix_value'] = 'Value';
$string['ai_property_suffix_value2'] = 'Second value';
$string['ai_property_teacheremail'] = 'Teacher e-mail';
$string['ai_property_teacherquery'] = 'Teacher';
$string['ai_property_userprofilecustom'] = 'Custom profile condition';
$string['ai_property_userprofilestandard'] = 'Standard profile condition';
$string['alertrecalculate'] = '<b>Caution!</b> All prices will be recalculated and all old prices will be overwritten.';
$string['allbookingoptions'] = 'Download users for all booking options';
$string['allchangessaved'] = 'All changes have been saved.';
$string['allcohortsmustbefound'] = 'User has to be member of all cohorts';
$string['allcomments'] = 'Everybody can comment';
$string['allcompetenciesmustbefound'] = 'User must have all of these competencies';
$string['allcoursesmustbefound'] = 'User has to be subscribed to all courses';
$string['allmailssend'] = 'All e-mails to the users have been sent!';
$string['allmoodleusers'] = 'All users of this site';
$string['alloptionsinreport'] = 'One report for a booking activity <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['alloptionsinreportdesc'] = 'The report of one booking option will include all the bookings of all booking options within this instance.';
$string['alloptionsmustbebooked'] = 'All selected booking options must be booked';
$string['allowbookingafterstart'] = 'Allow booking after course start';
$string['allowbookingafterstart_help'] = 'Does not apply to slot booking options.';
$string['allowoverbooking'] = 'Allow overbooking';
$string['allowoverbookingheader'] = 'Overbooking of booking options <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['allowoverbookingheader_desc'] = 'Allow administrators and entitled users to overbook booking options.
  (Be careful: This can lead to unexpected behavior. Only activate this if you really need it.)';
$string['allowtobookagainafter'] = 'Allow to book again after:';
$string['allowupdate'] = 'Allow booking to be updated';
$string['allowupdatedays'] = 'Days before reference date';
$string['allratings'] = 'Everybody can rate';
$string['allteachers'] = 'All teachers';
$string['allteacherspagebookinginstances'] = 'On "All teachers" page, show only teachers who are teaching in one of these selected Booking instances (Choose "No selection" to show ALL teachers).';
$string['allusercertificates'] = 'Certificates of a user';
$string['allusersbooked'] = 'All {$a} selected users have successfully been assigned to this booking option.';
$string['alreadybooked'] = 'Already booked';
$string['alreadyonlist'] = 'You will be notified';
$string['alreadypassed'] = 'Already passed';
$string['always'] = 'Always';
$string['alwaysbookanyone'] = 'Always book anyone';
$string['alwaysbookanyone_desc'] = 'This will just set the automatic toggle on the page to book other users to the setting that you can always book users that are not subscribed to the specific course. It does not change permissions, so only if the users actually have the right, they will be able to book anyone.';
$string['alwaysbookanyonealert'] = 'You have configured Booking so that it\'s always possible to book any user of any course with the setting <a href="{$a}" target="_blank">booking | alwaysbookanyone</a>.';
$string['alwaysshowlinkondetailspage'] = 'Always show link on details page';
$string['alwaysshowlinkondetailspage_desc'] = 'Details page can be reached via the link on the title or the header image. But this will add an additional button.';
$string['and'] = 'and';
$string['andotherfield'] = "AND additional field";
$string['annotation'] = 'Internal annotation';
$string['answer'] = "Answer";
$string['answered'] = 'Answered';
$string['answerscount'] = "Count";
$string['appearancesettings'] = 'Appearance <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['appearancesettings_desc'] = 'Configure the appearance of the booking plugin.';
$string['appendnotes'] = 'Append to existing notes';
$string['appendnotes_help'] = 'If checked, the text is added on a new line below the existing note of each selected row. If unchecked, the existing notes of all selected rows are replaced with the text.';
$string['apply'] = 'Apply';
$string['applybookingrules'] = 'Apply booking rules';
$string['applytosubbookings'] = 'Apply price factor also to subbookings';
$string['applytosubbookings_help'] = 'If checked, the price factor also changes the prices of the subbookings (e.g. additional items or additional persons) of the booking options in this campaign. If not checked, only the price of the booking option itself is changed.';
$string['applyunitfactor'] = 'Apply unit factor';
$string['applyunitfactor_desc'] = 'If this setting is active, the educational unit length (e.g. 45 min) set above will be used
 to calculate the number of educational units. This number will be used as factor for the price formula.
 Example: A booking option has a date series like "Mon, 15:00 - 16:30". So it lasts 2 educational units (45 min each).
 So a unit factor of 2 will be applied to the price formula. (Unit factor will only be applied if a price formula is present.)';
$string['applyuserwhobookedcheckbox'] = 'Yes, I am booking the training also for myself (and consume one of the specified places).';
$string['approvalbytrainer'] = "Approval by the teacher";
$string['approvalsettings'] = "Approval workflows";
$string['approvalsettings_desc'] = "Booking supports various confirmation processes when users need to have to have their bookings confirmed. In the standard process, trainers can confirm the requests from the waiting list. Other processes can be added via Bookingextension subplugins.";
$string['approvalworkflows'] = 'Approval workflows';
$string['approvalworkflows_desc'] = 'Select one or more approval workflows. Depending on the selection, specific behaviors can be configured in the booking options.';
$string['areyousure:book'] = 'Click again to confirm booking';
$string['areyousure:bookconfirmation'] = 'Click again to confirm booking on waitinglist';
$string['areyousure:cancel'] = 'Click again to confirm cancellation';
$string['asglobaltemplate'] = 'Use as global template';
$string['askforconfirmationheader'] = '<i class="fa fa-fw fa-lock" aria-hidden="true"></i>&nbsp;Demand confirmation';
$string['assesstimefinish'] = 'End of the assessment period';
$string['assesstimestart'] = 'Start of the assessment period';
$string['assigncompetency'] = 'Assign competencies';
$string['assignteachers'] = 'Assign teachers:';
$string['associatedcourse'] = 'Associated course';
$string['astemplate'] = 'Use as template in this course';
$string['attachedfiles'] = 'Attached files';
$string['attachment'] = 'Attachments';
$string['autcrheader'] = '[DEPRECATED] Automatic booking option creation';
$string['autcrwhatitis'] = 'If this option is enabled it automatically creates a new booking option and assigns
 a user as booking manager / teacher to it. Users are selected based on a custom user profile field value.';
$string['autocreateoption:connectedcourselocked'] = 'This booking option was created automatically for the course "{$a}". It can only be connected to this course or to no course, otherwise the course enrolment sync could keep users booked and enrolled for good. To use another course, duplicate the booking option.';
$string['autocreateoption:syncnow'] = 'Sync the linked course category now';
$string['autocreateoption:syncnow:button'] = 'Sync now';
$string['autocreateoption:syncnow:confirm'] = 'The course category "{$a->category}" contains {$a->courses} course(s), {$a->missing} of them without a booking option in this booking instance. A background task creates the missing booking options, named after the courses, with the next cron run.';
$string['autocreateoption:syncnow:confirmnousers'] = 'The users enrolled in the courses are not booked, because "Book the users enrolled in the course into the created booking option" is switched off in the <a href="{$a}">settings of the booking instance</a>.';
$string['autocreateoption:syncnow:confirmusers'] = 'The users enrolled in these courses are booked into the booking options, including the booking options that were created automatically before.';
$string['autocreateoption:syncnow:nocategory'] = 'No course category is linked to this booking instance. Link one in the settings of the booking instance first.';
$string['autocreateoption:syncnow:queued'] = 'The sync of the linked course category has been queued and runs with the next cron run.';
$string['autocreateoption:syncnow_desc'] = 'Creates the missing booking options for the courses that are already in the linked course category and, if switched on above, books the users enrolled in these courses. The saved settings are used, so save your changes first.';
$string['autocreateoptioncategoryid'] = 'Course category: create a booking option for every new course';
$string['autocreateoptioncategoryid:disabled'] = 'Do not create booking options automatically';
$string['autocreateoptioncategoryid:owncategory'] = 'The category of the course this booking instance is in can not be linked, as booking options of this instance may create their own courses there.';
$string['autocreateoptioncategoryid_help'] = 'Whenever a course is created directly in the selected course category, a booking option with the name of the course is created in this booking instance. Courses in subcategories are not taken into account. The option is created by a background task shortly after the course has been created. Courses that are already in the category when it is linked get their booking options with "Sync the linked course category now" (button below, also in the navigation of the booking instance).

The category of the course this booking instance is in is not offered, because booking options of this instance may create their own connected courses there, which would trigger the creation of further booking options.';
$string['autocreateoptionlinkcourse'] = 'Connect the new course to the created booking option';
$string['autocreateoptionlinkcourse_help'] = 'If selected, the created booking option is connected to the new course, so users who book the option are enrolled in the course. If not selected, the booking option is created without a connected course.';
$string['autocreateoptionsynccompletion'] = 'Complete the booking when the course is completed';
$string['autocreateoptionsynccompletion_help'] = 'When a user completes a course of the linked category, the booking of the user in the booking option of that course is marked as completed, with the completion date of the course. This applies to the booking option that was created for the course (connected to it or not) and to any other booking option of this booking instance that is connected to the course. A booking that is completed already is not changed. Users who completed the course before they were booked get their booking completed by the enrolment sync and by "Sync the linked course category now".';
$string['autocreateoptionsyncenrolments'] = 'Book the users enrolled in the course into the created booking option';
$string['autocreateoptionsyncenrolments_help'] = 'Users enrolled in a course of the linked category are booked into the booking option that was created for that course, whatever enrolment method enrolled them (manual, self enrolment, cohort sync, meta link, ...). Course editors and teachers of the booking option are not booked. The bookings ignore the limits, conditions and prices of the option and send no confirmation mail; the booking rules are executed.

As soon as a user has no enrolment left in the course, the booking is removed again, without a cancellation mail. A suspended enrolment keeps the booking. Bookings made by the users themselves are never removed. A user who cancelled the booking is only booked again after a new enrolment.

For a self-learning course (an option with a duration), the access of a synced user ends after the duration, counted from the booking: the end date is set on the enrolment the user already has. This is only possible for enrolment methods that can be edited (manual, self enrolment). Users enrolled by cohort sync, a meta link or another synchronized method keep the access that method grants.

The users are booked by a background task shortly after the enrolment. If this setting is switched on later, the users already enrolled in the courses of existing automatically created options are booked as well.';
$string['autocreateoptiontemplateid'] = 'Template for automatically created booking options';
$string['autocreateoptiontemplateid_help'] = 'The booking option template that is used for booking options created for new courses. The name of the option is always the full name of the course.';
$string['autoenrol'] = 'Automatically enrol users in connected course';
$string['autoenrol_help'] = 'If selected, users will be enrolled onto the relevant course as soon as they make the booking and unenrolled from that course as soon as the booking is cancelled.';
$string['automaticbookingoptioncompletion'] = 'Bookingoption completed when course is completed';
$string['automaticbookingoptioncompletion_desc'] = 'If enabled the bookingoption is set to completed when linked moodle course is set completed.';
$string['automaticcoursecreation'] = 'Automatic creation of Moodle courses <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['availability'] = 'Availability';
$string['availabilityconditions'] = 'Availability conditions';
$string['availabilityconditionsdashboard'] = 'Booking: Availability Conditions - Skip & Freeze Dashboard';
$string['availabilityconditionsdashboard_desc'] = 'Manage whether each availability condition is inactive, frozen, or skipped and frozen. Existing skip settings remain readable for backwards compatibility until the new dashboard is saved.';
$string['availabilityconditionsenrollinkcolumn'] = 'Skip for enrolment link';
$string['availabilityconditionsenrollinkcolumn_help'] = 'If checked, this availability condition is bypassed when a user books via an enrolment link. Regular bookings are not affected: the condition is still checked there according to its state in the "Skip/Freeze Condition" column, and its form fields are not locked.';
$string['availabilityconditionsheader'] = '<i class="fa fa-fw fa-key" aria-hidden="true"></i>&nbsp;Availability conditions';
$string['availabilityconditionslegacynotice'] = 'Legacy skip settings are still active on this site. Saving the dashboard will migrate the current selection into the new state model.';
$string['availabilityconditionssettingscolumn'] = 'Specific Settings';
$string['availabilityconditionssettingscolumn_help'] = 'Links in this column open the exact section on the main Booking plugin settings page for conditions that provide additional advanced configuration. Conditions without dedicated settings show no link.';
$string['availabilityconditionssettingslink'] = 'Edit in plugin settings';
$string['availabilityconditionsstatecolumn'] = 'Skip/Freeze Condition';
$string['availabilityconditionsstatecolumn_help'] = 'Choose how each availability condition should behave:<br><br>
<strong>Default</strong>: The condition behaves normally. It is checked during booking, and users with permission can edit it in the option form.<br><br>
<strong>Freeze only</strong>: The condition is still checked during booking, but its form fields are locked (or hidden for users without permission). This is useful when you want a fixed rule and still need full validation.<br><br>
<strong>Skip and freeze</strong>: The condition is not checked during booking and its form fields are locked (or hidden for users without permission). This can improve performance, but the skipped rule no longer protects bookings.';
$string['availabilityconditionstatedefault'] = 'Default';
$string['availabilityconditionstatefreeze'] = 'Freeze only';
$string['availabilityconditionstateskipandfreeze'] = 'Skip and freeze';
$string['availabilityinfotextsheading'] = 'Availability info texts for booking places and waiting list <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['available'] = 'Places available';
$string['availableplaces'] = 'Places available: {$a->available} of {$a->maxanswers}';
$string['availplacesfull'] = 'Full';
$string['back'] = 'Back';
$string['backtoresponses'] = '&lt;&lt; Back to responses';
$string['badge:booking10'] = '<span class="badge badge-pill rounded-pill mod-booking-badge-booking10"><i class="fa fa-rocket" aria-hidden="true"></i> Booking 10</span>';
$string['badge:exp'] = '<span class="badge bg-danger text-light"><i class="fa fa-flask" aria-hidden="true"></i> Experimental</span>';
$string['badge:pro'] = '<span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['baid'] = 'Booking answer ID';
$string['banusernames'] = 'Ban usernames';
$string['banusernames_help'] = 'To limit which usernames can`t apply just write in this field, and separate with coma. To ban usernames, that end with gmail.com and yahoo.com just write: gmail.com, yahoo.com';
$string['banusernameswarning'] = "Your username is banned so you can't book.";
$string['before'] = 'Before';
$string['beforebookedtext'] = 'Before booked';
$string['beforebookedtext_help'] = 'Message shown before option being booked';
$string['beforecompletedtext'] = 'After booked';
$string['beforecompletedtext_help'] = 'Message shown after option become booked';
$string['bigbluebuttonmeeting'] = 'BigBlueButton meeting';
$string['biggerthan'] = 'is bigger than (number)';
$string['billboardtext'] = 'Text to be displayed instead of blocking alert text';
$string['blockabove'] = 'Block above';
$string['blockalways'] = 'Block regardless of places';
$string['blockbelow'] = 'Block below';
$string['blockinglabel'] = 'Message when blocking';
$string['blockinglabel_help'] = 'Enter the message that should be shown, when booking is blocked.
If you want to localize this message, you can use
<a href="https://docs.moodle.org/403/en/Multi-language_content_filter" target="_blank">language filters</a>.';
$string['blockoperator'] = 'Operator';
$string['blockoperator_help'] = '<b>Block above</b> ... Online booking will be blocked once the given percentage
of bookings is reached. Booking will only be possible for a cashier or admin afterwards.<br>
<b>Block below</b> ... Online booking will be blocked until the given percentage
of bookings is reached. Before that happens, booking is only possible for cashier or admin.';
$string['boactioncancelbookingdesc'] = "Used for options which can be bought multiple times";
$string['boactioncancelbookingvalue'] = "Activate immediate cancellation";
$string['boactionname'] = "Name of action";
$string['boactiononcancel'] = "Run on cancellation";
$string['boactiononcancel_desc'] = "Execute this action when a booking is cancelled instead of when it is booked.";
$string['boactions'] = 'Actions after booking <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span> <span class="badge bg-danger text-light"><i class="fa fa-flask" aria-hidden="true"></i> Experimental</span>';
$string['boactions_desc'] = "Booking actions after booking are still an EXPERIMENTAL feature. You can try them if you want.
But do not use them in a productive environment yet!";
$string['boactionselectuserprofilefield'] = "Choose profile field";
$string['boactionuserprofilefieldvalue'] = 'Value';
$string['bocondallowedtobookforuser'] = 'allowedtobookforuser: Allowed to book for the selected user';
$string['bocondallowedtobookforuserfullnotavailable'] = 'Not allowed to book this option for {$a}';
$string['bocondallowedtobookforusernotavailable'] = 'You are not allowed to book for {$a}';
$string['bocondallowedtobookininstance'] = 'Booking should be possible without special capability';
$string['bocondallowedtobookininstanceanyways'] = "Users are allowed to book without the capability '<b>mod/booking:choose</b>'.<br>
<div class='text-danger'>Note: Both this checkbox and the upper checkbox need to be checked if you want to activate this.</div>";
$string['bocondallowedtobookininstanceavailable'] = 'Book it';
$string['bocondallowedtobookininstancefullavailable'] = 'Booking is possible';
$string['bocondallowedtobookininstancefullnotavailable'] = 'No right to book on this booking instance';
$string['bocondallowedtobookininstancenotavailable'] = 'No right to book';
$string['bocondalreadybooked'] = 'alreadybooked: Is already booked by this user';
$string['bocondalreadybookedavailable'] = 'Not yet booked';
$string['bocondalreadybookedfullavailable'] = 'The user has not yet booked';
$string['bocondalreadybookedfullnotavailable'] = 'Booked';
$string['bocondalreadybookednotavailable'] = 'Booked';
$string['bocondalreadyreserved'] = 'alreadyreserved: Has already been added to cart by this user';
$string['bocondalreadyreservedavailable'] = 'Not yet added to cart';
$string['bocondalreadyreservedfullavailable'] = 'Not yet added to cart';
$string['bocondalreadyreservedfullnotavailable'] = 'Added to cart';
$string['bocondalreadyreservednotavailable'] = 'Added to cart';
$string['bocondaskforconfirmation'] = 'askforconfirmation: Manually confirm booking';
$string['bocondaskforconfirmationavailable'] = 'Book it';
$string['bocondaskforconfirmationfullavailable'] = 'Booking is possible';
$string['bocondaskforconfirmationfullnotavailable'] = 'Book it - on waitinglist';
$string['bocondaskforconfirmationnotavailable'] = 'Book it - on waitinglist';
$string['bocondbookingclosingtimefullnotavailable'] = 'Cannot be booked anymore (ended on {$a}).';
$string['bocondbookingclosingtimenotavailable'] = 'Cannot be booked anymore (ended on {$a}).';
$string['bocondbookingopeningtimefullnotavailable'] = 'Can be booked from {$a}.';
$string['bocondbookingopeningtimenotavailable'] = 'Can be booked from {$a}.';
$string['bocondbookingpolicy'] = 'Booking policy';
$string['bocondbookingtime'] = 'Only bookable within a certain time';
$string['bocondbookingtimeavailable'] = 'Within normal booking times.';
$string['bocondbookingtimenotavailable'] = 'Not within normal booking times.';
$string['bocondbookitbutton'] = 'bookitbutton: Show the normal booking button.';
$string['bocondbookondetail'] = 'bookondetail: Book on detail page only';
$string['bocondbookwithcredits'] = 'bookwithcredits: Book with credits';
$string['bocondbookwithsubscription'] = 'bookwithsubscription: Book with subscription';
$string['bocondcampaignblockbooking'] = 'campaignblockbooking: Campaign blocks booking';
$string['bocondcancelmyself'] = 'cancelmyself: Cancel my booking';
$string['bocondcancelmyselfbookedbybuyer'] = 'This booking was made for you. Only the person who booked it can cancel it or change its slots.';
$string['bocondcancelmyselfenrollinkused'] = 'You cannot cancel anymore because your enrolment link has already been used.';
$string['bocondcapbookingchoose'] = 'capbookingchoose: Permission to book';
$string['bocondcapbookingchooseavailable'] = 'Right to book';
$string['bocondcapbookingchoosefullavailable'] = 'Right to book on this booking instance';
$string['bocondcapbookingchoosefullnotavailable'] = 'No right to book on this booking instance';
$string['bocondcapbookingchoosenotavailable'] = 'No right to book';
$string['bocondconfirmaskforconfirmation'] = 'confirmaskforconfirmation: Confirm booking request';
$string['bocondconfirmation'] = 'confirmation: Booking confirmation';
$string['bocondconfirmbookit'] = 'confirmbookit: Confirm booking';
$string['bocondconfirmbookwithcredits'] = 'confirmbookwithcredits: Confirm booking with credits';
$string['bocondconfirmbookwithsubscription'] = 'confirmbookwithsubscription: Confirm booking with subscription';
$string['bocondconfirmcancel'] = 'confirmcancel: Confirm cancellation';
$string['bocondcustomform'] = 'Fill out form';
$string['bocondcustomformavailable'] = 'Book it';
$string['bocondcustomformdeleteinfoscheckboxuser'] = 'Checkbox to delete answers';
$string['bocondcustomformdeleteinfoscheckboxusertext'] = 'Would you like the information provided here to be deleted after the event is over?';
$string['bocondcustomformfullavailable'] = 'Booking is possible';
$string['bocondcustomformfullnotavailable'] = 'Booking is not possible';
$string['bocondcustomformfullybooked'] = 'The option "{$a}" is already fully booked.';
$string['bocondcustomformlabel'] = "Label";
$string['bocondcustomformmail'] = "E-Mail";
$string['bocondcustomformmailerror'] = "The email address is invalid.";
$string['bocondcustomformnotavailable'] = 'Book it';
$string['bocondcustomformnotempty'] = 'Must not be empty';
$string['bocondcustomformnumberserror'] = "Please insert a valid number of days.";
$string['bocondcustomformrestrict'] = 'Form needs to be filled out before booking';
$string['bocondcustomformstillavailable'] = "still available";
$string['bocondcustomformurl'] = "Url";
$string['bocondcustomformurlerror'] = "The URL is not valid or does not start with http or https.";
$string['bocondcustomformvalue'] = 'Value';
$string['bocondcustomformvalue_help'] = 'When a dropdown menu is selected, please enter one value per line. The values and displayed values can be entered separately, for example, "1 => My first value => number_of_availability" etc.';
$string['bocondcustomuserprofilefieldavailable'] = 'Book it';
$string['bocondcustomuserprofilefieldconnectsecondfield'] = 'Connect with other profile field';
$string['bocondcustomuserprofilefieldfield'] = 'Profile field';
$string['bocondcustomuserprofilefieldfield2'] = 'Second profile field';
$string['bocondcustomuserprofilefieldfullavailable'] = 'Booking is possible';
$string['bocondcustomuserprofilefieldfullnotavailable'] = 'Only users with custom user profile field {$a->profilefield} set to value {$a->value} are allowed to book.
    <br>But you have the right to book a user anyways.';
$string['bocondcustomuserprofilefieldnotavailable'] = 'Not allowed to book';
$string['bocondcustomuserprofilefieldoperator'] = 'Operator';
$string['bocondcustomuserprofilefieldoperator2'] = 'Operator (2nd field)';
$string['bocondcustomuserprofilefieldvalue'] = 'Value';
$string['bocondcustomuserprofilefieldvalue2'] = 'Value (2nd field)';
$string['bocondelectivebookitbutton'] = 'electivebookitbutton: Elective booking button';
$string['bocondelectivenotbookable'] = 'electivenotbookable: Elective not bookable';
$string['bocondenrolledincohorts'] = 'User is enrolled in certain cohort(s)';
$string['bocondenrolledincohortsavailable'] = 'Book it';
$string['bocondenrolledincohortsfullavailable'] = 'Booking is possible';
$string['bocondenrolledincohortsfullnotavailable'] = 'Only users who are enrolled in at least one of the following cohort(s) are allowed to book: {$a}
    <br>But you have the right to book a user anyways.';
$string['bocondenrolledincohortsfullnotavailableand'] = 'Only users who are enrolled in all of the following cohort(s) are allowed to book: {$a}
    <br>But you have the right to book a user anyways.';
$string['bocondenrolledincohortsnotavailable'] = 'Booking not allowed because you are not enrolled in at least one of the following cohort(s): {$a}';
$string['bocondenrolledincohortsnotavailableand'] = 'Booking not allowed because you are not enrolled in all of the following cohort(s): {$a}';
$string['bocondenrolledincohortswarning'] = 'You have a very high number of cohorts on your system. Not all of them will be available here. If that is a problem for you, please contact <a mailto="info@wunderyte.at">Wunderbyte</a>';
$string['bocondenrolledincourse'] = 'User is enrolled in certain course(s)';
$string['bocondenrolledincourseavailable'] = 'Book it';
$string['bocondenrolledincoursefullavailable'] = 'Booking is possible';
$string['bocondenrolledincoursefullnotavailable'] = 'Only users who are enrolled in at least one of the following course(s) are allowed to book: {$a}
    <br>But you have the right to book a user anyways.';
$string['bocondenrolledincoursefullnotavailableand'] = 'Only users who are enrolled in all of the following course(s) are allowed to book: {$a}
    <br>But you have the right to book a user anyways.';
$string['bocondenrolledincoursefullnotcompleted'] = 'Only users who have completed at least one of the following course(s) are allowed to book: {$a}';
$string['bocondenrolledincoursefullnotcompletedand'] = 'Only users who have completed all of the following course(s) are allowed to book: {$a}';
$string['bocondenrolledincoursenotavailable'] = 'Booking not allowed because you are not enrolled in at least one of the following course(s): {$a}';
$string['bocondenrolledincoursenotavailableand'] = 'Booking not allowed because you are not enrolled in all of the following course(s): {$a}';
$string['bocondenrolledincoursenotcompleted'] = 'Booking not allowed because you have not completed at least one of the following course(s): {$a}';
$string['bocondenrolledincoursenotcompletedand'] = 'Booking not allowed because you have not completed all of the following course(s): {$a}';
$string['bocondenrolledincourserequirecompletion'] = 'Require completion of the selected course(s)';
$string['bocondenrolledincourserequirecompletion_help'] = 'The course counts only once the user has completed it (course completion). A completion that was reached earlier still counts, even if the user is no longer enrolled. The SQL filter cannot be combined with this setting.';
$string['bocondextensionrestriction'] = 'extensionrestriction: A booking extension does not allow booking';
$string['bocondfullybooked'] = 'Fully booked';
$string['bocondfullybookedavailable'] = 'Book it';
$string['bocondfullybookedfullavailable'] = 'Booking is possible';
$string['bocondfullybookedfullnotavailable'] = 'Fully booked';
$string['bocondfullybookednomoredates'] = 'No more dates available';
$string['bocondfullybookednotavailable'] = 'Fully booked';
$string['bocondfullybookedoverride'] = 'fullybookedoverride: Can be overbooked by staff';
$string['bocondfullybookedoverrideavailable'] = 'Book it';
$string['bocondfullybookedoverridefullavailable'] = 'Booking is possible';
$string['bocondfullybookedoverridefullnotavailable'] = 'Fully booked - but you have the right to book a user anyways.';
$string['bocondfullybookedoverridenotavailable'] = 'Fully booked';
$string['bocondhascompetency'] = 'User has certain competencies';
$string['bocondhascompetencyavailable'] = 'Book it';
$string['bocondhascompetencyfullavailable'] = 'Booking is possible';
$string['bocondhascompetencyfullnotavailable'] = 'Only users who have at least one of the following competencies are allowed to book: {$a}
    <br>But you have the right to book a user anyways.';
$string['bocondhascompetencyfullnotavailableand'] = 'Only users who have all of the following competencies are allowed to book: {$a}
    <br>But you have the right to book a user anyways.';
$string['bocondhascompetencynotavailable'] = 'Booking not possible. You need at least one of the following competencies: {$a}';
$string['bocondhascompetencynotavailableand'] = 'Booking not possible because you do not have all of the following competencies: {$a}';
$string['bocondinstanceavailability'] = 'instanceavailability: Access restrictions';
$string['bocondinstanceavailabilityavailable'] = 'Book it';
$string['bocondinstanceavailabilityfullavailable'] = 'Booking is possible';
$string['bocondinstanceavailabilityfullnotavailable'] = '<a href="{$a}" target="_blank">Booking instance access restrictions</a> not met.<br>
But you have the right to book a user anyways.';
$string['bocondinstanceavailabilitynotavailable'] = 'Booking not possible';
$string['bocondisbookable'] = 'isbookable: Booking is allowed';
$string['bocondisbookableavailable'] = 'Book it';
$string['bocondisbookablefullavailable'] = 'Booking is possible';
$string['bocondisbookablefullnotavailable'] = 'Booking is forbidden for this booking option.
    <br>But you have the right to book a user anyways.';
$string['bocondisbookableinstance'] = 'isbookableinstance: Booking instance is bookable';
$string['bocondisbookablenotavailable'] = 'Not allowed to book';
$string['bocondiscancelled'] = 'iscancelled: Booking option cancelled';
$string['bocondiscancelledavailable'] = 'Book it';
$string['bocondiscancelledfullavailable'] = 'Booking is possible';
$string['bocondiscancelledfullnotavailable'] = 'Cancelled';
$string['bocondiscancellednotavailable'] = 'Cancelled';
$string['bocondisloggedin'] = 'isloggedin: User is logged in';
$string['bocondisloggedinavailable'] = 'Book it';
$string['bocondisloggedinfullavailable'] = 'Booking is possible';
$string['bocondisloggedinfullnotavailable'] = 'User is not logged in.';
$string['bocondisloggedinnotavailable'] = 'Log in to book this option.';
$string['bocondisloggedinprice'] = 'isloggedinprice: Show all prices when not logged in.';
$string['bocondmaxnumberofbookings'] = 'max_number_of_bookings: Maximum number of bookings per user reached';
$string['bocondmaxnumberofbookingsavailable'] = 'Book it';
$string['bocondmaxnumberofbookingsfullavailable'] = 'Booking is possible';
$string['bocondmaxnumberofbookingsfullnotavailable'] = 'User has reached the max number of bookings';
$string['bocondmaxnumberofbookingsnotavailable'] = 'Max. number of bookings reached';
$string['bocondmaxoptionsfromcategory'] = 'maxoptionsfromcategory: Maximum options from category reached';
$string['bocondnooverlapping'] = 'No overlapping with other booking options allowed';
$string['bocondnooverlappingproxy'] = 'nooverlappingproxy: Overlapping check (proxy)';
$string['bocondnoshoppingcart'] = 'noshoppingcart: No shopping cart available';
$string['bocondnotifymelist'] = 'Notify list';
$string['bocondonnotifylistavailable'] = 'Book it';
$string['bocondonnotifylistfullavailable'] = 'Booking is possible';
$string['bocondonnotifylistfullnotavailable'] = 'User has reached the max number of bookings';
$string['bocondonnotifylistnotavailable'] = 'Max number of bookings reached';
$string['bocondonwaitinglist'] = 'onwaitinglist: User is on waiting list';
$string['bocondonwaitinglistavailable'] = 'Book it';
$string['bocondonwaitinglistfullavailable'] = 'Booking is possible';
$string['bocondonwaitinglistfullnotavailable'] = 'User is on the waiting list';
$string['bocondonwaitinglistnotavailable'] = 'You are on the waiting list';
$string['bocondonwaitinglistwaitforconfirmation'] = 'Wait for confirmation';
$string['bocondoptionhasstarted'] = 'Has already started';
$string['bocondoptionhasstartedavailable'] = 'Book it';
$string['bocondoptionhasstartedfullavailable'] = 'Booking is possible';
$string['bocondoptionhasstartedfullnotavailable'] = 'Already started - booking for users is not possible anymore';
$string['bocondoptionhasstartednotavailable'] = 'Already started - booking is not possible anymore';
$string['bocondotheroptionsavailable'] = 'Linked options not available';
$string['bocondpreviouslybooked'] = 'User has previously booked a certain option';
$string['bocondpreviouslybookedavailable'] = 'Book it';
$string['bocondpreviouslybookedbookednotcompleted'] = 'The option <a href="{$a->url}">{$a->title}</a> is booked but not completed; only users who have completed it are allowed to book.';
$string['bocondpreviouslybookedbookednotcompletedfull'] = 'The option <a href="{$a->url}">{$a->title}</a> is booked but not completed; only users who have completed it are allowed to book.
 <br>But you have the right to book a user anyways.';
$string['bocondpreviouslybookedcompletedfullnotavailable'] = 'Only users who have completed <a href="{$a->url}">{$a->title}</a> are allowed to book.
 <br>But you have the right to book a user anyways.';
$string['bocondpreviouslybookedcompletedfullnotavailableall'] = 'Only users who have completed all of the following options are allowed to book: {$a}';
$string['bocondpreviouslybookedcompletedfullnotavailableany'] = 'Only users who have completed at least one of the following options are allowed to book: {$a}';
$string['bocondpreviouslybookedcompletednotavailable'] = 'Only users who have completed <a href="{$a->url}">{$a->title}</a> are allowed to book.';
$string['bocondpreviouslybookedcompletednotavailableall'] = 'Only users who have completed all of the following options are allowed to book: {$a}';
$string['bocondpreviouslybookedcompletednotavailableany'] = 'Only users who have completed at least one of the following options are allowed to book: {$a}';
$string['bocondpreviouslybookeddeletedoption'] = 'Deleted booking option (ID {$a})';
$string['bocondpreviouslybookedfullavailable'] = 'Booking is possible';
$string['bocondpreviouslybookedfullnotavailable'] = 'Only users who have previously booked <a href="{$a->url}">{$a->title}</a> are allowed to book.
    <br>But you have the right to book a user anyways.';
$string['bocondpreviouslybookedfullnotavailableall'] = 'Only users who have previously booked all of the following options are allowed to book: {$a}';
$string['bocondpreviouslybookedfullnotavailableany'] = 'Only users who have previously booked at least one of the following options are allowed to book: {$a}';
$string['bocondpreviouslybookednooption'] = 'The availability condition "previously booked" has no booking option selected.';
$string['bocondpreviouslybookednotavailable'] = 'Only users who have previously booked <a href="{$a->url}">{$a->title}</a> are allowed to book.';
$string['bocondpreviouslybookednotavailableall'] = 'Only users who have previously booked all of the following options are allowed to book: {$a}';
$string['bocondpreviouslybookednotavailableany'] = 'Only users who have previously booked at least one of the following options are allowed to book: {$a}';
$string['bocondpreviouslybookedoperator'] = 'Which of the selected booking options must be booked';
$string['bocondpreviouslybookedoptionid'] = 'Must be already booked';
$string['bocondpreviouslybookedrequirecompletion'] = 'Require completion of the selected booking option';
$string['bocondpreviouslybookedrestrict'] = 'User has previously booked a certain option';
$string['bocondpriceisset'] = 'priceisset: Price is set';
$string['bocondpriceissetavailable'] = 'Book it';
$string['bocondpriceissetfullavailable'] = 'Booking is possible';
$string['bocondpriceissetfullnotavailable'] = 'A price is set, payment required';
$string['bocondpriceissetnotavailable'] = 'You need to pay';
$string['bocondselectusers'] = 'Only selected users can book';
$string['bocondselectusersavailable'] = 'Book it';
$string['bocondselectusersfullavailable'] = 'Booking is possible';
$string['bocondselectusersfullnotavailable'] = 'Only the following users are allowed to book:<br>{$a}';
$string['bocondselectusersnotavailable'] = 'Booking not allowed';
$string['bocondselectusersremoveafterbooking'] = 'Remove users from the list once they have booked';
$string['bocondselectusersremoveafterbooking_help'] = 'As soon as one of the selected users books, they are removed from the list. They stay booked. A booking onto the waiting list does not remove them. Once the list is empty, nobody can book this option until users are selected again.';
$string['bocondselectusersrestrict'] = 'Only specific user(s) are allowed to book';
$string['bocondselectusersuserids'] = 'User(s) allowed to book';
$string['bocondselectusersuserids_help'] = '<p>If you use this condition, only selected people will be able to book this event.</p>
<p>However, you can also use this condition to allow certain people to bypass other restrictions:</p>
<p>(1) To do this, click the "Has relation to other condition" checkbox.<br>
(2) Make sure that the "OR" operator is selected.<br>
(3) Choose all conditions to be bypassed.</p>
<p>Examples:<br>
"Fully booked" => The selected person is allowed to book even if the event is already fully booked.<br>
"Only bookable within a certain time" => The selected person is allowed to book also outside the normal booking times.</p>';
$string['bocondslotbooking'] = 'Select a slot';
$string['bocondslotmove'] = 'Move your booked slot';
$string['bocondsubbooking'] = 'Subbbookings exist';
$string['bocondsubbookingavailable'] = 'Book it';
$string['bocondsubbookingblocks'] = 'Subbooking blocks this booking option';
$string['bocondsubbookingblocksavailable'] = 'Book it';
$string['bocondsubbookingblocksfullavailable'] = 'Booking is possible';
$string['bocondsubbookingblocksfullnotavailable'] = 'Subbooking blocks this booking option.';
$string['bocondsubbookingblocksnotavailable'] = 'Not allowed to book.';
$string['bocondsubbookingfullavailable'] = 'Booking is possible';
$string['bocondsubbookingfullnotavailable'] = 'Booking is possible';
$string['bocondsubbookingnotavailable'] = 'Book it';
$string['bocondsubisbookableavailable'] = 'Book it';
$string['bocondsubisbookablefullavailable'] = 'Booking is possible';
$string['bocondsubisbookablefullnotavailable'] = 'Booking is not possible for this subbooking as the corresponding option is not booked.';
$string['bocondsubisbookablenotavailable'] = 'Book option first';
$string['boconduserprofilefield1default'] = 'User profile field has a certain value';
$string['boconduserprofilefield1defaultrestrict'] = 'A chosen user profile field should have a certain value';
$string['boconduserprofilefield2custom'] = 'Custom user profile field has a certain value';
$string['boconduserprofilefield2customrestrict'] = 'A custom user profile field should have a certain value';
$string['boconduserprofilefieldavailable'] = 'Book it';
$string['boconduserprofilefieldfield'] = 'Profile field';
$string['boconduserprofilefieldfullavailable'] = 'Booking is possible';
$string['boconduserprofilefieldfullnotavailable'] = 'Only users with user profile field {$a->profilefield} set to value {$a->value} are allowed to book.
    <br>But you have the right to book a user anyways.';
$string['boconduserprofilefieldnotavailable'] = 'Not allowed to book';
$string['boconduserprofilefieldoperator'] = 'Operator';
$string['boconduserprofilefieldvalue'] = 'Value';
$string['bocustomheaders'] = "Additional HTTP headers";
$string['bocustomheaders_desc'] = "Optional. One \"Header-Name: value\" per line, e.g. \"Authorization: Bearer abc123\". Sent in addition to the default header.";
$string['bojsonbody'] = "JSON body";
$string['bojsonbody_desc'] = "Optional. When set, the request is sent as JSON instead of form fields. Placeholders: {baid} (unique booking answer id, use this as order_id), {email}, {firstname}, {lastname}, {username}, {userid}, {optionid}, any other mod_booking placeholder and any custom-form field {key}.";
$string['bojwtalg'] = "JWT signing algorithm";
$string['bojwtalg_desc'] = "HS256 signs with a shared secret (put the secret in the signing key field). RS256 signs with an RSA private key (put the PEM private key in the signing key field); the receiver verifies with the matching public key, so no secret has to be shared.";
$string['bojwtaudience'] = "JWT audience (aud)";
$string['bojwtaudience_desc'] = "Optional. Identifier of the intended receiver, added as the standard \"aud\" claim so the receiver can reject tokens meant for someone else.";
$string['bojwtenable'] = "Sign the request with a JWT";
$string['bojwtenable_desc'] = "Optional. Adds a signed JSON Web Token (RFC 7519) proving the request came from this site and was not tampered with. Any JWT-aware receiver can verify it. Recommended together with a JSON body (the token binds the exact body via a body_sha256 claim).";
$string['bojwtheader'] = "JWT header name";
$string['bojwtheader_desc'] = "Optional, default \"Authorization\" (sent as \"Bearer <token>\"). Set a different header name if the receiver expects the raw token elsewhere (e.g. \"X-Webhook-Token\").";
$string['bojwtkey'] = "JWT signing key";
$string['bojwtkey_desc'] = "The HS256 shared secret, or the RS256 PEM private key, used to sign the token. Stored with the action and never sent to the receiver.";
$string['bojwtkid'] = "JWT key id (kid)";
$string['bojwtkid_desc'] = "Optional. For RS256, the key id placed in the token header so a receiver with several public keys (a JWKS) can pick the right one.";
$string['bojwtttl'] = "JWT lifetime (seconds)";
$string['bojwtttl_desc'] = "Optional, default 300. How long the token stays valid (the \"exp\" claim). Keep it short to limit replay.";
$string['bonumberofdays'] = "Number of days";
$string['bookagain'] = "Book again";
$string['bookagainwithcountplural'] = 'Book again (already booked {$a} times)';
$string['bookagainwithcountsingular'] = "Book again (already booked 1 time)";
$string['bookallstudents'] = 'Book all students';
$string['bookallstudentsqueued'] = 'Bulk booking task has been queued. This may take a minute or two to complete.';
$string['bookallstudentsresult'] = 'Bulk booking finished. Booked: {$a->booked}, waiting list: {$a->waitinglist}, skipped: {$a->skipped}, failed: {$a->failed}.';
$string['bookallstudentsstoppedforcapacity'] = 'Stopped because no more places/slots were available.';
$string['bookanyoneswitchoff'] = '<i class="fa fa-user-times" aria-hidden="true"></i> Do not allow booking of users who are not enrolled (recommended)';
$string['bookanyoneswitchon'] = '<i class="fa fa-user-plus" aria-hidden="true"></i> Allow booking of users who are not enrolled';
$string['bookanyonewarning'] = 'Be careful: You can now book any users you want. Only use this setting if you know what you are doing.
 To book users who are not enrolled into the course might cause problems.';
$string['booked'] = 'Booked';
$string['bookedcount'] = 'Booked places';
$string['bookeddeleted'] = 'Booking removed';
$string['bookedpast'] = 'Booked (course finished)';
$string['bookedplaces'] = 'Number of booked places of the booking option';
$string['bookedpreviously'] = ' | Previously booked';
$string['bookedpreviouslyxtimes'] = ' | Previously booked {$a} times';
$string['bookedslotsfromevent'] = 'Slots carried by the triggering event (supports slot booked/moved/cancelled events).';
$string['bookedteachersshowemails'] = 'Show teacher\'s email addresses to booked users';
$string['bookedteachersshowemails_desc'] = 'If you activate this setting, booked users can see
the e-mail address of their teacher.';
$string['bookedtext'] = 'Booking confirmation';
$string['bookedtextmessage'] = 'Your booking has been registered:
{$a->bookingdetails}
<p>##########################################</p>
Booking status: {$a->status}
Participant:   {$a->participant}
To view all your booked courses click on the following link: {$a->bookinglink}
The associated course can be found here: {$a->courselink}
';
$string['bookedtextsubject'] = 'Booking confirmation for {$a->title}';
$string['bookedtextsubjectbookingmanager'] = 'New booking for {$a->title} by {$a->participant}';
$string['bookedusers'] = 'Booked users';
$string['bookelectivesbtn'] = 'Book selected electives';
$string['booking'] = 'Booking';
$string['booking:addinstance'] = 'Add new booking instances';
$string['booking:addoption'] = 'Add new booking options';
$string['booking:alwayscanapprove'] = 'Always can confirm/deny booking answers';
$string['booking:assigndeputies'] = 'Assign deputies';
$string['booking:bookallstudents'] = 'Book all enrolled students into an option';
$string['booking:bookanyone'] = 'Allowed to book anyone';
$string['booking:bookforothers'] = "Book for others";
$string['booking:bookmyteam'] = 'Book my team';
$string['booking:calculateprices'] = "Can recalculate prices";
$string['booking:cancelownoption'] = 'Cancel own booking options (own booking options are those
that you either created yourself or are assigned to as a teacher)';
$string['booking:canoverbook'] = "Has permission to overbook";
$string['booking:canreviewsubstitutions'] = "Allowed to review teacher substitutions (control checkbox)";
$string['booking:canseeinvisibleoptions'] = 'View invisible options.';
$string['booking:canseenumberofbookings'] = 'Can see the actual number of bookings (instead of availability info texts)';
$string['booking:cansendmessages'] = 'Can send messages';
$string['booking:changecustomformofotherusers'] = 'Edit the custom form values other users entered when booking (PRO)';
$string['booking:changelockedcustomfields'] = 'Can change locked custom booking option fields.';
$string['booking:choose'] = 'Book';
$string['booking:comment'] = 'Add comments';
$string['booking:communicate'] = 'Can communicate';
$string['booking:conditionforms'] = "Submit condition forms like booking policy or subbookings";
$string['booking:createcalendarsiteevents'] = 'Create site calendar events for booking options (visible to all users of the site, no enrolment needed)';
$string['booking:deleteresponses'] = 'Delete responses';
$string['booking:documentation'] = 'Booking: Documentation';
$string['booking:downloadchecklist'] = 'Download checklist';
$string['booking:downloadresponses'] = 'Download responses';
$string['booking:duplicateanycourse'] = 'Select any course as a duplication source (incl. courses the user cannot access)';
$string['booking:duplicateownoption'] = 'Duplicate own booking options (own booking options are those
that you either created yourself or are assigned to as a teacher)';
$string['booking:editbookingrules'] = "Edit rules (Pro)";
$string['booking:editcertificateconditions'] = "Edit certificate conditions";
$string['booking:editoptionformconfig'] = 'Edit option config form';
$string['booking:editownoption'] = 'Edit own booking options (own booking options are those
that you either created yourself or are assigned to as a teacher)';
$string['booking:editperformance'] = 'Test Performance';
$string['booking:editscheduledmails'] = 'Edit scheduled mails';
$string['booking:editsemesters'] = 'Edit semesters';
$string['booking:editteacherdescription'] = 'Edit teacher description';
$string['booking:editteachersownoption'] = 'Change the teachers of own booking options, e.g. substitutions (own booking options are those
that you either created yourself or are assigned to as a teacher)';
$string['booking:executebulkoperations'] = "Can execute bulk operations";
$string['booking:expertoptionform'] = "Expert option form";
$string['booking:importoptions'] = "Import Options";
$string['booking:limitededitownoption'] = 'Less than editownoption, only allows very limited actions';
$string['booking:managebookedusers'] = 'Manage user bookings (booking answers)';
$string['booking:managebookingactions'] = 'See and change the booking actions of booking options';
$string['booking:managebookingsownoption'] = 'Manage the bookings of own booking options (own booking options are those
that you either created yourself or are assigned to as a teacher)';
$string['booking:managebulkcheck'] = 'Manage the rule mails parked by the bulk send check';
$string['booking:managecomments'] = 'Manage comments';
$string['booking:managecustomfieldoptions'] = 'Manage booking custom field option lists';
$string['booking:managecustomfields'] = 'Manage booking option fields';
$string['booking:manageoptiondates'] = 'Manage option dates';
$string['booking:manageoptiontemplates'] = "Manage option templates";
$string['booking:managepricecategories'] = 'Manage price categories';
$string['booking:manageslotunavailability'] = 'Manage teacher slot unavailability';
$string['booking:moveslots'] = 'Move booked slots';
$string['booking:moveslotsself'] = 'Rebook own booked slots';
$string['booking:overrideboconditions'] = 'User can book even when conditions return false.';
$string['booking:rate'] = 'Rate chosen booking options';
$string['booking:readallinstitutionusers'] = 'Show all users';
$string['booking:readresponses'] = 'Read responses';
$string['booking:reducedoptionform1'] = "1. Reduced option form for course category";
$string['booking:reducedoptionform2'] = "2. Reduced option form for course category";
$string['booking:reducedoptionform3'] = "3. Reduced option form for course category";
$string['booking:reducedoptionform4'] = "4. Reduced option form for course category";
$string['booking:reducedoptionform5'] = "5. Reduced option form for course category";
$string['booking:scanticket'] = 'Scan and verify entry tickets (check participants in)';
$string['booking:seealllisttoapprove'] = 'See all listtoapprove records';
$string['booking:seepersonalteacherinformation'] = 'See personal teacher information';
$string['booking:semesters'] = 'Booking: Semesters';
$string['booking:sendmailownoption'] = 'Send e-mails to the booked users of own booking options (own booking options are those
that you either created yourself or are assigned to as a teacher)';
$string['booking:sendpollurl'] = 'Send poll url';
$string['booking:sendpollurltoteachers'] = 'Send poll url to teachers';
$string['booking:skill_mod_booking_add_price_category'] = 'AI skill: add a price category';
$string['booking:skill_mod_booking_analyze_rules'] = 'AI skill: analyse booking rules';
$string['booking:skill_mod_booking_book_users'] = 'AI skill: book users into an option';
$string['booking:skill_mod_booking_bulk_update_options'] = 'AI skill: bulk-update booking options';
$string['booking:skill_mod_booking_configure_booking_instance'] = 'AI skill: configure a booking instance';
$string['booking:skill_mod_booking_create_option'] = 'AI skill: create a booking option';
$string['booking:skill_mod_booking_create_option_field'] = 'AI skill: create a booking option field';
$string['booking:skill_mod_booking_create_rule_from_template'] = 'AI skill: create a booking rule from a template';
$string['booking:skill_mod_booking_create_selflearning_option'] = 'AI skill: create a self-learning option';
$string['booking:skill_mod_booking_create_slotbooking_option'] = 'AI skill: create a slot-booking option';
$string['booking:skill_mod_booking_diagnose_booking_issue'] = 'AI skill: diagnose a booking issue';
$string['booking:skill_mod_booking_diagnose_cancellation_issue'] = 'AI skill: diagnose a cancellation issue';
$string['booking:skill_mod_booking_diagnose_user_booking'] = 'AI skill: diagnose a user\'s booking';
$string['booking:skill_mod_booking_diagnose_waitinglist'] = 'AI skill: diagnose the waiting list of a booking option';
$string['booking:skill_mod_booking_get_option_details'] = 'AI skill: get booking option details';
$string['booking:skill_mod_booking_list_instance_settings'] = 'AI skill: list booking instance settings';
$string['booking:skill_mod_booking_list_option_fields'] = 'AI skill: show the booking option fields';
$string['booking:skill_mod_booking_list_option_properties'] = 'AI skill: list booking option properties';
$string['booking:skill_mod_booking_search_options'] = 'AI skill: search booking options';
$string['booking:skill_mod_booking_update_option'] = 'AI skill: update a booking option';
$string['booking:skill_mod_booking_update_option_field'] = 'AI skill: change a booking option field';
$string['booking:skill_mod_booking_update_option_trainer'] = 'AI skill: update a booking option\'s trainer';
$string['booking:skill_mod_booking_update_rule_from_template'] = 'AI skill: update a booking rule from a template';
$string['booking:subscribeusers'] = 'Make bookings for other users';
$string['booking:updatebooking'] = 'Manage booking options';
$string['booking:updatenotes'] = 'Edit booking notes';
$string['booking:view'] = 'View booking instances';
$string['booking:viewallratings'] = 'View all raw ratings given by individuals';
$string['booking:viewanyrating'] = 'View total ratings that anyone received';
$string['booking:viewdocumentation'] = 'View the booking documentation';
$string['booking:viewnotificationlistplaces'] = 'View the number of places on the notification list';
$string['booking:viewperformance'] = 'View Performance';
$string['booking:viewrating'] = 'View the total rating you received';
$string['booking:viewreports'] = 'Allow access for viewing reports';
$string['booking:viewscheduledmails'] = 'View scheduled mails';
$string['booking:viewteacherreports'] = 'View the teacher reports of booking instances';
$string['booking:viewticketreport'] = 'View the entry-ticket overview (dashboard)';
$string['booking_rulesexecutionfailed'] = 'Booking rule execution failed';
$string['bookingaction'] = "Action";
$string['bookingactionadd'] = "Add action";
$string['bookingactionsheader'] = 'Actions after booking [EXPERIMENTAL]';
$string['bookingafteractionsfailed'] = 'Actions after booking failed';
$string['bookingandcancelling'] = 'Booking und Cancelling';
$string['bookinganswercancelled'] = 'Booking option cancelled for/by user';
$string['bookinganswerremovedfromwaitinglist'] = 'Removed from waiting list after offer expired';
$string['bookinganswerremovedfromwaitinglistdesc'] = 'The user with ID {$a->relateduserid} was removed from the waiting list of the booking option with ID {$a->objectid} because their offer expired.';
$string['bookinganswerupdated'] = 'Booking answer updated';
$string['bookinganswerwaitingforconfirmation'] = 'Pre-registration for booking option received';
$string['bookinganswerwaitingforconfirmationdesc'] = 'User with id {$a->relateduserid} has registered for bookingoption with id {$a->objectid}.';
$string['bookingattachment'] = 'Attachment';
$string['bookingcampaign'] = 'Campaign';
$string['bookingcampaigns'] = 'Booking: Campaigns (PRO)';
$string['bookingcampaignssubtitle'] = 'Campaigns allow you to discount the prices of selected booking options
 for a specified period of time and increase the booking limit for that period. For campaigns to work, the
 Moodle cron job must run regularly.<br>
 Overlapping campaigns will add up. Two matching 50% price campaigns will result in a 25% price.';
$string['bookingcampaignswithbadge'] = 'Booking: Campaigns <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['bookingcategory'] = 'Category';
$string['bookingchangedtext'] = 'Message to be sent when a booking option changes (will only be sent to users who have already booked). Use the placeholder {changes} to show the changes. Enter 0 to turn off change notifications.';
$string['bookingchangedtext_help'] = 'Enter 0 to turn change notifications off.';
$string['bookingchangedtextmessage'] = 'Your booking "{$a->title}" has changed.
Here\'s what\'s new:
{changes}
To view the change(s) and all your booked courses click on the following link: {$a->bookinglink}
';
$string['bookingchangedtextsubject'] = 'Change notification for {$a->title}';
$string['bookingclosingtime'] = 'Bookable until';
$string['bookingclosingtimerelativeautoapply'] = '⤷ Apply relative booking closing time automatically to new booking options';
$string['bookingclosingtimerelativeautoapply_desc'] = 'If enabled, the relative booking closing time checkbox is pre-checked when creating a new booking option.';
$string['bookingcondition'] = 'Condition';
$string['bookingconfirmationbutton'] = 'Booking confirmation (button)';
$string['bookingconfirmationlink'] = 'Link to booking receipt';
$string['bookingcustomfield'] = 'Booking customfields for booking options';
$string['bookingdate'] = 'Booking date';
$string['bookingdebugmode'] = 'Booking debug mode';
$string['bookingdebugmode_desc'] = 'Booking debug mode should only be activated by developers.';
$string['bookingdefaulttemplate'] = 'Choose template...';
$string['bookingdeleted'] = 'Your booking was cancelled';
$string['bookingdetails'] = "Details of the booking";
$string['bookingduration'] = 'Duration';
$string['bookingfailed'] = 'Booking failed';
$string['bookingfull'] = 'There are no available places';
$string['bookingfulldidntregister'] = 'Option is full, so I didn\'t transfer all users!';
$string['bookinghistory'] = 'Booking history';
$string['bookingid'] = 'Booking ID';
$string['bookingidfilter'] = 'Booking Instance';
$string['bookingimages'] = 'Upload header images for booking options - they need to have the exact same name as the value of the selected customfield in each booking option.';
$string['bookingimagescustomfield'] = 'Booking option custom field to match the header images with';
$string['bookinginstance'] = 'Booking instance';
$string['bookinginstancename'] = 'Booking instance name';
$string['bookinginstancetemplatename'] = 'Booking instance template name';
$string['bookinginstancetemplatessettings'] = 'Booking: Instance templates';
$string['bookinginstanceupdated'] = 'Booking instance updated';
$string['bookinglink'] = "Link to bookingoption";
$string['bookingmanagererror'] = 'The username entered is not valid. Either it does not exist or there are more then one users with this username (example: if you have mnet and local authentication enabled)';
$string['bookingmeanwhilefull'] = 'Meanwhile someone took already the last place';
$string['bookingname'] = 'Booking instance name';
$string['bookingnotopenyet'] = 'Your event starts in {$a} minutes. The link you used will redirect you if you click it again within 15 minutes before.';
$string['bookingopen'] = 'Open';
$string['bookingopeningtime'] = 'Bookable from';
$string['bookingopeningtimerelativeautoapply'] = '⤷ Apply relative booking opening time automatically to new booking options';
$string['bookingopeningtimerelativeautoapply_desc'] = 'If enabled, the relative booking opening time checkbox is pre-checked when creating a new booking option.';
$string['bookingoption'] = 'Booking option';
$string['bookingoptionbooked'] = 'Booking option booked';
$string['bookingoptionbookedotheruserdesc'] = 'The user with id {$a->userid} booked the user with id {$a->relateduserid} to the option with id  {$a->objectid}.';
$string['bookingoptionbookedotheruserwaitinglistdesc'] = 'The user with id {$a->userid} booked the user with id {$a->relateduserid} to the option with id {$a->objectid} on the waitinglist.';
$string['bookingoptionbookedsameuserdesc'] = 'The user with id {$a->userid} booked the booking option with id {$a->objectid}.';
$string['bookingoptionbookedsameuserwaitinglistdesc'] = 'The user with id {$a->userid} booked the booking option with id {$a->objectid} on the waitinglist.';
$string['bookingoptionbookedviaautoenrol'] = 'Booking option booked automatically via autoenrol';
$string['bookingoptionbookedviaautoenroldesc'] = 'User with ID {$a->userid} was enrolled in bookingoption with ID {$a->objectid} via enrolment link.';
$string['bookingoptioncalendarentry'] = '<a href="{$a}" class="btn btn-primary">Book now...</a>';
$string['bookingoptioncanbecancelleduntil'] = 'You can cancel until {$a}.';
$string['bookingoptioncancelled'] = "Booking option cancelled for all";
$string['bookingoptioncantbecancelledanymore'] = 'Cancelling was possible until {$a}.';
$string['bookingoptioncertificate'] = 'Booking option';
$string['bookingoptioncompleted'] = 'Booking option completed';
$string['bookingoptionconfirmed'] = 'Booking option confirmed';
$string['bookingoptionconfirmed:description'] = 'User with ID {$a->userid} enabled booking of booking option {$a->objectid} for user with ID {$a->relateduserid}.';
$string['bookingoptionconfirmed:descriptionworkflow'] = 'The confirmation was granted by the "{$a}" workflow.';
$string['bookingoptioncreated'] = 'Booking option created';
$string['bookingoptiondatecreated'] = 'Booking option date created';
$string['bookingoptiondatedeleted'] = 'Booking option date deleted';
$string['bookingoptiondateupdated'] = 'Booking option date updated';
$string['bookingoptiondefaults'] = 'Default settings for booking options';
$string['bookingoptiondefaultsdesc'] = 'Here you can set default settings for the creation of booking options and lock them if needed.';
$string['bookingoptiondeleted'] = 'Booking option deleted';
$string['bookingoptiondenied'] = 'Booking option denied';
$string['bookingoptiondenied:description'] = 'User with ID {$a->userid} denied booking of booking option {$a->objectid} for user with ID {$a->relateduserid}.';
$string['bookingoptiondescription'] = 'Description of the booking option.';
$string['bookingoptiondetaillink'] = 'Link to the details view of the booking option';
$string['bookingoptionend'] = 'End of booking option';
$string['bookingoptionfreetobookagain'] = 'Free places again';
$string['bookingoptionimage'] = 'Header image';
$string['bookingoptionmovedupfromwaitinglist'] = 'Moved up from waitinglist';
$string['bookingoptionmovedupfromwaitinglistdesc'] = 'The user with ID {$a->relateduserid} has been moved from the waiting list to the list of booked users.';
$string['bookingoptionname'] = 'Booking option name';
$string['bookingoptionnamewithoutprefix'] = 'Name (without prefix)';
$string['bookingoptionprice'] = 'Price';
$string['bookingoptionsall'] = 'Shortcode to show all bookingoptions.';
$string['bookingoptionsfromcondition'] = 'Shortcode to show bookingoptions from certificate condition.';
$string['bookingoptionsfromconditionlist'] = 'Shortcode to show bookingoptions from certificate condition as a list (type=ul, default) or as a table (type=table). The argument "fields" defines what is shown per booking option and in which order: title, date (completion date), teachers and the shortnames of booking option custom fields, e.g. fields=date,title,myfield,teachers. With headings=1 the table gets a heading row: custom fields are headed by their name, the other fields by "Booking option", "Completion date" and "Teachers". The table columns are sized by the length of their texts; with "widths" you set them yourself in percent, one per displayed column, e.g. widths=30,50,20.';
$string['bookingoptionsfromconditionwithdate'] = 'Shortcode to show bookingoptions from certificate condition with their completion dates.';
$string['bookingoptionsfromtemplatemenu'] = 'New booking option from template';
$string['bookingoptionsmenu'] = 'Booking options';
$string['bookingoptionstart'] = 'Start of booking option';
$string['bookingoptiontitle'] = 'Booking option title';
$string['bookingoptionuncompleted'] = 'Completion of booking option undone';
$string['bookingoptionupdated'] = 'Booking option updated';
$string['bookingoptionupdateddesc'] = 'User with id "{$a->userid}" updated bookingoption with id "{$a->objectid}".';
$string['bookingoptionview'] = 'Shortcode to show the booking button of a specific booking option.';
$string['bookingoptionwaitinglistbooked'] = 'Booked on waitinglist';
$string['bookingorganizatorname'] = 'Organizer name';
$string['bookingpassed'] = 'Your event has ended.';
$string['bookingplacesenoughmessage'] = 'Still enough places available.';
$string['bookingplacesfullmessage'] = 'Fully booked.';
$string['bookingplacesinfotexts'] = 'Place availability display';
$string['bookingplacesinfotextsinfo'] = 'Select how place availability should be displayed to users.';
$string['bookingplaceslowmessage'] = 'Only a few places left!';
$string['bookingplaceslowpercentage'] = 'Percentage for booking places low message';
$string['bookingplaceslowpercentagedesc'] = 'If the available booking places reach or get below this percentage a booking places low message will be shown.';
$string['bookingplacesplacesleft'] = '{$a} places left';
$string['bookingplacesplacesoneleft'] = '1 place left';
$string['bookingplacesunlimitedmessage'] = 'Unlimited';
$string['bookingpoints'] = 'Course points';
$string['bookingpolicy'] = 'Booking policy';
$string['bookingpolicyagree'] = 'I have read, understood and agree to the booking policy.';
$string['bookingpolicynotchecked'] = 'You have not accepted the booking policy.';
$string['bookingpollurl'] = 'Poll url';
$string['bookingpollurlteachers'] = 'Teachers poll url';
$string['bookingpricecategory'] = 'Price category';
$string['bookingpricecategoryinfo'] = 'Define the name of the category, eg "students"';
$string['bookingpricesettings'] = 'Price settings';
$string['bookingpricesettings_desc'] = 'Here you can customize booking prices.';
$string['bookingreportlink'] = 'Link to report of bookingoption';
$string['bookingrule'] = 'Rule';
$string['bookingruleaction'] = "Action of the rule";
$string['bookingruleapply'] = "Apply rule";
$string['bookingruleapplydesc'] = "Uncheck if you want to deactivate this rule.";
$string['bookingrulecondition'] = "Condition of the rule";
$string['bookingruledeactivate'] = "<b>Deactivate</b> booking rule";
$string['bookingruleisactive'] = "Rule is active and applied";
$string['bookingruleisnotactive'] = "Rule is not active und will not be applied";
$string['bookingrules'] = 'Booking Rules';
$string['bookingrulesnootherfound'] = 'No other rules found';
$string['bookingrulesothercontextheading'] = 'Links to rules in other contexts:';
$string['bookingruletemplate'] = 'Deactivate preconfigured templates for rules.';
$string['bookingruletemplates'] = 'Load a template rule';
$string['bookingruletemplatesactive'] = 'Activate preconfigured templates for rules.';
$string['bookings'] = 'Bookings';
$string['bookingsaved'] = 'Your booking was successfully saved. You can now proceed to book other courses.';
$string['bookingsettings'] = 'Booking: Main settings';
$string['bookingstatusbooked'] = 'Booked';
$string['bookingstatusdeleted'] = 'Deleted';
$string['bookingstatusonnotificationlist'] = 'On the notification list';
$string['bookingstatusonwaitinglist'] = 'On the waiting list';
$string['bookingstatuspreviouslybooked'] = 'Previously booked';
$string['bookingstatusreserved'] = 'Reserved';
$string['bookingstracker'] = "Bookings tracker";
$string['bookingstrackerdefault'] = 'Bookings tracker instead of "Manage bookings"';
$string['bookingstrackerdefault_desc'] = 'Links to the booked users of a booking option (option menu, navigation, option lists, placeholders in e-mails, log entries, back links) lead to the Bookings tracker instead of the old page "Manage bookings". "Manage bookings" stays reachable and links to the Bookings tracker.';
$string['bookingstrackerdelete'] = 'Unsubscribe';
$string['bookingstrackerdisableoptiondatelevel'] = 'No tracking per date in the Bookings tracker';
$string['bookingstrackerdisableoptiondatelevel_desc'] = 'By default, the Bookings tracker has a separate view for every date of a booking option, in which presence and notes are tracked per date. Tick this setting if presence should only be tracked for the whole booking option: the selection of dates and the view of a single date are no longer available (links to a date lead to the booking option), and the presence counter, which counts the presences of the dates, is hidden. Presences and notes already stored for dates are kept and are shown again when the setting is unticked. The ticket scanner is not affected.';
$string['bookingstrackerdownloadtoolarge'] = 'The download failed, most likely because the table has too many rows. Narrow the table down with the search or the filters until it shows fewer rows, then start the download again.';
$string['bookingstrackerdownloadtoolargerows'] = 'The download failed, most likely because the table has too many rows ({$a}). Narrow the table down with the search or the filters until it shows fewer rows, then start the download again.';
$string['bookingstrackermessagesender'] = 'Sender of messages from the bookings tracker';
$string['bookingstrackermessagesender:bookingmanager'] = 'Booking manager of the booking instance (default)';
$string['bookingstrackermessagesender:currentuser'] = 'Logged-in user (the user actually sending the message)';
$string['bookingstrackermessagesender_desc'] = 'This user is used as the sender of messages sent from the bookings tracker ("Send message", "Send message to teacher(s)", "Send message to responsible contact(s)"), so recipients can reply directly to the right person. If no valid booking manager is set, the logged-in user is used as fallback.';
$string['bookingstrackeroptiondateleveldisabled'] = 'Bookings are not tracked per date on this site. The Bookings tracker shows the whole booking option instead.';
$string['bookingstrackerpresencecounter'] = 'Count presences';
$string['bookingstrackerpresencecounter_desc'] = 'Display a counter that shows the total number of presences.
Define in the next setting which presence status should be counted.';
$string['bookingstrackerpresencecountervaluetocount'] = 'Presence status to count';
$string['bookingstrackerpresencecountervaluetocount_desc'] = 'This presence status will be counted and displayed in the booking tracker.';
$string['bookingstrackersetrating'] = 'Rate users';
$string['bookingstrackerswitchviewtypetoanswers'] = 'View all bookings separately';
$string['bookingstrackerswitchviewtypetooptions'] = 'Aggregate bookings for each booking option';
$string['bookingstrackertriggercertificate'] = 'Trigger certificates';
$string['bookingsubbooking'] = "Subbooking";
$string['bookingsubbookingadd'] = 'Add a subbooking';
$string['bookingsubbookingdelete'] = 'Delete subbooking';
$string['bookingsubbookingedit'] = 'Edit';
$string['bookingsubbookingsheader'] = "Subbookings";
$string['bookingtags'] = 'Tags';
$string['bookingtext'] = 'Booking text';
$string['bookingticketcheckinstatus'] = 'Presence status set on check-in';
$string['bookingticketcheckinstatus_desc'] = 'The presence status a successful ticket scan sets for the participant. Keep this distinct from the status that issues completion certificates so a check-in never triggers a second certificate.';
$string['bookingticketcounterhint'] = 'The presence counter of the bookings tracker counts a different presence status than the one set on check-in. Dates checked in with the scanner will not be counted until "Presence status to count" and "Presence status set on check-in" match.';
$string['bookingticketcreatetemplate'] = 'Example ticket template';
$string['bookingticketcreatetemplate_desc'] = 'Create a ready-made ticket design in the certificate templates. You can then select it in a booking option, or duplicate it and adapt the layout to your needs.';
$string['bookingticketcreatetemplatebutton'] = 'Create example ticket template';
$string['bookingticketcreatetemplatedone'] = 'The example ticket template "{$a}" already exists.';
$string['bookingticketduplicatewindow'] = 'Duplicate-scan warning window (seconds)';
$string['bookingticketduplicatewindow_desc'] = 'Scanning the same code again within this many seconds after a confirmed check-in is shown as "already checked" instead of re-processing it. A rejected ticket can be scanned again at once.';
$string['bookingticketheading'] = 'Entry tickets';
$string['bookingticketheading_desc'] = 'Create a personalised PDF ticket with a QR code when a booking succeeds, verify it at the door and invalidate it on cancellation. Which design a ticket uses is configured per booking option, in the "Ticketing" section. Delivery is configured with a booking rule using the "Send ticket" action. Requires tool_certificate.';
$string['bookingticketidentityfields'] = 'Identity data shown on scan';
$string['bookingticketidentityfields_desc'] = 'The data of the ticket holder that the scanner shows so entry staff can compare it with the person at the door, e.g. profile picture, name, birth date or gender (custom profile fields). Shown for personalised tickets and for options that require an identity confirmation.';
$string['bookingticketon'] = 'Enable entry tickets';
$string['bookingticketon_desc'] = 'When enabled, the "Ticketing" section becomes available in the booking option form. A ticket is created for every successful booking of an option that has a ticket design selected.';
$string['bookingticketserialscan'] = 'Serial scan mode';
$string['bookingticketserialscan_desc'] = 'Return to the camera automatically after each confirmed or rejected ticket so a queue can be scanned without further interaction. If disabled, the scanner stops after each ticket.';
$string['bookingtimeabsolutemode'] = 'Absolute date/time (fixed)';
$string['bookingtimeclosingabsolutedate'] = 'Booking closes on (absolute date)';
$string['bookingtimeclosingrelativeduration'] = 'Time to close booking';
$string['bookingtimenomode'] = 'No restriction';
$string['bookingtimeopeningabsolutedate'] = 'Booking opens on (absolute date)';
$string['bookingtimeopeningrelativeduration'] = 'Time to open booking';
$string['bookingtimerelativebeforeafter'] = 'Before or after the selected date';
$string['bookingtimerelativedatefield'] = 'Relative to';
$string['bookingtimerelativedefaultclosingbeforeafter'] = '⤷ Default relative closing before/after';
$string['bookingtimerelativedefaultclosingbeforeafter_desc'] = 'Default before/after selection prefilled for the relative booking closing time.';
$string['bookingtimerelativedefaultclosingdatefield'] = '⤷ Default relative closing date field';
$string['bookingtimerelativedefaultclosingdatefield_desc'] = 'Default date field prefilled for the relative booking closing time.';
$string['bookingtimerelativedefaultclosingduration'] = '⤷ Default relative closing duration';
$string['bookingtimerelativedefaultclosingduration_desc'] = 'Default relative duration prefilled for booking closing time.';
$string['bookingtimerelativedefaultopeningbeforeafter'] = '⤷ Default relative opening before/after';
$string['bookingtimerelativedefaultopeningbeforeafter_desc'] = 'Default before/after selection prefilled for the relative booking opening time.';
$string['bookingtimerelativedefaultopeningdatefield'] = '⤷ Default relative opening date field';
$string['bookingtimerelativedefaultopeningdatefield_desc'] = 'Default date field prefilled for the relative booking opening time.';
$string['bookingtimerelativedefaultopeningduration'] = '⤷ Default relative opening duration';
$string['bookingtimerelativedefaultopeningduration_desc'] = 'Default relative duration prefilled for booking opening time.';
$string['bookingtimerelativeenabled'] = 'Enable relative booking time mode';
$string['bookingtimerelativeenabled_desc'] = 'If enabled, booking time condition can be configured relative to booking option start. If disabled, only absolute booking opening/closing dates are available (legacy behavior).';
$string['bookingtimerelativemode'] = 'Relative to a date field';
$string['bookingtimerelativeneedsdates'] = 'Relative booking time requires at least one option date. It cannot be used with self-learning courses or options without dates.';
$string['bookinguseastemplate'] = 'Set this rule as template';
$string['booknow'] = 'Book now';
$string['bookondetail'] = 'More information';
$string['bookonlyondetailspage'] = 'Booking is only possible on dedicated booking details page';
$string['bookonlyondetailspage_desc'] = 'This means that booking is not possible from list or card view. To book, you need to be on the details page to see all the booking information.';
$string['bookotheroptions'] = 'Book options';
$string['bookotheroptionsconditionsblock'] = "Only book if all conditions of option are met";
$string['bookotheroptionsforce'] = 'Handle restrictions of these options';
$string['bookotheroptionsforcebooking'] = 'Always book';
$string['bookotheroptionsnooverbooking'] = 'Only book if seats are available';
$string['bookotheroptionsselect'] = 'Book into other booking options as well';
$string['bookotherusers'] = 'Book other users';
$string['bookotherusersavailability'] = 'Availability conditions when booking other users';
$string['bookotherusersavailability:block'] = 'Block booking if availability conditions are not met';
$string['bookotherusersavailability:ignore'] = 'Ignore availability conditions';
$string['bookotherusersavailability:warn'] = 'Show a warning that needs to be confirmed';
$string['bookotherusersavailability_desc'] = 'Choose how the "Book other users" page handles availability conditions of a booking option which selected users do not meet. By default, availability conditions are ignored when booking other users.';
$string['bookotherusersavailabilityblocked'] = 'The following users were not booked because they do not meet the availability conditions of this booking option: {$a}';
$string['bookotherusersavailabilitybookanyway'] = 'Book anyway';
$string['bookotherusersavailabilitywarning'] = 'The following users do not meet the availability conditions of this booking option:';
$string['bookotherusersavailabilitywarningconfirm'] = 'Do you want to book the selected users anyway?';
$string['bookotheruserslimit'] = 'Max. number of users a teacher assigned to the option can book';
$string['booktootherbooking'] = 'Book users to other booking option';
$string['bookusers'] = 'For Import, to book users directly';
$string['bookuserswithoutcompletedactivity'] = "Book users without completed activity";
$string['bookwithcredit'] = '{$a} credit';
$string['bookwithcreditperslot'] = '{$a} credit per slot';
$string['bookwithcredits'] = '{$a} credits';
$string['bookwithcreditsactive'] = "Book with credits";
$string['bookwithcreditsactive_desc'] = "Users with credits can book directly without paying a price.";
$string['bookwithcreditsperslot'] = '{$a} credits per slot';
$string['bookwithcreditsprofilefield'] = "User profile field for credits";
$string['bookwithcreditsprofilefield_desc'] = "To use this functionality, please define a user profile field where credits are stored.
<span class='text-danger'><b>Be careful:</b> You should create this field in a way that your users can't set a credit themselves.</span>";
$string['bookwithcreditsprofilefieldoff'] = 'Do not show';
$string['bopathtoscript'] = "Path to rest script";
$string['bosecrettoken'] = "Secret token";
$string['bosslverify'] = "Verify SSL certificate";
$string['bosslverify_desc'] = "Verify the target's TLS certificate (recommended for external HTTPS endpoints).";
$string['bstcourse'] = 'Course';
$string['bstcoursestarttime'] = 'Date / Time';
$string['bstinstitution'] = 'Institution';
$string['bstlink'] = 'Show';
$string['bstlocation'] = 'Location';
$string['bstmanageresponses'] = 'Manage bookings';
$string['bstparticipants'] = 'Participants';
$string['bstteacher'] = 'Teacher(s)';
$string['bsttext'] = 'Booking option';
$string['bstwaitinglist'] = 'On waiting list';
$string['btnbooknowname'] = 'Name of button: Book now';
$string['btncacname'] = 'Name of button: Confirm activity completion';
$string['btncancelname'] = 'Name of button: Cancel booking';
$string['btnviewavailable'] = "View available options";
$string['bulkcheckactive'] = 'Check this rule for bulk sending';
$string['bulkcheckactive_help'] = 'Postpone the mails of this rule and stop them if an unusual number of them is about to go out at once. The mails are then parked until someone sends or deletes them. How long the sending is postponed, and over how long the sends are counted, is the same for every rule and is set in the plugin settings.';
$string['bulkcheckactive_label'] = 'Stop the mails of this rule when too many go out at once';
$string['bulkcheckblockedbody'] = 'The rule "{$a->rule}" was about to send {$a->count} mails. That is more than the configured limit of {$a->limit} per {$a->period}, so none of them were sent. They are parked and wait for a decision: {$a->link}';
$string['bulkcheckblockedsubject'] = 'Bulk send blocked: {$a->rule}';
$string['bulkcheckdelay'] = 'Bulk send check: delay';
$string['bulkcheckdelay_desc'] = 'How long a checked mail is held back so that the rest of its burst can pile up before anything is sent. A booking rule queues its whole burst in one go, so this only has to cover that plus one cron run: two minutes suit most sites. Raise it on a site where one rule can mail more than a few thousand people at once. A burst that takes longer than this to queue, or a delay of zero, lets at most the limit through before the rest is stopped.';
$string['bulkcheckdeletedoption'] = 'deleted booking option #{$a}';
$string['bulkcheckdeletedrule'] = 'deleted rule #{$a}';
$string['bulkcheckdismissall'] = 'Delete all {$a}';
$string['bulkcheckdismissallbody'] = 'Every parked mail of this list is deleted and never sent - not only the ones on screen. The filter and the search are ignored.';
$string['bulkcheckdismissbody'] = 'These mails will never be sent: <br> "{$a->data}"';
$string['bulkcheckdismissed'] = '{$a} mail(s) were given up on. They are never sent.';
$string['bulkcheckdismissselected'] = 'Delete selected';
$string['bulkcheckdismisssubmit'] = 'Delete them';
$string['bulkcheckdismisstitle'] = 'Give up on these parked mails?';
$string['bulkcheckduecolumn'] = 'Due';
$string['bulkcheckemailcolumn'] = 'E-mail';
$string['bulkcheckenabled'] = 'Check rule mails for bulk sending';
$string['bulkcheckenabled_desc'] = 'Postpone the mails of booking rules that are configured for the bulk send check and stop them when an unusual number of them is about to go out at once. The stopped mails wait for a manual release and the configured users are informed. Only mails sent by booking rules are checked; messages sent by hand, poll links and waiting list mails are not. While this is switched off all rule mails are sent straight away.';
$string['bulkchecklimit'] = 'Sends allowed per period';
$string['bulkchecknotifyusers'] = 'Who is told about a blocked bulk send';
$string['bulkchecknotifyusers_desc'] = 'These users get the alert when a burst is blocked, and the daily reminder while mails stay parked. Leave empty to tell all site administrators.';
$string['bulkcheckoldestcolumn'] = 'Waiting';
$string['bulkcheckoptioncolumn'] = 'Booking option';
$string['bulkcheckparked'] = 'Parked rule mails';
$string['bulkcheckparkeddescription'] = 'Send or delete the mails that the bulk send check stopped';
$string['bulkcheckparkedintro'] = 'These mails were stopped because too many of them were about to go out at once. Tick the ones that should go out after all and send them, or deal with the whole list in one go. A released mail is checked again before it is sent: if its rule was changed or deleted in the meantime, it is not sent.';
$string['bulkcheckparkedwarning'] = '{$a} mail(s) are parked by the bulk send check and wait for a decision.';
$string['bulkcheckperiod'] = 'Bulk send check: period';
$string['bulkcheckperiod_desc'] = 'The stretch of time the sends of one rule are counted over. Go past the limit within it and the whole burst is parked instead of sent.';
$string['bulkcheckreleaseall'] = 'Send all {$a}';
$string['bulkcheckreleaseallbody'] = 'Every parked mail of this list is sent - not only the ones on screen. The filter and the search are ignored. Mails whose rule was changed or deleted in the meantime are not sent.';
$string['bulkcheckreleasebody'] = 'These mails will be sent: <br> "{$a->data}"';
$string['bulkcheckreleasequeued'] = '{$a} mail(s) queued. They go out with the next cron run.';
$string['bulkcheckreleasesubmit'] = 'Send them';
$string['bulkcheckreleasetitle'] = 'Send these parked mails after all?';
$string['bulkcheckreminderbody'] = '{$a->total} mail(s) in {$a->bursts} burst(s) are still parked and have not been sent. Release them if they should go out after all, or delete them to stop this reminder.';
$string['bulkcheckreminderline'] = '{$a->rule} (rule {$a->ruleid}): {$a->parked} parked, waiting {$a->waiting}';
$string['bulkcheckremindersubject'] = '{$a->total} rule mail(s) still parked';
$string['bulkcheckrulecolumn'] = 'Rule';
$string['bulkcheckscopedintro'] = 'Only the parked mails of the rule "{$a}" are listed, and the two buttons that act on everything act on that rule alone.';
$string['bulkchecksendselected'] = 'Send selected';
$string['bulkcheckshowallrules'] = 'Show every parked mail';
$string['bulkcheckusercolumn'] = 'Recipient';
$string['bulkcheckwaiting'] = 'for {$a}';
$string['bulkoperations'] = 'Show list of bookingoptions to enable bulk operations';
$string['bulkoperationsbutton'] = 'Load field to edit all selected booking options';
$string['bulkoperationsheader'] = 'Update data for selected bookingoption(s)';
$string['bulkoperationspro'] = 'Bulk Operations (PRO)';
$string['bulkoperationsqueued'] = 'The changes to {$a} booking option(s) will be applied in the background. This may take a while.';
$string['bulkoperationstab'] = 'Bulk operations';
$string['cachedef_bookedusertable'] = 'Booked users table (cache)';
$string['cachedef_bookinganswers'] = 'Bookinganswers (Cache)';
$string['cachedef_bookinghistorytable'] = 'Booking history table (Cache)';
$string['cachedef_bookingoptions'] = 'Booking options (cache)';
$string['cachedef_bookingoptionsanswers'] = 'Booking options answers (cache)';
$string['cachedef_bookingoptionsettings'] = 'Booking option settings (cache)';
$string['cachedef_bookingoptionstable'] = 'Tables of booking options with hashed sql queries (cache)';
$string['cachedef_bulkcheckconfig'] = 'Bulk send check: configuration (cache)';
$string['cachedef_bulkcheckmails'] = 'Bulk send check: parked mails (cache)';
$string['cachedef_cachedautocreatecategorymap'] = 'Course categories linked to booking instances (cache)';
$string['cachedef_cachedbookinginstances'] = 'Booking instances (cache)';
$string['cachedef_cachedpricecategories'] = 'Booking price categories (cache)';
$string['cachedef_cachedprices'] = 'Prices in booking (cache)';
$string['cachedef_cachedsemesters'] = 'Semesters (cache)';
$string['cachedef_cachedteachersjournal'] = 'Teaches journal (Cache)';
$string['cachedef_competenciesshortnamescache'] = 'Competencies shortnames (Cache)';
$string['cachedef_conditionforms'] = 'Condition Forms (Cache)';
$string['cachedef_confirmbooking'] = 'Booking confirmed (Cache)';
$string['cachedef_customfields'] = 'Custom fields (Cache)';
$string['cachedef_customformuserdata'] = 'Custom form user data (Cache)';
$string['cachedef_electivebookingorder'] = 'Elective booking order (Cache)';
$string['cachedef_eventlogtable'] = 'Event log table (Cache)';
$string['cachedef_mybookingoptionstable'] = 'My bookingoptions table (Cache)';
$string['cachedef_scheduledmailscache'] = 'Scheduled e-mails (cache)';
$string['cachedef_slotrulepricesbyoption'] = 'Slot rule prices by option (cache)';
$string['cachedef_slotrulesbyoption'] = 'Slot rules by option (cache)';
$string['cachedef_sqlfilterrelevance'] = 'Referenced values of SQL availability filter conditions (cache)';
$string['cachedef_subbookingforms'] = 'Subbooking Forms (Cache)';
$string['cachedef_syncrulecourses'] = 'Courses with a course enrolment synchronization (cache)';
$string['cachedef_syncrules'] = 'Synchronization Rules (Cache)';
$string['cachedef_trialnonce'] = 'Trial nonce (cache)';
$string['cachedef_usercompetenciescache'] = 'User competencies (Cache)';
$string['cachedef_usercoursestate'] = 'User course state: enrolments and completions (Cache)';
$string['cachedef_usercoursestaterequest'] = 'User course state, request layer (Cache)';
$string['cachedef_userpurchases'] = 'Prices paid by users for booking options (Cache)';
$string['cachereport'] = 'Booking: Cache report';
$string['cachereportactioncheckcron'] = 'Check that cron and adhoc tasks are running on this site.';
$string['cachereportactioncontactwb'] = 'Please contact Wunderbyte to analyse this.';
$string['cachereportactionredis'] = 'Consider mapping the affected cache definitions to a Redis store with maxmemory and an allkeys-lru eviction policy, and contact Wunderbyte.';
$string['cachereportdaybucket'] = 'Recorded day bucket of the booking time filter';
$string['cachereportdistinctstems'] = 'Distinct cache key stems in the sample';
$string['cachereportfilteractive'] = 'SQL availability filter active';
$string['cachereportfindingentrysizecritical'] = 'Very large cache objects are being stored (mean entry size {$a}).';
$string['cachereportfindingentrysizeok'] = 'Cache entry sizes are unremarkable (largest mean entry size {$a}).';
$string['cachereportfindingentrysizewarning'] = 'Large cache objects are being stored (mean entry size {$a}).';
$string['cachereportfindingkeysharingcritical'] = 'Nearly every sampled user produces their own cache entries ({$a} distinct key stems). The caches will grow with the number of users.';
$string['cachereportfindingkeysharingok'] = 'Cache keys are shared well between users ({$a} distinct key stems).';
$string['cachereportfindingkeysharingwarning'] = 'Cache keys are only partially shared between users ({$a} distinct key stems).';
$string['cachereportfindingquerytimecritical'] = 'The filtered options query is very slow ({$a} ms).';
$string['cachereportfindingquerytimeok'] = 'The filtered options query is fast ({$a} ms).';
$string['cachereportfindingquerytimewarning'] = 'The filtered options query is getting slow ({$a} ms).';
$string['cachereportfindingrolloverok'] = 'The daily cleanup of the dated table caches is up to date.';
$string['cachereportfindingrolloverwarning'] = 'The daily cleanup of the dated table caches seems to lag behind (recorded day bucket {$a->bucket}, pending purge tasks {$a->tasks}).';
$string['cachereportfindingtotalsizecritical'] = 'The affected cache definitions are very large in total ({$a}).';
$string['cachereportfindingtotalsizeok'] = 'The total size of the affected cache definitions is unremarkable ({$a}).';
$string['cachereportfindingtotalsizewarning'] = 'The affected cache definitions are getting large in total ({$a}).';
$string['cachereporthits'] = 'Cache hits';
$string['cachereportinactive'] = 'The SQL availability filter is not active, there is nothing to sample.';
$string['cachereportintro'] = 'This report measures how the booking option table caches behave on this site: how well cache keys are shared between users, how many options use the SQL availability filter, what the filter costs in query time and how large the affected cache definitions are. It is strictly read-only towards the caches and shows aggregates only.';
$string['cachereportitems'] = 'Entries';
$string['cachereportlargestinstance'] = 'Largest booking instance (options)';
$string['cachereportlogfilter'] = 'Wunderbyte table filter cache log';
$string['cachereportlogfilterdisabled'] = 'The filter cache log of local_wunderbyte_table is disabled; enable it temporarily to collect hit counts.';
$string['cachereportlogfiltersettinglink'] = 'Open the wunderbyte table settings (logfiltercaches)';
$string['cachereportmarkervalue'] = 'SQL filter marker value';
$string['cachereportmeansize'] = 'Mean entry size';
$string['cachereportnotsupported'] = 'Not supported by this store';
$string['cachereportoptioncount'] = 'Options';
$string['cachereportpendingpurgetasks'] = 'Pending dated cache purge tasks';
$string['cachereportquerytimefiltered'] = 'Options count query WITH filter (ms)';
$string['cachereportquerytimeplain'] = 'Options count query without filter (ms)';
$string['cachereportreferencedvalues'] = 'Referenced values';
$string['cachereportsampleinterpretation'] = 'A value close to the sample size means every user produces their own cache entries (the problem state); a small value means users share entries per visibility class.';
$string['cachereportsamplesize'] = 'Sample size (recently active users)';
$string['cachereportsectionconfig'] = 'Configuration';
$string['cachereportsectionfindings'] = 'Status and recommendations';
$string['cachereportsectionsample'] = 'Cache key sharing';
$string['cachereportsectionsnapshots'] = 'History (daily snapshots)';
$string['cachereportsectionstores'] = 'Cache store usage';
$string['cachereportsectiontiming'] = 'Query timing';
$string['cachereportsnapshotsempty'] = 'No snapshots recorded yet. The daily scheduled task will collect them automatically.';
$string['cachereportstatuscritical'] = 'Critical';
$string['cachereportstatusok'] = 'OK';
$string['cachereportstatuswarning'] = 'Warning';
$string['cachereporttopclasses'] = 'Largest key classes (users per key)';
$string['cachereporttotalsize'] = 'Total size';
$string['cachereportusedconditions'] = 'Conditions in use with SQL filter';
$string['cachesettings'] = 'Cache Settings';
$string['cachesettings_desc'] = 'These changes have a significant impact on performance. Please only make changes here if you know exactly what you are doing.';
$string['cacheturnoffforbookinganswers'] = 'Turn off caching of responses (user bookings)';
$string['cacheturnoffforbookinganswers_desc'] = 'This setting significantly increases the load on the database. However, if there are massive problems with the cache configuration, this setting can still be advantageous.';
$string['cacheturnoffforbookingsettings'] = 'Turn off caching of booking option settings';
$string['cacheturnoffforbookingsettings_desc'] = 'This setting significantly increases the load on the database. However, if there are massive problems with the cache configuration, this setting can still be advantageous.';
$string['caladdascourseevent'] = 'Add to calendar (visible only to participants of moodle course)';
$string['caladdassiteevent'] = 'Add as site event (visible to all users of the site)';
$string['calcustomdescriptions'] = 'Calendar Custom descriptions  <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['caldonotadd'] = 'Do not add to calendar';
$string['caleventdescriptionfield'] = 'Custom field for the calendar event description';
$string['caleventdescriptionfielddesc'] = 'Choose a custom field that will be used for the description in the calendar events.<br>
You can use placeholders like {title} or {description} in the custom field default (or individual values on booking option level).<br>
<span class="text-danger"><b>Be careful:</b> Make sure that you define a good <b>default value</b> for this custom field <b>BEFORE</b> editing or creating any new options.</span>';
$string['caleventtype'] = 'Calendar event visibility';
$string['callbackfunctionnotapplied'] = 'Callback function could not be applied.';
$string['callbackfunctionnotdefined'] = 'Callback function is not defined.';
$string['campaignblockbooking'] = 'Block certain booking options';
$string['campaigncustomfield'] = 'Change price or booking limit';
$string['campaigndescriptioncpvalue'] = 'Custom user profile field "{$a->cpfield}" {$a->cpoperator} "{$a->cpvalue}"';
$string['campaigndescriptionfieldvalue'] = 'Booking option field "{$a->bofieldname}" {$a->campaignfieldnameoperator} "{$a->fieldvalue}"';
$string['campaignend'] = 'End of campaign';
$string['campaignend_help'] = 'When does the campaign end?';
$string['campaignfieldname'] = 'Booking option field';
$string['campaignfieldname_help'] = 'Select the custom booking option field whose value is to be compared.';
$string['campaignfieldvalue'] = 'Value';
$string['campaignfieldvalue_help'] = 'Select the value of the field. The campaign applies to all booking options that have this value in the selected field.';
$string['campaignname'] = 'Custom name for the campaign';
$string['campaignname_help'] = 'Specify any name for the campaign - for example, "Christmas Campaign 2023" or "Easter Discount 2023".';
$string['campaignstart'] = 'Start of campaign';
$string['campaignstart_help'] = 'When does the campaign start?';
$string['campaigntype'] = 'Campaign type';
$string['cancancelbookabsolute'] = 'Set cancellation date with a fixed date';
$string['cancancelbookallow'] = 'Allow users to cancel their booking themselves';
$string['cancancelbookallow_help'] = 'If enabled, participants can cancel their booking themselves, within the cancellation conditions below.

Slot booking options: to cancel single slots (not only the whole booking), "Allow rebooking" must also be enabled in the booking option.';
$string['cancancelbookdays'] = 'Disallow users to cancel their booking n days before start. Minus means, that users can still cancel n days AFTER course start.';
$string['cancancelbookdays:bookingclosingtime'] = 'Disallow users to cancel their booking n days before <b>registration end</b> (booking closing time). Minus means, that users can still cancel n days AFTER registration end.';
$string['cancancelbookdays:bookingopeningtime'] = 'Disallow users to cancel their booking n days before <b>registration start</b> (booking opening time). Minus means, that users can still cancel n days AFTER registration start.';
$string['cancancelbookdays:coursestarttime'] = 'Disallow users to cancel their booking n days before <b>start of booking option</b> (course start time). Minus means, that users can still cancel n days AFTER registration start.';
$string['cancancelbookdays:semesterstart'] = 'Disallow users to cancel their booking n days before <b>semester</b> start. Minus means, that users can still cancel n days AFTER semester start.';
$string['cancancelbookdaysno'] = "Don't limit";
$string['cancancelbookrelative'] = 'Set cancellation date <b>relative to {$a}</b>';
$string['cancancelbookrelativedesc'] = 'Set cancellation relative to a specific date that can be defined';
$string['cancancelbooksetting'] = 'Define cancellation conditions';
$string['cancancelbooksetting_help'] = 'These settings can be overriden by more special settings in the booking options';
$string['cancancelbookunlimited'] = 'Cancellation without limits is possible.';
$string['cancel'] = 'Cancel';
$string['cancelallusers'] = 'Cancel all booked users';
$string['cancelbooking'] = 'Cancel booking';
$string['canceldateabsolute'] = 'Cancelling possible until';
$string['canceldependenton'] = 'Cancellation period dependent on';
$string['canceldependenton_desc'] = 'Choose the date that should be used as "start" for the setting
"Disallow users to cancel their booking n days before start. Minus means, that users can still cancel n
days AFTER course start.".<br>
This will also set the <i>service period</i> of courses in shopping cart accordingly (if shopping cart is installed). This also affects installment payments. You can take out the semester in the Dates section of a booking option, if you want to use the coursestart instead of the semesterstart.';
$string['cancelical'] = 'Cancel calendar event(s)';
$string['cancellation'] = 'Cancellation';
$string['cancellationsettings'] = 'Cancellation settings <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['cancelmyself'] = 'Undo my booking';
$string['canceloption'] = "Cancel boooking option";
$string['canceloption_desc'] = "Canceling a boooking option means that it is no longer bookabel, but it is still shown in list.";
$string['cancelreason'] = "Reason for cancellation of this booking option";
$string['cancelsign'] = '<i class="fa fa-ban" aria-hidden="true"></i>';
$string['cancelthisbookingoption'] = "Cancel this booking option";
$string['canceluntil'] = 'Cancelling is only possible until certain date';
$string['canceluntilapplytopurchases'] = 'Also apply to existing purchases';
$string['canceluntilapplytopurchases_help'] = 'Users who bought this booking option via shopping cart keep the cancellation deadline that was in effect when they bought. Tick this checkbox to pass the deadline that is in effect after saving on to these existing purchases as well. Deadlines are only extended: a purchase that already has a later deadline or no deadline keeps it. Every changed purchase is logged. The checkbox applies to this one saving only and is only available to cashiers of the shopping cart.';
$string['canceluntilapplytopurchasesconfirm'] = 'Do you really want to change the cancellation deadline for all users who have already booked this booking option?<br><br>Purchases concerned: up to {$a}. Their deadline is extended to the deadline that is in effect for this booking option after saving. This also replaces deadlines that were set for single purchases. Purchases that already have a later deadline are not changed. The change is logged and can only be undone for each purchase separately.';
$string['canceluntilapplytopurchasesconfirmbutton'] = 'Save and extend deadlines';
$string['canceluntilapplytopurchasesconfirmtitle'] = 'Extend cancellation deadline of existing purchases?';
$string['canceluntilapplytopurchasesdone'] = 'The cancellation deadline of {$a->count} existing purchase(s) was extended to: {$a->date}.';
$string['canceluntilapplytopurchasesnodeadline'] = 'no deadline';
$string['canceluntilapplytopurchasesnone'] = 'No existing purchase was changed: none of them has a cancellation deadline earlier than the one in effect now ({$a->date}).';
$string['canceluntilapplytopurchasesnopermission'] = 'Only cashiers of the shopping cart can change the cancellation deadline of existing purchases.';
$string['canceluntilapplytopurchasesnotconfirmed'] = 'The change of the cancellation deadline of existing purchases was not confirmed. Save again and confirm the dialog, or untick this checkbox.';
$string['cannotremovesubscriber'] = 'You have to remove the activity completion prior to cancel the booking. Booking was not cancelled!';
$string['cardoptionviewcustomfields'] = 'Show customfields in the card on the details page';
$string['cardoptionviewcustomfieldsdesc'] = 'Select the booking option customfields that you want to be shown in the card on the details page of a booking option. To change the order of the customfields, you can just change the order of the customfields <a href="/mod/booking/customfield.php" target="_blank">here</a>';
$string['categories'] = 'Categories';
$string['category'] = 'Category';
$string['categoryheader'] = '[DEPRECATED] Category';
$string['categoryname'] = 'Category name';
$string['cdo:bookingclosingtime'] = 'Booking registration end (bookingclosingtime)';
$string['cdo:bookingopeningtime'] = 'Booking registration start (bookingopeningtime)';
$string['cdo:buttoncolor:danger'] = 'Danger (red)';
$string['cdo:buttoncolor:primary'] = 'Primary (blue)';
$string['cdo:buttoncolor:secondary'] = 'Secondary (grey)';
$string['cdo:buttoncolor:success'] = 'Success (green)';
$string['cdo:buttoncolor:warning'] = 'Warning (yellow)';
$string['cdo:coursestarttime'] = 'Start of the booking option (coursestarttime)';
$string['cdo:semesterstart'] = 'Semester start';
$string['certificate'] = 'Certificate';
$string['certificateaction'] = 'Action';
$string['certificateaction_none'] = 'No action (use only as building block of a combination)';
$string['certificatebookingnotes'] = 'Notes on the booking';
$string['certificatecode'] = 'Code of certificate';
$string['certificatecolheader'] = 'Latest certificate';
$string['certificatecondition'] = 'Condition';
$string['certificateconditionbadgealsobuildingblock'] = 'Also used as building block';
$string['certificateconditionbadgebuildingblock'] = 'Building block';
$string['certificateconditionbadgecombination'] = 'Combination';
$string['certificateconditionbuildingblocks'] = 'Building blocks';
$string['certificateconditioncontextmismatch'] = 'References a condition of another context';
$string['certificateconditionisactive'] = 'Condition is active and applied';
$string['certificateconditionisnotactive'] = 'Condition is inactive';
$string['certificateconditionname'] = 'Name of the Condition';
$string['certificateconditions'] = 'Certificate Conditions';
$string['certificateconditionsettings'] = 'Settings for Certificate Conditions';
$string['certificateconditionsettingsdesc'] = 'Settings that apply to the <a href="{$a}">Certificate Conditions feature</a>.';
$string['certificateconditionsnootherfound'] = 'No certificate conditions found in other contexts.';
$string['certificateconditionsoptionheading'] = 'Certificate conditions for this booking option';
$string['certificateconditionsoptionlink'] = 'Open certificate conditions';
$string['certificateconditionsoptionnone'] = 'This booking option is currently not targeted by any certificate condition.';
$string['certificateconditionsothercontextheading'] = 'Certificate conditions in other contexts';
$string['certificateconditionswithbadge'] = 'Certificate Conditions <span class="badge bg-success text-light"><i class="fa fa-certificate" aria-hidden="true"></i> PRO</span>';
$string['certificateconditionunused'] = 'Not used in any combination';
$string['certificateconditionusedin'] = 'Used in';
$string['certificateexpirationdate'] = 'Expiration date';
$string['certificatefilter'] = 'Filter';
$string['certificatefilternorestriction'] = 'No restriction';
$string['certificateheader'] = 'Moodle certificate';
$string['certificateissued'] = 'Certificate issued';
$string['certificateissuedate'] = 'Issue date';
$string['certificateissueddesc'] = 'User with ID {$a->userid} issued a certificate (ID {$a->objectid}) to user with ID {$a->relateduserid}.';
$string['certificatemanualtrigger'] = 'Manual certificate trigger only';
$string['certificatemanualtrigger_desc'] = 'If enabled, certificates are not created automatically and can only be triggered manually.';
$string['certificatemodalheader'] = 'Certificates of {$a}';
$string['certificatenotactive'] = 'Certificate not active';
$string['certificatenotapplyforusers'] = 'No certificates were generated.';
$string['certificateon'] = 'Activate certificate creation <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['certificateon_desc'] = 'Enable this setting if you want to issue certificates for the completion of booking options.';
$string['certificateoptions'] = 'Certificate options';
$string['certificateoptions_desc'] = 'Choose which certificate feature should be used.';
$string['certificaterequiredoptionsmode'] = 'Only one of the selected options needs to be completed';
$string['certificaterequiredoptionsmode_help'] = 'If this checkbox is checked, only ONE of the selected options needs to be completed for the certificate to be issued. If unchecked (default), ALL selected options must be completed.';
$string['certificaterequiresall'] = 'All selected options must be completed';
$string['certificaterequiresone'] = 'Check this box if only one option needs to be completed';
$string['certificaterequiresotheroptions'] = 'Requires completion of these other booking options:';
$string['certificaterequiresotheroptions_help'] = 'Select booking options that must be completed before a certificate can be issued for this booking option.';
$string['certificatesissued'] = 'Issued certificates';
$string['certificatestartdate'] = 'Date booked';
$string['certificatestriggered'] = 'Creation of certificates triggered';
$string['certificateurl'] = 'Certificate URL';
$string['certificatewithexpiration'] = 'Expires: {$a}';
$string['certificatewithoutexpiration'] = 'No expiration date';
$string['cfcostcenter'] = "Custom booking option field for cost center";
$string['cfcostcenter_desc'] = "If you use cost centers, you have to specify which custom
booking option field is used to store the cost center.";
$string['cfgsignin'] = 'Sign-In Sheet Configuration';
$string['cfgsignin_desc'] = 'Configure the sign-in sheet settings';
$string['changedescriptionfield'] = 'Display a custom booking option field instead of the booking description';
$string['changedescriptionfield_desc'] = 'Displays the content of the selected custom booking option field of the booking option instead of the booking option description. If no field is selected, the booking option description will be shown.';
$string['changeinfoadded'] = ' has been added:';
$string['changeinfocfadded'] = 'A field has been added:';
$string['changeinfocfchanged'] = 'A field has changed:';
$string['changeinfocfdeleted'] = 'A field has been deleted:';
$string['changeinfochanged'] = '{$a} has/have changed';
$string['changeinfodeleted'] = ' has been deleted:';
$string['changeinfosessionadded'] = 'A session has been added:';
$string['changeinfosessiondeleted'] = 'A session has been deleted:';
$string['changenew'] = '[NEW] ';
$string['changeold'] = '[DELETED] ';
$string['changepresencestatus'] = 'Change presence status';
$string['changes'] = "Changes made in bookingoption (for rule listening to bookingoption_updated)";
$string['changesemester'] = 'Reset and create dates';
$string['changesemester:warning'] = '<strong>Be careful:</strong> By clicking "Save changes" all dates in <strong>{$a}</strong> will be deleted
and be replaced with dates of the chosen semester.';
$string['changesemesteradhoctaskstarted'] = 'Success. The dates for this booking instance will be re-generated the next time CRON is running. This may take several minutes.';
$string['changesinentity'] = '{$a->name} (ID: {$a->id})';
$string['changesinexpirydateabsolute'] = 'Certificate: an absolute value of expiration date';
$string['changesinexpirydaterelative'] = 'Certificate: a relative value of expiration date';
$string['changesinexpirydatetype'] = 'Certificate: the type of expiration date';
$string['changesplaceholdertext'] = 'Inserts a summary of the changes made to the booking option (only available for rules listening to the "booking option updated" event).';
$string['changetemplate'] = 'Change template';
$string['checkbox'] = "Checkbox";
$string['checkdelimiter'] = 'Check if data is separated via the selected symbol.';
$string['checkdelimiteroremptycontent'] = 'Check if data is given and separated via the selected symbol.';
$string['checkedanswersdeleted'] = 'The selected bookings were deleted successfully.';
$string['checklistdaten'] = 'Dates';
$string['checklistdownload'] = 'Download checklist';
$string['checklistfirstcourseday'] = 'First Course Day:';
$string['checklisthtml'] = 'Checklist template';
$string['checklisthtmldescription'] = 'You can use the following placeholders in your template:<br>
<b>General placeholders:</b><br>
[[booking_id]], [[booking_text]], [[max_answers]], [[institution]], [[location]], [[coursestarttime]], [[courseendtime]], [[description]], [[address]], [[teachers]], [[titleprefix]], [[dayofweektime]], [[annotation]], [[courseid]], [[course_url]], [[option_times]], [[contact]], [[dates]]<br>
These placeholders will be replaced with the corresponding data from the booking option. Use only basic HTML that is supported by TCPDF, as CSS capabilities are limited. For a basic list layout, you can use simple HTML tags like <code>&lt;ul&gt;</code> and <code>&lt;li&gt;</code> to structure your content. Ensure URLs, dates, and other dynamic content are correctly formatted for readability.';
$string['checklistpreparation'] = 'Preparation';
$string['checklistraum'] = 'Room';
$string['checklistreferentin'] = 'Instructor';
$string['checklistseminarabschluss'] = 'Seminar Conclusion';
$string['checklisttwoweeksprior'] = '2 Weeks Before the Start of the Seminar';
$string['checkoutidentifier'] = "Ordernumber";
$string['choose...'] = 'Choose...';
$string['choosedifferentvalue'] = 'Choose different value than in first field';
$string['choosepdftitle'] = 'Select a title for the sign-in sheet';
$string['chooseperiod'] = 'Select time period';
$string['chooseperiod_help'] = 'Select a time period within to create the date series.';
$string['choosesemester'] = "Choose semester";
$string['choosesemester_help'] = "Choose the semester for which the holiday(s) should be created.";
$string['choosesession'] = 'Choose date (session)...';
$string['choosetags'] = 'Choose tags';
$string['choosetags_desc'] = 'Courses marked with these tags can be used as templates. If a booking option is linked to such a template, a copy of the template course will be automatically created upon first saving.';
$string['chooseusers'] = 'Choose users';
$string['circumventavailabilityconditions'] = 'Circumvent availabilty restrictions';
$string['circumventavailabilityconditions_desc'] = 'If this setting is enabled, restrictions of booking options that depend on user profile fields can be bypassed.
When users visit the "optionview.php" page once with the correct parameters, the booking option can become bookable for them despite these restrictions.
Required parameter is <b>cvfield=userprofileshortname_desiredvalue</b>, and optionally <b>cvpwd=password</b>.
The bypass of the restriction is specific to each booking instance and only applies to the instance for which "optionview" was last called with the "cvfield" parameter.';
$string['circumventpassword'] = 'Password to circumvent the restrictions. Leave empty if no password should be required.';
$string['classicview'] = 'Classic view';
$string['cli:backfillusercalendarevents:alreadyqueued'] = 'A backfill of the personal calendar events is already queued or running. Nothing to do.';
$string['cli:backfillusercalendarevents:help'] = 'Create the personal calendar events that are missing for future sessions of booked users (see the setting "Dont add personal calendar events").

Options:
  --run       Run the task chain in this process until it is done (default: only queue it, cron does the work).
  --dry-run   Report the number of missing events per booking option, write nothing.
  -h, --help  Print this help.';
$string['cli:backfillusercalendarevents:queued'] = 'The backfill of the personal calendar events has been queued as an adhoc task.';
$string['cli:backfillusercalendarevents:settingison'] = 'The setting "Dont add personal calendar events" is on. Switch it off first, the events would only be missing again.';
$string['close'] = 'Close';
$string['closed'] = 'Booking closed';
$string['cohort'] = 'Cohort';
$string['cohorts'] = 'Cohort(s)';
$string['collapsedescriptionmaxlength'] = 'Collapse descriptions (max. length)';
$string['collapsedescriptionmaxlength_desc'] = 'Enter the maximum length of characters of a description. Descriptions having more characters will be collapsed.';
$string['collapsedescriptionoff'] = 'Do not collapse descriptions';
$string['collapseshowsettings'] = "Collapse 'show dates' with more than x dates.";
$string['collapseshowsettings_desc'] = "To avoid a messy view with too many dates, a lower limit for collapsed dates can be defined here.";
$string['comments'] = 'Comments';
$string['competencies'] = 'Competencies';
$string['competenciesheader'] = ' <i class="fa fa-line-chart" aria-hidden="true"></i>&nbsp;Competencies';
$string['competencychoose'] = 'Choose competencies of this booking option';
$string['competencynonefound'] = 'No competencies defined yet';
$string['completed'] = 'Completed';
$string['completedcomments'] = 'Only with completed activity';
$string['completeddate'] = 'Completion date';
$string['completeddatecertificate'] = 'Completion date';
$string['completedratings'] = 'Only with completed activity';
$string['completionchanged'] = 'Update of completion status';
$string['completionchangedhistory'] = 'The completion status was changed from "{$a->completionold}" zu "{$a->completionnew}" geändert';
$string['completionmodule'] = 'Upon completion of the selected course activity, enable bulk deletion of user bookings';
$string['completionmodule_help'] = 'Display bulk deletion button for booking answers, if another course module has been completed. The bookings of users will be deleted with a click of a button on the report page! Only activities with completion enabled can be selected from the list.';
$string['completionoptioncompletedcminfo'] = 'Get marked as completed in at least {$a} booking options (by teacher, manager or admin).';
$string['condition:cohort'] = 'Cohort';
$string['condition:profilefieldcurrentuser'] = 'Current user';
$string['condition:supervisor'] = 'Supervisor is current user';
$string['condition:withinpastxyears'] = 'Is within the past X years';
$string['condition_bookingoption'] = 'Booking option';
$string['condition_bookingoption_optionid'] = 'Booking option ID';
$string['condition_bookingoption_requiredcount'] = 'Required completed options count';
$string['condition_combination'] = 'Combination of conditions (AND / OR)';
$string['condition_combination_and'] = 'AND';
$string['condition_combination_conditionids'] = 'Conditions';
$string['condition_combination_group'] = 'Group {$a}';
$string['condition_combination_groupnotused'] = 'Not used';
$string['condition_combination_groupoperator'] = 'Combine the conditions of this group with';
$string['condition_combination_hint'] = 'Select saved conditions as building blocks. Only conditions of the same context can be used: global conditions for a global combination, the conditions of this booking instance for a combination of the instance. Conditions that only serve as building blocks can be saved with the action "No action". Within a group the conditions are combined with the operator of the group, the groups are combined with the operator chosen above. A combination cannot be a building block of another combination.';
$string['condition_combination_noleaves'] = 'There are no conditions in this context that could be used as building blocks. Create them here first (e.g. with the action "No action"), then set up the combination.';
$string['condition_combination_operator'] = 'Combine the groups with';
$string['condition_combination_or'] = 'OR';
$string['condition_combination_strictorder'] = 'Groups must be completed in order';
$string['condition_combination_strictorder_help'] = 'If enabled, the groups must be completed one after the other: a completed booking option only counts for a group if it was completed at the time the previous group became complete, or later. Earlier completions do not count for later groups. Within a group the order does not matter. Completing an option again (after it was set to not completed) moves it to the current time. Only available when the groups are combined with AND.';
$string['condition_combination_strictordershort'] = 'in order';
$string['condition_combination_uniqueleaves'] = 'Each building block counts only once';
$string['condition_combination_uniqueleaves_help'] = 'If enabled, a condition that already counted for a fulfilled group is skipped in all later groups of this combination. Use it when the building blocks stand for courses with several dates (one condition per course with all its dates) and "one more" has to mean another course. Unlike "Each completed booking option counts only once", which works per booking option, another date of the same course does not count again.';
$string['condition_combination_uniqueleavesshort'] = 'each building block counts once';
$string['condition_combination_uniqueoptions'] = 'Each completed booking option counts only once';
$string['condition_combination_uniqueoptions_help'] = 'If enabled, a booking option that was already counted for one condition cannot be counted again for another condition of this combination. Example: "1 option of instance A" in group 1 and "1 option of instance A" in group 2 then require two different completed options of instance A.';
$string['condition_combination_uniqueoptionsshort'] = 'each option counts once';
$string['condition_description_bookingoption'] = '{$a->required} of {$a->total} selected booking options';
$string['condition_description_instance'] = '{$a->required} option(s) of booking instance "{$a->name}"';
$string['condition_description_taggedoptions'] = '{$a->required} of {$a->total} tagged booking options';
$string['condition_instance'] = 'Booking instance options';
$string['condition_instance_bookingid'] = 'Booking instance';
$string['condition_instance_requiredcount'] = 'Required completed options count';
$string['condition_taggedoptions'] = 'Tagged options';
$string['condition_taggedoptions_requiredcount'] = 'Required completed options count';
$string['conditionselectbookingmanager'] = 'Select booking manager.';
$string['conditionselectbookingmanager_desc'] = 'Booking manager as definied in the settings of the module booking instance.';
$string['conditionselectresponsiblecontactinbo_desc'] = 'Select responsible contact(s) of the booking option.';
$string['conditionselectstudentinbo_desc'] = 'Select all students of the booking option (affected by the rule) having a certain role.';
$string['conditionselectstudentinboroles'] = 'Choose role';
$string['conditionselectteacherinbo_desc'] = 'Select the teachers of the booking option (affected by the rule).';
$string['conditionselectuserfromevent_desc'] = 'Choose a user who is somehow connected to the event';
$string['conditionselectuserfromeventtype'] = 'Choose role';
$string['conditionselectusershoppingcart_desc'] = "User with payment obligation is chosen";
$string['conditionselectusersuserids'] = "Select the users you want to target";
$string['conditionsfrozenwarning'] = '<div class="alert alert-warning" role="alert">This condition can not be selected because it is <a href="{$a}" target="_blank">frozen in the settings</a>.</div>';
$string['conditionsoverwritingbillboard'] = 'Overwrite messages about blocking reasons of bookings';
$string['conditionsoverwritingbillboard_desc'] = 'A text can be entered in the settings of the booking instance that is displayed instead of other messages on blocking reasons of bookings.';
$string['conditionssettings'] = 'Booking: Availability conditions settings';
$string['conditionssettings_desc'] = 'You can opt out of certain conditions if they are not needed. This will give you a performance boost, since the system will not check these conditions anymore during the booking process.';
$string['conditionssettingslinkdashboard'] = 'Use the <a href="{$a}" target="_blank">Availability Conditions table</a> to manage skip/freeze states and other given settings of all conditions.';
$string['conditionsskippedwarning'] = '<div class="alert alert-warning" role="alert">This condition can not be selected because it was <a href="{$a}" target="_blank">turned off (skipped) in the settings</a>.</div>';
$string['conditiontextfield'] = 'Value';
$string['conditionwarningatbottom'] = 'Show frozen condition warning below the fields';
$string['conditionwarningatbottom_desc'] = 'When enabled, the warning shown for a frozen or skipped availability condition is placed at the bottom of the condition (above the separator line) instead of above the condition\'s fields.';
$string['configurefields'] = 'Configure fields and columns';
$string['confirm:ersaverelationsforoptiondates'] = 'Some dates have a different entity than the option. I confirm that I want to overwrite them with the main entity.';
$string['confirmactivtyfrom'] = 'Confirm users activity from';
$string['confirmationdeleted'] = 'Confirmation deleted';
$string['confirmationmessagesettings'] = 'Confirmation e-mail settings';
$string['confirmationmoredate'] = '+ 1 more date';
$string['confirmationmoredates'] = '+ {$a} more dates';
$string['confirmationnextsteps'] = 'Next steps';
$string['confirmationonnotification'] = 'Open booking for notified user?';
$string['confirmationonnotificationnoopen'] = "Notifications have no effects on confirmations";
$string['confirmationonnotificationwarning'] = '<div class="alert alert-warning" role="alert">Please note that you must configure a corresponding rule for this function to work.</div>';
$string['confirmationonnotificationyesforall'] = 'Yes, for all notified users';
$string['confirmationonnotificationyesoneatatime'] = 'Yes, confirmation only for one user at a time';
$string['confirmationreservedfor'] = 'Reserved for {$a}';
$string['confirmationstepbooked'] = 'Booked';
$string['confirmationstepbookedafterpayment'] = 'Your booking is complete once you have paid.';
$string['confirmationstepcancel'] = 'Cancellation possible until';
$string['confirmationstepconfirmation'] = 'Confirmation';
$string['confirmationstepconfirmationdesc'] = 'Your booking is confirmed by the organiser. You will be notified.';
$string['confirmationstepmoveup'] = 'A place becomes available';
$string['confirmationstepmoveupdesc'] = 'You will move up automatically.';
$string['confirmationstepnextdate'] = 'Next date';
$string['confirmationsteppay'] = 'Pay';
$string['confirmationstepreserved'] = 'Place reserved';
$string['confirmationstepwaitinglist'] = 'On the waiting list';
$string['confirmationstepwaitinglistdesc'] = 'You do not need to do anything else.';
$string['confirmationticketheading'] = 'Your entry ticket';
$string['confirmationtickethint'] = 'Show this QR code at the entrance. You can also download the ticket as a PDF.';
$string['confirmationticketqralt'] = 'QR code of your entry ticket for {$a}';
$string['confirmbooking'] = 'Confirmation of this booking';
$string['confirmbookinganswer'] = 'Confirm booking answer when user notification is enabled.';
$string['confirmbookinglong'] = 'Do you really want to confirm this booking?';
$string['confirmbookingnotsaved'] = 'The confirmation could not be saved. The booking is still waiting for confirmation.';
$string['confirmbookingoffollowing'] = 'Please confirm the booking of following course';
$string['confirmbookingtitle'] = "Confirm booking";
$string['confirmcanceloption'] = "Confirm cancelation of booking option";
$string['confirmcanceloptiontitle'] = "Change the status of the booking option";
$string['confirmchangesemester'] = 'YES, I really want to delete all existing dates of <strong>{$a}</strong> and generate new ones.';
$string['confirmcustomformoverwrite'] = 'I am aware that saving will overwrite the form values entered by the user.';
$string['confirmcustomformoverwritequestion'] = 'Do you really want to overwrite the form values of this user? Click "Save" again to confirm, or cancel the dialog.';
$string['confirmdeletebookingoption'] = 'Do you really want to delete this booking option <b>{$a}</b>?';
$string['confirmed'] = 'Confirmed';
$string['confirmoptioncompletion'] = 'Toggle completion status';
$string['confirmoptioncompletionbody'] = 'The completion status of the selected bookings will be toggled:
 bookings that are not yet completed will be marked as completed and vice versa.';
$string['confirmoptioncreation'] = 'Do you want to split this booking option so that a separate booking option is created
 from each individual date of this booking option?';
$string['confirmpresence'] = "Confirm presence";
$string['confirmrecurringoption'] = 'Apply these changes to all children of this bookingoptions as well?';
$string['confirmrecurringoptionapplychanges'] = 'Apply current changes';
$string['confirmrecurringoptionerror'] = 'You can proceed with any of these options';
$string['confirmrecurringoptionoverwrite'] = 'Overwrite all settings';
$string['confirmusers'] = 'Confirm users activity';
$string['confirmuserswith'] = 'Confirm users who completed activity or received badge';
$string['connectedbooking'] = '[DEPRECATED] Connected booking';
$string['connectedbooking_help'] = 'Booking instance eligible for transferring booked users. You can define from which option within the selected booking instance and how many users you will accept.';
$string['connectedcoursefullname'] = 'Full course name';
$string['connectedcoursefullname_desc'] = 'Template for the full name of the connected Moodle course. Leave empty to keep the current behaviour. Full course names do not have to be unique.';
$string['connectedcourseidnumber'] = 'Course ID number';
$string['connectedcourseidnumber_desc'] = 'Template for the course ID number of the connected Moodle course. Leave empty to keep the current behaviour (no course ID number). Course ID numbers have to be unique: if the rendered value is already taken by another course, it is left empty instead.';
$string['connectedcoursenaming'] = 'Connected course naming <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['connectedcoursenaming_desc'] = 'Here you can define how the Moodle courses connected to a booking option are named - both when they are newly created and when they are duplicated.
Every field is a template which may contain placeholders, e.g. <code>{titlewithoutprefix}_{optionid}</code>.
Leave a field empty to keep the current behaviour for that field.
<br><br>
The most useful placeholders here are <code>{titlewithoutprefix}</code> (the booking option title without the prefix), <code>{optionid}</code> (the ID of the booking option) and <code>{instancename}</code> (the name of the booking instance). All placeholders available for mail templates can be used.
<br><br>
<b>Note:</b> Do not use <code>{title}</code> or <code>{bookingoptionname}</code> here. Both of them need a logged in user and therefore render as an empty string when a course is created or duplicated in the background, e.g. by a scheduled task. Use <code>{titlewithoutprefix}</code> instead.';
$string['connectedcourseshortname'] = 'Short course name';
$string['connectedcourseshortname_desc'] = 'Template for the short name of the connected Moodle course. Leave empty to keep the current behaviour. Short course names have to be unique: adding <code>{optionid}</code> makes them unique automatically. If the rendered value is already taken, a number is appended.';
$string['connectedcoursestillduplicating'] = 'The connected Moodle course is still being copied. The task will retry automatically.';
$string['connectedmoodlecourse'] = 'Connected Moodle course';
$string['connectedmoodlecourse_help'] = 'Choose "Create new course..." if you want a new Moodle course to be created for this booking option.';
$string['consumeatonce'] = 'All credits have to be consumed at once';
$string['consumeatonce_help'] = 'Uses can only book once, and they have to book all options in one step.';
$string['contains'] = 'contains (text)';
$string['containsinarray'] = 'user has one of these comma separated values at least partly';
$string['containsnot'] = 'does not contain (text)';
$string['containsnotinarray'] = 'user has one of these comma separated values, not even partly';
$string['containsnotplain'] = 'does not contain';
$string['containsplain'] = 'contains';
$string['coolingoffperiod'] = 'Cancellation possible after x seconds';
$string['coolingoffperiod_desc'] = 'To prevent users from canceling due to, for example, accidentally clicking the booking button too quickly, a cooling off period can be set in seconds. During this time, cancellation is not possible. Do not set more than a few seconds, as the waiting time is not explicitly shown to users.';
$string['copy'] = 'copy';
$string['copycircumventlink'] = 'Copy access link for externals';
$string['copymail'] = 'Send confirmation e-mail to booking manager';
$string['copyonlythisbookingurl'] = 'Copy this booking URL';
$string['copypollurl'] = 'Copy poll URL';
$string['copytoclipboard'] = 'Copy to clipboard: Ctrl+C, Enter';
$string['copytotemplate'] = 'Save booking option as template';
$string['copytotemplatesucesfull'] = 'Booking option was successfully saved as template.';
$string['course'] = 'Moodle course';
$string['coursecalendarurl'] = "URL for course calendar";
$string['coursecategorysync'] = 'Course category sync';
$string['coursedate'] = 'Date';
$string['coursedoesnotexist'] = 'The Coursenumber {$a} does not exist';
$string['courseduplicating'] = 'DO NOT REMOVE this item. Moodle course is being copied with next run of CRON task.';
$string['courseendtime'] = 'End time of the course';
$string['coursehidden'] = 'Hidden course';
$string['courseid'] = 'Course to subscribe to';
$string['courselink'] = "Link to course related to bookingoption";
$string['courselist'] = 'Show all the booking options of a booking instance';
$string['coursename'] = "Name of the linked course";
$string['coursepageshortinfo'] = 'If you want to book yourself for this course, click on "View available options", choose a booking option and then click on "Book now".';
$string['coursepageshortinfolbl'] = 'Short info';
$string['coursepageshortinfolbl_help'] = 'Choose a short info text to show on the course page.';
$string['courses'] = 'Courses';
$string['coursesheader'] = 'Moodle course';
$string['courseshortname'] = 'Shortname of the course';
$string['coursestart'] = 'Start';
$string['coursestarttime'] = 'Start time of the course';
$string['courseurl'] = 'Course URL';
$string['createcompetencylink'] = '<a href="{$a}" class="btn btn-outline-secondary" target="_blank" rel="noopener noreferrer">
Create new competency (in framework) </a>';
$string['created'] = 'Created';
$string['createdbywunderbyte'] = 'Booking module created by Wunderbyte GmbH';
$string['createfield'] = 'Create new dynamic dropdown field';
$string['createical'] = 'Create calendar event(s)';
$string['createnewbookingoption'] = 'New booking option';
$string['createnewbookingoptionfromtemplate'] = 'Add a new booking option from template';
$string['createnewmoodlecourse'] = 'Create new empty Moodle course';
$string['createnewmoodlecoursefromtemplate'] = 'Create new Moodle course from template';
$string['createnewmoodlecoursefromtemplate_help'] = 'Templates need to be tagged with the tag defined in settings and the current user needs to have the following capabilities on the source course:
<br>
Easiest way to achieve is to be inscribed in the template course as teacher.
<br>
moodle/course:view
moodle/backup:backupcourse
moodle/restore:restorecourse
moodle/question:add
';
$string['createnewmoodlecoursefromtemplateinfo'] = '<div class="alert alert-warning" role="alert">The Moodle course is created immediately when you save, but its content is copied from the template in the background and may take a little while to appear.</div>';
$string['createnewmoodlecoursefromtemplatewithusers'] = 'Transfer the users from the template course to the new course.';
$string['createoptionsfromoptiondate'] = 'For each option date create a new option';
$string['credits'] = 'Credits';
$string['credits_help'] = 'The number of credits which will be used by booking this option.<br>
<b>Slot booking:</b> the credits are per slot. Booking 3 slots costs 3 times this number.
The credits are taken when the booking is saved. When a slot is cancelled (by the user before the cancellation deadline, or by staff),
its credits are given back. Moving a slot to another time does not change the credits.';
$string['creditsmessage'] = 'You have {$a->creditsleft} of {$a->maxcredits} credits left.';
$string['csvfile'] = 'CSV file';
$string['currentcategory'] = 'Category of booking option';
$string['custombulkmessagesent'] = 'Custom bulk message sent (> 75% of booked users, min. 3)';
$string['customdatesbtn'] = '<i class="fa fa-plus-square"></i> Custom dates...';
$string['customfield'] = 'Custom field to be set in the booking option settings. It will then be shown in the booking option overview.';
$string['customfieldchanged'] = 'Custom field changed';
$string['customfieldconfigure'] = 'Booking: Custom booking option fields';
$string['customfielddef'] = 'Custom booking option field';
$string['customfielddesc'] = 'After adding a custom field, you can define the value for the field in the booking option settings. The value will be shown in the booking option description.';
$string['customfieldicon'] = 'Icon for {$a->name} ({$a->shortname})';
$string['customfieldicondesc'] = 'Font Awesome class of the icon to show in front of this field, e.g. <code>fa-map-marker</code>. Leave empty for no icon.';
$string['customfieldname'] = 'Field name';
$string['customfieldname_help'] = 'You can enter any field name you want. The special fieldnames
                                    <ul>
                                        <li>TeamsMeeting</li>
                                        <li>ZoomMeeting</li>
                                        <li>BigBlueButtonMeeting</li>
                                    </ul> in combination with a link in the value field will render buttons and links
                                    which are only accessible during (and shortly before) the actual meetings.';
$string['customfieldoptions'] = 'List of possible values';
$string['customfields'] = 'Custom fields';
$string['customfieldsforfilter'] = 'Custom fields that are to be displayed as filter options';
$string['customfieldsforview'] = 'Custom fields that are to be displayed for each booking option in the overview';
$string['customfieldsforview:globalhint'] = 'If no custom fields are selected here, the custom fields selected in the global setting <a href="{$a}" target="_blank">booking | customfieldsforview</a> will be shown.';
$string['customfieldsforview_desc'] = 'Selected custom booking option fields will be shown for each booking option in the booking options overview of all booking instances.
If a booking instance defines its own fields in its instance settings, only those are shown for that instance.';
$string['customfieldsforviewinstance'] = 'Custom fields that are to be displayed for the booking options of this booking instance in the overview';
$string['customfieldsforviewinstance_help'] = 'Selected custom booking option fields will be shown for each booking option in the booking options overview of this booking instance.
If no fields are selected here, the fields selected in the global plugin setting (Site administration > Plugins > Activity modules > Booking) are shown.
You can define an icon for each custom field in the plugin settings (Site administration > Plugins > Activity modules > Booking).
If no icon is configured, a default icon (puzzle piece) is used.';
$string['customfieldsplaceholdertext'] = 'Custom user profile fields & custom booking option fields can be referenced using their shortname, e.g. {myshortname}. Append "-related" to the shortname of a custom user profile field (e.g. {myshortname-related}) to insert the value of the related user of the triggering event (e.g. the user a booking was made for) instead of the user receiving the message.';
$string['customfieldtype'] = 'Field type';
$string['customfieldvalue'] = 'Value';
$string['customfieldvalue_help'] = 'You can enter any value you want (text, number or HTML).<br>
                                    If you have used one of the special field names
                                    <ul>
                                        <li>TeamsMeeting</li>
                                        <li>ZoomMeeting</li>
                                        <li>BigBlueButtonMeeting</li>
                                    </ul> then enter the complete link to the meeting session starting with https:// or http://';
$string['customform'] = "Customform";
$string['customformedited'] = 'Form values edited';
$string['customformeditedhistory'] = 'The form value "{$a->label}" was changed from "{$a->oldvalue}" to "{$a->newvalue}".';
$string['customformeditordelete'] = 'Delete this form element';
$string['customformeditorinsert'] = 'Insert a new form element below';
$string['customformeditormovedown'] = 'Move form element down';
$string['customformeditormoveup'] = 'Move form element up';
$string['customformnotchecked'] = 'You didn\'t accept yet.';
$string['customformparams_desc'] = "Use parameter that are set in the customform.";
$string['customformparamsvalue'] = "Customform parameter";
$string['customformprefillenabled'] = 'Enable custom form URL prefill';
$string['customformprefillenabled_desc'] = 'Allows prefill values via optionview URL parameters and shows prefill key hints in the custom form configuration.';
$string['customformselectoptions'] = '<div class="alert alert-info" role="alert">
<i class="fa fa-info-circle"></i>
<span><b>Values for selection can be specified like:</b> <br>
key => Display name <br>
Details and additional optional values: <br>
key (<i>Should contain no spaces or special characters</i>) => <br>
Display name (<i>As displayed to users</i>) => <br>
Maximum number of bookings (<i>Total availability shared across all users, displayed to users</i>) => <br>
Price (<i>Can be modified with the defined price category field, displayed to users</i>) => <br>
Allowed users (<i>IDs of users who have access to this option</i>) <br>
<b>Example:</b> <br>
choose => Select... <br>
singleroom => Single Room => 10 => 100 => 1,2,3,4,5 <br>
doubleroom => Double Room => 5 => student:100,expert:200,default:150 => 1,2,3,4,5
</span>
</div>';
$string['customlabelsdeprecated'] = '[DEPRECATED] Custom labels';
$string['custommessageattachment'] = 'Attachment';
$string['custommessageattachment_help'] = 'Optionally upload a file to be attached to the email. The file will be deleted immediately after all mails have been sent.';
$string['custommessagerecipients'] = 'Recipients';
$string['custommessagerecipients_help'] = 'All currently selected users are preselected. Remove users here if they should not receive the message.';
$string['custommessagesender'] = 'Sender';
$string['custommessagesent'] = 'Custom email sent';
$string['custommessagessentto'] = 'Custom emails have been sent to the following users: {$a}';
$string['customprofilefield'] = 'Custom profile field to check';
$string['customprofilefieldvalue'] = 'Custom profile field value to check';
$string['customuserprofilefield'] = "Custom user profile field";
$string['customuserprofilefield_help'] = "If you choose a value here, the price part of the camapaign will only be valid for users with the defined value in the defined custom field.";
$string['dashboardsummary'] = 'General';
$string['dashboardsummary_desc'] = 'Contains the settings and stats for the whole Moodle site';
$string['dataincomplete'] = 'Record with componentid {$a->id} is incomplete and could not be treated entirely. Check field "{$a->field}".';
$string['datasource:bookinganswers'] = 'Booking answers';
$string['datasource:bookingmessages'] = 'Booking messages sent';
$string['datasource:bookingoptions'] = 'Booking options';
$string['dateandtime'] = 'Date and time';
$string['dateerror'] = 'Wrong date in line {$a}: ';
$string['datenotset'] = 'Date not set';
$string['dateparseformat'] = 'Date parse format';
$string['dateparseformat_help'] = 'Please, use date format like specified in CSV file. Help with <a href="http://php.net/manual/en/function.date.php">this</a> resource for options.';
$string['daterange'] = 'Date range (first - last date)';
$string['dates'] = 'Dates';
$string['datesandentities'] = 'Given dates with given entities';
$string['datescompact'] = 'Dates in compact form: one line per day, times on the same day combined';
$string['datesheader'] = 'Dates';
$string['dateswithduration'] = 'Period with duration (start - end and calculated hours)';
$string['dayofweek'] = 'Weekday';
$string['dayofweektime'] = 'Day & Time';
$string['days'] = '{$a} days';
$string['daysafter'] = '{$a} day(s) after';
$string['daysbefore'] = '{$a} day(s) before';
$string['daystonotify'] = 'Number of days in advance of the event-start to notify participants';
$string['daystonotify2'] = 'Second notification before start of event to notify participants.';
$string['daystonotify_help'] = "Will work only if start and end date of option are set! 0 for disabling this functionality.";
$string['daystonotifysession'] = 'Notification n days before start';
$string['daystonotifysession_help'] = "Number of days in advance of the session start to notify participants.
Enter 0 to deactivate the e-mail notification for this session.";
$string['daystonotifysessionrulenooverride'] = 'Do not override number of days (use rule normally)';
$string['daystonotifysessionruleoverride'] = 'Number of days before start';
$string['daystonotifysessionruleoverride_help'] = 'Here you can override the number of days for the execution of the booking rule(s) for this date.';
$string['daystonotifyteachers'] = 'Number of days in advance of the event-start to notify teachers';
$string['deduction'] = 'Deduction';
$string['deductionnotpossible'] = 'All teachers were present at this date. So no deduction can be logged.';
$string['deductionreason'] = 'Reason for the deduction';
$string['defaultbookingoption'] = 'Default booking options';
$string['defaultcanceldate'] = 'Default cancel date';
$string['defaultcanceldate_desc'] = 'Define which default setting should be selected for cancellation in the booking instance.';
$string['defaultdateformat'] = 'j.n.Y H:i:s';
$string['defaultnooverlappingoncreate'] = 'Default no-overlapping handling for new booking options';
$string['defaultnooverlappingoncreate:blocking'] = 'Blocking (prevent booking when overlapping)';
$string['defaultnooverlappingoncreate:disabled'] = 'Disabled (no restriction preselected)';
$string['defaultnooverlappingoncreate:warning'] = 'Warning (show alert, allow booking)';
$string['defaultnooverlappingoncreate_desc'] = 'If set, newly created booking options in the option form will preselect the no-overlapping condition with the chosen handling mode.';
$string['defaultoptionsort'] = 'Default sorting by column';
$string['defaultpricecategoryinfoalert'] = 'The default price category always has the identifier "default" and it cannot be disabled.';
$string['defaultpricecategoryname'] = 'Default price category name';
$string['defaultpriceformula'] = "Price formula";
$string['defaultpriceformuladesc'] = "The JSON object permits the configuration of the automatic price calculation with a booking option.";
$string['defaulttemplate'] = 'Default template';
$string['defaulttemplatedesc'] = 'Default booking option template when creating a new booking option.';
$string['defaultvalue'] = 'Default price value';
$string['defaultvalue_help'] = 'Enter a default value for every price in this category. Of course, this value can be overwritten later.';
$string['definecmidforshortcode'] = "To use this shortcode, enter the id of a booking instance like this: [courselist cmid=23]";
$string['definedresponsiblecontactrole'] = 'Define role for responsible contact person of a booking option';
$string['definedresponsiblecontactrole_desc'] = 'When a responsible contact person is added to a booking option, they will be assigned the selected role in the connected Moodle course.';
$string['definedteacherrole'] = 'Teachers of booking option are assigned to this role';
$string['definedteacherrole_desc'] = 'When a teacher is added to a bookingoption, he/she will be assigned to this role in the corresponding course.';
$string['definefieldofstudy'] = 'You can show here all booking options from the whole field fo study. To make this work,
 use groups with the name of your field of study. In a course which is used in "Psychology" and "Philosophy",
 you will have two groups, named like these fields of study. Follow this scheme for all your courses.
 Now add the custom booking field with the shortname "recommendedin", where you add the comma separated
 shortcodes of those courses, in which a booking option should be recommended. If a user is subscribed
 to "philosophy", she will see all the booking options in which at least one of the "philosohpy"-courses is recommended.';
$string['delcustfield'] = 'Delete this field and all associated field settings in the booking options';
$string['delete'] = 'Delete';
$string['deleteallchildren'] = 'Delete all children of this option';
$string['deletebooking'] = 'Delete this booking';
$string['deletebookingaction'] = 'Delete this after booking action';
$string['deletebookingcampaign'] = 'Delete campaign';
$string['deletebookingcampaignconfirmtext'] = 'Do you really want to delete the following campaign?';
$string['deletebookinglong'] = 'Do you really want to delete this booking?';
$string['deletebookingrule'] = 'Delete rule';
$string['deletebookingruleconfirmtext'] = 'Do you really want to delete the following rule?';
$string['deletecategory'] = 'Delete';
$string['deletecertificatecondition'] = 'Delete certificate condition';
$string['deletecertificateconditionconfirmtext'] = 'Do you really want to delete the following certificate condition?';
$string['deletecertificateconditionusedby'] = 'This condition is used as a building block by the following combinations and will be removed from them: {$a}';
$string['deletecheckedanswersbody'] = 'Do you really want to delete the selected bookings?';
$string['deleteconditionsfrombookinganswer'] = 'Delete userdata from booking form';
$string['deletecustomfield'] = 'Delete custom field?';
$string['deletecustomfield_help'] = 'Caution: Setting this checkbox will delete the associated custom field when saving.';
$string['deleted'] = 'Deleted';
$string['deletedatafrombookinganswer'] = 'Delete userdata from booking form';
$string['deletedatafrombookingansweradhoc'] = 'Booking: Delete userdata from booking form (adhoc task)';
$string['deletedbookings'] = 'Deleted bookings';
$string['deletedbookingusermessage'] = 'Hello {$a->participant},
Your booking for {$a->title} ({$a->startdate} {$a->starttime}) has been cancelled.
';
$string['deletedbookingusersubject'] = 'Booking for {$a->title} cancelled';
$string['deletedrule'] = 'Rule deleted.';
$string['deletedtext'] = 'Cancelled booking message (enter 0 to turn off)';
$string['deletedtextmessage'] = 'Booking option has been deleted: {$a->title}
User: {$a->participant}
Title: {$a->title}
Date: {$a->startdate} {$a->starttime} - {$a->enddate} {$a->endtime}
Course: {$a->courselink}
Booking link: {$a->bookinglink}
';
$string['deletedtextsubject'] = 'Deleted booking: {$a->title} by {$a->participant}';
$string['deletedusers'] = 'Deleted users';
$string['deleteholiday'] = 'Delete holiday';
$string['deleteinfoscheckboxadmin'] = 'Delete the data provided by the user after the option has ended.';
$string['deleteinfoscheckboxadminwarning'] = '<div class="alert alert-warning style="margin-left: 200px;">
<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
<span> A corresponding <a target="_blank" href="{$a}">booking rule</a> must be configured to execute this option!</span>
</div>';
$string['deleteoptiondate'] = 'Remove date';
$string['deleteperformancemeasurement'] = 'Do you really want to delete this measurement?';
$string['deleteperformancemeasurements'] = 'Do you really want to delete all measurements of this shortcode?';
$string['deleteresponsesactivitycompletion'] = 'Delete all users with completed activity: {$a}';
$string['deleterule'] = 'Delete';
$string['deletesemester'] = 'Delete semester';
$string['deletesubcategory'] = 'Please, first delete all subcategories of this category!';
$string['deletethisbookingoption'] = 'Delete this booking option';
$string['deleteuserfrombooking'] = 'Do you really want to delete the users from the booking?';
$string['delimiterbookingoptionsfromcondition'] = '<br>';
$string['delnotification'] = 'You deleted {$a->del} of {$a->all} users. Users, that have completed activity, can\'t be deleted!';
$string['delnotificationactivitycompletion'] = 'You deleted {$a->del} of {$a->all} users. Users, that have completed activity, can\'t be deleted!';
$string['deny'] = 'Deny';
$string['denybooking'] = 'Deny';
$string['denybookinglong'] = 'Do you really want to deny this booking?';
$string['department'] = 'Department';
$string['deputiesalreadyset'] = 'Your current deputy/deputies:';
$string['description'] = 'Description';
$string['descriptionmaxlength'] = 'Maximum length of description';
$string['descriptionmaxlength_desc'] = 'The description of a booking option can\'t be longer';
$string['details'] = 'Details';
$string['disablebookingforinstance'] = 'Disable booking for all options of this instance';
$string['disablebookingusers'] = 'Disable booking of users - hide Book now button';
$string['disablecancel'] = "Disable cancellation of this booking option";
$string['disablecancelforinstance'] = "Disable cancellation for the whole booking instance.
(If you activate this, then it won't be possible to cancel any booking within this instance.)";
$string['disablepricecategory'] = 'Disable price category';
$string['disablepricecategory_help'] = 'When you disable a price category, you will not be able to use it anymore.';
$string['displayemptyprice'] = 'Display price if it is 0';
$string['displayemptyprice_desc'] = "If a booking option has prices for some price categories and not for others, you can decide if users for whom the option is free see the price 0.";
$string['displayinfoaboutrules'] = 'Display warning about the need to configure rules?';
$string['displayloginbuttonforbookingoptions'] = 'Display a button with redirect to login site for bookingoption';
$string['displayloginbuttonforbookingoptions_desc'] = 'Will be displayed for users not logged in only.';
$string['displayshoppingcarthistory'] = 'Display shoppingcart history at "my bookings"';
$string['displayshoppingcarthistory_desc'] = 'Should transactions, receipts etc. be displayed like with the shoppingcart shortname [shoppingcarthistory] on the page "My bookings" (mybookings.php)?';
$string['displaytext'] = "Display text";
$string['documentation'] = 'Booking documentation';
$string['dontaddpersonalevents'] = 'Dont add personal calendar events';
$string['dontaddpersonaleventsdesc'] = 'For each booked option and for all of its sessions, personal events are created in the moodle calendar. Suppressing them improves performance for heavy load sites. When you switch the personal events on again, a background task creates the missing events of all booked users for all future sessions.';
$string['dontapply'] = 'Don\'t apply';
$string['dontmove'] = 'Don\'t move';
$string['dontusefuction'] = 'Don\'t use this function';
$string['dontusetemplate'] = 'Don\'t use template';
$string['download'] = 'Download';
$string['downloadallresponses'] = 'Download all responses for all booking options';
$string['downloaddemofile'] = 'Download demofile';
$string['downloadusersforthisoptionods'] = 'Download users as .ods';
$string['downloadusersforthisoptionxls'] = 'Download users as .xls';
$string['doyouwanttobook'] = 'Do you want to book <b>{$a}</b>?';
$string['duedate'] = 'Duedate of installment';
$string['duplicatebookingoption'] = 'Duplicate this booking option';
$string['duplicatemoodlecourses'] = 'Duplicate Moodle course';
$string['duplicatemoodlecourses_desc'] = 'When this setting is active and you duplicate a booking option,
then the connected Moodle course will also be duplicated. This will be done with an adhoc task,
so be sure that CRON runs regularly.';
$string['duplicatename'] = 'This booking option name already exists. Please choose another one.';
$string['duplication'] = 'Duplication';
$string['duplicationrestore'] = 'Booking instances: Duplication, backup and restore';
$string['duplicationrestorebookingoptions'] = 'Include booking options <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['duplicationrestoredesc'] = 'Here you can set which information you want to include when duplicating or backing up / restoring booking instances.';
$string['duplicationrestoreentities'] = 'Include entities';
$string['duplicationrestoreoption'] = 'Booking options: Duplication settings <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['duplicationrestoreoption_desc'] = 'Special settings for the duplication of booking options.';
$string['duplicationrestoreprices'] = 'Include prices';
$string['duplicationrestorerules'] = 'Include booking rules <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['duplicationrestoresubbookings'] = 'Include subbookings <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['duplicationrestoreteachers'] = 'Include teachers';
$string['duration'] = "Duration";
$string['duration:minutes'] = 'Duration (minutes)';
$string['duration:units'] = 'Units ({$a} min)';
$string['durationforcertificate'] = '{$a->hours} hour(s) {$a->minutes} minutes';
$string['easyavailability:overbook'] = 'Even if the course is fully booked';
$string['easyavailability:selectusers'] = 'Selected users are allowed to book outside normal booking times';
$string['easyavailabilitypreviouslybooked'] = 'Easy already booked condition';
$string['easyavailabilityselectusers'] = 'Easy selected users condition';
$string['easybookingclosingtime'] = 'Easy booking closing time';
$string['easybookingopeningtime'] = 'Easy booking opening time';
$string['easytext'] = 'Easy, not changeable text';
$string['editaction'] = "Edit Action";
$string['editbookingoption'] = 'Edit booking option';
$string['editbookingoptions'] = 'Edit Bookingoptions';
$string['editcampaign'] = 'Edit campaign';
$string['editcategory'] = 'Edit';
$string['editcertificatecondition'] = 'Edit';
$string['editcustomformvalues'] = 'Edit form values';
$string['editingoptiondate'] = 'You are currently editing this session';
$string['editinstitutions'] = 'Edit institutions';
$string['editnoteinstructions'] = 'Ctrl+Enter to save, Escape to cancel';
$string['editoptionsrequirecourselogin'] = 'Course login required to edit booking options';
$string['editoptionsrequirecourselogin_desc'] = 'If enabled (default), users must be enrolled in the course (or the course must allow guest access) to open the booking option form (editoptions.php). If disabled, a site login is enough; the capability checks of the form still apply, so only teachers of the booking option or users with the required capabilities can edit it.';
$string['editoptionsreturnurl'] = 'Return page after editing without course login';
$string['editoptionsreturnurl_desc'] = 'Page (local url, e.g. /local/mypage/index.php) where teachers who are not enrolled in the course are taken after saving or cancelling the booking option form. Only used if "Course login required to edit booking options" is disabled. If empty, they return to their teacher page. Responsible contacts who are not enrolled in the course are taken to this page too if "Enrol responsible contact person to connected Moodle course" is disabled. Other users and users who are enrolled in the course are not affected.';
$string['editotherbooking'] = 'Other booking rules';
$string['editperformancemeasurement'] = 'Edit measurement of shortcode {$a}';
$string['editrule'] = "Edit";
$string['editsubbooking'] = 'Edit subbooking';
$string['edittag'] = 'Edit';
$string['editteachers'] = 'Edit';
$string['editteacherslink'] = 'Edit teachers';
$string['educationalunitinminutes'] = 'Length of an educational unit (minutes)';
$string['educationalunitinminutes_desc'] = 'Enter the length of an educational unit in minutes. It will be used to calculate the performed teaching units.';
$string['elective'] = "Elective";
$string['electivedeselectbtn'] = 'Deselect elective';
$string['electiveforcesortorder'] = 'Teacher can force sort order';
$string['electivenotbookable'] = 'Not bookable';
$string['electivesbookedsuccess'] = 'Your selected electives have been booked successfully.';
$string['electivesettings'] = 'Elective Settings';
$string['email'] = "Email";
$string['emailbody'] = 'Email body';
$string['emailrelated'] = 'E-mail address of related person (like i.e. the user the booking was made for)';
$string['emailsettings'] = 'E-mail settings <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['enable'] = 'Enable';
$string['enablecompletionmincompleted'] = 'Min. number of completed booking options';
$string['enablecompletionmincompleted_help'] = 'A user must be set to "Completed" in at least as many booking options as you specify here.
To mark users as "Completed", open the "Configure fields and columns" section (of the Booking instance) and add the "Completed" field under "Manage responses".
The users can then be marked as completed on the report page. This has to be done by teacher, manager or admin.';
$string['enablecompletionminnumber'] = 'Minimum number: ';
$string['enablefavoritestoggle'] = 'Booking favorites';
$string['enablefavoritestoggle_desc'] = 'Allow users to mark booking options as favorites. When enabled, a star icon appears on every booking option
so users can add or remove it from their personal favorites list. A dedicated "My favorites" tab can then be added to each Booking instance.
<span class="text-danger">Please remember to add the "My favorites" tab in the settings of your Booking instances after activating this feature.</span>';
$string['enddate'] = "Enddate";
$string['endtime'] = "Endtime";
$string['endtimemeasurement'] = "Measurement time";
$string['endtimenotset'] = 'End date not set';
$string['enforceorder'] = 'Enforce booking order';
$string['enforceorder_help'] = 'Users will be inscribed only once they have completed the previous booking option';
$string['enforceteacherorder'] = 'Enforce teachers order';
$string['enforceteacherorder_help'] = 'Users will not be able to define order of selected options but they will be determined by teacher';
$string['enrolementstatus'] = 'Mode of course enrolment';
$string['enrolledcomments'] = 'Only enrolled';
$string['enrolledinoptions'] = "already booked in booking options: ";
$string['enrolledratings'] = 'Only enrolled';
$string['enrolledusers'] = 'Users enrolled in course';
$string['enrollimitbysemester'] = 'Semester limits course enrolment';
$string['enrollimitbysemester_desc'] = 'If active, users of booking options with a semester are only enrolled in the connected Moodle course from semester start until semester end. If not active, the semester has no influence on the enrolment: Booked users are enrolled without time limit and keep access to the course as long as they are booked.';
$string['enrollink'] = 'Enrolment link';
$string['enrollink:0'] = 'An error occured during the enrolment';
$string['enrollink:1'] = 'You are already enrolled to this course and can access it';
$string['enrollink:2'] = 'Successfully enrolled';
$string['enrollink:3'] = 'Your enrolment link is invalid.';
$string['enrollink:4'] = 'There are no more places available in the bundle.';
$string['enrollink:5'] = 'No guestusers allowed';
$string['enrollink:6'] = 'Your registration has been completed and must still be confirmed by an authorised person.';
$string['enrollink:7'] = 'Enrolment not possible: {$a}';
$string['enrollink:8'] = 'This enrolment link is no longer valid because the booking it belongs to has been cancelled.';
$string['enrollinkreceivedfrom'] = 'Enrolment link received from';
$string['enrollinkskipconditions'] = 'Turn off specific availability conditions for enrolment links';
$string['enrollinkskipconditions_desc'] = 'Select which availability conditions should be bypassed when a user books via an enrolment link.';
$string['enrollinktriggered'] = 'Enrol link generation triggered';
$string['enrollinktriggered:description'] = 'The event as the basis for the automatic generation of an enrolment link has been triggered.';
$string['enrolmentstatus'] = 'Enrol users at course start time (Default: Not checked &rarr; enrol them immediately.)';
$string['enrolmentstatus_help'] = 'Notice: In order for automatic enrolment to work, you need to change the booking instance setting
 "Automatically enrol users" to "Yes".';
$string['enrolmultipleusers'] = 'Enrol multiple users';
$string['enrolmultipleusersformmode'] = 'Behavior of the form element "Enrol multiple users"';
$string['enrolmultipleusersformmode:alsobookmyself'] = 'The person booking for others always participates (and consumes one of the specified places)';
$string['enrolmultipleusersformmode:alsobookmyself:hint'] = 'Note: One of the specified places will be consumed by yourself.';
$string['enrolmultipleusersformmode:checkbox'] = 'The person booking for others can choose themselves if they want to participate - show checkbox (default)';
$string['enrolmultipleusersformmode:donotbookmyself'] = 'The person booking for others never participates themselves (the booking person does not consume a place)';
$string['enrolmultipleusersformmode:donotbookmyself:hint'] = 'You are not participating in the booking yourself, but are only booking for other persons. You do not consume any of the specified places.';
$string['enrolmultipleusersformmode_desc'] = 'Set the behavior of the form element "Enrol multiple users".
You\'ll find this element in the editing form of booking options under "Availability conditions" &gt; "Form needs to be filled out before booking"
&gt; Element "Enrol multiple users".';
$string['enrolusersaction:alert'] = '<div class="alert alert-info" role="alert">
<i class="fa fa-info-circle" aria-hidden="true"></i>
<span>
As <b>value</b>, enter the default number of users to be enrolled (can be changed by the user who books).
This function also refers to the selected course in the Moodle Courses area.
</span>
</div>';
$string['enroluserstowaitinglist'] = "Put booking users on waitinglist and enrol only after confirmation?";
$string['enroluserwhobookedtocourse'] = "Do you also want to book the option for yourself?";
$string['enroluserwhobookedtocoursewarning'] = "If you purchase only one seat and choose to be enrolled yourself, there will be no enrollment link created.";
$string['enternote'] = 'Enter a note...';
$string['enteruserprofilefield'] = "Select users by entering a value for custom user profile field. Attention! This targets all the users on the plattform.";
$string['entervalidurl'] = 'Please, enter a valid URL!';
$string['entities'] = 'Choose places with entities plugin';
$string['entitiesfieldname'] = 'Place(s)';
$string['entity:recipient'] = 'Recipient';
$string['entity:sender'] = 'Sender';
$string['entity:supervisor'] = 'Supervisor';
$string['entitybookinganswer'] = 'Booking answer';
$string['entitybookingmessage'] = 'Booking message';
$string['entitybookingoption'] = 'Booking option';
$string['entitydeleted'] = 'Location has been deleted';
$string['entitytreefilter'] = 'Multilevel location filter';
$string['entitytreefilter_desc'] = 'Show the location filter as a multilevel entity tree (Location → Building → Floor → Room …) instead of a flat list, so selecting a node includes all of its sub-locations. Requires the local_entities plugin. When off, the plain-text location filter is used (unchanged).';
$string['entitytreefiltershowlocationhovercard'] = '⤷ Show hover card for deep location hierarchies';
$string['entitytreefiltershowlocationhovercard_desc'] = 'For locations in a hierarchy of three or more levels, show all superordinate levels in a small card on hover/focus of the location. When disabled, only "direct parent (entity)" is shown, without a hover card.';
$string['entitytreefiltershowlocationimages'] = '⤷ Show images in the location hover card';
$string['entitytreefiltershowlocationimages_desc'] = 'For locations in a hierarchy of three or more levels, the superordinate levels are shown in a small card on hover/focus. When enabled, the entities\' images are rendered as small thumbnails inside that card.';
$string['entitytreefiltertoplevelonly'] = '⤷ Location filter: only filter by top level';
$string['entitytreefiltertoplevelonly_desc'] = 'Offer only the first (top) level of the entity tree in the location filter. Selecting an entry filters all booking options of that entire branch; the sub-levels (e.g. single rooms) are not offered as separate filter options. Only takes effect together with the multilevel location filter.';
$string['equals'] = 'has exactly this value (text or number)';
$string['equalsnot'] = 'has not exactly this value (text or number)';
$string['equalsnotplain'] = 'has not exactly this value';
$string['equalsplain'] = 'has exactly this value';
$string['error:answernotinthisoption'] = 'The booking answer (ID: {$a->answerid}) does not belong to the given booking option (ID: {$a->optionid}).';
$string['error:campaignend'] = 'Campaign end has to be after campaign start.';
$string['error:campaignstart'] = 'Campaign start has to be before campaign end.';
$string['error:chooseint'] = 'You have to enter a number here.';
$string['error:choosevalue'] = 'You have to choose a value here.';
$string['error:condition_combination_context'] = 'The context of a combination cannot be changed.';
$string['error:condition_combination_invalidleaf'] = 'One of the selected conditions cannot be used here (it does not exist, is a combination itself, is this condition, or belongs to another context).';
$string['error:condition_combination_nogroup'] = 'At least one group with at least one condition is required.';
$string['error:condition_combination_strictorderor'] = 'The order of the groups can only be enforced when the groups are combined with AND.';
$string['error:confirmthatyouaresure'] = 'Please confirm that you are sure.';
$string['error:coursecategoryvaluemissing'] = 'You need to choose a value here as it is needed as course category
for the automatically created Moodle course.';
$string['error:deactivatelegacymailtemplates'] = 'If you want to use this rule you first have to <a href="{$a}" target="_blank">deactivate legacy mail templates</a>.';
$string['error:enrolusersactionexceedscapacity'] = 'The requested number exceeds available places ({$a} left).';
$string['error:enrolusersactionnotnumeric'] = 'You have to enter a positive number.';
$string['error:entervalue'] = 'You have to enter a value here.';
$string['error:failedtosendconfirmation'] = 'The following user did not receive a confirmation mail
Booking status: {$a->status}
Participant: {$a->participant}
Booking option: {$a->title}
Date: {$a->startdate} {$a->starttime} - {$a->enddate} {$a->endtime}
Link: {$a->bookinglink}
Associated course: {$a->courselink}
';
$string['error:formcapabilitymissing'] = 'You do not have the necessary permission to edit this form. One of the capabilities mod/booking:expertoptionform or mod/booking:reducedoptionform1-5 is required, or a fallback form has to be set in the booking settings ("Fallback form for users without an option form capability"). Please contact an administrator.';
$string['error:identifierexists'] = 'Choose another identifier. This one already exists.';
$string['error:installmentdatefieldcondition'] = 'Installment date can only be selected in combination with the "Choose user who has to pay installments" condition.';
$string['error:invalidcmid'] = 'The report cannot be opened because no valid course module ID (cmid) was provided. It needs to be the cmid of a booking instance!';
$string['error:invalidredirecturl'] = 'The URL does not seem to be valid. Please contact a developer.';
$string['error:limitfactornotbetween1and2'] = 'You need to enter a value between 0 and 2, e.g. 1.2 to add 20% more bookable places.';
$string['error:missingblockinglabel'] = 'Please enter the message to show when booking is blocked.';
$string['error:missingcapability'] = 'Necessary capability is missing. Please contact an administrator.';
$string['error:missingteacherid'] = 'Error: Report cannot be loaded because of missing teacherid.';
$string['error:mustnotbeempty'] = 'Must not be empty.';
$string['error:negativevaluenotallowed'] = 'Please enter a positive value.';
$string['error:newcoursecategorycfieldmissing'] = 'You need to create a <a href="{$a->bookingcustomfieldsurl}"
 target="_blank">booking custom field</a> for new course categories first. After you have created one, make sure
 it is selected in the <a href="{$a->settingsurl}" target="_blank">Booking plugin settings</a>.';
$string['error:nocapabilityforsiteevents'] = 'You are not allowed to add booking options as site events (capability mod/booking:createcalendarsiteevents missing). Please choose "course event" or "do not add".';
$string['error:noendtagfound'] = 'End the placeholder section "{$a}" with backslash ("/").';
$string['error:nofieldchosen'] = 'You have to choose a field.';
$string['error:nooptionformprofile'] = 'You have no booking option form profile (mod/booking:expertoptionform or one of the reduced form capabilities), so saving a booking option is not possible. Please contact your administrator.';
$string['error:optionidlostinsave'] = 'Saving booking option {$a} was aborted: the option id did not survive the save pipeline (most likely a misconfigured option form profile without the id field). Nothing was saved.';
$string['error:optionnotinthisinstance'] = 'The booking option (ID: {$a->optionid}) does not belong to the given booking instance (cmid: {$a->cmid}).';
$string['error:percentageavailableplaces'] = 'You need to enter a valid percentage beween 0 and 100 (without %-sign!).';
$string['error:pricefactornotbetween0and1'] = 'You need to enter a value between 0 and 1, e.g. 0.9 to reduce prices by 10%.';
$string['error:pricemissing'] = 'Please enter a price.';
$string['error:reasonfordeduction'] = 'Enter a reason for the deduction.';
$string['error:reasonfornoteacher'] = 'Enter a reason why no teachers were present at this date.';
$string['error:reasonforsubstituteteacher'] = 'Enter a reason for the substitute teacher(s).';
$string['error:reasontoolong'] = 'Reason is too long, enter a shorter text.';
$string['error:ruleactionsendcopynotpossible'] = 'It\'s not possible to send an e-mail copy for the event you chose.';
$string['error:selectonlyonerow'] = 'Please select exactly one row for this action.';
$string['error:selflearningcourseallowsnodates'] = 'Booking options of type "{$a}" are not allowed to have dates. Please remove all dates and save again.';
$string['error:semestermissingbutcanceldependentonsemester'] = 'The setting to calculate cancellation periods from semester start is active but semester is missing!';
$string['error:slotbookingallowsnodates'] = 'For slot booking, dates are only allowed when slot type is "{$a}". Please remove all dates or switch the slot type.';
$string['error:taskalreadystarted'] = 'You have already started a task!';
$string['error:templatenamereq'] = 'You must provide either a booking option name or a template name.';
$string['error:tousepriceinstallshoppingcart'] = 'You need to install shopping cart if you want users to buy something that has a price.';
$string['error:wrongpagenumberforprebookingpage'] = 'Error: Wrong page number for pre-booking page.';
$string['error:wrongteacherid'] = 'Error: No user could be found for the provided "teacherid".';
$string['error_duplicatekey'] = 'This stored value is used more than once. Each option needs a unique value.';
$string['error_invalidshortname'] = 'The shortname may only contain lowercase letters, numbers and underscores.';
$string['error_nestedparent'] = 'Only one level of hierarchy is allowed. The selected parent is already a child, so it cannot have children of its own.';
$string['error_nofieldselected'] = 'Please choose a custom field to manage.';
$string['error_nomanageablefields'] = 'No dynamic dropdown (dynamicformat) booking custom fields were found yet. Create one below.';
$string['error_notbookingfield'] = 'The selected field is not a mod_booking option custom field.';
$string['error_notdynamicfield'] = 'The selected field is not a dynamic dropdown (dynamicformat) custom field.';
$string['error_shortnameexists'] = 'A booking custom field with this shortname already exists.';
$string['error_unknownparent'] = 'The selected parent does not exist.';
$string['errorcreationofoptionwentwrong'] = 'Error creating option.';
$string['errorduplicatepricecategoryidentifier'] = 'Price category identifiers need to be unique.';
$string['errorduplicatepricecategoryname'] = 'Price category names need to be unique.';
$string['errorduplicatepricecatsortorder'] = 'Price category sort order needs to be unique.';
$string['errorduplicatesemesteridentifier'] = 'Semester identifiers need to be unique.';
$string['errorduplicatesemestername'] = 'Semester names need to be unique.';
$string['erroremptycustomfieldname'] = 'Custom field name is not allowed to be empty.';
$string['erroremptycustomfieldvalue'] = 'Custom field value is not allowed to be empty.';
$string['erroremptypricecategoryidentifier'] = 'Price category identifier is not allowed to be empty.';
$string['erroremptypricecategoryname'] = 'Price category name is not allowed to be empty.';
$string['erroremptysemesteridentifier'] = 'Semester identifier is needed!';
$string['erroremptysemestername'] = 'Semester name is not allowed to be empty';
$string['errorholidayend'] = 'Holiday is not allowed to end before the start date.';
$string['errorholidaystart'] = 'Holiday is not allowed to start after the end date.';
$string['errorloadingtemplate'] = 'Error loading template.';
$string['errorloadinguserdata'] = 'Error loading user data.';
$string['errormultibooking'] = 'There was an ERROR when booking the electives.';
$string['errornorighttoaccessthisform'] = 'You are not allowed to access this form.';
$string['erroronsetdata'] = 'Error on set_data.';
$string['erroroptiondateend'] = 'Date end needs to be after date start.';
$string['erroroptiondatestart'] = 'Date start needs to be before date end.';
$string['errorpagination'] = 'Please enter a number bigger than 0';
$string['errorpricecategoryidentifierdefaultnotallowed'] = 'The identifier "default" is reserved for the first price category.';
$string['errorpricecategoryidentifiermustbedefault'] = 'The identifier "default" must be used for the first price category.';
$string['errorsemesterend'] = 'Semester end needs to be after semester start.';
$string['errorsemesterstart'] = 'Semester start needs to be before semester end.';
$string['errortoomanydecimals'] = 'Only 2 decimals are allowed.';
$string['errorupdateofoptionwentwrong'] = 'Error updating option.';
$string['errorusernotfound'] = 'Error: The organizer with ID "{$a}" could not be found.';
$string['ersaverelationsforoptiondates'] = 'Save entity for each date too';
$string['eventalreadyover'] = 'This event is already over.';
$string['eventbulkcheckblocked'] = 'Rule mail parked by the bulk send check';
$string['eventbulkcheckdismissed'] = 'Parked rule mails deleted';
$string['eventbulkcheckreleased'] = 'Parked rule mails released';
$string['eventdesc:bookinganswercancelled'] = 'The user "{$a->user}" cancelled "{$a->relateduser}" from "{$a->title}".';
$string['eventdesc:bookinganswercancelledself'] = 'The user "{$a->user}" cancelled "{$a->title}".';
$string['eventdesc:bookinganswercustomformconditionsdeleted'] = 'The user "{$a->user}" deleted data about the condition customform of {$a->relateduser} in bookinanswer with ID "{$a->bookinganswerid}".';
$string['eventdesc:bookinganswerupdated'] = 'The user "{$a->user}" updated "{$a->title}" in column "{$a->column}".';
$string['eventdescription'] = "Description of event";
$string['eventduration'] = 'Event duration';
$string['eventpoints'] = 'Points';
$string['eventreportviewed'] = 'Report viewed';
$string['eventselectusersuseradded'] = 'User added to "Only specific user(s) are allowed to book"';
$string['eventselectusersuserremoved'] = 'User removed from "Only specific user(s) are allowed to book" after booking';
$string['eventslist'] = 'Recent updates';
$string['eventslogtimefilter'] = 'Limit recent updates';
$string['eventslogtimefilter_desc'] = 'Only show change log entries ("Show recent updates") in the edit forms that are newer than the selected time span. Limiting this improves the loading time of the forms on large sites.';
$string['eventslogtimefilterhint'] = 'For better performance, this list only shows the updates of the last {$a->months} month(s). You can go to the <a href="{$a->url}">Booking plugin settings</a> to change this limit.';
$string['eventslogtimefiltermonths'] = 'Last {$a} month(s)';
$string['eventslogtimefilternolimit'] = 'No limit (show all)';
$string['eventteacheradded'] = 'Teacher added';
$string['eventteacherremoved'] = 'Teacher removed';
$string['eventtype'] = 'Event type';
$string['eventtype_help'] = 'You can either enter the event type manually or choose from a list of previous event types.
                             You can choose one event type only. Once you save, the event type will be added to the list.';
$string['eventuserprofilefieldchanged'] = 'User profile field of booked user changed';
$string['eventuserprofilefieldchangeddesc'] = 'The user profile field "{$a->field}" of {$a->fullname} (user ID: {$a->relateduserid}) changed from "{$a->oldvalue}" to "{$a->newvalue}". The user is booked or on the waiting list of the booking option with the ID {$a->optionid}.';
$string['eventuserprofilefieldsupdated'] = 'Userprofile updated';
$string['excelfile'] = 'CSV file with activity completion';
$string['executerestscript'] = 'Execute REST script';
$string['executeservice'] = ' Shortcode to execute webservices via shortcode for testing performance';
$string['executiontimes'] = 'How often should the shortcode being executed';
$string['existingsubscribers'] = 'Existing subscribers';
$string['expired'] = 'Sorry, this activity closed on {$a} and is no longer available';
$string['extendlimitforoverbooked'] = 'Add overbooked seats to applied factor';
$string['extendlimitforoverbooked_help'] = 'If you select this option, the following happens:
    A course has a limit of 40 but is already overbooked with 2 participants to 42 participants.
    If a limit increase of, for example, 10% is applied to this course, the limit will be increased to 46 (40 + 4 (10%) + 2 (overbooked seats)), instead of 44 (40 + 4).';
$string['facilityinfo'] = 'Sports facility info';
$string['fallbackonlywhenempty'] = 'Fallback only when user profile field is empty';
$string['fallbackonlywhennotmatching'] = 'Fallback when not matching (also empty)';
$string['fallbackturnedoff'] = 'Fallback turned off';
$string['feedbackurl'] = 'Poll url';
$string['feedbackurl_help'] = 'Enter a link to a feedback form that should be sent to participants.
 It can be added to e-mails with the <b>{pollurl}</b> placeholder.';
$string['feedbackurlteachers'] = 'Teachers poll url';
$string['feedbackurlteachers_help'] = 'Enter a link to a feedback form that should be sent to teachers.
 It can be added to e-mails with the <b>{pollurlteachers}</b> placeholder.';
$string['fieldcreated'] = 'Dynamic dropdown field created.';
$string['fieldnamesdontmatch'] = "The imported fieldnames don't match the defined fieldnames.";
$string['fieldofstudycohortoptions'] = "Shortcode to show all booking options of a field of study.
 They are defined by a course group with the same name. Booking options are defined by having comma
 separated shortnames of at least one of theses courses in the recommendedin custom booking options field.";
$string['fieldofstudyoptions'] = "Shortcode to show all booking options of a field of study.
 They are defined by a common cohort sync enrolement & the booking availabilty condition of
 having to be inscribed in one of these courses.";
$string['fillinatleastoneoption'] = 'You need to provide at least two possible answers.';
$string['filter:completeddateyears'] = 'Completed date (past X years)';
$string['filter:timemodifiedyears'] = 'Time modified (past X years)';
$string['filter_userprofilefield'] = 'User profile field';
$string['filter_userprofilefield_field'] = 'Profile field name';
$string['filter_userprofilefield_value'] = 'Required value';
$string['filteravailalbetobook'] = 'Available to book';
$string['filterbookablestartingsoon'] = 'Remaining seats';
$string['filterbookingavailability'] = 'Booking availability';
$string['filterbtn'] = 'Filter';
$string['filterenddate'] = 'Until';
$string['filterfullybooked'] = 'Fully booked';
$string['filterstartdate'] = 'From';
$string['firstname'] = "Firstname";
$string['firstnamerelated'] = "Firstname of the related person (like i.e. the user the booking was made for)";
$string['forcessubscribe'] = 'Subscription for this activity has been set to forced. All potential users are subscribed and cannot unsubscribe themselves.';
$string['forcourse'] = 'for course';
$string['format'] = 'format';
$string['formconfig'] = 'Show which form is used.';
$string['formmeasurementheading'] = 'Measurements of shortcode {$a}';
$string['formmeasurementsheading'] = 'Single measurements.';
$string['formtype'] = "Type of form";
$string['friday'] = 'Friday';
$string['from'] = 'From';
$string['full'] = 'Full';
$string['fullname'] = 'Full name';
$string['fulltextsearchcolumns'] = 'Columns to add to the full text search';
$string['fulltextsearchcolumns_help'] = 'Choose additional columns of booking options and booking custom fields that are searched by the full text search of the booking options table.';
$string['fullwaitinglist'] = 'Full waitinglist';
$string['fullybooked'] = 'Fully booked';
$string['general'] = 'General';
$string['generalsettings'] = 'General settings';
$string['generaterecnum'] = "Generate numbers";
$string['generaterecnumareyousure'] = "This will generate new numbers and permanently delete the old one!";
$string['generaterecnumnotification'] = "New numbers have been generated.";
$string['global'] = 'global';
$string['globalactivitycompletiontext'] = 'Message to be sent to user when booking option is completed (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalbookedtext'] = 'Booking confirmation (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalbookingchangedtext'] = 'Message to be sent when a booking option changes (will only be sent to users who have already booked). Use the placeholder {changes} to show the changes. Enter 0 to turn off change notifications. (Global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalcurrency'] = 'Currency';
$string['globalcurrencydesc'] = 'Choose the currency for booking option prices';
$string['globaldeletedtext'] = 'Cancelled booking message (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalmailtemplates'] = 'Legacy mail templates <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalmailtemplates_desc'] = 'After activation, you can go to the settings of a booking instance and set the source of mail templates to global.';
$string['globalnotifyemail'] = 'Participant notification before start (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalnotifyemailteachers'] = 'Teacher notification before start (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalpollurlteacherstext'] = 'Message for the poll url sent to teachers (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalpollurltext'] = 'Message for sending poll url to booked users (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalsearchcustomfields'] = 'Custom fields to be indexed';
$string['globalsearchcustomfields_desc'] = 'Only the selected custom fields are indexed. If nothing is selected, all custom fields which are visible to everybody are indexed.';
$string['globalsearchinvisible:never'] = 'Never index them';
$string['globalsearchinvisible:restrict'] = 'Index them, but show them only to users who are allowed to see invisible booking options';
$string['globalsearchinvisibleoptions'] = 'Invisible booking options';
$string['globalsearchinvisibleoptions_desc'] = 'How booking options which are set to invisible are treated by global search.';
$string['globalsearchsettings'] = 'Global search';
$string['globalsearchsettings_desc'] = 'Defines which content of a booking option is indexed by the global search of Moodle. Whether a search area is used at all is decided on the "Search areas" page in the site administration. Global search only delivers results to logged in users; publicly visible catalogue pages are a different mechanism.';
$string['globalsearchsource:annotation'] = 'Internal annotation';
$string['globalsearchsource:attachments'] = 'Attached files';
$string['globalsearchsource:certificate'] = 'Name of the certificate template';
$string['globalsearchsource:competencies'] = 'Competencies';
$string['globalsearchsource:customfields'] = 'Custom fields';
$string['globalsearchsource:dayofweektime'] = 'Day of the week and time';
$string['globalsearchsource:description'] = 'Description';
$string['globalsearchsource:entities'] = 'Entities';
$string['globalsearchsource:identifier'] = 'Identifier';
$string['globalsearchsource:linkedcourse'] = 'Name of the connected Moodle course';
$string['globalsearchsource:location'] = 'Location, institution and address';
$string['globalsearchsource:teachers'] = 'Teachers';
$string['globalsearchsources'] = 'Content of the booking option';
$string['globalsearchsources_desc'] = 'These sources are written into the search document of a booking option. Custom fields which are not visible to everybody are never indexed.';
$string['globalstatuschangetext'] = 'Status change message (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globaluserleave'] = 'User has cancelled his/her own booking (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['globalwaitingtext'] = 'Waiting list confirmation (global template) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Deprecated</span>';
$string['gotobooking'] = '&lt;&lt; Bookings';
$string['gotobookingoption'] = "Go to booking option";
$string['gotobookingoptionlink'] = '{$a}';
$string['gotomanageresponses'] = '&lt;&lt; Manage bookings';
$string['gotomoodlecourse'] = 'Go to Moodle course';
$string['groupdeleted'] = 'This booking instance creates groups automatically in the target course. But the group has been manually deleted in the target course. Activate the following checkbox in order to recreate the group';
$string['groupexists'] = 'The group already exists in the target course, please choose another name for the booking option';
$string['groupid'] = 'Group';
$string['groupiddisplay'] = 'Group';
$string['groupiddisplay_help'] = '<i class="fa fa-lightbulb-o" aria-hidden="true"></i>&nbsp;Upon booking, users are automatically enrolled into this course group<span class="text-small"></span>';
$string['groupname'] = 'Group name';
$string['h'] = '';
$string['hascapability'] = 'Except has capability';
$string['headerform'] = 'Please choose';
$string['helptext:emailsettings'] = '<div class="alert alert-warning style="margin-left: 200px;">
<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
<span>&nbsp;Deprecated function, please migrate your templates & settings to <a href="{$a}">Booking Rules</a></span>!
</div>';
$string['helptext:placeholders'] = '<div class="alert alert-info" style="margin-left: 200px;">
<a data-toggle="collapse" data-bs-toggle="collapse" href="#collapsePlaceholdersHelptext" role="button" aria-expanded="false" aria-controls="collapsePlaceholdersHelptext">
  <i class="fa fa-question-circle" aria-hidden="true"></i><span>&nbsp;Show {placeholders} you can use in your emails.</span>
</a>
</div>
<div class="collapse" id="collapsePlaceholdersHelptext">
  <div class="card card-body mb-3">
    {$a}
  </div>
</div>';
$string['hidedescription'] = 'Hide description';
$string['hidelistoncoursepage'] = 'Hide extra information on course page (default)';
$string['hidetimezonesindates'] = 'Hide timezones in dates';
$string['hidetimezonesindates_desc'] = 'Normally, a timezone abbreviation (e.g. "(EDT)") is appended to rendered dates
 when the timezone of a user differs from the site timezone. Activate this setting if you never want timezone strings
 to be rendered in dates displayed by the booking plugin, e.g. in the date-related placeholders
 ({dates}, {datesandentities}, {datescompact}, {startdate}, {starttime}, {enddate}, {endtime}).';
$string['holiday'] = "Holiday";
$string['holidayend'] = 'End';
$string['holidayendactive'] = 'End is not on the same day';
$string['holidayname'] = "Holiday name (optional)";
$string['holidays'] = "Holidays";
$string['holidaystart'] = 'Holiday (start)';
$string['hours'] = '{$a} hours';
$string['howmanytimestorepeat'] = 'Number of repetitions';
$string['howmanyusers'] = 'Book other users limit';
$string['howoftentorepeat'] = 'Repetition interval';
$string['icalcfg'] = 'Calendar settings and configuration of iCal attachments';
$string['icalcfgdesc'] = 'Configure calendar settings and the iCal (*.ics) files that are attached to e-mail messages. These files alow adding the booking dates to the personal calendar.';
$string['icaldescriptionfield'] = 'Custom field for iCal description';
$string['icaldescriptionfielddesc'] = 'Choose a custom field that will be used for the description of iCal files attached to e-mails.<br>
You can use placeholders like {title} or {description} in the custom field default (or individual values on booking option level).<br>
<span class="text-danger"><b>Be careful:</b> Make sure that you define a good <b>default value</b> for this custom field <b>BEFORE</b> editing or creating any new options.</span>';
$string['icalfieldlocation'] = 'Text to display in iCal field location';
$string['icalfieldlocationdesc'] = 'Choose from the dropdown list what what text should be used for the calendar field location';
$string['icsattachementerror'] = 'Something were wrong when trying to attach ICS file to the email in message controller.';
$string['id'] = "Id";
$string['identifier'] = 'Identification';
$string['ifdefinedusedtomatch'] = 'If defined, will be used to match.';
$string['importaddtocalendar'] = 'Add to Moodle calendar: 0 = do not add, 1 = course event, 2 = site event (requires the capability mod/booking:createcalendarsiteevents)';
$string['importcolumnsinfos'] = 'Informations about columns to be imported:';
$string['importcoursenumber'] = 'Moodle ID number of a Moodle course in which the participants are enrolled';
$string['importcourseshortname'] = 'Short name of a Moodle course in which the participants are enrolled';
$string['importcsv'] = 'CSV Importer';
$string['importcsvbookingoption'] = 'Import CSV with booking options';
$string['importcsvtitle'] = 'Import CSV';
$string['importdayofweek'] = 'Day of the week for a booking option, e.g., Monday';
$string['importdayofweekendtime'] = 'End time of a course, e.g., 12:00';
$string['importdayofweekstarttime'] = 'Start time of a course, e.g., 10:00';
$string['importdayofweektime'] = 'Day of the week and time for a booking option, e.g., Monday, 10:00 - 12:00';
$string['importdefault'] = 'Default price of a booking option. Additional prices can only be specified if the default price is set. The columns must match the short names of the booking categories.';
$string['importdescription'] = 'Description of the booking option';
$string['importexcelbutton'] = 'Import activity completion';
$string['importexceltitle'] = 'Import activity completion';
$string['importfailed'] = 'Import failed';
$string['importfinished'] = 'Importing finished!';
$string['importidentifier'] = 'Einzigartiger Identifikator einer Buchungsoption';
$string['importinfo'] = 'Import info: You can use the following columns in the csv upload (Explanation in parenthesis)';
$string['importlocation'] = 'Ort einer Buchungsoption. Wird automatisch bei 100% Übereinstimmung mit dem Klarnamen einer "Entity" (local_entities) verknüpft. Auch die ID Nummer einer Entity kann hier eingegeben werden.';
$string['importmaxanswers'] = 'Maximale Anzahl von Buchungen pro Buchungsoption';
$string['importmaxoverbooking'] = 'Maximale Anzahl an Wartelistenplätzen pro Buchungsoption';
$string['importpartial'] = 'The import was only partially completed. There were problems with following lines and they were not imported: ';
$string['importpreview'] = 'Save';
$string['importpreviewlinenumber'] = 'Line';
$string['importpreviewreason'] = 'Skip reason';
$string['importpreviewskipped'] = 'Rows to be skipped';
$string['importpreviewtitle'] = 'Import preview';
$string['importpreviewvalid'] = 'Rows to be imported';
$string['importrowsperpage'] = 'Rows per page:';
$string['importsuccess'] = 'Import was successful. {$a} record(s) treated.';
$string['importteacheremail'] = 'Email addresses of users on the platform who can be listed as teachers in the booking options. Use a comma as a separator for multiple email addresses (beware of escaping for comma-separated CSVs!)';
$string['importtext'] = 'Title of a booking option (synonym for text)';
$string['importtileprefix'] = 'Prefix (e.g., course number)';
$string['importtitle'] = 'Title of a booking option';
$string['importuploaddatabase'] = 'Upload';
$string['importuseremail'] = 'Email addresses of users on the platform who have booked this option. Use a comma as a separator for multiple email addresses (beware of escaping for comma-separated CSVs!)';
$string['inarray'] = 'user has one of these comma separated values';
$string['includeteachers'] = 'Include teachers in the sign-in sheet';
$string['indexnumber'] = 'Numbering';
$string['info:teachersforoptiondates'] = 'Go to the <a href="{$a}" target="_self">teaching journal</a>, to manage teachers for specific dates.';
$string['infoalreadybooked'] = '<div class="infoalreadybooked"><i>You are already booked for this option.</i></div>';
$string['infonobookingoption'] = 'In order to add a booking option please use the settings block or the settings-icon on top of the page';
$string['infotext:favoritestoggleisdisabled'] = 'The "My favorites" feature is currently disabled. You can enable it <a href="{$a}" target="_blank">here</a>.';
$string['infotext:installmoodlebugfix'] = 'Wunderbyte has added a bug fix to the Moodle core. This bug fix has not yet been included in your Moodle version. Therefore, you may encounter JavaScript error messages in certain areas. Starting with Moodle 4.1, it is sufficient to apply the ongoing security updates.';
$string['infotext:onlyfordebugging'] = 'This page is only accessible in debug mode';
$string['infotext:prolicensenecessary'] = '<a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">Get your PRO license here...</a>';
$string['infotext:prolicensenecessarytextandlink'] = 'You need a Booking PRO license if you want to use this feature <a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">Get your PRO license here...</a>';
$string['infotext:scheduledmailswarning'] = 'Clear the caches and reload the page to display the current status. <br> Please note that not all scheduled messages will actually be sent, as they are checked for validity before being sent.';
$string['infowaitinglist'] = '<div class="infowaitinglist"><i>You are on the waiting list for this option.</i></div>';
$string['installmentprice'] = 'Price of installment';
$string['installmoodlebugfix'] = 'Moodle update necessary <span class="badge bg-danger text-light"><i class="fa fa-cogs" aria-hidden="true"></i> Important</span>';
$string['instancename'] = "Name of instance";
$string['instancenotsavednovalidlicense'] = 'Booking instance could not be saved as template.
                                                  Upgrade to PRO version to save an unlimited number of templates.';
$string['instancesuccessfullysaved'] = 'This booking instance was successfully saved as template.';
$string['instancetemplate'] = 'Instance template';
$string['institution'] = 'Institution';
$string['institution_help'] = 'You can either enter the institution name manually or choose from a list of previous institutions.
                                    You can choose one institution only. Once you save, the institution will be added to the list.';
$string['institutions'] = 'Institutions';
$string['interval'] = "Delay";
$string['interval_help'] = "In minutes. 1440 for 24 hours.";
$string['invaliddocumentationfile'] = 'Invalid documentation file.';
$string['invalidplaceholder'] = 'Invalid placeholder';
$string['invisible'] = 'Invisible';
$string['invisibleoption'] = '<i class="fa fa-eye-slash" aria-hidden="true"></i> Invisible';
$string['invisibleoption:notallowed'] = 'You are not allowed to see this booking option.';
$string['invisibleoptions'] = 'Invisible booking options';
$string['iselective'] = 'Use instance as elective';
$string['iselective_help'] = 'This allows you to force users to book several booking options at once in a specific order
 or in specific relations to each other. Additionally, you can force the use of credits.';
$string['isempty'] = 'field is empty';
$string['isnotempty'] = 'field is not empty';
$string['issuecertificate'] = 'Issue certificate';
$string['issuecertificatebody'] = 'It is checked whether all requirements are met and, if so, the certificate is issued according to the settings.';
$string['issuemultiplecertificates'] = 'Issue multiple certificates';
$string['issuemultiplecertificates_desc'] = 'Issues a certificate whenever condition is met. If turned off only one certificate will be issued per condition even if condition is met multiple times.';
$string['issupervisor'] = 'Is supervisor';
$string['journal'] = "Journal";
$string['json'] = "Stores supplementary information";
$string['keepusersbookedonreducingmaxanswers'] = 'Keep users booked on limit reduction';
$string['keepusersbookedonreducingmaxanswers_desc'] = 'Keep users booked even when the limit of bookable places (maxanswers) is reduced.
Example: A booking option has 5 spots. The limit is reduced to 3. The 5 users who have already booked will still remain booked.';
$string['lastname'] = "Lastname";
$string['lastnamerelated'] = "Lastname of related person (like i.e. the user the booking was made for)";
$string['lblacceptingfrom'] = 'Name of label: Accepting from';
$string['lblbooking'] = 'Name of label: Booking';
$string['lblbooktootherbooking'] = 'Name of button: Book users to other booking option';
$string['lblinstitution'] = 'Name of label: Institution';
$string['lbllocation'] = 'Name of label: Location';
$string['lblname'] = 'Name of label: Name';
$string['lblnumofusers'] = 'Name of label: Num. of users';
$string['lblsputtname'] = 'Name of label: Send poll url to teachers';
$string['lblsurname'] = 'Name of label: Surname';
$string['lblteachname'] = 'Name of label: Teachers';
$string['leftandrightdate'] = '{$a->leftdate} to {$a->righttdate}';
$string['legacymailremovalacknowledged'] = 'I understand that legacy email templates will be removed in the near future and that I need to setup Booking Rules in order to be able to send automated emails after the removal.';
$string['legacymailremovalacknowledged_desc'] = 'You are still using the deprecated legacy email templates. Please confirm that you are aware of the upcoming removal and that you will migrate your email templates to <a href="{$a}">Booking Rules</a> in time.';
$string['licenseactivated'] = 'PRO version activated successfully.<br>(Expires: {$a})';
$string['licenseexpired'] = 'PRO version has expired ({$a}).
<a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">
Renew your license
</a> to continue using all features.';
$string['licenseinvalid'] = 'Invalid license key';
$string['licensekey'] = 'PRO license key';
$string['licensekeycfg'] = 'Activate PRO version';
$string['licensekeycfgdesc'] = '<div class="alert alert-warning"><i class="fa fa-lightbulb-o" aria-hidden="true"></i>&nbsp;
<a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">
Get you FREE trial of Booking PRO for 30 days! Click here for more info.
</a>
</div>';
$string['licensekeycfgdesc:active'] = '<div class="alert alert-info"><i class="fa fa-lightbulb-o" aria-hidden="true"></i>&nbsp;
<a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">
When your license expires, you can click here to renew it.
</a>
</div>';
$string['licensekeydesc'] = 'Upload a valid license key to activate the PRO version.';
$string['limit'] = 'Limit';
$string['limitanswers'] = 'Limit the number of participants';
$string['limitanswers_help'] = 'If you change this option and you have booked people, you can remove them without notification!';
$string['limitchangestrackinginrules'] = "Limit reactions on changes in booking rules";
$string['limitchangestrackinginrulesdesc'] = "If you activate this setting, the booking rule react on change will only apply to the selected fields.";
$string['limitedseats'] = 'Only {$a} free seats remaining';
$string['limitfactor'] = 'Booking limit factor';
$string['limitfactor_help'] = 'Specify a value by which to multiply the booking limit. For example, to increase the booking limit by 20%, enter the value <b>1.2</b>. Always rounded up. Set to 0 for unlimited.';
$string['linkbacktocourse'] = 'Link to booking option';
$string['linkgotobookingoption'] = 'Go to booked option: {$a}</a>';
$string['linknotavailableyet'] = "The link to access the meeting is available only 15 minutes before the start
until the end of the session.";
$string['linknotvalid'] = 'This link or meeting is not accessible.
If it is a meeting you have booked, please check again, shortly before start.';
$string['linktocalendarurltext'] = "Link to calendar";
$string['linktocourse'] = "Link to course";
$string['linktomoodlecourseonbookedbutton'] = 'Show Link to Moodle course directly on booked button';
$string['linktomoodlecourseonbookedbutton_desc'] = 'Instead of an extra link, this will transform the booked button the a link to the moodle course';
$string['linktoshowroom:bookingrules'] = '<div class="alert alert-secondary"><i class="fa fa-lightbulb-o" aria-hidden="true"></i>&nbsp;
<a href="https://showroom.wunderbyte.at/course/view.php?id=70" target="_blank">
Click here to expand yor knowledge on Booking Rules.
</a>
</div>';
$string['linktoteachersinstancereport'] = '<p><a href="{$a}" target="_self">&gt;&gt; Go to teachers report for booking instance</a></p>';
$string['listentoaddresschange'] = "React on change of address of bookingoption";
$string['listentoresponsiblepersonchange'] = "React on change of responsible person of bookingoption";
$string['listentoteacherschange'] = "React on change of teacher of bookingoption";
$string['listentotextchange'] = "React on change of text of bookingoption";
$string['listentotimestampchange'] = "React on change of time (and day) of bookingoption";
$string['listtoapprove'] = "list to approve";
$string['loadfield'] = 'Load field';
$string['loadtemplate'] = 'Error while loading the option data from the selected template.';
$string['location'] = 'Location';
$string['location_help'] = 'You can either enter the location name manually or choose from a list of previous locations.
                                    You can choose one location only. Once you save, the location will be added to the list.';
$string['loginbuttonforbookingoptionscoloroptions'] = 'Choose style (color) of displayed button';
$string['loginbuttonforbookingoptionscoloroptions_desc'] = 'Uses bootstrap 4 styles. Colors are for default application.';
$string['loopprevention'] = 'The placeholder {$a} causes a loop. Please replace it.';
$string['lowerthan'] = 'is lower than (number)';
$string['mail'] = 'Mail';
$string['mailconfirmationsent'] = 'You will shortly receive a confirmation e-mail';
$string['mailintervalwarning'] = 'Please note that if you change this rule later, previously scheduled executions (triggered by past events) will no longer be carried out.';
$string['mailtemplatesadvanced'] = 'Activate advanced settings for e-mail templates';
$string['mailtemplatesglobal'] = 'Use global mail templates from plugin settings';
$string['mailtemplatesinstance'] = 'Use mail templates from this booking instance (default)';
$string['mailtemplatessource'] = 'Set source of mail templates';
$string['mailtemplatessource_help'] = '<b>Caution:</b> If you choose global e-mail templates, the instance-specific mail
templates won\'t be used. Instead the e-mail templates specified in the booking plugin settings will be used. <br><br>
Please make sure that there are existing e-mail templates in the booking settings for each e-mail type.';
$string['managebookedusers_heading'] = 'Manage bookings for <b>{$a->scopestring}</b>: "{$a->title}"';
$string['managebooking'] = 'Manage';
$string['managebookinginstancetemplates'] = 'Manage booking instance templates';
$string['managecustomfieldoptions'] = 'Manage booking custom field hierachies';
$string['managecustomfieldoptions_desc'] = 'Manage the parent/child option lists used by mod_booking option custom fields.';
$string['manageoptiontemplates'] = 'Manage booking option templates';
$string['manageresponses'] = 'Manage bookings';
$string['manageresponsesdownloadfields'] = 'Manage responses - Download (CSV, XLSX...)';
$string['manageresponsespagefields'] = 'Manage Responses Page & Bookings Tracker';
$string['mandatory'] = 'mandatory';
$string['matchuserprofilefield'] = "Select users by matching field in booking option and user profile field.";
$string['maxanswers'] = 'Limit for answers';
$string['maxcredits'] = 'Max credits to use';
$string['maxcredits_help'] = 'You can define the max amount of credits users can or must use when booking options. You can define in every booking option how many credits it is worth.';
$string['maxoptionsfromcategory'] = 'Limit the number of bookings per category';
$string['maxoptionsfromcategorycount'] = 'How many booking options can a user book at most in category "{$a}"? This applies to each field as selected below and 0 means unlimited.';
$string['maxoptionsfromcategorydesc'] = 'The exact settings are made in the booking instance. If desired, check the box, save and set which field should be selected in the next step.';
$string['maxoptionsfromcategoryfield'] = 'Which field should be used for the restrictions?';
$string['maxoptionsfromcategoryfielddesc'] = 'Select a field whose values can be used to restrict the booking of multiple options for users in the booking instance.';
$string['maxoptionsfromcategoryvalue'] = 'Which value needs to be given in "{$a}" so that this restriction is applied?';
$string['maxoptionsfrominstance'] = 'Limitation applies only to bookings of this instance';
$string['maxoptionsstring'] = 'You have reached the maximum of bookings of this type.';
$string['maxoptionsstringdetailed'] = 'You have reached the maximum of {$a->max} bookings of type "{$a->type}" (in category "{$a->category}"): <br> {$a->maxoptions}';
$string['maxoverbooking'] = 'Max. number of places on waiting list';
$string['maxoverbooking_help'] = 'Enter "-1" for unlimited waitinglist and "0" to disable waitinglist.';
$string['maxparticipantsnumber'] = 'Max. number of participants';
$string['maxparticipantsnumber_help'] = 'Enter "0" for unlimited';
$string['maxperuser'] = 'Max current bookings per user';
$string['maxperuser_help'] = 'The maximum number of bookings an individual user can make in this activity at once.
<b>Attention:</b> In the Booking plugin settings, you can choose if users who completed or attended and booking options
that have already passed should be counted or not counted to determine the maximum number of bookings a user can book within this instance.';
$string['maxperuserdontcountcompleted'] = 'Max. number of bookings: Ignore completed';
$string['maxperuserdontcountcompleted_desc'] = 'Do not count bookings that have been marked as "completed" or that
have a presence status "Attending" or "Complete" when calculating the maximum number of bookings per user per instance';
$string['maxperuserdontcountnoshow'] = 'Max. number of bookings: Ignore users who did not show up';
$string['maxperuserdontcountnoshow_desc'] = 'Do not count bookings that have been marked as "No show"
when calculating the maximum number of bookings per user per instance';
$string['maxperuserdontcountpassed'] = 'Max. number of bookings: Ignore courses passed';
$string['maxperuserdontcountpassed_desc'] = 'When calculating the maximum number of bookings per user per instance,
do not count booking options that have already passed';
$string['maxperuserwarning'] = 'You currently have used {$a->count} out of {$a->limit} maximum available bookings ({$a->eventtype}) for your user account';
$string['messagebody'] = 'Message body';
$string['messagebutton'] = 'Message';
$string['messageprovider:bookingconfirmation'] = "Booking confirmations";
$string['messageprovider:bulkchecknotification'] = 'Bulk send check alert';
$string['messageprovider:sendmessages'] = 'Can send messages';
$string['messagerecipient'] = 'Recipient';
$string['messagescountlabel'] = '{$a->filteredrecords} of {$a->totalrecords} messages found ';
$string['messagesend'] = 'Your message has been sent.';
$string['messagesent'] = 'Message sent';
$string['messagesubject'] = 'Subject';
$string['messagetext'] = 'Message';
$string['messagetype'] = 'Message type';
$string['messagetype:cancelledbyparticipant'] = 'Cancelled by participant';
$string['messagetype:cancelledbyteacherorsystem'] = 'Cancelled by teacher or system';
$string['messagetype:changenotification'] = 'Change notification';
$string['messagetype:completed'] = 'Booking option completed';
$string['messagetype:confirmation'] = 'Booking confirmation';
$string['messagetype:custommessage'] = 'Custom message (booking rule)';
$string['messagetype:pollurlparticipant'] = 'Poll URL for participants';
$string['messagetype:pollurlteacher'] = 'Poll URL for teachers';
$string['messagetype:reminderparticipant'] = 'Participant reminder';
$string['messagetype:reminderteacher'] = 'Teacher reminder';
$string['messagetype:reportreminder'] = 'Reminder sent from report';
$string['messagetype:sessionreminder'] = 'Session reminder';
$string['messagetype:statuschanged'] = 'Status change';
$string['messagetype:unknown'] = 'Unknown message type';
$string['messagetype:waitinglist'] = 'Waiting list confirmation';
$string['minanswers'] = 'Min. number of participants';
$string['minanswers_help'] = '"0" means no minimum';
$string['minutes'] = '{$a} minutes';
$string['missinghours'] = 'Missing hours';
$string['missinglabel'] = 'Imported CSV does not contain mandatory column {$a}. Data can not be imported.';
$string['mobileappheading'] = "Mobile App";
$string['mobileappheading_desc'] = "Choose your booking instance to display on the connected Moodle Mobile Apps.";
$string['mobileappnobookinginstance'] = "No booking instance on your plattform";
$string['mobileappnobookinginstance_desc'] = "You need to create at least one booking instance";
$string['mobileappprice'] = 'Price';
$string['mobileappsetinstance'] = "Booking instance";
$string['mobileappsetinstancedesc'] = "Choose the Booking instance which should be shown on the mobile app.";
$string['mobilefieldrequired'] = 'This field is required';
$string['mobilenotification'] = 'Form has been submitted';
$string['mobileresetsubmission'] = 'Reset Submission form';
$string['mobilesetsubmission'] = 'Submit';
$string['mobilesettings'] = 'Settings for the Moodle App';
$string['mobilesettings_desc'] = 'Here you can set parameters for the Moodle Mobile App';
$string['mobilesubmittedsuccess'] = 'You can continue and book the course';
$string['mobileviewoptionsdesc'] = 'Selection of available mobile views';
$string['mobileviewoptionstext'] = 'Mobile Views';
$string['mod/booking:bookanyone'] = 'Book anyone';
$string['mod/booking:expertoptionform'] = 'Bookingoption for experts';
$string['mod/booking:reducedoptionform1'] = 'Reduced booking option 1';
$string['mod/booking:reducedoptionform2'] = 'Reduced booking option 2';
$string['mod/booking:reducedoptionform3'] = 'Reduced booking option 3';
$string['mod/booking:reducedoptionform4'] = 'Reduced booking option 4';
$string['mod/booking:reducedoptionform5'] = 'Reduced booking option 5';
$string['mod/booking:seepersonalteacherinformation'] = 'See personal teacher information';
$string['modaloptiondateformtitle'] = 'Custom dates';
$string['modified'] = 'Last modified';
$string['modulename'] = 'Booking';
$string['modulenameplural'] = 'Bookings';
$string['monday'] = 'Monday';
$string['movedbookinghistory'] = 'The booking option has been moved from the booking with ID: {a->oldbooking} to {$a->newbooking}.';
$string['moveoption'] = 'Move booking option';
$string['moveoption_help'] = 'Move booking option to different booking instance';
$string['moveoptionto'] = 'Move booking option to other booking instance';
$string['multiplebookings'] = 'Allow to book again';
$string['multiplebookings_afterduration'] = 'Allow after a fixed waiting time';
$string['multiplebookings_afterlastslot'] = 'Allow after the last booked slot has ended';
$string['multiplebookings_disabled'] = 'Do not allow booking again';
$string['multipledayofweektimestringshint'] = 'You can enter enter one combination of week day and time <b>per line</b>.<br>Example: "Monday, 10:00 - 12:00" and "Tuesday, 15:00 - 16:30"';
$string['multiselect'] = 'Multiple selection';
$string['mustchooseone'] = 'You must choose an option before saving. Nothing was saved.';
$string['mustcombine'] = 'Necessary booking options';
$string['mustcombine_help'] = 'Booking options which have to be combined with this option';
$string['mustfilloutuserinfobeforebooking'] = 'Befor proceeding to the booking form, please fill in some personal booking information';
$string['mustnotcombine'] = 'Excluded booking options';
$string['mustnotcombine_help'] = 'Booking options which can\'t be  combined with this option';
$string['mybookingoptions'] = 'My booked options';
$string['mybookingsbooking'] = 'Booking (Course)';
$string['mybookingsoption'] = 'Option';
$string['mycourselist'] = 'Show my Booking options. ';
$string['myfavorites'] = 'My favorites';
$string['myinstitution'] = 'My institution';
$string['mymanagedcourselist'] = 'Show the booking options I am teaching or responsible for.';
$string['mytickets'] = 'My tickets';
$string['myticketsnone'] = 'You do not have any tickets yet.';
$string['name'] = 'Name';
$string['newcategory'] = 'Create new category';
$string['newcourse'] = 'Create new course...';
$string['newcoursecategorycfield'] = 'Booking option custom field to be used as course category';
$string['newcoursecategorycfielddesc'] = 'Choose a booking option custom field which will be used as course category for automatically created
 courses using the dropdown entry "Create new course..." in the form for creating new booking options.';
$string['newfieldcategory'] = 'Category';
$string['newfieldname'] = 'Field name';
$string['newfieldshortname'] = 'Field shortname';
$string['newfieldshortname_help'] = 'Lowercase letters, numbers and underscores only. Must be unique among booking custom fields.';
$string['newoptiondate'] = 'Create a new session...';
$string['newtemplatesaved'] = 'New template for booking option was saved.';
$string['next'] = 'Next';
$string['nextruntime'] = 'Scheduled for';
$string['no'] = 'No';
$string['nobookinginstancesexist'] = 'No booking instances exist yet';
$string['nobookingpossible'] = 'No booking possible.';
$string['nobookingselected'] = 'No booking option selected';
$string['nocancelreason'] = "You need to give a reason for canceling this booking option";
$string['nocapabilitytoaccesspage'] = 'Your role does not have the necessary capability to access this page.';
$string['nocfnameselected'] = "Nothing selected. Either type new name or select one from the list.";
$string['nocmidselected'] = 'No cmid was selected';
$string['nocomments'] = 'Commenting disabled';
$string['noconditionselected'] = 'No condition selected';
$string['noconfirmationworkflow'] = 'No confirmtion necessary';
$string['nocourse'] = 'No course selected for this booking option';
$string['nocourseselected'] = 'No course selected';
$string['nocreditsfielddefined'] = 'No user profile field for credits has been configured. Please contact the site administrator.';
$string['nodatesstring'] = "There are currently no dates associated with this booking option";
$string['nodatesstring_desc'] = "no dates";
$string['nodescriptionmaxlength'] = 'No maximum length of description';
$string['nodirectbookingbecauseofprice'] = 'Booking for others is only partially possible with this booking option. The reasons for this are as follows:
    <ul>
    <li>a price is entered</li>
    <li>the Shopping Cart module is installed</li>
    <li>the waiting list is not globally deactivated</li>
    </ul>
    The intention of this behaviour is to prevent "mixed" bookings with and without shopping cart. Please use shopping cart cashier function to book users.';
$string['noelement'] = "No element";
$string['noeventtypeselected'] = 'No event type selected';
$string['nofieldchosen'] = 'No field chosen';
$string['nofieldofstudyfound'] = "No field of study could be determined via cohorts";
$string['noformlink'] = "No link to form of booking option";
$string['nogrouporcohortselected'] = 'You need to select at least one group or cohort.';
$string['noguestchoose'] = 'Sorry, guests are not allowed to enter data';
$string['noinstitutionselected'] = 'No institution selected';
$string['noitems'] = 'There are no additional items to book.';
$string['nolabels'] = 'No column labels defined in settings object.';
$string['nolocationselected'] = 'No location selected';
$string['nomoodlecourseconnection'] = 'No connection to Moodle course';
$string['nomoreseats'] = 'There are no more seats available, you have reserved the last spot for yourself.';
$string['nooptionid'] = 'No booking option id was found';
$string['nooptionselected'] = 'No booking option selected';
$string['nooverlapblocking'] = 'This option cannot be booked as it overlaps with your already booked option(s): {$a}';
$string['nooverlappingselectblocking'] = 'Block booking';
$string['nooverlappingselectinfo'] = 'If this booking option is selected even though the sessions overlap with another, what should happen?';
$string['nooverlappingselectwarning'] = 'Show warning';
$string['nooverlappingsettingcheckbox'] = 'Restrict booking of overlapping options';
$string['nooverlapwarning'] = 'Warning, this option overlaps with your already booked option(s): {$a}';
$string['nopermissiontoaccesscontent'] = '<div class="alert alert-danger" role="alert">You have no permission to access this content.</div>';
$string['nopermissiontoaccesspage'] = '<div class="alert alert-danger" role="alert">You have no permission to access this page.</div>';
$string['nopermissiontoexecuteaction'] = '<div class="alert alert-danger" role="alert">You have no permission to execute this action.</div>';
$string['nopricecategoriesyet'] = 'No price categories have been created yet.';
$string['nopricecategoryselected'] = 'Enter the name of a new price category';
$string['nopriceformulaset'] = 'No formula set on setting page. <a href="{$a->url}" target="_blank">Set it here.</a>';
$string['nopriceisset'] = 'No price has been set for pricecategory {$a}';
$string['noratings'] = 'Ratings disabled';
$string['norestriction'] = 'No restriction';
$string['noresultsviewable'] = 'The results are not currently viewable.';
$string['norighttoaccess'] = 'You are not allowed to access this.';
$string['norighttobook'] = 'Booking is not possible for your user role. Please contact the site administrator to give you the appropriate rights or enrol/sign in.';
$string['norowsselected'] = 'You did not select anything. Please close this window and first select the rows you want to apply this action for.';
$string['noruleselected'] = 'No rules selected';
$string['noselection'] = 'No selection';
$string['nosemester'] = 'No semester chosen';
$string['nosubscribers'] = 'There are no teachers assigned!';
$string['notallbooked'] = 'The following users could not be booked due to reaching the max number of bookings per user or lack of available places for the booking option: {$a}';
$string['notallowedtobookforothers'] = "Not allowed to book for others";
$string['notallowedtoconfirm'] = "Not allowed to confirm";
$string['notanswered'] = 'Not answered';
$string['notateacher'] = 'The user selected is not teaching any courses and is probably not a teacher.';
$string['notbookable'] = "Not bookable";
$string['notbookablecombiantion'] = 'This combination of electives is not allowed';
$string['notbooked'] = 'Not yet booked';
$string['notconectedbooking'] = 'Not connected';
$string['noteacherfound'] = 'The user specified as teacher on line {$a} does not exist on the platform.';
$string['noteacherset'] = 'No teacher';
$string['notemplate'] = 'Do not use as template';
$string['notemplateyet'] = 'No template yet';
$string['notenoughcredits'] = 'You do not have enough credits.';
$string['notenoughcreditsforslots'] = 'Not enough credits: {$a->slots} slot(s) cost {$a->required} credit(s). Your credits: {$a->available}.';
$string['notenoughcreditstobook'] = 'Not enough credit to book';
$string['notes'] = 'Notes';
$string['notesedited'] = 'Notes edited';
$string['noteseditedhistory'] = 'The notes were changed from "{$a->notesold}" to "{$a->notesnew}".';
$string['noteseditedinfo'] = 'The notes of {$a->relateduser} were changed from "{$a->notesold}" to "{$a->notesnew}".';
$string['notfullwaitinglist'] = 'Not full waitinglist';
$string['notfullybooked'] = 'Not fully booked';
$string['noticketselected'] = 'No ticket design selected';
$string['notificationlist'] = 'Notification list';
$string['notificationlistdesc'] = 'When no place is available anymore, users can still register to be notified when there is an opening';
$string['notificationtext'] = 'Notification message';
$string['notifyemail'] = 'Participant notification before start';
$string['notifyemailmessage'] = 'Your booking will start soon:
Booking status: {$a->status}
Participant: {$a->participant}
Booking option: {$a->title}
Date: {$a->startdate} {$a->starttime} - {$a->enddate} {$a->endtime}
To view all your booked courses click on the following link: {$a->bookinglink}
The associated course can be found here: {$a->courselink}
';
$string['notifyemailsubject'] = 'Your booking will start soon';
$string['notifyemailteachers'] = 'Teacher notification before start';
$string['notifyemailteachersmessage'] = 'Your booking will start soon:
{$a->bookingdetails}
You have <b>{$a->numberparticipants} booked participants</b> and <b>{$a->numberwaitinglist} people on the waiting list</b>.
To view all your booked courses click on the following link: {$a->bookinglink}
The associated course can be found here: {$a->courselink}
';
$string['notifyemailteacherssubject'] = 'Your booking will start soon';
$string['notifyme'] = 'Notify when available';
$string['notifymelistdeleted'] = 'User removed from the notification list';
$string['notinarray'] = 'user has none of these comma separated values';
$string['notopenyet'] = 'Sorry, this activity is not available until {$a} ';
$string['notstarted'] = "Not yet started";
$string['nouserfound'] = 'No user found: ';
$string['nousers'] = 'No users!';
$string['novalidtitlefound'] = 'No valid title found';
$string['numberofinstallment'] = 'Number of installment (1 for first)';
$string['numberofinstallmentstring'] = 'installment number {$a}';
$string['numberparticipants'] = "Number of participants";
$string['numberrows'] = 'Number rows';
$string['numberrowsdesc'] = 'Number each row of the sign-in sheet. Number will be displayed left of the name in the same column';
$string['numberwaitinglist'] = "Number on waitinglist";
$string['numgenerator'] = 'Enable rec. number generation?';
$string['numrec'] = "Rec. num.";
$string['off'] = "off";
$string['on'] = "on";
$string['onecohortmustbefound'] = 'User has to be member to at least one of these cohorts';
$string['onecompetencymustbefound'] = 'User needs at least one of these competencies';
$string['onecoursemustbefound'] = 'User has to be subscribed to at least only one of these courses';
$string['oneoptionmustbebooked'] = 'At least one of the selected booking options must be booked';
$string['onlineoptiondate'] = 'Takes place online';
$string['onlyaddactionsonsavedoption'] = "Actions after booking can only be added once the booking option is saved.";
$string['onlyaddentitiesonsavedsubbooking'] = "You need to save this subbooking before you can add an entity.";
$string['onlyaddsubbookingsonsavedoption'] = "You need to save this booking option before you can add subbookings.";
$string['onlythisbookingoption'] = 'Only this booking option';
$string['onlyusersfrominstitution'] = 'You can only add users from this institution: {$a}';
$string['onwaitinglist'] = 'You are on the waiting list';
$string['openbookingdetailinsametab'] = 'Behaviour when clicking on the title of a booking option';
$string['openbookingdetailinsametab_desc'] = 'Choose how the detail view opens when a user clicks on the title of a booking option in the course list.';
$string['openbookingdetailinsametabnewwindow'] = 'Open in a new window';
$string['openbookingdetailinsametabnolink'] = 'Just text, with no link';
$string['openbookingdetailinsametabsamewindow'] = 'Open in the same window';
$string['openformat'] = 'open format';
$string['optional'] = 'optional';
$string['optionannotation'] = 'Internal annotation';
$string['optionannotation_help'] = 'Add internal remarks, annotations or anything you want. It will only be shown in this form and nowhere else.';
$string['optionattachmentspublic'] = 'Attachments of booking options without login';
$string['optionattachmentspublic_desc'] = 'If this is activated, the files attached to booking options can be downloaded by everybody who has the link, also without login. Use it when the attachments are public material of your catalogue. If it is not activated, the attachments are only delivered to logged in users who may view the booking instance. Images of booking options are always public.';
$string['optionbookablebody'] = '{$a->title} is now available again. <a href="{$a->url}">Click here</a> to directly go there.<br><br>
(You receive this mail because you have clicked on the notification button for this option.)<br><br>
<a href="{$a->unsubscribelink}">Unsubscribe from notification e-mails for "{$a->title}".</a>';
$string['optionbookabletitle'] = '{$a->title} is available again';
$string['optiondate'] = 'Date';
$string['optiondateend'] = 'End';
$string['optiondatefromevent'] = 'If the event is related to a specific date, you can use this placeholder to show it.';
$string['optiondates'] = 'Dates';
$string['optiondatesmanager'] = 'Manage option dates';
$string['optiondatesmessage'] = 'Session {$a->number}: {$a->date} <br> From: {$a->starttime} <br> To: {$a->endtime}';
$string['optiondatessuccessfullydelete'] = "Session time was deleted.";
$string['optiondatessuccessfullysaved'] = "Session time was saved.";
$string['optiondatestart'] = 'Start';
$string['optiondatesteacheradded'] = 'Teacher was added to specific option date';
$string['optiondatesteacherdeleted'] = 'Teacher was deleted from specific option date';
$string['optiondatesteachersreport'] = 'Substitutions / Cancelled dates';
$string['optiondatesteachersreport_desc'] = 'This report gives an overview of which teacher was present at which specific date.<br>
By default, every date will be filled in with the option\'s teacher. You can overwrite specific dates with replacement teachers.';
$string['optiondatestime'] = 'Session time';
$string['optiondelete'] = 'Delete';
$string['optionformconfig'] = 'Configure booking option forms (PRO)';
$string['optionformconfig:nobooking'] = 'You need to create at least one booking instance before you can use this form!';
$string['optionformconfiggetpro'] = ' With Booking <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span> you have the possibility to create individual forms with drag and drop
for specific user roles and contexts (e.g. for a specific booking instance or system wide).';
$string['optionformconfiginfotext'] = 'With this PRO feature, you can create your individual booking option forms by using drag & drop
and the checkboxes. The forms are stored on a specific context level (e.g. booking instance, system-wide...). Users can only access the forms
if they have the appropriate capabilities.';
$string['optionformconfignotsaved'] = 'No special configuration was saved for your form';
$string['optionformconfigsaved'] = 'Configuration for the booking option form saved.';
$string['optionformconfigsavedcourse'] = 'Your form definition was saved on context level course';
$string['optionformconfigsavedcoursecat'] = 'Your form definition was saved on context level course category';
$string['optionformconfigsavedmodule'] = 'Your form definition was saved on context level module';
$string['optionformconfigsavedother'] = 'Your form definition was saved on context level {$a}';
$string['optionformconfigsavedsystem'] = 'Your form definition was saved on context level system';
$string['optionformconfigsubtitle'] = '<p>Turn off features you do not need, in order to make the booking option form more compact for your administrators.</p>
<p><strong>BE CAREFUL:</strong> Only deactivate fields if you are completely sure that you won\'t need them!</p>';
$string['optionformfallbackcapability'] = 'Fallback form for users without an option form capability';
$string['optionformfallbackcapability_desc'] = 'Users who may edit or create booking options but have none of the option form capabilities (mod/booking:expertoptionform or mod/booking:reducedoptionform1-5) see an empty form. This happens e.g. for teachers of a booking option who are not enrolled in the course (see "Course login required to edit booking options"). Choose the form definition that should be used for these users. The permission to edit a booking option is not affected by this setting.';
$string['optionid'] = 'Option ID';
$string['optionidentifier'] = 'Unique identifier';
$string['optionidentifier_help'] = 'Add a unique identifier for this booking option.';
$string['optioninvisible'] = 'Invisible (except for users with capability to see invisible options)';
$string['optionlabel'] = 'Label';
$string['optionmenu'] = 'This booking option';
$string['optionmoved'] = 'Bookingoption moved';
$string['optionnoimage'] = 'No image';
$string['optionparent'] = 'Parent';
$string['optionsdownloadfields'] = 'Booking options overview - Download (CSV, XLSX...)';
$string['optionsfield'] = 'Booking option field';
$string['optionsfields'] = 'Booking option fields';
$string['optionshdr'] = 'Options';
$string['optionsiamresponsiblefor'] = 'I am responsible contact';
$string['optionsiteach'] = 'Taught by me';
$string['optionspagefields'] = 'Booking options overview - Page';
$string['optionspecificcampaignwarning'] = 'If you choose fields here beneath, the campaign will apply only for booking options that fullfill the requirements.
<div class="alert alert-warning style="margin-left: 200px;">
<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
<span> Watch out: According to your settings, this campaign may disable booking options in many cases.</span>
</div>
If you choose a Booking option field AND a Custom user profile field, both requirements have to be fullfilled.';
$string['optionstoconfirm'] = 'Options to confirm';
$string['optiontemplate'] = 'Option template';
$string['optiontemplatename'] = 'Option template name';
$string['optiontemplatenotsavednovalidlicense'] = 'Booking option template could not be saved as template.
Upgrade to PRO version to save an unlimited number of templates.';
$string['optiontemplates'] = 'Booking option templates';
$string['optiontemplatessettings'] = 'Booking option templates';
$string['optiontoplevel'] = 'Top level';
$string['optiontype'] = 'Option type';
$string['optiontype_apply'] = 'Apply type';
$string['optiontype_slotbooking'] = 'Slot booking';
$string['optiontype_withdates'] = 'With dates';
$string['optiontypefilternormal'] = 'Normal';
$string['optiontypefilterslotbooking'] = 'Slot booking';
$string['optiontypeprohintnoproversion'] = 'With <a href="{$a}" target="_blank">Booking PRO</a> you get cool features like Slot booking, unlimited message templates, shortcodes and approval workflows.';
$string['optiontypeslotbookinghint'] = 'With <a href="{$a}" target="_blank">Booking PRO</a> you can use the time slot booking feature.';
$string['optionviewcustomfields'] = 'Show customfields on detail page';
$string['optionviewcustomfieldsdesc'] = 'Select the booking option customfields that you want to be shown on the details page of a booking option. To change the order of the customfields on the details page, you can just change the order of the customfields <a href="/mod/booking/customfield.php" target="_blank">here</a>';
$string['optionvisibility'] = 'Visibility';
$string['optionvisibility_help'] = 'Here you can choose whether the option should be visible for everyone or if it should be hidden from normal users and be visible to entitled users only.';
$string['optionvisible'] = 'Visible to everyone (default)';
$string['optionvisibledirectlink'] = 'Normal users can only see this option with a direct link';
$string['optionwithdatebookingoptionsfromcondition'] = '{$a->text} ({$a->date})';
$string['organizatorname'] = 'Organizer name';
$string['organizatorname_help'] = 'You can either enter the organizer name manually or choose from a list of previous organizers.
You can choose one organizer only. Once you save, the organizer will be added to the list.';
$string['orotherfield'] = 'OR additional field';
$string['otherbookingaddrule'] = 'Add new rule';
$string['otherbookinglimit'] = "Limit";
$string['otherbookinglimit_help'] = "How many users you accept from option. If 0, you can accept unlimited users.";
$string['otherbookingnumber'] = 'Num. of users';
$string['otherbookingoptions'] = 'Accepting from';
$string['otherbookingsuccessfullysaved'] = 'Rule saved!';
$string['otheroptionsavailable'] = 'Linked options available';
$string['otheroptionsnotavailable'] = 'Linked Option(s) not available';
$string['overridecondition'] = 'Condition';
$string['overrideconditioncheckbox'] = 'Has relation to other condition';
$string['overrideoperator'] = 'Operator';
$string['overrideoperator:and'] = 'AND';
$string['overrideoperator:or'] = 'OR';
$string['overwriteblockingwarnings'] = 'Overwrite blocking warnings with text below';
$string['page:bookingpolicy'] = 'Booking policy';
$string['page:bookitbutton'] = 'Book';
$string['page:checkout'] = 'Checkout';
$string['page:confirmation'] = 'Booking complete';
$string['page:customform'] = 'Fill out form';
$string['page:slotbooking'] = 'Select slot';
$string['page:slotmove'] = 'Move/Cancel your slot(s)';
$string['page:subbooking'] = 'Supplementary bookings';
$string['paginationnum'] = "N. of records - pagination";
$string['participant'] = "participant";
$string['pdfahint'] = 'If "Create PDF/A-2b compliant PDFs" is enabled in the settings of the Wunderbyte Table plugin (local_wunderbyte_table), this template is rendered as PDF/A-2b: use the fonts FreeSans / FreeSerif / FreeMono (Helvetica, Arial → FreeSans; Times → FreeSerif; Courier → FreeMono) and RGB images (PNG or JPEG, no CMYK).';
$string['pdflandscape'] = 'Landscape';
$string['pdforientation'] = 'Orientation';
$string['pdfportrait'] = 'Portrait';
$string['pdftitleinstance'] = 'Booking instance name';
$string['pdftitleinstanceoption'] = 'Booking instance name: Booking option name';
$string['pdftitleoption'] = 'Booking option name';
$string['percentageavailableplaces'] = 'Percentage of available places';
$string['percentageavailableplaces_help'] = 'You need to enter a valid percentage beween 0 and 100 (without %-sign!).';
$string['performanceaddnotes'] = 'Add any notes to mark run:';
$string['performanceselectitem'] = 'Select item:';
$string['performanceshortcodename'] = 'Your current shortcode is ';
$string['performancesidebar'] = 'Sidebar';
$string['performancesidebarempty'] = 'No sidebar entries available';
$string['personnr'] = 'Person n° {$a}';
$string['placeholdernotresolved'] = 'Placeholder {$a->classname} that must be resolved could not be resolved.';
$string['placeholders'] = 'Placeholders';
$string['placeholders_help'] = 'Leave this blank to use the site default text.';
$string['places'] = 'Places';
$string['placesinfoshowbooked'] = 'Show booked places';
$string['placesinfoshowfreeonly'] = 'Show text for free places';
$string['placesinfoshowinfotexts'] = 'Show availability info texts';
$string['pluginadministration'] = 'Booking administration';
$string['pluginname'] = 'Booking';
$string['pollstartdate'] = "Startdate of poll";
$string['pollstrftimedate'] = '%Y-%m-%d';
$string['pollurl'] = 'Poll url';
$string['pollurlplaceholdersexplanation'] = 'Use placeholders like this: /mod/surveypro/view.php?myname={firstname} <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['pollurlplaceholdersnoproversion'] = 'With <a href="{$a}" target="_blank">Booking PRO</a> you can use placeholders within the poll URL.';
$string['pollurlteachers'] = 'Teachers poll url';
$string['pollurlteacherstemplate'] = 'Template for teachers poll url';
$string['pollurlteacherstext'] = 'Message for the poll url sent to teachers';
$string['pollurlteacherstextmessage'] = 'Please take the survey:
Survey URL: <a href="{pollurlteachers}" target="_blank">{pollurlteachers}</a>
';
$string['pollurlteacherstextsubject'] = 'Please take the survey';
$string['pollurltemplate'] = 'Template for poll url';
$string['pollurltemplate_desc'] = 'Here you can define a template for the poll url. This will be used for all new booking options.';
$string['pollurltemplateheading'] = 'Template for poll url';
$string['pollurltext'] = 'Message for sending poll url to booked users';
$string['pollurltextmessage'] = 'Please take the survey:
Survey URL: <a href="{pollurl}" target="_blank">{pollurl}</a>
';
$string['pollurltextsubject'] = 'Please take the survey';
$string['populatefromtemplate'] = 'Populate from template';
$string['postprogressstring'] = '% completed';
$string['potentialsubscribers'] = 'Potential subscribers';
$string['prepareimport'] = "Prepare Import";
$string['presence'] = "Presence";
$string['presencechanged'] = "Presence changed";
$string['presencechangedhistory'] = 'The attendance has been changed from "{$a->presenceold}" to "{$a->presencenew}".';
$string['presencechangedinfo'] = 'The attendance of {$a->relateduser} has been changed from "{$a->presenceold}" to "{$a->presencenew}".';
$string['presencecount'] = 'Presence count';
$string['presenceoptions'] = "Options for attendance status";
$string['presenceoptions_desc'] = "Which status should be possible?";
$string['presencestatustoissuecertificate'] = 'Certification issue with presence status <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['presencestatustoissuecertificate_desc'] = "If set, you can trigger the issue of a certificate ONLY with the chosen presence. The completion of the booking option then no longer issues a certificate.";
$string['previewcfg_allowupdate'] = 'Allow booking updates';
$string['previewcfg_bookingpolicy'] = 'Booking policy';
$string['previewcfg_cancancelbook'] = 'Allow cancellation';
$string['previewcfg_daystonotify'] = 'Days before event to notify participants';
$string['previewcfg_daystonotifyteachers'] = 'Days before event to notify teachers';
$string['previewcfg_duration'] = 'Default duration';
$string['previewcfg_eventtype'] = 'Event type';
$string['previewcfg_intro'] = 'Description / Intro';
$string['previewcfg_maxperuser'] = 'Max bookings per user';
$string['previewcfg_name'] = 'Name';
$string['previewcfg_notifyemail'] = 'Notification email address (participants)';
$string['previewcfg_notifyemailteachers'] = 'Notification email address (teachers)';
$string['previewcfg_organizatorname'] = 'Organizer name';
$string['previewcfg_paginationnum'] = 'Options per page';
$string['previewcfg_points'] = 'Points';
$string['previewcfg_pollurl'] = 'Poll / survey URL (participants)';
$string['previewcfg_pollurlteachers'] = 'Poll / survey URL (teachers)';
$string['previewcfg_pollurlteacherstext'] = 'Poll URL link text (teachers)';
$string['previewcfg_pollurltext'] = 'Poll URL link text (participants)';
$string['previewcfg_sendmail'] = 'Send confirmation email';
$string['previewcfg_sendmailtobooker'] = 'Send email to booker';
$string['previewcfg_showinapi'] = 'Show in API';
$string['previewcfg_switchtemplates'] = 'Users can switch between views';
$string['previewcfg_switchtemplatesselection'] = 'Views users can switch between';
$string['previewcfg_viewparam'] = 'Default view';
$string['previewlabel_active'] = 'Active';
$string['previewlabel_address'] = 'Address';
$string['previewlabel_appliesto'] = 'Applies to';
$string['previewlabel_availabilitywindow'] = 'Availability window';
$string['previewlabel_bookingcloses'] = 'Booking closes';
$string['previewlabel_bookingopens'] = 'Booking opens';
$string['previewlabel_days'] = 'Days';
$string['previewlabel_defaultprice'] = 'Default price';
$string['previewlabel_end'] = 'End';
$string['previewlabel_fieldcategory'] = 'Category';
$string['previewlabel_fielddefault'] = 'Default value';
$string['previewlabel_fieldname'] = 'Field name';
$string['previewlabel_fieldnewshortname'] = 'New shortname';
$string['previewlabel_fieldoptions'] = 'Selectable values';
$string['previewlabel_fieldrequired'] = 'Required';
$string['previewlabel_fieldshortname'] = 'Shortname';
$string['previewlabel_fieldtype'] = 'Field type';
$string['previewlabel_fieldunique'] = 'Unique values';
$string['previewlabel_identifier'] = 'Identifier';
$string['previewlabel_location'] = 'Location';
$string['previewlabel_mailbody'] = 'Mail text';
$string['previewlabel_mailsubject'] = 'Mail subject';
$string['previewlabel_markcompleted'] = 'Mark as completed';
$string['previewlabel_matchcount'] = 'Matching options';
$string['previewlabel_name'] = 'Name';
$string['previewlabel_optionfieldempty'] = 'Only where the field is empty';
$string['previewlabel_options'] = 'Options';
$string['previewlabel_participants'] = 'Participants';
$string['previewlabel_prices'] = 'Prices';
$string['previewlabel_question'] = 'Question';
$string['previewlabel_requestedtarget'] = 'Requested target';
$string['previewlabel_rulename'] = 'Rule name';
$string['previewlabel_seats'] = 'Seats';
$string['previewlabel_seatsperslot'] = 'Seats per slot';
$string['previewlabel_sessions'] = 'Sessions';
$string['previewlabel_slotlength'] = 'Slot length';
$string['previewlabel_sortorder'] = 'Sort order';
$string['previewlabel_start'] = 'Start';
$string['previewlabel_targetactivity'] = 'Booking activity';
$string['previewlabel_teacher'] = 'Teacher';
$string['previewlabel_template'] = 'Template';
$string['previewlabel_ticketconfirmidentity'] = 'Require identity confirmation';
$string['previewlabel_ticketdesign'] = 'Ticket design';
$string['previewlabel_ticketextrainfo'] = 'Additional ticket information';
$string['previewlabel_ticketpersonalized'] = 'Personalised ticket';
$string['previewlabel_updateexisting'] = 'Update existing bookings';
$string['previewlabel_valid'] = 'Valid';
$string['previewlabel_visibility'] = 'Visibility';
$string['previewlabel_waitinglist'] = 'Waiting list';
$string['previewlabel_weekdays'] = 'Weekdays';
$string['previewsummary_slotbooking'] = 'Bookable {$a->window} on {$a->weekdays}, {$a->duration}-min slots, capacity {$a->seats}, {$a->validity}.';
$string['previewtitle_addpricecategory'] = 'Add price category';
$string['previewtitle_bookusers'] = 'Book users';
$string['previewtitle_bulkupdate'] = 'Update multiple booking options';
$string['previewtitle_configureinstance'] = 'Update booking instance settings';
$string['previewtitle_createoption'] = 'Create booking option';
$string['previewtitle_createoptionfield'] = 'Create booking option field';
$string['previewtitle_createrule'] = 'Create rule from template';
$string['previewtitle_createslotbooking'] = 'Create slot booking option';
$string['previewtitle_updateoption'] = 'Update booking option';
$string['previewtitle_updateoptionfield'] = 'Change booking option field';
$string['previewtitle_updaterule'] = 'Update rule';
$string['previewtitle_updatetrainer'] = 'Update trainers';
$string['previewvalue_active'] = 'Active';
$string['previewvalue_alloptions'] = 'All options';
$string['previewvalue_andnmore'] = '+{$a} more';
$string['previewvalue_hidden'] = 'Hidden';
$string['previewvalue_inactive'] = 'Inactive';
$string['previewvalue_minutes'] = '{$a} minutes';
$string['previewvalue_noptions'] = '{$a} option(s)';
$string['previewvalue_sessions'] = '{$a} session(s)';
$string['previewvalue_sessions_none'] = 'No sessions resolved — the given dates are missing or invalid';
$string['previewvalue_ticketdesignunresolved'] = 'Design "{$a}" is unknown or ambiguous - it will not be saved';
$string['previewvalue_ticketsoff'] = 'No entry tickets';
$string['previewvalue_unlimited'] = 'Unlimited';
$string['previewvalue_visible'] = 'Visible';
$string['previewvalue_visiblelink'] = 'Visible via direct link only';
$string['previous'] = 'Previous';
$string['previouslybooked'] = 'Previously booked';
$string['price'] = 'Price';
$string['pricecategories'] = 'Booking: Price categories';
$string['pricecategoriessaved'] = 'Price categories were saved';
$string['pricecategoriessubtitle'] = '<p>Here you can define different price categories, e.g.
    special price categories for students, employees or externals.
    <b>Be careful:</b> Once you have added a category, you cannot delete it.
    Only disable or rename it.</p>';
$string['pricecategory'] = 'Price category';
$string['pricecategorychanged'] = 'Price category changed';
$string['pricecategorychoosehighest'] = 'Highest sorted price category is chosen first';
$string['pricecategorychoosehighest_desc'] = 'If a user has multiple price category identifiers in their user profile, the highest-ranked price category will be chosen first. By default, the lowest is chosen.';
$string['pricecategoryfallback'] = 'Fall back on default price category';
$string['pricecategoryfallback_desc'] = 'Use default price category when no machting cateogry is found';
$string['pricecategoryfield'] = 'User profile field for price category';
$string['pricecategoryfielddesc'] = 'Choose the user profile field, which stores the price category identifier for each user.';
$string['pricecategoryidentifier'] = 'Price category identifier';
$string['pricecategoryidentifier_help'] = 'Enter a short text to identify the category, e.g. "stud" or "acad".';
$string['pricecategoryname'] = 'Price category name';
$string['pricecategoryname_help'] = 'Enter the full name of the price category to be shown in booking options, e.g. "Student price".';
$string['pricecatsortorder'] = 'Sort order (number)';
$string['pricecatsortorder_help'] = 'Enter a full number. "1" means that the price category will be shown at first place, "2" at second place etc.';
$string['pricecurrency'] = 'Currency';
$string['pricefactor'] = 'Price factor';
$string['pricefactor_help'] = 'Specify a value by which to multiply the price. For example, to discount the prices by 20%, enter the value <b>0.8</b>.';
$string['priceformulaadd'] = 'Absolute value';
$string['priceformulaadd_help'] = 'Additional value to <strong>add</strong> to the result.';
$string['priceformulaheader'] = 'Price formula <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['priceformulaheader_desc'] = "Use a price formula to automatically calculate prices for booking options.";
$string['priceformulainfo'] = '<a data-toggle="collapse" data-bs-toggle="collapse" href="#priceformula" role="button" aria-expanded="false" aria-controls="priceformula">
<i class="fa fa-code"></i> Show JSON for price formula...
</a>
<div class="collapse" id="priceformula">
<samp>{$a->formula}</samp>
</div><br>
<a href="{$a->url}" target="_blank"><i class="fa fa-edit"></i> Edit formula...</a><br><br>
Below, you can additionally add a manual factor (multiplication) and an absolute value (addition) to be added to the formula.';
$string['priceformulaisactive'] = 'On saving, calculate prices with price formula (this will overwrite current prices).';
$string['priceformulamultiply'] = 'Manual factor';
$string['priceformulamultiply_help'] = 'Additional value to <strong>multiply</strong> the result with.';
$string['priceformulaoff'] = 'Prevent recalculation of prices';
$string['priceformulaoff_help'] = 'Activate this option, in order to prevent the function "Calculate all prices from
 instance with formula" from recalculating the prices for this booking option.';
$string['priceisalwayson'] = 'Prices always active';
$string['priceisalwayson_desc'] = 'If you activate this checkbox, you cannot deactive prices for individual booking options.
 However, you can still set a price of 0 EUR.';
$string['privacy:metadata:booking_bulk_check'] = 'Queued and parked rule mails of the bulk send check';
$string['privacy:metadata:booking_bulk_check:optionid'] = 'The booking option the mail is about';
$string['privacy:metadata:booking_bulk_check:ruleid'] = 'The booking rule that queued the mail';
$string['privacy:metadata:booking_bulk_check:scheduledtime'] = 'When the mail is due to go out';
$string['privacy:metadata:booking_bulk_check:status'] = 'Whether the mail is queued, parked, released or sent';
$string['privacy:metadata:booking_bulk_check:userid'] = 'The recipient of the mail';
$string['privacy:metadata:bookingaimessages'] = 'Individual messages within AI agent conversation threads.';
$string['privacy:metadata:bookingaimessages:content'] = 'The raw message text.';
$string['privacy:metadata:bookingaimessages:role'] = 'Message role: user, assistant, or system.';
$string['privacy:metadata:bookingaimessages:structuredjson'] = 'Structured state extracted from the message.';
$string['privacy:metadata:bookingaimessages:threadid'] = 'The thread this message belongs to.';
$string['privacy:metadata:bookingaimessages:timecreated'] = 'The time the message was created.';
$string['privacy:metadata:bookingaimessages:userid'] = 'The user ID this message belongs to.';
$string['privacy:metadata:bookingairuns'] = 'AI agent execution runs tracking actions to be or already executed.';
$string['privacy:metadata:bookingairuns:cmid'] = 'The course-module ID for this run.';
$string['privacy:metadata:bookingairuns:commandsjson'] = 'Validated commands as JSON.';
$string['privacy:metadata:bookingairuns:resultsjson'] = 'Per-command execution results as JSON.';
$string['privacy:metadata:bookingairuns:status'] = 'Run status (pending, queued, running, completed, failed).';
$string['privacy:metadata:bookingairuns:threadid'] = 'The thread this run belongs to.';
$string['privacy:metadata:bookingairuns:timecreated'] = 'The time the run was created.';
$string['privacy:metadata:bookingairuns:timemodified'] = 'The time the run was last modified.';
$string['privacy:metadata:bookingairuns:userid'] = 'The user ID who triggered this run.';
$string['privacy:metadata:bookingaithreads'] = 'AI conversation threads created by users for booking instances.';
$string['privacy:metadata:bookingaithreads:bookingid'] = 'The booking instance ID.';
$string['privacy:metadata:bookingaithreads:cmid'] = 'The course-module ID of the booking instance.';
$string['privacy:metadata:bookingaithreads:metadatajson'] = 'Analytics metadata stored as JSON.';
$string['privacy:metadata:bookingaithreads:status'] = 'Thread status (active or closed).';
$string['privacy:metadata:bookingaithreads:timecreated'] = 'The time the thread was created.';
$string['privacy:metadata:bookingaithreads:timemodified'] = 'The time the thread was last modified.';
$string['privacy:metadata:bookingaithreads:userid'] = 'The user ID who owns this thread.';
$string['privacy:metadata:bookinganswers'] = 'Represents a booking of an event';
$string['privacy:metadata:bookinganswers:bookingid'] = 'ID of the booking instance';
$string['privacy:metadata:bookinganswers:completed'] = 'User that booked has completed the task';
$string['privacy:metadata:bookinganswers:frombookingid'] = 'ID of connected booking';
$string['privacy:metadata:bookinganswers:notes'] = 'Additional notes';
$string['privacy:metadata:bookinganswers:numrec'] = 'Record number';
$string['privacy:metadata:bookinganswers:optionid'] = 'ID of the booking option';
$string['privacy:metadata:bookinganswers:status'] = 'Status info for this booking';
$string['privacy:metadata:bookinganswers:timecreated'] = 'Timestamp when booking was created';
$string['privacy:metadata:bookinganswers:timemodified'] = 'Timestamp when booking was last modified';
$string['privacy:metadata:bookinganswers:userid'] = 'User that is booked for this event';
$string['privacy:metadata:bookinganswers:waitinglist'] = 'True if user is on the waitinglist';
$string['privacy:metadata:bookingenrollinkbundles'] = 'Bundle of places';
$string['privacy:metadata:bookingenrollinkbundles:baid'] = 'ID of the bookinganswer';
$string['privacy:metadata:bookingenrollinkbundles:courseid'] = 'ID of the course';
$string['privacy:metadata:bookingenrollinkbundles:erlid'] = 'Hash value to double check';
$string['privacy:metadata:bookingenrollinkbundles:optionid'] = 'ID of the booking option';
$string['privacy:metadata:bookingenrollinkbundles:places'] = 'Total amount of places';
$string['privacy:metadata:bookingenrollinkbundles:timecreated'] = 'Timestamp when the record was created';
$string['privacy:metadata:bookingenrollinkbundles:timemodified'] = 'Timestamp when the record was last modified';
$string['privacy:metadata:bookingenrollinkbundles:userid'] = 'User ID for the record';
$string['privacy:metadata:bookingenrollinkbundles:usermodified'] = 'The user that modified';
$string['privacy:metadata:bookingenrollinkitems'] = 'The items that can be acquired in a bundle';
$string['privacy:metadata:bookingenrollinkitems:consumed'] = 'Flag for open or consumed';
$string['privacy:metadata:bookingenrollinkitems:erlid'] = 'Hash of the bundle';
$string['privacy:metadata:bookingenrollinkitems:timecreated'] = 'Timestamp when the record was created';
$string['privacy:metadata:bookingenrollinkitems:timemodified'] = 'Timestamp when the record was last modified';
$string['privacy:metadata:bookingenrollinkitems:userid'] = 'User ID for the record';
$string['privacy:metadata:bookinghistory'] = 'Logging the history of user interactions';
$string['privacy:metadata:bookinghistory:json'] = 'Additional data for the booking history';
$string['privacy:metadata:bookinghistory:status'] = 'Status number for the booking';
$string['privacy:metadata:bookinghistory:userid'] = 'The id of user that created the booking';
$string['privacy:metadata:bookingicalsequence'] = 'Ical sequence';
$string['privacy:metadata:bookingicalsequence:optionid'] = 'Booking option ID for ical';
$string['privacy:metadata:bookingicalsequence:sequencevalue'] = 'Ical sequence value';
$string['privacy:metadata:bookingicalsequence:userid'] = 'User ID for ical';
$string['privacy:metadata:bookingodtdeductions'] = 'This table is used to log if we want to deduct a part of a teachers salary if (s)he has missing hours.';
$string['privacy:metadata:bookingodtdeductions:optiondateid'] = 'The option date ID';
$string['privacy:metadata:bookingodtdeductions:reason'] = 'Reason for the deduction.';
$string['privacy:metadata:bookingodtdeductions:timecreated'] = 'The time created';
$string['privacy:metadata:bookingodtdeductions:timemodified'] = 'The time last modified';
$string['privacy:metadata:bookingodtdeductions:userid'] = 'Userid of the teacher who gets a deduction for this option date.';
$string['privacy:metadata:bookingodtdeductions:usermodified'] = 'The user that modified';
$string['privacy:metadata:bookingoptiondatesanswers'] = 'Status of optiondates for user';
$string['privacy:metadata:bookingoptiondatesanswers:json'] = 'Extra data';
$string['privacy:metadata:bookingoptiondatesanswers:notes'] = 'Notes';
$string['privacy:metadata:bookingoptiondatesanswers:optiondateid'] = 'ID of the option date';
$string['privacy:metadata:bookingoptiondatesanswers:optionid'] = 'ID of the option';
$string['privacy:metadata:bookingoptiondatesanswers:status'] = 'Status number';
$string['privacy:metadata:bookingoptiondatesanswers:timecreated'] = 'The time created';
$string['privacy:metadata:bookingoptiondatesanswers:timemodified'] = 'The time last modified';
$string['privacy:metadata:bookingoptiondatesanswers:userid'] = 'User ID for the record';
$string['privacy:metadata:bookingoptiondatesanswers:usermodified'] = 'The user that modified';
$string['privacy:metadata:bookingoptiondatesteachers'] = 'Track teachers for each session.';
$string['privacy:metadata:bookingoptiondatesteachers:optiondateid'] = 'ID of the option date';
$string['privacy:metadata:bookingoptiondatesteachers:userid'] = 'The userid of the teacher.';
$string['privacy:metadata:bookingpendingdata'] = 'Data a user entered before booking (form values, slot selection), kept for a reservation in the shopping cart until the user is booked, at most 48 hours';
$string['privacy:metadata:bookingpendingdata:area'] = 'Kind of data (e.g. form values or slot selection)';
$string['privacy:metadata:bookingpendingdata:json'] = 'The entered data';
$string['privacy:metadata:bookingpendingdata:optionid'] = 'ID of the booking option';
$string['privacy:metadata:bookingpendingdata:timecreated'] = 'The time the data was kept';
$string['privacy:metadata:bookingpendingdata:userid'] = 'ID of the user who entered the data';
$string['privacy:metadata:bookingratings'] = 'Your rating of an event';
$string['privacy:metadata:bookingratings:optionid'] = 'ID of the rated booking option';
$string['privacy:metadata:bookingratings:rate'] = 'Rate that was assigned';
$string['privacy:metadata:bookingratings:userid'] = 'User that rated this event';
$string['privacy:metadata:bookingslotmoves'] = 'Pending and committed moves (rebookings) of a user\'s booked slots including the price difference';
$string['privacy:metadata:bookingslotmoves:baid'] = 'ID of the booking answer being moved';
$string['privacy:metadata:bookingslotmoves:expiry'] = 'Expiry timestamp of a pending move';
$string['privacy:metadata:bookingslotmoves:identifier'] = 'Shopping cart checkout identifier once the move is committed';
$string['privacy:metadata:bookingslotmoves:newslots'] = 'The target slots of the move';
$string['privacy:metadata:bookingslotmoves:oldslots'] = 'The given-up slots of the move';
$string['privacy:metadata:bookingslotmoves:optionid'] = 'ID of the booking option the slot move belongs to';
$string['privacy:metadata:bookingslotmoves:pricedelta'] = 'Price difference (new minus old) fixed at creation time';
$string['privacy:metadata:bookingslotmoves:status'] = 'Status of the move (pending, committed or cancelled)';
$string['privacy:metadata:bookingslotmoves:timecreated'] = 'Time the slot move was created';
$string['privacy:metadata:bookingslotmoves:timemodified'] = 'Time the slot move was last modified';
$string['privacy:metadata:bookingslotmoves:userid'] = 'User whose booked slots are moved';
$string['privacy:metadata:bookingslotstudentteacher'] = 'Teacher assigned to a student for a slot booking option';
$string['privacy:metadata:bookingslotstudentteacher:optionid'] = 'ID of the booking option';
$string['privacy:metadata:bookingslotstudentteacher:teacherid'] = 'User ID of the assigned teacher';
$string['privacy:metadata:bookingslotstudentteacher:timecreated'] = 'Time the assignment was created';
$string['privacy:metadata:bookingslotstudentteacher:timemodified'] = 'Time the assignment was last modified';
$string['privacy:metadata:bookingslotstudentteacher:userid'] = 'User (student) the teacher is assigned to';
$string['privacy:metadata:bookingsubbookinganswers'] = 'Stores the anwers (the bookings) of a user for a particular subbooking.';
$string['privacy:metadata:bookingsubbookinganswers:itemid'] = 'itemid can be the same as sboptionid, but there are some types (eg. timeslots which provide slots) where one sboptionid provides a lot of itemids.';
$string['privacy:metadata:bookingsubbookinganswers:json'] = 'supplementary data if necessary';
$string['privacy:metadata:bookingsubbookinganswers:optionid'] = 'The option ID';
$string['privacy:metadata:bookingsubbookinganswers:sboptionid'] = 'id of the booked subbooking';
$string['privacy:metadata:bookingsubbookinganswers:status'] = 'The bookings status, as in booked, waiting list, in the shopping cart, on a notify list or deleted';
$string['privacy:metadata:bookingsubbookinganswers:timecreated'] = 'The time created';
$string['privacy:metadata:bookingsubbookinganswers:timeend'] = 'Timestamp for end time of this booking';
$string['privacy:metadata:bookingsubbookinganswers:timemodified'] = 'The time last modified';
$string['privacy:metadata:bookingsubbookinganswers:timestart'] = 'Timestamp for start time of this booking';
$string['privacy:metadata:bookingsubbookinganswers:userid'] = 'Userid of the booked user.';
$string['privacy:metadata:bookingsubbookinganswers:usermodified'] = 'The user that modified';
$string['privacy:metadata:bookingsyncattempts'] = 'Log of individual enrolment synchronisation attempts (enrol/unenrol) per user for diagnostics';
$string['privacy:metadata:bookingsyncattempts:action'] = 'Whether the attempt was an enrolment or an unenrolment';
$string['privacy:metadata:bookingsyncattempts:bookingoptionid'] = 'ID of the booking option';
$string['privacy:metadata:bookingsyncattempts:reasoncode'] = 'Result code of the attempt';
$string['privacy:metadata:bookingsyncattempts:reasonmessage'] = 'Human-readable result message of the attempt';
$string['privacy:metadata:bookingsyncattempts:syncruleid'] = 'ID of the sync rule that triggered the attempt';
$string['privacy:metadata:bookingsyncattempts:timecreated'] = 'Time of the attempt';
$string['privacy:metadata:bookingsyncattempts:userid'] = 'User the enrol/unenrol attempt was made for';
$string['privacy:metadata:bookingteachers'] = 'Teacher(s) of an event';
$string['privacy:metadata:bookingteachers:bookingid'] = 'ID of booking instance for teacher';
$string['privacy:metadata:bookingteachers:calendarid'] = 'ID of calendar event for teacher';
$string['privacy:metadata:bookingteachers:completed'] = 'If task is completed for the teacher';
$string['privacy:metadata:bookingteachers:optionid'] = 'ID of the booking option which is taught';
$string['privacy:metadata:bookingteachers:userid'] = 'User that is teaching this event';
$string['privacy:metadata:bookingteacherunavailability'] = 'Unavailability periods of teachers for slot booking';
$string['privacy:metadata:bookingteacherunavailability:optionid'] = 'ID of the booking option';
$string['privacy:metadata:bookingteacherunavailability:reason'] = 'Reason for the unavailability';
$string['privacy:metadata:bookingteacherunavailability:teacherid'] = 'User ID of the teacher who is unavailable';
$string['privacy:metadata:bookingteacherunavailability:timecreated'] = 'Time the unavailability was created';
$string['privacy:metadata:bookingteacherunavailability:unavailablefrom'] = 'Start of the unavailability period';
$string['privacy:metadata:bookingteacherunavailability:unavailableuntil'] = 'End of the unavailability period';
$string['privacy:metadata:bookingtickets'] = 'Entry tickets issued for booking answers, including a data snapshot used to render the ticket PDF';
$string['privacy:metadata:bookingtickets:answerid'] = 'Id of the booking answer the ticket was created for';
$string['privacy:metadata:bookingtickets:code'] = 'Unique verification code of the ticket, encoded in its QR code';
$string['privacy:metadata:bookingtickets:json'] = 'Snapshot of the booking option and user data (e.g. the full name) at ticket creation, used to render the PDF';
$string['privacy:metadata:bookingtickets:optionid'] = 'Id of the booking option the ticket belongs to';
$string['privacy:metadata:bookingtickets:personalized'] = 'Whether the ticket is only valid for the registered holder';
$string['privacy:metadata:bookingtickets:status'] = 'Whether the ticket is valid or cancelled';
$string['privacy:metadata:bookingtickets:timecreated'] = 'Time the ticket was created';
$string['privacy:metadata:bookingtickets:timemodified'] = 'Time the ticket was last modified';
$string['privacy:metadata:bookingtickets:timerevoked'] = 'Time the ticket was cancelled';
$string['privacy:metadata:bookingtickets:userid'] = 'Id of the user holding the ticket';
$string['privacy:metadata:bookinguserevents'] = 'User events in calendar';
$string['privacy:metadata:bookinguserevents:eventid'] = 'ID of event in events table';
$string['privacy:metadata:bookinguserevents:optiondateid'] = 'ID of optiondate (session) for user event';
$string['privacy:metadata:bookinguserevents:optionid'] = 'ID of booking option for user event';
$string['privacy:metadata:bookinguserevents:userid'] = 'User ID for user event';
$string['privacy:metadata:bookingwaitlistdeclines'] = 'Lockout ledger for users who declined or let a waiting list offer expire';
$string['privacy:metadata:bookingwaitlistdeclines:optionid'] = 'ID of the booking option';
$string['privacy:metadata:bookingwaitlistdeclines:reason'] = 'Reason for the lockout (declined or expired)';
$string['privacy:metadata:bookingwaitlistdeclines:timecreated'] = 'Time the lockout was created';
$string['privacy:metadata:bookingwaitlistdeclines:userid'] = 'ID of the user';
$string['privacy:metadata:bookingwaitlistoffers'] = 'Waiting list offers and decisions per user';
$string['privacy:metadata:bookingwaitlistoffers:expiresat'] = 'Time the offer expires';
$string['privacy:metadata:bookingwaitlistoffers:offeredat'] = 'Time the offer was made';
$string['privacy:metadata:bookingwaitlistoffers:optionid'] = 'ID of the booking option';
$string['privacy:metadata:bookingwaitlistoffers:status'] = 'Status of the offer';
$string['privacy:metadata:bookingwaitlistoffers:timecreated'] = 'Time the offer record was created';
$string['privacy:metadata:bookingwaitlistoffers:userid'] = 'ID of the user';
$string['privacy:metadata:restscript'] = 'The booking action "Execute REST script" sends booking data to an external REST endpoint. Data is only transmitted if a trainer or admin has explicitly configured such an action on a booking option; the target endpoint is part of that configuration.';
$string['privacy:metadata:restscript:customform'] = 'The answers the user entered into the custom booking form of the booking option.';
$string['privacy:metadata:restscript:email'] = 'The e-mail address of the booking user (only if the action is configured to send user parameters).';
$string['privacy:metadata:restscript:firstname'] = 'The first name of the booking user (only if the action is configured to send user parameters).';
$string['privacy:metadata:restscript:lastname'] = 'The last name of the booking user (only if the action is configured to send user parameters).';
$string['privacy:metadata:restscript:placeholders'] = 'Values substituted for placeholders in the configured JSON request body, which can include user profile data (e.g. first name, last name, e-mail, username, user ID) and details of the booking.';
$string['privacy:metadata:restscript:username'] = 'The username of the booking user (only if the action is configured to send user parameters).';
$string['problemsofcohortorgroupbooking'] = '<br><p>Not all users could be booked with cohort booking:</p>
<ul>
<li>{$a->notenrolledusers} users are not enrolled in the course</li>
<li>{$a->notsubscribedusers} users not booked for other reasons</li>
</ul>
<p>The reason is probably that the users to be booked are not enrolled in this course and you do not have the mod/booking:bookanyone capability</p>';
$string['problemwithdate'] = 'Please verify dates';
$string['profeatures:appearance'] = '<ul>
<li><b>hide Wunderbyte logo and link</b></li>
<li><b>collapse description</b></li>
<li><b>collapse show dates</b></li>
<li><b>turn off modals</b></li>
<li><b>options for attendance status</b></li>
</ul>';
$string['profeatures:approval'] = '<ul>
<li><b>Approval workflows (Bookings have to be approved by specific users)</b></li>
</ul>';
$string['profeatures:automaticcoursecreation'] = '<ul>
<li><b>booking option custom field to be used as course category</b></li>
<li><b>mark course with tags to use as templates</b></li>
</ul>';
$string['profeatures:availabilityinfotexts'] = '<ul>
<li><b>show availability info for booking places</b></li>
<li><b>enable “booking places low” message</b></li>
<li><b>show availability info for waiting list</b></li>
<li><b>enable “waiting list places low” message</b></li>
<li><b>show place on waiting list</b></li>
</ul>';
$string['profeatures:boactions'] = '<ul>
<li><b>activate actions after booking</b></li>
</ul>';
$string['profeatures:cachesettings'] = '<ul>
<li><b>No caching of bookingoption settings</b></li>
<li><b>No caching of booking answers</b></li>
</ul>';
$string['profeatures:calendarcustomdescriptions'] = '<ul>
<li><b>Ability to create a custom description for iCal attachment files that supports placeholders.</b></li>
<li><b>Ability to create a custom description for calendar events that supports placeholders.</b></li>
</ul>';
$string['profeatures:cancellationsettings'] = '<ul>
<li><b>adjustable cancellation period</b></li>
<li><b>cancellation cool off period (seconds)</b></li>
</ul>';
$string['profeatures:conditionssettings'] = '<ul>
<li><b>site-wide configuration of the availability conditions of the booking process (relative booking times, SQL availability filter, handling of overlapping bookings and more)</b></li>
</ul>';
$string['profeatures:duplicationrestoreoption'] = '<ul>
<li><b>duplicate moodle course when duplicating a booking option</b></li>
</ul>';
$string['profeatures:enablefavoritestoggle'] = '<ul>
<li>Users can mark booking options as favorites using a star icon.</li>
<li>A personal "My favorites" tab can be enabled per Booking instance.</li>
</ul>';
$string['profeatures:overbooking'] = '<ul>
<li><b>allow overbooking</b></li>
</ul>';
$string['profeatures:pollurltemplateheading'] = '<ul>
<li><b>Template for poll url</b></li>
</ul>';
$string['profeatures:priceformula'] = '<ul>
<li><b>use price formula to automatically calculate prices</b></li>
<li><b>apply unit factor</b></li>
<li><b>round prices</b></li>
</ul>';
$string['profeatures:progressbars'] = '<ul>
<li><b>show progress bars of time passed (for booking option)</b></li>
<li><b>make progress bars collapsible</b></li>
</ul>';
$string['profeatures:selflearningcourse'] = '<ul>
<li><b>activate booking options with fixed duration (e.g. for self-learning courses)</b></li>
<li><b>define a custom name for this type (e.g. "Self-learning course")</b></li>
</ul>';
$string['profeatures:shortcodes'] = '<ul>
<li><b>Shortcodes to show booking options on any page</b></li>
</ul>';
$string['profeatures:slotbooking'] = '<ul>
<li><b>turn any booking option into a flexible slot booking experience</b></li>
<li><b>let participants pick appointments in list or calendar view</b></li>
<li><b>support advanced slot rules like custom durations and examiner selection</b></li>
</ul>';
$string['profeatures:subbookings'] = '<ul>
<li><b>activate subbookings</b></li>
</ul>';
$string['profeatures:tabwhatsnew'] = '<ul>
<li><b>Tab "What\'s new?" for recently made visible (or newly published) booking options</b></li>
<li><b>The number of days for which a booking option is considered "new" can be configured</b></li>
<li><b>Tab can be named individually.</b></li>
</ul>';
$string['profeatures:teachers'] = '<ul>
<li><b>add links to teacher pages</b></li>
<li><b>login for teacher pages not necessary</b></li>
<li><b>always show teacher’s email addresses to everyone</b></li>
<li><b>show teacher’s email addresses to booked users</b></li>
<li><b>teachers can send email to all booked users using own mail client</b></li>
<li><b>teachers of booking option are assigned to fitting role</b></li>
</ul>';
$string['profeatures:unenroluserswithoutaccess'] = '<ul>
<li><b>Delete bookings of users who have lost access to the course containing the booking.</b></li>
</ul>';
$string['profilepicture'] = 'Profile picture';
$string['progressbars'] = 'Progress bars of time passed <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['progressbars_desc'] = 'Get a visual representation of the time which has already passed for a booking option.';
$string['progressbarscollapsible'] = 'Make progress bars collapsible';
$string['prolicensefeatures'] = '<p>You need a Booking PRO license if you want to use this feature.
Purchasing a Pro license will allow you to use the following features:</p>';
$string['proversion:extraviews'] = 'With Booking PRO you can use additional views like cards view or list view with images.';
$string['proversiononly'] = 'Upgrade to Booking PRO to use this feature.';
$string['purgecacheactionbefore'] = 'Purges the cache before shortcode execution iteration begins';
$string['purgecacheactioninbetween'] = 'Purges the cache before each shortcode execution';
$string['qrenrollink'] = "QR code for enrolment link";
$string['qrid'] = "qr_id";
$string['qrusername'] = "qr_username";
$string['question'] = "Question";
$string['ratings'] = 'Bookingoption ratings';
$string['ratingsuccessful'] = 'The ratings were successfully updated';
$string['reallydeleteaction'] = 'Really delete?';
$string['reason'] = 'Reason';
$string['recalculateall'] = 'Calculate all prices';
$string['recalculateprices'] = 'Calculate all prices from instance with formula';
$string['recentupdatescountlabel'] = '{$a->filteredrecords} of {$a->totalrecords} updates found';
$string['recommendedin'] = "Shortcode to show a list of booking options which should be recommended in a given course.
 To use this, add a booking customfield with the shortname 'recommendedin' and comma separated values with the shortnames
 of the courses you want to show this recommendations. So: When you want recommend option1 to the participants enroled in
 Course 1 (course1), then you need to set the customfield 'recommendedin' from within the booking option to 'course1'.";
$string['recordsimported'] = 'Booking options imported via csv';
$string['recordsimporteddescription'] = '{$a} booking options imported via csv';
$string['recreategroup'] = 'Recreate group in the target course and enrol users in group';
$string['recurringactioninfo'] = 'This action will be executed when you save this form (by clicking on "Save" button). <b>Be careful</b>, this can not be undone!';
$string['recurringchildoptions'] = 'Children of this booking option:';
$string['recurringheader'] = '<i class="fa fa-fw fa-repeat" aria-hidden="true"></i>&nbsp;Recurring options';
$string['recurringmultiparenting'] = 'Create recurring options repeatedly from same parent';
$string['recurringmultiparenting_desc'] = 'If a booking option is already a "parent" should it be possible to create another set of recurring options?';
$string['recurringnotpossibleinfo'] = '<div class="alert alert-info" role="alert">
    It’s not possible to create children for this booking option, since it’s already linked to other options (as mother or as child).
    </div>';
$string['recurringoptions'] = 'Recurring booking options';
$string['recurringparentoption'] = 'Parent of this option:';
$string['recurringsameparentoptions'] = 'Bookingoption(s) with same parent:';
$string['recurringsaveinfo'] = '<div class="alert alert-info" role="alert">
                                <strong>Attention:</strong> Please save any changes before creating recurring booking options. Otherwise, your changes will not be applied to the new options.
                                </div>';
$string['recurringselectapplysiblings'] = 'Apply changes to all following options with same parent?';
$string['recurringsettingsheader'] = 'Recurring Booking options  <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['recurringsettingsheader_desc'] = 'Settings for booking options and possible children';
$string['redirectonlogintocourse'] = 'Redirect logged-out users to course';
$string['redirectonlogintocourse_desc'] = 'If enabled, users will be redirected to the booked course after logging in instead of the booking details page.';
$string['relatedcourseidneeded'] = 'A related course is needed because of your availabilty condition(s).';
$string['reminder1sent'] = 'First reminder sent';
$string['reminder2sent'] = 'Second reminder sent';
$string['reminderslot'] = 'The booked slot this reminder is about (date, start and end). Only in rules with the date field "Start of every booked slot".';
$string['reminderteachersent'] = 'Teacher reminder sent';
$string['removeafterminutes'] = 'Remove activity completion after N minutes';
$string['removeoptionfromfavorites'] = 'Remove from favorites';
$string['removeresponses'] = 'Remove all responses';
$string['removeuseronunenrol'] = 'Remove user from booking upon unenrolment from associated course?';
$string['reoccurringdatestring'] = 'Weekday, start and end time (Day, HH:MM - HH:MM)';
$string['reoccurringdatestring_help'] = 'Enter a text in the following format:
    "Day, HH:MM - HH:MM", e.g. "Monday, 10:00 - 11:00" or "Sun 09:00-10:00" or "block" for blocked events.';
$string['reoccurringdatestringerror'] = 'Enter a text in the following format:
    Day, HH:MM - HH:MM or "block" for blocked events.';
$string['repeatthisbooking'] = 'Repeat this option';
$string['report1deprecated'] = 'The page "Manage bookings" is deprecated and will be removed in a future version.';
$string['report1deprecationwarning'] = 'This page will soon be replaced by a modernised version: <a href="{$a}">Bookings Tracker - Give it a try!</a>';
$string['report2breadcrumbs'] = 'Bookings Tracker navigation';
$string['report2columnsconfighint'] = 'The columns shown here can be configured in the <a href="{$a->url}">settings of the booking instance</a>, section "{$a->section}" &gt; "{$a->field}".';
$string['report2gotoscopepage'] = 'Open "{$a}" in a new tab';
$string['report2labelcourse'] = 'Moodle course';
$string['report2labelinstance'] = 'Booking instance';
$string['report2labeloption'] = 'Booking option';
$string['report2labeloptiondate'] = 'Date';
$string['report2labelsystem'] = 'Site';
$string['report2showoptiondetails'] = 'Show report details for {$a}';
$string['reportfields'] = 'Report fields';
$string['reportremindermessage'] = '{bookingdetails}';
$string['reportremindersubject'] = 'Reminder: Your booked course';
$string['reportrequirecourselogin'] = 'Course login required for the booked users report';
$string['reportrequirecourselogin_desc'] = 'If enabled (default), users must be enrolled in the course (or the course must allow guest access) to open the booked users report (report.php). If disabled, a site login is enough; the capability checks of the report still apply, so only teachers of the booking option or users with the required capabilities can see it.';
$string['requirepreviousoptionstobebooked'] = 'Activate condition: User has to book the previous bookingoption to be able to book the following option.';
$string['reserveddeleted'] = 'Reserved User deleted';
$string['reservedusers'] = 'Shortterm reservations';
$string['reset'] = 'Reset';
$string['responses'] = 'Responses';
$string['responsesfields'] = 'Fields in participants list';
$string['responsesto'] = 'Responses to {$a} ';
$string['responsible'] = 'Responsible';
$string['responsiblecontact'] = 'Responsible contact(s)';
$string['responsiblecontact_help'] = 'Choose contact(s) which are responsible for this booking option.
This is not supposed to be the teacher!';
$string['responsiblecontactcanedit'] = 'Allow responsible contacts to edit';
$string['responsiblecontactcanedit_desc'] = 'Activate this setting if you want to allow responsible contact persons
to edit their booking options and to see and edit the list of booked users.<br>
<b>Important:</b> The responsible contact person additionally needs the capability
<b>mod/booking:editownoption</b>.';
$string['responsiblecontactenroltocourse'] = 'Enrol responsible contact person to connected Moodle course';
$string['responsiblecontactenroltocourse_desc'] = 'Please also define the role the responsible contact person should have in the connected Moodle course.';
$string['responsiblecontacts'] = 'Responsible contact(s) of the booking option, rendered as "Firstname Lastname (email)".';
$string['responsiblecontactshowfirstteacher'] = 'On details page, if no responsible contact is set, show the first teacher as responsible contact.';
$string['restresponse'] = "rest_response";
$string['restrictanswerperiodclosing'] = 'Booking is possible only <b>until</b> a certain date';
$string['restrictanswerperiodopening'] = 'Booking is possible only <b>after</b> a certain date';
$string['restrictavailabilityforinstance'] = 'Apply access restrictions of booking instances to booking options';
$string['restrictavailabilityforinstance_desc'] = 'If you activate this feature and you have access restrictions on your booking instance,
these restrictions will also apply to booking options even if they are used in a shortcode like [courselist].';
$string['restscriptexecuted'] = 'After the rest call has been executed';
$string['restscriptfailed'] = 'Script execution has failed';
$string['restscriptsuccess'] = 'Rest script execution';
$string['resultofcohortorgroupbooking'] = '<p>This is the result of your cohort booking:</p>
<ul>
<li>{$a->sumcohortmembers} users found in the selected cohorts</li>
<li>{$a->sumgroupmembers} users found in the selected groups</li>
<li><b>{$a->subscribedusers} users where booked for this option</b></li>
</ul>';
$string['returnurl'] = "Url to return to";
$string['reviewed'] = 'Reviewed';
$string['rootcategory'] = 'Root';
$string['roundpricesafterformula'] = 'Round prices (price formula)';
$string['roundpricesafterformula_desc'] = 'If active, prices will be rounded to full numbers (no decimals) after the <strong>price formula</strong> has been applied.';
$string['rowupdated'] = 'Row was updated.';
$string['rulecustomprofilefield'] = 'Custom user profile field';
$string['rulecustomprofilefieldofdeputy'] = 'Custom user profile field of deputy';
$string['rulecustomprofilefieldsupervisor'] = 'Custom user profile field of supervisor';
$string['ruledatefield'] = 'Date field';
$string['ruledays'] = 'Number of days';
$string['ruledaysbefore'] = 'Trigger n days in relation to a certain date';
$string['ruledaysbefore_desc'] = 'Choose a date field of booking options and the number of days in relation to that date.';
$string['ruleevent'] = 'Event';
$string['ruleeventcondition'] = 'Execute when...';
$string['rulemailtemplate'] = 'Mail template';
$string['rulename'] = "Custom name for the rule";
$string['ruleoperator'] = 'Operator';
$string['ruleoptionfield'] = 'Option field to compare';
$string['ruleoptionfieldaddress'] = 'Address (address)';
$string['ruleoptionfieldbookingclosingtime'] = 'End of allowed booking period (bookingclosingtime)';
$string['ruleoptionfieldbookingopeningtime'] = 'Start of allowed booking period (bookingopeningtime)';
$string['ruleoptionfieldcourseendtime'] = 'End (courseendtime)';
$string['ruleoptionfieldcoursestarttime'] = 'Begin (coursestarttime)';
$string['ruleoptionfieldfilter'] = 'Only for booking options with this field';
$string['ruleoptionfieldfilter_help'] = 'Optionally restrict this rule to booking options which have a certain value in one of their fields.
Standard fields as well as custom fields of booking options can be used.
Choose "No filter" if the rule should be applied to all booking options, as before.
The value is checked a second time right before the action (e.g. sending the mail) is executed.';
$string['ruleoptionfieldfilternofilter'] = 'No filter (rule applies to all booking options)';
$string['ruleoptionfieldfiltervalue'] = 'Value of the field';
$string['ruleoptionfieldfiltervalue_help'] = 'The comparison is not case sensitive. For custom fields which can hold several values, use the operator "contains".';
$string['ruleoptionfieldidentifier'] = 'Unique identifier (identifier)';
$string['ruleoptionfieldlocation'] = 'Location (location)';
$string['ruleoptionfieldoperatorcontains'] = 'contains';
$string['ruleoptionfieldoperatorempty'] = 'field is empty';
$string['ruleoptionfieldoperatorequals'] = 'has exactly this value';
$string['ruleoptionfieldoperatornotcontains'] = 'does not contain';
$string['ruleoptionfieldoperatornotempty'] = 'field is not empty';
$string['ruleoptionfieldoperatornotequals'] = 'does not have exactly this value';
$string['ruleoptionfieldoptiondatestarttime'] = 'Start of every session (date)';
$string['ruleoptionfieldpollurl'] = 'Poll url (pollurl)';
$string['ruleoptionfieldpollurlteachers'] = 'Teachers poll url (pollurlteachers)';
$string['ruleoptionfieldselflearningcourseenddate'] = 'End date of self-learning course';
$string['ruleoptionfieldslotstarttime'] = 'Start of every booked slot';
$string['ruleoptionfieldtext'] = 'Name of the booking option (text)';
$string['ruleoptionfieldtype'] = 'Option type (type): 0 = default, 1 = self-learning course, 2 = slot booking';
$string['rulereactonchangeevent_desc'] = 'For the "Booking option updated" event, you can specify options here: <a href="{$a}">Booking Plugin Settings</a>.';
$string['rulereactonevent'] = "React on event";
$string['rulereactonevent_desc'] = "Choose an event that should trigger the rule.<br>
<b>Hint:</b> You can use the placeholder <code>{eventdescription}</code> to show a description of the event.";
$string['rulereactoneventaftercompletion'] = "Number of days after end of booking option, where rule still applies";
$string['rulereactoneventaftercompletion_help'] = "Leave this field empty or set to 0 if you want to keep executing the action. You can use negative numbers if the rule should be suspended before the specified courseend.";
$string['rulereactoneventcancelrules'] = 'Skip this rule';
$string['rulesendmailcpf'] = '[Preview] Send an e-mail to user with custom profile field';
$string['rulesendmailcpf_desc'] = 'Choose an event that should trigger the "Send an e-mail" rule. Enter an e-mail template
 (you can use placeholders like {bookingdetails}) and define to which users the e-mail should be sent.
  Example: All users having the value "Vienna center" in a custom user profile field called "Study center".';
$string['rulesheader'] = '<i class="fa fa-fw fa-pencil-square" aria-hidden="true"></i>&nbsp; Rules';
$string['rulesincontextglobalheader'] = '<a href="{$a}" target="_blank">Global rules</a>';
$string['rulesincontextheader'] = '<a href="{$a->rulesincontexturl}" target="_blank">Rules in bookinginstance "{$a->bookingname}"</a>';
$string['rulesnotfound'] = 'No rules found for this bookingoption';
$string['rulespecifictime'] = 'Trigger at certain time in relation to a certain date';
$string['rulespecifictime_desc'] = 'Choose a date field of booking options and a certain timespan before or after that date.';
$string['rulespecifictimeafter'] = 'After';
$string['rulespecifictimebefore'] = 'Before';
$string['rulespecifictimebeforeafter'] = 'Before or after?';
$string['rulespecifictimebeforeafter_help'] = 'If your timespan is 0 then it does not matter if you choose before or after.';
$string['rulespecifictimeduration'] = 'Timespan before/after the chosen date';
$string['rulessettings'] = "Settings for Booking Rules";
$string['rulessettingsdesc'] = 'Settings that apply to the <a href="{$a}">Booking Rules Feature</a>.';
$string['ruletemplatebookingoptioncompleted'] = "Template - Bookingoption completed with poll";
$string['ruletemplatebookingoptioncompletedbody'] = "You have completed the following booking option:<br>{bookingdetails}<br> Please participate in the Poll. Poll link: {pollurl} <br>To the course: {courselink}<br>View all booking options: {bookinglink}";
$string['ruletemplatebookingoptioncompletedsubject'] = "Bookingoption completed";
$string['ruletemplatebookingoptionuncompleted'] = "Template - Bookingoption completion undone";
$string['ruletemplatebookingoptionuncompletedbody'] = "The completion of the following booking option has been undone:<br>{bookingdetails}";
$string['ruletemplatebookingoptionuncompletedsubject'] = "Completion undone";
$string['ruletemplateconfirmbooking'] = "Template - Confirm booking";
$string['ruletemplateconfirmbookingbody'] = "Dear {firstname} {lastname},<br>Thank you very much for your booking<br>{bookingdetails}<br>All the best!";
$string['ruletemplateconfirmbookingsubject'] = "You have successfully booked";
$string['ruletemplateconfirmwaitinglist'] = "Template - Confirm waiting list";
$string['ruletemplateconfirmwaitinglistbody'] = "Dear {firstname} {lastname},<br>You are on the waiting list<br>{bookingdetails}<br>All the best!";
$string['ruletemplateconfirmwaitinglistsubject'] = "You are on the waiting list";
$string['ruletemplatecourseupdate'] = "Template - Updates";
$string['ruletemplatecourseupdatebody'] = "This is new: <br> {changes} <br> Click the following link to view the change(s) and an overview of all bookings: {bookinglink}";
$string['ruletemplatecourseupdatesubject'] = "Your booking \"{title}\" has changed";
$string['ruletemplatedaysbefore'] = "Template - Notification n days before start";
$string['ruletemplatedaysbeforebody'] = "Your booking starts in a few days: {bookingdetails} <br> Name: {participant} <br> To get an overview of all bookings, click on the following link:{bookinglink}<br> Here is the link to the course: {courselink}";
$string['ruletemplatedaysbeforesubject'] = "Your booking starts in a few days";
$string['ruletemplatepaymentconfirmation'] = "Template - Payment for booking is confirmed";
$string['ruletemplatepaymentconfirmationbody'] = "Thank you for your booking!<br>Your booking {Title} with the price: {price} has been successfully made.<br>Here is the confirmation link:<br>{bookingconfirmationlink}<br>Here is the course link:<br>{courselink}<br>Best regards";
$string['ruletemplatepaymentconfirmationsubject'] = "Payment for {Title} confirmed";
$string['ruletemplateselectusersuseradded'] = 'Template - User added to "Only specific user(s) are allowed to book"';
$string['ruletemplateselectusersuseraddedbody'] = 'Dear {firstname} {lastname},<br>you have been added to the users who are allowed to book "{title}":<br>{bookingdetails}<br>You can book here: {bookingoptiondetaillink}';
$string['ruletemplateselectusersuseraddedsubject'] = 'You can now book "{title}"';
$string['ruletemplatesessionreminders'] = 'Template - Reminder before each session (date)';
$string['ruletemplatesessionremindersbody'] = 'Good day {firstname} {lastname},<br>the next session of "{title}" will start soon:<br><br>{bookingdetails}';
$string['ruletemplatesessionreminderssubject'] = 'A new session of {Title} will start soon';
$string['ruletemplatetrainercancellation'] = "Template - Booking option cancellation - Mail to teachers";
$string['ruletemplatetrainercancellationbody'] = "Good day {firstname} {lastname},<br>unfortunately, the following event had to be cancelled:<br>
Event: {Title}<br>Best regards";
$string['ruletemplatetrainercancellationsubject'] = "Cancellation of {Title}";
$string['ruletemplatetrainerpoll'] = "Template - Teacher poll n days after end";
$string['ruletemplatetrainerpollbody'] = "Please participate in the Poll. Poll link: {pollurlteachers}";
$string['ruletemplatetrainerpollsubject'] = "Poll";
$string['ruletemplatetrainerreminder'] = "Template - Teacher reminder n days before start";
$string['ruletemplatetrainerreminderbody'] = "Your course starts in a few days:<br>{bookingdetails}<br>You have {numberparticipants} participants and {numberwaitinglist} people on the waiting list.<br>To get an overview of all bookings, click on the following link<br>{bookinglink}<br>Hier geht's zum Kurs: {courselink}";
$string['ruletemplatetrainerremindersubject'] = "Your booking starts in a few days";
$string['ruletemplateusercancellation'] = "Template - Booking option cancellation - Mail to users";
$string['ruletemplateusercancellationbody'] = "Good day {firstname} {lastname},<br> unfortunately, the following event had to be canceled:<br> Event: {Title}<br> Best regards";
$string['ruletemplateusercancellationsubject'] = "Cancellation of {Title}";
$string['ruletemplateuserpoll'] = "Template - User poll n days after end";
$string['ruletemplateuserpollbody'] = "<p>Please participate in the Poll. Poll link: {pollurl}</p>";
$string['ruletemplateuserpollsubject'] = "Poll";
$string['ruletemplateuserstorno'] = "Template - Individual user cancellation";
$string['ruletemplateuserstornobody'] = "<p>Hello {participant},<br>You have successfully unsubscribed from {title}.</p>";
$string['ruletemplateuserstornosubject'] = "Storno";
$string['ruleuserprofilefieldchanged'] = 'Custom user profile field changed';
$string['ruleuserprofilefieldchanged_help'] = 'The rule reacts when this custom user profile field of a user changes to a value which matches the operator and the value entered below (e.g. "is greater than 3": the rule reacts when the field changes from 2 to 5, but not from 4 to 5). Numbers are compared as numbers, everything else as text. It is executed once for every booking option in which this user is already booked or on the waiting list. Changes of other fields, or to other values, are ignored. Only changes made after this rule was saved are recognized: when the rule is saved, the current value of the field is remembered for all users.';
$string['ruleuserprofilefieldchangedoperatorgreater'] = 'is greater than (text or number)';
$string['ruleuserprofilefieldchangedoperatorless'] = 'is less than (text or number)';
$string['ruleuserprofilefieldchangedprice'] = 'Price of the booking option for the user';
$string['ruleuserprofilefieldchangedprice_help'] = 'Restrict the rule to booking options with a certain price. The price is the one the user has to pay with the new value of the profile field (e.g. the new price category). Booking options without a price for the user only match "No restriction".';
$string['ruleuserprofilefieldchangedpriceamount'] = 'Amount';
$string['ruleuserprofilefieldchangedpriceany'] = 'No restriction';
$string['ruleuserprofilefieldchangedpriceequals'] = 'is equal to';
$string['ruleuserprofilefieldchangedpricegreater'] = 'is greater than';
$string['ruleuserprofilefieldchangedpriceless'] = 'is less than';
$string['ruleuserprofilefieldchangedstatus'] = 'Booking status of the user';
$string['ruleuserprofilefieldchangedstatusbooked'] = 'Booked';
$string['ruleuserprofilefieldchangedstatusboth'] = 'Booked or on the waiting list';
$string['ruleuserprofilefieldchangedstatuswaitinglist'] = 'On the waiting list';
$string['ruleuserprofilefieldchangedvalue'] = 'Field changes to this value';
$string['rulevalue'] = 'Value';
$string['sameday'] = 'same day';
$string['saturday'] = 'Saturday';
$string['save'] = 'Save';
$string['saveinstanceastemplate'] = 'Add booking instance to template';
$string['savenewtagtemplate'] = 'Save';
$string['savingoptiondatewentwrong'] = 'Something went wrong while saving the dates of this booking option.';
$string['sccartdescription'] = "Description in the Shopping Cart";
$string['sccartdescription_desc'] = "Description displayed in the Shopping Cart. Fields of the booking option can be inserted using placeholders, e.g., {location}";
$string['scgfbookgroupscohorts'] = 'Book cohort(s) or group(s)';
$string['scgfcohortheader'] = 'Cohort subscription';
$string['scgfgroupheader'] = 'Group subscription';
$string['scgfselectcohorts'] = 'Select cohort(s)';
$string['scgfselectgroups'] = 'Select group(s)';
$string['scgfsyncheader'] = 'Automatic sync';
$string['sch_allowinstallment'] = 'Allow installments';
$string['sch_allowrebooking'] = 'Allow rebooking';
$string['scheduledmails'] = 'Scheduled mails';
$string['scheduledmailscleanupinvalidbody'] = 'This checks all currently listed scheduled mails and deletes all entries with status "No".';
$string['scheduledmailscleanupinvalidsubmit'] = 'Delete invalid entries';
$string['scheduledmailscleanupinvalidtitle'] = 'Delete invalid scheduled mails';
$string['screstoreitemfromreserved'] = 'Automatically put reserved items in the shopping cart';
$string['screstoreitemfromreserved_desc'] = 'This setting will put back items in your shopping cart when the cache was deleted';
$string['search'] = 'Search...';
$string['search:activity'] = 'Booking instances';
$string['search:bookingoption'] = 'Booking options';
$string['search:subbooking'] = 'Subbookings';
$string['searchdate'] = 'Date';
$string['searchname'] = 'First name';
$string['searchoptionsfound'] = '{$a} option(s) found.';
$string['searchoptionsfoundpastonly'] = 'No upcoming booking option; {$a} option(s) found that are already over.';
$string['searchoptionsnotfound'] = 'No matching booking options found.';
$string['searchprioritycolumns'] = 'Priority of the search results';
$string['searchprioritycolumns:add'] = 'Add column';
$string['searchprioritycolumns:choose'] = 'Choose column...';
$string['searchprioritycolumns:empty'] = 'No priority: the search results keep the sorting of the table.';
$string['searchprioritycolumns:invalid'] = 'Unknown columns: {$a}. Use fields of booking options (e.g. titleprefix, text, location) or shortnames of booking custom fields, separated by commas.';
$string['searchprioritycolumns_help'] = 'Decides the order of the results while a user searches in the booking options table. The results are shown in groups: first the booking options where the first column equals the search text, then those where the first column contains every word of the search text, then the same for the second column and so on, and at the end all other results. Inside a group, the sorting of the table applies.<br><br>The order of the columns is their priority. The priority only changes the order of the results, it does not search the columns: a column should also be part of the full text search.<br><br>The shortcode argument "priority" replaces this setting.';
$string['searchsurname'] = 'Last name';
$string['searchtag'] = 'Search tags';
$string['searchwaitinglist'] = 'On waiting list';
$string['select'] = 'Selection';
$string['selectallusers'] = 'Select all users';
$string['selectanoption'] = 'Please, select a booking option';
$string['selectatleastoneuser'] = 'Please, select at least 1 user!';
$string['selectboactiontype'] = 'Select action after booking';
$string['selectbookingmanager'] = 'Select booking manager';
$string['selectcategory'] = 'Select parent category';
$string['selectcustomfield'] = 'Custom field';
$string['selectdeputy'] = "Select deputy";
$string['selectdeputyofsupervisor'] = "Select deputy of supervisor";
$string['selectdeputyruledesc'] = "In the upper selection, choose the profile field in which the Moodle ID(s) of the supervisor(s) is/are noted, and in the second selection, choose the profile field of their deputy(deputies) to whom the message is to be sent.";
$string['selected'] = 'Selected';
$string['selectelective'] = 'Select elective for {$a} credits';
$string['selectfield'] = 'Drop-down list';
$string['selectfieldofbookingoption'] = 'Select field of booking option';
$string['selectoptionid'] = 'Please, select option!';
$string['selectoptioninotherbooking'] = "Option";
$string['selectoptionsfirst'] = "Please select booking options first.";
$string['selectpresencestatus'] = "Choose presence status";
$string['selectresponsiblecontactinbo'] = "Select contact(s) of a booking option";
$string['selectstudentinbo'] = "Select users of a booking option";
$string['selectteacherinbo'] = "Select teachers of a booking option";
$string['selectteacherswithprofilefieldonly'] = 'Restrict trainer selection';
$string['selectteacherswithprofilefieldonlydesc'] = 'Only users with a specific value in a defined user profile field can be selected as trainers.<br>
<span class="text-danger">Note: <b>Save and reload the page</b> to select the profile field and specify the value.</span>';
$string['selectteacherswithprofilefieldonlyfield'] = '⤷ Select user profile field for trainers';
$string['selectteacherswithprofilefieldonlyvalue'] = '⤷ Value';
$string['selectteacherswithprofilefieldonlyvaluedesc'] = 'Either enter a specific value or a comma-separated list of possible values';
$string['selectuser'] = "Select user";
$string['selectuserfromevent'] = "Select user from event";
$string['selectusers'] = "Select specific user(s)";
$string['selectusersfromuserfieldofeventuser'] = "Select user(s) from profilefield of user from event";
$string['selectusershoppingcart'] = "Choose user who has to pay installments";
$string['selectusersremoveafterbooking'] = 'Allow removing users from "Only specific user(s) are allowed to book" once they have booked';
$string['selectusersremoveafterbooking_desc'] = 'If activated, the condition "Only specific user(s) are allowed to book" of a booking option offers the setting "Remove users from the list once they have booked". Only options that use this setting are affected. If you deactivate it later, options that use it keep their setting.';
$string['selflearncoursesall'] = "Display all";
$string['selflearncoursesnotdisplayed'] = "Don't display any";
$string['selflearncoursessortingdateinfuture'] = "Sortingdate in the future";
$string['selflearningcourse'] = 'Self-learning course';
$string['selflearningcourse_help'] = 'Booking options of type "{$a}" have a fixed duration but no fixed dates. The course will start once it is booked.';
$string['selflearningcourseactive'] = 'Activate booking options with fixed duration';
$string['selflearningcoursealert'] = 'If a Moodle course is connected, then for booking options of type "{$a}" users will always be enrolled <b>immediately after booking</b>. They will stay enrolled in the Moodle course for the provided duration.<br><br><b>Please note:</b> You cannot provide any dates but you can provide a sorting date (in the "Dates" section).';
$string['selflearningcoursecoursestarttime'] = 'Sorting date';
$string['selflearningcoursecoursestarttime_help'] = 'This date will be used for sorting because booking options of type "{$a}" do not have a fixed start date.';
$string['selflearningcoursecoursestarttimealert'] = 'As you have activated the "{$a}" checkbox under the "Moodle course" settings you cannot add dates here but only provide a sorting date.';
$string['selflearningcoursedisplayinshortcode'] = 'Which self-learning courses should be displayed in shortcodes with time limits';
$string['selflearningcoursedisplayinshortcodedesc'] = 'Some of the plugin-specific shortcodes include the option to filter for booking options that lie in the future. Should in this case all, none or only self-learning courses with a sortingdate in the future be displayed?';
$string['selflearningcoursedurationinfo'] = 'This course will be accessible for {$a}.';
$string['selflearningcoursehideduration'] = 'Hide duration for self-learning courses';
$string['selflearningcourselabel'] = 'Name for booking options with fixed duration';
$string['selflearningcourselabeldesc'] = 'Booking options with a fixed duration but without dates are usually called "self-learning course". If you want to use another name for this type of booking options you can enter it here.';
$string['selflearningcourseplaceholder'] = 'You can access your course/the offer right away.';
$string['selflearningcourseplaceholderduration'] = 'It will be available to you for {$a}.';
$string['selflearningcourseplaceholderdurationexpired'] = 'You don\'t have access to this course anymore.';
$string['selflearningcoursesettingsheader'] = 'Booking options with fixed duration &nbsp;<span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['selflearningcoursesettingsheaderdesc'] = 'This feature allows you to create booking options with a fixed duration but without dates. The booked users will be enrolled into the connected Moodle course for the specified duration.';
$string['selflearningcoursetimeremaininginfo'] = 'There are {$a} left to complete this course.';
$string['selflearningcoursetimeremaininginfoexpired'] = 'You don\'t have access to this course anymore.';
$string['semester'] = 'Semester';
$string['semesterend'] = 'Last day of semester';
$string['semesterend_help'] = 'The day the semester ends';
$string['semesterid'] = 'SemesterID';
$string['semesteridentifier'] = 'Identifier';
$string['semesteridentifier_help'] = 'Short text to identify the semester, e.g. "ws22".';
$string['semestername'] = 'Name';
$string['semestername_help'] = 'Enter the full name of the semester, e.g. "Semester of Winter 2021/22"';
$string['semesters'] = 'Semesters';
$string['semesterssaved'] = 'Semesters have been saved';
$string['semesterssubtitle'] = 'Here you can add, change or delete <strong>semesters and holidays</strong>.
    After saving, the entries will be ordered by their <strong>start date in descending order</strong>.';
$string['semesterstart'] = 'First day of semester';
$string['semesterstart_help'] = 'The day the semester starts.';
$string['send'] = 'Send';
$string['sendcopyofmail'] = 'Send an email copy';
$string['sendcopyofmailmessageprefix'] = 'Message prefix for the copy';
$string['sendcopyofmailsubjectprefix'] = 'Subject prefix for the copy';
$string['sendcustommsg'] = 'Send custom email';
$string['sendical'] = 'Attach ical file (.ics)';
$string['sendicalcreateorcancel'] = 'Should the ical create or cancel calendar events?';
$string['sendmail'] = 'Send email';
$string['sendmailheading'] = 'Send mail to all teachers of selected bookingoption(s)';
$string['sendmailinterval'] = 'Send a message to multiple users with a time delay';
$string['sendmailtoallbookedusers'] = 'Send e-mail to all booked users';
$string['sendmailtobooker'] = 'Book other users page: Send mail to user who books instead to users who are booked';
$string['sendmailtobooker_help'] = 'Activate this option in order to send booking confirmation mails to the user who books other users instead to users, who have been added to a booking option. This is only relevant for bookings made on the page "book other users".';
$string['sendmailtoteachers'] = 'Send mail to teacher(s)';
$string['sendmessage'] = 'Send message';
$string['sendmessagesforinvisibleoptions'] = 'Send messages for invisible options';
$string['sendmessagesforinvisibleoptions_desc'] = 'Enable this setting to send messages even when booking options are invisible (caution: this could result in users receiving unwanted emails).';
$string['sendmessagetoresponsiblecontacts'] = 'Send message to responsible contact(s)';
$string['sendmessagetoteachers'] = 'Send message to teacher(s)';
$string['sendpollurltoteachers'] = 'Send poll url';
$string['sendreminderemail'] = "Send reminder e-mail";
$string['sendreminderemailsuccess'] = 'Notification e-mail has been sent!';
$string['sendticket'] = 'Send ticket';
$string['sendticket_desc'] = 'Sends the entry ticket of the booking option to the selected users, with the ticket PDF attached.';
$string['separatorbookingoptionsfromconditionlist'] = ' – ';
$string['session'] = 'Date';
$string['sessionnotifications'] = 'E-mail notifications for each session';
$string['sessionremindermailmessage'] = '<p>Keep in mind: You are booked for the following session:</p>
<p>{$a->optiontimes}</p>
<p>##########################################</p>
<p>{$a->sessiondescription}</p>
<p>##########################################</p>
<p>Booking status: {$a->status}</p>
<p>Participant: {$a->participant}</p>
';
$string['sessionremindermailsubject'] = 'Reminder: You have an upcoming session';
$string['sessionremindershint'] = 'You can set up reminders for dates with <a href="{$a}" target="_blank">Booking Rules</a>';
$string['sessionremindersruleexists'] = 'There is at least one Booking Rule applied for this date.';
$string['sessions'] = 'Session(s)';
$string['sharedplacenoselect'] = 'Shared with <a href="{$a->url}">{$a->text}</a>';
$string['sharedplaces'] = 'Shared places';
$string['sharedplaces_help'] = 'Booked places of another booking option are added. If both options have 10 available places and only one is booked, only 9 places remain in both.';
$string['sharedplacespriority'] = 'Has priority';
$string['sharedplacespriority_help'] = 'If two linked booking options have free places at the same time, this one should be booked first.';
$string['sharedplacespriorityerror'] = 'The following booking option already has priority, so this one cannot have priority: <br> {$a}';
$string['shoppingcart'] = 'Set payment options with shopping cart plugin';
$string['shoppingcartplaceholder'] = 'Shoppingcart';
$string['shortcode:cmidnotexisting'] = 'The course module id {$a} does not exist for the booking activity.';
$string['shortcode:courseidnotexisting'] = 'The moodle course id {$a} does not exist.';
$string['shortcode:error'] = "This shortcode creates errors. Verify all the parameters";
$string['shortcode:slotbookingtypemismatch'] = 'These booking options use different slot types (e.g. fixed vs. user-defined) and cannot be shown together in one calendar. Please only combine booking options that share the same slot type.';
$string['shortcode:userid'] = 'Shows the ID of the current user.';
$string['shortcodenotsupportedonyourdb'] = "This shortcode is not supported on your DB. It only works on postgres & mariadb";
$string['shortcodesettings'] = "Shortcodes Settings";
$string['shortcodesettings_desc'] = "Booking supports a couple of shortcodes which will allow you to show booking options at different places on your site.";
$string['shortcodesispasswordprotected'] = "Shortcodes are protected by passwords";
$string['shortcodesoff'] = 'Disable booking shortcodes';
$string['shortcodesoff_desc'] = 'Activate this setting, if you want to disable booking shortcodes (e.g. [courselist]) for the whole site.';
$string['shortcodesoffwarning'] = 'Shortcode [{$a}] can not be used, because shortcodes are turned off.';
$string['shortcodespassword'] = "Password";
$string['shortcodespassword_desc'] = "If you enter a value here, shortcodes can only be used with the parameter 'password', otherwise a warning will be displayed.
Example: [courselist cmid=1 <b>password=top_secret123</b>] or [courselist cmid=2 <b>password=\"password with spaces\"</b>].";
$string['shorttext'] = "Shorttext";
$string['showallbookingoptions'] = 'All booking options';
$string['showallteachers'] = '&gt;&gt; Show all teachers';
$string['showboactions'] = "Activate actions after booking";
$string['showbookingdetailstoall'] = 'Show booking details to all';
$string['showbookingdetailstoall_desc'] = 'Also guests and logged out users can see the booking details.';
$string['showcertificates'] = 'Show Certificates';
$string['showchecklistdownloadbutton'] = 'Show download checklist button';
$string['showchecklistdownloadbutton_desc'] = 'If enabled, users with the "Download checklist" permission will see a checkbox button to download a checklist in the booking option description.';
$string['showcoursenameandbutton'] = 'Show course name, short info and a button redirecting to the available booking options';
$string['showcoursesofteacher'] = 'Courses';
$string['showcustomfields'] = 'Custom booking option fields';
$string['showcustomfields_desc'] = 'Select the custom booking option fields to be shown on the sign-in sheet';
$string['showdates'] = 'Show dates';
$string['showdescription'] = 'Show description';
$string['showdescriptionnormally'] = 'Show description normally';
$string['showdetaildotsnextbookedalert'] = 'Show link to details for booked options';
$string['showdetaildotsnextbookedalert_desc'] = 'If this option is activated, a small button with three dots is displayed next to the information that a booking option has been booked.
This button linkes to the detailview of that option.';
$string['showinapi'] = 'Show in API?';
$string['showlistoncoursepage'] = 'Show extra information on course page';
$string['showlistoncoursepage_help'] = 'If you activate this setting, the course name, a short info and a button
                                            redirecting to the available booking options will be shown.';
$string['showmessages'] = 'Show messages';
$string['showmybookingsonly'] = 'My booked options';
$string['showmyfavoritesonly'] = 'My favorites';
$string['showmyfieldofstudyonly'] = "My field of study";
$string['shownotificationlistplaces'] = 'Show number of places on the notification list';
$string['shownotificationlistplaces_desc'] = 'If activated, the number of places on the notification list is shown with a bell icon in the column with the available places (e.g. "20 / 20 (bell icon 4)"). It can be overruled for a single shortcode with the argument <b>shownotificationlist=1</b> or <b>shownotificationlist=0</b>. The number is only shown to users with the capability <b>mod/booking:viewnotificationlistplaces</b>.';
$string['showoptiondatesextrainfo'] = 'Show additional information for dates';
$string['showoptiondatesextrainfo_desc'] = 'Show comments and extra infos of sessions (dates) in the list of booking options
(on the booking option detail page the extra infos will always be shown regardless of this setting).
<i>Note: Links to online rooms (Teams, Zoom...) will only be shown on the details page.</i>';
$string['showpriceifnotloggedin'] = 'Display price(s) for users not logged in';
$string['showprogressbars'] = 'Show progress bars of time passed';
$string['showrecentupdates'] = 'Show recent updates';
$string['showsimilaroptions'] = 'Show similar options';
$string['showsubbookings'] = 'Activate subbookings';
$string['showteachersmailinglist'] = 'Show a list of e-mails for all teachers...';
$string['showviews'] = 'Views to show in the booking options overview';
$string['signature'] = 'Signature';
$string['signinadddatemanually'] = 'Add date manually';
$string['signinaddemptyrows'] = 'Add empty rows';
$string['signincustfields'] = 'Custom profile fields';
$string['signincustfields_desc'] = 'Select the custom profiles fields to be shown on the sign-in sheet';
$string['signinextracols'] = 'Additional column';
$string['signinextracols_desc'] = 'You can print up to 3 additional columns on the sign-in sheet. Fill in the column title or leave it blank for no additional column';
$string['signinextracolsheading'] = 'Additional columns on the sign-in sheet';
$string['signinextrasessioncols'] = 'Add extra columns for dates';
$string['signinformat'] = 'Save as';
$string['signinformatbutton'] = 'Create from HTML template';
$string['signinhidedate'] = 'Hide dates';
$string['signinlogo'] = 'Logo to display on the sign-in sheet';
$string['signinlogofooter'] = 'Logo in footer to display on the sign-in sheet';
$string['signinlogoheader'] = 'Logo in header to display on the sign-in sheet';
$string['signinonesession'] = 'Display date(s) in the header';
$string['signinsheet_htmltemplate'] = 'HTML template';
$string['signinsheet_legacy'] = 'Classic sign-in sheet';
$string['signinsheetaddress'] = 'Address: ';
$string['signinsheetcolumndate'] = '{$a->month} {$a->dayordinal}';
$string['signinsheetcolumndatetime'] = '{$a->monthabbr} {$a->dayordinal}, {$a->time}';
$string['signinsheetconfigure'] = 'Configure sign-in sheet';
$string['signinsheetconfigureinfo'] = 'Once you have configured and downloaded the sign-in sheet, you can simply use the "{$a->downloadbutton}" button (it keeps the settings of your last download).<br><br>As long as no settings have been saved for a booking option yet, the settings of the booking instance apply (section "{$a->instancesection}") or – if the instance uses the plugin configuration – the global presets (section "{$a->presetssection}").<br><br>Active sign-in sheet mode: <b>{$a->mode}</b>';
$string['signinsheetconfigureinfoadmin'] = '(As an admin you can change the mode in the <a href="{$a}" target="_blank">plugin settings</a>.)';
$string['signinsheetdate'] = 'Date(s): ';
$string['signinsheetdatetofillin'] = 'Date: ';
$string['signinsheetdefaults'] = 'Sign-in sheet download presets';
$string['signinsheetdefaults_desc'] = 'These settings are used for the sign-in sheet download unless they are overridden in a booking instance or have been saved for a booking option.';
$string['signinsheetdownload'] = 'Download sign-in sheet';
$string['signinsheetfields'] = 'Sign-in sheet fields (PDF)';
$string['signinsheethtml'] = 'HTML template for generating signature sheets';
$string['signinsheethtmlallplaceholders'] = 'Placeholders of the booking rules supported in the sign-in sheet template (written as [[...]])';
$string['signinsheethtmldescription'] = 'You can use the following placeholders (not case sensitive: [[FULLNAME]] works like [[fullname]]):<br>
<br>
<b>Inside [[users]] ... [[/users]]:</b><br>
[[fullname]], [[firstname]], [[lastname]], [[email]], [[signature]], [[institution]], [[description]], [[city]], [[country]], [[idnumber]], [[phone1]], [[department]], [[address]], [[places]], [[userpic]] and custom user profile fields via their shortname, e.g. [[myshortname]]<br>
<br>
<b>Outside of [[users]]:</b><br>
[[location]], [[dayofweektime]], [[teachers]], [[dates]], [[logourl]], [[footerlogourl]], [[tablename]]<br>
Additionally, the placeholders of the booking rules listed below can be used outside of [[users]] - written with double square brackets instead of curly braces, e.g. [[bookingoptionname]], [[startdate]], [[numberparticipants]] or custom booking option fields via their shortname ([[myshortname]]). Custom user profile fields and other placeholders referring to a user (e.g. [[firstname]]) are only available inside of [[users]].<br>
<br>
Use only basic HTML that is supported by TCPDF / PhpWord. To insert signatures into a table, use the CSS class <code>"signaturetable"</code>.';
$string['signinsheethtmlfooter'] = 'HTML template for the footer of the sign-in sheet';
$string['signinsheethtmlfooterdescription'] = 'Printed at the bottom of every page of the sign-in sheet generated from the HTML template. Leave empty for no footer. All placeholders available outside of [[users]] can be used, additionally [[page]] (number of the current page), [[pages]] (number of pages) and [[footerlogourl]] (the logo in the footer, see below). In Word documents the footer is added as plain text: tags and images are dropped, every line of the HTML becomes a line of the footer.';
$string['signinsheetlocation'] = 'Location: ';
$string['signinsheetmode'] = 'Sign-in sheet mode';
$string['signinsheetmode_desc'] = 'Select the mode for downloading the sign-in sheet: HTML template or Legacy mode.';
$string['signinsheettoporientation'] = 'Sign-in Sheet Top-Button Orientation';
$string['signinsheettoporientationdesc'] = 'Orientation Top PDF download button';
$string['signinsheettoporientationdesc_help'] = 'Sets the default orientation for the sign-in sheet top download button. Choose between Portrait and Landscape.';
$string['signinsheetusepluginconfig'] = 'Use sign-in sheet settings from the <a href="{$a}" target="_blank">plugin configuration</a>';
$string['simplecertificateoption'] = 'Simple certificate option';
$string['skipableconditions'] = 'Turn off specific availability conditions';
$string['skipableconditions_desc'] = 'Select which availability conditions should be skipped during the booking process.';
$string['skipbookingrulesmode'] = 'Apply booking rules';
$string['skipbookingrulesoptin'] = 'Opt in: Only apply the following rules';
$string['skipbookingrulesoptout'] = 'Opt out: Don\'t apply the following rules';
$string['skipbookingrulesrules'] = 'Choose booking rules';
$string['skipsetbackoptionstable'] = 'Disable "setbackoptionstable" cache purge (only for very high performance environments)';
$string['skipsetbackoptionstable_desc'] = 'If enabled, the campaign cache purge task will NOT trigger the "setbackoptionstable" event. This may improve performance but can lead to stale caches; only enable on very high performance sites with an alternative cache invalidation strategy.';
$string['slot_add_examiners_to_slots'] = 'Add examiners to slots';
$string['slot_allow_self_rebooking'] = 'Allow rebooking';
$string['slot_allow_self_rebooking_help'] = 'If enabled, participants can change their own booked slots:

* Move a slot to another free time (button "Move or cancel slot").
* Cancel a single slot (the bin button next to each booked slot). This also needs "Allow users to cancel their booking themselves" in the booking instance.

Without this setting, participants can only cancel their whole booking.

Only slots before the "Move/cancel deadline" can be changed. If a participant moves to a more expensive slot, the difference goes to the shopping cart. For a cheaper slot, the difference is refunded as credit.';
$string['slot_allow_self_rebooking_hint'] = 'Participants can cancel their whole booking, but they cannot cancel single slots or move slots. Tick "Allow rebooking" for that.';
$string['slot_booked_event_description'] = 'User with id {$a->adminid} created slot booking answer {$a->baid} (option {$a->optionid}) for user {$a->userid} with {$a->slotcount} slot(s).';
$string['slot_booked_event_name'] = 'Booking slot booked';
$string['slot_booked_examiners'] = 'Examiners';
$string['slot_booking_duration'] = 'Duration';
$string['slot_booking_notice_0'] = 'No minimum notice';
$string['slot_booking_notice_120'] = 'At least 2 hours before slot start';
$string['slot_booking_notice_1440'] = 'At least 24 hours before slot start';
$string['slot_booking_notice_2880'] = 'At least 48 hours before slot start';
$string['slot_booking_notice_30'] = 'At least 30 minutes before slot start';
$string['slot_booking_notice_60'] = 'At least 1 hour before slot start';
$string['slot_booking_notice_720'] = 'At least 12 hours before slot start';
$string['slot_booking_notice_minutes'] = 'Minimum notice for booking (relative to slot start)';
$string['slot_booking_notice_minutes_desc'] = 'Site-wide default in minutes: how long before its start a slot must be booked at the latest. Slots that start sooner are not offered and cannot be booked. 0 = no minimum notice. Booking instances and options can override this.';
$string['slot_booking_notice_minutes_help'] = 'How long before its start a slot must be booked at the latest. Slots that start sooner are not offered and cannot be booked. Each slot is evaluated individually. This also applies to the new slot when a booking is moved. It does not apply when someone books for another user, e.g. at the cashier. "Use default" inherits the booking instance or site default.';
$string['slot_booking_start'] = 'Start';
$string['slot_booking_view_calendar'] = 'Calendar view';
$string['slot_booking_view_list'] = 'List view';
$string['slot_booking_view_mode'] = 'Slot booking interface';
$string['slot_bookings_display_mode'] = 'Slot booking count display in option list';
$string['slot_bookings_display_mode_availableforuser'] = 'Show the number of still available slots';
$string['slot_bookings_display_mode_bookedvscapacity'] = 'Show booked / available places (legacy)';
$string['slot_bookings_display_mode_desc'] = 'Choose how slot booking counts are shown in the booking options table.';
$string['slot_buffer_combination_mode'] = 'Adjacent buffer handling';
$string['slot_buffer_combination_mode_help'] = 'When one slot\'s cooldown meets the next slot\'s warmup: "Buffers may overlap" requires only the longer of the two; "Buffers are summed" requires the full length of both, one after the other.';
$string['slot_buffer_combination_mode_overlap'] = 'Buffers may overlap';
$string['slot_buffer_combination_mode_summed'] = 'Buffers are summed';
$string['slot_buffer_cooldown_minutes'] = 'Cool-down after slot (minutes)';
$string['slot_buffer_cooldown_minutes_help'] = 'Blocks this many minutes after a slot\'s end, e.g. for cleaning or follow-up. 0 disables the cool-down.';
$string['slot_buffer_warmup_minutes'] = 'Warm-up before slot (minutes)';
$string['slot_buffer_warmup_minutes_help'] = 'Blocks this many minutes before a slot\'s start, e.g. for preparation. 0 disables the warm-up.';
$string['slot_calendar_day'] = 'Day';
$string['slot_calendar_day_bookable'] = 'Bookable';
$string['slot_calendar_event_title'] = 'Occupancy: {$a}';
$string['slot_calendar_month'] = 'Month';
$string['slot_calendar_no_booked_slots'] = 'No booked slots on this day.';
$string['slot_calendar_occupancy'] = 'Occupancy';
$string['slot_calendar_ownbooking'] = 'Your booking';
$string['slot_calendar_price_legend'] = 'Price legend:';
$string['slot_calendar_select_slot'] = 'Select a slot to view booked students.';
$string['slot_calendar_selected_count'] = '{$a->selected}/{$a->max} selected';
$string['slot_calendar_slot_count'] = '{$a} slots';
$string['slot_calendar_slots_header'] = 'Slots';
$string['slot_calendar_students'] = 'Booked students';
$string['slot_calendar_teachers'] = 'Booked examiners';
$string['slot_calendar_title'] = 'Slot calendar';
$string['slot_calendar_week'] = 'Week';
$string['slot_calendar_week_of'] = 'Week of {$a}';
$string['slot_cancel_heading'] = 'Cancel individual slots';
$string['slot_cancel_select'] = 'Select the booked slots you want to cancel. Slots past their deadline cannot be cancelled.';
$string['slot_cancel_submit'] = 'Cancel selected slots';
$string['slot_cancelled_event_description'] = 'User with id {$a->adminid} cancelled slot booking answer {$a->baid} (option {$a->optionid}) for user {$a->userid} with {$a->slotcount} slot(s).';
$string['slot_cancelled_event_name'] = 'Booking slot cancelled';
$string['slot_cart_numslots'] = 'Number of slots: {$a}';
$string['slot_change_deadline_0'] = 'Until slot start';
$string['slot_change_deadline_120'] = 'Until 2 hours before slot start';
$string['slot_change_deadline_1440'] = 'Until 24 hours before slot start';
$string['slot_change_deadline_30'] = 'Until 30 minutes before slot start';
$string['slot_change_deadline_60'] = 'Until 1 hour before slot start';
$string['slot_change_deadline_720'] = 'Until 12 hours before slot start';
$string['slot_change_deadline_inherit'] = 'Use default';
$string['slot_change_deadline_m30'] = 'Until 30 minutes after slot start';
$string['slot_change_deadline_m60'] = 'Until 1 hour after slot start';
$string['slot_change_deadline_minutes'] = 'Move/cancel deadline (relative to slot start)';
$string['slot_change_deadline_minutes_desc'] = 'Site-wide default in minutes for the slot move/cancel deadline, relative to each slot start (positive = before start, 0 = until start, negative = after start). Booking instances and options can override this.';
$string['slot_change_deadline_minutes_help'] = 'Until when participants may move or cancel a booked slot, relative to that slot\'s start. Each slot is evaluated individually. "Use default" inherits the booking instance or site default.

If all booked slots of a participant are past this deadline, the participant sees no "Move or cancel slot" button and no bin buttons.';
$string['slot_closing_time'] = 'Closing time (HH:MM)';
$string['slot_compactcalendar_allday'] = 'All day';
$string['slot_compactcalendar_day'] = 'Day';
$string['slot_compactcalendar_more'] = 'more';
$string['slot_compactcalendar_showmonth'] = 'Show the month';
$string['slot_compactcalendar_showweek'] = 'Show the week';
$string['slot_custom_duration'] = 'Duration';
$string['slot_custom_duration_step_minutes'] = 'Slot duration step (minutes)';
$string['slot_custom_duration_step_minutes_help'] = 'Granularity of the selectable slot length between the minimal and maximal slot length. For example, with a minimum of 15 minutes, a maximum of 30 minutes, and a step of 5 minutes, users can choose a duration of 15, 20, 25 or 30 minutes.';
$string['slot_custom_max_days'] = 'Max days for one slot';
$string['slot_custom_max_duration'] = 'Maximal slot length';
$string['slot_custom_min_duration'] = 'Minimal slot length';
$string['slot_custom_start'] = 'Start';
$string['slot_custom_start_interval_minutes'] = 'Slot start interval (minutes)';
$string['slot_day_fri'] = 'Friday';
$string['slot_day_mon'] = 'Monday';
$string['slot_day_sat'] = 'Saturday';
$string['slot_day_slotcount'] = '{$a} slots';
$string['slot_day_sun'] = 'Sunday';
$string['slot_day_thu'] = 'Thursday';
$string['slot_day_tue'] = 'Tuesday';
$string['slot_day_wed'] = 'Wednesday';
$string['slot_duration_minutes'] = 'Slot duration (minutes)';
$string['slot_enable'] = 'Enable slot booking';
$string['slot_error_book_again_not_allowed'] = 'You already have a booking for this option and booking again is not currently allowed.';
$string['slot_error_booking_notice'] = 'This slot starts too soon. Slots must be booked at least {$a} before they start.';
$string['slot_error_buffer_conflict'] = 'This slot is unavailable because it falls within the preparation or follow-up time of another booking.';
$string['slot_error_duration_positive'] = 'The duration must be at least 1.';
$string['slot_error_editownonly'] = 'You can only edit your own unavailability blocks.';
$string['slot_error_entity_occupied'] = 'This slot is unavailable because the location is already booked at this time.';
$string['slot_error_max_slots_reached'] = 'You have already reached the maximum number of slots you can book for this option.';
$string['slot_error_nonnegative'] = 'Value must be 0 or greater.';
$string['slot_error_positive'] = 'Value must be greater than 0.';
$string['slot_error_selected_unavailable'] = 'The selected slot is no longer available. Please choose another one.';
$string['slot_error_selection_overlap'] = 'The selected slots overlap each other. Please choose non-overlapping slots.';
$string['slot_error_selection_required'] = 'Please select a valid slot.';
$string['slot_error_selection_toomany'] = 'Please select no more than {$a} slot(s).';
$string['slot_error_teacher_required'] = 'Please select an examiner.';
$string['slot_error_timeformat'] = 'Please use HH:MM format (24:00 is allowed as end of day).';
$string['slot_error_validrange'] = 'Valid until must be after valid from.';
$string['slot_examiners_per_slot'] = 'Examiners per slot';
$string['slot_interval_minutes'] = 'Slot interval (minutes)';
$string['slot_justbooked_notification'] = 'Your slot has been booked successfully.';
$string['slot_legend_available'] = 'Available';
$string['slot_legend_blocked'] = 'Not bookable';
$string['slot_legend_mine'] = 'Your booking';
$string['slot_max_participants_per_slot'] = 'Max participants per slot';
$string['slot_max_slots_per_user'] = 'Max slots per user';
$string['slot_max_slots_per_user_help'] = 'The maximum number of slots a user may book in a SINGLE booking. Once "Allow to book again" permits them to start a new booking, this allowance starts again from zero: the slots from the earlier booking stay booked and keep their time ranges reserved, but no longer count towards this limit. With "Allow to book again" disabled, no second booking is possible at all, so this is effectively the total number of slots a user can hold.';
$string['slot_move_action'] = 'Move slot';
$string['slot_move_booked_label'] = 'Booked';
$string['slot_move_current_booking'] = 'Currently booked';
$string['slot_move_event_description_multi'] = 'User with id {$a->adminid} moved booking answer {$a->baid} (option {$a->optionid}) for user {$a->userid}. Moved slots from {$a->oldslots} to {$a->newslots}. Reason: {$a->reason}';
$string['slot_move_event_description_single'] = 'User with id {$a->adminid} moved booking answer {$a->baid} (option {$a->optionid}) for user {$a->userid}. Moved slot from {$a->oldslots} to {$a->newslots}. Reason: {$a->reason}';
$string['slot_move_event_name'] = 'Booking slot moved';
$string['slot_move_locked_label'] = 'Locked (deadline passed)';
$string['slot_move_notification_body'] = 'Hello {$a->participant},

your appointment in "{$a->option}" has been moved.

Previous time:
{$a->oldtime}

New time:
{$a->newtime}';
$string['slot_move_notification_reason'] = 'Reason: {$a}';
$string['slot_move_notification_subject'] = 'Your booking slot has been moved';
$string['slot_move_notification_teacher_body'] = 'The appointment of {$a->participant} in "{$a->option}" has been moved.

Previous time:
{$a->oldtime}

New time:
{$a->newtime}';
$string['slot_move_notification_teacher_subject'] = 'An appointment has been moved';
$string['slot_move_notpending'] = 'This slot move is no longer pending and cannot be completed.';
$string['slot_move_or_cancel_action'] = 'Move or cancel slot';
$string['slot_move_reason'] = 'Move reason';
$string['slot_move_select'] = 'Select new slot';
$string['slot_move_success'] = 'Slot successfully moved.';
$string['slot_no_open_slots'] = 'There are currently no open slots available.';
$string['slot_nosubscribe'] = 'Because slot booking is enabled for this option, users cannot be booked here.';
$string['slot_nosubscribe_cashier'] = 'Bookings can be made via the cashier.';
$string['slot_nosubscribe_unenrol'] = 'Users can be unenrolled from this option in the list on the responses page.';
$string['slot_opening_time'] = 'Opening time (HH:MM)';
$string['slot_overview_heading'] = 'Slot availability';
$string['slot_own_changed'] = 'This booking has been changed in the meantime. Please check the calendar again.';
$string['slot_own_confirmprice'] = 'I accept the resulting price change.';
$string['slot_own_date'] = 'Date';
$string['slot_own_delete'] = 'Delete booking';
$string['slot_own_delete_confirm_body'] = 'Do you really want to delete your booking {$a}? This cannot be undone.';
$string['slot_own_edit_current'] = 'Current booking: {$a}';
$string['slot_own_edit_hint'] = 'Click to edit or delete your booking';
$string['slot_own_edit_price_confirm'] = 'This change changes the price by {$a}. Please confirm the price change.';
$string['slot_own_edit_title'] = 'Edit booking';
$string['slot_own_error_title'] = 'Changing this booking is not possible';
$string['slot_price_base_info'] = 'For slot booking, the initial price in this section is the base price for all slots. Individual slots can then receive their own prices via the slot rules editor.';
$string['slot_price_from'] = 'from {$a}';
$string['slot_price_legend'] = 'Price legend';
$string['slot_price_legend_free'] = 'Free';
$string['slot_price_source_info'] = 'Slot pricing uses the regular option price configured in the price section.';
$string['slot_rebook'] = 'Rebook';
$string['slot_rebook_action'] = 'Rebook slot';
$string['slot_rebook_deadline_passed'] = 'The rebooking deadline has passed.';
$string['slot_rebook_not_allowed'] = 'You are not allowed to rebook this slot.';
$string['slot_rebook_notification_teacher_body'] = 'Participant {$a->participant} has moved an appointment in "{$a->option}".

Previous time:
{$a->oldtime}

New time:
{$a->newtime}';
$string['slot_rebook_notification_teacher_subject'] = 'A participant has rebooked an appointment';
$string['slot_rebook_notification_user_body'] = 'Hello {$a->participant},

you have moved your appointment in "{$a->option}".

Previous time:
{$a->oldtime}

New time:
{$a->newtime}';
$string['slot_rebook_notification_user_subject'] = 'Your appointment has been moved';
$string['slot_rebook_reason'] = 'Reason (optional)';
$string['slot_rebook_slot_started'] = 'A slot that has already started cannot be given up.';
$string['slot_rebook_success'] = 'Slot successfully rebooked.';
$string['slot_release_action'] = 'Cancel slot';
$string['slot_release_cart_refused'] = 'This booking cannot be cancelled: {$a}';
$string['slot_release_confirm_body'] = 'Do you really want to cancel the slot "{$a}"? This cannot be undone.';
$string['slot_release_confirm_title'] = 'Cancel slot';
$string['slot_release_error_title'] = 'Cancelling this slot is not possible';
$string['slot_release_policy_blocked'] = 'Cancelling slots is not possible for this booking option.';
$string['slot_report_numslots'] = 'Booked slots';
$string['slot_report_price'] = 'Slot price paid';
$string['slot_report_teachers'] = 'Assigned examiners';
$string['slot_rule_active_range'] = 'Active range';
$string['slot_rule_activefrom'] = 'Active from';
$string['slot_rule_activeuntil'] = 'Active until';
$string['slot_rule_delete_confirm'] = 'Do you really want to delete this slot rule?';
$string['slot_rule_deleted'] = 'Slot rule deleted.';
$string['slot_rule_editor_formheader'] = 'Create or edit slot rule';
$string['slot_rule_editor_label'] = 'Slot rules';
$string['slot_rule_editor_open'] = 'Open slot rule editor';
$string['slot_rule_editor_savefirst'] = 'Save this booking option first to manage slot rules.';
$string['slot_rule_editor_title'] = 'Slot rule editor';
$string['slot_rule_error_activerange'] = 'The active until date must be after active from date.';
$string['slot_rule_existing'] = 'Existing slot rules';
$string['slot_rule_none'] = 'No slot rules exist for this option yet.';
$string['slot_rule_price_delete_confirm'] = 'Do you really want to delete this slot rule price entry?';
$string['slot_rule_price_deleted'] = 'Slot rule price entry deleted.';
$string['slot_rule_price_summary'] = 'Price effect';
$string['slot_rule_pricecategoryidentifier'] = 'Price category identifier';
$string['slot_rule_pricecurrency'] = 'Currency (optional)';
$string['slot_rule_priceheader'] = 'Price rule details';
$string['slot_rule_pricemode'] = 'Price mode';
$string['slot_rule_pricemode_absolute'] = 'Absolute value';
$string['slot_rule_pricemode_delta'] = 'Delta';
$string['slot_rule_pricemode_factor'] = 'Factor';
$string['slot_rule_pricevalue'] = 'Price value';
$string['slot_rule_priority'] = 'Priority';
$string['slot_rule_saved'] = 'Slot rule saved.';
$string['slot_rule_tables_missing'] = 'Slot rule tables are not available yet. Please run the plugin upgrade first.';
$string['slot_rule_timerangeend'] = 'End time (HH:MM)';
$string['slot_rule_timerangestart'] = 'Start time (HH:MM)';
$string['slot_rule_timewindow'] = 'Time window';
$string['slot_rule_type'] = 'Rule type';
$string['slot_rule_type_closed'] = 'Closed slots';
$string['slot_rule_type_price'] = 'Price adjustment';
$string['slot_rule_useactiverange'] = 'Limit by active date range';
$string['slot_rule_weekdays'] = 'Weekdays';
$string['slot_select_required'] = 'Please select an available slot first.';
$string['slot_selection'] = 'Slot';
$string['slot_selection_count'] = '{$a->count} of {$a->max} selected';
$string['slot_selection_gotoday'] = 'Show this day in the calendar';
$string['slot_selection_remove'] = 'Remove this slot from the selection';
$string['slot_selection_selectedday'] = 'Slots selected on this day';
$string['slot_selection_summary_heading'] = 'Selected slots';
$string['slot_selection_total'] = 'Total';
$string['slot_session_dates_hint'] = 'If you choose "From option dates (sessions)", define the actual slot times in the Dates section below.';
$string['slot_settings_header'] = 'Slot Booking Settings';
$string['slot_student_teacher_assignments'] = 'Student examiner assignments';
$string['slot_student_teacher_assignments_desc'] = 'Assign one or more examiners from this option\'s examiner pool to each enrolled student.';
$string['slot_student_teacher_assignments_no_students'] = 'No enrolled students found in this course.';
$string['slot_student_teacher_assignments_no_teachers'] = 'No examiners are configured in this option\'s examiner pool.';
$string['slot_student_teacher_assignments_saved'] = 'Student examiner assignments were saved.';
$string['slot_student_teacher_assignments_teachers'] = 'Assigned examiners';
$string['slot_tab_book'] = 'Book another slot';
$string['slot_tab_move'] = 'Move your slot';
$string['slot_teacher_pool'] = 'Examiner pool';
$string['slot_teacher_unavailability'] = 'Examiner unavailability';
$string['slot_teacher_unavailability_for'] = 'Unavailability for {$a}';
$string['slot_teachers_required'] = 'Examiners required per slot';
$string['slot_type'] = 'Slot type';
$string['slot_type_change_confirm'] = 'I understand and confirm changing the option type.';
$string['slot_type_change_warning'] = 'This slot option already has booking answers. Changing the option type may invalidate existing slot bookings. Please confirm to continue.';
$string['slot_type_fixed'] = 'Fixed';
$string['slot_type_rolling'] = 'Rolling';
$string['slot_type_session'] = 'From option dates (sessions)';
$string['slot_type_userdefined'] = 'User-defined';
$string['slot_unavailability_blocks'] = 'Unavailability blocks';
$string['slot_unavailability_helptext'] = 'Pick slots to mark in the selected mode. In availability mode, picked slots remain available and all other slots in scope become unavailable.';
$string['slot_unavailability_mode'] = 'Marking mode';
$string['slot_unavailability_mode_availability'] = 'Mark available slots (green)';
$string['slot_unavailability_mode_unavailability'] = 'Mark unavailable slots (red)';
$string['slot_unavailability_no_slots'] = 'No slots found in the selected scope.';
$string['slot_unavailability_scope'] = 'Scope';
$string['slot_unavailability_scope_currentfallback'] = 'Current slot option';
$string['slot_unavailability_scope_instance'] = 'Booking instance (all slot options)';
$string['slot_unavailability_scope_option'] = 'Specific slot option';
$string['slot_unavailability_scope_system'] = 'System (all bookings using this teacher)';
$string['slot_unavailability_scope_targetoption'] = 'Slot option in scope';
$string['slot_unavailability_viewmode'] = 'Selection view';
$string['slot_update_bundle_costs_more'] = 'This change would cost more. A booking for several people can only be moved to slots that do not cost more.';
$string['slot_update_button'] = 'Update my booking';
$string['slot_update_confirm_added'] = 'Added';
$string['slot_update_confirm_cancel_all'] = 'This booking will then be cancelled completely.';
$string['slot_update_confirm_moved'] = 'Moved to';
$string['slot_update_confirm_net_charge'] = 'Additional payment due: {$a}';
$string['slot_update_confirm_net_refund'] = 'You will be refunded {$a} as credit.';
$string['slot_update_confirm_removed'] = 'Cancelled';
$string['slot_update_confirm_save'] = 'Confirm update';
$string['slot_update_confirm_title'] = 'Confirm booking update';
$string['slot_update_delta_label'] = 'Price change';
$string['slot_update_locked_kept'] = 'A locked slot (past its deadline) cannot be cancelled or moved.';
$string['slot_update_no_add'] = 'You cannot add slots here – use "Book another slot" for that. This tab only edits your current slots.';
$string['slot_update_success_cancelled'] = 'Your booking has been cancelled.';
$string['slot_update_success_moved'] = 'Your slot has been moved to {$a}.';
$string['slot_update_success_updated'] = 'Your booking has been updated.';
$string['slot_update_tab'] = 'Move/Cancel your slot(s)';
$string['slot_update_unavailable'] = 'A selected slot is no longer available.';
$string['slot_valid_duration'] = 'Duration';
$string['slot_valid_duration_unit'] = 'Unit';
$string['slot_valid_from'] = 'Valid from';
$string['slot_valid_mode'] = 'Availability period';
$string['slot_valid_mode_fixed'] = 'Until a fixed date';
$string['slot_valid_mode_help'] = 'Choose how far into the future slots can be booked.<br><b>Until a fixed date:</b> slots are offered up to the selected "Valid until" date.<br><b>Rolling duration:</b> slots are offered for a period counted from today, e.g. the next 3 months. The window moves with every day, so new slots become bookable at its end without having to extend the booking option.';
$string['slot_valid_mode_rolling'] = 'Rolling duration (counted from today)';
$string['slot_valid_unit_days'] = 'Days';
$string['slot_valid_unit_months'] = 'Months';
$string['slot_valid_unit_weeks'] = 'Weeks';
$string['slot_valid_until'] = 'Valid until';
$string['slot_week_overview'] = 'Week overview';
$string['slotbooking'] = 'Slot booking settings';
$string['slotbooking_invert_selection'] = 'Invert selection';
$string['slotbooking_no_custom_day_available'] = 'No slot is available for this booking option on this day.';
$string['slotbooking_prepage_description'] = 'Please choose one available slot before continuing with the booking.';
$string['slotbooking_sidebar_title'] = 'Booking options';
$string['slotbooking_switched_option'] = 'Your previous slot selection was cleared because you can only book slots from one option at a time.';
$string['slotbookingactive'] = 'Enable slot booking';
$string['slotbookingactive_desc'] = 'Enable the slot booking feature site-wide. When off, slot booking is unavailable everywhere (option type, booking flow, agent skill and slot pages), even with a PRO licence.';
$string['slotbookingdateswarning'] = 'Dates are not used for this slot type. Option dates are only allowed when slot type is "From option dates (sessions)".';
$string['slotmove_cartitem_description'] = 'Slot change from {$a->old} to {$a->new}';
$string['slotmove_cartitem_title'] = 'Rebooking: {$a}';
$string['slotmove_refunded'] = 'You have been refunded {$a} as credit.';
$string['slotmovenotification'] = 'Send a mail when a slot is moved';
$string['slotmovenotification_desc'] = 'When a slot is moved, the participant gets a mail from the booking manager, and so do the teachers of the booking option and the examiners of the slot. Turn this off if a booking rule on the event "Booking slot moved" sends this mail instead.';
$string['slotsbooked'] = 'Booked slots from a slot-booked event, otherwise the booked slots of the booking (e.g. in the booking confirmation).';
$string['slotscancelled'] = 'Cancelled slots from a slot-cancelled event.';
$string['slotsmovedfrom'] = 'Slots given up in a slot-moved event (moved from). Only the slots that changed.';
$string['slotsmovedto'] = 'Slots taken instead in a slot-moved event (moved to). Only the slots that changed.';
$string['sortableselect:add'] = 'Add';
$string['sortableselect:added'] = 'Added: {$a}';
$string['sortableselect:choose'] = 'Choose...';
$string['sortableselect:empty'] = 'Nothing selected';
$string['sortableselect:invalid'] = 'These values cannot be selected: {$a}';
$string['sortableselect:legacy'] = 'no longer available';
$string['sortableselect:move'] = 'Move: {$a}';
$string['sortableselect:moved'] = '{$a->label}: position {$a->position} of {$a->total}';
$string['sortableselect:movedown'] = 'Move down: {$a}';
$string['sortableselect:moveup'] = 'Move up: {$a}';
$string['sortableselect:remove'] = 'Remove: {$a}';
$string['sortableselect:removed'] = 'Removed: {$a}';
$string['sortbookingoptions'] = "Please sort your bookings in the right order. You will only be able to access the associated courses one after the other. Top comes first.";
$string['sortby'] = 'Sort by';
$string['sortorder'] = 'Sort order';
$string['sortorder:asc'] = 'A&rarr;Z';
$string['sortorder:desc'] = 'Z&rarr;A';
$string['spaceleft'] = 'space available';
$string['spacesleft'] = 'spaces available';
$string['sqlfilterbookingtimeonlypast'] = "When options are skipped because of booking time, only skip options in the past";
$string['sqlfilterbookingtimeonlypast_desc'] = "If enabled, SQL filtering for booking time only excludes options whose booking closing time is already in the past. Options bookable in the future remain visible.";
$string['sqlfilterbookingtimeonlypast_help'] = 'This controls how booking-time SQL filtering behaves. <a href="{$a}" target="_blank">Open booking settings</a>.';
$string['sqlfiltercheckstring'] = 'Hide bookingoption when condition not met';
$string['sqlfiltercheckstringbookingtimeclosingonly'] = 'Hide booking option only when booking closing time is in the past.';
$string['sqlfiltercheckstringbookingtimeopeningandclosing'] = 'Hide booking option when outside booking opening/closing time (opening to closing).';
$string['sqlfilterdisablednote'] = 'The site-wide setting "{$a}" is turned off, so this checkbox currently has no effect. Its saved value is kept.';
$string['sqlfilterdisablednoteadmin'] = 'You can enable it in the <a href="{$a}">Booking settings</a>.';
$string['startdate'] = "startdate";
$string['starttime'] = "starttime";
$string['starttimenotset'] = 'Start date not set';
$string['status'] = 'status';
$string['statusattending'] = "Attending";
$string['statuschangetext'] = 'Status change message';
$string['statuschangetextmessage'] = 'Hello {$a->participant}!
Your booking status has changed.
Booking status: {$a->status}
Participant:   {$a->participant}
Booking option: {$a->title}
Date: {$a->startdate} {$a->starttime} - {$a->enddate} {$a->endtime}
Go to the booking option: {$a->gotobookingoption}
';
$string['statuschangetextsubject'] = 'Booking status has changed for {$a->title}';
$string['statuscheckedin'] = "Checked in";
$string['statuscomplete'] = "Complete";
$string['statusexcused'] = "Excused";
$string['statusfailed'] = "Failed";
$string['statusincomplete'] = "Incomplete";
$string['statusnoshow'] = "No show";
$string['statusnotset'] = "No status.";
$string['statusunknown'] = "Unknown";
$string['sthwentwrongwithplaceholder'] = '';
$string['studentbooked'] = 'Users who booked';
$string['studentbookedandwaitinglist'] = 'Users who booked and are on waitinglist';
$string['studentdeleted'] = 'Users who were already deleted';
$string['studentnotificationlist'] = 'Users on the notification list';
$string['studentwaitinglist'] = 'Users on the waiting list';
$string['subbookingadditemformlink'] = "Link to the form of this booking option";
$string['subbookingadditemformlink_help'] = "Select the form element you want to link with this additional booking. The additional booking will only be displayed if the user has selected the corresponding value in the form beforehand.";
$string['subbookingadditemformlinkvalue'] = "Value that should be selected in the form";
$string['subbookingadditionalitem'] = "Additional item booking";
$string['subbookingadditionalitem_desc'] = "This permits you to add optinally bookable items to this booking option,
 eg. you can book a better special seat etc. or breakfast to your hotel room.";
$string['subbookingadditionalitemdescription'] = "Describe the additionally bookable item:";
$string['subbookingadditionalperson'] = "Additional person booking";
$string['subbookingadditionalperson_desc'] = "This permits you to add other persons to this booking option,
 e.g. to book places for your family members.";
$string['subbookingadditionalpersondescription'] = "Describe the additional person booking option";
$string['subbookingadditionalpersonmaxpersons'] = "Maximum number of additional persons";
$string['subbookingadditionalpersonmaxpersons_error'] = 'Enter a whole number, or leave the field empty to use the site setting.';
$string['subbookingadditionalpersonmaxpersons_help'] = 'How many additional persons a user can add with this booking. Each person takes one place of the booking option. Leave the field empty or enter 0 to use the site setting (currently {$a}).';
$string['subbookingadditionalpersonmaxpersonssetting'] = 'Additional person booking: maximum number of persons';
$string['subbookingadditionalpersonmaxpersonssetting_desc'] = 'The highest number of additional persons (for example family members) a user can add with an "Additional person booking". Each person takes one place in the booking option. This value is the default for all booking options. You can set a different value for a single booking option: edit the booking option, open the additional person booking under "Subbookings" and enter a number in "Maximum number of additional persons". If this field is empty or 0, this default value is used.';
$string['subbookingaddpersons'] = "Add additional person(s)";
$string['subbookingaddpersonsnoplaceleft'] = "No more places are left for additional persons.";
$string['subbookingaddpersonsoneplaceleft'] = "Only 1 place is left for additional persons.";
$string['subbookingaddpersonsplacesleft'] = 'Only {$a} places are left for additional persons.';
$string['subbookingbookedpersons'] = "The following person(s) are added:";
$string['subbookingduration'] = "Duration in minutes";
$string['subbookingname'] = "Name of the subbooking";
$string['subbookings'] = "Subbookings";
$string['subbookings_desc'] = 'Activate subbookings in order to enable the booking of additional items or time slots (e.g. for tennis courts).';
$string['subbookingsheader'] = 'Subbookings <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['subbookingtimeslot'] = "Timeslot booking";
$string['subbookingtimeslot_desc'] = "This opens timeslots for every booking date with a set duration.";
$string['subject'] = 'Subject';
$string['submit'] = 'Submit';
$string['submitandadd'] = 'Add a new booking option';
$string['submitandgoback'] = 'Close this form';
$string['submitandstay'] = 'Stay here';
$string['subplugintype_bookingextension'] = 'Booking extension';
$string['subplugintype_bookingextension_plural'] = 'Booking extensions';
$string['subscribealreadybooked'] = '(is already booked)';
$string['subscribebookedxtimes'] = '(booked {$a} times)';
$string['subscribersto'] = 'Teachers for \'{$a}\'';
$string['subscribetocourse'] = 'Enrol users in the course';
$string['subscribetocoursebody'] = 'Do you really want to enrol the checked users in the course connected to this booking option?';
$string['subscribeuser'] = 'Do you really want to enrol the users in the following course';
$string['substitutions'] = 'Substitution(s)';
$string['successfulcalculation'] = 'Price calculation successful!';
$string['successfulldeleted'] = 'Category was deleted!';
$string['successfullybooked'] = 'Successfully booked';
$string['successfullysorted'] = 'Successfully sorted';
$string['sucesfullcompleted'] = 'Activity was successfully completed for users.';
$string['sucesfullytransfered'] = 'Users were successfully transfered.';
$string['sucessfullybooked'] = 'Sucessfully booked';
$string['sumunits'] = 'Sum of units';
$string['sunday'] = 'Sunday';
$string['supervisorteam'] = 'Supervisor team';
$string['switchedtobookingstracker'] = 'All links to the booked users now lead to the Bookings tracker. You can undo this in the Booking settings of the site administration.';
$string['switchtemplates'] = 'Users can switch between views';
$string['switchtemplates_help'] = 'Enable this setting to allow users to switch between different views. In the next setting, you can define the views that can be switched between.';
$string['switchtemplatesselection'] = 'Views that can be switched between';
$string['switchtemplatesselection_help'] = 'Select the views between which users can switch.';
$string['switchtobookingstracker'] = 'Switch permanently to the Bookings tracker';
$string['switchtobookingstrackerconfirm'] = 'This changes the whole site: all links to the booked users of booking options lead to the Bookings tracker instead of "Manage bookings" - for all users and all booking instances. You can undo this in Site administration > Plugins > Activity modules > Booking (setting "Bookings tracker instead of "Manage bookings"").';
$string['syncactionenrol'] = 'Enrol';
$string['syncactionunenrol'] = 'Unenrol';
$string['syncactivaterule'] = 'Activate sync rule';
$string['syncaddrule'] = 'Add sync rule';
$string['syncapplycurrentmembers'] = 'Apply rule immediately to current source members';
$string['synccohortgroupenrolmentblocked'] = 'Sync enrolment was blocked by availability conditions or capacity.';
$string['syncconditionpolicy'] = 'Availability conditions';
$string['syncconditionpolicy_override'] = 'Override (ignore availability conditions)';
$string['syncconditionpolicy_respect'] = 'Respect (skip blocked users)';
$string['syncdeletemodemanual'] = 'Convert to manual bookings (reset rule ownership)';
$string['syncdeletemodeorphan'] = 'Leave untouched (keep rule ID reference, rule no longer active)';
$string['syncdeletemodeunenrol'] = 'Unenrol affected users (set their booking answers to deleted)';
$string['syncdeleterule'] = 'Delete sync rule';
$string['syncdiagnosticsheader'] = 'Sync diagnostics (recent attempts)';
$string['syncdisableallrules'] = 'Disable all sync rules';
$string['synceditrule'] = 'Edit sync rule';
$string['syncenabled'] = 'Enable automatic sync for this subscription';
$string['syncenrolaction'] = 'Enrol users when added to source';
$string['syncenrolmentblockeddesc'] = 'A sync enrolment was blocked. Reason: {$a}';
$string['syncmanagementempty'] = 'No sync rules configured for this option.';
$string['syncmanagementheader'] = 'Sync rules management';
$string['syncreasonalreadyenrolled'] = 'User already enrolled in this option';
$string['syncreasonalreadyremoved'] = 'Booking was removed already';
$string['syncreasonblockedcapacityorstate'] = 'Booking is full or closed';
$string['syncreasonblockedcondition'] = 'Availability condition blocked';
$string['syncreasonblockedinvalidoption'] = 'Invalid booking option';
$string['syncreasonblockedlock'] = 'Booking option was busy, the next sync retries';
$string['syncreasonblockednotsyncowned'] = 'Booking not owned by this sync rule';
$string['syncreasonok'] = 'Success';
$string['syncruleactionrequired'] = 'Select at least one sync action (enrol or unenrol).';
$string['syncruleactivateconfirm'] = 'Activate this sync rule. You can optionally run the rule immediately against the current source membership.';
$string['syncruleactivated'] = 'Sync rule activated. Retroactive sync checked {$a->enrolattempted} enrolment(s) and {$a->unenrolattempted} unenrolment(s).';
$string['syncruleactivateimpact'] = 'If you run retroactive sync now, up to {$a->currentmembers} current source member(s) will be checked for enrolment and {$a->ownedoutsidesource} rule-owned booking(s) outside the source will be checked for unenrolment.';
$string['syncruleactivateretroactive'] = 'Trigger retroactive sync now';
$string['syncruleactivateretroactivedesc'] = 'Enrol current source members and unenrol users still owned by this rule but no longer in the current cohort/group.';
$string['syncruleactive'] = 'Active';
$string['syncrulealreadyexists'] = 'A sync rule for this source already exists.';
$string['syncruledeleteconfirm'] = 'This sync rule will be permanently deleted. Choose how to handle bookings created by this rule.';
$string['syncruledeleted'] = 'Sync rule deleted. {$a} linked booking(s) were affected.';
$string['syncruledeleteimpact'] = 'This rule currently owns {$a} booking answer(s).';
$string['syncruledeletemode'] = 'How to handle existing bookings';
$string['syncrulesaved'] = 'Sync rule saved.';
$string['syncrulesconfigured'] = 'Configured sync rules';
$string['syncrulesdisabled'] = 'All sync rules disabled.';
$string['syncrulesource'] = 'Source';
$string['syncsourceselect'] = 'Source';
$string['syncsourcetype'] = 'Source type';
$string['syncsourcetypecohort'] = 'Cohort';
$string['syncsourcetypecourse'] = 'Course enrolment';
$string['syncsourcetypegroup'] = 'Group';
$string['syncunenrolaction'] = 'Unenrol users when removed from source';
$string['system'] = 'System';
$string['tableheadercourseendtime'] = 'Course end';
$string['tableheadercoursestarttime'] = 'Course start';
$string['tableheadermaxanswers'] = 'Available places';
$string['tableheadermaxoverbooking'] = 'Waiting list places';
$string['tableheaderminanswers'] = 'Min. number of participants';
$string['tableheaderteacher'] = 'Teacher(s)';
$string['tableheadertext'] = 'Course name';
$string['tableheaderwaitforconfirmation'] = 'Wait for confirmation';
$string['tabwhatsnew'] = 'Booking tab: "What\'s new?"';
$string['tabwhatsnew_desc'] = 'You can use this tab to show users all new bookings that have been
set to visible OR have been created within a certain number of days (counted from today) which you can define here.
<span class="text-danger">Please remember to add the tab in the settings of your Booking instances after activating it.</span>';
$string['tabwhatsnewdays'] = 'Number of days for "What\'s new?"';
$string['tabwhatsnewdays_desc'] = 'Enter the number of days into the past until when a Booking option is considered as new.
Example: If you choose 30 then a booking option which has been set to visible or created longer than 30 days ago will not
show up in the "What\'s new?"-Tab. 0 means that only booking options having been created or set to visible today will be shown.';
$string['tagdeleted'] = 'Tag template was deleted!';
$string['tagnotfoundindb'] = 'Tag could not be found or does not exist.';
$string['tagsuccessfullysaved'] = 'Tag was saved.';
$string['tagtag'] = 'Tag';
$string['tagtemplates'] = 'Tag templates';
$string['tagtext'] = 'Text';
$string['taken'] = 'Taken';
$string['takesplace'] = 'Takes place';
$string['takesplaceno'] = 'Does not take place';
$string['takesplaceyes'] = 'Takes place';
$string['taskadhocresetoptiondatesforsemester'] = 'Adhoc task: Reset and generate new optiondates for semester';
$string['taskbackfillusercalendareventsadhoc'] = 'Booking: Create missing personal calendar events for future sessions (adhoc task)';
$string['taskbulkcheckcleanup'] = 'Booking: clean up the bulk send check';
$string['taskbulkcheckreminder'] = 'Booking: remind about parked rule mails';
$string['taskcheckanswers'] = 'Booking: Check answers';
$string['taskcleanbookingdb'] = 'Booking: Clean database';
$string['taskcleanupinvalidscheduledmails'] = 'Booking: Cleanup invalid scheduled mails';
$string['taskcleanuppendingprebookingdata'] = 'Booking: Remove expired data kept for cart reservations';
$string['taskconfirmbookinganswerbymailbyruleadhoc'] = 'Booking: Confirm booking answer from waitinglist by mail (adhoc task)';
$string['taskcreatecachereportsnapshot'] = 'Booking: Create cache report snapshot';
$string['taskcreateoptionfornewcourse'] = 'Booking: Create a booking option for a new course in a linked course category (adhoc task)';
$string['taskenrolbookeduserstocourse'] = 'Booking: Enrol booked users to course';
$string['taskenrolmentsyncinstance'] = 'Booking: Apply the course enrolment sync setting of a booking instance (adhoc task)';
$string['taskexecutebulkoperationsadhoc'] = 'Booking: Execute bulk operations on booking options (adhoc task)';
$string['taskexpirewaitlistofferadhoc'] = 'Booking: Expire waitlist offer (adhoc task)';
$string['taskfinalizeconnectedcoursenaming'] = 'Booking: Re-apply the connected course naming after a course copy (adhoc task)';
$string['taskfinalizetemplatecourse'] = 'Booking: Finalize course created from a template (adhoc task)';
$string['taskprocesssourcemembershipsyncadhoc'] = 'Booking: Process source membership sync (adhoc task)';
$string['taskpurgecampaigncaches'] = 'Booking: Clean caches for booking campaigns';
$string['taskrecalculateprices'] = 'Prices of a booking instance are recalculated using the price formula';
$string['taskreconcilecourseenrolmentsync'] = 'Booking: Re-sync course enrolments to automatically created booking options';
$string['taskremoveactivitycompletion'] = 'Booking: Remove activity completion';
$string['taskremoveresponsesonunenrol'] = 'Booking: Remove booking answers after course unenrolment (adhoc task)';
$string['taskrequeuerulemailsadhoc'] = 'Booking: Queue the scheduled mails of a booking rule again (adhoc task)';
$string['tasksendcompletionmails'] = 'Booking: Send completion mails';
$string['tasksendconfirmationmails'] = 'Booking: Send confirmation mails';
$string['tasksendmailbyruleadhoc'] = 'Booking: Send mail by rule (adhoc task)';
$string['tasksendnotificationmails'] = 'Booking: Send notification mails';
$string['tasksendremindermails'] = 'Booking: Send reminder mails';
$string['tasksendticketbyruleadhoc'] = 'Booking: Send ticket by rule (adhoc task)';
$string['taskstoreuserprofilefieldbaselineadhoc'] = 'Booking: Remember user profile field values for booking rules (adhoc task)';
$string['tasksyncautocreatecategory'] = 'Booking: Sync the courses of a linked course category with a booking instance (adhoc task)';
$string['tasksynccourseenrolments'] = 'Booking: Sync course enrolments to the automatically created booking option (adhoc task)';
$string['tasktriggeruserprofilefieldeventsadhoc'] = 'Booking: Trigger events for changed user profile fields (adhoc task)';
$string['taskupdateteachercalendarentries'] = 'Booking: Update teacher calendar entries (adhoc task)';
$string['taskwaitlistheartbeat'] = 'Booking: Waitlist heartbeat (self-healing)';
$string['teacher'] = 'Teacher';
$string['teacherdescription'] = 'Description';
$string['teacherhourslabel'] = 'Hours';
$string['teachernames'] = 'All teachers of the booking option, separated by commas (only the names, without a heading).';
$string['teachernotfound'] = 'Teacher could not be found or does not exist.';
$string['teacherpageshiddenbookingids'] = 'Booking instances to be hidden on teacher pages';
$string['teacherpagevisibilitymode'] = 'Assigned teachers\' visibility of hidden options on their own teacher page';
$string['teacherpagevisibilitymode:both'] = 'On their own teacher page, assigned teachers may see fully invisible and direct-link-only options';
$string['teacherpagevisibilitymode:default'] = 'Default behaviour (hidden options remain hidden)';
$string['teacherpagevisibilitymode:directlinkonly'] = 'On their own teacher page, assigned teachers may see direct-link-only options';
$string['teacherpagevisibilitymode:fullyinvisible'] = 'On their own teacher page, assigned teachers may see fully invisible options';
$string['teacherpagevisibilitymode_desc'] = 'Controls which hidden booking options are included when a visibility override mode is used. Current use case: assigned teachers on their own public teacher profile page. It does not apply when viewing other teachers\' pages, and only options where that teacher is assigned are shown. The same visibility modes can also be reused by other listing contexts in the future. This setting does not affect users with the \'canseeinvisibleoptions\' capability, who can always see all hidden options';
$string['teacherroleid'] = 'Select the following role to enrol teachers in a newly created course (if given).';
$string['teachers'] = 'Teachers';
$string['teachersallowmailtobookedusers'] = 'Allow teachers to send an e-mail to all booked users using their own mail client';
$string['teachersallowmailtobookedusers_desc'] = 'If you activate this setting, teachers can click a button to send an e-mail
    to all booked users using their own mail client - the e-mail-addresses of all users will be visible.
    <span class="text-danger"><b>Be careful:</b> This might be a privacy issue. Only activate this,
    if you are sure it corresponds with your organization\'s privacy policy.</span>';
$string['teachersbookingoptionsfromcondition'] = 'Teachers: ';
$string['teacherscertificate'] = 'Teachers';
$string['teacherscommaseparated'] = 'Teachers (comma separated)';
$string['teachersettings'] = 'Teachers <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['teachersettings_desc'] = 'Teacher-specific settings.';
$string['teachersforoption'] = 'Teachers';
$string['teachersforoption_help'] = '<b>BE CAREFUL: </b>When adding teachers here, they will also be <b>added to each date in the future</b> in the teaching report.
When deleting teachers here, they will be <b>removed from each date in the future</b> in the teaching report!';
$string['teachersinstanceconfig'] = 'Edit booking option form';
$string['teachersinstancereport'] = 'Teachers report';
$string['teachersinstancereport:subtitle'] = '<strong>Hint:</strong> The number of units of a course (booking option) is calculated by the duration of an educational unit
 which you can <a href="{$a}" target="_blank">set in the booking settings</a> and the specified date series string (e.g. "Tue, 16:00-17:30").
 For blocked events or booking options missing this string, the number of units cannot be calculated!';
$string['teacherslinkonteacher'] = 'Add links to teacher pages';
$string['teacherslinkonteacher_desc'] = 'When there are teachers added to booking options, this setting will add a link to an overview page for each teacher.';
$string['teachersnologinrequired'] = 'Login for teacher pages not necessary';
$string['teachersnologinrequired_desc'] = 'If you activate this setting, everyone can access the teacher pages, regardless if logged in or not.';
$string['teachersorder'] = 'Order of teachers <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['teachersorder:savefirst'] = 'As soon as at least two teachers are saved in this booking option, you can set their order here. Without an order of your own, teachers are sorted by name. Teachers you have just selected above are only listed here after saving.';
$string['teachersorder_help'] = 'Move the teachers to the order in which they are shown everywhere the booking option is displayed (lists and shortcodes, the page of the booking option, placeholders like {teachers} in mails).<br><br>Only teachers that are already saved in this booking option are listed. Teachers you add above appear here after saving, at the end of the list. Teachers are added and removed with the field above, not here.<br><br>Without an order of your own (or if your order equals the order by name), teachers are sorted by last name and first name.';
$string['teachersshowemails'] = 'Always show teacher\'s email addresses to everyone';
$string['teachersshowemails_desc'] = 'If you activate this setting, every user can see
    the e-mail address of any teacher - even if they are not logged in. <span class="text-danger"><b>Be careful:</b> This might be
    a privacy issue. Only activate this, if you are sure it corresponds with your organization\'s privacy policy.</span>';
$string['teachingconfigforinstance'] = 'Edit booking option form for ';
$string['teachingreportforinstance'] = 'Teaching overview report for ';
$string['teachingreportfortrainer'] = 'Report of performed teaching units for trainer';
$string['teachingreportfortrainer:subtitle'] = '<strong>Hint:</strong> You can change the duration of
an educational unit in the plugin settings (e.g. 45 instead of 60 minutes).<br/>
<a href="{$a}" target="_blank">
&gt;&gt; Go to plugin settings...
</a>';
$string['teamsmeeting'] = 'Teams meeting';
$string['template'] = 'Template';
$string['templatecategoryname'] = 'Short name of the course category where the template courses are located.';
$string['templatecategoryname_desc'] = 'Booking options can be linked to Moodle courses. This feature allows the courses to be created upon the first saving of the booking option.';
$string['templatecoursestillduplicating'] = 'The course created from a template is still being duplicated. The task will retry automatically.';
$string['templatedeleted'] = 'Template was deleted!';
$string['templatefile'] = 'Template file';
$string['templatesuccessfullysaved'] = 'Template was saved.';
$string['terminated'] = "Terminated";
$string['text'] = 'Title';
$string['textarea'] = "Textarea";
$string['textdependingonstatus'] = "Text depending on booking status ";
$string['textfield'] = 'Single line text input';
$string['thankyoubooked'] = '<i class="fa fa-3x fa-calendar-check-o text-success" aria-hidden="true"></i><br><br>
Thank you! You have successfully booked <b>{$a}</b>.';
$string['thankyoucheckout'] = '<i class="fa fa-3x fa-shopping-cart text-success" aria-hidden="true"></i><br><br>
Thank you! You have successfully put <b>{$a}</b> into the shopping cart. Now click on <b>"Proceed to checkout"</b>
 to continue.';
$string['thankyouerror'] = '<i class="fa fa-3x fa-frown-o text-danger" aria-hidden="true"></i><br>
Unfortunately, there was an error when booking <b>{$a}</b>.';
$string['thankyouwaitinglist'] = '<i class="fa fa-3x fa-clock-o text-primary" aria-hidden="true"></i><br><br>
 You were added to the waiting list for <b>{$a}</b>. You will automatically move up, in case someone drops out.';
$string['thisinstance'] = 'This booking instance';
$string['thursday'] = 'Thursday';
$string['ticket'] = 'Ticket design';
$string['ticket_help'] = 'The certificate template used as the layout of the entry ticket. Leave empty to create no tickets for this booking option.';
$string['ticketalreadypresent'] = 'Already checked in at {$a}';
$string['ticketbutton'] = 'Ticket';
$string['ticketbuttoncolumn'] = 'Ticket (download button)';
$string['ticketcode'] = 'Ticket code';
$string['ticketconfiguredviarule'] = 'Tickets are created automatically when someone books this option. To deliver them, create a booking rule that reacts on the event "Entry ticket created" and uses the action "Send ticket".';
$string['ticketconfirmentry'] = 'Confirm entry';
$string['ticketconfirmidentity'] = 'Require identity confirmation';
$string['ticketconfirmidentity_help'] = 'If enabled, the scanner shows the identity data of the holder (as configured in the site settings) even for tickets that are not personalised, and a check-in is only recorded after entry staff explicitly confirmed the person at the door. Use this for exams and other events where identity matters. If neither this nor "Personalised ticket" is ticked, a scan checks the participant in at once, without a confirmation by entry staff.';
$string['ticketconfirmidentitylabel'] = 'Always show identity data and require an explicit confirmation before checking in';
$string['ticketcreated'] = 'Entry ticket created';
$string['ticketcreateddesc'] = 'An entry ticket with id \'{$a->objectid}\' was created for the user with id \'{$a->relateduserid}\' for the booking option with id \'{$a->optionid}\'.';
$string['ticketdownload'] = 'Download ticket';
$string['ticketentryrejected'] = 'Entry rejected';
$string['ticketextrainfo'] = 'Additional ticket information';
$string['ticketextrainfo_help'] = 'Free text printed on the ticket, for example entry rules or directions. To make it visible, the ticket design has to contain a field element showing "Additional ticket information".';
$string['ticketfilenameprefix'] = 'ticket';
$string['ticketheader'] = 'Ticketing';
$string['ticketholder'] = 'Ticket holder';
$string['ticketidentityfullname'] = 'Full name';
$string['ticketidentitypicture'] = 'Profile picture';
$string['ticketissuedon'] = 'Issued on';
$string['ticketnofile'] = 'The ticket PDF has not been created yet.';
$string['ticketnotfound'] = 'No valid ticket';
$string['ticketpersonalized'] = 'Personalised ticket';
$string['ticketpersonalized_help'] = 'A personalised ticket is only valid for the person it was created for and may not be passed on or resold. This is stated on the public verification page so a potential buyer can see that an offered ticket cannot legally change hands.';
$string['ticketpersonalizedlabel'] = 'Only valid for the registered holder';
$string['ticketregenerate'] = 'Recreate ticket';
$string['ticketrejected'] = 'Entry ticket rejected';
$string['ticketrejectedinfo'] = 'The user with id \'{$a->scanner}\' rejected the entry ticket of {$a->relateduser} for booking option with id \'{$a->optionid}\' (date id \'{$a->optiondateid}\').';
$string['ticketrejectentry'] = 'Reject';
$string['ticketrevoked'] = 'This ticket was cancelled on {$a} and is no longer valid.';
$string['ticketscanafter'] = 'Scanner available after each date';
$string['ticketscanafter_help'] = 'How long after the end of each date of this option the ticket scanner stays available. 0 means unlimited. Options without dates are always available for scanning.';
$string['ticketscanbefore'] = 'Scanner available before each date';
$string['ticketscanbefore_help'] = 'How long before the start of each date of this option the ticket scanner opens. 0 means unlimited. Options without dates are always available for scanning.';
$string['ticketscanned'] = 'Entry ticket scanned';
$string['ticketscannedinfo'] = 'The user with id \'{$a->scanner}\' checked in {$a->relateduser} via an entry ticket for booking option with id \'{$a->optionid}\' (date id \'{$a->optiondateid}\').';
$string['ticketscanner'] = 'Ticket scanner';
$string['ticketscannercheckedin'] = 'Checked in';
$string['ticketscannerclose'] = 'Close';
$string['ticketscannerclosed'] = 'The ticket scanner is not available for this event at the moment.';
$string['ticketscannerclosednextopen'] = 'It opens on {$a}.';
$string['ticketscannerconfirmprompt'] = 'Confirm to check in for this date.';
$string['ticketscannercounter'] = 'Admitted: {$a->present} / {$a->booked}';
$string['ticketscannerdate'] = 'Date';
$string['ticketscannerdatepresent'] = '{$a} (checked in)';
$string['ticketscannerduplicate'] = 'Already scanned a moment ago.';
$string['ticketscannererror'] = 'Could not verify the ticket. Please try again.';
$string['ticketscannerforoption'] = 'Scanning tickets for: {$a}';
$string['ticketscannerhttpswarning'] = 'The camera is only available over a secure connection (HTTPS). Scanning will not work here.';
$string['ticketscannerinvalid'] = 'No valid ticket';
$string['ticketscannerlastscan'] = 'Last successful scan';
$string['ticketscannernext'] = 'Next';
$string['ticketscannernocamera'] = 'No camera available on this device.';
$string['ticketscannernodetector'] = 'This browser cannot scan QR codes. Use Chrome on Android, or open the ticket verification link directly.';
$string['ticketscannerpermissiondenied'] = 'Camera access was denied. Allow camera access to scan tickets.';
$string['ticketscanners'] = 'Additional entry staff';
$string['ticketscanners_help'] = 'Users who may scan the tickets of this booking option at the door without holding the capability "Scan entry tickets". You can only pick users whose profile you may view; users you cannot see stay in the list when you save. Entry staff must be enrolled in the course to open the scanner.';
$string['ticketscannerscanning'] = 'Point the camera at a ticket QR code…';
$string['ticketscannerstart'] = 'Start scanner';
$string['ticketscannerstartprompt'] = 'Press "Start scanner" and allow camera access.';
$string['ticketscannerstop'] = 'Stop scanner';
$string['ticketscannerstopped'] = 'Scanner stopped.';
$string['ticketscannerwrongoption'] = 'This ticket belongs to another event: {$a}';
$string['ticketstatuscancelled'] = 'Cancelled';
$string['ticketstatusvalid'] = 'Valid';
$string['tickettemplatecreated'] = 'The example ticket template "{$a}" was created.';
$string['tickettemplatemissing'] = 'The selected ticket design no longer exists. Please choose another one.';
$string['tickettemplatename'] = 'Booking ticket';
$string['tickettitle'] = 'TICKET';
$string['ticketurl'] = 'Ticket download URL';
$string['ticketvalid'] = 'Valid ticket';
$string['ticketverifycancelled'] = 'This ticket has been cancelled and is no longer valid.';
$string['ticketverifyheading'] = 'Check entry ticket';
$string['ticketverifyidentityprompt'] = 'Check that this is the person in front of you.';
$string['ticketverifynotfound'] = 'No valid ticket was found for this code.';
$string['ticketverifypersonalizedhint'] = 'This is a personalised ticket. It is only valid for the person it was created for and cannot be passed on or resold.';
$string['ticketverifystafflogin'] = 'Log in as entry staff to check this participant in.';
$string['ticketverifytransferablehint'] = 'This ticket is not bound to a specific person and may be passed on.';
$string['ticketverifyurl'] = 'Ticket verification URL';
$string['ticketverifyvalid'] = 'This ticket is valid.';
$string['timeawarded'] = 'Awarded on';
$string['timeawardedformat'] = '%d.%m.%Y';
$string['timebooked'] = 'Time booked';
$string['timecreated'] = 'Time created';
$string['timefilter:bookingtime'] = 'Booking time';
$string['timefilter:coursetime'] = 'Course time';
$string['timeintervalls'] = "Time intervals";
$string['timeintervalls_desc'] = "If selected, time selection fields will use 5-minute intervals instead of 1-minute intervals.";
$string['timemadevisible'] = 'Made visible at';
$string['timemodified'] = 'Time modified';
$string['timerestrict'] = 'Restrict answering to this time period: This is deprecated and will be removed. Please use "Restrict Access" settings for making the booking activity available for a certain period';
$string['timesent'] = 'Time sent';
$string['title'] = "Title";
$string['titleprefix'] = 'Prefix';
$string['titleprefix_help'] = 'Add a prefix which will be shown before the option title, e.g. "BB42".';
$string['titlewithoutprefix'] = 'Title without prefix';
$string['to'] = 'To';
$string['toomanytoshow'] = 'Too many records found...';
$string['toomuchusersbooked'] = 'The max number of users you can book is: {$a}';
$string['topic'] = "Topic";
$string['transefusers'] = "Transfer users";
$string['transfer'] = 'Transfer';
$string['transferallbookinginstances'] = 'All booking instances';
$string['transferbookinginstancefilter'] = 'Booking instance';
$string['transferbookinginstancefilter_help'] = 'Restricts the search for the target booking option to one booking instance. The booking instance of the current booking option is preselected. Choose "All booking instances" to search the booking options of all booking instances.';
$string['transferconfirmlabel'] = 'I understand the warnings above and want to transfer the selected users anyway.';
$string['transferconfirmrequired'] = 'Please confirm that you want to transfer despite the warnings above.';
$string['transferheading'] = 'Transfer selected users to the selected booking option';
$string['transferhelp'] = 'Transfer users, that have not completed activity from selected option to {$a}.';
$string['transferonlyfuture'] = 'Only future booking options';
$string['transferonlyfutureglobal'] = 'Tick \'Only future booking options\' by default when transferring users';
$string['transferonlyfutureglobal_desc'] = 'When active, the checkbox "Only future booking options" in the "Transfer users" dialog of the Bookings tracker is ticked by default, so the target option search only suggests booking options that have not ended yet (options without dates stay). Users can still untick the checkbox for a single transfer to search all booking options. When inactive, the checkbox is unticked by default.';
$string['transferoptionsuccess'] = 'The booking option and the users have successfully been transferred.';
$string['transferoptiontypedefault'] = 'Booking option with dates';
$string['transferproblem'] = 'The following could not be transferred due to booking option limitation or user limitation: {$a}';
$string['transfersameoption'] = 'Please select a booking option other than the one the users are currently booked into.';
$string['transfersuccess'] = 'The users have successfully been transferred to the new booking option';
$string['transfertargetoption'] = 'Target booking option';
$string['transfertargetoption_help'] = 'Search for the booking option you want to transfer the selected users into. The suggestions show the option title (with its prefix), the option id and the booking instance the option belongs to. The search is restricted to the booking instance chosen above; choose "All booking instances" there to transfer into options of other booking instances. Tick "Only future booking options" to leave out booking options that have already ended (options without dates stay in the list).';
$string['transferusers'] = 'Transfer users';
$string['transferwarningcustomform'] = 'At least one of the selected users filled out a custom form for the current booking option. This form data will be lost when transferring.';
$string['transferwarningheading'] = 'Please review the following before transferring:';
$string['transferwarningprice'] = 'The target booking option has a different price ({$a}). Transferring does not adjust anything already paid.';
$string['transferwarningtype'] = 'The target booking option is of a different type (from "{$a->sourcetype}" to "{$a->targettype}").';
$string['tuesday'] = 'Tuesday';
$string['turnoffmodals'] = "Turn off modals";
$string['turnoffmodals_desc'] = "Some steps during the booking process will open modals. This settings will show the information inline, no modals will open.
<b>Please note:</b> If you use the Booking <b>cards view</b>, then modals will still be used. You can <b>only turn them off for list view</b>.";
$string['turnoffwaitinglist'] = 'Turn off waiting list globally';
$string['turnoffwaitinglist_desc'] = 'Activate this setting, if you do not want to use the waiting list
 feature on this site (e.g. because you only want to use the notification list). Booking options with "Book only after confirmation" are an exception: a booking that was confirmed while the booking option was fully booked is still booked as soon as a place is available.';
$string['turnoffwaitinglistaftercoursestart'] = 'Turn off automatic moving up from waiting list after a booking option has started.';
$string['turnoffwunderbytelogo'] = 'Do not show Wunderbyte logo and link';
$string['turnoffwunderbytelogo_desc'] = 'If you activate this setting, the Wunderbyte logo and the link to the Wunderbyte website won\'t be shown.';
$string['turnthisoninsettings'] = 'Activation in config settings necessary';
$string['turnthisoninsettings_help'] = 'Not yet activated. <a href="{$a}" target="_blank">Click here to enable this functionality in the global settings</a>.';
$string['type'] = 'Type';
$string['unconfirm'] = 'Delete confirmation';
$string['unconfirmbooking'] = 'Delete confirmation of this booking';
$string['unconfirmbookinglong'] = 'Do you really want to delete the confirmation of this booking?';
$string['undocancelreason'] = "Do you really want to undo the cancellation of this booking option?";
$string['undocancelthisbookingoption'] = "Undo cancelling of this booking option";
$string['unenrolfromgroupofcurrentcourse'] = 'Unenrol from group when user is unenrolled from corresponding booking option?';
$string['unenroluserswithoutaccess'] = 'Delete booking answers of users without access';
$string['unenroluserswithoutaccess_desc'] = 'Automatically unenroll users who no longer have access to a Moodle course or a Booking activity.
<div class="text-danger">Warning: This might make tracking more difficult. Once this checkbox is activated, the system will perform a one-time
check system-wide to see if there are bookings to be deleted. The deletion of the bookings always occurs asynchronously with a delay of
approx. 15 minutes. So if you mistakenly unenroll a user, you have a few minutes to remove this checkbox and thereby prevent automatic deletion.</div>';
$string['unenroluserswithoutaccessareyousure'] = 'Do you really want to activate "Delete booking answers of users without access"?';
$string['unenroluserswithoutaccessareyousure_desc'] = 'Only after activating this checkbox and saving, you will be able to activate the actual setting.
You need to check both checkboxes for this to take any effect.';
$string['unenroluserswithoutaccessheader_desc'] = 'Automatically delete booking answers of users who no longer have access to a Moodle course
or a booking activity. (<b>Be careful</b>: This can lead to unexpected behavior. Only activate this if you really need it.)';
$string['units'] = 'Units';
$string['unitscourses'] = 'Courses / Units';
$string['unitsunknown'] = 'Number of units unknown';
$string['unlimitedcredits'] = 'Don\'t use credits';
$string['unlimitedplaces'] = 'Unlimited';
$string['unlinkallchildren'] = 'Delete linking of all children';
$string['unlinkchild'] = 'Delete linking to parent';
$string['unsubscribe:alreadyunsubscribed'] = 'You are already unsubscribed.';
$string['unsubscribe:confirmnotification'] = 'Do you really want to unsubscribe from e-mail notifications for "{$a}"?';
$string['unsubscribe:errorotheruser'] = 'You are not allowed to unsubscribe a different user than yourself!';
$string['unsubscribe:successnotificationlist'] = 'You were unsubscribed successfully from e-mail notifications for "{$a}".';
$string['until'] = 'Until';
$string['updatebooking'] = 'Update booking';
$string['updatedrecords'] = '{$a} record(s) updated.';
$string['upgrade:legacymailacknowledgementrequired'] = 'You are still using legacy email templates but have not confirmed that you are aware of the upcoming removal. Please go to <a href="{$a}">Booking plugin settings</a>, check the acknowledgement checkbox and save.';
$string['uploadheaderimages'] = 'Header images for booking options';
$string['usecompetencies'] = 'Use competencies';
$string['usecompetencies_desc'] = 'Booking options can be tagged with competencies and sorted accordingly';
$string['useconfirmationworkflowheader'] = 'Use confirmation workflow header';
$string['useconfirmationworkflowheader_desc'] = 'Enable this option to use the confirmation workflow header in the booking option form.';
$string['usecoursecategorytemplates'] = 'Use templates for newly created Moodle courses';
$string['usecoursecategorytemplates_desc'] = '';
$string['usedeputiesforconfirmation'] = 'Use deputies for confirmation';
$string['usedeputiesforconfirmation_desc'] = 'A very specific possibility useful for extensions like confirm_supervisor that enables deputies for confirmation. If you choose a field here and enable the deputy select i.e. in [listtoapprove], the ids of the user(s) selected will be written into the selected field.';
$string['usedinbooking'] = 'You can\'t delete this category, because you\'re using it in booking!';
$string['usedinbookinginstances'] = 'Template is used in following booking instances';
$string['uselegacymailtemplates'] = 'Still use legacy mail templates';
$string['uselegacymailtemplates_desc'] = 'This function is deprecated and will be removed in the near future. We strongly encourage you to migrate your templates & settings to <a href="{$a}">Booking Rules</a>.
 <span class="text-danger"><b>Be careful:</b> If you uncheck this box, your email templates in your booking-instances won\'t be shown and used anymore.</span>';
$string['usenonnativemailer'] = 'Use a non-native mailer instead of Moodle’s built-in one';
$string['usenonnativemailer_desc'] = 'If checked, emails with calendar invitations will be sent using a non-native mailer instead of Moodle’s built-in one to ensure that recipients see the Accept/Decline buttons. This only applies to booking options with one single date: a meeting request (with Accept/Decline) can only contain one event, so options with several dates are always sent as a regular mail with the iCal file containing all dates.';
$string['usenotificationlist'] = 'Use notification list';
$string['useonlyonefield'] = 'No additional field';
$string['useprice'] = 'Only book with price';
$string['useprotoenablemorecertificateconditions'] = 'You need a Pro license to create more certificate conditions.';
$string['useprotoenablemorerules'] = 'You need Booking PRO, to be able to add more rules.
<a href="https://wunderbyte.at/kontakt" target="_blank">Contact Wunderbyte</a>, if you want to buy a pro license.';
$string['useraffectedbyevent'] = 'User affected by the event';
$string['usercalendarentry'] = 'You are booked for <a href="{$a}">this session</a>.';
$string['usercalendarurl'] = "User calendar URL";
$string['usercreated'] = 'Created by';
$string['userdownload'] = 'Download users';
$string['usergavereason'] = '{$a} gave the following reason for cancellation:';
$string['userid'] = 'UserID';
$string['userinfofieldoff'] = 'No user profile field selected';
$string['userinfosasstring'] = '{$a->firstname} {$a->lastname} (ID:{$a->id})';
$string['userleave'] = 'User has cancelled his/her own booking (enter 0 to turn off)';
$string['userleavemessage'] = 'Hello {$a->participant},
You have been unsubscribed from {$a->title}.
';
$string['userleavesubject'] = 'You successfully unsubscribed from {$a->title}';
$string['usermodified'] = 'Last modified by';
$string['username'] = "username";
$string['usernameofbookingmanager'] = 'Choose a booking manager';
$string['usernameofbookingmanager_help'] = 'Username of the user who will be displayed in the "From" field of the confirmation notifications. If the option "Send confirmation e-mail to booking manager" is enabled, this is the user who receives a copy of the confirmation notifications.';
$string['userparameter_desc'] = "Use user parameter.";
$string['userparametervalue'] = "User parameter";
$string['userprofilefield'] = "Profile field";
$string['userprofilefieldoff'] = 'Do not show';
$string['userrank'] = 'Rank';
$string['usersmatching'] = 'Matching users';
$string['usersonlist'] = 'User on list';
$string['userspecificcampaignwarning'] = '
    If you choose a Custom user profile field here beneath, the campaign will only be effective for users with the defined or excluded value in the custom user profile field.
    ';
$string['userssuccessfullenrolled'] = 'All users have been enrolled!';
$string['userssuccessfullybooked'] = 'All users have been booked to the other booking option.';
$string['userssuccessfullygetnewpresencestatus'] = 'All users have a new presence status.';
$string['userssucesfullygetnewpresencestatus'] = 'Presence status for selected users successfully updated';
$string['userstonotify'] = 'Notification list';
$string['userwhotriggeredevent'] = 'User who triggered the event';
$string['usesqlfilteravailability'] = "Use SQL for availability conditions";
$string['usesqlfilteravailability_desc'] = "This setting enables SQL-based filters for availability conditions. When enabled, booking options that don't meet availability conditions are filtered out at the database level, improving performance. However, with very large tables, JSON parsing may cause overhead. Disable this setting if you notice performance issues or if you don't need SQL filters.";
$string['utilisation'] = 'Utilisation';
$string['viewallresponses'] = 'Manage {$a} responses';
$string['viewconfirmationbooked'] = 'Your booking has been registered:
{bookingdetails}
<p>##########################################</p>
Booking status: {status} <br>
Participant:   {firstname} {lastname} <br>
Back to overview of bookingoptions: {bookinglink}
';
$string['viewconfirmationwaiting'] = 'You are now on the waiting list of:
{bookingdetails}
<p>##########################################</p>
Booking status: {status} <br>
Participant:   {firstname} {lastname} <br>
Back to overview of bookingoptions: {bookinglink}
';
$string['viewparam'] = 'View type';
$string['viewparam:cards'] = 'Cards view';
$string['viewparam:list'] = 'List view';
$string['viewparam:listimgleft'] = 'List view with image on the left';
$string['viewparam:listimglefthalf'] = 'List view with image on the left over half the width';
$string['viewparam:listimgright'] = 'List view with image on the right';
$string['visibilitystatus'] = 'Visibility status';
$string['visibleoptions'] = 'Visible booking options';
$string['vuebookingstatsback'] = 'Back';
$string['vuebookingstatsbooked'] = 'Booked';
$string['vuebookingstatsbookingoptions'] = 'Booking Options';
$string['vuebookingstatscapability'] = 'Capability';
$string['vuebookingstatsno'] = 'No';
$string['vuebookingstatsreserved'] = 'Reserved';
$string['vuebookingstatsrestore'] = 'Restore';
$string['vuebookingstatsrestoreconfirmation'] = 'You really want to reset this configuration?';
$string['vuebookingstatssave'] = 'Save';
$string['vuebookingstatsselectall'] = 'Select all';
$string['vuebookingstatswaiting'] = 'Waiting List';
$string['vuebookingstatsyes'] = 'Yes';
$string['vuecapabilityoptionscapconfig'] = 'Capability Configuration';
$string['vuecapabilityoptionsnecessary'] = 'necessary';
$string['vuecapabilityunsavedchanges'] = 'There are unsaved changes';
$string['vuecapabilityunsavedcontinue'] = 'You really want to reset this configuration?';
$string['vueconfirmmodal'] = 'Are you sure you want to go back?';
$string['vuedashboardassignrole'] = 'Assign Roles';
$string['vuedashboardchecked'] = 'Default Checked';
$string['vuedashboardcoursecount'] = 'Course Count';
$string['vuedashboardcreateoe'] = 'Create new OE';
$string['vuedashboardgotocategory'] = 'Go to category';
$string['vuedashboardname'] = 'Name';
$string['vuedashboardnewcourse'] = 'Create new course';
$string['vuedashboardpath'] = 'Path';
$string['vueheadingmodal'] = 'Confirmation';
$string['vuenotfoundroutenotfound'] = 'Route not found';
$string['vuenotfoundtryagain'] = 'Please try later again';
$string['vuenotificationtextactionfail'] = 'Something went wrong while saving. The changes have not been made.';
$string['vuenotificationtextactionsuccess'] = 'Configuration was {$a} successfully.';
$string['vuenotificationtextunsave'] = 'There were no unsaved changes detected.';
$string['vuenotificationtitleactionfail'] = 'Configuration was not  {$a}';
$string['vuenotificationtitleactionsuccess'] = 'Configuration was {$a}';
$string['vuenotificationtitleunsave'] = 'No unsaved changes detected';
$string['waitforconfirmation'] = 'Book always only after confirmation';
$string['waitforconfirmationonwaitinglist'] = 'Confirmation only for waitinglist';
$string['waitforconfirmationselect'] = 'Book after confirmation';
$string['waitinglist'] = 'Waiting list';
$string['waitinglistconfirmed'] = 'Waitinglist confirmed';
$string['waitinglistdeleted'] = 'From waitinglist deleted';
$string['waitinglistenoughmessage'] = 'Still enough waiting list places.';
$string['waitinglistfullmessage'] = 'Waiting list full';
$string['waitinglistheader'] = 'Waiting list';
$string['waitinglistheader_desc'] = 'Here you can set how the booking waiting list should behave.';
$string['waitinglistinfotexts'] = 'Place availability display for waiting list';
$string['waitinglistinfotextsinfo'] = 'Select how place availability for the waiting list should be displayed to users.';
$string['waitinglistlowmessage'] = 'Only a few waiting list places left!';
$string['waitinglistlowpercentage'] = 'Percentage for waiting list low message';
$string['waitinglistlowpercentagedesc'] = 'If the available places on the waiting list reach or get below this percentage a waiting list low message will be shown.';
$string['waitinglistplacesplacesleft'] = ' ({$a} places left on the waiting list)';
$string['waitinglistplacesplacesoneleft'] = ' (1 place left on the waiting list)';
$string['waitinglistshowplaceonwaitinglist'] = 'Ranked waiting list';
$string['waitinglistshowplaceonwaitinglistinfo'] = 'Waiting list: Shows the exact place of the user on the waitinglist.
It\'s possible to re-rank the order of users on the waiting list manually.';
$string['waitinglistsortonlyinoption'] = 'Sort the waiting list by hand only in the booking option';
$string['waitinglistsortonlyinoption_desc'] = 'With the ranked waiting list, the rows of a waiting list can be put into a new order by drag & drop. In the Bookings tracker of a booking instance, a course or the whole site, one list contains the waiting list entries of several booking options, and a new order there changes the places on the waiting lists of the single booking options. Activate this setting to allow the manual order only in the Bookings tracker of a single booking option.';
$string['waitinglistsortonlyinoptionerror'] = 'The waiting list can only be sorted in the view of a single booking option.';
$string['waitinglisttaken'] = 'On the waiting list';
$string['waitinglistusers'] = 'Users on waiting list';
$string['waitingplacesavailable'] = 'Waiting list places available: {$a->overbookingavailable} of {$a->maxoverbooking}';
$string['waitingtext'] = 'Waiting list confirmation';
$string['waitingtextmessage'] = 'You are now on the waiting list of:
{$a->bookingdetails}
<p>##########################################</p>
Booking status: {$a->status}
Participant:   {$a->participant}
To view all your booked courses click on the following link: {$a->bookinglink}
The associated course can be found here: {$a->courselink}
';
$string['waitingtextsubject'] = 'Booking status for {$a->title} has changed';
$string['waitingtextsubjectbookingmanager'] = 'Booking status for {$a->title} has changed';
$string['waitlistheartbeatheading'] = 'Waitlist heartbeat';
$string['waitlistheartbeatheading_desc'] = 'Periodically re-checks waiting lists for a lost trigger (e.g. a crashed cron run) and self-heals them.';
$string['waitlistheartbeatinterval'] = 'Waitlist heartbeat interval';
$string['waitlistheartbeatinterval_desc'] = 'How often stalled waiting lists are re-checked and self-healed. Never runs more often than every 5 minutes, regardless of this setting.';
$string['waitlistrecycling'] = 'Waiting list after full pass-through';
$string['waitlistrecycling_help'] = 'A person who lets an offer expire is locked out of further offers for this booking option. This setting controls what happens once everyone still on the waiting list is locked out this way: "Stop" leaves them locked out permanently. "Go through again" resets those locks and offers seats to them again (in their original order), as soon as this is next checked by the waitlist heartbeat task. "Open up" leaves the freed seat open for direct booking by anyone (waiting-list or not) except those who actively declined their offer, until someone actually takes it - after which the waiting list resumes working normally for anyone joining afterwards. "Remove from waiting list when offer expires" does not wait for a full pass-through: as soon as a person\'s offer expires, they are removed from the waiting list (including an item already reserved in their shopping cart), without cancellation notifications. They can sign up again at any time and then join at the end of the waiting list. A person who actively declines an offer is always locked out permanently, regardless of this setting.';
$string['waitlistrecyclingend'] = 'Stop';
$string['waitlistrecyclingopen'] = 'Open up after full pass-through';
$string['waitlistrecyclingrecycle'] = 'Go through again';
$string['waitlistrecyclingremove'] = 'Remove from waiting list when offer expires';
$string['waitspaceavailable'] = 'Places on waiting list available';
$string['warningcustomfieldsforbiddenshortname'] = 'You cannot use the following shortname(s) for custom fields: <b>{$a}</b>.
Please choose another shortname.';
$string['warningmissingcustomfields'] = 'This Booking activity uses custom fields that are not available on this Moodle platform.
Before using this activity, the required custom fields must first be created. The following Booking custom fields are missing:';
$string['warningmissingcustomfieldscreate'] = 'Create the missing fields in {$a}.';
$string['warningonlyteachersofselectedinstances'] = 'Please note: This page is currently only showing teachers
who are teachers in one of the Booking instances selected in the
<a href="{$a}" target="_blank">global setting "allteacherspagebookinginstances"</a>.';
$string['wednesday'] = 'Wednesday';
$string['week'] = "Week";
$string['whatsnew'] = 'What\'s new?';
$string['whichview'] = 'Default view for booking options';
$string['whichviewerror'] = 'You have to include the default view in: Views to show in the booking options overview';
$string['withselected'] = 'With selected users:';
$string['wrongcompletedvalue'] = 'Wrong completed value: {$a}. It should be either 0 or 1.';
$string['wrongdataallfields'] = 'Please, fill out all fields!';
$string['wrongdateformat'] = 'Wrong date format "{$a->format}" for the value "{$a->value}".';
$string['wrongfile'] = 'Wrong file. Please choose a valid file to import.';
$string['wronggroup'] = 'Is this the wrong group?';
$string['wronggroup_help'] = 'When duplicating booking instances, it is possible that the wrong group is duplicated. Click the checkbox to recreate the group.';
$string['wronglabels'] = 'Imported CSV not containing the right labels. Column {$a} can not be imported.';
$string['wrongpagenumberforprebookingpage'] = 'Error: Wrong page number for pre-booking page.';
$string['wrongstructureofsearchparams'] = 'The structure of the search parameters is invalid.';
$string['xusersarebooked'] = '{$a} users are booked';
$string['yes'] = 'Yes';
$string['youareediting'] = 'You are editing "<b>{$a}</b>".';
$string['youareusingconfig'] = 'Your are using the following form configuration: {$a}';
$string['yourplaceonwaitinglist'] = 'You are on place {$a} on the waitinglist';
$string['yourselection'] = 'Your selection';
$string['zoommeeting'] = 'Zoom meeting';
