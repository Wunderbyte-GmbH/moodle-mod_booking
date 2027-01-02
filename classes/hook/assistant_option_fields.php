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
 * Asks which custom fields the AI assistant should fill when it creates a booking option.
 *
 * The answer becomes part of the description of the input "optionfields", so the assistant knows the fields of a plugin
 * without looking them up. Without a callback the description stays as it is.
 *
 * @package    mod_booking
 * @copyright  2027 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to tell the AI assistant which custom fields to fill for a new booking option.')]
#[\core\attribute\tags('mod_booking')]
final class assistant_option_fields {
    /** @var string[] Instruction per shortname. */
    private array $fields = [];

    /**
     * Names a custom field the assistant should fill.
     *
     * @param string $shortname Short name of a custom field of booking options.
     * @param string $instruction What to fill in, one short English sentence. It counts towards every request to the AI.
     */
    public function add_field(string $shortname, string $instruction): void {
        $this->fields[$shortname] = $instruction;
    }

    /**
     * The fields as one text.
     *
     * @return string Empty without fields.
     */
    public function get_text(): string {
        $texts = [];
        foreach ($this->fields as $shortname => $instruction) {
            $texts[] = $shortname . ': ' . $instruction;
        }
        return $texts ? 'For a new option always fill: ' . implode(' ', $texts) : '';
    }
}
