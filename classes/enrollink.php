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

namespace mod_booking;

use context_course;
use context_module;
use html_writer;
use mod_booking\bo_availability\bo_info;
use mod_booking\bo_availability\conditions\customform;
use mod_booking\event\enrollink_triggered;
use mod_booking\local\connectedcourse;
use mod_booking\local\customform\customform_places;
use mod_booking\local\mobile\slotbookingstore;
use mod_booking\local\slotbooking\slot_answer;
use mod_booking\local\slotbooking\slot_availability;
use moodle_url;
use stdClass;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/calendar/lib.php');
// Needed for the MOD_BOOKING_STATUSPARAM_* constants: entry points like the
// local_shopping_cart cancel web service reach this class without lib.php loaded.
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Deal with elective
 * @package mod_booking
 * @copyright 2024 Magdalena Holczik <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrollink {
    /** @var static $instances  */
    private static $instances = [];

    /** @var object $bundle  */
    public $bundle = [];

    /** @var array itemsconsumed  */
    public $itemsconsumed = [];

    /** @var int freeseats  */
    public $freeseats = 0;

    /** @var string erlid  */
    public $erlid = 0;

    /** @var int errorinfo  */
    public $errorinfo = 0;

    /** @var array<string, bool> whether the buyer of a bundle manages the bookings of its users, keyed by erlid */
    private static $managedbybuyer = [];

    /**
     * Get the singleton instance.
     *
     * @param string $erlid
     * @return enrollink
     */
    public static function get_instance(string $erlid): ?self {
        if (!isset(self::$instances[$erlid])) {
            self::$instances[$erlid] = new self($erlid);
        }
        return self::$instances[$erlid];
    }

    /**
     * Private constructor to prevent direct instantiation.
     *
     * @param string $erlid
     */
    private function __construct(string $erlid) {
        $this->set_values($erlid);
    }

    /**
     * Destroys the singleton entirely.
     *
     * @return bool
     */
    public static function destroy_instances() {
        self::$instances = [];
        self::$managedbybuyer = [];
        return true;
    }

    /**
     * Set values.
     *
     * @param string $erlid
     * @return void
     */
    private function set_values(string $erlid): void {
        global $DB;

        $this->erlid = $erlid;
        try {
            $this->bundle = $DB->get_record('booking_enrollink_bundles', ['erlid' => $erlid], '*', MUST_EXIST);
            $this->itemsconsumed = $DB->get_records('booking_enrollink_items', ['erlid' => $erlid, 'consumed' => 1]);
            $this->freeseats = $this->bundle->places - count($this->itemsconsumed);
        } catch (\Exception $e) {
            $this->erlid = false;
            $this->errorinfo = MOD_BOOKING_AUTOENROL_STATUS_LINK_NOT_VALID;
        }
    }

    /**
     * Number of free places.
     *
     * @return int
     *
     */
    public function free_places_left(): int {
        if ($this->freeseats > 0) {
            return $this->freeseats;
        } else {
            return 0;
        }
    }

    /**
     * Context of booking instance.
     *
     * @return int
     *
     */
    public function get_bo_contextid(): int {
        $optionid = $this->bundle->optionid;
        $bosettings = singleton_service::get_instance_of_booking_by_optionid($optionid);
        return $bosettings->cmid ?? 0;
    }

    /**
     * Enrol the user to the given courseid.
     *
     * @param int $userid
     *
     * @return int
     *
     */
    public function enrol_user(int $userid): int {

        if (!empty($block = $this->enrolment_blocking())) {
            return $block;
        }

        // A logout state must not trigger enrolment side effects.
        if (!isloggedin()) {
            return MOD_BOOKING_AUTOENROL_STATUS_EXCEPTION;
        }

        if (isguestuser()) {
            return MOD_BOOKING_AUTOENROL_STATUS_LOGGED_IN_AS_GUEST;
        }

        $cmid = $this->get_bo_contextid();
        $bo = singleton_service::get_instance_of_booking_option($cmid, $this->bundle->optionid);
        $settings = singleton_service::get_instance_of_booking_option_settings($bo->id);
        if ($this->is_booked_in_option($userid, $settings)) {
            return MOD_BOOKING_AUTOENROL_STATUS_ALREADY_ENROLLED;
        }

        return $this->book_with_place($userid, $bo, $settings, $cmid);
    }

    /**
     * Books the given users with places of this bundle, all of them or none.
     *
     * The users do not open the link themselves: the code that calls this is responsible for the
     * right to book them (e.g. the booking form element that named them has checked it). On a slot
     * booking option every user gets the slots and teachers of the buyer. The bookings run in one
     * transaction, so a user who cannot be booked rolls back the users booked before; the places
     * then stay with the buyer. Inside a transaction that is open already, only the checks before
     * the first booking protect against a partial result.
     *
     * @param int[] $userids
     * @return bool true if all users are booked
     */
    public function enrol_users(array $userids): bool {
        global $DB;

        $userids = array_values(array_unique(array_filter(array_map('intval', $userids))));
        if (empty($userids)) {
            return true;
        }
        if (!empty($this->enrolment_blocking()) || count($userids) > $this->free_places_left()) {
            return false;
        }

        $cmid = $this->get_bo_contextid();
        $bo = singleton_service::get_instance_of_booking_option($cmid, $this->bundle->optionid);
        $settings = singleton_service::get_instance_of_booking_option_settings($bo->id);
        foreach ($userids as $userid) {
            if ($this->is_booked_in_option($userid, $settings)) {
                return false;
            }
        }

        $transaction = $DB->is_transaction_started() ? null : $DB->start_delegated_transaction();
        try {
            foreach ($userids as $userid) {
                $status = $this->book_with_place($userid, $bo, $settings, $cmid);
                if (!in_array($status, [MOD_BOOKING_AUTOENROL_STATUS_SUCCESS, MOD_BOOKING_AUTOENROL_STATUS_WAITINGLIST], true)) {
                    throw new \moodle_exception('enrollink:' . $status, 'mod_booking');
                }
            }
            if ($transaction) {
                $transaction->allow_commit();
            }
            $success = true;
        } catch (\Throwable $e) {
            if ($transaction) {
                try {
                    $transaction->rollback($e);
                } catch (\Throwable $rethrown) {
                    // The rollback throws the exception again; the result is reported as false.
                    unset($rethrown);
                }
            }
            $success = false;
        }

        // The request caches may hold bookings that were rolled back, or miss the new ones.
        $optionid = (int)$settings->id;
        self::destroy_instances();
        singleton_service::destroy_booking_answers($optionid);
        booking_option::purge_cache_for_answers($optionid);
        slot_availability::clear_request_cache($optionid);
        $this->set_values($this->erlid);

        return $success;
    }

    /**
     * Whether the user has a booking answer for the option already.
     *
     * @param int $userid
     * @param booking_option_settings $settings
     * @return bool
     */
    private function is_booked_in_option(int $userid, booking_option_settings $settings): bool {
        $ba = singleton_service::get_instance_of_booking_answers($settings);
        return array_key_exists($userid, $ba->get_users());
    }

    /**
     * Books the user with a place of this bundle.
     *
     * @param int $userid
     * @param booking_option $bo
     * @param booking_option_settings $settings
     * @param int $cmid
     * @return int one of the MOD_BOOKING_AUTOENROL_STATUS_* constants
     */
    private function book_with_place(int $userid, booking_option $bo, booking_option_settings $settings, int $cmid): int {
        // On a slot booking option the buyer chose the slots. They are handed on with the place.
        $isslotoption = !empty($settings->slotconfig);
        if ($isslotoption && !$this->hand_on_slots($userid, (int)$settings->id)) {
            return MOD_BOOKING_AUTOENROL_STATUS_BLOCKED_BY_CONDITION;
        }

        try {
            $user = singleton_service::get_instance_of_user($userid);
            $booking = singleton_service::get_instance_of_booking_by_cmid($cmid);
            if (empty($user) || empty($booking)) {
                return MOD_BOOKING_AUTOENROL_STATUS_EXCEPTION;
            }
            // Enrol to bookingoption and reduce places in bookinganswer.
            $result = $bo->user_submit_response(
                $user,
                $booking->id,
                1,
                MOD_BOOKING_BO_SUBMIT_STATUS_AUTOENROL,
                MOD_BOOKING_VERIFIED,
                $this->erlid
            );
            if ($result === false) {
                return MOD_BOOKING_AUTOENROL_STATUS_BLOCKED_BY_CONDITION;
            }
            // Change answer if user was enrolled only to waitinglist.
            if ($this->enrolmentstatus_waitinglist($bo->settings)) {
                $courseenrolmentstatus = MOD_BOOKING_AUTOENROL_STATUS_WAITINGLIST;
            } else {
                $courseenrolmentstatus = MOD_BOOKING_AUTOENROL_STATUS_SUCCESS;
            }
        } catch (\Exception $e) {
            $courseenrolmentstatus = MOD_BOOKING_AUTOENROL_STATUS_EXCEPTION;
        } finally {
            if ($isslotoption) {
                // The slots are on the booking answer now, or the booking did not happen.
                slot_availability::set_handover_answer((int)$settings->id, 0);
                (new slotbookingstore($userid, (int)$settings->id))->delete_slotbooking_data();
            }
        }
        return $courseenrolmentstatus;
    }

    /**
     * Hands the slots of the booking answer this bundle was bought with on to the given user.
     *
     * The slots and their teachers become the slot selection of the user, and the answer is marked
     * as handing a place on, so its seat does not count against the user who receives it. Neither
     * it nor the answers of the users who got a place of this bundle before make the teachers busy.
     * enrol_user() removes both again once the booking is through.
     *
     * @param int $userid the user receiving a place
     * @param int $optionid
     * @return bool false if the bundle has no booking answer with slots to hand on
     */
    private function hand_on_slots(int $userid, int $optionid): bool {
        global $DB;

        if (empty($this->bundle->baid)) {
            return false;
        }
        $answer = $DB->get_record('booking_answers', ['id' => $this->bundle->baid, 'optionid' => $optionid]);
        $slotdata = $answer ? slot_answer::get_slot_data($answer) : null;
        if (empty($slotdata['slots']) || !is_array($slotdata['slots'])) {
            return false;
        }

        $keys = [];
        foreach ($slotdata['slots'] as $slot) {
            $keys[] = (int)$slot['start'] . ':' . (int)$slot['end'];
        }
        $teachers = [];
        foreach ($slotdata['teachers_per_slot'] ?? [] as $entry) {
            if (!empty($entry['teachers'])) {
                $teachers[(int)$entry['start'] . ':' . (int)$entry['end']] = array_map('intval', $entry['teachers']);
            }
        }

        $store = new slotbookingstore($userid, $optionid);
        $store->set_slotbooking_data((object)[
            'slot_selection' => implode(',', $keys),
            'slot_teacher_selection' => json_encode($teachers),
        ]);

        // The users who got a place of this bundle before have the same slots and teachers.
        $sharedanswerids = $DB->get_fieldset_sql(
            "SELECT ba.id
               FROM {booking_answers} ba
               JOIN {booking_enrollink_items} bei ON bei.userid = ba.userid
              WHERE bei.erlid = :erlid
                AND bei.consumed = 1
                AND ba.optionid = :optionid
                AND ba.id <> :baid",
            ['erlid' => $this->erlid, 'optionid' => $optionid, 'baid' => (int)$answer->id]
        );
        slot_availability::set_handover_answer($optionid, (int)$answer->id, $sharedanswerids);

        return true;
    }

    /**
     * Add consumed item to enrollink table and update bookinganswer.
     * If the user is the initial user who bought the bundle, the consumed item should not be deduced from bookinganswer places.
     *
     * @param int $userid
     * @param bool $initialuser
     *
     * @return bool
     *
     */
    public function add_consumed_item(int $userid, bool $initialuser = false): bool {
        global $DB;
        if (
            empty($this->free_places_left())
        ) {
            return false;
        }

        foreach ($this->itemsconsumed as $key => $item) {
            if ($item->userid === $userid && $item->consumed === 1) {
                return false;
            } else if ($item->userid === $userid && $item->consumed === 0) {
                $DB->update_record('booking_enrollink_items', $item);
            }
        }

        $data = (object) [
            'erlid' => $this->erlid,
            'userid' => $userid,
            'consumed' => 1,
            'timecreated' => time(),
            'timemodified' => time(),
        ];
        // Update records.
        $id = $DB->insert_record('booking_enrollink_items', $data);
        // Update data.
        $data->id = $id;
        $this->itemsconsumed[$id] = $data;
        $this->freeseats--;

        if (!$initialuser) {
            $this->update_bookinganswer($this->erlid);
        }
        return true;
    }

    /**
     * Update bookingsanswer to make sure the place reserved from bundle is deduced...
     * From the bookinganswer that is reserving the bundle.
     *
     * @param string $erlid
     *
     * @return bool
     *
     */
    private function update_bookinganswer(string $erlid): bool {
        global $DB;

        $sql = "
            SELECT ba.*
            FROM {booking_answers} ba
            JOIN {booking_enrollink_bundles} beb ON beb.baid = ba.id
            WHERE beb.erlid = :erlid
        ";
        $params = ['erlid' => $erlid];
        $record = $DB->get_record_sql($sql, $params);

        if (
            $record
            && $record->places > 0
        ) {
            $record->places -= 1;
            $DB->update_record('booking_answers', $record);
            return true;
        } else {
            return false;
        }
    }

    /**
     * Get the enrollink url.
     *
     * @return string
     *
     */
    public function get_enrollink_url(): string {
        $url = new moodle_url('/mod/booking/enrollink.php', ['erlid' => $this->bundle->erlid]);
        return $url->out(false);
    }

    /**
     * Get the courselink url.
     *
     * @return string
     *
     */
    public function get_courselink_url(): string {
        if (
            empty($this->bundle->courseid)
            || !connectedcourse::can_user_see_connected_course((int)$this->bundle->courseid)
        ) {
            // No course, or a hidden course the user may not see.
            return "";
        }
        $url = new moodle_url('/course/view.php', ['id' => $this->bundle->courseid]);
        return $url->out(false);
    }

    /**
     * Get the booking details url.
     *
     * @return string
     *
     */
    public function get_bookingdetailslink_url(): string {

        $optionid = $this->bundle->optionid;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        $url = new moodle_url(
            '/mod/booking/optionview.php',
            [
                'cmid' => $settings->cmid,
                'optionid' => $settings->id,
            ]
        );
        return $url->out(false);
    }

    /**
     * Get the bookingoption title.
     *
     * @return string
     *
     */
    public function get_bookingoptiontitle(): string {

        $optionid = $this->bundle->optionid;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);

        return $settings->get_title_with_prefix();
    }

    /**
     * Check if enrolment is blocked.
     *
     *
     * @return int
     *
     */
    public function enrolment_blocking(): int {

        if (!empty($this->errorinfo)) {
            return $this->errorinfo;
        }

        if (!$this->erlid) {
            return MOD_BOOKING_AUTOENROL_STATUS_LINK_NOT_VALID;
        }

        // The link lives and dies with the booking it was created for: once the booker cancelled
        // (and was maybe refunded), the remaining places must not be given away anymore.
        if (!$this->bundle_booking_is_active()) {
            return MOD_BOOKING_AUTOENROL_STATUS_BUNDLE_CANCELLED;
        }

        if (empty($this->free_places_left())) {
            return MOD_BOOKING_AUTOENROL_STATUS_NO_MORE_SEATS;
        }
        return 0;
    }

    /**
     * Checks whether the booking answer this bundle was created for is still active,
     * i.e. the booker is still booked or on the waiting list.
     *
     * Legacy bundles without a stored answer id (baid = 0, created before the column existed)
     * cannot be verified and are treated as active.
     *
     * @return bool
     */
    public function bundle_booking_is_active(): bool {
        global $DB;

        if (empty($this->bundle) || empty($this->bundle->baid)) {
            return true;
        }

        $waitinglist = $DB->get_field('booking_answers', 'waitinglist', ['id' => $this->bundle->baid]);
        if ($waitinglist === false) {
            // The answer was deleted for good.
            return false;
        }
        return in_array((int)$waitinglist, self::active_answer_states(), true);
    }

    /**
     * The booking answer states in which a booker still holds the places of the bundle.
     *
     * @return int[]
     */
    private static function active_answer_states(): array {
        return [MOD_BOOKING_STATUSPARAM_BOOKED, MOD_BOOKING_STATUSPARAM_WAITINGLIST];
    }

    /**
     * Checks whether the active booking answer of the user for the given option owns an enrollink
     * bundle via which somebody else is currently booked.
     *
     * Such a booking must not be cancelled by the booker anymore: the places handed out via the
     * link are taken by other users, and the link itself would either die with the booking
     * (see enrolment_blocking()) or keep giving away places of a cancelled purchase.
     * The place the booker consumed for themselves does not count, and neither do link users
     * whose own booking has been cancelled in the meantime. A bundle whose buyer manages the
     * bookings of its users (see bundle_managed_by_buyer()) does not block: the buyer cancels for
     * all of them.
     *
     * @param int $userid the booker
     * @param int $optionid
     *
     * @return bool true if somebody else is booked via the enrollink of the user's booking
     */
    public static function cancellation_blocked_by_used_enrollink(int $userid, int $optionid): bool {
        global $DB;

        [$insql, $inparams] = $DB->get_in_or_equal(self::active_answer_states(), SQL_PARAMS_NAMED, 'wl');
        [$insql2, $inparams2] = $DB->get_in_or_equal(self::active_answer_states(), SQL_PARAMS_NAMED, 'wl2');
        // Booker's active answer -> its bundle -> consumed items of OTHER users -> their own active answer.
        $sql = "SELECT DISTINCT beb.id, beb.erlid, beb.baid
                  FROM {booking_answers} ba
                  JOIN {booking_enrollink_bundles} beb ON beb.baid = ba.id
                  JOIN {booking_enrollink_items} bei ON bei.erlid = beb.erlid
                  JOIN {booking_answers} linkba ON linkba.optionid = ba.optionid
                       AND linkba.userid = bei.userid
                       AND linkba.waitinglist $insql2
                 WHERE ba.userid = :userid
                       AND ba.optionid = :optionid
                       AND ba.waitinglist $insql
                       AND bei.consumed = 1
                       AND bei.userid <> ba.userid";
        $params = ['userid' => $userid, 'optionid' => $optionid] + $inparams + $inparams2;

        foreach ($DB->get_records_sql($sql, $params) as $bundle) {
            if (!self::bundle_managed_by_buyer($bundle)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the user cannot cancel the booking of the option: somebody else is booked via the
     * enrol link of the booking, or the user got the place from a buyer who manages the booking.
     *
     * @param int $userid
     * @param int $optionid
     * @return bool
     */
    public static function cancellation_blocked(int $userid, int $optionid): bool {
        return self::booked_by_buyer_of_bundle($userid, $optionid)
            || self::cancellation_blocked_by_used_enrollink($userid, $optionid);
    }

    /**
     * Whether the buyer of the bundle manages the bookings of its users.
     *
     * This is the case when the booking form element of the buyer names the users of the booking
     * (customformelement_users_interface): the places were handed on to these users directly, not
     * through an enrol link that they opened. The buyer then cancels and moves the slots for all of
     * them, and they cannot do it themselves. The places of a plain enrol link are not managed.
     *
     * @param stdClass $bundle record of booking_enrollink_bundles (at least erlid and baid)
     * @return bool
     */
    public static function bundle_managed_by_buyer(stdClass $bundle): bool {
        global $DB;

        $erlid = (string)$bundle->erlid;
        if (!array_key_exists($erlid, self::$managedbybuyer)) {
            $json = (string)$DB->get_field('booking_answers', 'json', ['id' => (int)$bundle->baid]);
            $customform = json_decode($json)->condition_customform ?? null;
            self::$managedbybuyer[$erlid] = !empty($customform) && customform_places::get_users($customform) !== null;
        }
        return self::$managedbybuyer[$erlid];
    }

    /**
     * The bundle bought with the booking answer, if its buyer manages the bookings of its users.
     *
     * @param int $baid booking answer of the buyer
     * @return stdClass|null record of booking_enrollink_bundles
     */
    public static function get_managed_bundle_of_answer(int $baid): ?stdClass {
        global $DB;

        if ($baid <= 0) {
            return null;
        }
        $bundle = $DB->get_record('booking_enrollink_bundles', ['baid' => $baid], '*', IGNORE_MULTIPLE);
        return ($bundle && self::bundle_managed_by_buyer($bundle)) ? $bundle : null;
    }

    /**
     * Whether the user holds an active booking of the option that bought a bundle whose bookings
     * the user manages.
     *
     * @param int $userid
     * @param int $optionid
     * @return bool
     */
    public static function user_manages_bundle(int $userid, int $optionid): bool {
        global $DB;

        [$insql, $inparams] = $DB->get_in_or_equal(self::active_answer_states(), SQL_PARAMS_NAMED, 'st');
        $bundles = $DB->get_records_sql(
            "SELECT beb.*
               FROM {booking_enrollink_bundles} beb
               JOIN {booking_answers} ba ON ba.id = beb.baid
              WHERE ba.userid = :userid
                AND ba.optionid = :optionid
                AND ba.waitinglist $insql",
            ['userid' => $userid, 'optionid' => $optionid] + $inparams
        );
        foreach ($bundles as $bundle) {
            if (self::bundle_managed_by_buyer($bundle)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The active booking answers of the users who got a place of the bundle, without the answer
     * of the buyer.
     *
     * @param stdClass $bundle record of booking_enrollink_bundles
     * @return stdClass[] booking answers, keyed by id
     */
    public static function get_member_answers(stdClass $bundle): array {
        global $DB;

        [$insql, $inparams] = $DB->get_in_or_equal(self::active_answer_states(), SQL_PARAMS_NAMED, 'st');
        $answers = $DB->get_records_sql(
            "SELECT ba.*
               FROM {booking_answers} ba
              WHERE ba.optionid = :optionid
                AND ba.id <> :baid
                AND ba.waitinglist $insql
                AND EXISTS (
                    SELECT 1
                      FROM {booking_enrollink_items} bei
                     WHERE bei.erlid = :erlid
                       AND bei.consumed = 1
                       AND bei.userid = ba.userid
                )
           ORDER BY ba.id ASC",
            ['optionid' => (int)$bundle->optionid, 'baid' => (int)$bundle->baid, 'erlid' => (string)$bundle->erlid] + $inparams
        );

        // A user can hold further answers of the option; only the one booked with the place belongs to the bundle.
        return array_filter(
            $answers,
            static fn(stdClass $answer): bool =>
                (string)(booking_option::get_data_from_json($answer, 'erlid') ?? '') === (string)$bundle->erlid
        );
    }

    /**
     * The bundle whose buyer manages the booking answer of a user who got a place of it.
     *
     * @param stdClass $answer booking answer
     * @return stdClass|null record of booking_enrollink_bundles, null if nobody else manages the answer
     */
    public static function get_managing_bundle_of_member_answer(stdClass $answer): ?stdClass {
        global $DB;

        $erlid = (string)(booking_option::get_data_from_json($answer, 'erlid') ?? '');
        if ($erlid === '') {
            return null;
        }
        $bundle = $DB->get_record('booking_enrollink_bundles', ['erlid' => $erlid]);
        if (empty($bundle) || (int)$bundle->baid === (int)$answer->id || !self::bundle_managed_by_buyer($bundle)) {
            return null;
        }
        return $bundle;
    }

    /**
     * Whether the user holds an active booking of the option with a place from a buyer who
     * manages it. Such a user can neither cancel nor change the slots of the booking.
     *
     * @param int $userid
     * @param int $optionid
     * @return bool
     */
    public static function booked_by_buyer_of_bundle(int $userid, int $optionid): bool {
        global $DB;

        [$insql, $inparams] = $DB->get_in_or_equal(self::active_answer_states(), SQL_PARAMS_NAMED, 'st');
        $answers = $DB->get_records_select(
            'booking_answers',
            "userid = :userid AND optionid = :optionid AND waitinglist $insql",
            ['userid' => $userid, 'optionid' => $optionid] + $inparams
        );
        foreach ($answers as $answer) {
            if (self::get_managing_bundle_of_member_answer($answer) !== null) {
                return true;
            }
        }
        return false;
    }


    /**
     * Return localized string.
     *
     * @param mixed $info
     *
     * @return string
     *
     */
    public function get_readable_info($info): string {
        $string = get_string('enrollink:' . $info, 'mod_booking');
        return $string;
    }

    /**
     * Returns the description of the first blocking booking condition for the given user.
     * Used to display the specific reason why enrolment was prevented.
     *
     * @param int $userid
     * @return string HTML description from the blocking condition
     */
    public function get_condition_block_description(int $userid): string {
        $optionid = $this->bundle->optionid;
        $settings = singleton_service::get_instance_of_booking_option_settings($optionid);
        $boinfo = new bo_info($settings);
        bo_info::set_enrollink_context(true);
        [, , $description] = $boinfo->is_available($optionid, $userid, false);
        bo_info::set_enrollink_context(false);
        return $description ?? '';
    }

    /**
     * Id of course to be enrolled into.
     *
     * @return int
     *
     */
    public function get_courseid(): int {
        return $this->bundle->courseid ?? 0;
    }


    /**
     * Create and return the enrollink.
     *
     * @param mixed $erlid
     *
     * @return string
     *
     */
    public static function create_enrollink($erlid): string {
        $enrollink = new moodle_url('/mod/booking/enrollink.php', ['erlid' => $erlid]);
        return html_writer::link($enrollink, $enrollink->out());
    }

    /**
     * If data from customform enrolusersaction is given, trigger the corresponding event.
     *
     * @param int $optionid
     * @param int $userid
     * @param object $settings
     * @param object $bookinganswer
     * @param int $baid
     *
     * @return bool
     *
     */
    public static function trigger_enrolbot_actions(
        int $optionid,
        int $userid,
        object $settings,
        object $bookinganswer,
        int $baid
    ): bool {
        global $USER, $DB;

        $bookinganswers = $bookinganswer->get_answers();

        if (!isset($bookinganswers[$baid])) {
            return false;
        }

        $answer = $bookinganswers[$baid];
        $key = self::enrolusersaction_applies($answer);

        if (empty($key)) {
            return false;
        };
        $freeplaces = false;
        $places = customform_places::places_of_value((string)customform_places::type_of_key($key), $answer->$key);
        if ($places > 0) {
            $freeplaces = true;
        }

        // Update table.
        $data = new stdClass();
        $data->courseid = $settings->courseid;
        $data->userid = $USER->id;
        $data->usermodified = $USER->id;
        $data->timecreated = time();
        $data->timemodified = $data->timecreated;
        $data->places = (string) $places;
        $data->erlid = md5(random_string());
        $data->baid = $baid;
        $data->optionid = $optionid;
        $id = $DB->insert_record('booking_enrollink_bundles', $data);

        // Check if user who bought was enrolled fo the course. If so, add item to db.
        if (
            isset($bookinganswers[$baid])
            && self::enroluseraction_allows_enrolment($bookinganswer, $baid)
        ) {
            $el = self::get_instance($data->erlid);
            $el->add_consumed_item($userid, true);
            if ($places == 1) {
                $freeplaces = false;
            }
        }

        // An element that names the users of the booking: book the other users right away. If that
        // fails, the places stay with the buyer and the link is offered as usual.
        $users = customform_places::get_users(json_decode((string)($answer->json ?? ''))->condition_customform ?? []);
        if ($users !== null) {
            $others = array_values(array_diff($users, [(int)$userid]));
            if (!empty($others)) {
                self::get_instance($data->erlid)->enrol_users($others);
            }
            $freeplaces = self::get_instance($data->erlid)->free_places_left() > 0;
        }

        if ($freeplaces) {
            $bas = singleton_service::get_instance_of_booking_answers($settings);
            $basanswers = $bas->get_answers();
            $barecord = $basanswers[$baid];

            // Trigger event.
            $event = enrollink_triggered::create([
                'objectid' => $optionid, // Always needs to be the optionid, to make sure rules are applied correctly.
                'context' => \context_module::instance($settings->cmid),
                'userid' => $USER->id, // The user who triggered the event.
                'relateduserid' => $userid, // Affected user.
                'other' => [
                    'places' => $places,
                    'optionid' => $optionid,
                    'courseid' => $settings->courseid,
                    'erlid' => $data->erlid, // The hash of this enrollink bundle.
                    'bundleid' => $id, // The hash of this enrollink bundle.
                    'json' => $barecord->json,
                ],
            ]);
            $event->trigger();
        }
        return true;
    }

    /**
     * Check if an element that defines places (enrolusersaction or an element of a booking
     * extension) applies. If so, return key of string in bookinganswer. Otherwise return empty string.
     *
     * @param object $answer
     *
     * @return string
     *
     */
    public static function enrolusersaction_applies(object $answer): string {
        $key = customform_places::find_key($answer);
        if ($key === null || empty($answer->$key)) {
            return "";
        }
        return $key;
    }

    /**
     * Check if this is a enrolbotaction and if so, check if user actually should be enrolled.
     *
     * @param object $bookinganswer
     * @param int $baid
     *
     * @return bool
     *
     */
    public static function enroluseraction_allows_enrolment(
        object $bookinganswer,
        int $baid
    ): bool {
        $bookinganswers = $bookinganswer->get_answers();
        $answer = $bookinganswers[$baid];
        if (!$answer->json) {
            return true;
        }
        $data = json_decode($answer->json);
        if (!isset($data->condition_customform)) {
            return true;
        }
        // An element that names the users of the booking: the buyer takes a place only as one of them.
        $users = customform_places::get_users($data->condition_customform);
        if ($users !== null) {
            return in_array((int)$answer->userid, $users, true);
        }
        foreach ($data->condition_customform as $key => $value) {
            if (
                strpos($key, 'customform_enroluserwhobookedcheckbox_enrolusersaction') === 0 &&
                empty($value)
            ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Check if users should be enroled to waitinglist or booked directly.
     *
     * @param booking_option_settings $settings
     *
     * @return bool
     *
     */
    public static function enrolmentstatus_waitinglist(booking_option_settings $settings): bool {

        $formsarray = customform::return_formelements($settings);

        foreach ($formsarray as $forms) {
            if (
                $forms->formtype == 'enrolusersaction'
                && !empty($forms->enroluserstowaitinglist)
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if it's the initial answer to enrol users.
     *
     * @param object $answer
     *
     * @return bool
     *
     */
    public static function is_initial_answer(
        object $answer
    ): bool {

        if (!$answer->json) {
            return false;
        }
        $data = json_decode($answer->json);
        if (empty($data->condition_customform)) {
            return false;
        }
        foreach ($data->condition_customform as $key => $value) {
            if (
                strpos($key, 'customform_enroluserwhobookedcheckbox_enrolusersaction') === 0
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get the id of enrollink from booking answer id.
     *
     * @param int $baid
     *
     * @return string
     *
     */
    public static function get_erlid_from_baid(int $baid): string {
        global $DB;

        return $DB->get_field(
            'booking_enrollink_bundles',
            'erlid',
            ['baid' => $baid]
        );
    }

    /**
     * Get the bundle from which a user has consumed an enrollink item for a given option.
     *
     * @param int $userid
     * @param int $optionid
     *
     * @return stdClass|null
     */
    public static function get_bundle_used_by_user(int $userid, int $optionid): ?stdClass {
        global $DB;

        $sql = "SELECT beb.*
                  FROM {booking_enrollink_items} bei
                  JOIN {booking_enrollink_bundles} beb ON beb.erlid = bei.erlid
                 WHERE bei.userid = :userid
                       AND bei.consumed = 1
                       AND beb.optionid = :optionid
              ORDER BY bei.id DESC";
        $records = $DB->get_records_sql($sql, ['userid' => $userid, 'optionid' => $optionid], 0, 1);
        return $records ? reset($records) : null;
    }

    /**
     * Get the erlid connected to a user for a given option -
     * either from a bundle the user has booked or from an enrollink the user has used.
     *
     * @param int $userid
     * @param int $optionid
     *
     * @return string
     */
    public static function get_erlid_for_user(int $userid, int $optionid): string {
        global $DB;

        $bundles = $DB->get_records(
            'booking_enrollink_bundles',
            ['userid' => $userid, 'optionid' => $optionid],
            'id DESC',
            'id, erlid',
            0,
            1
        );
        if (!empty($bundles)) {
            return reset($bundles)->erlid ?? '';
        }
        $bundle = self::get_bundle_used_by_user($userid, $optionid);
        return $bundle->erlid ?? '';
    }

    /**
     * Render the user from whom the given user has received the enrollink.
     * Returns an empty string if the user has booked the bundle themselves.
     *
     * @param int $userid
     * @param int $optionid
     * @param bool $ashtml if true, the name links to the user profile
     *
     * @return string
     */
    public static function render_enrollink_received_from(int $userid, int $optionid, bool $ashtml = true): string {
        $bundle = self::get_bundle_used_by_user($userid, $optionid);
        if (empty($bundle) || (int)$bundle->userid === $userid) {
            return '';
        }
        $buyer = singleton_service::get_instance_of_user((int)$bundle->userid);
        if (empty($buyer)) {
            return '';
        }
        $name = fullname($buyer);
        if (!$ashtml) {
            return $name;
        }
        $url = new moodle_url('/user/profile.php', ['id' => $buyer->id]);
        return html_writer::link($url, $name);
    }

    /**
     * Reads the number of booked licenses from the booking answer.
     *
     * @param object $answer
     *
     * @return int
     */
    public static function return_number_of_booked_licenses_from_booking_answer(object $answer): int {
        if (empty($answer->json)) {
            return 0;
        }

        $data = json_decode($answer->json, true);

        if (empty($data['condition_customform']) || !is_array($data['condition_customform'])) {
            return 0;
        }

        // The element that defines places: customform_enrolusersaction_<n> or an element of a booking extension.
        return customform_places::get_places($data['condition_customform']) ?? 0;
    }

    /**
     * Updates the number of booked enrollinks in the json of a booking answer.
     *
     * @param object $answer
     * @param int $nritems
     *
     * @return void
     *
     */
    public static function update_number_of_booked_licenses_for_booking_answer(object $answer, int $nritems): void {

        global $DB, $USER;

        if (empty($answer->json)) {
            return;
        }

        $data = json_decode($answer->json, true);

        if (empty($data['condition_customform']) || !is_array($data['condition_customform'])) {
            return;
        }

        // Only the plain number of "Enrol multiple users" can be changed. The value of an element of
        // a booking extension is a selection, the places follow it.
        if (!customform_places::is_adjustable_in_cart($data['condition_customform'])) {
            return;
        }

        // Look for keys like customform_enrolusersaction_1, _2, etc.
        foreach ($data['condition_customform'] as $key => $value) {
            if (preg_match('/^customform_enrolusersaction_\d+$/', $key)) {
                $data['condition_customform'][$key] = "$nritems";
            }
        }

        $data = [
            'id' => $answer->baid,
            'json' => json_encode($data),
            'timemodified' => time(),
            'usermodified' => $USER->id,
            'places' => $nritems,
        ];

        $DB->update_record('booking_answers', $data);
    }
}
