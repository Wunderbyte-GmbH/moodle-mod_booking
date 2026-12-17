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
 * Booking bar of the user-defined slot calendar.
 *
 * The button that books (the inline start "Book" button or the footer continue button of the
 * prepage) sticks to the bottom of the screen together with a summary of the chosen range
 * ("Sat, 19.12. · 10:00–16:00", "6 hours"). Without a chosen start it is disabled and says what
 * is still missing, so "Book" never sends an incomplete choice.
 *
 * Above the button the bar shows what is wrong with the choice (it overlaps another booking, the
 * server refused it) instead of a notification at the top of the page, out of sight on a phone.
 * A choice that continues one of the user's own bookings turns the button into "Extend": that
 * booking gets a later end instead of a second booking being made next to it.
 *
 * @module     mod_booking/slotbooking/book_bar
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const BAR_CLASS = 'booking-slot-bookbar';
const SUMMARY_CLASS = 'booking-slot-bookbar-summary';
const MESSAGE_CLASS = 'booking-slot-bookbar-message';
const CANCEL_CLASS = 'booking-slot-bookbar-cancel';

/**
 * Element that becomes the sticky bar: the footer of the prepage, or the row of the inline button.
 *
 * @param {HTMLElement} button
 * @return {HTMLElement|null}
 */
const barFor = (button) => button.closest('.prepage-booking-footer') || button.parentElement;

/**
 * "Sat, 19.12." in the form's time zone.
 *
 * @param {number} timestamp seconds
 * @param {string} timezone
 * @return {string}
 */
const dayLabel = (timestamp, timezone) => {
    const lang = document.documentElement.lang || undefined;
    try {
        return new Intl.DateTimeFormat(lang, {weekday: 'short', day: '2-digit', month: '2-digit', timeZone: timezone})
            .format(new Date(timestamp * 1000));
    } catch {
        return new Date(timestamp * 1000).toLocaleDateString(lang);
    }
};

/**
 * "10:00" in the form's time zone.
 *
 * @param {number} timestamp seconds
 * @param {string} timezone
 * @return {string}
 */
const timeLabel = (timestamp, timezone) => {
    try {
        return new Intl.DateTimeFormat('en-GB', {hour: '2-digit', minute: '2-digit', hour12: false, timeZone: timezone})
            .format(new Date(timestamp * 1000));
    } catch {
        return '';
    }
};

/**
 * The chosen range: one day "Sat, 19.12. · 10:00–16:00" (an end at midnight is "24:00"), several
 * days "Sat, 19.12. 20:00 – Sun, 20.12. 04:00".
 *
 * @param {number} start seconds
 * @param {number} end seconds
 * @param {string} timezone
 * @return {string}
 */
export const periodLabel = (start, end, timezone) => {
    const startday = dayLabel(start, timezone);
    const endtime = timeLabel(end, timezone);
    if (dayLabel(end, timezone) === startday) {
        return `${startday} · ${timeLabel(start, timezone)}–${endtime}`;
    }
    if (endtime === '00:00' && dayLabel(end - 1, timezone) === startday) {
        return `${startday} · ${timeLabel(start, timezone)}–24:00`;
    }
    return `${startday} ${timeLabel(start, timezone)} – ${dayLabel(end, timezone)} ${endtime}`;
};

/**
 * The message line of a bar, created on first use.
 *
 * @param {HTMLElement} bar
 * @return {HTMLElement}
 */
const messageFor = (bar) => {
    let message = bar.querySelector('.' + MESSAGE_CLASS);
    if (!message) {
        message = document.createElement('div');
        message.className = MESSAGE_CLASS;
        message.setAttribute('role', 'status');
        message.hidden = true;
        bar.insertBefore(message, bar.firstChild);
    }
    return message;
};

/**
 * Show a message right above the button of the booking bar in the container.
 *
 * @param {HTMLElement} container element that holds the bar (the prepage or its form)
 * @param {string} text the message; empty hides it
 * @param {string} type 'error' or 'info'
 * @return {boolean} whether there is a bar to show it in
 */
export const showBarMessage = (container, text, type = 'error') => {
    const bar = container?.querySelector('.' + BAR_CLASS)
        || container?.closest('.modal-content, .booking-slotbooking-prepage, body')?.querySelector('.' + BAR_CLASS);
    if (!bar) {
        return false;
    }
    const message = messageFor(bar);
    message.textContent = text || '';
    message.hidden = !text;
    message.classList.toggle('is-error', type === 'error');
    message.classList.toggle('is-info', type !== 'error');
    message.setAttribute('role', type === 'error' ? 'alert' : 'status');
    return true;
};

/**
 * Wire (or refresh) the booking bar.
 *
 * @param {HTMLElement|null} button the button that books
 * @param {HTMLInputElement} startInput hidden start (seconds, 0 = none)
 * @param {HTMLSelectElement} durationSelect duration (seconds)
 * @param {object} options
 * @param {string} options.timezone time zone of the form
 * @param {string} options.chooseLabel text while nothing is chosen
 * @param {function} [options.check] (start, end) => null, {conflict: string}, {unchanged: true} (change mode: the
 *        booked time itself) or {extend: range, message: string}
 * @param {function} [options.onExtend] (range, end) => void, instead of booking when the choice extends
 * @param {string} [options.extendLabel] button text when the choice extends an own booking
 * @param {object|null} [options.edit] change mode: {label, onConfirm: (start, end) => void} - the button reviews
 *        the change of the booking instead of booking
 * @param {object|null} [options.cancel] {label, onCancel: () => void} - a "Cancel" next to the button, shown in
 *        change mode and while a range is chosen
 * @return {void}
 */
