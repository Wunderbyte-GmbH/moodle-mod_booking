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
 * @module     mod_booking/condition/slotBooking
 * @copyright  Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import DynamicForm from 'core_form/dynamicform';
import {init as initSlotCalendarPicker} from 'mod_booking/slotCalendarPicker';
import {init as initCompactCalendar} from 'mod_booking/slotbooking/compact_calendar_picker';
import {
    saveSelection,
    allowAddItemToCart,
    loadPreBookingPage as loadSwitchedOptionPage,
} from 'mod_booking/slotbooking/repository';
import {
    createTimeFormatter,
    createHiddenInputSelection,
    getFormTimeZone,
    toTimeValue,
    renderFixedSlotsEditor,
    renderSlotList,
} from 'mod_booking/slotbooking/slot_day_renderers';
import {periodLabel, setupBookBar, showBarMessage} from 'mod_booking/slotbooking/book_bar';
import {openChangeReview} from 'mod_booking/slotbooking/change_review';
import {
    openTimeSheet,
    openDateSheet,
    zonedParts,
    shiftDayKey,
    daysBetween,
    shortDayLabel,
    dayButtonLabel,
} from 'mod_booking/slotbooking/time_sheet';
import Templates from 'core/templates';
import Notification from 'core/notification';
import Config from 'core/config';
import Pending from 'core/pending';
import {get_string as getString} from 'core/str';

const SLOTBOOKING_REFRESH_EVENT = 'mod_booking:slotbooking-refresh';

/**
 * Which tab of the book/move prepage the user last chose, per option id.
 *
 * Deliberately NOT stored on the DOM: bookit.js observes the prepage modal with
 * {attributes: true} and reloads the whole prepage on ANY attribute change (see
 * respondToVisibility()), so remembering the tab in a data attribute there sends the dialog into
 * an endless reload loop. Module scope survives the prepage being re-rendered just as well,
 * because the AMD module is only evaluated once.
 *
 * @type {Map<number, string>}
 */
const lastActiveSlotTab = new Map();

/**
 * Prepage modals whose hidden.bs.modal reset listener is already attached.
 *
 * A WeakSet rather than a data attribute, for the same reason as lastActiveSlotTab above.
 *
 * @type {WeakSet<HTMLElement>}
 */
const modalsWithTabReset = new WeakSet();

// A small, distinct palette so each merged option gets a stable, recognizable color across the
// sidebar and the timesheet - cycles if there are more options than colors.
const OPTION_COLOR_PALETTE = ['#0d6efd', '#d63384', '#fd7e14', '#20c997', '#6f42c1', '#dc3545', '#0dcaf0', '#adb5bd'];
const buildOptionColorMap = (optionIds) => {
    const map = new Map();
    optionIds.forEach((id, index) => {
        map.set(Number(id), OPTION_COLOR_PALETTE[index % OPTION_COLOR_PALETTE.length]);
    });
    return map;
};

const SELECTOR = {
    FORMCONTAINER: '.booking-slotbooking-prepage',
    PREPAGEBODY: '.prepage-body',
    CONTINUEBUTTON: ' div.prepage-booking-footer .continue-button',
    INLINESTARTCONTAINER: '.mod-booking-inlinestart',
    INLINESTARTBUTTON: '.inlinestart-continue-btn',
};

const isActuallyVisible = (el) => {
    if (!el) {
        return false;
    }

    if (el.closest('[aria-hidden="true"]')) {
        return false;
    }

    const style = window.getComputedStyle(el);
    if (style.display === 'none' || style.visibility === 'hidden' || style.opacity === '0') {
        return false;
    }

    const rect = el.getBoundingClientRect();
    return rect.width > 0 || rect.height > 0 || el.getClientRects().length > 0;
};

/**
 * Find the form container this init() call is responsible for.
 *
 * With a single [bookingoptionview] shortcode on a page there is only ever one candidate, so
 * picking "the last visible one" happened to work. With two or more independent shortcode
 * instances on the same page (see templates/condition/slotbooking.mustache, which calls
 * init.init({{optionid}}) once per rendered instance), that heuristic made every instance's
 * init() call resolve to the SAME (last) container, leaving every other instance's own markup
 * never bound. When optionid is given, scope the candidate list to that instance's own
 * container(s) first (data-optionid matches the shortcode's primary option) - the modal-vs-
 * inline "prefer the open modal" disambiguation below still applies within that scope, for the
 * case where this same option is also open in a popped-out modal.
 *
 * @param {?number} optionid primary option id of the instance calling init(), or null/undefined
 *                            to fall back to the old page-wide "last visible" heuristic
 * @returns {?HTMLElement}
 */
const getActiveFormContainer = (optionid) => {
    let containers = Array.from(document.querySelectorAll(SELECTOR.FORMCONTAINER))
        .filter(el => isActuallyVisible(el) && el.querySelector('[data-region="slotbooking-form"]'));

    if (optionid !== undefined && optionid !== null) {
        const scoped = containers.filter(el => Number(el.dataset.optionid) === Number(optionid));
        if (scoped.length > 0) {
            containers = scoped;
        }
    }

    if (containers.length === 0) {
        return null;
    }

    const modalContainers = containers.filter(el => el.closest('div.modal.show'));
    const preferred = modalContainers.length > 0 ? modalContainers : containers;
    return preferred[preferred.length - 1] || null;
};

const getActiveContinueButton = (container) => {
    if (!container) {
        return null;
    }

    const prepageBody = container.closest(SELECTOR.PREPAGEBODY);
    if (!prepageBody || !isActuallyVisible(prepageBody)) {
        return null;
    }

    return prepageBody.querySelector(SELECTOR.CONTINUEBUTTON);
};

const getInlineStartContinueButton = (container) => {
    if (!container) {
        return null;
    }

    const inlinestart = container.closest(SELECTOR.INLINESTARTCONTAINER);
    if (!inlinestart || !isActuallyVisible(inlinestart)) {
        return null;
    }

    return inlinestart.querySelector(SELECTOR.INLINESTARTBUTTON);
};

const getValidationTriggerButton = (container) => {
    return getActiveContinueButton(container) || getInlineStartContinueButton(container);
};

const parseJson = (value, fallback) => {
    try {
        const parsed = JSON.parse(value || '');
        return parsed && typeof parsed === 'object' ? parsed : fallback;
    } catch {
        return fallback;
    }
};

// The selectable slots come from the data attributes of the slot-calendar-data element
// (slotbooking_form::add_calendar_data()), not from a form input, so the dynamic form does not
// post them back. User-defined day entries get the duration options of their option attached
// here: the server sends them once per option instead of once per day.
const parseSlots = (dataElement) => {
    if (!dataElement) {
        return [];
    }

    const slots = parseJson(dataElement.dataset.slots, []);
    if (!Array.isArray(slots)) {
        return [];
    }
    const durationData = parseJson(dataElement.dataset.durationoptions, {});
    slots.forEach(slot => {
        const data = durationData[String(slot.optionid)];
        if (data && slot.durationoptions === undefined) {
            slot.durationoptions = data.options;
            slot.defaultduration = data.defaultduration;
        }
    });
    return slots;
};

const parseTeacherSelection = (input) => {
    if (!input || !input.value) {
        return {};
    }

    try {
        const parsed = JSON.parse(input.value || '{}');
        return parsed && typeof parsed === 'object' ? parsed : {};
    } catch {
        return {};
    }
};

const serializeTeacherSelection = (input, selection) => {
    if (!input) {
        return;
    }
    input.value = JSON.stringify(selection || {});
};

const getSelectionInput = (container) => {
    return container.querySelector('input[name="slot_selection"]')
        || container.querySelector('select[name="slot_selection"]')
        || container.querySelector('select[name="slot_selection[]"]');
};

const toDayKey = (timestamp, timezone) => {
    try {
        const formatter = new Intl.DateTimeFormat('en-CA', {
            timeZone: timezone || undefined,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
        });
        return formatter.format(new Date(Number(timestamp) * 1000));
    } catch {
        return '';
    }
};

/**
 * Whether a userdefined booking may run on past this day's closing time.
 *
 * Only for options open around the clock (00:00 - 24:00): the next day then continues seamlessly,
 * so a start in the evening with a duration of several hours or days is a valid range (car sharing:
 * Friday 16:00 to Sunday 18:00). The server checks the whole range (is_within_slot_openings(),
 * maximum days per slot). With any other opening hours a slot must end by closing time.
 *
 * @param {Object} daySlot day entry of the custom calendar
 * @returns {boolean}
 */
const runsPastClosing = (daySlot) => String(daySlot?.openingtime || '') === '00:00'
    && String(daySlot?.closingtime || '') === '24:00';

const snapStartTimestamp = (timestamp, openFrom, openUntil, duration, intervalSeconds, pastClosing = false) => {
    const minStart = Number(openFrom || 0);
    const interval = Math.max(1, Number(intervalSeconds || 0));
    const maxStart = pastClosing
        ? Math.max(minStart, Number(openUntil || 0) - interval)
        : Math.max(minStart, Number(openUntil || 0) - Math.max(1, Number(duration || 0)));
    const raw = Math.max(minStart, Math.min(Number(timestamp || 0), maxStart));
    const stepsFromOpen = Math.ceil((raw - minStart) / interval);
    const snapped = minStart + (Math.max(0, stepsFromOpen) * interval);
    return Math.max(minStart, Math.min(snapped, maxStart));
};


/**
 * Date ("YYYY-MM-DD") and time ("HH:MM") of a timestamp in the form's time zone, for the native
 * date and time inputs of the start/end mode.
 *
 * @param {number} timestamp seconds
 * @param {string} timezone
 * @returns {{date: string, time: string}}
 */
const toZonedInputValues = (timestamp, timezone) => {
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
        return {date: '', time: ''};
    }
    const get = (type) => parts.find(part => part.type === type)?.value || '';
    return {date: `${get('year')}-${get('month')}-${get('day')}`, time: `${get('hour')}:${get('minute')}`};
};

/**
 * Timestamp of a date and time typed into the native inputs, read in the form's time zone.
 *
 * @param {string} date "YYYY-MM-DD"
 * @param {string} time "HH:MM"
 * @param {string} timezone
 * @returns {number} seconds, 0 when incomplete
 */
const fromZonedInputValues = (date, time, timezone) => {
    const [year, month, day] = String(date || '').split('-').map(Number);
    const [hour, minute] = String(time || '').split(':').map(Number);
    if ([year, month, day, hour, minute].some(value => !Number.isFinite(value))) {
        return 0;
    }
    const wanted = Date.UTC(year, month - 1, day, hour, minute) / 1000;
    let timestamp = wanted;
    // Two rounds settle the zone offset, also on the days the clock changes.
    for (let round = 0; round < 2; round++) {
        const shown = toZonedInputValues(timestamp, timezone);
        const [sy, smo, sd] = shown.date.split('-').map(Number);
        const [sh, smi] = shown.time.split(':').map(Number);
        timestamp += wanted - Date.UTC(sy, smo - 1, sd, sh, smi) / 1000;
    }
    return timestamp;
};

// Quick choices for the end in the start/end mode, used when the option offers these durations.
const END_QUICK_DURATIONS = [3600, 7200, 10800, 18000, 86400, 172800];

// Starts the change mode of the booking calendar for an own booking: detail {optionid, baid, slotkey, start}.
export const SLOT_EDIT_EVENT = 'mod_booking:slotedit';

// Start/end mode: a day chosen in the picker opens that day's editor, which then opens the time picker.
let pendingStartSheet = false;

// Minimum vertical space given to each hour of the opening window, so the timeline stays
// readable even when opening/closing time span most of the day. Taller-than-viewport
// timelines scroll inside their wrapper (see .booking-slot-timeline-wrapper--scroll) instead
// of stretching the page.
const TIMELINE_MIN_PX_PER_HOUR = 30;
const TIMELINE_MIN_HEIGHT_PX = 160;
const TIMELINE_TARGET_PX_PER_TICK = 50;

