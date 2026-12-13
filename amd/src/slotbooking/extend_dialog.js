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
/**
 * "Extend booking": a booked user-defined slot gets a later end, also while it is running.
 *
 * A ModalForm around the extend_slot_form DynamicForm. Quick-choice buttons ("+1 h", "+2 h", ...)
 * are made from the form's "newend" select, which stays the field that is submitted; choosing a new
 * end shows what changes for it (rendered server-side for every possible end) and puts the new end
 * into the save button ("Extend until 15:30").
 *
 * @module     mod_booking/slotbooking/extend_dialog
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Config from 'core/config';
import ModalEvents from 'core/modal_events';
import ModalForm from 'core_form/modalform';
import {get_string as getString} from 'core/str';
import {add as addToast} from 'core/toast';

/** @var {number} How many quick-choice buttons are shown at most. */
const MAX_CHIPS = 6;

/**
 * Which new ends get a quick-choice button: the first ones, and the first full day if there is one.
 *
 * @param {HTMLOptionElement[]} options
 * @param {Map<string, HTMLElement>} blocks choice blocks by value
 * @return {HTMLOptionElement[]}
 */
const chipOptions = (options, blocks) => {
    const picked = options.slice(0, MAX_CHIPS - 1);
    const rest = options.slice(MAX_CHIPS - 1);
    const day = rest.find(option => blocks.get(option.value)?.dataset.fullday === '1') || rest[0];
    if (day) {
        picked.push(day);
    }
    return picked;
};

/**
 * Wire the loaded form: quick-choice buttons, the block of the chosen end, the save button text.
 *
 * @param {ModalForm} modalForm
 * @return {Promise<void>}
 */
const enhance = async(modalForm) => {
    const form = modalForm.getFormNode();
    const footer = modalForm.modal.getFooter()[0];
    const save = footer?.querySelector('[data-action="save"]');
    const select = form?.querySelector('select[name="newend"]');
    if (!select) {
        // Nothing to extend to: the form only explains why.
        save?.remove();
        return;
    }
    const blocks = new Map(Array.from(form.querySelectorAll('.booking-extension-choice'))
        .map(block => [block.dataset.value, block]));
    const bars = new Map(Array.from(form.querySelectorAll('.booking-extension-add'))
        .map(bar => [bar.dataset.value, bar]));
    const chips = form.querySelector('[data-region="booking-extension-chips"]');
    const options = Array.from(select.options);

    const show = async() => {
        const value = select.value;
        blocks.forEach((block, key) => {
            block.hidden = key !== value;
        });
        bars.forEach((bar, key) => {
            bar.hidden = key !== value;
        });
        chips?.querySelectorAll('button').forEach(button => {
            const on = button.dataset.value === value;
            button.classList.toggle('btn-primary', on);
            button.classList.toggle('btn-outline-secondary', !on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        if (save) {
            save.textContent = await getString('slot_extend_button_until', 'mod_booking', blocks.get(value)?.dataset.endtime || '');
        }
    };

    if (chips && !chips.childElementCount) {
        chipOptions(options, blocks).forEach(option => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-outline-secondary';
            button.dataset.value = option.value;
            button.textContent = blocks.get(option.value)?.dataset.step || option.textContent;
            button.setAttribute('aria-label', option.textContent);
            button.addEventListener('click', () => {
                select.value = option.value;
                show();
            });
            chips.appendChild(button);
        });
    }
    select.addEventListener('change', show);
    await show();
};

/**
 * Open "Extend booking" for one own booked slot.
 *
 * @param {object} args
 * @param {number} args.optionid
 * @param {number} args.baid booking answer id
 * @param {string} args.slotkey booked slot "start:end"
 * @param {number} [args.newend] new end to preselect (e.g. from a selection in the calendar)
 * @param {function} [onChanged] called with the form result after the booking was extended
 * @return {ModalForm}
 */
export const openExtendDialog = ({optionid, baid, slotkey, newend = 0}, onChanged = () => null) => {
    const modalForm = new ModalForm({
        formClass: 'mod_booking\\form\\condition\\extend_slot_form',
        args: {id: Number(optionid), baid: Number(baid), slotkey: String(slotkey), newend: Number(newend || 0)},
        modalConfig: {title: getString('slot_extend_title', 'mod_booking')},
        saveButtonText: getString('slot_extend_button', 'mod_booking'),
    });

    // LOADED comes before the form is in the modal; the body is rendered after it (and again after
    // a validation error).
    modalForm.addEventListener(modalForm.events.LOADED, () => {
        modalForm.modal.getRoot().on(ModalEvents.bodyRendered, () => {
            enhance(modalForm);
        });
    });

    modalForm.addEventListener(modalForm.events.FORM_SUBMITTED, async(event) => {
        // A paid extension is held in the cart: pay the difference at checkout.
        if (event.detail?.mode === 'cart') {
            window.location.href = Config.wwwroot + '/local/shopping_cart/checkout.php';
            return;
        }
        if (event.detail?.status === 'committed') {
            addToast(await getString('slot_extend_done', 'mod_booking', event.detail.newendlabel || ''));
            onChanged(event.detail);
        }
    });

    modalForm.show();
    return modalForm;
};

/**
 * Open the dialog from any button with data-action="mod-booking-extend-slot" (and data-optionid,
 * data-baid, data-slotkey); the page reloads after the extension.
 *
 * @param {string} [selector]
 */
export const initButtons = (selector = '[data-action="mod-booking-extend-slot"]') => {
    if (document.body.dataset.modBookingExtendBound) {
        return;
    }
    document.body.dataset.modBookingExtendBound = '1';
    document.addEventListener('click', (event) => {
        const button = event.target.closest(selector);
        if (!button) {
            return;
        }
        event.preventDefault();
        openExtendDialog({
            optionid: button.dataset.optionid,
            baid: button.dataset.baid,
            slotkey: button.dataset.slotkey,
        }, () => window.setTimeout(() => window.location.reload(), 1200));
    });
};
