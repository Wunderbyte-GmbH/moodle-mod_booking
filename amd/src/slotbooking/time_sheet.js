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
 * Own date and time picker for user-defined slots (start/end mode).
 *
 * Used instead of the device's date and time pickers, which differ from device to device and on
 * Android with a large font push their buttons off the screen. On phones the picker comes up from
 * the bottom, on wider screens it is a dialog in the middle. A time is chosen with two taps: the
 * hour, then the minute (the start interval of the option). Times that are taken or not bookable
 * are greyed out; the button that applies the choice is always visible.
 *
 * The caller decides which times exist and which of them are valid (entries()); this module only
 * draws them and reports the chosen timestamp.
 *
 * @module     mod_booking/slotbooking/time_sheet
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {get_strings as getStrings} from 'core/str';

let stringsPromise = null;

/**
 * The picker's strings, loaded once.
 *
 * @returns {Promise<Object>}
 */
const loadStrings = () => {
    if (!stringsPromise) {
        stringsPromise = getStrings([
            {key: 'cancel', component: 'core'},
            {key: 'closebuttontitle', component: 'core'},
            {key: 'slot_picker_apply', component: 'mod_booking'},
            {key: 'slot_picker_day', component: 'mod_booking'},
            {key: 'slot_picker_hour', component: 'mod_booking'},
            {key: 'slot_picker_minute', component: 'mod_booking'},
            {key: 'slot_picker_choosefree', component: 'mod_booking'},
            {key: 'slot_picker_sameday', component: 'mod_booking'},
            {key: 'slot_picker_plusday', component: 'mod_booking'},
            {key: 'slot_picker_plusdays', component: 'mod_booking', param: '{$a}'},
            {key: 'prevmonth', component: 'core_calendar'},
            {key: 'nextmonth', component: 'core_calendar'},
        ]).then(([cancel, close, apply, day, hour, minute, choosefree, sameday, plusday, plusdays, prevmonth, nextmonth]) => ({
            cancel, close, apply, day, hour, minute, choosefree, sameday, plusday, plusdays, prevmonth, nextmonth,
        })).catch(() => ({
            cancel: 'Cancel', close: 'Close', apply: 'Apply', day: 'Day', hour: 'Hour', minute: 'Minute',
            choosefree: 'Please choose a free time.', sameday: 'same day', plusday: '+1 day', plusdays: '+{$a} days',
            prevmonth: 'Previous month', nextmonth: 'Next month',
        }));
    }
    return stringsPromise;
};

const locale = () => document.documentElement.lang || undefined;
const pad = (value) => String(value).padStart(2, '0');

/**
 * Date, hour and minute of a timestamp in the given time zone.
 *
 * @param {number} timestamp seconds
 * @param {string} timezone
 * @returns {{date: string, hour: number, minute: number, time: string}}
 */
