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
 * For displaying all user bookings of a bookingoption
 *
 * @package mod_booking
 * @copyright 2022 Wunderbyte GmbH <info@wunderbyte.at>
 * @author Andraž Prinčič
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\local\bookingstracker\responses_url;
use coding_exception;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\ticket\ticket_manager;
use mod_booking\subbookings\additional_persons;
use mod_booking\bo_availability\conditions\customform;
use mod_booking\output\report_edit_bookingnotes;
use html_writer;
use moodle_url;
use stdClass;
use user_picture;
use context_module;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/tablelib.php');

/**
 * Displays all bookings for a booking option
 * @author Andraž Prinčič, David Bogner
 *
 */
class all_userbookings extends \table_sql {
    /** @var booking_option|null */
    public $bookingdata = null;

    /** @var stdClass|null */
    public $cm = null;

    /** @var int $optionid*/
    public $optionid = null;

    /** @var array of ratingoptions */
    public $ratingoptions = null;

    /**
     * Constructor
     * @param string $uniqueid
     * @param booking_option $bookingdata
     * @param mixed $cm
     * @param mixed $optionid
     * @return void
     */
    public function __construct($uniqueid, booking_option $bookingdata, $cm, $optionid) {
        parent::__construct($uniqueid);

        $this->collapsible(true);
        $this->sortable(true);
        $this->pageable(true);
        $this->bookingdata = $bookingdata;
        $this->cm = $cm;
        $this->optionid = $optionid;
        unset($this->attributes['cellspacing']);
    }

    /**
     * Set rating options
     *
     * @param array $ratingoptions
     */
    public function set_ratingoptions($ratingoptions) {
        $this->ratingoptions = $ratingoptions;
    }

    /**
     * Sort order of the table, made deterministic.
     *
     * The table is sorted by a single column, by default the first name. Rows which are equal in
     * that column - users sharing a first name are the everyday case - have no defined order:
     * PostgreSQL returns them in arbitrary order, MySQL usually in insertion order, and the order
     * may change between two page loads, which also breaks paging. The last name and the id of
     * the booking answer are therefore always appended as tie-breakers.
     *
     * Both aliases exist in every query this table is used with: {booking_answers} is always
     * joined as ba and {user} as u.
     *
     * @return string
     */
    public function get_sql_sort() {
        $sort = parent::get_sql_sort();
        $tiebreakers = 'u.lastname ASC, ba.id ASC';
        return empty($sort) ? $tiebreakers : $sort . ', ' . $tiebreakers;
    }

    /**
     * This function is called for each data row to allow processing of the username value.
     * @param object $values
     * @return string
     * @throws coding_exception
     */
    protected function col_timecreated($values) {
        if ($values->timecreated > 0) {
            return userdate($values->timecreated);
        }

        return '';
    }

    /**
     * This function is called for each data row to allow processing of the timebooked value.
     * @param object $values
     * @return string
     * @throws coding_exception
     */
    protected function col_timebooked($values) {
        if ($values->timebooked > 0) {
            return userdate($values->timebooked);
        }

        return '';
    }

    /**
     * For status column.
     * @param object $values
     * @return string
     * @throws coding_exception
     */
    protected function col_status($values) {
        $status = (int) ($values->status ?? MOD_BOOKING_PRESENCE_STATUS_NOTSET);
        if ($status === MOD_BOOKING_PRESENCE_STATUS_NOTSET) {
            return '';
        }
        // One source for the labels, so new statuses (e.g. "Checked in" set by the ticket scanner)
        // never render as an empty cell again.
        $possiblepresences = booking::get_array_of_possible_presence_statuses();
        return $possiblepresences[$status] ?? '';
    }

    /**
     * For email column.
     * @param object $values
     * @return string
     */
    protected function col_email($values) {
        return $values->email;
    }

    /**
     * Fullname column.
     * @param object $values
     * @return string
     */
    public function col_fullname($values) {
        if (empty($values->otheroptions)) {
            return html_writer::link(
                new moodle_url('/user/profile.php', ['id' => $values->userid]),
                "{$values->firstname} {$values->lastname} ({$values->username})",
                []
            );
        } else {
            return html_writer::link(
                new moodle_url('/user/profile.php', ['id' => $values->userid]),
                "{$values->firstname} {$values->lastname} ({$values->username})",
                []
            ) .
            "&nbsp;({$values->otheroptions})";
        }
    }

