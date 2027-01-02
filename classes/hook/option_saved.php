<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_booking\hook;

/**
 * Tells other plugins that a booking option was saved, e.g. to complete the custom fields they own.
 *
 * It is sent for every way of saving: the form, import, web service, duplication and the AI assistant, for new and for
 * existing options, also if nothing changed. Everything is stored already.
 *
 * @package    mod_booking
 * @copyright  2027 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Tells plugins that a booking option was saved, in the form or in any other way.')]
#[\core\attribute\tags('mod_booking')]
final class option_saved {
    /**
     * Constructor.
     *
     * @param int $optionid Booking option id.
     * @param bool $isnew Whether the option was created just now.
     */
    public function __construct(
        /** @var int Booking option id. */
        public readonly int $optionid,
        /** @var bool Whether the option was created just now. */
        public readonly bool $isnew
    ) {
    }
}