export const setupBookBar = (button, startInput, durationSelect, {
    timezone,
    chooseLabel,
    check = () => null,
    onExtend = null,
    extendLabel = '',
    edit = null,
    cancel = null,
}) => {
    if (!button || !startInput || !durationSelect) {
        return;
    }
    const bar = barFor(button);
    if (!bar) {
        return;
    }
    bar.classList.add(BAR_CLASS);
    let summary = bar.querySelector('.' + SUMMARY_CLASS);
    if (!summary) {
        summary = document.createElement('div');
        summary.className = SUMMARY_CLASS;
        summary.setAttribute('aria-live', 'polite');
        bar.insertBefore(summary, bar.firstChild);
    }

    if (button.dataset.bookLabel === undefined) {
        button.dataset.bookLabel = button.textContent.trim();
    }

    // "Cancel" right before the button (or the footer container that holds it).
    let cancelButton = bar.querySelector('.' + CANCEL_CLASS);
    if (cancel && !cancelButton) {
        cancelButton = document.createElement('button');
        cancelButton.type = 'button';
        cancelButton.className = 'btn btn-outline-secondary ' + CANCEL_CLASS;
        const anchor = button.closest('.continue-container') || button;
        (anchor.parentElement === bar ? bar : button.parentElement).insertBefore(cancelButton,
            anchor.parentElement === bar ? anchor : button);
    }
    if (cancelButton) {
        cancelButton.textContent = cancel?.label || '';
        cancelButton.hidden = true;
    }

    // What the bar does on a click, read by the click handler below (bound once per bar).
    bar.bookBarState = {mode: edit ? 'edit' : 'book', range: null, start: 0, end: 0, onExtend, edit, cancel};
    if (bar.dataset.bookBarClickBound !== '1') {
        bar.dataset.bookBarClickBound = '1';
        // Capture: runs before the button's own handlers, which would book.
        bar.addEventListener('click', (event) => {
            const state = bar.bookBarState;
            if (!event.target.closest('.btn')) {
                return;
            }
            if (event.target.closest('.' + CANCEL_CLASS)) {
                event.preventDefault();
                event.stopPropagation();
                state?.cancel?.onCancel?.();
                return;
            }
            if (state?.mode === 'edit' && typeof state.edit?.onConfirm === 'function') {
                event.preventDefault();
                event.stopPropagation();
                if (state.ready) {
                    state.edit.onConfirm(state.start, state.end);
                }
                return;
            }
            if (state?.mode !== 'extend' || typeof state.onExtend !== 'function') {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            state.onExtend(state.range, state.end);
        }, true);
    }

    const update = () => {
        const start = Number(startInput.value || 0);
        const duration = Number(durationSelect.value || 0);
        const chosen = start > 0 && duration > 0;
        const result = chosen ? check(start, start + duration) : null;
        const extend = !edit && Boolean(result?.extend && onExtend && extendLabel);
        const conflict = !extend && Boolean(result?.conflict);
        const unchanged = Boolean(edit && result?.unchanged);
        const ready = chosen && !conflict && !unchanged;

        summary.textContent = '';
        summary.classList.toggle('is-empty', !ready);
        if (ready || (chosen && unchanged)) {
            const period = document.createElement('b');
            period.textContent = periodLabel(start, start + duration, timezone);
            const length = document.createElement('span');
            length.textContent = durationSelect.selectedOptions[0]?.textContent || '';
            summary.append(period, length);
        } else {
            summary.textContent = chosen ? '' : chooseLabel;
        }
        showBarMessage(bar.parentElement || bar, conflict ? result.conflict : (extend ? result.message || '' : ''),
            conflict ? 'error' : 'info');

        bar.bookBarState = {mode: edit ? 'edit' : (extend ? 'extend' : 'book'), range: extend ? result.extend : null,
            start, end: start + duration, ready, onExtend, edit, cancel};
        if (cancelButton) {
            cancelButton.hidden = !cancel || !(edit || chosen);
        }
        button.textContent = edit ? edit.label : (extend ? extendLabel : button.dataset.bookLabel);
        button.classList.toggle('disabled', !ready);
        button.setAttribute('aria-disabled', ready ? 'false' : 'true');
    };

    // The start input is part of the form and replaced on every reload; bind each new one once.
    // The handler is kept on the input, so a later setup (new day, new options) replaces it.
    startInput.bookBarUpdate = update;
    if (startInput.dataset.bookBarBound !== '1') {
        startInput.dataset.bookBarBound = '1';
        const run = () => startInput.bookBarUpdate?.();
        startInput.addEventListener('change', run);
        durationSelect.addEventListener('change', run);
    }
    update();
};
