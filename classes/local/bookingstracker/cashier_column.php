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
 * The cashier column of the Bookings tracker (report2.php).
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\local\bookingstracker;

use context_system;
use core_plugin_manager;
use html_writer;
use moodle_url;

/**
 * The cashier column of the Bookings tracker (report2.php): a shopping cart icon next to the
 * last name that opens the cashier's desk of local_shopping_cart with the user of the row preselected.
 *
 * The column only exists in the displayed tables. The download never gets it: its columns come
 * from the scope classes (return_cols_for_download), while this column is added afterwards,
 * for the displayed table only.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cashier_column {
    /**
     * Key of the column. The prefix "action_" marks a column that has no counterpart in the SQL
     * of the table, so it is never offered for sorting (see scope_base::define_sortablecolumns_from_columns).
     *
     * @var string
     */
    public const COLUMN = 'action_cashier';

    /**
     * Whether the logged-in user gets the column: local_shopping_cart has to be installed and
     * the user has to be a cashier, as cashier.php requires this capability in the system context.
     *
     * @return bool
     */
    public static function is_available(): bool {
        if (empty(core_plugin_manager::instance()->get_plugin_info('local_shopping_cart'))) {
            return false;
        }
        return has_capability('local/shopping_cart:cashier', context_system::instance());
    }

    /**
     * Adds the column right after the last name. Tables without a last name column
     * (e.g. the tables that list booking options instead of users) are returned unchanged.
     *
     * @param array $columns [columnkey => header]
     * @return array [columnkey => header]
     */
    public static function add_to_columns(array $columns): array {
        if (!isset($columns['lastname']) || isset($columns[self::COLUMN])) {
            return $columns;
        }
        $result = [];
        foreach ($columns as $key => $header) {
            $result[$key] = $header;
            if ($key === 'lastname') {
                $result[self::COLUMN] = self::icon();
            }
        }
        return $result;
    }

    /**
     * The content of a cell: the shopping cart icon, linked to the cashier's desk
     * with the user preselected. Empty for a row without a user.
     *
     * @param int $userid
     * @return string
     */
    public static function render(int $userid): string {
        if (empty($userid)) {
            return '';
        }
        $url = new moodle_url('/local/shopping_cart/cashier.php', ['userid' => $userid]);
        // Like the profile link of the name, the cashier's desk opens in a new tab,
        // so the table keeps its page, filters and checked rows.
        return html_writer::link($url, self::icon(), ['target' => '_blank', 'rel' => 'noopener noreferrer']);
    }

    /**
     * The shopping cart icon, used as header and as content of the column.
     * An icon alone says nothing to a screen reader, so it gets the name of the page as label and tooltip.
     *
     * @return string
     */
    private static function icon(): string {
        $label = get_string('cashier', 'local_shopping_cart');
        return html_writer::tag('i', '', [
            'class' => 'fa fa-shopping-cart',
            'role' => 'img',
            'title' => $label,
            'aria-label' => $label,
        ]);
    }
}
