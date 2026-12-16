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
 * This file contains the definition for the renderable classes for booked users.
 *
 * It is used to display a configurable list of booked users for a given context.
 *
 * @package     mod_booking
 * @copyright   2024 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author      Bernhard Fischer
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\output;

use context;
use context_system;
use local_wunderbyte_table\filters\types\standardfilter;
use mod_booking\local\bulk_check\bulk_check;
use mod_booking\local\scheduledmails as scheduledmails_local;
use mod_booking\local\table_access;
use moodle_url;
use mod_booking\table\scheduledmails_table;
use renderer_base;
use renderable;
use templatable;

/**
 * This file contains the definition for the renderable classes for booked users.
 *
 * It is used to display the list of scheduled mails.
 *
 * @package     mod_booking
 * @copyright   2025 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author      Georg Maißer
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scheduledmails implements renderable, templatable {
    /** @var string $renderedtable */
    public string $renderedtable = '';

    /** @var scheduledmails_table $table */
    public scheduledmails_table $table;

    /**
     * Constructor.
     * @param int $contextid
     * @return void
     */
    public function __construct(int $contextid) {
        $table = new scheduledmails_table('scheduledmails', $contextid);
        table_access::declare_any_capability(
            $table,
            context::instance_by_id($contextid),
            ['mod/booking:viewscheduledmails', 'mod/booking:editbookingrules']
        );

        $columns = [
            'rulename' => get_string('rulename', 'mod_booking'),
            'name' => get_string('name'),
            'subject' => get_string('subject', 'mod_booking'),
            'message' => get_string('messagetext', 'mod_booking'),
            'optionid' => get_string('bookingoption', 'mod_booking'),
            'cmid' => get_string('booking', 'mod_booking'),
            'nextruntime' => get_string('nextruntime', 'mod_booking'),
            'status' => get_string('status', 'mod_booking'),
            'action' => get_string('actions'),
        ];

        $table->define_columns(array_keys($columns));
        $table->define_headers(array_values($columns));
        unset($columns['status']);
        unset($columns['action']);
        $table->define_sortablecolumns(array_keys($columns));
        [$fields, $from, $where, $params] = scheduledmails_local::get_sql($contextid);
        $table->set_sql($fields, $from, $where, $params);

        $standardfilter = new standardfilter('rulename', get_string('rulename', 'mod_booking'));
        $table->add_filter($standardfilter);

        $standardfilter = new standardfilter('name', get_string('name'));
        $table->add_filter($standardfilter);

        $standardfilter = new standardfilter('cmid', get_string('booking', 'mod_booking'));
        $table->add_filter($standardfilter);

        $table->pageable(true);
        $table->showrowcountselect = true;
        $table->showcountlabel = true;
        $table->showdownloadbutton = true;
        $table->showfilterontop = true;
        $table->addcheckboxes = true;
        // Everything the table shows as text is searchable. The columns optionid and cmid show the
        // title of the booking option and the name of the booking instance, so these are searched.
        $table->fulltextsearchcolumns = [
            'rulename',
            'name',
            'subject',
            'message',
            'optiontitle',
            'bookingname',
        ];

        $table->define_cache('mod_booking', 'scheduledmailscache');
        // Queued and sent mails don't invalidate the cache, so the reload button purges it.
        $table->showreloadbutton = true;
        $table->reloadpurgescache = true;

        // The actions delete scheduled mails, so they are for users who may edit them.
        if (has_capability('mod/booking:editscheduledmails', context::instance_by_id($contextid))) {
            $table->actionbuttons[] = [
                'label' => get_string('delete'), // Name of your action button.
                'class' => 'btn btn-danger',
                'href' => '#',
                'methodname' => 'deleteitem', // The method needs to be added to your child of wunderbyte_table class.
                'nomodal' => false,
                'selectionmandatory' => true,
                'data' => [ // Will be added eg as data-id = $values->id, so values can be transmitted to the method above.
                    'id' => 'id',
                    'titlestring' => 'deletedatatitle',
                    'bodystring' => 'deletedatabody',
                    'submitbuttonstring' => 'deletedatasubmit',
                    'component' => 'local_wunderbyte_table',
                    'labelcolumn' => 'firstname',
                ],
            ];

            $table->actionbuttons[] = [
                'label' => get_string('delete', 'core') . ' ' . get_string('status', 'mod_booking') . ': ' . get_string('no'),
                'class' => 'btn btn-warning',
                'href' => '#',
                'id' => -1,
                'methodname' => 'cleanupinvalid',
                'nomodal' => false,
                'selectionmandatory' => false,
                'data' => [
                    'id' => 'id',
                    'titlestring' => 'scheduledmailscleanupinvalidtitle',
                    'bodystring' => 'scheduledmailscleanupinvalidbody',
                    'submitbuttonstring' => 'scheduledmailscleanupinvalidsubmit',
                    'component' => 'mod_booking',
                    'noselectionbodystring' => 'scheduledmailscleanupinvalidbody',
                ],
            ];
        }

        $this->renderedtable = $table->outhtml(5, true);
        $this->table = $table;
    }

    /**
     * Getter for table (for testing purposes).
     *
     * @return scheduledmails_table
     *
     */
    public function return_table() {
        return $this->table;
    }

    /**
     * Export for template.
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $data = [
            'renderedtable' => $this->renderedtable,
        ];

        // The parked mails of the bulk send checker are the other half of the queue, on a
        // page of their own because they are site wide.
        if (has_capability('mod/booking:managebulkcheck', context_system::instance())) {
            $parked = bulk_check::count_parked();
            $data['bulkcheckurl'] = (new moodle_url('/mod/booking/bulkcheck.php'))->out(false);
            $data['bulkcheckparked'] = $parked;
            $data['bulkcheckwarning'] = $parked > 0
                ? get_string('bulkcheckparkedwarning', 'mod_booking', $parked)
                : '';
        }

        return $data;
    }
}
