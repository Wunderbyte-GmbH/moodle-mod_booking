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
 * Booking history table.
 *
 * @package     mod_booking
 * @copyright   2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @author      Bernhard Fischer-Sengseis
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\table;

use core_plugin_manager;
use mod_booking\local\bookingstracker\bookingstracker_helper;
use mod_booking\local\bookingstracker\date_format;
use mod_booking\singleton_service;
use mod_booking\booking;

defined('MOODLE_INTERNAL') || die();

use local_wunderbyte_table\wunderbyte_table;
use stdClass;

global $CFG;

require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Booking history table.
 *
 * @package     mod_booking
 * @copyright   2025 Wunderbyte GmbH <info@wunderbyte.at>
 * @author      Bernhard Fischer-Sengseis
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class booking_history_table extends wunderbyte_table {
    /**
     * Return option column.
     *
     * @param stdClass $values
     * @return string
     */
    public function col_text(stdClass $values) {
        if ($this->is_downloading()) {
            return $values->text ?? '';
        }

        $helper = new bookingstracker_helper($values);
        if (!empty($values->scope) && $values->scope === 'optionstoconfirm') {
            // We don’t need to show the report page link, so we replace it with the option
            // view page in the approvers table where they confirm an answer.
            $helper->set_texticon('');
            $helper->set_reportoptionlink($helper->get_optionviewlink());
        }
        return $helper->render_col_text();
    }

    /**
     * Column for timecreated value.
     * @param stdClass $values
     * @return string
     */
    public function col_timecreated(stdClass $values) {
        $timestamp = (int)($values->timecreated ?? 0);
        return $this->is_downloading() ? date_format::download($timestamp) : date_format::datetime($timestamp);
    }

    /**
     * Column for details of operation.
     * @param stdClass $values
     * @return string
     */
    public function col_json(stdClass $values) {
        if (empty($values->json)) {
            return "";
        }
        $info = json_decode($values->json, true);

        if (is_array($info)) {
            $description = $this->get_bookingextension_history_description($values, $info);
            if ($description !== '') {
                return $description;
            }
        }

        // Customform edits carry one diff entry per changed field. Checked via
        // status (not via substring like below), because the values are free text.
        if ((int)$values->status === MOD_BOOKING_STATUSPARAM_CUSTOMFORM_EDITED && is_array($info)) {
            $lines = [];
            foreach ($info as $change) {
                if (!is_array($change) || !array_key_exists('newvalue', $change)) {
                    continue;
                }
                $a = new stdClass();
                $a->label = s($change['label'] ?? '');
                $a->oldvalue = s($change['oldvalue'] ?? '');
                $a->newvalue = s($change['newvalue'] ?? '');
                $lines[] = get_string('customformeditedhistory', 'mod_booking', $a);
            }
            return implode('<br>', $lines);
        }

        $a = new stdClass();
        if (strrpos($values->json, 'presence') !== false) {
            $possiblepresences = booking::get_array_of_possible_presence_statuses();
            $a->presenceold = $possiblepresences[$info['presence']['presenceold']];
            $a->presencenew = $possiblepresences[$info['presence']['presencenew']];
            return get_string('presencechangedhistory', 'mod_booking', $a);
        }
        if (strrpos($values->json, 'notes') !== false) {
            $a->notesold = $info['notes']['notesold'];
            $a->notesnew = $info['notes']['notesnew'];
            return get_string('noteseditedhistory', 'mod_booking', $a);
        }
        if (strrpos($values->json, 'booking') !== false) {
            $a->oldbooking = $info['booking']['oldbooking'];
            $a->newbooking = $values->bookingid;
            return get_string('movedbookinghistory', 'mod_booking', $a);
        };
        if (strrpos($values->json, 'completion') !== false) {
            $info = json_decode($values->json, true);
            $possiblecompletions =
            [   0 => get_string('statusincomplete', 'booking'),
                1 => get_string('completed', 'booking'),
            ];
            $a = new stdClass();
            $a->completionold = $possiblecompletions[$info['completion']['completionold']];
            $a->completionnew = $possiblecompletions[$info['completion']['completionnew']];
            return get_string('completionchangedhistory', 'mod_booking', $a);
        }
        return "";
    }

    /**
     * Resolve history description from installed booking extensions.
     *
     * @param stdClass $values booking history row values
     * @param array $info decoded json payload
     * @return string
     */
    private function get_bookingextension_history_description(stdClass $values, array $info): string {
        $component = (string)($info['component'] ?? '');
        if (strpos($component, 'bookingextension_') !== 0) {
            return '';
        }

        $pluginname = substr($component, strlen('bookingextension_'));
        if ($pluginname === '') {
            return '';
        }

        $plugins = core_plugin_manager::instance()->get_plugins_of_type('bookingextension');
        if (!isset($plugins[$pluginname])) {
            return '';
        }

        $class = "\\bookingextension_{$pluginname}\\{$pluginname}";
        if (!class_exists($class) || !method_exists($class, 'get_booking_history_description')) {
            return '';
        }

        try {
            return (string)$class::get_booking_history_description($values, $info);
        } catch (\Throwable $e) {
            return '';
        }
    }


    /**
     * Column for details of operation.
     * @param stdClass $values
     * @return string
     */
    public function col_status(stdClass $values) {
        $status = booking::get_array_of_possible_booking_history_statuses();
        $resolved = $status[$values->status];
        return "$values->status - $resolved";
    }

    /**
     * Column for details of operation.
     * @param stdClass $values
     * @return string
     */
    public function col_usermodified(stdClass $values) {
        // The user is unknown for entries that were restored from a backup without this value.
        if (empty($values->usermodified)) {
            return '';
        }
        $user = singleton_service::get_instance_of_user((int)$values->usermodified);
        if (empty($user->id)) {
            return '';
        }
        return "$user->firstname $user->lastname";
    }
}