    /**
     * Numrec column.
     * @param object $values
     * @return mixed
     */
    protected function col_numrec($values) {
        if ($values->numrec == 0) {
            return '';
        } else {
            return $values->numrec;
        }
    }

    /**
     * Completed column.
     * @param object $values
     * @return mixed
     * @throws coding_exception
     */
    protected function col_completed($values) {
        if (!$this->is_downloading()) {
            $completed = '';
            if ($values->completed) {
                $completed = '&#x2705;';
            }
            return $completed;
        } else {
            return $values->completed;
        }
    }

    /**
     * Rating column.
     * @param object $values
     * @return string
     */
    protected function col_rating($values) {
        global $PAGE;
        $output = '';
        $renderer = $PAGE->get_renderer('mod_booking');
        if (!empty($values->rating)) {
            $output .= html_writer::tag(
                'div',
                $renderer->render($values->rating),
                ['class' => 'booking-option-rating']
            );
        }
        return $output;
    }

    /**
     * Coursestarttime column.
     * @param mixed $values
     * @return string
     * @throws coding_exception
     */
    protected function col_coursestarttime($values) {
        $slotdata = slot_answer::get_slot_data($values);
        if (!empty($slotdata['slots']) && is_array($slotdata['slots'])) {
            $firstslot = reset($slotdata['slots']);
            if (is_array($firstslot) && !empty($firstslot['start'])) {
                return userdate((int)$firstslot['start'], get_string('strftimedatetime', 'langconfig'));
            }
        }

        if ($values->coursestarttime == 0) {
            return '';
        } else {
            return userdate($values->coursestarttime, get_string('strftimedatetime', 'langconfig'));
        }
    }

    /**
     * Courseendtimecolumn.
     * @param object $values
     * @return string
     * @throws coding_exception
     */
    protected function col_courseendtime($values) {
        $slotdata = slot_answer::get_slot_data($values);
        if (!empty($slotdata['slots']) && is_array($slotdata['slots'])) {
            $lastslot = end($slotdata['slots']);
            if (is_array($lastslot) && !empty($lastslot['end'])) {
                return userdate((int)$lastslot['end'], get_string('strftimedatetime', 'langconfig'));
            }
        }

        if ($values->courseendtime == 0) {
            return '';
        } else {
            return userdate($values->courseendtime, get_string('strftimedatetime', 'langconfig'));
        }
    }

    /**
     * Column for number of booked slots.
     *
     * @param object $values
     * @return string
     */
    protected function col_slotnumslots($values): string {
        return slot_answer::render_numslots($values);
    }

    /**
     * Column for slot start time.
     *
     * @param object $values
     * @return string
     */
    protected function col_slotstarttime($values): string {
        return slot_answer::render_starttime($values);
    }

    /**
     * Column for slot end time.
     *
     * @param object $values
     * @return string
     */
    protected function col_slotendtime($values): string {
        return slot_answer::render_endtime($values);
    }

    /**
     * Column for assigned teachers from slot JSON.
     *
     * @param object $values
     * @return string
     */
    protected function col_slotteachers($values): string {
        return slot_answer::render_teachers($values);
    }

    /**
     * Column for slot price paid from slot JSON.
     *
     * @param object $values
     * @return string
     */
    protected function col_slotprice($values): string {
        return slot_answer::render_price($values);
    }

    /**
     * Column for the persons the user has booked with the additional person subbookings of the option.
     *
     * @param object $values
     * @return string
     */
    protected function col_additionalpersons($values): string {
        return additional_persons::render((int)$values->optionid, (int)$values->userid, $this->is_downloading());
    }

    /**
     * Column for move slot action.
     *
     * @param object $values
     * @return string
     */
    protected function col_moveslot($values): string {
        if (empty($this->cm)) {
            return '';
        }

        $context = context_module::instance($this->cm->id);
        $canmoveslots = has_capability('mod/booking:moveslots', $context)
            || has_capability('mod/booking:updatebooking', $context);
        if (!$canmoveslots) {
            return '';
        }

        $slotdata = slot_answer::get_slot_data($values);
        if (empty($slotdata)) {
            return '';
        }

        $url = new moodle_url('/mod/booking/moveslot.php', [
            'id' => $this->cm->id,
            'optionid' => $values->optionid,
            'baid' => $values->id,
        ]);

        return html_writer::link($url, get_string('slot_move_action', 'mod_booking'));
    }

