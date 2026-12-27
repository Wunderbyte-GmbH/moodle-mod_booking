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

namespace mod_booking\hook;

/**
 * Asks which booking options may be shown to a user in lists, e.g. only those of published providers.
 *
 * The answer is a condition for the WHERE clause, so a list costs the same number of queries, however long it is. It
 * applies to every list of booking options, to the page of a single option, to its description and to the global
 * search. It does not apply to the own bookings of a user. Without a callback nothing is restricted.
 *
 * Use it for the question whether a user may see an option at all. What belongs on one page is chosen with the arguments of
 * the shortcode, e.g. a custom field. See docs/developer-guides/HOOKS_API.md, also for the places where it does not apply.
 *
 * Lists are cached by their SQL. A plugin whose answer depends on data that can change purges the lists with
 * cache_helper::purge_by_event('setbackoptionstable') when it does.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to restrict which booking options are shown to a user in lists, pages and search.')]
#[\core\attribute\tags('mod_booking')]
final class restrict_options {
    /** @var string[] Conditions. */
    private array $conditions = [];

    /** @var array Parameters of the conditions. */
    private array $params = [];

    /**
     * Constructor.
     *
     * @param int $userid User who looks at the booking options, 0 for a visitor who is not logged in.
     */
    public function __construct(
        /** @var int User who looks at the booking options, 0 for a visitor who is not logged in. */
        public readonly int $userid
    ) {
    }

    /**
     * Shows only the booking options that meet a condition. Conditions of several callbacks are combined with AND.
     *
     * @param string $sql Condition on the columns of {booking_options}, written without a table alias, e.g.
     *                    "bookingid NOT IN (SELECT b.id FROM {booking} b WHERE b.course = :myplugincourse)".
     * @param array $params Named parameters. Their names start with the name of the plugin, so they are unique.
     */
    public function add_condition(string $sql, array $params = []): void {
        if (array_intersect_key($params, $this->params)) {
            throw new \coding_exception('restrict_options: a parameter with this name exists already.');
        }
        $this->conditions[] = "($sql)";
        $this->params += $params;
    }

    /**
     * The combined condition, empty if nothing is restricted.
     *
     * @return string
     */
    public function get_sql(): string {
        return implode(' AND ', $this->conditions);
    }

    /**
     * Parameters of the combined condition.
     *
     * @return array
     */
    public function get_params(): array {
        return $this->params;
    }
}
