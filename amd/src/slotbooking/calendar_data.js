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
 * Reads the calendar data element of the slot forms (slotbooking_form::calendar_data_html()).
 *
 * The data is JSON in <script type="application/json" data-name="..."> elements inside the element
 * with data-region="slot-calendar-data". It is no form input, so the dynamic form does not post it back.
 *
 * @module     mod_booking/slotbooking/calendar_data
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * The parsed JSON of one script element, or the fallback.
 *
 * @param {HTMLElement|null} element the calendar data element
 * @param {string} name data-name of the script element
 * @param {object|Array} fallback
 * @return {object|Array}
 */
const readJson = (element, name, fallback) => {
    const script = element ? element.querySelector(`script[data-name="${name}"]`) : null;
    try {
        const parsed = JSON.parse(script?.textContent || '');
        return parsed && typeof parsed === 'object' ? parsed : fallback;
    } catch {
        return fallback;
    }
};

/**
 * The calendar entries (slots or user-defined days).
 *
 * @param {HTMLElement|null} element the calendar data element
 * @return {Array}
 */
export const readSlots = (element) => {
    const slots = readJson(element, 'slots', []);
    return Array.isArray(slots) ? slots : [];
};

/**
 * Duration options of user-defined options, by option id. The server sends each distinct
 * configuration once ({configs, byoption}); this resolves it per option.
 *
 * @param {HTMLElement|null} element the calendar data element
 * @return {Object<string, {options: Object<string, string>, defaultduration: number}>}
 */
export const readDurationOptions = (element) => {
    const data = readJson(element, 'durationoptions', {});
    const configs = data.configs || {};
    const byOption = data.byoption || {};
    const result = {};
    Object.keys(byOption).forEach(optionid => {
        const config = configs[byOption[optionid]];
        if (config) {
            result[optionid] = config;
        }
    });
    return result;
};