const renderCustomDayEditor = (
    container,
    daySlot,
    hiddenStartInput,
    durationSelect,
    timeFormatter,
    legendLabels = {},
    onOwnSlotEdit = () => null,
    options = {}
) => {
    if (!daySlot || !hiddenStartInput || !durationSelect) {
        return;
    }
    // Change mode (see slotbooking_form::get_edit_target()): a running booking keeps its start.
    const edit = options.edit || null;
    const lockedStart = edit?.running ? Number(edit.start) : 0;

    const openFrom = Number(daySlot.openfrom || 0);
    const openUntil = Number(daySlot.openuntil || 0);
    const startIntervalMinutes = Math.max(1, Number(daySlot.startintervalminutes || 30));
    const startIntervalSeconds = startIntervalMinutes * 60;
    if (openFrom <= 0 || openUntil <= openFrom) {
        return;
    }
    const pastClosing = runsPastClosing(daySlot);
    // Latest start of this day for a duration: by closing time, or (open around the clock) the
    // last start interval of the day - the booking then continues into the following days.
    const latestStart = (duration) => (pastClosing
        ? Math.max(openFrom, openUntil - startIntervalSeconds)
        : Math.max(openFrom, openUntil - Math.max(1, duration)));

    container.innerHTML = '';

    // Nothing is preselected: the user picks the start in the timeline or the start select. Only a
    // start already chosen on this day comes back (e.g. after a validation error re-renders the form).
    const existingStart = Number(hiddenStartInput.value || 0);
    const selectedDuration = Number(durationSelect.value || 0);
    const hasExistingStart = lockedStart > 0 || (existingStart >= openFrom && existingStart < openUntil);
    const defaultStart = Math.max(openFrom, Math.min(existingStart, latestStart(selectedDuration)));

    const info = document.createElement('div');
    info.className = 'small text-muted mb-2';
    info.textContent = `${daySlot.daylabel}: ${toTimeValue(openFrom, timeFormatter)} - ${toTimeValue(openUntil, timeFormatter)}`;
    container.appendChild(info);

    const controls = document.createElement('div');
    controls.className = 'd-flex align-items-center flex-wrap gap-2 mb-2';

    const durationLabel = document.createElement('label');
    durationLabel.className = 'small mb-0';
    durationLabel.textContent = legendLabels.duration || 'Duration';
    controls.appendChild(durationLabel);

    durationSelect.classList.add('booking-slot-duration-select', 'form-select-sm');
    controls.appendChild(durationSelect);

    const label = document.createElement('label');
    label.className = 'small mb-0 ms-2';
    label.textContent = legendLabels.start || 'Start';
    controls.appendChild(label);

    const timeInput = document.createElement('select');
    timeInput.className = 'form-select form-select-sm booking-slot-time-input';
    // Only genuinely bookable starts: from the opening time up to closing time minus the
    // chosen duration (open around the clock: every start of the day, see latestStart()), on the
    // configured start interval. A <select> also ends at its last
    // entry, unlike the native time input whose hour/minute wheels wrap around endlessly.
    // Without a chosen start the select shows a placeholder first ("Choose...").
    const rebuildStartOptions = (duration, withPlaceholder = false) => {
        const maxStart = latestStart(duration);
        const previous = timeInput.value;
        timeInput.innerHTML = '';
        if (withPlaceholder) {
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = legendLabels.startchoose || '...';
            timeInput.appendChild(placeholder);
        }
        for (let ts = openFrom; ts <= maxStart; ts += startIntervalSeconds) {
            const option = document.createElement('option');
            option.value = String(ts);
            option.textContent = toTimeValue(ts, timeFormatter);
            timeInput.appendChild(option);
        }
        if (previous && timeInput.querySelector(`option[value="${previous}"]`)) {
            timeInput.value = previous;
        }
    };

    controls.appendChild(timeInput);
    // Always in the form: the duration select is submitted, also when the start/end inputs replace it.
    container.appendChild(controls);

    // Start/end mode (setting slot_custom_time_input): start and end each with a day and a time button
    // that open the own picker (see slotbooking/time_sheet.js) - the same on every device, large
    // enough for thumbs, and only offering times that can be booked. The hidden start and the
    // duration select stay the values that are submitted; the end only chooses a duration the
    // option offers.
    const startEnd = options.timeInputMode === 'startend' ? {} : null;
    if (startEnd) {
        const timezone = options.timezone || '';
        const dayKeyOf = (timestamp) => toDayKey(timestamp, timezone);
        const editorDay = dayKeyOf(openFrom);
        const durations = () => Array.from(durationSelect.options)
            .map(option => Number(option.value || 0))
            .filter(value => value > 0)
            .sort((a, b) => a - b);
        const durationLabel = (value) => Array.from(durationSelect.options)
            .find(option => Number(option.value) === Number(value))?.textContent || '';
        const format = (template, value) => String(template || '').replace('{$a}', value);

        // All days of the option (bookings can run over several days), else just this one.
        const allDays = () => {
            const list = typeof options.getDaySlots === 'function' ? options.getDaySlots() : [];
            return Array.isArray(list) && list.length > 0 ? list : [daySlot];
        };
        const slotForDay = (dayKey) => allDays().find(slot => dayKeyOf(Number(slot.start || slot.openfrom)) === dayKey);
        // Every booking of the option, once (each day lists the bookings that touch it).
        const busyRanges = (() => {
            const seen = new Map();
            allDays().forEach(slot => (Array.isArray(slot.bookedranges) ? slot.bookedranges : []).forEach(range => {
                const start = Number(range.start || 0);
                const end = Number(range.end || 0);
                // The booking being changed does not block its own new time.
                if (end > start && !Number(range.editing || 0)) {
                    seen.set(`${start}:${end}`, {start, end});
                }
            }));
            return Array.from(seen.values());
        })();
        const capacity = Math.max(1, Number(daySlot.capacity || 1));
        // Whether the time from - until is taken: as many bookings at the same moment as places.
        const isTaken = (from, until) => {
            const hits = busyRanges.filter(range => range.start < until && range.end > from);
            if (hits.length < capacity) {
                return false;
            }
            if (capacity <= 1) {
                return true;
            }
            const points = hits.flatMap(range => [[Math.max(range.start, from), 1], [Math.min(range.end, until), -1]])
                .sort((a, b) => a[0] - b[0] || a[1] - b[1]);
            let running = 0;
            return points.some(([, delta]) => {
                running += delta;
                return running >= capacity;
            });
        };

        // Starts of a day on its start interval; free when the shortest duration fits.
        const startEntries = (dayKey) => {
            const slot = slotForDay(dayKey);
            const offered = durations();
            if (!slot || offered.length === 0) {
                return [];
            }
            const from = Number(slot.openfrom || 0);
            const until = Number(slot.openuntil || 0);
            const interval = Math.max(1, Number(slot.startintervalminutes || 30)) * 60;
            const shortest = offered[0];
            const last = runsPastClosing(slot) ? until - interval : until - shortest;
            const entries = [];
            for (let ts = from; ts <= last; ts += interval) {
                const busy = isTaken(ts, ts + shortest);
                entries.push({ts, valid: !busy, busy});
            }
            return entries;
        };
        // Ends of a day: the start plus each offered duration that ends on that day.
        const endEntries = (dayKey) => {
            const start = Number(hiddenStartInput.value || 0);
            if (start <= 0) {
                return [];
            }
            return durations()
                .map(value => start + value)
                .filter(ts => dayKeyOf(ts) === dayKey)
                .map(ts => {
                    const busy = isTaken(start, ts);
                    const inHours = pastClosing || ts <= openUntil;
                    const later = !lockedStart || ts > Number(edit.end);
                    return {ts, valid: inHours && !busy && later, busy};
                });
        };

        const pickButton = (aria, onClick) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'booking-slot-startend-pick';
            button.setAttribute('aria-label', aria);
            button.addEventListener('click', () => onClick(button));
            return button;
        };
        const fillDay = (button, dayKey) => {
            button.replaceChildren();
            if (!dayKey) {
                button.append(document.createTextNode('--.--.----'));
            } else {
                const label = dayButtonLabel(dayKey);
                const weekday = document.createElement('span');
                weekday.className = 'booking-slot-startend-weekday';
                weekday.textContent = label.weekday;
                button.append(weekday, document.createTextNode(label.date));
            }
            const chevron = document.createElement('span');
            chevron.className = 'booking-slot-startend-chev';
            chevron.setAttribute('aria-hidden', 'true');
            chevron.textContent = '▾';
            button.appendChild(chevron);
        };
        const fillTime = (button, timestamp) => {
            button.replaceChildren(document.createTextNode(timestamp > 0 ? zonedParts(timestamp, timezone).time : '--:--'));
            const chevron = document.createElement('span');
            chevron.className = 'booking-slot-startend-chev';
            chevron.setAttribute('aria-hidden', 'true');
            chevron.textContent = '▾';
            button.appendChild(chevron);
        };
        const row = (title, dayButton, timeButton) => {
            const wrap = document.createElement('div');
            wrap.className = 'booking-slot-startend-row';
            const caption = document.createElement('div');
            caption.className = 'booking-slot-startend-label';
            caption.textContent = title;
            const pair = document.createElement('div');
            pair.className = 'booking-slot-startend-pair';
            pair.append(dayButton, timeButton);
            wrap.append(caption, pair);
            return wrap;
        };

        // A new start whose end cannot stay (see durationKeepingEnd()): the end is the start plus the
        // default duration (the shortest one).
        const applyDefaultDuration = () => {
            const defaultDuration = Number(daySlot.defaultduration || 0);
            if (defaultDuration > 0 && durations().includes(defaultDuration)) {
                durationSelect.value = String(defaultDuration);
            }
        };
        const defaultDurationValue = () => {
            const defaultDuration = Number(daySlot.defaultduration || 0);
            return durations().includes(defaultDuration) ? defaultDuration : (durations()[0] || 0);
        };
        // The end chosen so far (0 without a start).
        const currentEnd = () => {
            const start = Number(hiddenStartInput.value || 0);
            return start > 0 ? start + Number(durationSelect.value || 0) : 0;
        };
        // A new start keeps the end chosen so far (e.g. the return day from the month view) when it
        // still fits: after the new start, a duration the option offers, free, and within the opening
        // hours of the start day unless bookings run past closing. Returns that duration, else 0 -
        // then the end follows the start by the default duration.
        const durationKeepingEnd = (newStart, end) => {
            const duration = end - newStart;
            if (newStart <= 0 || duration <= 0 || !durations().includes(duration) || isTaken(newStart, end)) {
                return 0;
            }
            if (!pastClosing) {
                const slot = slotForDay(dayKeyOf(newStart));
                if (!slot || end > Number(slot.openuntil || 0)) {
                    return 0;
                }
            }
            return duration;
        };

        startEnd.openStart = (returnFocus) => openTimeSheet({
            anchor: container,
            title: legendLabels.start || 'Start',
            timezone,
            dayKey: editorDay,
            entries: startEntries,
            current: Number(hiddenStartInput.value || 0),
            preview: (ts) => {
                const kept = durationKeepingEnd(ts, currentEnd());
                const until = ts + (kept || defaultDurationValue());
                const untilDay = dayKeyOf(until);
                return {
                    text: `${shortDayLabel(editorDay)} ${zonedParts(ts, timezone).time} → `
                        + `${untilDay === editorDay ? '' : shortDayLabel(untilDay) + ' '}${zonedParts(until, timezone).time}`,
                    small: kept ? durationLabel(kept) : format(legendLabels.endfollows, durationLabel(defaultDurationValue())),
                };
            },
            okLabel: (ts) => `${legendLabels.start || 'Start'} ${zonedParts(ts, timezone).time}`,
            onPick: (ts) => {
                const kept = durationKeepingEnd(ts, currentEnd());
                if (kept) {
                    durationSelect.value = String(kept);
                } else {
                    applyDefaultDuration();
                }
                syncStart(ts);
            },
            returnFocus,
        });
        startEnd.openEnd = (returnFocus) => {
            const start = Number(hiddenStartInput.value || 0);
            const offered = durations();
            if (start <= 0 || offered.length === 0) {
                return;
            }
            const lastDay = dayKeyOf(start + offered[offered.length - 1]);
            const days = [];
            for (let offset = 0, key = editorDay; key <= lastDay && offset <= 31; offset++, key = shiftDayKey(editorDay, offset)) {
                days.push({key, offset});
            }
            const current = start + Number(durationSelect.value || 0);
            openTimeSheet({
                anchor: container,
                title: legendLabels.end || 'End',
                timezone,
                dayKey: dayKeyOf(current),
                days,
                entries: endEntries,
                current,
                preview: (ts) => {
                    const untilDay = dayKeyOf(ts);
                    return {
                        text: `${shortDayLabel(editorDay)} ${zonedParts(start, timezone).time} → `
                            + `${untilDay === editorDay ? '' : shortDayLabel(untilDay) + ' '}${zonedParts(ts, timezone).time}`,
                        small: durationLabel(ts - start),
                    };
                },
                okLabel: (ts) => `${legendLabels.end || 'End'} ${zonedParts(ts, timezone).time}`,
                onPick: (ts) => {
                    durationSelect.value = String(ts - start);
                    syncStart(start);
                },
                returnFocus,
            });
        };
        // The day of the start: a month to choose from, then the time of that day.
        const openStartDay = (returnFocus) => {
            const bookableDays = allDays()
                .filter(slot => Number(slot.bookable || 0) === 1)
                .map(slot => dayKeyOf(Number(slot.start || slot.openfrom)))
                .sort();
            if (bookableDays.length === 0) {
                return;
            }
            const start = Number(hiddenStartInput.value || 0);
            openDateSheet({
                anchor: container,
                title: legendLabels.startdate || 'Start date',
                selected: start > 0 ? dayKeyOf(start) : editorDay,
                first: bookableDays[0],
                last: bookableDays[bookableDays.length - 1],
                enabled: (dayKey) => bookableDays.includes(dayKey),
                onPick: (dayKey) => {
                    if (dayKey === editorDay) {
                        startEnd.openStart(returnFocus);
                        return;
                    }
                    // Another day: the calendar opens it (with the same time of day, if one was
                    // chosen), its editor then opens the time picker.
                    const previous = hiddenStartInput.value;
                    const previousDuration = durationSelect.value;
                    const end = currentEnd();
                    const newStart = start > 0 ? fromZonedInputValues(dayKey, zonedParts(start, timezone).time, timezone) : 0;
                    hiddenStartInput.value = String(newStart);
                    const kept = durationKeepingEnd(newStart, end);
                    if (kept) {
                        durationSelect.value = String(kept);
                    } else {
                        applyDefaultDuration();
                    }
                    pendingStartSheet = true;
                    if (typeof options.onDayRequested === 'function' && options.onDayRequested(dayKey)) {
                        return;
                    }
                    pendingStartSheet = false;
                    hiddenStartInput.value = previous;
                    durationSelect.value = previousDuration;
                    startEnd.update();
                    startEnd.say(legendLabels.daynotbookable || '');
                },
                returnFocus,
            });
        };

        startEnd.startDay = pickButton(legendLabels.startdate || 'Start date', openStartDay);
        startEnd.startTime = pickButton(legendLabels.starttime || 'Start time', startEnd.openStart);
        startEnd.endDay = pickButton(legendLabels.enddate || 'End date', startEnd.openEnd);
        startEnd.endTime = pickButton(legendLabels.endtime || 'End time', startEnd.openEnd);
        startEnd.duration = document.createElement('div');
        startEnd.duration.className = 'booking-slot-startend-duration';
        startEnd.chips = document.createElement('div');
        startEnd.chips.className = 'booking-slot-startend-chips';
        startEnd.note = document.createElement('div');
        startEnd.note.className = 'small booking-slot-startend-note';
        startEnd.note.setAttribute('aria-live', 'polite');

        const box = document.createElement('div');
        box.className = 'booking-slot-startend mb-2';
        const endRow = row(legendLabels.end || 'End', startEnd.endDay, startEnd.endTime);
        endRow.appendChild(startEnd.chips);
        box.append(row(legendLabels.start || 'Start', startEnd.startDay, startEnd.startTime), startEnd.duration, endRow,
            startEnd.note);
        // Hidden, not removed: d-flex would win over a plain display style.
        controls.classList.remove('d-flex');
        controls.style.display = 'none';
        container.appendChild(box);

        let noteTimer = null;
        startEnd.say = (text) => {
            startEnd.note.textContent = text;
            window.clearTimeout(noteTimer);
            noteTimer = window.setTimeout(() => {
                startEnd.note.textContent = '';
            }, 5000);
        };

        // Chips: the common durations the option offers, else its first ones.
        const chipValues = (() => {
            const offered = durations();
            const common = END_QUICK_DURATIONS.filter(value => offered.includes(value));
            return common.length >= 2 ? common : offered.slice(0, 4);
        })();
        startEnd.chipButtons = chipValues.map(value => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-outline-secondary booking-slot-startend-chip';
            button.textContent = durationLabel(value) || String(value);
            button.dataset.duration = String(value);
            button.addEventListener('click', () => {
                const start = Number(hiddenStartInput.value || 0);
                if (start > 0) {
                    durationSelect.value = String(value);
                    syncStart(start);
                }
            });
            startEnd.chips.appendChild(button);
            return button;
        });

        // The buttons show the chosen range; without a start only the day is filled in.
        startEnd.update = () => {
            const start = Number(hiddenStartInput.value || 0);
            const duration = Math.max(0, Number(durationSelect.value || 0));
            fillDay(startEnd.startDay, start > 0 ? dayKeyOf(start) : editorDay);
            fillTime(startEnd.startTime, start);
            fillDay(startEnd.endDay, start > 0 ? dayKeyOf(start + duration) : '');
            fillTime(startEnd.endTime, start > 0 ? start + duration : 0);
            startEnd.duration.textContent = start > 0 ? durationLabel(duration) : '';
            startEnd.endDay.disabled = start <= 0;
            startEnd.endTime.disabled = start <= 0;
            startEnd.startDay.disabled = lockedStart > 0;
            startEnd.startTime.disabled = lockedStart > 0;
            startEnd.chipButtons.forEach(button => {
                button.disabled = start <= 0;
                const active = start > 0 && Number(button.dataset.duration) === duration;
                button.classList.toggle('btn-primary', active);
                button.classList.toggle('btn-outline-secondary', !active);
                button.setAttribute('aria-pressed', String(active));
            });
        };
    }

    const startHint = document.createElement('div');
    startHint.className = 'small text-muted mb-2 booking-slot-start-hint';
    startHint.textContent = legendLabels.starthint || '';
    container.appendChild(startHint);

    const legend = document.createElement('div');
    legend.className = 'd-flex align-items-center gap-3 mb-1';
    [
        {className: 'booking-slot-legend-swatch--mine', text: legendLabels.mine || 'Your booking'},
        {className: 'booking-slot-legend-swatch--blocked', text: legendLabels.blocked || 'Not bookable'},
    ].forEach(item => {
        const entry = document.createElement('div');
        entry.className = 'd-flex align-items-center gap-1 small text-muted';

        const swatch = document.createElement('span');
        swatch.className = `booking-slot-legend-swatch ${item.className}`;
        entry.appendChild(swatch);

        const text = document.createElement('span');
        text.textContent = item.text;
        entry.appendChild(text);

        legend.appendChild(entry);
    });
    container.appendChild(legend);

    const timelineScroll = document.createElement('div');
    timelineScroll.className = 'booking-slot-timeline-wrapper--scroll';
    container.appendChild(timelineScroll);

    const timelineWrapper = document.createElement('div');
    timelineWrapper.className = 'booking-slot-timeline-wrapper d-flex align-items-stretch gap-1';
    timelineScroll.appendChild(timelineWrapper);

    const timelineSpan = openUntil - openFrom;
    const timelineHeight = Math.max(
        TIMELINE_MIN_HEIGHT_PX,
        Math.round((timelineSpan / 3600) * TIMELINE_MIN_PX_PER_HOUR)
    );

    const labelsCol = document.createElement('div');
    labelsCol.className = 'booking-slot-timeline-labels position-relative flex-shrink-0';
    labelsCol.style.height = `${timelineHeight}px`;
    timelineWrapper.appendChild(labelsCol);

    const timeline = document.createElement('div');
    timeline.className = 'booking-slot-timeline booking-slot-timeline--clickable border rounded position-relative flex-grow-1';
    timeline.style.height = `${timelineHeight}px`;
    timelineWrapper.appendChild(timeline);

    if (timelineSpan > 0) {
        const tickCandidates = [5 * 60, 10 * 60, 15 * 60, 20 * 60, 30 * 60, 3600, 2 * 3600, 3 * 3600];
        const maxTicks = Math.max(4, Math.floor(timelineHeight / TIMELINE_TARGET_PX_PER_TICK));
        const tickInterval = tickCandidates.find(c => timelineSpan / c <= maxTicks) || 3600;
        const firstTick = Math.ceil(openFrom / tickInterval) * tickInterval;
        for (let tick = firstTick; tick <= openUntil; tick += tickInterval) {
            const ratio = (tick - openFrom) / timelineSpan;

            const lbl = document.createElement('div');
            lbl.className = 'booking-slot-timeline-label position-absolute text-muted';
            lbl.style.top = `${ratio * 100}%`;
            lbl.textContent = toTimeValue(tick, timeFormatter);
            labelsCol.appendChild(lbl);

            const tickLine = document.createElement('div');
            tickLine.className = 'booking-slot-timeline-tick position-absolute';
            tickLine.style.top = `${ratio * 100}%`;
            timeline.appendChild(tickLine);
        }
    }

    const addBookedBlock = (start, end, mine, manageUrl, range = {}) => {
        const span = openUntil - openFrom;
        if (span <= 0) {
            return;
        }

        const clippedStart = Math.max(openFrom, Number(start || 0));
        const clippedEnd = Math.min(openUntil, Number(end || 0));
        if (clippedEnd <= clippedStart) {
            return;
        }

        const top = ((clippedStart - openFrom) / span) * 100;
        const height = ((clippedEnd - clippedStart) / span) * 100;

        if (Number(range.editing || 0)) {
            // The booking being changed is the selection band itself; where it was before stays
            // as an outline below the band ("Before 10:00 - 14:00"), never as a second booking.
            const previous = document.createElement('div');
            previous.className = 'booking-slot-previous position-absolute';
            previous.style.top = `${top}%`;
            previous.style.height = `${Math.max(2, height)}%`;
            previous.textContent = `${legendLabels.editing || ''} ${toTimeValue(clippedStart, timeFormatter)}`
                + ` - ${toTimeValue(clippedEnd, timeFormatter)}`;
            timeline.appendChild(previous);
            return;
        }

        // Use the SAME .booking-slot/--booked look the fixed-type grid draws its own booked slots
        // with (see slot_grid_day.mustache), instead of a bare colored bar, so a userdefined
        // booking reads the same way as every other calendar type.
        const block = document.createElement('div');
        block.className = 'booking-slot booking-slot--booked position-absolute';
        block.style.top = `${top}%`;
        block.style.height = `${Math.max(2, height)}%`;
        block.style.cursor = 'default';

        if (!mine) {
            // Someone else's booking - nothing to click through to, just mark the time as occupied.
            block.title = legendLabels.blocked || 'Not bookable';
            timeline.appendChild(block);
            return;
        }

        // Time + badge share ONE line (unlike the fixed-type grid's separate header/badge-row -
        // see slot_grid_day.mustache): this timeline is much shorter, so there is rarely room for
        // two stacked lines without the badge getting clipped by .booking-slot's overflow:hidden.
        const header = document.createElement('div');
        header.className = 'booking-slot-header';

        const timeLabel = document.createElement('div');
        timeLabel.className = 'booking-slot-time';
        timeLabel.textContent = `${toTimeValue(clippedStart, timeFormatter)} - ${toTimeValue(clippedEnd, timeFormatter)}`;
        header.appendChild(timeLabel);

        // An editable block opens the edit dialog as a whole - no separate link into it.
        if (manageUrl && !range.canedit && !range.candelete && !range.canextend) {
            const link = document.createElement('a');
            link.href = manageUrl;
            link.target = '_blank';
            link.rel = 'noopener';
            link.className = 'booking-slot-badge booking-slot-badge--link';
            link.textContent = legendLabels.mine || 'Booked';
            // Without this, the click also bubbles up to timeline's own click handler (which
            // moves the new-selection band to wherever was clicked) - confusing together with
            // actually navigating away via the link.
            link.addEventListener('click', (event) => event.stopPropagation());
            header.appendChild(link);
        } else {
            const badge = document.createElement('div');
            badge.className = 'booking-slot-badge';
            badge.textContent = legendLabels.mine || 'Booked';
            header.appendChild(badge);
        }
        block.appendChild(header);

        // Editable/deletable own booking (flags from slotbooking_form::get_own_slot_actions()):
        // the whole block switches the calendar into its change mode for this booking instead of the
        // timeline's own click handler, which would otherwise move the new-selection band here.
        // A running booking can still be extended: tapping it must open it, never start a second one.
        if (range.canedit || range.candelete || range.canextend) {
            block.classList.add('booking-slot--editable');
            block.style.cursor = 'pointer';
            block.setAttribute('role', 'button');
            block.tabIndex = 0;
            block.title = (range.canedit || range.candelete ? legendLabels.ownedit : legendLabels.ownextend) || '';
            const open = (event) => {
                event.preventDefault();
                event.stopPropagation();
                onOwnSlotEdit(range);
            };
            block.addEventListener('click', open);
            block.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    open(event);
                }
            });
        }

        timeline.appendChild(block);
    };

    (Array.isArray(daySlot.bookedranges) ? daySlot.bookedranges : []).forEach(range => {
        addBookedBlock(range.start, range.end, Boolean(range.mine), range.manageurl, range);
    });

    const selectionBlock = document.createElement('div');
    selectionBlock.className = 'booking-slot-selection position-absolute';
    selectionBlock.style.top = '0';
    selectionBlock.style.height = '2px';
    // The band can be dragged to move it, its top/bottom handles to resize it. It stays BELOW
    // booked blocks in paint order (see .booking-slot-selection z-index in styles.css), so where it
    // overlaps a booking, that booking's "Booked" link still receives the click.
    const selectionLabel = document.createElement('div');
    selectionLabel.className = 'booking-slot-selection-label';
    selectionBlock.appendChild(selectionLabel);
    const topHandle = document.createElement('div');
    topHandle.className = 'booking-slot-selection-handle booking-slot-selection-handle--top';
    selectionBlock.appendChild(topHandle);
    const bottomHandle = document.createElement('div');
    bottomHandle.className = 'booking-slot-selection-handle booking-slot-selection-handle--bottom';
    selectionBlock.appendChild(bottomHandle);
    timeline.appendChild(selectionBlock);

    const syncStart = (timestamp) => {
        const duration = Math.max(1, Number(durationSelect.value || 0));
        const clamped = lockedStart > 0 ? lockedStart : snapStartTimestamp(
            timestamp,
            openFrom,
            openUntil,
            duration,
            startIntervalSeconds,
            pastClosing
        );
        rebuildStartOptions(duration);
        hiddenStartInput.value = String(clamped);
        timeInput.value = String(clamped);
        selectionBlock.style.display = '';
        startHint.style.display = 'none';

        const span = openUntil - openFrom;
        const top = span > 0 ? ((clamped - openFrom) / span) * 100 : 0;
        const height = span > 0 ? (duration / span) * 100 : 0;
        selectionBlock.style.top = `${Math.max(0, Math.min(100, top))}%`;
        selectionBlock.style.height = `${Math.max(2, Math.min(100, height))}%`;
        selectionLabel.textContent = `${toTimeValue(clamped, timeFormatter)} - ${toTimeValue(clamped + duration, timeFormatter)}`;

        startEnd?.update();

        // Programmatic value assignment above does not fire a native 'change' event; dispatch one
        // so live-validation wiring (see setupInteractiveUi) reacts to every start/duration pick,
        // whether it came from the time input, the duration select, or a timeline click.
        hiddenStartInput.dispatchEvent(new Event('change', {bubbles: true}));
    };

    // Bind 'input' in addition to 'change': 'change' only fires when the time field loses focus,
    // so a submit racing right after typing (a fast user, and reliably behat's "set field" followed
    // immediately by "I follow Continue") would serialize the form BEFORE the hidden start value
    // was ever synced - the previous/default start (the day's opening time) got submitted instead
    // of what is visibly in the field. 'input' fires on every keystroke/programmatic set, so the
    // hidden field is always current by the time anything reads it.
    // No start chosen (yet): no band in the timeline, the placeholder in the select, the hint shown.
    // The hidden start stays 0, which the server rejects on Continue ("Please choose a start time.").
    const clearStart = () => {
        rebuildStartOptions(Math.max(1, Number(durationSelect.value || 0)), true);
        hiddenStartInput.value = '0';
        timeInput.value = '';
        selectionBlock.style.display = 'none';
        startHint.style.display = '';
        startEnd?.update();
        hiddenStartInput.dispatchEvent(new Event('change', {bubbles: true}));
    };

    const synctimefield = () => {
        if (!timeInput.value) {
            clearStart();
            return;
        }
        syncStart(Number(timeInput.value));
    };
    timeInput.addEventListener('change', synctimefield);

    // durationSelect (unlike timeInput/timeline, which are recreated fresh inside `container` on
    // every render) is a PERSISTENT element passed in from outside - renderCustomDayEditor runs
    // again on every day switch and (since the multi-option sidebar) every option switch too.
    // addEventListener would stack one more "change" handler on it each time, each still holding
    // that OLD render's own openFrom/openUntil in its closure; several of them then firing for a
    // single real change event lets a stale one write a wrong, out-of-range timestamp into
    // hiddenStartInput first, which the current (correct) handler's own clamping then pulls all
    // the way back to openFrom - i.e. the start time visibly resets to the day's opening time.
    // Assigning .onchange instead of addEventListener replaces the previous handler outright.
    durationSelect.onchange = () => {
        const start = Number(hiddenStartInput.value || 0);
        if (start > 0) {
            syncStart(start);
        } else {
            clearStart();
        }
    };

    const timestampAt = (clientY) => {
        const rect = timeline.getBoundingClientRect();
        const ratio = rect.height > 0 ? (clientY - rect.top) / rect.height : 0;
        return openFrom + Math.round((openUntil - openFrom) * Math.max(0, Math.min(1, ratio)));
    };

    // Resizing may only produce durations the select actually offers (= what the server accepts),
    // and never one that runs past the given limit (closing time / opening time).
    const nearestDuration = (wanted, maxDuration) => {
        const values = Array.from(durationSelect.options)
            .map(option => Number(option.value || 0))
            .filter(value => value > 0);
        if (values.length === 0) {
            return Math.max(1, Number(durationSelect.value || 0));
        }
        const fitting = values.filter(value => value <= maxDuration);
        const candidates = fitting.length > 0 ? fitting : [Math.min(...values)];
        return candidates.reduce((best, value) => (Math.abs(value - wanted) < Math.abs(best - wanted) ? value : best));
    };

    // Pointer events cover mouse and touch alike. Pointer capture keeps the drag alive when the
    // pointer leaves the band; the mode check stops a handle's bubbling moves from also moving the band.
    let dragState = null;
    const bindDrag = (element, mode) => {
        element.addEventListener('pointerdown', (event) => {
            if (event.button !== 0) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            const start = Number(hiddenStartInput.value || openFrom);
            dragState = {
                mode,
                start,
                end: start + Math.max(1, Number(durationSelect.value || 0)),
                grab: timestampAt(event.clientY) - start,
            };
            element.setPointerCapture(event.pointerId);
        });
        element.addEventListener('pointermove', (event) => {
            if (!dragState || dragState.mode !== mode) {
                return;
            }
            const at = timestampAt(event.clientY);
            if (mode === 'move') {
                syncStart(at - dragState.grab);
            } else if (mode === 'end') {
                durationSelect.value = String(nearestDuration(at - dragState.start, openUntil - dragState.start));
                syncStart(dragState.start);
            } else {
                // Top edge: the end stays put, start and duration follow the pointer.
                const duration = nearestDuration(dragState.end - at, dragState.end - openFrom);
                durationSelect.value = String(duration);
                syncStart(dragState.end - duration);
            }
        });
        const endDrag = () => {
            dragState = null;
        };
        element.addEventListener('pointerup', endDrag);
        element.addEventListener('pointercancel', endDrag);
    };
    bindDrag(selectionBlock, 'move');
    bindDrag(topHandle, 'start');
    bindDrag(bottomHandle, 'end');

    timeline.addEventListener('click', (event) => {
        // A drag on the band ends in a click on it - that must not re-place the band.
        if (event.target.closest('.booking-slot-selection')) {
            return;
        }
        syncStart(timestampAt(event.clientY));
    });

    if (hasExistingStart) {
        syncStart(defaultStart);
    } else {
        clearStart();
    }

    // The day of the start was changed in the picker: this day's editor goes on with its time.
    if (startEnd && pendingStartSheet) {
        pendingStartSheet = false;
        startEnd.openStart(startEnd.startTime);
    }
};