    /**
     * Waitinglist column.
     * @param object $values
     * @return mixed
     * @throws coding_exception
     */
    protected function col_waitinglist($values) {
        if ($this->is_downloading()) {
            return $values->waitinglist;
        }

        $completed = '&nbsp;';

        if ($values->waitinglist) {
            $completed = '&#x2713;';
        }

        return $completed;
    }

    /**
     * City column.
     * @param object $values
     * @return mixed
     * @throws coding_exception
     */
    protected function col_city($values): string {
        return format_string($values->city);
    }

    /**
     * Selected column.
     * @param object $values
     * @return string
     * @throws coding_exception
     */
    protected function col_selected($values): string {
        if (!$this->is_downloading()) {
            if ($values->optionid != $this->optionid) {
                $settings = singleton_service::get_instance_of_booking_option_settings($values->optionid);
                $values->cmid = $settings->cmid;
                $values->text = $settings->text;
                $values->url = responses_url::for_option((int) $values->cmid, (int) $values->optionid);
                return get_string('sharedplacenoselect', 'mod_booking', $values);
            }

            $userlabel = fullname($values);
            return '<input id="check' . $values->id .
                     '" type="checkbox" class="usercheckbox" name="user[][' . $values->userid .
                     ']" value="' . $values->userid . '" aria-label="' .
                     s(get_string('selectuser', 'mod_booking')) . '" />';
        } else {
            return '';
        }
    }

    /**
     * Notes column.
     * @param object $values
     * @return mixed
     * @throws coding_exception
     */
    protected function col_notes($values) {
        global $PAGE;
        if ($this->is_downloading()) {
            return $values->notes;
        }
        $data = [];
        $data['baid'] = $values->id;
        $data['note'] = $values->notes;
        $data['editable'] = true;
        $renderer = $PAGE->get_renderer('mod_booking');
        $renderednote = new report_edit_bookingnotes($data);
        return $renderer->render($renderednote);
    }

    /**
     * Returns link that was generated as enrollink.
     *
     * @param object $values
     *
     * @return string
     *
     */
    public function col_enrollink($values): string {
        // When downloading, the booking answer id is selected as "uniqueid" instead of "id".
        $baid = $values->id ?? $values->uniqueid ?? 0;
        $erlid = empty($baid) ? "" : (enrollink::get_erlid_from_baid((int)$baid) ?? "");
        if (empty($erlid)) {
            // The user did not create a bundle - check if the user created or used an enrollink for this option.
            $erlid = enrollink::get_erlid_for_user((int)$values->userid, (int)$values->optionid);
        }
        if (empty($erlid)) {
            return "";
        }
        if ($this->is_downloading()) {
            $url = new moodle_url('/mod/booking/enrollink.php', ['erlid' => $erlid]);
            return $url->out(false);
        }
        return \mod_booking\enrollink::create_enrollink($erlid);
    }

    /**
     * Returns the user from whom the enrollink was received (with link to the user profile).
     *
     * @param object $values
     *
     * @return string
     *
     */
    public function col_enrollinkreceivedfrom($values): string {
        return enrollink::render_enrollink_received_from(
            (int)$values->userid,
            (int)$values->optionid,
            !$this->is_downloading()
        );
    }

    /**
     * Renders image of user.
     *
     * @param object $values
     *
     * @return string
     *
     */
    public function col_userpic($values): string {
        global $PAGE;
        $user = singleton_service::get_instance_of_user($values->userid);
        $userpic = new user_picture($user);
        $userpic->size = 200;
        $userpictureurl = $userpic->get_url($PAGE);
        return html_writer::img(
            $userpictureurl,
            "link",
            ['height' => 100]
        );
    }

    /**
     * Renders image of user.
     *
     * @param object $values
     *
     * @return string
     *
     */
    public function col_indexnumber($values): string {
        $optionid = $values->optionid;
        return singleton_service::get_index_number($this->uniqueid . $optionid, $values->id);
    }

