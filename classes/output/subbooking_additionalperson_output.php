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
 * This file contains the definition for the renderable classes for column 'price'.
 *
 * @package   mod_booking
 * @copyright 2021 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author    Georg Maißer
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\output;

use mod_booking\booking_option_settings;
use mod_booking\booking_subbookit;
use mod_booking\singleton_service;
use renderer_base;
use renderable;
use templatable;

/**
 * This class prepares data for displaying the column 'action'.
 *
 * @package     mod_booking
 * @copyright   2022 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @author      Georg Maißer
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subbooking_additionalperson_output implements renderable, templatable {
    /** @var array $data */
    public $data = [];


    /**
     * Constructur for render timeslot class.
     *
     * @param booking_option_settings $settings
     * @param int $userid the user who books (e.g. the user a cashier books for), 0 for the current user
     */
    public function __construct(booking_option_settings $settings, int $userid = 0) {

        $data = [];

        $user = empty($userid) ? null : singleton_service::get_instance_of_user($userid);

        // There might be more than one relevant subbooking to handle.
        foreach ($settings->subbookings as $subbooking) {
            // We only treat our kind of subbookings here.
            if ($subbooking->type !== 'subbooking_additionalperson') {
                continue;
            }

            $html = booking_subbookit::render_bookit_button($settings, $subbooking->id, $userid);

            // Also gives the template the user (userid) for the form of the persons.
            $subbookingdata = $settings->return_subbooking_option_information($subbooking->id, $user);

            $subbookingdata['button'] = $html;

            $data[] = $subbookingdata;
        }

        $this->data['subbookings'] = $data;
        $this->data['shoppingcartisinstalled'] = class_exists('local_shopping_cart\shopping_cart') ? true : false;
    }

    /**
     * Export for template.
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output) {

        return $this->data;
    }
}