export const zonedParts = (timestamp, timezone) => {
    let parts = [];
    try {
        parts = new Intl.DateTimeFormat('en-CA', {
            timeZone: timezone || undefined,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(new Date(Number(timestamp) * 1000));
    } catch {
        return {date: '', hour: 0, minute: 0, time: ''};
    }
    const get = (type) => parts.find(part => part.type === type)?.value || '';
    const hour = Number(get('hour')) % 24;
    const minute = Number(get('minute'));
    return {date: `${get('year')}-${get('month')}-${get('day')}`, hour, minute, time: `${pad(hour)}:${pad(minute)}`};
};

/**
 * A day key ("YYYY-MM-DD") moved by a number of days.
 *
 * @param {string} dayKey
 * @param {number} days
 * @returns {string}
 */
export const shiftDayKey = (dayKey, days) => {
    const [year, month, day] = String(dayKey).split('-').map(Number);
    const date = new Date(Date.UTC(year, month - 1, day + days, 12));
    return `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}-${pad(date.getUTCDate())}`;
};

/**
 * Days from one day key to another.
 *
 * @param {string} from
 * @param {string} to
 * @returns {number}
 */
export const daysBetween = (from, to) => {
    const toUtc = (key) => {
        const [year, month, day] = String(key).split('-').map(Number);
        return Date.UTC(year, month - 1, day);
    };
    return Math.round((toUtc(to) - toUtc(from)) / 86400000);
};

const keyDate = (dayKey) => {
    const [year, month, day] = String(dayKey).split('-').map(Number);
    return new Date(Date.UTC(year, month - 1, day, 12));
};

/**
 * Short day label of a day key ("Di., 15.12."), in the page language.
 *
 * @param {string} dayKey
 * @returns {string}
 */
export const shortDayLabel = (dayKey) => new Intl.DateTimeFormat(locale(), {
    weekday: 'short', day: 'numeric', month: 'numeric', timeZone: 'UTC',
}).format(keyDate(dayKey));

/**
 * Weekday ("Di.") and date ("15.12.2026") of a day key, for the field-like buttons.
 *
 * @param {string} dayKey
 * @returns {{weekday: string, date: string}}
 */
export const dayButtonLabel = (dayKey) => ({
    weekday: new Intl.DateTimeFormat(locale(), {weekday: 'short', timeZone: 'UTC'}).format(keyDate(dayKey)),
    date: new Intl.DateTimeFormat(locale(), {day: '2-digit', month: '2-digit', year: 'numeric', timeZone: 'UTC'})
        .format(keyDate(dayKey)),
});

const el = (tag, className = '', text = null) => {
    const node = document.createElement(tag);
    if (className) {
        node.className = className;
    }
    if (text !== null) {
        node.textContent = text;
    }
    if (tag === 'button') {
        node.type = 'button';
    }
    return node;
};

let openSheet = null;

/**
 * Close the open picker, if any.
 *
 * @param {boolean} restoreFocus whether the element that opened it gets the focus back
 */
export const closeSheet = (restoreFocus = true) => {
    if (!openSheet) {
        return;
    }
    const {wrap, returnFocus, onKey, overflow} = openSheet;
    openSheet = null;
    document.removeEventListener('keydown', onKey, true);
    wrap.remove();
    document.body.style.overflow = overflow;
    if (restoreFocus && returnFocus && document.contains(returnFocus)) {
        returnFocus.focus();
    }
};

/**
 * The overlay with an empty sheet. Inside a Moodle modal it goes into the modal, so the modal's
 * focus lock leaves its buttons alone.
 *
 * @param {HTMLElement} anchor element of the form that opens the picker
 * @param {string} title
 * @param {Object} strings
 * @param {?HTMLElement} returnFocus
 * @returns {{wrap: HTMLElement, sheet: HTMLElement, subtitle: HTMLElement}}
 */
const createSheet = (anchor, title, strings, returnFocus) => {
    closeSheet(false);
    const host = anchor?.closest('.modal') || document.body;
    const wrap = el('div', 'booking-slot-sheet-wrap');
    const sheet = el('div', 'booking-slot-sheet');
    sheet.setAttribute('role', 'dialog');
    sheet.setAttribute('aria-modal', 'true');
    sheet.setAttribute('aria-label', title);
    const head = el('div', 'booking-slot-sheet-head');
    const subtitle = el('span', 'booking-slot-sheet-sub');
    const close = el('button', 'booking-slot-sheet-x', '×');
    close.setAttribute('aria-label', strings.close);
    close.addEventListener('click', () => closeSheet());
    head.append(el('b', '', title), subtitle, close);
    wrap.appendChild(sheet);
    wrap.addEventListener('click', (event) => {
        if (event.target === wrap) {
            closeSheet();
        }
    });
    const onKey = (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            closeSheet();
        }
    };
    document.addEventListener('keydown', onKey, true);
    openSheet = {wrap, returnFocus, onKey, overflow: document.body.style.overflow};
    document.body.style.overflow = 'hidden';
    host.appendChild(wrap);
    sheet.head = head;
    return {wrap, sheet, subtitle};
};

const footer = (strings, okText, okDisabled, onOk) => {
    const foot = el('div', 'booking-slot-sheet-foot');
    const cancel = el('button', 'btn btn-outline-secondary booking-slot-sheet-cancel', strings.cancel);
    cancel.addEventListener('click', () => closeSheet());
    foot.appendChild(cancel);
    if (onOk) {
        const ok = el('button', 'btn btn-primary booking-slot-sheet-ok', okText);
        ok.disabled = okDisabled;
        ok.dataset.focus = 'ok';
        ok.addEventListener('click', onOk);
        foot.appendChild(ok);
    } else {
        cancel.classList.add('booking-slot-sheet-cancel--wide');
    }
    return foot;
};

/**
 * Open the time picker: optionally a strip of days, then the hours, then the minutes of the hour.
 *
 * @param {Object} options
 * @param {HTMLElement} options.anchor element of the form (decides where the overlay goes)
 * @param {string} options.title "Pick-up" / "Return"
 * @param {string} options.timezone the form's time zone
 * @param {string} options.dayKey the day shown first
 * @param {Array<{key: string, offset: number}>} [options.days] days to choose from (end: same day, +1, ...)
 * @param {function(string): Array<{ts: number, valid: boolean, busy: boolean}>} options.entries the
 *        times of a day; invalid ones are greyed out, busy ones hatched
 * @param {number} options.current the timestamp chosen so far (0: none)
 * @param {function(number): {text: string, small: string}} options.preview what the choice means
 * @param {function(number): string} options.okLabel text of the apply button ("Pick-up 10:15")
 * @param {function(number)} options.onPick called with the chosen timestamp
 * @param {?HTMLElement} [options.returnFocus] gets the focus back when the picker closes
 */
export const openTimeSheet = async(options) => {
    const strings = await loadStrings();
    const {timezone} = options;
    const {sheet, subtitle} = createSheet(options.anchor, options.title, strings, options.returnFocus);

    let dayKey = options.dayKey;
    let chosen = 0;
    let focusKey = '';
    const dayEntries = () => options.entries(dayKey) || [];
    const pickFirstValid = () => {
        const first = dayEntries().find(entry => entry.valid);
        chosen = first ? first.ts : 0;
    };
    // Keeps the time of day when another day is chosen, if that time is free there.
    const keepTimeOn = (time) => {
        const same = dayEntries().find(entry => entry.valid && zonedParts(entry.ts, timezone).time === time);
        if (same) {
            chosen = same.ts;
        } else {
            pickFirstValid();
        }
    };

    const current = dayEntries().find(entry => entry.ts === Number(options.current || 0) && entry.valid);
    if (current) {
        chosen = current.ts;
    } else {
        pickFirstValid();
    }

    const draw = () => {
        Array.from(sheet.children).forEach(child => child.remove());
        sheet.appendChild(sheet.head);
        subtitle.textContent = shortDayLabel(dayKey);
        const entries = dayEntries();
        const chosenParts = chosen ? zonedParts(chosen, timezone) : null;

        if (Array.isArray(options.days) && options.days.length > 1) {
            sheet.appendChild(el('div', 'booking-slot-sheet-lab', strings.day));
            const strip = el('div', 'booking-slot-sheet-days');
            options.days.forEach(day => {
                const button = el('button');
                button.appendChild(document.createTextNode(shortDayLabel(day.key)));
                const sub = day.offset === 0 ? strings.sameday
                    : (day.offset === 1 ? strings.plusday : strings.plusdays.replace('{$a}', String(day.offset)));
                button.appendChild(el('small', '', sub));
                button.disabled = !(options.entries(day.key) || []).some(entry => entry.valid);
                button.setAttribute('aria-pressed', String(day.key === dayKey));
                button.dataset.focus = `day-${day.key}`;
                button.addEventListener('click', () => {
                    const time = chosenParts ? chosenParts.time : '';
                    dayKey = day.key;
                    keepTimeOn(time);
                    focusKey = button.dataset.focus;
                    draw();
                });
                strip.appendChild(button);
            });
            sheet.appendChild(strip);
        }

        sheet.appendChild(el('div', 'booking-slot-sheet-lab', strings.hour));
        const hours = el('div', 'booking-slot-sheet-hours');
        const byHour = new Map();
        entries.forEach(entry => {
            const hour = zonedParts(entry.ts, timezone).hour;
            if (!byHour.has(hour)) {
                byHour.set(hour, []);
            }
            byHour.get(hour).push(entry);
        });
        const chosenHour = chosenParts ? chosenParts.hour : -1;
        Array.from({length: 24}, (_, hour) => hour).forEach(hour => {
            const inHour = byHour.get(hour) || [];
            const ok = inHour.some(entry => entry.valid);
            const button = el('button', '', pad(hour));
            button.disabled = !ok;
            if (!ok && inHour.length > 0 && inHour.every(entry => entry.busy)) {
                button.classList.add('busy');
            }
            button.setAttribute('aria-pressed', String(ok && hour === chosenHour));
            button.dataset.focus = `hour-${hour}`;
            button.addEventListener('click', () => {
                const minute = chosenParts ? chosenParts.minute : -1;
                const same = inHour.find(entry => entry.valid && zonedParts(entry.ts, timezone).minute === minute);
                chosen = (same || inHour.find(entry => entry.valid)).ts;
                focusKey = button.dataset.focus;
                draw();
            });
            hours.appendChild(button);
        });
        sheet.appendChild(hours);

        const inChosenHour = chosenHour >= 0 ? (byHour.get(chosenHour) || []) : [];
        if (inChosenHour.length > 0) {
            sheet.appendChild(el('div', 'booking-slot-sheet-lab', strings.minute));
            const minutes = el('div', 'booking-slot-sheet-minutes');
            inChosenHour.forEach(entry => {
                const button = el('button', '', zonedParts(entry.ts, timezone).time);
                button.disabled = !entry.valid;
                button.setAttribute('aria-pressed', String(entry.valid && entry.ts === chosen));
                button.dataset.focus = `min-${entry.ts}`;
                button.addEventListener('click', () => {
                    chosen = entry.ts;
                    focusKey = button.dataset.focus;
                    draw();
                });
                minutes.appendChild(button);
            });
            sheet.appendChild(minutes);
        }

        const preview = el('div', 'booking-slot-sheet-preview');
        if (chosen) {
            const text = options.preview(chosen);
            preview.textContent = text.text;
            if (text.small) {
                preview.appendChild(el('small', '', text.small));
            }
        } else {
            preview.textContent = strings.choosefree;
        }
        sheet.appendChild(preview);

        sheet.appendChild(footer(strings, chosen ? options.okLabel(chosen) : strings.apply, !chosen, () => {
            const picked = chosen;
            closeSheet();
            options.onPick(picked);
        }));

        const focusTarget = (focusKey && sheet.querySelector(`[data-focus="${focusKey}"]`))
            || sheet.querySelector('.booking-slot-sheet-ok:not(:disabled)')
            || sheet.querySelector('.booking-slot-sheet-x');
        focusTarget?.focus({preventScroll: true});
    };
    draw();
};

/**
 * Open the month picker for a day.
 *
 * @param {Object} options
 * @param {HTMLElement} options.anchor element of the form (decides where the overlay goes)
 * @param {string} options.title "Pick-up day"
 * @param {string} options.selected the day key chosen so far
 * @param {string} options.first first day key that can be chosen
 * @param {string} options.last last day key that can be chosen
 * @param {function(string): boolean} options.enabled whether a day can be chosen
 * @param {function(string)} options.onPick called with the chosen day key
 * @param {?HTMLElement} [options.returnFocus] gets the focus back when the picker closes
 */
export const openDateSheet = async(options) => {
    const strings = await loadStrings();
    const {sheet, subtitle} = createSheet(options.anchor, options.title, strings, options.returnFocus);
    const monthOf = (key) => String(key).slice(0, 7);
    let month = monthOf(options.selected || options.first);
    let focusKey = '';
    const shiftMonth = (value, delta) => {
        const [year, mon] = value.split('-').map(Number);
        const date = new Date(Date.UTC(year, mon - 1 + delta, 1));
        return `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}`;
    };
    const weekdays = Array.from({length: 7}, (_, index) => new Intl.DateTimeFormat(locale(), {
        weekday: 'short', timeZone: 'UTC',
    }).format(new Date(Date.UTC(2024, 0, 1 + index, 12))));

    const draw = () => {
        Array.from(sheet.children).forEach(child => child.remove());
        sheet.appendChild(sheet.head);
        subtitle.textContent = '';
        const head = el('div', 'booking-slot-sheet-month');
        const prev = el('button', 'btn btn-outline-secondary', '‹');
        const next = el('button', 'btn btn-outline-secondary', '›');
        prev.setAttribute('aria-label', strings.prevmonth);
        next.setAttribute('aria-label', strings.nextmonth);
        prev.dataset.focus = 'prev';
        next.dataset.focus = 'next';
        prev.disabled = month <= monthOf(options.first);
        next.disabled = month >= monthOf(options.last);
        prev.addEventListener('click', () => {
            month = shiftMonth(month, -1);
            focusKey = 'prev';
            draw();
        });
        next.addEventListener('click', () => {
            month = shiftMonth(month, 1);
            focusKey = 'next';
            draw();
        });
        const title = new Intl.DateTimeFormat(locale(), {month: 'long', year: 'numeric', timeZone: 'UTC'})
            .format(keyDate(`${month}-01`));
        head.append(prev, el('b', '', title), next);
        sheet.appendChild(head);

        const grid = el('div', 'booking-slot-sheet-grid');
        weekdays.forEach(label => grid.appendChild(el('div', 'booking-slot-sheet-dow', label)));
        const firstKey = `${month}-01`;
        const leading = (keyDate(firstKey).getUTCDay() + 6) % 7;
        for (let index = 0; index < leading; index++) {
            grid.appendChild(el('div'));
        }
        for (let key = firstKey; key.startsWith(month); key = shiftDayKey(key, 1)) {
            const dayKey = key;
            const button = el('button', 'booking-slot-sheet-day', String(Number(key.slice(8))));
            button.disabled = dayKey < options.first || dayKey > options.last || !options.enabled(dayKey);
            button.setAttribute('aria-pressed', String(dayKey === options.selected));
            button.setAttribute('aria-label', shortDayLabel(dayKey));
            button.dataset.focus = `day-${dayKey}`;
            button.addEventListener('click', () => {
                closeSheet(false);
                options.onPick(dayKey);
            });
            grid.appendChild(button);
        }
        sheet.appendChild(grid);
        sheet.appendChild(footer(strings, '', true, null));

        const focusTarget = (focusKey && sheet.querySelector(`[data-focus="${focusKey}"]`))
            || sheet.querySelector('.booking-slot-sheet-day[aria-pressed="true"]:not(:disabled)')
            || sheet.querySelector('.booking-slot-sheet-x');
        focusTarget?.focus({preventScroll: true});
    };
    draw();
};
