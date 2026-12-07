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
use context_system;
use mod_booking\price;
use mod_booking_generator;
use stdClass;

/**
 * Tests for price campaigns and the prices of subbookings.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_booking\price::get_prices_from_cache_or_db
 * @covers     \mod_booking\price::apply_campaigns
 */
final class subbooking_campaign_price_test extends advanced_testcase {
    /** @var stdClass the booking instance */
    private stdClass $booking;

    /** @var mod_booking_generator */
    private mod_booking_generator $plugingenerator;

    /**
     * Destroys the singletons after each test: the ids of a test can be used again by the next one.
     */
    public function tearDown(): void {
        parent::tearDown();
        /** @var mod_booking_generator $plugingenerator */
        $plugingenerator = self::getDataGenerator()->get_plugin_generator('mod_booking');
        $plugingenerator->teardown();
    }

    /**
     * Creates a booking instance, the price category "default", the booking option field "sport"
     * and the user profile field "membership".
     */
    private function create_fixture(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text',
            'shortname' => 'membership',
            'name' => 'membership',
        ]);

        $category = $this->getDataGenerator()->create_custom_field_category([
            'name' => 'Booking fields',
            'component' => 'mod_booking',
            'area' => 'booking',
            'itemid' => 0,
            'contextid' => context_system::instance()->id,
        ]);
        $category->save();
        $field = $this->getDataGenerator()->create_custom_field([
            'categoryid' => $category->get('id'),
            'name' => 'Sport',
            'shortname' => 'sport',
            'type' => 'text',
            'configdata' => json_encode([
                'required' => '0',
                'uniquevalues' => '0',
                'locked' => '0',
                'visibility' => '2',
                'defaultvalue' => '',
                'displaysize' => 30,
                'maxlength' => 50,
                'ispassword' => '0',
                'link' => '',
                'linktarget' => '',
            ]),
        ]);
        $field->save();

        $course = $this->getDataGenerator()->create_course();
        $this->booking = $this->getDataGenerator()->create_module('booking', ['course' => $course->id]);

        $this->plugingenerator = $this->getDataGenerator()->get_plugin_generator('mod_booking');
        $this->plugingenerator->create_pricecategory((object)[
            'ordernum' => 1,
            'name' => 'default',
            'identifier' => 'default',
            'defaultvalue' => 0,
            'pricecatsortorder' => 1,
        ]);
    }

    /**
     * Creates a booking option with a value in the booking option field "sport".
     *
     * @param string $name
     * @param string $sport
     * @return int id of the option
     */
    private function create_option(string $name, string $sport): int {
        $option = $this->plugingenerator->create_option((object)[
            'bookingid' => $this->booking->id,
            'text' => $name,
            'description' => $name,
            'maxanswers' => 10,
            'customfield_sport' => $sport,
        ]);
        return (int)$option->id;
    }

    /**
     * Creates a user with a value in the user profile field "membership".
     *
     * @param string $membership
     * @return stdClass
     */
    private function create_user(string $membership): stdClass {
        return $this->getDataGenerator()->create_user(['profile_field_membership' => $membership]);
    }

    /**
     * Creates a campaign for all booking options with "sport" = "tennis".
     * With a membership, only users with this membership get the campaign price.
     *
     * @param float $pricefactor
     * @param string $membership empty for a campaign for all users
     */
    private function create_campaign(float $pricefactor, string $membership = ''): void {
        $json = [
            'bofieldname' => 'sport',
            'fieldvalue' => 'tennis',
            'campaignfieldnameoperator' => '=',
            'cpfield' => null,
            'cpoperator' => null,
            'cpvalue' => null,
        ];
        if ($membership !== '') {
            $json['cpfield'] = 'membership';
            $json['cpoperator'] = '=';
            $json['cpvalue'] = [$membership];
        }
        $this->plugingenerator->create_campaign([
            'name' => 'Tennis campaign',
            'type' => 0,
            'starttime' => strtotime('yesterday'),
            'endtime' => strtotime('+1 month'),
            'pricefactor' => $pricefactor,
            'limitfactor' => 1,
            'extendlimitforoverbooked' => 0,
            'json' => json_encode($json),
        ]);
    }

    /**
     * Creates an additional item subbooking with a price.
     *
     * @param int $optionid the option of the subbooking
     * @param float $price
     * @param int $id the id of the subbooking, 0 for a new id
     * @return int id of the subbooking
     */
    private function create_subbooking(int $optionid, float $price, int $id = 0): int {
        global $DB;

        $record = (object)[
            'optionid' => $optionid,
            'name' => 'Racket',
            'type' => 'subbooking_additionalitem',
            'json' => json_encode([
                'name' => 'Racket',
                'type' => 'subbooking_additionalitem',
                'data' => ['description' => 'Racket', 'descriptionformat' => 1, 'useprice' => 1],
            ]),
            'block' => 0,
        ];
        if ($id > 0) {
            // A subbooking with the same id as an unrelated booking option, as it happens on most sites.
            $record->id = $id;
            $DB->insert_record_raw('booking_subbooking_options', $record, false, false, true);
            $sbid = $id;
        } else {
            $sbid = (int)$this->plugingenerator->create_subbooking($record)->id;
        }
        price::add_price('subbooking', $sbid, 'default', $price, 'EUR');
        return $sbid;
    }

    /**
     * The price of a subbooking does not depend on the campaigns of the booking option
     * which has the same id as the subbooking. It also does not depend on the price cache:
     * the second user (price from the cache) pays the same as the first user.
     */
    public function test_subbooking_price_ignores_option_with_same_id(): void {
        $this->create_fixture();
        $this->create_campaign(0.5, 'member');

        // This option is in the campaign. Its id is also used by the subbooking below.
        $tennisoptionid = $this->create_option('Tennis', 'tennis');
        price::add_price('option', $tennisoptionid, 'default', 100, 'EUR');
        // The subbooking belongs to an option which is not in the campaign.
        $yogaoptionid = $this->create_option('Yoga', 'yoga');
        $sbid = $this->create_subbooking($yogaoptionid, 20, $tennisoptionid);

        $member1 = $this->create_user('member');
        $member2 = $this->create_user('member');

        // The campaign works: members pay half the price of the tennis option.
        $this->assertEquals(50, price::get_price('option', $tennisoptionid, $member1)['price']);

        // The first user reads the subbooking price from the database, the second one from the cache.
        $this->assertEquals(20, price::get_price('subbooking', $sbid, $member1)['price']);
        $this->assertEquals(20, price::get_price('subbooking', $sbid, $member2)['price']);
    }
}
