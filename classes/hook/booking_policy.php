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
 * Asks for terms a user has to accept in the step "Booking policy", e.g. the terms and conditions of a seller.
 *
 * They are shown in addition to the booking policy of the booking instance. Without a callback nothing is added.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to add terms a user has to accept before booking a booking option.')]
#[\core\attribute\tags('mod_booking')]
final class booking_policy {
    /** @var string Reference of the terms, empty when there are none. */
    private string $reference = '';

    /** @var string Heading of the closed text. */
    private string $title = '';

    /** @var string Text of the checkbox. */
    private string $label = '';

    /** @var \Closure|null Returns the text as HTML. */
    private ?\Closure $content = null;

    /**
     * Constructor.
     *
     * @param int $optionid Booking option id.
     * @param \context $context Context of the booking option (module context).
     * @param int $userid User who wants to book.
     * @param bool $bookeddirectly Whether the user books without the shopping cart, i.e. pays nothing.
     */
    public function __construct(
        /** @var int Booking option id. */
        public readonly int $optionid,
        /** @var \context Context of the booking option. */
        public readonly \context $context,
        /** @var int User who wants to book. */
        public readonly int $userid,
        /** @var bool Whether the user books without the shopping cart. */
        public readonly bool $bookeddirectly
    ) {
    }

    /**
     * Sets the terms the user has to accept. The first terms given are kept.
     *
     * @param string $reference Names the terms and their version. The user is asked again when it changes; it is
     *      handed back with {@see booking_policy_accepted}.
     * @param string $title Plain text above the closed text, e.g. "Read the terms of Yoga Anna".
     * @param string $label Plain text of the checkbox.
     * @param \Closure $content Returns the terms as safe HTML; only called when they are shown.
     */
    public function set_policy(string $reference, string $title, string $label, \Closure $content): void {
        if ($this->reference !== '' || $reference === '') {
            return;
        }
        $this->reference = $reference;
        $this->title = $title;
        $this->label = $label;
        $this->content = $content;
    }

    /**
     * Whether there are terms to accept.
     *
     * @return bool
     */
    public function has_policy(): bool {
        return $this->reference !== '';
    }

    /**
     * Reference of the terms, empty when there are none.
     *
     * @return string
     */
    public function get_reference(): string {
        return $this->reference;
    }

    /**
     * Heading of the text.
     *
     * @return string
     */
    public function get_title(): string {
        return $this->title;
    }

    /**
     * Text of the checkbox.
     *
     * @return string
     */
    public function get_label(): string {
        return $this->label;
    }

    /**
     * The terms as HTML.
     *
     * @return string
     */
    public function get_content(): string {
        return $this->content ? (string)($this->content)() : '';
    }
}
