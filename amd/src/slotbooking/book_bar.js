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
 * @module     mod_booking/slotbooking/book_bar
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const BAR_CLASS = 'booking-slot-bookbar';
const SUMMARY_CLASS = 'booking-slot-bookbar-summary';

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
 * Wire (or refresh) the booking bar.
 *
 * @param {HTMLElement|null} button the button that books
 * @param {HTMLInputElement} startInput hidden start (seconds, 0 = none)
 * @param {HTMLSelectElement} durationSelect duration (seconds)
 * @param {object} options
 * @param {string} options.timezone time zone of the form
 * @param {string} options.chooseLabel text while nothing is chosen
 * @return {void}
 */
export const setupBookBar = (button, startInput, durationSelect, {timezone, chooseLabel}) => {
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

    const update = () => {
        const start = Number(startInput.value || 0);
        const duration = Number(durationSelect.value || 0);
        const ready = start > 0 && duration > 0;
        summary.textContent = '';
        summary.classList.toggle('is-empty', !ready);
        if (ready) {
            const period = document.createElement('b');
            period.textContent = periodLabel(start, start + duration, timezone);
            const length = document.createElement('span');
            length.textContent = durationSelect.selectedOptions[0]?.textContent || '';
            summary.append(period, length);
        } else {
            summary.textContent = chooseLabel;
        }
        button.classList.toggle('disabled', !ready);
        button.setAttribute('aria-disabled', ready ? 'false' : 'true');
    };

    // The start input is part of the form and replaced on every reload; bind each new one once.
    if (startInput.dataset.bookBarBound !== '1') {
        startInput.dataset.bookBarBound = '1';
        startInput.addEventListener('change', update);
        durationSelect.addEventListener('change', update);
    }
    update();
};
