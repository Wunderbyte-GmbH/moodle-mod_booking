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
 * Asks which terms a user accepted for a booking, for the placeholder {acceptedterms} in messages.
 *
 * Without a callback the placeholder stays empty.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to add a link to the terms a user accepted to messages about a booking.')]
#[\core\attribute\tags('mod_booking')]
final class accepted_terms {
    /** @var string Text of the link. */
    private string $title = '';

    /** @var \moodle_url|null Page with the accepted version. */
    private ?\moodle_url $url = null;

    /**
     * Constructor.
     *
     * @param int $optionid Booking option id.
     * @param int $userid User who booked.
     */
    public function __construct(
        /** @var int Booking option id. */
        public readonly int $optionid,
        /** @var int User who booked. */
        public readonly int $userid
    ) {
    }

    /**
     * Sets the accepted terms. The first terms given are kept.
     *
     * @param string $title Plain text of the link, e.g. "Terms and conditions of Yoga Anna".
     * @param \moodle_url $url Page with exactly the accepted version, readable without login.
     */
    public function set_terms(string $title, \moodle_url $url): void {
        if ($this->url === null) {
            $this->title = $title;
            $this->url = $url;
        }
    }

    /**
     * Text of the link.
     *
     * @return string
     */
    public function get_title(): string {
        return $this->title;
    }

    /**
     * Page with the accepted version, null without terms.
     *
     * @return \moodle_url|null
     */
    public function get_url(): ?\moodle_url {
        return $this->url;
    }
}
