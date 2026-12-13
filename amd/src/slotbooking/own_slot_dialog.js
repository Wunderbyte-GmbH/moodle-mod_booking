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
 * Edit / delete dialog for one of the user's own user-defined slots.
 *
 * Opened by clicking the user's own booking in the day timeline (condition/slotBooking.js). The
 * dialog is a ModalForm around the own_slot_form DynamicForm: saving is the form's AJAX
 * submission (validation errors appear in the form, slot_update_service commits the change).
 * Deleting releases the slot through mod_booking_release_slots, the webservice of the per-slot
 * cancel buttons. Whether the delete button is offered comes from the server (candelete on each
 * own booked range); the services re-check everything on commit.
 *
 * Neither path reloads the page: the caller's onChanged callback refreshes the booking form, so the
 * calendar and the timeline show the new state.
 *
 * @module     mod_booking/slotbooking/own_slot_dialog
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Config from 'core/config';
import ModalForm from 'core_form/modalform';
import Notification from 'core/notification';
import {get_string as getString} from 'core/str';
import {releaseSlots} from 'mod_booking/slotbooking/repository';
import {openExtendDialog} from 'mod_booking/slotbooking/extend_dialog';

/**
 * Delete (release) the booked slot after confirmation.
 *
 * The slot key is read from the loaded form, which holds the slot as currently stored on the
 * booking (own_slot_form::get_current_slot()) - not the one the calendar was drawn with.
 *
 * @param {ModalForm} modalForm
 * @param {object} range own booked range (baid)
 * @param {number} optionid
 * @param {function} onChanged called once the booking was deleted
 * @return {Promise<void>}
 */
const deleteSlot = async(modalForm, range, optionid, onChanged) => {
    const form = modalForm.getFormNode();
    const slotkey = form?.querySelector('input[name="slotkey"]')?.value || '';
    const current = form?.querySelector('input[name="slotlabel"]')?.value || '';
    if (!slotkey) {
        return;
    }

    const [title, question, deletelabel] = await Promise.all([
        getString('slot_own_delete', 'mod_booking'),
        getString('slot_own_delete_confirm_body', 'mod_booking', current),
        getString('delete', 'core'),
    ]);
    try {
        await Notification.deleteCancelPromise(title, question, deletelabel);
    } catch {
        // Dismissed: keep the dialog open, nothing deleted.
        return;
    }

    try {
        await releaseSlots(optionid, Number(range.baid), [slotkey]);
    } catch (error) {
        // The webservice raises user-facing policy sentences (deadline passed, cancelling not allowed).
        Notification.alert(await getString('slot_own_error_title', 'mod_booking'), error.message || String(error));
        return;
    }
    modalForm.modal.hide();
    onChanged();
};

/**
 * Add the delete button to the modal footer, left of cancel/save.
 *
 * @param {ModalForm} modalForm
 * @param {object} range own booked range
 * @param {number} optionid
 * @param {function} onChanged
 * @return {Promise<void>}
 */
const addDeleteButton = async(modalForm, range, optionid, onChanged) => {
    const footer = modalForm.modal.getFooter()[0];
    if (!footer || footer.querySelector('[data-action="own-slot-delete"]')) {
        return;
    }
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-outline-danger text-nowrap me-auto';
    button.dataset.action = 'own-slot-delete';
    button.textContent = await getString('slot_own_delete', 'mod_booking');
    button.addEventListener('click', async() => {
        button.disabled = true;
        try {
            await deleteSlot(modalForm, range, optionid, onChanged);
        } finally {
            button.disabled = false;
        }
    });
    footer.prepend(button);
};

/**
 * Add "Extend" to the modal footer: it swaps this dialog for "Extend booking".
 *
 * @param {ModalForm} modalForm
 * @param {object} range own booked range
 * @param {number} optionid
 * @param {function} onChanged
 * @return {Promise<void>}
 */
const addExtendButton = async(modalForm, range, optionid, onChanged) => {
    const footer = modalForm.modal.getFooter()[0];
    if (!footer || footer.querySelector('[data-action="own-slot-extend"]')) {
        return;
    }
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-outline-primary text-nowrap';
    button.dataset.action = 'own-slot-extend';
    button.textContent = await getString('slot_extend_button', 'mod_booking');
    button.addEventListener('click', () => {
        const slotkey = modalForm.getFormNode()?.querySelector('input[name="slotkey"]')?.value || String(range.slotkey);
        modalForm.modal.hide();
        openExtendDialog({optionid, baid: Number(range.baid), slotkey}, onChanged);
    });
    const save = footer.querySelector('[data-action="save"]');
    if (save) {
        save.before(button);
    } else {
        footer.append(button);
    }
};

/**
 * Open the edit dialog for one own booked range.
 *
 * @param {object} range own booked range from bookedranges (baid, slotkey, canedit, candelete, canextend)
 * @param {object} daySlot day entry the range was clicked on (optionid)
 * @param {function} onChanged called after the booking was changed or deleted
 * @return {ModalForm} the edit dialog, or "Extend booking" when the booking can only be extended
 */
export const openOwnSlotDialog = (range, daySlot, onChanged = () => null) => {
    const optionid = Number(daySlot.optionid || 0);
    // A running booking (or one past its change deadline) can only be extended.
    if (!range.canedit && !range.candelete && range.canextend) {
        return openExtendDialog({optionid, baid: Number(range.baid), slotkey: String(range.slotkey)}, onChanged);
    }
    const modalForm = new ModalForm({
        formClass: 'mod_booking\\form\\condition\\own_slot_form',
        args: {id: optionid, baid: Number(range.baid), slotkey: String(range.slotkey)},
        modalConfig: {title: getString('slot_own_edit_title', 'mod_booking')},
        saveButtonText: getString('savechanges', 'core'),
    });

    modalForm.addEventListener(modalForm.events.LOADED, () => {
        // Without edit permission the dialog is for deleting only: no save button.
        if (!range.canedit) {
            modalForm.modal.getFooter()[0]?.querySelector('[data-action="save"]')?.remove();
        }
        if (range.candelete) {
            addDeleteButton(modalForm, range, optionid, onChanged).catch(Notification.exception);
        }
        if (range.canextend) {
            addExtendButton(modalForm, range, optionid, onChanged).catch(Notification.exception);
        }
    });

    modalForm.addEventListener(modalForm.events.FORM_SUBMITTED, (event) => {
        // An upgrade is held in the cart: pay the difference at checkout.
        if (event.detail?.mode === 'cart') {
            window.location.href = Config.wwwroot + '/local/shopping_cart/checkout.php';
            return;
        }
        if (event.detail?.status === 'committed') {
            onChanged();
        }
    });

    modalForm.show();
    return modalForm;
};