const getSelectedSlotKeys = (selectionInput) => {
    if (!selectionInput) {
        return [];
    }

    if (selectionInput.tagName === 'SELECT') {
        if (selectionInput.multiple) {
            return Array.from(selectionInput.selectedOptions || [])
                .map(option => String(option.value || '').trim())
                .filter(Boolean);
        }

        const singleValue = String(selectionInput.value || '').trim();
        return singleValue ? [singleValue] : [];
    }

    return String(selectionInput.value || '')
        .split(',')
        .map(value => value.trim())
        .filter(Boolean);
};

const ensureTeacherContainer = (container, anchor) => {
    let teacherContainer = container.querySelector('[data-region="slot-teacher-selection"]');
    if (teacherContainer) {
        return teacherContainer;
    }

    teacherContainer = document.createElement('div');
    teacherContainer.dataset.region = 'slot-teacher-selection';
    teacherContainer.className = 'mt-3';

    if (anchor && anchor.parentNode) {
        anchor.parentNode.insertBefore(teacherContainer, anchor.nextSibling);
    } else {
        container.appendChild(teacherContainer);
    }

    return teacherContainer;
};

const ensureFeedbackRegion = (container, anchor) => {
    let feedbackRegion = container.querySelector('[data-region="slot-live-feedback"]');
    if (feedbackRegion) {
        return feedbackRegion;
    }

    feedbackRegion = document.createElement('div');
    feedbackRegion.dataset.region = 'slot-live-feedback';
    feedbackRegion.className = 'small mt-2';
    feedbackRegion.setAttribute('aria-live', 'polite');

    if (anchor && anchor.parentNode) {
        anchor.parentNode.insertBefore(feedbackRegion, anchor.nextSibling);
    } else {
        container.appendChild(feedbackRegion);
    }

    return feedbackRegion;
};

/**
 * Container for the selected-slots summary, inserted right below the calendar+timeline row.
 *
 * Same lazy pattern as ensureTeacherContainer/ensureFeedbackRegion above: the region is created
 * client-side rather than by the mform, and lives INSIDE the reloadable form region, so a
 * dynamicForm.load() disposes of it and the next setupInteractiveUi() run recreates it.
 *
 * @param {HTMLElement} container
 * @param {HTMLElement} anchor element to insert after
 * @returns {HTMLElement}
 */
const ensureSelectionSummary = (container, anchor) => {
    let summaryRegion = container.querySelector('[data-region="slot-selection-summary"]');
    if (summaryRegion) {
        return summaryRegion;
    }

    summaryRegion = document.createElement('div');
    summaryRegion.dataset.region = 'slot-selection-summary';

    if (anchor && anchor.parentNode) {
        anchor.parentNode.insertBefore(summaryRegion, anchor.nextSibling);
    } else {
        container.appendChild(summaryRegion);
    }

    return summaryRegion;
};

const renderTeacherSelection = async(
    teacherContainer,
    selectedSlotKeys,
    slotsMap,
    requiredCount,
    hiddenInput,
    examinersLabel,
    memory = null,
    onSelectionChange = null
) => {
    const currentSelection = parseTeacherSelection(hiddenInput);

    const selectedSet = new Set(selectedSlotKeys);
    Object.keys(currentSelection).forEach(slotKey => {
        if (!selectedSet.has(slotKey)) {
            // Switching the day/slot changes the slot KEY, so a pruned entry used to mean the
            // examiner the user had already picked was silently forgotten. Remember the choice
            // instead and re-apply it below to the newly selected slot - but only where that
            // examiner is actually offered there, so someone unavailable on the new day drops out.
            if (memory && Array.isArray(currentSelection[slotKey]) && currentSelection[slotKey].length > 0) {
                memory.ids = currentSelection[slotKey].map(id => Number(id) || 0).filter(id => id > 0);
            }
            delete currentSelection[slotKey];
        }
    });

    if (requiredCount <= 0 || selectedSlotKeys.length === 0) {
        teacherContainer.innerHTML = '';
        serializeTeacherSelection(hiddenInput, {});
        return;
    }

    const rows = [];
    selectedSlotKeys.forEach(slotKey => {
        const slot = slotsMap.get(slotKey);
        if (!slot) {
            return;
        }

        const teachers = Array.isArray(slot.teachers) ? slot.teachers : [];
        const availableIds = teachers
            .map(teacher => Number(teacher.id || 0))
            .filter(id => id > 0);

        // Fall back to the remembered choice (see the pruning loop above) for a slot the user has
        // not explicitly picked an examiner for yet. availableIds does the availability check:
        // a carried-over examiner who is not offered for THIS slot never survives the filter.
        let existing = Array.isArray(currentSelection[slotKey]) ? currentSelection[slotKey] : [];
        if (existing.length === 0 && memory && Array.isArray(memory.ids)) {
            existing = memory.ids;
        }
        const preselected = existing
            .map(id => Number(id || 0))
            .filter(id => id > 0 && availableIds.includes(id));

        // Write the carry-over back, so the hidden field (and with it the live validation and the
        // form submit) actually carries the examiner the box is showing as selected.
        if (preselected.length > 0) {
            currentSelection[slotKey] = preselected;
            if (memory) {
                memory.ids = preselected;
            }
        } else {
            // Nothing chosen for this slot key is offered here. That happens whenever a merged
            // calendar switches option at the SAME time: the wire key stays identical, so the
            // pruning loop above keeps the previous option's examiner. Left in place it would be
            // serialized below and submitted with the new option - the box shows no examiner,
            // yet validation rejects the booking with "slot no longer available".
            delete currentSelection[slotKey];
        }
        const options = [];
        teachers.forEach(teacher => {
            const id = Number(teacher.id || 0);
            if (id <= 0) {
                return;
            }
            options.push({
                value: String(id),
                label: String(teacher.fullname || id),
                selected: preselected.includes(id),
            });
        });

        rows.push({
            slotkey: slotKey,
            slotlabel: `${slot.daylabel || ''} · ${slot.timelabel || slotKey}`,
            multiple: requiredCount > 1,
            size: Math.min(8, Math.max(requiredCount + 1, teachers.length)),
            showempty: requiredCount <= 1,
            options,
        });
    });

    const {html, js} = await Templates.renderForPromise('mod_booking/slotbooking/slot_teacher_select', {
        heading: `${examinersLabel}: ${requiredCount}`,
        rows,
    });
    Templates.replaceNodeContents(teacherContainer, html, js);

    teacherContainer.querySelectorAll('select[data-slot-key]').forEach(select => {
        const slotKey = select.dataset.slotKey;
        const persistSelection = () => {
            const selectedIds = Array.from(select.selectedOptions || [])
                .map(option => Number(option.value || 0))
                .filter(id => id > 0);

            const normalized = Array.from(new Set(selectedIds));
            if (requiredCount > 0 && normalized.length > requiredCount) {
                normalized.splice(requiredCount);
            }

            if (normalized.length === 0) {
                delete currentSelection[slotKey];
                if (memory) {
                    // Actively clearing the examiner must not be undone by the carry-over on the
                    // next day change.
                    memory.ids = [];
                }
            } else {
                currentSelection[slotKey] = normalized;
                if (memory) {
                    memory.ids = normalized.slice();
                }
            }

            serializeTeacherSelection(hiddenInput, currentSelection);

            // Picking an examiner is what turns an otherwise-complete selection valid, so the live
            // pre-validation has to run again. Without this the error stayed on screen forever, no
            // matter what the user chose - it was only ever re-run on a slot_selection change.
            if (onSelectionChange) {
                onSelectionChange();
            }
        };

        select.addEventListener('change', persistSelection);
    });

    serializeTeacherSelection(hiddenInput, currentSelection);
};