    /**
     * This function is called for each data row to allow processing of columns which do not have a *_cols function.
     * @param mixed $colname
     * @param mixed $value
     * @return string|void
     * @throws coding_exception
     */
    public function other_cols($colname, $value) {
        if (substr($colname, 0, 4) === "cust") {
            $tmp = explode('|', $value->{$colname} ?? '');

            if (!$tmp) {
                return '';
            }

            if (count($tmp) == 2) {
                if ($tmp[0] == 'datetime') {
                    return userdate($tmp[1], get_string('strftimedate', 'langconfig'));
                } else {
                    return format_string($tmp[1]);
                }
            } else {
                return '';
            }
        } else if (substr($colname, 0, 10) === "formfield_") {
            $settings = singleton_service::get_instance_of_booking_option_settings((int)$value->optionid);
            $ba = singleton_service::get_instance_of_booking_answers($settings);
            $usersonlist = $ba->get_usersonlist();
            $usersonwaitinglist = $ba->get_usersonwaitinglist();

            if (
                $answer = $usersonlist[(int)$value->userid]
                ?? $usersonwaitinglist[(int)$value->userid]
                ?? false
            ) {
                [$prefix, $counter] = explode('_', $colname);

                $customformvalue = customform::get_customform_field_value($settings, $answer, (int)$counter);
                if ($customformvalue !== null) {
                    return format_string($customformvalue);
                }
            }
            return '';
        }
    }

    /**
     *
     * {@inheritDoc}
     * @see \flexible_table::wrap_html_start()
     */
    public function wrap_html_start() {
        echo '<form method="post" id="studentsform">' . "\n";
        $ratingoptions = $this->ratingoptions;
        if (!empty($ratingoptions)) {
            foreach ($ratingoptions as $name => $value) {
                $attributes = ['type' => 'hidden', 'class' => 'ratinginput', 'name' => $name, 'value' => $value];
                echo html_writer::empty_tag('input', $attributes);
            }
        }
    }

