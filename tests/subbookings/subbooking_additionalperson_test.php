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

namespace mod_booking\subbookings;

use advanced_testcase;
use cache;
use mod_booking\booking_bookit;
use mod_booking\form\subbooking\additionalperson_form;
use mod_booking\price;
use mod_booking_generator;
use stdClass;

/**
 * Tests for the additional person subbooking: direct booking via the bookit webservice and the places.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\booking_bookit::bookit
 * @covers     \mod_booking\subbookings\sb_types\subbooking_additionalperson
 */
final class subbooking_additionalperson_test extends advanced_testcase {
    /** @var stdClass the booking option */
    private stdClass $option;

    /** @var int id of the additional person subbooking */
    private int $subbookingid;

    /** @var stdClass the user who books */
    private stdClass $user;

    /** @var mod_booking_generator */
    private mod_booking_generator $plugingenerator;

    /**
     * Create a booking instance with one option (10 places) and one additional person subbooking.
     */
    private function create_fixture(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);
        $this->user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($this->user->id, $course->id, 'student');

        $this->plugingenerator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $this->option = $this->plugingenerator->create_option([
            'bookingid' => $booking->id,
            'text' => 'Option with additional persons',
            'description' => 'Option with additional persons',
            'maxanswers' => 10,
        ]);
        $json = json_encode((object)[
            'name' => 'More persons',
            'type' => 'subbooking_additionalperson',
            'data' => (object)['description' => 'More persons', 'descriptionformat' => 1, 'useprice' => 0],
        ]);
        $subbooking = $this->plugingenerator->create_subbooking((object)[
            'name' => 'More persons',
            'type' => 'subbooking_additionalperson',
            'block' => 0,
            'optionid' => $this->option->id,
            'json' => $json,
        ]);
        $this->subbookingid = (int)$subbooking->id;
    }

    /**
     * Creates one more additional person subbooking for the option.
     *
     * @param string $name
     * @return int id of the subbooking
     */
    private function create_second_subbooking(string $name): int {
        $json = json_encode((object)[
            'name' => $name,
            'type' => 'subbooking_additionalperson',
            'data' => (object)['description' => $name, 'descriptionformat' => 1, 'useprice' => 0],
        ]);
        $subbooking = $this->plugingenerator->create_subbooking((object)[
            'name' => $name,
            'type' => 'subbooking_additionalperson',
            'block' => 0,
            'optionid' => $this->option->id,
            'json' => $json,
        ]);
        return (int)$subbooking->id;
    }

    /**
     * Stores the persons entered in the form of the subbooking, like the dynamic form does.
     *
     * @param int $persons
     * @param int $subbookingid 0 for the subbooking of the fixture
     */
    private function enter_persons(int $persons, int $subbookingid = 0): void {
        $data = (object)[
            'id' => $subbookingid ?: $this->subbookingid,
            'optionid' => $this->option->id,
            'subbooking_addpersons' => $persons,
        ];
        for ($i = 1; $i <= $persons; $i++) {
            $data->{'person_firstname_' . $i} = 'First' . $i;
            $data->{'person_lastname_' . $i} = 'Last' . $i;
            $data->{'person_age_' . $i} = 10 + $i;
        }
        additionalperson_form::store_data_in_cache($data, $this->user);
    }

    /**
     * All subbooking answer rows of the user, keyed by id.
     *
     * @return stdClass[]
     */
    private function subbooking_answers(): array {
        global $DB;
        return $DB->get_records('booking_subbooking_answers', ['sboptionid' => $this->subbookingid, 'userid' => $this->user->id]);
    }

    /**
     * The places of the user's answer of the option.
     *
     * @return int
     */
    private function places(): int {
        global $DB;
        return (int)$DB->get_field('booking_answers', 'places', [
            'optionid' => $this->option->id,
            'userid' => $this->user->id,
        ], MUST_EXIST);
    }

    /**
     * A booked user books the subbooking without price directly: the persons are saved
     * and count as places. Booking it a second time is refused.
     */
    public function test_free_subbooking_saves_persons_and_places(): void {
        $this->create_fixture();
        $this->plugingenerator->create_answer(['optionid' => $this->option->id, 'userid' => $this->user->id]);
        $this->assertSame(1, $this->places());

        $this->setUser($this->user);
        $this->enter_persons(2);
        $result = booking_bookit::bookit('subbooking', $this->subbookingid, (int)$this->user->id);
        $this->assertSame(1, (int)$result['status']);

        $rows = $this->subbooking_answers();
        $this->assertCount(1, $rows);
        $row = reset($rows);
        $this->assertSame(MOD_BOOKING_STATUSPARAM_BOOKED, (int)$row->status);
        $json = json_decode($row->json);
        $this->assertEquals(2, $json->subbooking_addpersons);
        $this->assertSame('First2', $json->person_firstname_2);
        $this->assertSame(3, $this->places());

        // A second call (e.g. a double click) must not book again.
        $result = booking_bookit::bookit('subbooking', $this->subbookingid, (int)$this->user->id);
        $this->assertSame(0, (int)$result['status']);
        $this->assertSame('notallowedtobook', $result['message']);
        $this->assertCount(1, $this->subbooking_answers());
        $this->assertSame(3, $this->places());
    }

    /**
     * A user who has not booked the option cannot book its subbooking directly.
     */
    public function test_subbooking_not_booked_directly_without_booking_of_option(): void {
        $this->create_fixture();

        $this->setUser($this->user);
        $this->enter_persons(1);
        $result = booking_bookit::bookit('subbooking', $this->subbookingid, (int)$this->user->id);

        $this->assertSame(0, (int)$result['status']);
        $this->assertSame('notallowedtobook', $result['message']);
        $this->assertCount(0, $this->subbooking_answers());
    }

    /**
     * A subbooking with a price has to go through the shopping cart. Its add to cart button calls the
     * bookit webservice as well, which booked it at once without payment (second answer row).
     */
    public function test_subbooking_with_price_not_booked_directly(): void {
        $this->create_fixture();
        $this->plugingenerator->create_pricecategory([
            'ordernum' => 1,
            'identifier' => 'default',
            'name' => 'Price',
            'defaultvalue' => 10,
            'disabled' => 0,
            'pricecatsortorder' => 1,
        ]);
        price::add_price('subbooking', $this->subbookingid, 'default', '10', 'EUR');
        $this->plugingenerator->create_answer(['optionid' => $this->option->id, 'userid' => $this->user->id]);

        $this->setUser($this->user);
        $this->enter_persons(1);
        $result = booking_bookit::bookit('subbooking', $this->subbookingid, (int)$this->user->id);

        $this->assertSame(0, (int)$result['status']);
        $this->assertSame('notallowedtobook', $result['message']);
        $this->assertCount(0, $this->subbooking_answers());
        $this->assertSame(1, $this->places());
    }

    /**
     * Shopping cart flow: reserving sets the places, unloading resets them, and the checkout keeps
     * them even when the form data is not in the cache any more (checkout in another session).
     */
    public function test_places_follow_reservation_unload_and_checkout(): void {
        $this->create_fixture();
        $this->plugingenerator->create_answer([
            'optionid' => $this->option->id,
            'userid' => $this->user->id,
            'status' => 'addedtocart',
        ]);
        $this->assertSame(1, $this->places());

        $this->setUser($this->user);
        $this->enter_persons(3);
        subbookings_info::save_response('subbooking', $this->subbookingid, MOD_BOOKING_STATUSPARAM_RESERVED, $this->user->id);
        $this->assertSame(4, $this->places());

        // Unload from the cart.
        subbookings_info::save_response('subbooking', $this->subbookingid, MOD_BOOKING_STATUSPARAM_NOTBOOKED, $this->user->id);
        $this->assertSame(1, $this->places());

        // Reserve again and check out without the form cache.
        subbookings_info::save_response('subbooking', $this->subbookingid, MOD_BOOKING_STATUSPARAM_RESERVED, $this->user->id);
        cache::make('mod_booking', 'subbookingforms')->purge();
        subbookings_info::save_response('subbooking', $this->subbookingid, MOD_BOOKING_STATUSPARAM_BOOKED, $this->user->id);
        $this->assertSame(4, $this->places());

        $rows = $this->subbooking_answers();
        $this->assertCount(1, $rows);
        $this->assertSame('Last3', json_decode(reset($rows)->json)->person_lastname_3);
    }

    /**
     * The persons of two additional person subbookings of the option are added up, but two answer
     * rows of the same subbooking (left from before the fix of the direct booking of paid
     * subbookings) count only once.
     */
    public function test_places_count_each_subbooking_once(): void {
        global $DB;

        $this->create_fixture();
        $secondsubbookingid = $this->create_second_subbooking('Children 4-12');
        $this->plugingenerator->create_answer(['optionid' => $this->option->id, 'userid' => $this->user->id]);

        // Old data: the first subbooking (2 persons) was booked twice.
        $json = json_encode((object)[
            'id' => $this->subbookingid,
            'optionid' => $this->option->id,
            'subbooking_addpersons' => 2,
        ]);
        for ($i = 0; $i < 2; $i++) {
            $DB->insert_record('booking_subbooking_answers', (object)[
                'itemid' => $this->subbookingid,
                'sboptionid' => $this->subbookingid,
                'optionid' => $this->option->id,
                'userid' => $this->user->id,
                'usermodified' => $this->user->id,
                'status' => MOD_BOOKING_STATUSPARAM_BOOKED,
                'json' => $json,
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
        }

        // Now the user books 1 person with the second subbooking.
        $this->setUser($this->user);
        $this->enter_persons(1, $secondsubbookingid);
        $result = booking_bookit::bookit('subbooking', $secondsubbookingid, (int)$this->user->id);
        $this->assertSame(1, (int)$result['status']);

        // The user, 2 persons of the first subbooking (once) and 1 person of the second one.
        $this->assertSame(4, $this->places());
    }
}
