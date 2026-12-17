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
 * "Review change" of a booked user-defined slot, after the new time was chosen in the booking calendar.
 *
 * Shows before and after with what plugins add (costs, fees), "Confirm change" commits it. The new
 * time itself is always chosen in the calendar, with the same picker as a new booking.
 *
 * @module     mod_booking/slotbooking/change_review
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalEvents from 'core/modal_events';
import ModalSaveCancel from 'core/modal_save_cancel';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {get_string as getString} from 'core/str';
import {add as addToast} from 'core/toast';
import {slotChangeApply, slotChangeReview} from 'mod_booking/slotbooking/repository';

/** @var {string} Fired on the document after a booking was changed: detail {optionid, baid, newkey}. */
export const SLOT_CHANGED_EVENT = 'mod_booking:slotchanged';

/**
 * Review the change and commit it on confirmation.
 *
 * @param {object} change
 * @param {number} change.optionid
 * @param {number} change.baid booking answer id
 * @param {string} change.oldkey the booked slot "start:end"
 * @param {number} change.newstart
 * @param {number} change.newend
 * @param {function(string): void} onError called with the reason when the change is not possible
 * @param {function(object): void} onDone called with the result once the change is committed
 * @return {Promise<void>}
 */
export const openChangeReview = async(change, onError, onDone) => {
    const pending = new Pending('mod_booking/slotbooking/change_review:open');
    let review;
    try {
        review = await slotChangeReview(change.optionid, change.baid, change.oldkey, change.newstart, change.newend);
    } catch (error) {
        pending.resolve();
        onError(error.message || String(error));
        return;
    }
    if (!review.ok) {
        pending.resolve();
        onError(review.error);
        return;
    }

    const modal = await ModalSaveCancel.create({
        title: review.title,
        body: review.html,
        buttons: {save: await getString('slot_change_confirm', 'mod_booking')},
        removeOnClose: true,
        show: true,
    });
    modal.getRoot().addClass('booking-change-modal');
    pending.resolve();

    modal.getRoot().on(ModalEvents.save, async(event) => {
        event.preventDefault();
        const saving = new Pending('mod_booking/slotbooking/change_review:apply');
        const button = modal.getRoot()[0].querySelector('[data-action="save"]');
        if (button) {
            button.disabled = true;
        }
        try {
            const result = await slotChangeApply(change.optionid, change.baid, change.oldkey, change.newstart,
                change.newend);
            modal.destroy();
            addToast(result.message);
            document.dispatchEvent(new CustomEvent(SLOT_CHANGED_EVENT, {
                detail: {optionid: change.optionid, baid: change.baid, newkey: result.newkey},
            }));
            onDone(result);
        } catch (error) {
            if (button) {
                button.disabled = false;
            }
            Notification.alert(await getString('slot_own_error_title', 'mod_booking'), error.message || String(error));
        } finally {
            saving.resolve();
        }
    });
};