    /**
     *
     * {@inheritDoc}
     * @see \flexible_table::wrap_html_finish()
     */
    public function wrap_html_finish() {
        global $DB;
        echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
        if (
            !$this->bookingdata->booking->settings->autoenrol &&
                 has_capability('mod/booking:communicate', \context_module::instance($this->cm->id)) &&
                 $this->bookingdata->option->courseid > 0
        ) {
            echo '<div class="singlebutton">' .
                '<input type="submit" class="btn btn-secondary btn-sm" name="subscribetocourse" value="' .
                get_string('subscribetocourse', 'booking') . '" /></div>';
        }

        if (has_capability('mod/booking:deleteresponses', \context_module::instance($this->cm->id))) {
            echo '<div class="singlebutton"><input type="submit" class="btn btn-danger btn-sm" name="deleteusers" value="' .
                get_string('booking:deleteresponses', 'booking') . '" /></div>';
            if ($this->bookingdata->booking->settings->completionmodule > 0) {
                $result = $DB->get_record_sql(
                    'SELECT cm.id, cm.course, cm.module, cm.instance, m.name
                FROM {course_modules} cm LEFT JOIN {modules} m ON m.id = cm.module WHERE cm.id = ?',
                    [$this->bookingdata->booking->settings->completionmodule]
                );
                if ($result) {
                    $dynamicactivitymodulesdata = $DB->get_record(
                        $result->name,
                        ['id' => $result->instance]
                    );
                    echo '<div class="singlebutton">' .
                        '<input type="submit" class="btn btn-danger btn-sm" name="deleteusersactivitycompletion" value="' .
                        get_string(
                            'deleteresponsesactivitycompletion',
                            'booking',
                            $dynamicactivitymodulesdata->name
                        ) . '" /></div>';
                }
            }
        }

        if (has_capability('mod/booking:communicate', \context_module::instance($this->cm->id))) {
            // PHP 8.1 compatibility with extra safety if poolurl has changed outside option form.
            $pollurl = '';
            if (!empty($this->bookingdata->option->pollurl)) {
                $pollurl = trim($this->bookingdata->option->pollurl);
            }
            if (!empty($pollurl)) {
                echo '<div class="singlebutton"><input type="submit" class="btn btn-primary btn-sm" name="sendpollurl" value="' .
                         get_string('booking:sendpollurl', 'booking') . '" /></div>';
            }
            echo '<div class="singlebutton"><input type="submit" class="btn btn-primary btn-sm" name="sendreminderemail" value="' .
                     get_string('sendreminderemail', 'booking') . '" /></div>';
            echo '<div class="singlebutton"><input type="submit" class="btn btn-primary btn-sm" name="sendcustommsg" value="' .
                     get_string('sendcustommsg', 'booking') . '" /></div>';
        }

        if (
            booking_check_if_teacher($this->bookingdata->option) ||
                 has_capability(
                     'mod/booking:updatebooking',
                     \context_module::instance($this->cm->id)
                 )
        ) {
                            $course = $DB->get_record('course', ['id' => $this->bookingdata->booking->settings->course]);
            if (strpos($this->bookingdata->booking->settings->responsesfields, 'completed') !== false) {
                echo '<div class="singlebutton">' .
                '<input type="submit"  class="btn btn-success btn-sm" name="activitycompletion" value="' .
                (empty($this->bookingdata->booking->settings->btncacname) ? get_string(
                    'confirmoptioncompletion',
                    'booking'
                ) : $this->bookingdata->booking->settings->btncacname) .
                '" /></div>';
            }

            // Output rating button.
            if (
                has_capability('moodle/rating:rate', \context_module::instance($this->cm->id)) &&
                     $this->bookingdata->booking->settings->assessed != 0
            ) {
                $ratingbutton = '<div class="singlebutton">' . html_writer::start_tag('span', ['class' => "ratingsubmit"]);
                $attributes = ['type' => 'submit',
                    'class' => 'postratingmenusubmit btn btn-secondary btn-sm',
                    'id' => 'postratingsubmit',
                    'name' => 'postratingsubmit',
                    'value' => s(get_string('rate', 'rating')),
                ];
                $ratingbutton .= html_writer::empty_tag('input', $attributes);
                $ratingbutton .= html_writer::end_span() . '</div>';
                echo $ratingbutton;
            }

            // Output transfer users to other option.
            if (
                has_capability('mod/booking:bookforothers', \context_module::instance($this->cm->id)) &&
                (has_capability('mod/booking:subscribeusers', \context_module::instance($this->cm->id)) ||
                booking_check_if_teacher($this->bookingdata->option))
            ) {
                if (
                    has_capability(
                        'mod/booking:subscribeusers',
                        \context_module::instance($this->cm->id)
                    )
                ) {
                            $optionids = \mod_booking\booking::get_all_optionids($this->bookingdata->booking->id);
                } else {
                    $optionids = \mod_booking\booking::get_all_optionids_of_teacher($this->bookingdata->booking->id);
                }
                $optionids = array_values(array_diff($optionids, [$this->optionid]));
                if (!empty($optionids)) {
                    [$insql, $inparams] = $DB->get_in_or_equal($optionids);
                    $options = $DB->get_records_select(
                        'booking_options',
                        "id {$insql}",
                        $inparams,
                        '',
                        'id,text,coursestarttime,location'
                    );
                    $transferto = [];
                    foreach ($options as $key => $value) {
                        $string = [];
                        $string[] = $value->text;
                        if ($value->coursestarttime != 0) {
                            $string[] = userdate($value->coursestarttime);
                        }
                        if ($value->location != '') {
                            $string[] = $value->location;
                        }
                        $transferto[$value->id] = implode(', ', $string);
                    }
                    $optionbutton = '<div class="singlebutton">' . \html_writer::start_tag(
                        'span',
                        ['class' => "transfersubmit"]
                    );
                    echo \html_writer::div(get_string('transferheading', 'mod_booking'), 'mt-2');
                    echo $dropdown = \html_writer::select(
                        $transferto,
                        'transferoption',
                        '',
                        null,
                        ['aria-label' => get_string('transferheading', 'mod_booking')]
                    );
                    $attributes = ['type' => 'submit',
                        'class' => 'transfersubmit btn btn-secondary btn-sm',
                        'id' => 'transfersubmit',
                        'name' => 'transfersubmit',
                        'value' => s(get_string('transfer', 'mod_booking')),
                    ];
                    $optionbutton .= html_writer::empty_tag('input', $attributes);
                    $optionbutton .= html_writer::end_span() . '</div>';
                    echo $optionbutton;
                }
            }

            if ($this->bookingdata->booking->settings->numgenerator) {
                echo '<div class="singlebutton">' .
                    '<input type="submit" class="btn btn-secondary btn-sm" name="generaterecnum" value="' .
                    get_string('generaterecnum', 'booking') . '" onclick="return confirm(\'' .
                    get_string('generaterecnumareyousure', 'booking') . '\')"/></div>';
            }

            $connectedbooking = $DB->get_record(
                "booking",
                ['conectedbooking' => $this->bookingdata->booking->settings->id],
                'id',
                IGNORE_MULTIPLE
            );

            if ($connectedbooking) {
                $nolimits = $DB->get_records_sql(
                    "SELECT bo.*, b.text
                        FROM {booking_other} bo
                        LEFT JOIN {booking_options} b ON b.id = bo.optionid
                        WHERE b.bookingid = ?",
                    [$connectedbooking->id]
                );

                if (!$nolimits) {
                    $result = $DB->get_records_select(
                        "booking_options",
                        "bookingid = {$connectedbooking->id} AND id <> {$this->optionid}",
                        null,
                        'text ASC',
                        'id, text'
                    );

                    $options = [];

                    foreach ($result as $value) {
                        $options[$value->id] = $value->text;
                    }

                    echo "<br>";

                    echo html_writer::select($options, 'selectoptionid', '');

                    $label = (empty(
                        $this->bookingdata->booking->settings->booktootherbooking
                    ) ? get_string(
                        'booktootherbooking',
                        'booking'
                    ) : $this->bookingdata->booking->settings->booktootherbooking);

                    echo '<div class="singlebutton">' .
                        '<input type="submit" class="btn btn-secondary btn-sm" name="booktootherbooking" value="' .
                             $label . '" /></div>';
                } else {
                    $alllimits = $DB->get_records_sql(
                        "SELECT bo.*, b.text
                        FROM {booking_other} bo
                        LEFT JOIN {booking_options} b ON b.id = bo.optionid
                        WHERE b.bookingid = ? AND bo.otheroptionid = ?",
                        [$connectedbooking->id, $this->optionid]
                    );

                    if ($alllimits) {
                        $options = [];

                        foreach ($alllimits as $value) {
                            $options[$value->optionid] = $value->text;
                        }

                        echo "<br>";

                        echo html_writer::select($options, 'selectoptionid', '');

                        $label = (empty(
                            $this->bookingdata->booking->settings->booktootherbooking
                        ) ? get_string(
                            'booktootherbooking',
                            'booking'
                        ) : $this->bookingdata->booking->settings->booktootherbooking);

                        echo '<div class="singlebutton">' .
                            '<input type="submit" class="btn btn-warning btn-sm" name="booktootherbooking" value="' .
                            $label . '" /></div>';
                    }
                }
            }

            // Change presence status.
            // Status order: Unknown, Attending, Complete, Incomplete, No Show, and Failed.
            echo "<br>";
            echo html_writer::select(
                booking::get_possible_presences(false),
                'selectpresencestatus',
                '',
                ['' => 'choosedots'],
                [
                    'class' => 'mt-3',
                    'aria-label' => get_string('selectpresencestatus', 'booking'),
                ]
            );

            echo '<div class="singlebutton ms-2">' .
                '<input type="submit" class="btn btn-success btn-sm mt-3" name="changepresencestatus" value="' .
                get_string('confirmpresence', 'booking') . '" /></div>';
        }

        echo '</form>';

        echo '<hr>';
    }
    /**
     * Return certificate issues for the current row, using SQL fallback if aggregated JSON is invalid.
     *
     * @param stdClass $values
     * @return array
     */
    private function get_certificates_for_row(stdClass $values): array {
        global $DB;

        if (!empty($values->certificate)) {
            $decoded = json_decode($values->certificate);
            if (is_array($decoded)) {
                return $decoded;
            }
            if (is_object($decoded)) {
                return (array)$decoded;
            }
        }

        if (empty($values->userid) || empty($values->optionid)) {
            return [];
        }

        $params = [
            'userid' => (int)$values->userid,
            'optionid' => (int)$values->optionid,
        ];
        $databasetype = $DB->get_dbfamily();

        switch ($databasetype) {
            case 'postgres':
                $sql = "
                    SELECT id, code, expires, timecreated
                      FROM {tool_certificate_issues}
                     WHERE userid = :userid
                       AND (data::jsonb ->> 'bookingoptionid') ~ '^[0-9]+$'
                       AND (data::jsonb ->> 'bookingoptionid')::int = :optionid
                     ORDER BY timecreated, id
                ";
                break;
            case 'mysql':
                $sql = "
                    SELECT id, code, expires, timecreated
                      FROM {tool_certificate_issues}
                     WHERE userid = :userid
                       AND CAST(JSON_UNQUOTE(JSON_EXTRACT(data, '$.bookingoptionid')) AS UNSIGNED) = :optionid
                     ORDER BY timecreated, id
                ";
                break;
            default:
                return [];
        }

        return array_values($DB->get_records_sql($sql, $params));
    }

