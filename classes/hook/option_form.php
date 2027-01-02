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
 * Lets other plugins adapt the form of a booking option, e.g. the custom fields they own.
 *
 * The form is complete and holds its values, both when it is shown and when it is submitted. A plugin can change,
 * add or remove elements, set the value of an empty element while the form is not submitted, and add a check with
 * $hook->mform->addFormRule(). Without a callback the form stays as it is.
 *
 * It is only asked for the form. Booking options are also created by import, web service, duplication and the AI assistant.
 *
 * @package    mod_booking
 * @copyright  2027 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to adapt the form of a booking option.')]
#[\core\attribute\tags('mod_booking')]
final class option_form {
    /**
     * Constructor.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param int $cmid Course module id of the booking instance.
     * @param int $optionid Booking option id, 0 for a new one.
     */
    public function __construct(
        /** @var \MoodleQuickForm The form. */
        public readonly \MoodleQuickForm $mform,
        /** @var int Course module id of the booking instance. */
        public readonly int $cmid,
        /** @var int Booking option id, 0 for a new one. */
        public readonly int $optionid
    ) {
    }
}
