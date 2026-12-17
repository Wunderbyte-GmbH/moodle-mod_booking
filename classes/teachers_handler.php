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
 * Handler for managing teachers of booking options or booking optiondates.
 *
 * @package    mod_booking
 * @copyright  2022 Wunderbyte GmbH <info@wunderbyte.at>
 * @author     Bernhard Fischer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

defined('MOODLE_INTERNAL') || die();

define('MOD_BOOKING_FORM_TEACHERS', 'teachersforoption');

global $CFG;
require_once("$CFG->libdir/formslib.php");

use cache_helper;
use coding_exception;
use context_course;
use context_module;
use context_system;
use dml_exception;
use mod_booking\form\element\sortableselect;
use mod_booking\utils\wb_payment;
use moodle_exception;
use moodle_url;
use MoodleQuickForm;
use stdClass;

/**
 * Handler for managing teachers of booking options or booking optiondates.
 *
 * @package    mod_booking
 * @copyright  2022 Wunderbyte GmbH <info@wunderbyte.at>
 * @author     Bernhard Fischer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class teachers_handler {
    /** @var string Name of the form element (and of the key in the form data) that holds the order of the teachers. */
    public const FORM_TEACHERSORDER = 'teachersorder';

    /** @var int $optionid */
    public $optionid = 0;

    /**
     * Constructor.
     * @param int $optionid
     */
    public function __construct(int $optionid = 0) {
        $this->optionid = $optionid;
    }

    /**
     * Add form fields to be passed on mform.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    public function add_to_mform(MoodleQuickForm &$mform) {
        global $DB, $OUTPUT;

        $mform->addElement(
            'header',
            'bookingoptionteachers',
            '<i class="fa fa-fw fa-graduation-cap" aria-hidden="true"></i>&nbsp;' .
            get_string('teachers', 'mod_booking')
        );

        /* Important note: There is a config setting 'selectteacherswithprofilefieldonly' to define if
        list of possible teachers should be limited to those with specific value in specifc profile field */

        // We need to preload list to not only have the id, but the rendered values.

        $settings = singleton_service::get_instance_of_booking_option_settings($this->optionid);

        $list = [];
        foreach ($settings->teachers as $teacher) {
            $details = [
                'id' => $teacher->userid,
                'email' => $teacher->email,
                'firstname' => $teacher->firstname,
                'lastname' => $teacher->lastname,
            ];
            $list[$teacher->userid] =
                $OUTPUT->render_from_template(
                    'mod_booking/form-user-selector-suggestion',
                    $details
                );
        }

        $options = [
            'tags' => false,
            'multiple' => true,
            'noselectionstring' => '',
            'ajax' => 'mod_booking/form_teachers_selector',
            'valuehtmlcallback' => function ($value) {
                global $OUTPUT;
                if (empty($value)) {
                    return get_string('choose...', 'mod_booking');
                }
                $user = singleton_service::get_instance_of_user((int)$value);
                $details = [
                    'id' => $user->id ?? 0,
                    'email' => $user->email ?? '',
                    'firstname' => $user->firstname ?? '',
                    'lastname' => $user->lastname ?? '',
                ];
                return $OUTPUT->render_from_template(
                    'mod_booking/form-user-selector-suggestion',
                    $details
                );
            },
        ];
        /* Important note: Currently, all users can be added as teachers for optiondates.
        In the future, there might be a user profile field defining users which are allowed
        to be added as substitute teachers. */
        $mform->addElement(
            'autocomplete',
            'teachersforoption',
            get_string('assignteachers', 'mod_booking'),
            $list,
            $options
        );

        $mform->addHelpButton('teachersforoption', 'teachersforoption', 'mod_booking');

        if (wb_payment::pro_version_is_activated()) {
            $this->add_teachersorder_to_mform($mform, $settings->teachers);
        }

        // We only show link to teaching journal if it's an already existing booking option.
        if (!empty($this->optionid) && $this->optionid > 0) {
            $optionsettings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
            $optiondatesteachersreporturl = new moodle_url('/mod/booking/optiondates_teachers_report.php', [
                'cmid' => $optionsettings->cmid,
                'optionid' => $this->optionid,
            ]);
            $mform->addElement(
                'static',
                'info:teachersforoptiondates',
                '',
                get_string('info:teachersforoptiondates', 'mod_booking', $optiondatesteachersreporturl->out())
            );
        }
    }

    /**
     * Adds the form element to put the teachers of the booking option in an order (PRO feature).
     *
     * Only teachers that are already saved in the booking option can be ordered: the element is rendered by
     * PHP from the stored teachers and does not know what is currently chosen in the autocomplete above.
     * So with less than two saved teachers a hint is shown instead, and the order (of a duplicated option
     * or template) is passed on by a hidden field.
     *
     * @param MoodleQuickForm $mform
     * @param array $teachers the saved teachers of the booking option, in their current order
     * @return void
     */
    private function add_teachersorder_to_mform(MoodleQuickForm &$mform, array $teachers): void {
        if (count($teachers) < 2) {
            $mform->addElement('hidden', self::FORM_TEACHERSORDER);
            $mform->setType(self::FORM_TEACHERSORDER, PARAM_SEQUENCE);
            $mform->addElement(
                'static',
                'info:' . self::FORM_TEACHERSORDER,
                get_string('teachersorder', 'mod_booking'),
                get_string('teachersorder:savefirst', 'mod_booking')
            );
            return;
        }

        $options = [];
        foreach ($teachers as $teacher) {
            $options[$teacher->userid] = "$teacher->firstname $teacher->lastname";
        }
        sortableselect::register();
        $mform->addElement(
            'sortableselect',
            self::FORM_TEACHERSORDER,
            get_string('teachersorder', 'mod_booking'),
            $options,
            ['sortonly' => true]
        );
        $mform->setType(self::FORM_TEACHERSORDER, PARAM_SEQUENCE);
        $mform->addHelpButton(self::FORM_TEACHERSORDER, 'teachersorder', 'mod_booking');
    }

    /**
     * Load existing teachers into mform.
     *
     * @param MoodleQuickForm $mform reference to mform
     */
    public function instance_form_before_set_data(MoodleQuickForm &$mform) {

        if (!empty($this->optionid) && $this->optionid > 0) {
            $optionsettings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
            $teachers = $optionsettings->teachers;
            $teacherids = [];
            foreach ($teachers as $teacher) {
                $teacherids[] = $teacher->userid;
            }
            $mform->setDefaults([
                'teachersforoption' => $teacherids,
                self::FORM_TEACHERSORDER => implode(',', $teacherids),
            ]);
        }
    }

    /**
     * Load existing teachers into mform.
     *
     * @param stdClass $data reference to data
     */
    public function set_data(stdClass &$data) {

        if (empty($this->optionid) || $this->optionid < 0) {
            return;
        }

        $optionsettings = singleton_service::get_instance_of_booking_option_settings($this->optionid);
        $teacherids = [];
        foreach ($optionsettings->teachers as $teacher) {
            $teacherids[] = $teacher->userid;
        }

        if (!isset($data->{MOD_BOOKING_FORM_TEACHERS})) {
            $data->{MOD_BOOKING_FORM_TEACHERS} = $teacherids;
        }
        // The teachers are loaded in their order. As comma separated list, the value fits the sortable select
        // as well as the hidden field that passes the order on to a duplicated option.
        if (!isset($data->{self::FORM_TEACHERSORDER})) {
            $data->{self::FORM_TEACHERSORDER} = implode(',', $teacherids);
        }
    }

    /**
     * Subscribe new teachers and / or unsubscribe removed teachers from booking option.
     *
     * @param stdClass $formdata formdata
     * @param bool $doenrol true if we want to enrol teachers into course
     */
    public function save_from_form(stdClass &$formdata, bool $doenrol = true) {

        global $DB;

        // If we don't have the key here, we ignore all of this.
        if (!isset($formdata->teachersforoption)) {
            return;
        }

        // Array of teacher ids.
        $teacherids = (array)$formdata->teachersforoption;

        $optionsettings = singleton_service::get_instance_of_booking_option_settings($this->optionid);

        $oldteacherids = [];
        foreach ($optionsettings->teachers as $oldteacher) {
            $oldteacherids[] = $oldteacher->userid;
        }

        // A teacher entry can point to a user that does not exist (any more), e.g. after a restore from another
        // site or for users deleted before the user_deleted observer existed. The form loads such an entry like
        // every other teacher and submits it again, but the user can neither be enrolled nor get a role.
        // So these entries are no teachers: they are removed here and take no part in the comparison below.
        $allteacherids = array_filter(array_unique(array_merge($teacherids, $oldteacherids)));
        $orphanedteacherids = array_diff($allteacherids, self::get_existing_userids($allteacherids));
        if (!empty($orphanedteacherids)) {
            foreach (array_intersect($oldteacherids, $orphanedteacherids) as $orphanedteacherid) {
                $this->remove_orphaned_teacher((int)$orphanedteacherid);
            }
            $teacherids = array_values(array_diff($teacherids, $orphanedteacherids));
            $oldteacherids = array_values(array_diff($oldteacherids, $orphanedteacherids));
            // Whoever reads the form data after this handler gets the teachers that were really saved.
            $formdata->teachersforoption = $teacherids;
        }

        foreach ($teacherids as $newteacherid) {
            if (empty($newteacherid)) {
                continue;
            }
            $dosubscribe = true;
            if (in_array($newteacherid, $oldteacherids)) {
                // Teacher is already subscribed to booking option.
                // But we still need to check if the teacher is enrolled in the associated course.
                if (!empty($formdata->courseid) && $DB->record_exists('course', ['id' => $formdata->courseid])) {
                            // There is a course, so check if the teacher is already enrolled.
                    $coursecontext = context_course::instance($formdata->courseid);
                    if (is_enrolled($coursecontext, $newteacherid, '', true)) {
                        // Teacher is already subscribed AND enrolled to the course.
                        // We do not need to call the subscribe function.
                        $dosubscribe = false;
                    }
                }
            }
            if ($dosubscribe) {
                // It's a new teacher or the teacher was not enrolled into the course.
                if (
                    !self::subscribe_teacher_to_booking_option(
                        $newteacherid,
                        $this->optionid,
                        $optionsettings->cmid,
                        null,
                        $doenrol,
                        (int)($formdata->courseid ?? 0)
                    )
                ) {
                    // Add teacher to group not yet implemented! (Third parameter of the function).
                    throw new moodle_exception(
                        'cannotaddsubscriber',
                        'booking',
                        '',
                        null,
                        'Cannot add subscriber with id: ' . $newteacherid
                    );
                }
            }
        }

        foreach ($oldteacherids as $oldteacherid) {
            if (!in_array($oldteacherid, $teacherids)) {
                // The teacher has been removed.
                if (
                    !empty($oldteacherid)
                    && !self::unsubscribe_teacher_from_booking_option(
                        $oldteacherid,
                        $this->optionid,
                        $optionsettings->cmid
                    )
                ) {
                    throw new moodle_exception(
                        'cannotremovesubscriber',
                        'booking',
                        '',
                        null,
                        'Cannot remove subscriber with id: ' . $oldteacherid
                    );
                }
                // The removed teacher should also lose the teacher role in the linked course.
                if ($doenrol && !empty($oldteacherid) && !empty($optionsettings->cmid)) {
                    $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($optionsettings->cmid);
                    $this->remove_teacher_from_linked_course(
                        (int)$oldteacherid,
                        (int)($formdata->courseid ?? $optionsettings->courseid ?? 0),
                        (int)($bookingsettings->teacherroleid ?? 0)
                    );
                }
            }
        }

        // The order of the teachers is saved last: now the teachers of the option are up to date.
        if (isset($formdata->{self::FORM_TEACHERSORDER}) && wb_payment::pro_version_is_activated()) {
            $this->save_teachers_order(sortableselect::clean_values($formdata->{self::FORM_TEACHERSORDER}));
        }
    }

    /**
     * Returns those of the given user ids that belong to an existing user account that is not deleted.
     *
     * Enrolling a user or assigning a role (role_assign()) throws a coding_exception for every other id,
     * so code that works with stored teacher ids uses this to tell real teachers from orphaned entries.
     *
     * @param array $userids user ids to check
     * @return int[] the ids of the existing users, in no particular order
     */
    public static function get_existing_userids(array $userids): array {
        global $DB;

        $userids = array_filter(array_unique(array_map('intval', $userids)));
        if (empty($userids)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $existingids = $DB->get_fieldset_select('user', 'id', "id $insql AND deleted = 0", $params);

        return array_map('intval', $existingids);
    }

    /**
     * Removes a teacher entry of the booking option whose user does not exist or is deleted.
     *
     * Unlike unsubscribe_teacher_from_booking_option() this is a cleanup of broken data and no change of the
     * teachers: no teacher_removed event is triggered (booking rules reacting to it would try to notify a user
     * that does not exist) and nothing is unenrolled (a deleted user has no enrolments or roles left).
     * Like the user_deleted observer, it removes the user from all dates of the option, also from past ones.
     *
     * @param int $userid the user id stored in the orphaned entry
     * @return void
     */
    private function remove_orphaned_teacher(int $userid): void {
        global $DB;

        if (empty($this->optionid) || empty($userid)) {
            return;
        }

        self::remove_teacher_from_all_optiondates($this->optionid, $userid);
        $DB->delete_records('booking_teachers', ['userid' => $userid, 'optionid' => $this->optionid]);
    }

    /**
     * SQL to order teachers of a booking option: first by the position that was set in the option form,
     * then by name. Without a set order all positions are 0, so the teachers are sorted by name.
     * Every query that returns teachers for display uses it, so there is only one definition of the order.
     *
     * @param string $teacheralias alias of the table booking_teachers in the query
     * @param string $useralias alias of the table user in the query
     * @return string the expressions for ORDER BY (without the keyword)
     */
    public static function get_order_sql(string $teacheralias = 'bt', string $useralias = 'u'): string {
        return "$teacheralias.sortorder ASC, $useralias.lastname ASC, $useralias.firstname ASC";
    }

    /**
     * Saves the order of the teachers of the booking option.
     *
     * Only users that are teachers of the option get a position, other ids are ignored. Teachers that are
     * missing in the list keep their relative order and follow after the listed ones.
     * If the listed teachers already have the given order, nothing is stored.
     * If the result is the order by name, no positions are stored (all 0): the option has no order of its
     * own then, and teachers that are added later are sorted in by name again.
     *
     * @param array $orderedteacherids user ids of the teachers in the wanted order
     * @return bool true if the stored order has changed
     */
    public function save_teachers_order(array $orderedteacherids): bool {
        global $DB;

        if (empty($this->optionid) || empty($orderedteacherids)) {
            return false;
        }

        // The database sorts by name, so the result does not depend on a second (PHP) implementation of it.
        $sql = "SELECT bt.id, bt.userid, bt.sortorder
                  FROM {booking_teachers} bt
             LEFT JOIN {user} u ON u.id = bt.userid
                 WHERE bt.optionid = :optionid
              ORDER BY u.lastname ASC, u.firstname ASC, bt.id ASC";
        $records = $DB->get_records_sql($sql, ['optionid' => $this->optionid]);
        if (empty($records)) {
            return false;
        }

        $byname = array_values(array_unique(array_map(fn($record) => (int)$record->userid, $records)));

        // The current order: by position, teachers with the same position stay sorted by name (stable sort).
        $bysortorder = $records;
        usort($bysortorder, fn($a, $b) => $a->sortorder <=> $b->sortorder);
        $current = array_values(array_unique(array_map(fn($record) => (int)$record->userid, $bysortorder)));

        $wanted = array_values(array_unique(array_intersect(array_map('intval', $orderedteacherids), $byname)));

        // The form submits the order of the teachers it knew when it was rendered, also when the user did not
        // touch it. If these teachers still have this order, nothing was changed: positions are only stored
        // when the user really set an order. Otherwise a teacher added in the same form would turn the
        // order by name into a stored order, and the new teacher would end up last instead of sorted in.
        if ($wanted === array_values(array_intersect($current, $wanted))) {
            return false;
        }

        $wanted = array_merge($wanted, array_values(array_diff($current, $wanted)));

        $positions = ($wanted === $byname) ? [] : array_flip($wanted);

        $changed = false;
        foreach ($records as $record) {
            $sortorder = isset($positions[(int)$record->userid]) ? $positions[(int)$record->userid] + 1 : 0;
            if ((int)$record->sortorder !== $sortorder) {
                $DB->set_field('booking_teachers', 'sortorder', $sortorder, ['id' => $record->id]);
                $changed = true;
            }
        }

        if ($changed) {
            // The teachers are part of the cached settings of the option and of the cached tables.
            booking_option::purge_cache_for_option($this->optionid);
        }
        return $changed;
    }

    /**
     * Removes the teacher role of a removed teacher from the course linked to the booking option.
     * The user is unenrolled only if no other role is left in the course.
     * If the user is still teacher of another booking option linked to the same course, nothing happens.
     *
     * @param int $userid the removed teacher
     * @param int $courseid the course linked to the booking option
     * @param int $roleid the role teachers are enrolled with (teacherroleid of the booking instance)
     * @return void
     */
    public function remove_teacher_from_linked_course(int $userid, int $courseid, int $roleid): void {
        global $DB;

        if (empty($userid) || empty($courseid) || empty($roleid)) {
            return;
        }
        if (!$DB->record_exists('course', ['id' => $courseid])) {
            return;
        }

        // Still teacher of another booking option linked to the same course: keep the enrolment.
        $sql = "SELECT 1
                  FROM {booking_teachers} bt
                  JOIN {booking_options} bo ON bo.id = bt.optionid
                 WHERE bt.userid = :userid
                   AND bo.courseid = :courseid
                   AND bo.id <> :optionid";
        if ($DB->record_exists_sql($sql, ['userid' => $userid, 'courseid' => $courseid, 'optionid' => $this->optionid])) {
            return;
        }

        if (!enrol_is_enabled('manual') || !$enrol = enrol_get_plugin('manual')) {
            return;
        }
        $instances = $DB->get_records(
            'enrol',
            ['enrol' => 'manual', 'courseid' => $courseid, 'status' => ENROL_INSTANCE_ENABLED],
            'sortorder,id ASC'
        );
        if (empty($instances)) {
            return;
        }

        $coursecontext = context_course::instance($courseid);
        role_unassign($roleid, $userid, $coursecontext->id);

        // Only unenrol, if the user has no other role left in the course (e.g. as student).
        if (empty(get_user_roles($coursecontext, $userid, false))) {
            $instance = reset($instances); // Same instance as used in booking_option::enrol_user.
            $enrol->unenrol_user($instance, $userid);
        }
    }

    /**
     * Adds user as teacher (booking manager) to a booking option
     *
     * @param int $userid
     * @param int $optionid
     * @param int $cmid
     * @param mixed $groupid the group object or group id
     * @param bool $doenrol true if we want to enrol the teacher into the relevant course
     * @param int $courseid true if we want to enrol the teacher into the relevant course
     * @return bool true if teacher was subscribed, false if not (also when the user does not exist or is deleted)
     */
    public function subscribe_teacher_to_booking_option(
        int $userid,
        int $optionid,
        int $cmid,
        $groupid = null,
        bool $doenrol = true,
        int $courseid = 0
    ) {

        global $DB, $USER, $COURSE;

        // Only an existing user can be a teacher. Without this check, the enrolment below ends in a
        // coding_exception of role_assign() and aborts whatever the caller is doing (e.g. saving the option).
        if (empty(self::get_existing_userids([$userid]))) {
            return false;
        }

        // On template creation, we don't have a cmid, we don't want to enrol the user.
        if (!empty($cmid)) {
            $option = singleton_service::get_instance_of_booking_option($cmid, $optionid);
            // Get settings of the booking instance (do not confuse with option settings).
            $bookingsettings = singleton_service::get_instance_of_booking_settings_by_cmid($cmid);

            // Always enrol into current course with defined role.
            $teacherrole = get_config('booking', 'definedteacherrole');
            if ($teacherrole) {
                $option->enrol_user($userid, true, $teacherrole, true, $bookingsettings->course);
            }

            // Even if teacher already exists in DB, we still might want to enrol him/her into a NEW course.
            if (
                $doenrol
                && !empty($bookingsettings->teacherroleid)
            ) {
                // We enrol teacher with the type defined in settings.
                $option->enrol_user($userid, true, $bookingsettings->teacherroleid, true, $courseid);

                /* NOTE: In the future, we might need a teacher_enrolled event here (or inside enrol_user)
                which indicates that a teacher has been enrolled into a Moodle course. */
            }
        }

        if ($DB->record_exists("booking_teachers", ["userid" => $userid, "optionid" => $optionid])) {
            return true;
        }

        $newteacherrecord = new stdClass();
        $newteacherrecord->userid = $userid;
        $newteacherrecord->optionid = $optionid;
        $newteacherrecord->bookingid = $bookingsettings->id ?? 0;
        // If the teachers of the option have an order, the new teacher is added at the end.
        // Without an order all positions stay 0 and the teachers are sorted by name.
        $maxsortorder = (int)$DB->get_field('booking_teachers', 'MAX(sortorder)', ['optionid' => $optionid]);
        $newteacherrecord->sortorder = $maxsortorder > 0 ? $maxsortorder + 1 : 0;

        $inserted = $DB->insert_record("booking_teachers", $newteacherrecord);

        // When inserting a new teacher, we also need to insert the teacher for each future optiondate.
        // We do not add the teacher to optiondates in the past as they are already over.
        // If needed, the teacher can still be added manually via teachers journal.
        self::subscribe_teacher_to_all_optiondates($optionid, $userid, time());

        if (!empty($groupid)) {
            groups_add_member($groupid, $userid);
        }

        if (empty($cmid)) {
            $context = context_system::instance();
        } else {
            $context = context_module::instance($cmid);
        }

        if ($inserted) {
            $event = \mod_booking\event\teacher_added::create([
                'userid' => $USER->id, // The logged-in user.
                'relateduserid' => $userid, // This is the teacher!
                'objectid' => $optionid,
                'context' => $context,
            ]);
            $event->trigger();
        }

        return $inserted;
    }

    /**
     * Removes teacher from the subscriber list.
     *
     * @param int $userid
     * @param int $optionid
     * @param int $cmid
     * @return bool true if successful
     */
    public function unsubscribe_teacher_from_booking_option(int $userid, int $optionid, int $cmid) {
        global $DB, $USER;

        $event = \mod_booking\event\teacher_removed::create(
            ['userid' => $USER->id, 'relateduserid' => $userid, 'objectid' => $optionid,
                    'context' => context_module::instance($cmid),
            ]
        );
        $event->trigger();

        // Also delete the teacher from every optiondate in the future.
        // We do not remove the teacher from dates in the past as (s)he might have been present.
        // If needed, the entries can be removed manually via teachers journal.
        self::remove_teacher_from_all_optiondates($optionid, $userid, time());

        return ($DB->delete_records(
            'booking_teachers',
            ['userid' => $userid, 'optionid' => $optionid]
        ));
    }

    // phpcs:ignore moodle.Commenting.TodoComment.MissingInfoInline
    // TODO: take these functions out of dates_handler and use them from here instead!

    /**
     * Helper function to add a new teacher to every (currently existing)
     * optiondate of an option.
     * @param int $optionid the booking option id
     * @param int $userid the user id of the teacher
     * @param int $timestamp if supplied, the teacher will be added only to optiondates AFTER this date
     */
    public static function subscribe_teacher_to_all_optiondates(int $optionid, int $userid, int $timestamp = 0) {

        global $DB;

        if (empty($optionid) || empty($userid)) {
            debugging('Could not connect teacher to optiondates because of missing userid or optionid.');
            return;
        }

        /* 1. Get the optiondates of the option which do not have the teacher yet, with one query.
        If a timestamp was supplied, then we only add the teacher to optiondates AFTER this timestamp. */
        $params = ['optionid' => $optionid, 'userid' => $userid];
        $timestampsql = '';
        if (!empty($timestamp)) {
            $timestampsql = 'AND bod.coursestarttime >= :timestamp';
            $params['timestamp'] = $timestamp;
        }
        $optiondateids = $DB->get_fieldset_sql(
            "SELECT bod.id
               FROM {booking_optiondates} bod
          LEFT JOIN {booking_optiondates_teachers} bodt
                    ON bodt.optiondateid = bod.id AND bodt.userid = :userid
              WHERE bod.optionid = :optionid
                AND bodt.id IS NULL
                    $timestampsql
           ORDER BY bod.id",
            $params
        );
        if (empty($optiondateids)) {
            return;
        }

        // 2. Insert the teacher into booking_optiondates_teachers for all these optiondates at once.
        $newentries = [];
        foreach ($optiondateids as $optiondateid) {
            $newentries[] = (object)['optiondateid' => (int)$optiondateid, 'userid' => $userid];
        }
        $DB->insert_records('booking_optiondates_teachers', $newentries);
        cache_helper::purge_by_event('setbackcachedteachersjournal');
    }

    /**
     * Helper function to add the option's teacher(s) to a newly created optiondate.
     * @param int $optiondateid the id of the newly created optiondate
     */
    public static function subscribe_existing_teachers_to_new_optiondate(int $optiondateid) {
        global $DB;

        if (empty($optiondateid)) {
            debugging(
                'Could not subscribe existing teacher(s) to the new optiondate because of missing optiondateid.'
            );
            return;
        }

        if ($optiondate = $DB->get_record('booking_optiondates', ['id' => $optiondateid])) {
            // Get all currently set teachers of the option.
            $teachers = $DB->get_records('booking_teachers', ['optionid' => $optiondate->optionid]);
            if (!empty($teachers)) {
                foreach ($teachers as $teacher) {
                    $newentry = new stdClass();
                    $newentry->optiondateid = $optiondate->id;
                    $newentry->userid = $teacher->userid;
                    // Insert the newly created optiondate with each teacher.
                    $DB->insert_record('booking_optiondates_teachers', $newentry);
                }
                cache_helper::purge_by_event('setbackcachedteachersjournal');
            }
        }
    }

    /**
     * Helper function to remove a teacher from every (currently existing)
     * optiondate of an option.
     * @param int $optionid the booking option id
     * @param int $userid the user id of the teacher
     * @param int $timestamp if supplied, the teacher will be removed only from optiondates AFTER this date
     */
    public static function remove_teacher_from_all_optiondates(int $optionid, int $userid, int $timestamp = 0) {
        global $DB;

        if (empty($optionid) || empty($userid)) {
            throw new moodle_exception('Could not remove teacher from optiondates because of missing userid or optionid.');
        }

        // 1. Get all currently existing optiondates of the option.
        $existingoptiondates = $DB->get_records('booking_optiondates', ['optionid' => $optionid]);
        if (!empty($existingoptiondates)) {
            foreach ($existingoptiondates as $existingoptiondate) {
                // If we have a timestamp set, we only remove the teacher from optiondates AFTER this timestamp.
                if (!empty($timestamp) && $existingoptiondate->coursestarttime < $timestamp) {
                    continue;
                }

                // 2. Delete the teacher from every optiondate.
                $DB->delete_records('booking_optiondates_teachers', [
                    'optiondateid' => $existingoptiondate->id,
                    'userid' => $userid,
                ]);
            }
            cache_helper::purge_by_event('setbackcachedteachersjournal');
        }
    }

    /**
     * Helper function to remove the option's teacher(s) from a deleted optiondate.
     * @param int $optiondateid the id of the deleted optiondate
     */
    public static function remove_teachers_from_deleted_optiondate(int $optiondateid) {
        global $DB;

        // Delete all entries in booking_optiondates_teachers associated with the optiondate.
        $DB->delete_records('booking_optiondates_teachers', ['optiondateid' => $optiondateid]);

        cache_helper::purge_by_event('setbackcachedteachersjournal');
    }

    /**
     * Helper function to remove all entries in booking_optiondates_teachers
     * for a specific booking instance (by bookingid).
     * @param int $bookingid the id of the booking instance
     * @param ?int $userid (optional) teacher id - if set only entries for this teacher will be deleted
     */
    public static function delete_booking_optiondates_teachers_by_bookingid(int $bookingid, ?int $userid = null) {
        global $DB;

        if (empty($bookingid)) {
            throw new moodle_exception('Could not clear entries from booking_optiondates_teachers because of missing booking id.');
        }

        // Get all currently existing optiondates of the booking instance.
        $existingoptiondates = $DB->get_records('booking_optiondates', ['bookingid' => $bookingid], '', 'id');
        if (!empty($existingoptiondates)) {
            foreach ($existingoptiondates as $existingoptiondate) {
                if (empty($userid)) {
                    $DB->delete_records('booking_optiondates_teachers', ['optiondateid' => $existingoptiondate->id]);
                    $DB->delete_records('booking_optiondates_answers', ['optiondateid' => $existingoptiondate->id]);
                } else {
                    $DB->delete_records('booking_optiondates_teachers', [
                        'optiondateid' => $existingoptiondate->id,
                        'userid' => $userid,
                    ]);
                    $DB->delete_records('booking_optiondates_answers', [
                        'optiondateid' => $existingoptiondate->id,
                        'userid' => $userid,
                    ]);
                }
            }
            cache_helper::purge_by_event('setbackcachedteachersjournal');
        }
    }

    /**
     * Helper function to remove all entries in booking_optiondates_teachers
     * for a specific booking option (by optionid).
     * @param int $optionid the id of the booking option
     */
    public static function delete_booking_optiondates_teachers_by_optionid(int $optionid) {
        global $DB;

        if (empty($optionid)) {
            throw new moodle_exception('Could not clear entries from booking_optiondates_teachers because of missing option id.');
        }

        // Get all currently existing optiondates of the option.
        $existingoptiondates = $DB->get_records('booking_optiondates', ['optionid' => $optionid], '', 'id');
        if (!empty($existingoptiondates)) {
            foreach ($existingoptiondates as $existingoptiondate) {
                $DB->delete_records('booking_optiondates_teachers', ['optiondateid' => $existingoptiondate->id]);
            }
            cache_helper::purge_by_event('setbackcachedteachersjournal');
        }
    }

    /**
     * Get teacher ids.
     * @param stdClass $data
     * @param bool $throwerror If not finding the email should throw an error.
     * @return array|void
     * @throws coding_exception
     * @throws dml_exception
     */
    public static function get_teacherids_from_form(stdClass $data, $throwerror = false) {

        global $DB;

        if (isset($data->teacheremail)) {
            return self::get_user_ids_from_string($data->teacheremail, $throwerror);
        }
    }

    /**
     * This function can retrieve the userids from a string with either emails or usernames.
     *
     * @param string|array $users string can contain userids, emails or usernames, can also be already an array of userids
     * @param bool $email // if false, it's usernames, not usermails.
     * @param bool $throwerror If not finding the email should throw an error.
     * @return array
     */
    public static function get_user_ids_from_string($users, $email = true, $throwerror = false) {

        global $DB;

        if (empty($users)) {
            return [];
        }
        // First we explode teacheremail, there might be mulitple teachers.
        // We always use comma as separator.
        $teacheremails = array_map('strtolower', explode(',', $users)); // Convert input to lowercase.
        $column = $email ? 'LOWER(email)' : 'LOWER(username)';  // Ensure case-insensitive comparison.

        [$inorequal, $params] = $DB->get_in_or_equal($teacheremails, SQL_PARAMS_NAMED);

        $sql = "SELECT id
                FROM {user}
                WHERE " . $DB->sql_equal('suspended', 0)
                . " AND " . $DB->sql_equal('deleted', 0)
                . " AND " . $DB->sql_equal('confirmed', 1)
                . " AND $column $inorequal
        ";

        $teacherids = $DB->get_fieldset_sql($sql, $params);

        if ($throwerror && (count($teacherids) != count($teacheremails))) {
            throw new moodle_exception(
                'userswerenotfound',
                'mod_booking',
                '',
                $teacheremails,
                'The following users were not found ' . json_encode($teacheremails)
            );
        }

        return $teacherids;
    }
}