    /**
     * Column for the entry ticket download button of the participant.
     *
     * @param stdClass $values
     *
     * @return string
     */
    public function col_ticket(stdClass $values): string {
        if (!\mod_booking\local\ticket\ticket_manager::is_enabled() || empty($values->userid)) {
            return '';
        }
        $optionid = (int) ($values->optionid ?? $this->optionid ?? 0);
        $ticket = ticket_manager::find_valid_ticket($optionid, (int) $values->userid);
        return ticket_manager::render_download_button($ticket);
    }

    /**
     * Column for latest Certificate.
     *
     * @param stdClass $values
     *
     * @return string
     *
     */
    public function col_certificate(stdClass $values) {
        $checkmark = '&#x2705; ';
        $cross = '&#x274C; ';
        $now = time();

        $certificates = $this->get_certificates_for_row($values);
        if (empty($certificates)) {
            return "";
        }

        $expiredates = [];
        $timecreated = [];
        $code = [];
        foreach ($certificates as $cert) {
            $expiredates[] = $cert->expires;
            $timecreated[] = $cert->timecreated;
            $code[] = $cert->code;
        }

        if (empty($timecreated) || empty($code)) {
            return "";
        }

        $lastexpiredate = end($expiredates);
        $lasttimecreated = end($timecreated);
        $lastcode = end($code);

        if (empty($lastexpiredate)) {
            $text = get_string('certificatewithoutexpiration', 'mod_booking');
        } else {
            $dateformatted = userdate($lastexpiredate);
            $text = get_string('certificatewithexpiration', 'mod_booking', $dateformatted);
        }
        $statusicon = ($now < $lastexpiredate) ? $checkmark : $cross;
        $url = new moodle_url("/pluginfile.php/1/tool_certificate/issues/{$lasttimecreated}/{$lastcode}.pdf");
        $output = $statusicon . html_writer::link($url, $text, ['target' => '_blank']);
        return $output;
    }