/**
 * Init function.
 *
 * @param {?number} callsiteoptionid primary option id of the shortcode instance calling init()
 *                            (see templates/condition/slotbooking.mustache) - scopes container
 *                            lookup to this instance so multiple independent shortcodes on one
 *                            page don't clobber each other. Optional for backwards compatibility.
 */
export async function init(callsiteoptionid) {
    const container = getActiveFormContainer(callsiteoptionid);
    if (!container) {
        return;
    }

    const optionid = container.dataset.optionid;
    const userid = container.dataset.userid;
    const formRegion = container.querySelector('[data-region="slotbooking-form"]');
    if (!formRegion) {
        return;
    }

    // With calendar="compact" in the bookingoptionview shortcode, the compact calendar replaces
    // the month grid and the day timeline (see compact_calendar_picker.js). The container is not
    // part of the reloaded form, so this holds for every setupInteractiveUi() run.
    const compactCalendar = container.dataset.calendar === 'compact';
    const compactCalendarDisplay = {
        locale: container.dataset.calendarLocale || 'en',
        firstDay: Number(container.dataset.calendarFirstday || 1),
        hour12: container.dataset.calendarHour12 === '1',
    };

    // Multi-option sidebar: container.dataset.optionids (JSON array, primary id first) is only
    // present when the calendar merges more than one option's slots - see
    // templates/condition/slotbooking.mustache and bo_availability/conditions/slotbooking.php.
    let allOptionIds = [Number(optionid) || 0];
    try {
        const parsedIds = JSON.parse(container.dataset.optionids || '[]');
        if (Array.isArray(parsedIds) && parsedIds.length > 0) {
            allOptionIds = parsedIds.map(id => Number(id)).filter(id => id > 0);
        }
    } catch {
        allOptionIds = [Number(optionid) || 0];
    }
    const additionalOptionIds = allOptionIds.filter(id => id !== Number(optionid));
    const optionColors = buildOptionColorMap(allOptionIds);

    // The optionid that currently "owns" the user's selection - starts as the primary option and
    // switches whenever the user picks a slot belonging to a different merged-in option (see
    // enforceSingleOptionSelection() below). This is what actually gets booked on Continue.
    let activeOptionId = Number(optionid) || 0;
    let calendarPickerInstance = null;
    const slotbookingSwitchedOptionMessage = await getString('slotbooking_switched_option', 'mod_booking');
    const slotbookingNoCustomDayAvailableMessage = await getString('slotbooking_no_custom_day_available', 'mod_booking');
    const slotbookingDurationLabel = await getString('slot_booking_duration', 'mod_booking');
    const slotbookingStartLabel = await getString('slot_booking_start', 'mod_booking');
    const slotbookingStartChoose = await getString('slot_booking_start_choose', 'mod_booking');
    const slotbookingStartHint = await getString('slot_booking_start_hint', 'mod_booking');
    const slotbookingOwnEditHint = await getString('slot_own_edit_hint', 'mod_booking');
    const slotbookingOwnExtendHint = await getString('slot_own_extend_hint', 'mod_booking');
    const slotDayBookableLabel = await getString('slot_calendar_day_bookable', 'mod_booking');
    const slotDayNotBookableLabel = await getString('notbookable', 'mod_booking');
    const slotbookingBookBarChoose = await getString('slot_bookbar_choose', 'mod_booking');
    const startEndLabels = await Promise.all([
        getString('slot_booking_end', 'mod_booking'),
        getString('slot_booking_start_date', 'mod_booking'),
        getString('slot_booking_start_time', 'mod_booking'),
        getString('slot_booking_end_date', 'mod_booking'),
        getString('slot_booking_end_time', 'mod_booking'),
        getString('slot_booking_start_adjusted', 'mod_booking', '{$a}'),
        getString('slot_booking_end_adjusted', 'mod_booking', '{$a}'),
        getString('slot_booking_day_not_bookable', 'mod_booking'),
        getString('slot_bookbar_choose_startend', 'mod_booking'),
        getString('slot_picker_endfollows', 'mod_booking', '{$a}'),
        getString('slot_range_hint', 'mod_booking'),
        getString('slot_range_from', 'mod_booking', '{$a}'),
        getString('slot_range_chooseend', 'mod_booking', '{$a}'),
        getString('slot_range_clicksetsend', 'mod_booking'),
        getString('slot_range_day', 'mod_booking'),
        getString('slot_range_days', 'mod_booking', '{$a}'),
    ]).then(([end, startdate, starttime, enddate, endtime, startadjusted, endadjusted, daynotbookable, barchoose,
        endfollows, rangehint, rangefrom, rangechooseend, rangeclicksetsend, rangeday, rangedays]) => ({
        end, startdate, starttime, enddate, endtime, startadjusted, endadjusted, daynotbookable, barchoose,
        endfollows, rangehint, rangefrom, rangechooseend, rangeclicksetsend, rangeday, rangedays,
    }));
    const [slotbookingBookBarExtends, slotbookingBookBarOverlapsOwn, slotbookingBookBarTaken, slotbookingExtendButton] =
        await Promise.all([
            getString('slot_bookbar_extends', 'mod_booking'),
            getString('slot_bookbar_overlaps_own', 'mod_booking'),
            getString('slot_error_selected_unavailable', 'mod_booking'),
            getString('slot_extend_button', 'mod_booking'),
        ]);
    // Change mode of the calendar (an own booking is changed with the same picker as a new one).
    const changeLabels = await Promise.all([
        getString('slot_change_editing', 'mod_booking'),
        getString('slot_change_review_title', 'mod_booking'),
        getString('slot_change_heading', 'mod_booking', '{$a}'),
        getString('cancel', 'core'),
    ]).then(([editing, review, heading, cancel]) => ({editing, review, heading, cancel}));

    // The calendar day (as a "YYYY-MM-DD" key) the user was last looking at - declared here (outer
    // scope, not inside setupInteractiveUi) and kept up to date on every day change so it survives a
    // setupInteractiveUi() re-run. Without this, a server-side validation failure (dynamicForm's
    // SERVER_VALIDATION_ERROR/CLIENT_VALIDATION_ERROR, see below - both re-run setupInteractiveUi()
    // against a freshly server-rendered form) recreates the calendar picker from scratch, which
    // always defaults back to today/the first bookable day, silently discarding whatever day the
    // user had navigated to right when they most need to see the validation error in context.
    let persistedActiveDayKey = null;

    // The userdefined custom-day sidebar's "which option is active" click handler - see
    // setupCustomOptionSidebar in setupInteractiveUi. Declared here (not inside
    // setupInteractiveUi) and REASSIGNED every time that function runs, because the sidebar DOM
    // itself lives OUTSIDE the reloadable [data-region="slotbooking-form"] region: a
    // reloadForm() (e.g. after SLOTBOOKING_REFRESH_EVENT, dispatched when the booking-complete
    // modal is closed) replaces the calendar/editor markup with fresh elements and a fresh
    // slotCalendarPicker instance, but the sidebar's own click listeners are only ever bound
    // ONCE (guarded by a dataset flag) and would otherwise keep calling into the FIRST run's now
    // detached picker forever - silently doing nothing visible and never actually switching
    // activeOptionId. Routing every sidebar click through this indirection instead keeps it
    // working after every reload.
    let selectActiveCustomOption = null;

    // Merged options can have entirely different prepage condition sequences (different step
    // counts, different conditions) - there is no reliable way to continue THIS page's wizard for
    // a different option. Once a slot from a non-primary merged option is actually booked (see the
    // FORM_SUBMITTED handler below), send the browser to that option's own booking page instead,
    // where a correctly-sequenced flow starts fresh. Only present for multi-option calendars (see
    // slotbooking.php render_page()).
    let optionUrls = new Map();
    if (container.dataset.optionurls) {
        try {
            const parsedurls = JSON.parse(container.dataset.optionurls);
            optionUrls = new Map(Object.entries(parsedurls).map(([id, url]) => [Number(id), String(url)]));
        } catch (e) {
            optionUrls = new Map();
        }
    }

    // Whether each merged option has a price at all - see addSwitchedOptionToCart below. Reading
    // it from the OPTION's own setting (rather than trying to infer it from the selected slot's
    // own data) works uniformly across slot types - userdefined slots carry no per-slot price at
    // all, only fixed-type ones do.
    let optionUseprice = new Map();
    if (container.dataset.optionprices) {
        try {
            const parsedprices = JSON.parse(container.dataset.optionprices);
            optionUseprice = new Map(Object.entries(parsedprices).map(([id, useprice]) => [Number(id), Boolean(useprice)]));
        } catch (e) {
            optionUseprice = new Map();
        }
    }

    // Try to book a merged-in, non-primary option's slot selection straight into the shopping
    // cart, skipping this page's wizard entirely - requesting page 0 of THAT option's own prepage
    // sequence (with slotbooking explicitly skipped - see below) is enough: if nothing else is
    // blocking, bo_info::load_pre_booking_page() commits the add-to-cart itself and returns the
    // confirmation page. Only when something else genuinely needs the user's attention (another
    // prepage condition for that option) do we fall back to a full-page redirect to that option's
    // own booking page, where it can be shown correctly.
    const addSwitchedOptionToCart = async(targetOptionId, targetUserId) => {
        const fallbackToOptionPage = () => {
            window.location.href = optionUrls.get(targetOptionId);
        };

        try {
            // Skipping slotbooking's own page below only makes sense once we KNOW its selection is
            // actually bookable right now - re-picking a slot the user already holds (e.g. a repeat
            // purchase past max_slots_per_user) is still rejected by hard_block() same as always,
            // but forcibly skipping slotbooking would bypass that check and silently proceed to an
            // empty-handed "success". save_slot_selection runs the exact same bookability check
            // hard_block() does, so validate with it first and surface the real reason if it fails,
            // instead of redirecting anywhere.
            const keys = getSelectedSlotKeys(getSelectionInput(container));
            const teacherSelectionInputEl = container.querySelector('input[name="slot_teacher_selection"]');
            const teacherMap = teacherSelectionInputEl ? parseTeacherSelection(teacherSelectionInputEl) : {};
            const validation = await saveSelection(targetOptionId, targetUserId, keys, teacherMap);
            if (!validation.valid) {
                const messages = (validation.errors && typeof validation.errors === 'object')
                    ? Object.values(validation.errors).filter(Boolean)
                    : [];
                Notification.addNotification({
                    message: messages.length > 0 ? String(messages[0]) : slotbookingSwitchedOptionMessage,
                    type: 'danger',
                });
                return;
            }

            const allowResult = await allowAddItemToCart(targetOptionId, targetUserId);
            if (![0, 1, 5].includes(Number(allowResult?.success))) {
                fallbackToOptionPage();
                return;
            }

            // Slotbooking's own is_available() is intentionally hard-coded to "not available"
            // whenever slot booking is enabled at all (its page stays visible/re-editable
            // throughout the flow by design - see slotbooking.php condition::is_available()) - the
            // actual slot-selection gate is hard_block(), checked separately (just confirmed above
            // via save_slot_selection). Without skipping it here, page 0 would just re-render its
            // own calendar again instead of progressing past it.
            const pageResult = await loadSwitchedOptionPage(targetOptionId, targetUserId, 0, 'slotbooking');
            const templates = String(pageResult?.template || '').split(',');
            if (!templates.includes('mod_booking/condition/confirmation')) {
                fallbackToOptionPage();
                return;
            }

            // Free/priceless options never actually reach the cart - allow_add_item_to_cart.php
            // returns success without touching it at all (see its own useprice check), and the
            // booking is completed directly by loadSwitchedOptionPage above. Redirecting to
            // checkout.php in that case lands on a confusingly empty cart instead of confirming
            // anything; only a genuinely paid selection (added to a payable cart) belongs there.
            // optionUseprice comes from the option's OWN setting (see the comment where it's built
            // above) - NOT reconstructed from the selected slot's own data, which does not exist at
            // all for userdefined slots (only fixed-type ones carry a per-slot price), and would
            // otherwise make an empty `keys` array vacuously look "free" via .every(). If the
            // price info is missing/unparseable for some reason, default to treating it as PAID -
            // worst case that shows an empty cart page, whereas defaulting the other way could
            // falsely claim a still-unpaid booking was "successfully booked".
            const isFreeSelection = optionUseprice.has(Number(targetOptionId))
                && !optionUseprice.get(Number(targetOptionId));
            if (isFreeSelection) {
                const targetUrl = optionUrls.get(targetOptionId);
                window.location.href = targetUrl + (targetUrl.includes('?') ? '&' : '?') + 'justbooked=1';
                return;
            }

            window.location.href = Config.wwwroot + '/local/shopping_cart/checkout.php';
        } catch (e) {
            fallbackToOptionPage();
        }
    };

    // Wires the sidebar's per-option toggle rows and its "invert selection" button to the
    // calendar picker's slotFilter, purely client-side (all merged options' slots are already
    // loaded - see add_calendar_data() in slotbooking_form.php). No-op if there is no sidebar
    // (single option) or no calendar picker yet (e.g. list/selectgroups view modes aren't merged).
    const setupSidebar = (picker) => {
        if (!picker) {
            return;
        }
        const sidebarRegion = container.querySelector('[data-region="slotbooking-sidebar"]');
        if (!sidebarRegion || sidebarRegion.dataset.slotSidebarBound === '1') {
            return;
        }
        sidebarRegion.dataset.slotSidebarBound = '1';

        const items = Array.from(sidebarRegion.querySelectorAll('.booking-slotbooking-sidebar-item'));
        const excludedOptionIds = new Set();

        const applyFilter = () => {
            picker.setSlotFilter(excludedOptionIds.size > 0
                ? (slot) => !excludedOptionIds.has(Number(slot.optionid))
                : null);
        };

        const toggleOne = (item) => {
            const itemOptionId = Number(item.dataset.optionid || 0);
            if (!itemOptionId) {
                return;
            }
            if (excludedOptionIds.has(itemOptionId)) {
                excludedOptionIds.delete(itemOptionId);
                item.classList.remove('booking-slotbooking-sidebar-item-filtered');
            } else {
                excludedOptionIds.add(itemOptionId);
                item.classList.add('booking-slotbooking-sidebar-item-filtered');
            }
        };

        items.forEach(item => {
            const itemColor = optionColors.get(Number(item.dataset.optionid || 0));
            if (itemColor) {
                item.style.borderLeftColor = itemColor;
            }
            item.addEventListener('click', () => {
                toggleOne(item);
                applyFilter();
            });
            item.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    toggleOne(item);
                    applyFilter();
                }
            });
        });

        const invertButton = sidebarRegion.querySelector('.booking-slotbooking-sidebar-invert');
        if (invertButton) {
            invertButton.addEventListener('click', () => {
                items.forEach(toggleOne);
                applyFilter();
            });
        }
    };

    const dynamicForm = new DynamicForm(formRegion, 'mod_booking\\form\\condition\\slotbooking_form');
    let currentLoadArgs = {
        id: optionid,
        userid,
        additionalids: additionalOptionIds.length > 0 ? JSON.stringify(additionalOptionIds) : '',
    };
    const setupInteractiveUi = async() => {
        // Scope to the booking form: in Fall 2 the move tab carries its own slot-calendar-picker
        // region, which must not be picked up by the book-again slot selection.
        const calendarRoot = formRegion.querySelector('[data-region="slot-calendar-picker"]');
        const selectionInput = getSelectionInput(container);
        const calendarDataElement = formRegion.querySelector('[data-region="slot-calendar-data"]');
        const customEditorRoot = container.querySelector('[data-region="slot-custom-editor"]');
        const customStartInput = container.querySelector('input[name="slot_custom_start"]');
        const fixedEditorRoot = container.querySelector('[data-region="slot-fixed-editor"]');
        const listPickerRoot = container.querySelector('[data-region="slot-list-picker"]');
        const customDurationSelect = container.querySelector('select[name="slot_custom_duration"]');
        const teacherSelectionInput = container.querySelector('input[name="slot_teacher_selection"]');
        const examinersLabelInput = container.querySelector('input[name="slot_examiners_per_slot_label"]');
        const usePricesInput = container.querySelector('input[name="slot_use_prices"]');
        const teachersRequiredInput = container.querySelector('input[name="slot_teachers_required_count"]');
        const legendMineInput = container.querySelector('input[name="slot_legend_mine_label"]');
        const legendBlockedInput = container.querySelector('input[name="slot_legend_blocked_label"]');
        const timeInputMode = container.querySelector('input[name="slot_custom_time_input"]')?.value || 'durationstart';
        const timezone = getFormTimeZone(container);
        const timeFormatter = createTimeFormatter(timezone);
        const examinersLabel = (examinersLabelInput?.value || 'Examiners per slot').trim();
        const usePrices = Number(usePricesInput?.value || 0) === 1;
        const legendLabels = {
            mine: (legendMineInput?.value || 'Your booking').trim(),
            blocked: (legendBlockedInput?.value || 'Not bookable').trim(),
            duration: slotbookingDurationLabel,
            start: slotbookingStartLabel,
            startchoose: slotbookingStartChoose,
            starthint: slotbookingStartHint,
            ownedit: slotbookingOwnEditHint,
            ownextend: slotbookingOwnExtendHint,
            editing: changeLabels.editing,
            ...startEndLabels,
        };
        // Change mode: the booking being changed (hidden fields of slotbooking_form, see get_edit_target()).
        const editBaid = Number(container.querySelector('input[name="slot_edit_baid"]')?.value || 0);
        const editKey = container.querySelector('input[name="slot_edit_key"]')?.value || '';
        const edit = editBaid > 0 && editKey.includes(':') ? {
            baid: editBaid,
            key: editKey,
            start: Number(editKey.split(':')[0]),
            end: Number(editKey.split(':')[1]),
            running: Number(container.querySelector('input[name="slot_edit_running"]')?.value || 0) === 1,
        } : null;
        renderChangeBanner(edit, timezone);

        if (!selectionInput) {
            return;
        }

        // Moved above the userdefined custom-day branch below (it used to live further down,
        // defined only for the fixed-type calendar/list pickers) so BOTH branches can keep the
        // hidden "id" field (and activeOptionId) in sync with whichever merged option the user is
        // actually working with right now.
        const setActiveOptionId = (newOptionId) => {
            if (newOptionId === activeOptionId) {
                return;
            }
            activeOptionId = newOptionId;
            const idInput = formRegion.querySelector('input[name="id"]');
            if (idInput) {
                idInput.value = String(activeOptionId);
            }
        };

        // Every slot mode (calendar grid, multi-select list, single-select selectgroups and the
        // userdefined custom-day calendar) now sources its selectable slots from the embedded
        // slot-calendar-data element, filled by the form's definition() (see add_calendar_data()). The
        // fixed modes carry a byte-identical copy of the former get_slots webservice payload, so no
        // round-trip is needed; the form renders it again on every reload.
        const slots = parseSlots(calendarDataElement);

        if (calendarRoot && customStartInput && customDurationSelect && customEditorRoot && slots.length > 0) {
            const originalDurationRow = customDurationSelect.closest('.form-group, .fitem');
            if (originalDurationRow) {
                originalDurationRow.style.display = 'none';
            }

            let lastCustomDaySlot = slots[0] || null;
            // Which merged option is currently "active" for the custom-day picker. Unlike the
            // fixed-type merged calendar (a shared "start:end" slot grid, where picking any slot
            // implicitly picks its option), userdefined mode has no shared grid - each option has
            // its own free-form start/duration picker, so exactly one option is active at a time,
            // switched via the sidebar (see setupCustomOptionSidebar below). Starts on the primary
            // option (or, when this is a setupInteractiveUi() re-run after a validation error -
            // see persistedActiveDayKey above and the SERVER_VALIDATION_ERROR/CLIENT_VALIDATION_ERROR
            // handlers below - on whichever option activeOptionId already carried over from before
            // the reload, so a switched-to option isn't silently discarded back to the primary one
            // right when the user needs to see why it failed); with no sidebar (single option, no
            // merge) it just never changes.
            let lastChosenCustomOptionId = activeOptionId || Number(optionid) || 0;
            let customCalendarPicker = null;

            // A day can carry one entry PER merged option (see optionid/optionname on each day -
            // slotbooking_form.php get_custom_open_days()) - always scope down to the currently
            // active option (see lastChosenCustomOptionId above) so only ITS entry for this day is
            // ever considered, never a different merged option's.
            const getCustomDayCandidates = (dayKey, daySlots) => {
                const raw = Array.isArray(daySlots) && daySlots.length > 0
                    ? daySlots
                    : (dayKey ? slots.filter(slot => toDayKey(slot.start || 0, timezone) === dayKey) : []);
                const scoped = lastChosenCustomOptionId
                    ? raw.filter(slot => Number(slot.optionid || optionid) === lastChosenCustomOptionId)
                    : raw;

                const byOption = new Map();
                scoped.forEach(slot => {
                    const oid = Number(slot.optionid || optionid);
                    if (!byOption.has(oid)) {
                        byOption.set(oid, slot);
                    }
                });
                return Array.from(byOption.values());
            };

            // Shown when the currently active option has no bookable day entry for whichever day
            // is selected (e.g. its own opening days/valid-from-until don't cover it), so a stale
            // previous day's editor doesn't linger on screen looking like it still applies.
            const renderNoCustomDayAvailable = () => {
                customEditorRoot.innerHTML = '';
                const info = document.createElement('div');
                info.className = 'small text-muted';
                info.textContent = slotbookingNoCustomDayAvailableMessage;
                customEditorRoot.appendChild(info);
                customEditorRoot.style.display = '';
            };

            // Each merged option can allow different durations (own min/max/step - see
            // durationoptions/defaultduration, attached to each day by parseSlots() from
            // slotbooking_form.php get_custom_duration_data()). The <select> is otherwise a static copy of only the PRIMARY
            // option's own duration options, so submitting whatever it already shows after
            // switching to a different option can silently pick a duration that option's own
            // config validation() rejects. Rebuild it for whichever option was actually chosen.
            // keepCurrent: the same option on another day (or the same day re-rendered after a
            // validation error) keeps the duration the user already chose instead of the default.
            const applyCustomDurationOptions = (daySlot, keepCurrent = false) => {
                const durationOptions = daySlot && daySlot.durationoptions && typeof daySlot.durationoptions === 'object'
                    ? daySlot.durationoptions
                    : null;
                if (!durationOptions) {
                    return;
                }

                const previousValue = customDurationSelect.value;
                customDurationSelect.innerHTML = '';
                Object.keys(durationOptions).forEach(seconds => {
                    const option = document.createElement('option');
                    option.value = seconds;
                    option.textContent = durationOptions[seconds];
                    customDurationSelect.appendChild(option);
                });

                const defaultDuration = String(daySlot.defaultduration || '');
                const hasPrevious = Object.prototype.hasOwnProperty.call(durationOptions, previousValue);
                if (keepCurrent && hasPrevious) {
                    customDurationSelect.value = previousValue;
                } else if (defaultDuration && Object.prototype.hasOwnProperty.call(durationOptions, defaultDuration)) {
                    customDurationSelect.value = defaultDuration;
                } else if (hasPrevious) {
                    // Same duration is valid for the newly chosen option too - keep it instead of
                    // silently resetting what the user already picked.
                    customDurationSelect.value = previousValue;
                }
            };

            const renderChosenCustomDay = (daySlot) => {
                const optionChanged = lastCustomDaySlot
                    && Number(lastCustomDaySlot.optionid || optionid) !== Number(daySlot.optionid || optionid);
                lastCustomDaySlot = daySlot;
                lastChosenCustomOptionId = Number(daySlot.optionid || optionid);
                setActiveOptionId(lastChosenCustomOptionId);
                applyCustomDurationOptions(daySlot, !optionChanged);
                if (optionChanged) {
                    // A start time chosen under a different option's opening hours/duration is not
                    // meaningful here - start without a chosen start (renderCustomDayEditor) instead
                    // of reusing a stale timestamp.
                    customStartInput.value = '0';
                }
                renderCustomDayEditor(
                    customEditorRoot,
                    daySlot,
                    customStartInput,
                    customDurationSelect,
                    timeFormatter,
                    legendLabels,
                    // Tapping an own booking changes it right here, in the change mode of this calendar.
                    (range) => startEdit(Number(range.baid), String(range.slotkey), Number(range.start)),
                    {
                        timeInputMode,
                        timezone,
                        edit,
                        // Every day of the active option: a booking can run over several days.
                        getDaySlots: () => slots.filter(slot => Number(slot.optionid || optionid) === lastChosenCustomOptionId),
                        // A start date on another day opens that day in the calendar.
                        onDayRequested: (dayKey) => {
                            if (typeof customCalendarPicker?.goToDay !== 'function') {
                                return false;
                            }
                            persistedActiveDayKey = dayKey;
                            return customCalendarPicker.goToDay(dayKey);
                        },
                    }
                );
                customEditorRoot.style.display = '';
                // Another day has other bookings: check the choice against them.
                customStartInput.bookBarUpdate?.();
            };

            const renderResolvedCustomDay = (dayKey = '', daySlots = []) => {
                const candidates = getCustomDayCandidates(dayKey, daySlots);
                if (candidates.length === 0) {
                    renderNoCustomDayAvailable();
                    return false;
                }

                renderChosenCustomDay(candidates[0]);
                return true;
            };

            const renderFromPickerState = () => {
                if (!customCalendarPicker) {
                    return false;
                }

                const activeDay = String(customCalendarPicker.activeDay || '');
                const activeDaySlots = activeDay && customCalendarPicker.slotsByDay instanceof Map
                    ? (customCalendarPicker.slotsByDay.get(activeDay) || [])
                    : [];

                return renderResolvedCustomDay(activeDay, activeDaySlots);
            };

            // Lets the user pick WHICH merged booking option is active from the existing
            // multi-option sidebar, instead of a separate chooser embedded in the editor (which
            // had no way back to reconsider once picked). Single-select (unlike the fixed-type
            // merged calendar's multi-toggle filter sidebar - see setupSidebar above): exactly one
            // option is ever active for the free-form start/duration picker, so there is no
            // "invert selection" concept here.
            const setupCustomOptionSidebar = () => {
                const sidebarRegion = container.querySelector('[data-region="slotbooking-sidebar"]');
                if (!sidebarRegion) {
                    return;
                }

                const items = Array.from(sidebarRegion.querySelectorAll('.booking-slotbooking-sidebar-item'));

                const applyActiveState = () => {
                    items.forEach(item => {
                        const isActive = Number(item.dataset.optionid || 0) === lastChosenCustomOptionId;
                        item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                        item.style.backgroundColor = isActive ? 'rgba(13, 110, 253, 0.1)' : '';
                        item.style.fontWeight = isActive ? '600' : '';
                    });
                };

                // Reassigned on EVERY setupInteractiveUi() run (see the declaration of
                // selectActiveCustomOption above) so the sidebar's own, only-ever-bound-once click
                // listeners below always act on the CURRENT calendar picker/day-resolution
                // closures, not a stale set from a previous run whose DOM has since been replaced.
                selectActiveCustomOption = (itemOptionId) => {
                    if (!itemOptionId || itemOptionId === lastChosenCustomOptionId) {
                        return;
                    }
                    lastChosenCustomOptionId = itemOptionId;
                    applyActiveState();
                    // setSlotFilter re-renders the calendar grid AND (since showSlotList is false
                    // for this picker) re-invokes onDayChange for the currently active day with the
                    // newly filtered slots - which is exactly renderResolvedCustomDay again, so the
                    // editor below switches to the newly active option immediately.
                    customCalendarPicker.setSlotFilter(slot => Number(slot.optionid || optionid) === itemOptionId);
                };

                // lastChosenCustomOptionId is re-seeded from activeOptionId on every run (see its
                // declaration above), so a reload keeps whichever option was actually active - sync
                // the sidebar's own highlight with that even when the listeners below are already
                // bound from an earlier run.
                applyActiveState();

                if (sidebarRegion.dataset.slotSidebarBound === '1') {
                    return;
                }
                sidebarRegion.dataset.slotSidebarBound = '1';

                const invertButton = sidebarRegion.querySelector('.booking-slotbooking-sidebar-invert');
                if (invertButton) {
                    invertButton.style.display = 'none';
                }

                items.forEach(item => {
                    const itemColor = optionColors.get(Number(item.dataset.optionid || 0));
                    if (itemColor) {
                        item.style.borderLeftColor = itemColor;
                    }
                    item.addEventListener('click', () => selectActiveCustomOption?.(Number(item.dataset.optionid || 0)));
                    item.addEventListener('keydown', (event) => {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            selectActiveCustomOption?.(Number(item.dataset.optionid || 0));
                        }
                    });
                });
            };

            // With calendar="compact", the time range is dragged (or a start clicked) in the compact
            // calendar. Like renderChosenCustomDay, the chosen day decides the option and its
            // durations; the range gives the start and the nearest duration that option offers.
            const chooseCustomRange = (daySlot, start, end) => {
                lastCustomDaySlot = daySlot;
                lastChosenCustomOptionId = Number(daySlot.optionid || optionid);
                setActiveOptionId(lastChosenCustomOptionId);
                applyCustomDurationOptions(daySlot);

                const durations = Array.from(customDurationSelect.options)
                    .map(option => Number(option.value || 0))
                    .filter(value => value > 0);
                if (durations.length === 0) {
                    return;
                }
                const wanted = Math.max(1, end - start);
                const duration = durations.reduce((best, value) => (
                    Math.abs(value - wanted) < Math.abs(best - wanted) ? value : best
                ));
                const intervalSeconds = Math.max(1, Number(daySlot.startintervalminutes || 30)) * 60;
                customDurationSelect.value = String(duration);
                customStartInput.value = String(snapStartTimestamp(
                    start,
                    Number(daySlot.openfrom || 0),
                    Number(daySlot.openuntil || 0),
                    duration,
                    intervalSeconds,
                    runsPastClosing(daySlot)
                ));
                // Programmatic values fire no 'change' - the live validation listens for it.
                customDurationSelect.dispatchEvent(new Event('change', {bubbles: true}));
                customStartInput.dispatchEvent(new Event('change', {bubbles: true}));
            };

            if (compactCalendar && !calendarRoot.dataset.slotCalendarInitialized) {
                customEditorRoot.style.display = 'none';
                customCalendarPicker = await initCompactCalendar(calendarRoot, {
                    slots,
                    mode: 'custom',
                    optionColors,
                    // Only the active option's days, like the standard calendar (see setupCustomOptionSidebar).
                    slotFilter: (slot) => Number(slot.optionid || optionid) === lastChosenCustomOptionId,
                    display: compactCalendarDisplay,
                    // The chosen time is shown only for the option it was chosen in.
                    getCustomChoice: () => {
                        const start = Number(customStartInput.value || 0);
                        const duration = Number(customDurationSelect.value || 0);
                        const sameOption = lastCustomDaySlot
                            && Number(lastCustomDaySlot.optionid || optionid) === lastChosenCustomOptionId;
                        return (start > 0 && duration > 0 && sameOption) ? {start, end: start + duration} : null;
                    },
                    onCustomRange: chooseCustomRange,
                });
                calendarRoot.dataset.slotCalendarInitialized = '1';
                setupCustomOptionSidebar();
            }

            // Start/end mode: the month is a from-to picker. The first click sets the day of the start
            // (keeping the time of day chosen so far), the days up to the pointer are marked, the
            // second click sets the day of the end at the same time of day. The same day again makes a
            // trip within the day; a day before the start or beyond the longest duration starts over;
            // Escape cancels. Without a pending first click the chosen range is marked.
            const rangePick = {anchor: '', hover: ''};
            const rangeOptions = {};
            if (timeInputMode === 'startend' && !compactCalendar) {
                const offeredDurations = () => Array.from(customDurationSelect.options)
                    .map(option => Number(option.value || 0))
                    .filter(value => value > 0)
                    .sort((a, b) => a - b);
                const maxDays = () => {
                    const offered = offeredDurations();
                    return offered.length > 0 ? Math.max(1, Math.floor(offered[offered.length - 1] / 86400)) : 1;
                };
                const chosenDays = () => {
                    const start = Number(customStartInput.value || 0);
                    const duration = Number(customDurationSelect.value || 0);
                    return start > 0 && duration > 0
                        ? {from: toDayKey(start, timezone), to: toDayKey(start + duration - 1, timezone)}
                        : null;
                };
                // Inside the calendar (appended once the picker has built it): next to it, the
                // calendar's row would put it beside the month on wide screens.
                const rangeHint = calendarRoot.querySelector('.booking-slot-range-hint') || document.createElement('div');
                rangeHint.className = 'small text-muted mt-2 booking-slot-range-hint';
                rangeHint.setAttribute('aria-live', 'polite');
                const paintRange = () => {
                    calendarRoot.slotPicker?.refreshMarks?.();
                    rangeHint.replaceChildren();
                    if (!rangePick.anchor) {
                        rangeHint.textContent = legendLabels.rangehint || '';
                        return;
                    }
                    const limit = shiftDayKey(rangePick.anchor, maxDays());
                    const hover = rangePick.hover;
                    const days = hover && hover > rangePick.anchor && hover <= limit ? daysBetween(rangePick.anchor, hover) : 0;
                    const strong = document.createElement('b');
                    strong.className = 'booking-slot-range-hint-range';
                    if (days > 0) {
                        const count = days === 1
                            ? legendLabels.rangeday
                            : String(legendLabels.rangedays || '').replace('{$a}', days);
                        strong.textContent = `${shortDayLabel(rangePick.anchor)} – ${shortDayLabel(hover)} (${count})`;
                        rangeHint.append(strong, document.createTextNode(` · ${legendLabels.rangeclicksetsend || ''}`));
                    } else {
                        strong.textContent = String(legendLabels.rangefrom || '').replace('{$a}', shortDayLabel(rangePick.anchor));
                        rangeHint.append(strong, document.createTextNode(
                            ` · ${String(legendLabels.rangechooseend || '').replace('{$a}', shortDayLabel(limit))}`));
                    }
                };
                const cancelRange = () => {
                    rangePick.anchor = '';
                    rangePick.hover = '';
                    paintRange();
                };
                rangeOptions.dayMark = (dayKey) => {
                    if (rangePick.anchor) {
                        const limit = shiftDayKey(rangePick.anchor, maxDays());
                        if (dayKey === rangePick.anchor) {
                            return 'end';
                        }
                        if (dayKey > limit) {
                            return 'far';
                        }
                        const hover = rangePick.hover;
                        return hover && dayKey > rangePick.anchor && dayKey <= hover && hover <= limit ? 'span' : '';
                    }
                    const chosen = chosenDays();
                    if (!chosen) {
                        return '';
                    }
                    if (dayKey === chosen.from || dayKey === chosen.to) {
                        return 'end';
                    }
                    return dayKey > chosen.from && dayKey < chosen.to ? 'span' : '';
                };
                rangeOptions.onDayHover = (dayKey) => {
                    if (rangePick.anchor && rangePick.hover !== dayKey) {
                        rangePick.hover = dayKey;
                        paintRange();
                    }
                };
                rangeOptions.dayClick = (dayKey) => {
                    const picker = calendarRoot.slotPicker;
                    const anchor = rangePick.anchor;
                    if (!picker) {
                        return false;
                    }
                    if (edit?.running) {
                        // A running booking keeps its start: a day sets the return day (same time of
                        // day as the return so far, rounded up to a duration the option offers).
                        const offered = offeredDurations();
                        const returnTime = zonedParts(Number(customStartInput.value || 0)
                            + Number(customDurationSelect.value || 0), timezone).time;
                        const wanted = fromZonedInputValues(dayKey, returnTime, timezone) - edit.start;
                        const duration = offered.find(value => value >= wanted) || offered[offered.length - 1];
                        if (duration) {
                            customDurationSelect.value = String(duration);
                            customDurationSelect.dispatchEvent(new Event('change', {bubbles: true}));
                        }
                        paintRange();
                        return true;
                    }
                    if (anchor && dayKey === anchor) {
                        // The same day again: a trip within the day.
                        cancelRange();
                        return true;
                    }
                    const start = Number(customStartInput.value || 0);
                    if (anchor && start > 0 && dayKey > anchor && dayKey <= shiftDayKey(anchor, maxDays())) {
                        // Second click: the end on that day at the time of the start, rounded up to
                        // a duration the option offers (at most the longest one).
                        const offered = offeredDurations();
                        const wanted = fromZonedInputValues(dayKey, zonedParts(start, timezone).time, timezone) - start;
                        const duration = offered.find(value => value >= wanted) || offered[offered.length - 1];
                        rangePick.anchor = '';
                        rangePick.hover = '';
                        if (duration) {
                            customDurationSelect.value = String(duration);
                            // Runs the editor's own handler (syncStart) - the timeline and the fields follow.
                            customDurationSelect.dispatchEvent(new Event('change', {bubbles: true}));
                        }
                        paintRange();
                        return true;
                    }
                    // First click: the day of the start. A day without bookable times opens as before.
                    const candidates = getCustomDayCandidates(dayKey, picker.slotsByDay.get(dayKey) || []);
                    const daySlot = candidates.find(candidate => Number(candidate.bookable || 0) === 1);
                    if (!daySlot) {
                        rangePick.anchor = '';
                        rangePick.hover = '';
                        paintRange();
                        return false;
                    }
                    rangePick.anchor = dayKey;
                    rangePick.hover = '';
                    // The time of day chosen so far, else the first start of that day - open around
                    // the clock that would be midnight, so 10:00 then (the editor snaps it to the
                    // start interval and the opening time).
                    const firstStart = Number(daySlot.openfrom || 0);
                    customStartInput.value = start > 0
                        ? String(fromZonedInputValues(dayKey, zonedParts(start, timezone).time, timezone))
                        : String(runsPastClosing(daySlot)
                            ? Math.max(firstStart, fromZonedInputValues(dayKey, '10:00', timezone))
                            : firstStart);
                    const defaultDuration = String(daySlot.defaultduration || '');
                    if (defaultDuration && customDurationSelect.querySelector(`option[value="${defaultDuration}"]`)) {
                        customDurationSelect.value = defaultDuration;
                    }
                    persistedActiveDayKey = dayKey;
                    if (picker.activeDay === dayKey) {
                        renderFromPickerState();
                    } else {
                        picker.goToDay(dayKey);
                    }
                    paintRange();
                    return true;
                };
                if (!customStartInput.dataset.rangeBound) {
                    customStartInput.dataset.rangeBound = '1';
                    // Any new choice (picker, timeline, chips) moves the marked range along.
                    customStartInput.addEventListener('change', () => {
                        if (!rangePick.anchor) {
                            paintRange();
                        }
                    });
                    document.addEventListener('keydown', (event) => {
                        if (event.key === 'Escape' && rangePick.anchor && document.contains(calendarRoot)) {
                            cancelRange();
                        }
                    });
                }
                rangeOptions.paint = paintRange;
                rangeOptions.hint = rangeHint;
                rangeOptions.reset = () => {
                    rangePick.anchor = '';
                    rangePick.hover = '';
                    customStartInput.value = '0';
                    renderFromPickerState();
                    paintRange();
                };
            }

            if (!calendarRoot.dataset.slotCalendarInitialized) {
                // Days carrying one of the user's own bookings (bookedranges tagged 'mine' by
                // get_custom_open_days()) are marked in the grid like the fixed-type calendar marks
                // the current booking - otherwise they were only visible after opening the day.
                // The booking being changed is the chosen range, not an own booking next to it.
                const hasOwnBooking = (slot) => (Array.isArray(slot.bookedranges) ? slot.bookedranges : [])
                    .some(range => Boolean(range.mine) && !Number(range.editing || 0));
                customCalendarPicker = initSlotCalendarPicker(calendarRoot, {
                    slots,
                    timezone,
                    maxSelection: 1,
                    currentKeys: slots.filter(hasOwnBooking).map(slot => slot.key),
                    currentLabel: legendLabels.mine,
                    // Marking only - keep opening on today/the first bookable day for a new booking.
                    openOnCurrentDay: false,
                    dayCountFormatter: (daySlots) => {
                        const candidates = getCustomDayCandidates('', daySlots);
                        if (candidates.some(hasOwnBooking)) {
                            return legendLabels.mine;
                        }
                        return candidates.some(c => c.bookable) ? slotDayBookableLabel : slotDayNotBookableLabel;
                    },
                    dayStateResolver: (daySlots) => {
                        const candidates = getCustomDayCandidates('', daySlots);
                        return candidates.some(c => c.bookable) || candidates.some(hasOwnBooking) ? '' : 'full';
                    },
                    // This custom-day mode renders its OWN editor below (customEditorRoot) instead
                    // of the picker's built-in slot-list panel - suppress that panel the same way
                    // the fixed-type calendar does (showSlotList: false), not by filtering every
                    // slot out (the previous "slotFilter: () => false" here made daySlots empty
                    // BEFORE dayCountFormatter/dayStateResolver ever saw it, so every day rendered
                    // as "full"/pink regardless of real availability - see slotCalendarPicker.js
                    // renderCalendarGrid(), which filters before calling either callback).
                    showSlotList: false,
                    // Scope the very first render to the currently active option too
                    // (setupCustomOptionSidebar below only changes this again once the user actually
                    // clicks a different sidebar item), so a merged non-primary option's days never
                    // flash into view.
                    slotFilter: (slot) => Number(slot.optionid || optionid) === lastChosenCustomOptionId,
                    // Reopen on whichever day the user was last looking at (see persistedActiveDayKey
                    // above) rather than always defaulting back to today/the first bookable day - most
                    // relevant right after a validation error re-renders this picker from scratch, so
                    // the error stays visible in the context the user was already looking at.
                    initialActiveDay: persistedActiveDayKey,
                    onChange: () => {
                        // Custom mode persists start/duration via dedicated inputs.
                    },
                    onDayChange: (dayKey, daySlots) => {
                        persistedActiveDayKey = dayKey;
                        renderResolvedCustomDay(dayKey, daySlots);
                    },
                    dayClick: rangeOptions.dayClick,
                    dayMark: rangeOptions.dayMark,
                    onDayHover: rangeOptions.onDayHover,
                });
                calendarRoot.slotPicker = customCalendarPicker;
                if (rangeOptions.hint) {
                    calendarRoot.appendChild(rangeOptions.hint);
                }
                rangeOptions.paint?.();

                calendarRoot.dataset.slotCalendarInitialized = '1';
                setupCustomOptionSidebar();
                renderFromPickerState();
                window.requestAnimationFrame(() => {
                    if (!customEditorRoot.childElementCount) {
                        renderFromPickerState();
                    }
                });
            }

            // The button that books sticks to the bottom with the chosen range (see book_bar.js).
            // A choice that overlaps a booking is reported right there; one that starts within or
            // right at the end of the user's own booking extends that booking instead.
            const checkCustomChoice = (start, end) => {
                const ranges = (Array.isArray(lastCustomDaySlot?.bookedranges) ? lastCustomDaySlot.bookedranges : [])
                    .filter(range => !Number(range.editing || 0));
                if (edit && start === edit.start && end === edit.end) {
                    return {unchanged: true};
                }
                const own = !edit && ranges.find(range => range.mine && range.canextend
                    && start >= Number(range.start) && start <= Number(range.end) && end > Number(range.end));
                if (own) {
                    return {extend: own, message: slotbookingBookBarExtends};
                }
                const overlaps = (range) => Number(range.start) < end && Number(range.end) > start
                    && !(Number(range.start) === start && Number(range.end) === end);
                if (ranges.some(range => range.mine && overlaps(range))) {
                    return {conflict: slotbookingBookBarOverlapsOwn};
                }
                if (ranges.some(range => !range.mine && overlaps(range))) {
                    return {conflict: slotbookingBookBarTaken};
                }
                return null;
            };
            // Change mode: an own bar with "Review change" (a user with a booking may have no button
            // that books); the bar that books is hidden meanwhile, so there is one action only.
            const bookTrigger = getValidationTriggerButton(container);
            const bookFooter = bookTrigger ? (bookTrigger.closest('.prepage-booking-footer') || bookTrigger.parentElement) : null;
            bookFooter?.classList.toggle('d-none', Boolean(edit));
            let barButton = bookTrigger;
            if (edit) {
                const changeBar = document.createElement('div');
                changeBar.className = 'booking-slot-change-bar d-flex w-100 justify-content-end';
                barButton = document.createElement('button');
                barButton.type = 'button';
                barButton.className = 'btn btn-primary';
                barButton.textContent = changeLabels.review;
                changeBar.appendChild(barButton);
                formRegion.appendChild(changeBar);
            }
            setupBookBar(barButton, customStartInput, customDurationSelect, {
                timezone,
                chooseLabel: timeInputMode === 'startend' ? startEndLabels.barchoose : slotbookingBookBarChoose,
                check: checkCustomChoice,
                extendLabel: slotbookingExtendButton,
                // A choice that continues an own booking extends it: the same review as every change.
                onExtend: (range, end) => reviewChange({
                    optionid: Number(lastCustomDaySlot?.optionid || optionid),
                    baid: Number(range.baid),
                    oldkey: String(range.slotkey),
                    newstart: Number(range.start),
                    newend: end,
                }),
                // "Cancel" next to the button: leaves the change mode, or drops the choice so far.
                cancel: {
                    label: changeLabels.cancel,
                    onCancel: edit ? cancelEdit : () => {
                        if (rangeOptions.reset) {
                            rangeOptions.reset();
                        } else {
                            customStartInput.value = '0';
                            renderFromPickerState();
                        }
                    },
                },
                edit: edit ? {
                    label: changeLabels.review,
                    onConfirm: (start, end) => reviewChange({
                        optionid: Number(lastCustomDaySlot?.optionid || optionid),
                        baid: edit.baid,
                        oldkey: edit.key,
                        newstart: start,
                        newend: end,
                    }),
                } : null,
            });

            return;
        }

        const slotsMap = new Map();
        const slotsByUid = new Map();
        slots.forEach(slot => {
            const key = String(slot.key || `${slot.start}:${slot.end}`);
            slotsMap.set(key, slot);
            // In a merged calendar three options share one "start:end" key, so slotsMap keeps only
            // the last one merged. Anything that must tell two merged slots apart goes through the
            // option-scoped uid instead.
            slotsByUid.set(String(slot.uid || key), slot);
        });

        // Each merged option can allow a different number of simultaneous slots
        // (max_slots_per_user) - derived directly from the already-loaded slots (every slot carries
        // its own option's limit as `maxslots`; see slot_dto.php), rather than the single
        // slot_max_selection hidden field, which only ever reflects the PRIMARY option's own limit.
        const optionMaxMap = new Map();
        slots.forEach(slot => {
            const oid = Number(slot.optionid || optionid);
            if (!optionMaxMap.has(oid)) {
                optionMaxMap.set(oid, Math.max(1, Number(slot.maxslots || 1)));
            }
        });

        let lastKnownSelectionKeys = [];
        // Accepts a uid (exact, the calendar picker's own identity) or a bare "start:end" key
        // (the hidden-input path in the fixedEditor mode, which cannot be resolved exactly in a
        // merged calendar - that path prefers selectionInput.dataset.activeOptionId anyway).
        const resolveSlotOptionId = (key) => {
            const slot = slotsByUid.get(String(key)) || slotsMap.get(String(key));
            return slot ? Number(slot.optionid || optionid) : Number(optionid);
        };

        // The slot_selection field is what gets submitted, and save_slot_selection takes the
        // optionid as its own parameter - so the field stays in the time-only wire format while
        // the picker works in uids. These two convert at that boundary.
        const selectionKeysToUids = (keys) => keys.map(key => {
            const uid = `${activeOptionId}:${key}`;
            return slotsByUid.has(uid) ? uid : String(key);
        });
        const uidsToSelectionKeys = (uids) => uids.map(uid => String(slotsByUid.get(uid)?.key || uid));

        // (setActiveOptionId now lives further up, before the userdefined custom-day branch, so
        // both branches share the same definition.)

        // Only one option's slots can be booked in a single pass: if the newly picked slot belongs
        // to a different option than the current selection, drop the old selection rather than
        // submitting a mix of slots from two different booking options.
        const enforceSingleOptionSelection = (selection) => {
            if (selection.length === 0) {
                lastKnownSelectionKeys = [];
                return selection;
            }

            const addedKey = selection.find(key => !lastKnownSelectionKeys.includes(key));
            const targetOptionId = addedKey ? resolveSlotOptionId(addedKey) : resolveSlotOptionId(selection[0]);

            const resolved = selection.filter(key => resolveSlotOptionId(key) === targetOptionId);
            if (resolved.length !== selection.length) {
                Notification.addNotification({
                    message: slotbookingSwitchedOptionMessage,
                    type: 'info',
                });
                // The picker's own selected keys still hold the dropped, wrong-option entries at
                // this point (its onChange fired with them already included) - correct its internal
                // state too, so the calendar doesn't keep highlighting a slot that no longer counts
                // as selected once selectionInput.value is overwritten below.
                if (calendarPickerInstance) {
                    calendarPickerInstance.selected = new Set(resolved);
                    calendarPickerInstance.render();
                }
            }

            setActiveOptionId(targetOptionId);
            lastKnownSelectionKeys = resolved;
            return resolved;
        };

        // Anchor the teacher-selection/live-feedback regions after the WHOLE calendar+fixed-editor
        // row (not just fixedEditorRoot, which is only one flex item inside that row) so they land
        // on their own line below both columns instead of squeezing in as a third flex item.
        const calendarWrapper = container.querySelector('[data-region="slot-calendar-wrapper"]');
        // The single-select (selectgroups) mode has no picker region at all, and selectionInput IS
        // the visible <select>. Anchoring on it dropped the examiner box and the live feedback
        // INSIDE the mform element's own flex row, where they lined up to the right of the dropdown
        // instead of below it. Anchor on the whole form row instead. The other modes never reach
        // this fallback - they anchor on their picker region.
        const summaryAnchor = listPickerRoot || calendarWrapper || fixedEditorRoot || calendarRoot
            || selectionInput.closest('.form-group, .fitem') || selectionInput;

        // Selected-slots summary. Both MULTI-select interfaces need it: the calendar grid draws
        // exactly one day at a time, and the list now collapses its days (see
        // slot_day_list.mustache) - either way a slot picked elsewhere is out of sight, and can be
        // neither reviewed nor removed without hunting for the right day by hand. The single-select
        // variants never hide a selection, so they do not get one.
        const maxSelectionInput = container.querySelector('input[name="slot_max_selection"]');
        const summaryEnabled = Boolean(listPickerRoot || (fixedEditorRoot && calendarRoot))
            && Number(maxSelectionInput?.value || 1) > 1;
        const summaryRegion = summaryEnabled ? ensureSelectionSummary(container, summaryAnchor) : null;

        // Since summaryAnchor now leads with listPickerRoot, this keeps the previous ordering in both
        // modes: the summary sits right under whichever picker is rendered, teachers below it.
        const teacherAnchor = summaryRegion || summaryAnchor;

        const teacherContainer = ensureTeacherContainer(container, teacherAnchor);
        const teachersRequired = Math.max(0, Number(teachersRequiredInput?.value || 0));

        // The examiner the user last picked, kept across slot/day changes (which change the slot
        // key) - see renderTeacherSelection.
        const teacherMemory = {ids: []};

        const refreshTeacherSelection = () => {
            const selectedSlotKeys = getSelectedSlotKeys(selectionInput);
            // slotsMap is keyed by the time-only wire key, so in a merged calendar it only holds
            // the LAST option merged under any given time. Handing it over made the examiner
            // picker offer that option's examiners for a slot picked in a different one - and
            // submitting them fails validation(), because evaluate_slot_for_user() checks them
            // against the option actually being booked ("slot no longer available"). Resolve each
            // selected key through the active option's uid instead and hand on a map holding only
            // those slots; it stays keyed by the wire key, which is what the teacherselection
            // payload and this function's own pruning are keyed by.
            const uids = selectionKeysToUids(selectedSlotKeys);
            const activeSlots = new Map();
            selectedSlotKeys.forEach((key, index) => {
                const slot = slotsByUid.get(uids[index]) || slotsMap.get(key);
                if (slot) {
                    activeSlots.set(key, slot);
                }
            });
            return renderTeacherSelection(
                teacherContainer,
                selectedSlotKeys,
                activeSlots,
                teachersRequired,
                teacherSelectionInput,
                examinersLabel,
                teacherMemory,
                () => liveValidate()
            );
        };

        // The selection adapter shared by the day timeline and the summary's remove buttons.
        // Assigned once in the calendar-init block below (it needs resolveMaxSlots), and used from
        // both, so removing a slot in the summary is indistinguishable from clicking it off in the
        // timeline. This used to be built FRESH inside renderFixedEditorForDay on every single day
        // switch, which is precisely why nothing outside the currently drawn day could read or
        // touch the selection.
        let fixedSelection = null;

        // The list picker's controller (see renderSlotList's return value), when the list interface
        // is the one rendered. The counterpart to calendarPickerInstance: it answers which day a
        // slot key belongs to, opens that day, and re-applies selected state plus day badges after
        // an external change.
        let listController = null;

        // Re-renders the day timeline currently on screen. The timeline only repaints on a day
        // change or from its own click handler, so an external change to the selection - the
        // summary's remove button - would otherwise leave a just-removed slot still painted as
        // selected until the user navigates to another day and back.
        let refreshFixedEditor = null;

        // Server-validated total for the current selection (see renderLiveFeedback below). Kept so
        // the summary can show the price that will ACTUALLY be charged, rather than a client-side
        // sum which knows nothing about rules or the user's own price category.
        let lastValidatedTotal = null;

        const summaryHeading = summaryRegion
            ? await getString('slot_selection_summary_heading', 'mod_booking')
            : '';

        // Which day a selected slot sits on, and how to reveal it - answered by whichever picker is
        // actually rendered. The calendar knows its own day keys; the list knows its day groups.
        // Neither uses the DTO's own "daykey" field, which slot_dto builds with
        // userdate('%Y-%m-%d') and therefore does not zero-pad ("2026-10-9").
        const resolveDayKeyForSlot = (key) => {
            if (calendarPickerInstance) {
                return calendarPickerInstance.findDayKeyForSlotKey(key) || '';
            }
            if (listController) {
                return listController.getDayKeyForSlot(key) || '';
            }
            return '';
        };

        const goToDayKey = (dayKey) => {
            if (calendarPickerInstance) {
                calendarPickerInstance.goToDay(dayKey);
            } else if (listController) {
                listController.expandDay(dayKey);
            }
        };

        // Neither picker listens for selection changes, so an external removal has to tell the one
        // on screen to repaint - otherwise the just-removed slot stays highlighted.
        const refreshActivePicker = () => {
            if (refreshFixedEditor) {
                refreshFixedEditor();
            }
            if (listController) {
                listController.refresh();
            }
        };

        const renderSelectionSummary = async() => {
            if (!summaryRegion) {
                return;
            }

            const keys = getSelectedSlotKeys(selectionInput);
            if (keys.length === 0) {
                summaryRegion.innerHTML = '';
                return;
            }

            let currency = '';
            const rows = [];
            // Look each slot up by its option-scoped uid: slotsMap is keyed by the time-only wire
            // key, so in a merged calendar it only holds the LAST option merged under that time -
            // the summary would show that option's labels and price for a slot picked in another
            // one. The row itself keeps the wire key: it goes into data-slot-key, which both the
            // remove button and resolveDayKeyForSlot() read back.
            const uids = selectionKeysToUids(keys);
            keys.forEach((key, index) => {
                const slot = slotsByUid.get(uids[index]) || slotsMap.get(key);
                if (!slot) {
                    return;
                }
                if (!currency) {
                    currency = String(slot.currency || '').trim();
                }
                rows.push({
                    key,
                    // The PICKER's own day key - deliberately not slot.daykey, which slot_dto
                    // builds with userdate('%Y-%m-%d') and therefore does NOT zero-pad
                    // ("2026-10-9"), so it would never match a picker day key on a single-digit
                    // date and every such row's "jump to day" would silently do nothing.
                    daykey: resolveDayKeyForSlot(key),
                    daylabel: String(slot.daylabel || ''),
                    timelabel: String(slot.timelabel || key),
                    priceformatted: (usePrices && Number(slot.price || 0) > 0 && slot.priceformatted)
                        ? String(slot.priceformatted)
                        : '',
                });
            });

            if (rows.length === 0) {
                summaryRegion.innerHTML = '';
                return;
            }

            const maxSlots = Math.max(1, Number(maxSelectionInput?.value || 1));
            const showtotal = usePrices && lastValidatedTotal !== null && lastValidatedTotal > 0;
            const {html, js} = await Templates.renderForPromise('mod_booking/slotbooking/slot_selection_summary', {
                heading: summaryHeading,
                countlabel: await getString('slot_selection_count', 'mod_booking', {
                    count: rows.length,
                    max: maxSlots,
                }),
                showtotal,
                totalformatted: showtotal
                    ? `${lastValidatedTotal.toFixed(2)}${currency ? ' ' + currency : ''}`
                    : '',
                rows,
            });
            Templates.replaceNodeContents(summaryRegion, html, js);

            summaryRegion.querySelectorAll('[data-action="goto-day"]').forEach(button => {
                button.addEventListener('click', () => {
                    const dayKey = button.closest('[data-day-key]')?.dataset.dayKey || '';
                    if (dayKey) {
                        goToDayKey(dayKey);
                    }
                });
            });

            summaryRegion.querySelectorAll('[data-action="remove-slot"]').forEach(button => {
                button.addEventListener('click', () => {
                    const key = button.closest('[data-slot-key]')?.dataset.slotKey || '';
                    if (!key || !fixedSelection) {
                        return;
                    }
                    // Routed through the same adapter the timeline uses, so this persists to the
                    // hidden input and dispatches 'change' - which re-renders the summary, the day
                    // timeline and the calendar day badges together, from one source of truth.
                    // The summary rows carry wire keys, the adapter works in uids.
                    fixedSelection.toggle(selectionKeysToUids([key])[0]);
                    // See refreshFixedEditor above: the timeline does not listen for selection
                    // changes, so the removed slot would stay highlighted on the visible day.
                    refreshActivePicker();
                });
            });
        };

        // Live server-side pre-validation: on every selection change we ask the save_slot_selection
        // webservice whether the current selection is bookable and what it costs, and surface the first
        // error (or the running total price) inline. The DynamicForm submit stays the final gate.
        const feedbackRegion = ensureFeedbackRegion(container, teacherContainer);
        const renderLiveFeedback = (result) => {
            feedbackRegion.classList.remove('text-danger', 'text-success');
            if (!result) {
                feedbackRegion.textContent = '';
                lastValidatedTotal = null;
                renderSelectionSummary();
                return;
            }

            if (!result.valid) {
                const messages = (result.errors && typeof result.errors === 'object')
                    ? Object.values(result.errors).filter(Boolean)
                    : [];
                if (messages.length > 0) {
                    feedbackRegion.classList.add('text-danger');
                    feedbackRegion.textContent = String(messages[0]);
                } else {
                    feedbackRegion.textContent = '';
                }
                lastValidatedTotal = null;
                renderSelectionSummary();
                return;
            }

            const price = Number(result.price || 0);
            lastValidatedTotal = price;

            // With the summary present the total belongs in ITS total row, directly under the
            // per-slot prices it adds up - printing it here as well would show the same number
            // twice in two places. This region then carries validation errors only.
            if (summaryRegion) {
                feedbackRegion.textContent = '';
                renderSelectionSummary();
                return;
            }

            if (usePrices && price > 0) {
                const selectedKeys = getSelectedSlotKeys(selectionInput);
                const currency = String(
                    slotsByUid.get(selectionKeysToUids(selectedKeys)[0])?.currency
                        || slotsMap.get(selectedKeys[0])?.currency
                        || ''
                ).trim();
                feedbackRegion.classList.add('text-success');
                feedbackRegion.textContent = `${price.toFixed(2)}${currency ? ' ' + currency : ''}`;
            } else {
                feedbackRegion.textContent = '';
            }
        };

        let liveValidateTimer = null;
        const liveValidate = () => {
            if (liveValidateTimer) {
                window.clearTimeout(liveValidateTimer);
            }
            liveValidateTimer = window.setTimeout(async() => {
                const keys = getSelectedSlotKeys(selectionInput);
                if (keys.length === 0) {
                    renderLiveFeedback(null);
                    return;
                }
                const teacherMap = parseTeacherSelection(teacherSelectionInput);
                try {
                    // persistselection=false: feedback only - a late response of this debounced
                    // call must never (re)write the slot store behind the booking commit's back.
                    const result = await saveSelection(Number(activeOptionId) || 0, Number(userid) || 0, keys, teacherMap, false);
                    renderLiveFeedback(result);
                } catch (e) {
                    renderLiveFeedback(null);
                }
            }, 300);
        };

        // The selection adapter of the calendar: the day timeline, the compact calendar and the
        // remove button of the summary all toggle slots through it.
        const createFixedSelection = () => {
            const maxInput = container.querySelector('input[name="slot_max_selection"]');
            const maxSlots = Number(maxInput?.value || 1);
            // Resolves to whichever option currently owns the selection - falls back to the primary
            // option's maxSlots when nothing is selected yet.
            const resolveMaxSlots = (optId) => optionMaxMap.get(Number(optId)) || maxSlots;
            return createHiddenInputSelection(selectionInput, resolveMaxSlots, {
                resolveOptionId: resolveSlotOptionId,
                toUids: selectionKeysToUids,
                toWireKeys: uidsToSelectionKeys,
                // Below the day timeline the click happened in; the compact calendar hides that
                // timeline and takes the clicks itself.
                limitHintAnchor: () => (fixedEditorRoot && fixedEditorRoot.style.display !== 'none'
                    ? fixedEditorRoot
                    : calendarRoot),
                onOptionSwitch: () => Notification.addNotification({
                    message: slotbookingSwitchedOptionMessage,
                    type: 'info',
                }),
            });
        };

        // With calendar="compact", the compact calendar is shown instead of the month grid and the day
        // timeline. It marks the calendar as initialized, so the standard calendar below is skipped.
        if (compactCalendar && calendarRoot && fixedEditorRoot && !calendarRoot.dataset.slotCalendarInitialized) {
            fixedSelection = createFixedSelection();
            fixedEditorRoot.style.display = 'none';
            calendarPickerInstance = await initCompactCalendar(calendarRoot, {
                slots,
                mode: 'fixed',
                selection: fixedSelection,
                optionColors,
                display: compactCalendarDisplay,
            });
            // The summary's remove button repaints the calendar through this.
            refreshFixedEditor = () => calendarPickerInstance.refresh();
            calendarRoot.dataset.slotCalendarInitialized = '1';
            setupSidebar(calendarPickerInstance);
        }

        if (calendarRoot && !calendarRoot.dataset.slotCalendarInitialized) {
            const maxInput = container.querySelector('input[name="slot_max_selection"]');
            const maxSlots = Number(maxInput?.value || 1);

            // ONE adapter for the whole setupInteractiveUi() run (see the declaration above),
            // instead of a new one per day render. Must exist before initSlotCalendarPicker below:
            // the picker fires onDayChange from inside its own constructor, which lands in
            // renderFixedEditorForDay and needs it immediately.
            if (fixedEditorRoot) {
                fixedSelection = createFixedSelection();
            }


            const selectedDayLabel = await getString('slot_selection_selectedday', 'mod_booking');

            const calendarOptions = {
                slots,
                selectedLabel: selectedDayLabel,
                // The summary owns the count when it is present, as a real translated string -
                // the picker's built-in counter would otherwise print the same thing twice.
                showSelectionInfo: !summaryEnabled,
                timezone,
                maxSelection: maxSlots,
                // Reopen on whichever day the user was last looking at (see persistedActiveDayKey
                // above) rather than always defaulting back to today/the first bookable day - most
                // relevant right after a validation error re-renders this picker from scratch, so the
                // error stays visible in the context the user was already looking at.
                initialActiveDay: persistedActiveDayKey,
                initialSelection: fixedEditorRoot
                    ? []
                    : selectionKeysToUids(selectionInput.value
                        ? selectionInput.value.split(',').map(v => v.trim()).filter(Boolean)
                        : []),
                onChange: fixedEditorRoot
                    ? () => {}
                    : (selection) => {
                        const resolved = enforceSingleOptionSelection(selection);
                        selectionInput.value = uidsToSelectionKeys(resolved).join(',');
                        selectionInput.dispatchEvent(new Event('change', {bubbles: true}));
                    },
            };

            if (fixedEditorRoot) {
                calendarOptions.showSlotList = false;
                calendarOptions.showPriceLegend = usePrices;
                let lastRenderedDaySlots = [];
                const renderFixedEditorForDay = async(daySlots) => {
                    const normalizedDaySlots = Array.isArray(daySlots) ? daySlots : [];
                    lastRenderedDaySlots = normalizedDaySlots;
                    if (normalizedDaySlots.length === 0) {
                        fixedEditorRoot.innerHTML = '';
                        fixedEditorRoot.style.display = 'none';
                        return;
                    }

                    fixedEditorRoot.style.display = '';
                    await renderFixedSlotsEditor(
                        fixedEditorRoot,
                        normalizedDaySlots,
                        fixedSelection,
                        timeFormatter,
                        optionColors
                    );

                    if (!fixedEditorRoot.childElementCount) {
                        fixedEditorRoot.style.display = 'none';
                    }
                };
                refreshFixedEditor = () => renderFixedEditorForDay(lastRenderedDaySlots);
                calendarOptions.onDayChange = (dayKey, daySlots) => {
                    persistedActiveDayKey = dayKey;
                    renderFixedEditorForDay(daySlots);
                };
            } else {
                calendarOptions.onDayChange = (dayKey) => {
                    persistedActiveDayKey = dayKey;
                };
            }

            calendarPickerInstance = initSlotCalendarPicker(calendarRoot, calendarOptions);
            calendarRoot.dataset.slotCalendarInitialized = '1';
            setupSidebar(calendarPickerInstance);
        }

        if (listPickerRoot) {
            const listMaxInput = container.querySelector('input[name="slot_max_selection"]');
            const listMaxSlots = Number(listMaxInput?.value || 1);
            const resolveListMaxSlots = (optId) => optionMaxMap.get(Number(optId)) || listMaxSlots;
            // Hoisted into fixedSelection for the same reason as the calendar branch: the summary's
            // remove buttons must act on the SAME adapter the list's own clicks use, not a second
            // one built from the input behind its back.
            fixedSelection = createHiddenInputSelection(selectionInput, resolveListMaxSlots, {
                resolveOptionId: resolveSlotOptionId,
                toUids: selectionKeysToUids,
                toWireKeys: uidsToSelectionKeys,
                limitHintAnchor: listPickerRoot,
                onOptionSwitch: () => Notification.addNotification({
                    message: slotbookingSwitchedOptionMessage,
                    type: 'info',
                }),
            });
            listController = await renderSlotList(listPickerRoot, slots, fixedSelection);
        }

        if (!selectionInput.dataset.slotSelectionBound) {
            // Keep activeOptionId (and the hidden "id" field) in sync no matter which selection
            // mechanism fired the change - the calendar picker's onChange already calls
            // setActiveOptionId itself, but the fixedEditorRoot/listPickerRoot pickers only go
            // through createHiddenInputSelection, which doesn't know about booking options at all.
            // Registered FIRST on purpose: listeners run in registration order, and
            // refreshTeacherSelection below resolves the selected slots through activeOptionId.
            // Registered after it, switching to another merged option left the examiner picker
            // offering the PREVIOUS option's examiners for the newly picked slot.
            selectionInput.addEventListener('change', () => {
                const keys = getSelectedSlotKeys(selectionInput);
                if (keys.length > 0) {
                    // Prefer the option id createHiddenInputSelection stamped onto the input itself
                    // (unambiguous - it came from the clicked slot's own lane) over
                    // resolveSlotOptionId(key), which can't tell two merged options apart when they
                    // happen to share a "start:end" key.
                    const activeFromDataset = Number(selectionInput.dataset.activeOptionId || 0);
                    setActiveOptionId(activeFromDataset || resolveSlotOptionId(keys[0]));
                }
            });
            selectionInput.addEventListener('change', refreshTeacherSelection);
            selectionInput.addEventListener('change', liveValidate);
            // Mirror the hidden input's selection into the calendar picker. The picker does not own
            // the selection in this mode (initialSelection is [] and onChange a no-op - see the
            // fixedEditorRoot branch above), so without this its this.selected stayed permanently
            // empty: the day cells could not badge days holding a selection, and the built-in
            // counter always read "0/N selected" no matter what had actually been picked.
            selectionInput.addEventListener('change', () => {
                if (calendarPickerInstance) {
                    calendarPickerInstance.setSelectedKeys(
                        selectionKeysToUids(getSelectedSlotKeys(selectionInput))
                    );
                }
            });
            selectionInput.addEventListener('change', renderSelectionSummary);
            selectionInput.dataset.slotSelectionBound = '1';
        }

        // Seed both from whatever the input already carries: after a server validation error the
        // mform brings the previous slot_selection back, and the badges/summary must come back with
        // it rather than looking like nothing was ever selected.
        if (calendarPickerInstance) {
            calendarPickerInstance.setSelectedKeys(
                selectionKeysToUids(getSelectedSlotKeys(selectionInput))
            );
        }
        await renderSelectionSummary();
        await refreshTeacherSelection();
        liveValidate();

    };

    const reloadForm = async(reloadArgs = null) => {
        if (!container.isConnected || !formRegion.isConnected) {
            return;
        }

        if (reloadArgs) {
            currentLoadArgs = reloadArgs;
        }

        const validationButton = getValidationTriggerButton(container);
        if (validationButton) {
            validationButton.dataset.blocked = 'true';
        }

        // The form is only usable once the calendar and the editor are rebuilt, and that happens
        // after the AJAX request of the form has finished. Keep one pending entry over both steps,
        // so Behat does not continue in between.
        const pendingReload = new Pending('mod_booking/condition/slotBooking:reloadForm');
        try {
            await dynamicForm.load(currentLoadArgs);
            await setupInteractiveUi();
        } finally {
            pendingReload.resolve();
        }
    };

    // Change mode: an own booking is changed in this calendar, with the same picker as a new booking.
    // The load args editbaid / editslotkey make the form preselect it and treat its time as free.
    const baseLoadArgs = () => ({
        id: currentLoadArgs.id,
        userid: currentLoadArgs.userid,
        additionalids: currentLoadArgs.additionalids,
    });
    const startEdit = async(baid, slotkey, start = 0) => {
        if (!(baid > 0) || !String(slotkey).includes(':')) {
            return;
        }
        // Open the day of the booking - for a running one today, where its return can be chosen.
        const now = Math.floor(Date.now() / 1000);
        persistedActiveDayKey = toDayKey(Math.max(Number(start) || now, now), getFormTimeZone(container));
        await reloadForm({...baseLoadArgs(), editbaid: baid, editslotkey: String(slotkey)});
        container.scrollIntoView({behavior: 'smooth', block: 'start'});
    };
    const cancelEdit = () => reloadForm(baseLoadArgs());
    // "Review change" (also for a choice that extends an own booking), then back to booking mode.
    const reviewChange = (change) => openChangeReview(
        change,
        (message) => {
            if (!showBarMessage(container, message, 'error')) {
                Notification.alert('', message);
            }
        },
        () => reloadForm(baseLoadArgs())
    );
    // Above the calendar while a booking is changed: which one ("Cancel" is next to the button of the bar).
    const renderChangeBanner = (edit, timezone) => {
        formRegion.querySelector('.booking-slot-change-banner')?.remove();
        if (!edit) {
            return;
        }
        const banner = document.createElement('div');
        banner.className = 'booking-slot-change-banner d-flex align-items-center justify-content-between gap-2 mb-2';
        banner.setAttribute('role', 'status');
        const text = document.createElement('b');
        text.textContent = String(changeLabels.heading).replace('{$a}', periodLabel(edit.start, edit.end, timezone));
        banner.append(text);
        formRegion.insertBefore(banner, formRegion.firstChild);
    };

    // Fall 2: when a self-service move tab is present, wire the Book/Move switcher. The move tab
    // lazy-loads the slotUpdate DynamicForm controller; switching to it hides
    // the footer continue button (the book action) so only the move's own submit commits the move.
    const setupMoveTab = () => {
        const tabs = container.querySelector('.booking-slotbooking-tabs');
        const bookPane = container.querySelector('[data-slotpane="book"]');
        const movePane = container.querySelector('[data-slotpane="move"]');
        if (!tabs || !bookPane || !movePane || tabs.dataset.slotMoveTabBound === '1') {
            return;
        }
        tabs.dataset.slotMoveTabBound = '1';

        // The prepage reloads itself from the server every time the modal is shown
        // (bookit.js registerPrepageModalDelegatedListener -> loadPreBookingPage), and when that
        // round trip lands, renderTemplatesOnPage() replaces the whole modal body - including a tab
        // the user already switched to while it was still in flight. lastActiveSlotTab (module
        // scope, see its declaration) outlives that replacement, so the choice is re-applied below
        // once the rebuilt markup is wired. Without this the click was simply overwritten and the
        // user had to click a second time.
        const tabkey = Number(optionid) || 0;

        const links = Array.from(tabs.querySelectorAll('[data-slottab]'));

        // Build the "Update booking" editor right away (not lazily on first tab open) so it is ready
        // the moment the user switches tabs. A window resize on activation lets the picker recompute
        // its layout, which it could not while the move pane was still display:none.
        import('mod_booking/condition/slotUpdate')
            .then(module => module.init('booking-slotupdate-' + (Number(optionid) || 0)))
            .catch(Notification.exception);

        const activate = (target) => {
            lastActiveSlotTab.set(tabkey, target);
            links.forEach(link => link.classList.toggle('active', link.dataset.slottab === target));
            bookPane.classList.toggle('d-none', target !== 'book');
            movePane.classList.toggle('d-none', target !== 'move');

            // The footer continue button is the book action; hide it on the move tab so it is
            // neither visible nor clickable (the footer handler also honours the 'hidden' class).
            const footerContinue = getValidationTriggerButton(container);
            if (footerContinue) {
                footerContinue.classList.toggle('hidden', target === 'move');
            }

            if (target === 'move') {
                window.dispatchEvent(new Event('resize'));
            }
        };

        links.forEach(link => {
            link.addEventListener('click', event => {
                event.preventDefault();
                activate(link.dataset.slottab);
            });
        });

        // Re-apply a tab chosen before the reload replaced this markup. Only 'move' needs it -
        // 'book' is what the fresh markup already shows.
        if (lastActiveSlotTab.get(tabkey) === 'move') {
            activate('move');
        }

        // Reopening the dialog starts on the booking tab again, so the memory only lives as long as
        // this modal session. addEventListener does not touch any attribute, so it cannot trip
        // bookit.js's attribute observer the way a data attribute would.
        const modal = container.closest('[id^="sbPrePageModal_"]');
        if (modal && !modalsWithTabReset.has(modal)) {
            modalsWithTabReset.add(modal);
            modal.addEventListener('hidden.bs.modal', () => {
                lastActiveSlotTab.delete(tabkey);
            });
        }
    };
    // Wired BEFORE the first form load, deliberately. The tab markup comes from the prepage
    // template and does not depend on the form region at all, whereas reloadForm() below is a full
    // AJAX round trip. Called after it, the tabs stayed bare <a href="#"> links for that whole
    // window - the first click then jumped to the top of the page instead of switching panes,
    // which looks exactly like "it reloaded and did nothing".
    setupMoveTab();

    await reloadForm(currentLoadArgs);

    // Other places start the change mode with an event (detail: optionid, baid, slotkey, start) or a
    // link with ?slotedit=<baid>-<start>-<end>, e.g. "Change" next to a trip on the same page.
    if (container.dataset.slotEditBound !== '1') {
        container.dataset.slotEditBound = '1';
        document.addEventListener(SLOT_EDIT_EVENT, (event) => {
            const detail = event.detail || {};
            if (!container.isConnected || Number(detail.optionid || 0) !== Number(optionid || 0)) {
                return;
            }
            event.preventDefault();
            startEdit(Number(detail.baid || 0), String(detail.slotkey || ''), Number(detail.start || 0));
        });
        const fromUrl = /^(\d+)-(\d+)-(\d+)$/.exec(new URLSearchParams(window.location.search).get('slotedit') || '');
        if (fromUrl) {
            const url = new URL(window.location.href);
            url.searchParams.delete('slotedit');
            window.history.replaceState(window.history.state, '', url.toString());
            await startEdit(Number(fromUrl[1]), `${fromUrl[2]}:${fromUrl[3]}`, Number(fromUrl[2]));
        }
    }

    let continuebutton = getValidationTriggerButton(container);

    const bindValidationToContinueButton = (button) => {
        if (!button || button.dataset.slotValidationBound === '1') {
            return;
        }

        button.dataset.blocked = 'true';
        button.dataset.slotValidationBound = '1';

        button.addEventListener('click', (event) => {
            if (button.dataset.blocked === 'true') {
                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();
                dynamicForm.submitFormAjax();
            }
        });
    };

    bindValidationToContinueButton(continuebutton);

    dynamicForm.addEventListener(dynamicForm.events.FORM_SUBMITTED, async(e) => {
        e.preventDefault();
        const response = e.detail;

        if (!response) {
            return;
        }

        // Which option the server actually just processed - read from process_dynamic_submission()'s
        // own returned "id" field (JSON-encoded into response.data by core_form_dynamic_form)
        // rather than trusting the client-side activeOptionId tracking alone. activeOptionId SHOULD
        // always match it (see setActiveOptionId), but a client-side desync there (e.g. the
        // multi-option sidebar resolving to a different option than what was visibly shown) would
        // otherwise submit against the wrong option unnoticed - this is the authoritative source.
        let submittedOptionId = activeOptionId;
        try {
            const parsedData = JSON.parse(response.data || 'null');
            if (parsedData && parsedData.id) {
                submittedOptionId = Number(parsedData.id);
            }
        } catch (e) {
            // Malformed/missing response.data - fall back to activeOptionId above.
        }

        // If that isn't this page's primary option, this page's wizard can't continue the booking
        // for it (different merged options can have entirely different prepage condition
        // sequences) - try booking it straight into the cart instead (see addSwitchedOptionToCart
        // above), falling back to a full redirect to that option's own booking page only if
        // something else still needs the user's attention.
        if (submittedOptionId !== Number(optionid) && optionUrls.has(submittedOptionId)) {
            const confirmTitle = await getString('confirmbookingtitle', 'mod_booking');
            const confirmQuestion = await getString('confirmbookinglong', 'mod_booking');
            const yesLabel = await getString('yes');
            const noLabel = await getString('no');
            Notification.confirm(confirmTitle, confirmQuestion, yesLabel, noLabel, () => {
                addSwitchedOptionToCart(submittedOptionId, Number(userid) || 0);
            });
            return;
        }

        if (!continuebutton) {
            continuebutton = getValidationTriggerButton(container);
            bindValidationToContinueButton(continuebutton);
        }
        if (continuebutton) {
            continuebutton.dataset.blocked = 'false';
            continuebutton.click();
        }
    });

    dynamicForm.addEventListener(dynamicForm.events.SERVER_VALIDATION_ERROR, async() => {
        await setupInteractiveUi();
        showValidationFeedback(container);
    });

    dynamicForm.addEventListener(dynamicForm.events.CLIENT_VALIDATION_ERROR, async() => {
        await setupInteractiveUi();
        showValidationFeedback(container);
    });

    if (!container.dataset.slotbookingRefreshBound) {
        const slotbookingRefreshHandler = async(event) => {
            if (!container.isConnected || !formRegion.isConnected) {
                document.removeEventListener(SLOTBOOKING_REFRESH_EVENT, slotbookingRefreshHandler);
                return;
            }

            const detail = event.detail || {};
            const refreshedOptionid = Number(detail.optionid || 0);
            const refreshedUserid = Number(detail.userid || 0);

            if (refreshedOptionid !== Number(optionid || 0)) {
                return;
            }

            if (refreshedUserid > 0 && refreshedUserid !== Number(userid || 0)) {
                return;
            }

            await reloadForm();
        };

        document.addEventListener(SLOTBOOKING_REFRESH_EVENT, slotbookingRefreshHandler);

        container.dataset.slotbookingRefreshBound = '1';
    }
}

/**
 * Show first validation error from the current prepage form.
 *
 * @param {HTMLElement} container
 */
function showValidationFeedback(container) {
    const validationMessages = Array.from(container.querySelectorAll('.invalid-feedback'))
        .map(element => (element.textContent || '').trim())
        .filter(Boolean);

    if (validationMessages.length > 0) {
        // Next to the button that was pressed when there is a booking bar, not out of sight at the top.
        if (showBarMessage(container, validationMessages[0], 'error')) {
            return;
        }
        Notification.addNotification({
            message: validationMessages[0],
            type: 'warning',
        });
    }
}