    /**
     * Column for all Certificates in the Bookingoption for a user.
     *
     * @param stdClass $values
     *
     * @return string
     *
     */
    public function col_allusercertificates(stdClass $values) {
        global $OUTPUT;
        static $id = 1;
        $certificates = $this->get_certificates_for_row($values);
        if (empty($certificates)) {
            return "";
        }
        $certdata = [];
        $fullname = "{$values->firstname} {$values->lastname}";

        foreach ($certificates as $cert) {
            $timecreated = $cert->timecreated;
            $code = $cert->code;
            $url = new moodle_url("/pluginfile.php/1/tool_certificate/issues/{$timecreated}/{$code}.pdf");
            $certdata[] = [
                'code' => $code,
                'timecreated' => userdate($timecreated),
                'expires' => !empty($cert->expires) ? userdate($cert->expires)
                    : get_string('certificatewithoutexpiration', 'mod_booking'),
                'url' => $url,
            ];
        }
        $data = [
            'title' => get_string('certificatemodalheader', 'mod_booking', $fullname),
            'certificates' => $certdata,
            'id' => $id,
        ];
        $id++;
        return $OUTPUT->render_from_template('mod_booking/report/allusercertificate_modal', $data);
    }
    /**
     * Column for completed date.
     *
     * @param stdClass $values
     *
     * @return string
     *
     */
    public function col_completeddate(stdClass $values) {
        if (isset($values->completeddate)) {
            return userdate($values->completeddate);
        }
        return '';
    }
}
