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
 * Booking module databese upgrade script
 *
 * @package    mod_booking
 * @copyright  2009-2023 David Bogner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_booking\local\bookingstracker\report2_access;

/**
 * Xmldb booking upgrade
 *
 * @param string $oldversion
 *
 * @return bool
 *
 */
function xmldb_booking_upgrade($oldversion) {
    global $CFG, $DB;

    require_once($CFG->dirroot . '/mod/booking/db/upgradelib.php');

    $dbman = $DB->get_manager();

    if ($oldversion < 2011020401) {
        // Rename field text on table booking to text.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'text',
            XMLDB_TYPE_TEXT,
            'small',
            null,
            XMLDB_NOTNULL,
            null,
            null,
            'name'
        );

        // Launch rename field text.
        $dbman->rename_field($table, $field, 'intro');

        // Rename field format on table booking to format.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'format',
            XMLDB_TYPE_INTEGER,
            '4',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'intro'
        );

        // Launch rename field format.
        $dbman->rename_field($table, $field, 'introformat');

        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'bookingpolicyformat',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'bookingpolicy'
        );

        // Conditionally launch add field completionsubmit.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2011020401, 'booking');
    }
    if ($oldversion < 2011020403) {
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'descriptionformat',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'description'
        );

        // Conditionally launch add field completionsubmit.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2011020403, 'booking');
    }

    if ($oldversion < 2012091601) {
        // Define field autoenrol to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'autoenrol',
            XMLDB_TYPE_INTEGER,
            '4',
            null,
            null,
            null,
            '0',
            'timemodified'
        );

        // Conditionally launch add field autoenrol.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2012091601, 'booking');
    }

    // Add fields to store custom email message content.
    if ($oldversion < 2012091602) {
        $table = new xmldb_table('booking');

        $field = new xmldb_field(
            'bookedtext',
            XMLDB_TYPE_TEXT,
            'medium',
            null,
            null,
            null,
            null,
            'autoenrol'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field(
            'waitingtext',
            XMLDB_TYPE_TEXT,
            'medium',
            null,
            null,
            null,
            null,
            'bookedtext'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'statuschangetext',
            XMLDB_TYPE_TEXT,
            'medium',
            null,
            null,
            null,
            null,
            'waitingtext'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'deletedtext',
            XMLDB_TYPE_TEXT,
            'medium',
            null,
            null,
            null,
            null,
            'statuschangetext'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2012091602, 'booking');
    }

    if ($oldversion < 2012091603) {
        // Define field maxperuser to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'maxperuser',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            '0',
            'deletedtext'
        );

        // Conditionally launch add field maxperuser.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2012091603, 'booking');
    }

    if ($oldversion < 2014012807) {
        // Define field addtocalendar to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'addtocalendar',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'timemodified'
        );

        // Conditionally launch add field addtocalendar.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'calendarid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            '0',
            'addtocalendar'
        );

        // Conditionally launch add field calendarid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014012807, 'booking');
    }

    if ($oldversion < 2014030600) {
        $table = new xmldb_table('booking');
        $tableoptions = new xmldb_table('booking_options');

        $field = new xmldb_field(
            'duration',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'maxperuser'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'points',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'duration'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'organizatorname',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'points'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'pollurl',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'organizatorname'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'pollurl',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'calendarid'
        );
        if (!$dbman->field_exists($tableoptions, $field)) {
            $dbman->add_field($tableoptions, $field);
        }

        // Define field course to be dropped from booking.
        $field = new xmldb_field('tags');

        // Conditionally launch drop field course.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Define field addtogroup to be added to booking.
        $field = new xmldb_field(
            'addtogroup',
            XMLDB_TYPE_INTEGER,
            '4',
            null,
            null,
            null,
            '0',
            'pollurl'
        );

        // Conditionally launch add field addtogroup.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field groupname to be dropped from booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('groupname');

        // Conditionally launch drop field groupname.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014030600, 'booking');
    }

    if ($oldversion < 2014030601) {
        // Define field groupid to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'groupid',
            XMLDB_TYPE_INTEGER,
            '11',
            null,
            null,
            null,
            null,
            'pollurl'
        );

        // Conditionally launch add field groupid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014030601, 'booking');
    }

    if ($oldversion < 2014031100) {
        // Define table booking_category to be created.
        $table = new xmldb_table('booking_category');

        // Adding fields to table booking_category.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('cid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('course', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('name', XMLDB_TYPE_TEXT, null, null, null, null, null);

        // Adding keys to table booking_category.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_category.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014031100, 'booking');
    }

    if ($oldversion < 2014031200) {
        // Define field categoryid to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'categoryid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'addtogroup'
        );

        // Conditionally launch add field categoryid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014031200, 'booking');
    }

    if ($oldversion < 2014031700) {
        // Define field pollurltext to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'pollurltext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'categoryid'
        );

        // Conditionally launch add field pollurltext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014031700, 'booking');
    }

    if ($oldversion < 2014031900) {
        // Define table booking_teachers to be created.
        $table = new xmldb_table('booking_teachers');

        // Adding fields to table booking_teachers.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('bookingid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Adding keys to table booking_teachers.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('bookingid', XMLDB_KEY_FOREIGN, ['bookingid'], 'booking', ['id']);
        $table->add_key(
            'optionid',
            XMLDB_KEY_FOREIGN,
            ['optionid'],
            'booking_options',
            ['id']
        );

        // Adding indexes to table booking_teachers.
        $index = new xmldb_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Conditionally launch create table for booking_teachers.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014031900, 'booking');
    }

    if ($oldversion < 2014032000) {
        // Define field additionalfields to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'additionalfields',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'pollurltext'
        );

        // Conditionally launch add field additionalfields.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014032000, 'booking');
    }

    if ($oldversion < 2014032101) {
        // Define field daystonotify to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'daystonotify',
            XMLDB_TYPE_INTEGER,
            '3',
            null,
            null,
            null,
            '0',
            'groupid'
        );

        // Conditionally launch add field daystonotify.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'sent',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            null,
            null,
            '0',
            'daystonotify'
        );

        // Conditionally launch add field sent.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014032101, 'booking');
    }

    if ($oldversion < 2014032600) {
        $table = new xmldb_table('booking');
        $tableoptions = new xmldb_table('booking_options');

        $field = new xmldb_field(
            'poolurl',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'organizatorname'
        );
        if ($dbman->field_exists($table, $field)) {
            $dbman->rename_field($table, $field, 'pollurl');
        }

        $field = new xmldb_field(
            'poolurl',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'organizatorname'
        );
        if ($dbman->field_exists($table, $field)) {
            $dbman->rename_field($table, $field, 'pollurl');
        }

        $field = new xmldb_field(
            'poolurltext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'categoryid'
        );
        if ($dbman->field_exists($table, $field)) {
            $dbman->rename_field($table, $field, 'pollurltext');
        }

        $field = new xmldb_field(
            'poolurl',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'calendarid'
        );
        if ($dbman->field_exists($tableoptions, $field)) {
            $dbman->rename_field($tableoptions, $field, 'pollurl');
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014032600, 'booking');
    }

    if ($oldversion < 2014032800) {
        // Changing type of field categoryid on table booking to text.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'categoryid',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'addtogroup'
        );

        // Launch change of type for field categoryid.
        $dbman->change_field_type($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014032800, 'booking');
    }

    if ($oldversion < 2014033101) {
        // Changing the default of field eventtype on table booking to Booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'eventtype',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            'Booking',
            'additionalfields'
        );

        // Launch change of default for field eventtype.
        $dbman->change_field_default($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014033101, 'booking');
    }

    if ($oldversion < 2014040700) {
        // Changing type of field points on table booking to number.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'points',
            XMLDB_TYPE_NUMBER,
            '10, 2',
            null,
            null,
            null,
            null,
            'duration'
        );

        // Launch change of type for field points.
        $dbman->change_field_type($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014040700, 'booking');
    }

    if ($oldversion < 2014091600) {
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'eventtype',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'additionalfields'
        );

        // Conditionally launch add field eventtype.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field notificationtext to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'notificationtext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'eventtype'
        );

        // Conditionally launch add field notificationtext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Define field completed to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field(
            'completed',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            null,
            null,
            '0',
            'timemodified'
        );

        // Conditionally launch add field completed.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field userleave to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'userleave',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'notificationtext'
        );

        // Conditionally launch add field userleave.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field enablecompletion to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'enablecompletion',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            null,
            null,
            '0',
            'userleave'
        );

        // Conditionally launch add field enablecompletion.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014091600, 'booking');
    }

    if ($oldversion < 2014092901) {
        // Define field pollurlteachers to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'pollurlteachers',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'enablecompletion'
        );

        // Conditionally launch add field pollurlteachers.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'pollurlteacherstext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'pollurlteachers'
        );
        // Conditionally launch add field pollurlteacherstext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'pollurlteachers',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'address'
        );
        // Conditionally launch add field pollurlteachers.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field location to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('location', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'sent');

        // Conditionally launch add field location.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'institution',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'location'
        );

        // Conditionally launch add field institution.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'address',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            null,
            'institution'
        );

        // Conditionally launch add field address.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014092901, 'booking');
    }

    if ($oldversion < 2014111800) {
        // Define field timecreated to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field(
            'timecreated',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'completed'
        );

        // Conditionally launch add field timecreated.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014111800, 'booking');
    }

    if ($oldversion < 2014111900) {
        // Define table booking_tags to be created.
        $table = new xmldb_table('booking_tags');

        // Adding fields to table booking_tags.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('tag', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('text', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);

        // Adding keys to table booking_tags.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_tags.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014111900, 'booking');
    }

    if ($oldversion < 2014112600) {
        // Define field addtocalendar to be added to booking_options.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'sendmailtobooker',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'maxperuser'
        );

        // Conditionally launch add field sendmailtobooker.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014112600, 'booking');
    }

    if ($oldversion < 2014120800) {
        // Define field waitinglist to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field(
            'waitinglist',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'timecreated'
        );

        // Conditionally launch add field waitinglist.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014120800, 'booking');
    }

    if ($oldversion < 2014121000) {
        // Define field cancancelbook to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'cancancelbook',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'pollurlteacherstext'
        );

        // Conditionally launch add field cancancelbook.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014121000, 'booking');
    }

    if ($oldversion < 2014122900) {
        // Define field conectedbooking to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'conectedbooking',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            '0',
            'cancancelbook'
        );

        // Conditionally launch add field conectedbooking.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014122900, 'booking');
    }

    if ($oldversion < 2014123000) {
        // Define field conectedoption to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'conectedoption',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            '0',
            'pollurlteachers'
        );

        // Conditionally launch add field conectedoption.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014123000, 'booking');
    }

    if ($oldversion < 2014123001) {
        // Define field howmanyusers to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'howmanyusers',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            '0',
            'conectedoption'
        );

        // Conditionally launch add field howmanyusers.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2014123001, 'booking');
    }

    if ($oldversion < 2015012000) {
        // Define field completed to be added to booking_teachers.
        $table = new xmldb_table('booking_teachers');
        $field = new xmldb_field(
            'completed',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            null,
            null,
            '0',
            'optionid'
        );

        // Conditionally launch add field completed.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015012000, 'booking');
    }

    if ($oldversion < 2015012100) {
        // Define field showinapi to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'showinapi',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '1',
            'conectedbooking'
        );

        // Conditionally launch add field showinapi.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015012100, 'booking');
    }

    if ($oldversion < 2015031000) {
        // Define field pollsend to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'pollsend',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'howmanyusers'
        );

        // Conditionally launch add field pollsend.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015031000, 'booking');
    }

    if ($oldversion < 2015031700) {
        // Define field id to be added to booking_tags.
        $table = new xmldb_table('booking_tags');
        $field = new xmldb_field(
            'id',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            XMLDB_SEQUENCE,
            null,
            null
        );

        // Conditionally launch add field id.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015031700, 'booking');
    }

    if ($oldversion < 2015032400) {
        // Define field removeafterminutes to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'removeafterminutes',
            XMLDB_TYPE_INTEGER,
            '5',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'pollsend'
        );

        // Conditionally launch add field removeafterminutes.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015032400, 'booking');
    }

    if ($oldversion < 2015051800) {
        // Define field btncacname to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'btncacname',
            XMLDB_TYPE_CHAR,
            '128',
            null,
            XMLDB_NOTNULL,
            null,
            null,
            'removeafterminutes'
        );

        // Conditionally launch add field btncacname.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015051800, 'booking');
    }

    if ($oldversion < 2015051900) {
        // Define field lblteachname to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'lblteachname',
            XMLDB_TYPE_CHAR,
            '128',
            null,
            XMLDB_NOTNULL,
            null,
            null,
            'btncacname'
        );

        // Conditionally launch add field lblteachname.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'lblsputtname',
            XMLDB_TYPE_CHAR,
            '128',
            null,
            XMLDB_NOTNULL,
            null,
            null,
            'lblteachname'
        );

        // Conditionally launch add field lblsputtname.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015051900, 'booking');
    }

    if ($oldversion < 2015051901) {
        // Define field notificationtext to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'notificationtext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'lblsputtname'
        );

        // Conditionally launch add field notificationtext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015051901, 'booking');
    }

    if ($oldversion < 2015051902) {
        // Define field notificationtextformat to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'notificationtextformat',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'notificationtext'
        );

        // Conditionally launch add field notificationtextformat.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015051902, 'booking');
    }

    if ($oldversion < 2015052000) {
        // Define field btnbooknowname to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'btnbooknowname',
            XMLDB_TYPE_CHAR,
            '128',
            null,
            XMLDB_NOTNULL,
            null,
            null,
            'notificationtextformat'
        );

        // Conditionally launch add field btnbooknowname.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'btncancelname',
            XMLDB_TYPE_CHAR,
            '128',
            null,
            XMLDB_NOTNULL,
            null,
            null,
            'btnbooknowname'
        );

        // Conditionally launch add field btncancelname.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015052000, 'booking');
    }

    if ($oldversion < 2015062200) {
        // Define table booking_institutions to be created.
        $table = new xmldb_table('booking_institutions');

        // Adding fields to table booking_institutions.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('course', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('name', XMLDB_TYPE_TEXT, null, null, null, null, null);

        // Adding keys to table booking_institutions.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_institutions.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015062200, 'booking');
    }

    if ($oldversion < 2015092400) {
        // Define field disablebookingusers to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'disablebookingusers',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'btncancelname'
        );

        // Conditionally launch add field disablebookingusers.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015092400, 'booking');
    }

    if ($oldversion < 2015110500) {
        // Define field lblbooking to be added to booking.
        $table = new xmldb_table('booking');

        $field = new xmldb_field(
            'lblbooking',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'showinapi'
        );

        // Conditionally launch add field lblbooking.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'lbllocation',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'lblbooking'
        );

        // Conditionally launch add field lbllocation.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'lblinstitution',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'lbllocation'
        );

        // Conditionally launch add field lblinstitution.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'lblname',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'lblinstitution'
        );

        // Conditionally launch add field lblname.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'lblsurname',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'lblname'
        );

        // Conditionally launch add field lblsurname.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015110500, 'booking');
    }

    if ($oldversion < 2015110600) {
        // Define field btncancelname to be dropped from booking_options.
        $table = new xmldb_table('booking_options');

        $field = new xmldb_field('btncacname');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        $field = new xmldb_field('lblteachname');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        $field = new xmldb_field('lblsputtname');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        $field = new xmldb_field('btnbooknowname');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        $field = new xmldb_field('btncancelname');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        $table = new xmldb_table('booking');

        $field = new xmldb_field(
            'btncacname',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'lblsurname'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'lblteachname',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'btncacname'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'lblsputtname',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'lblteachname'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'btnbooknowname',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'lblsputtname'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'btncancelname',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'btnbooknowname'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015110600, 'booking');
    }

    if ($oldversion < 2015122100) {
        // Define field conectedoption to be dropped from booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('conectedoption');

        // Conditionally launch drop field conectedoption.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015122100, 'booking');
    }

    if ($oldversion < 2015122101) {
        // Define field frombookingid to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field(
            'frombookingid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'waitinglist'
        );

        // Conditionally launch add field frombookingid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2015122101, 'booking');
    }

    if ($oldversion < 2016011200) {
        // Define field booktootherbooking to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'booktootherbooking',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'btncancelname'
        );

        // Conditionally launch add field booktootherbooking.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016011200, 'booking');
    }

    if ($oldversion < 2016011800) {
        // Define table booking_other to be created.
        $table = new xmldb_table('booking_other');

        // Adding fields to table booking_other.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field(
            'otheroptionid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            null
        );
        $table->add_field('limit', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_other.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_other.
        $index = new xmldb_index('optionid-otheroptionid', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'otheroptionid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Conditionally launch create table for booking_other.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016011800, 'booking');
    }

    if ($oldversion < 2016011901) {
        // Define table booking_other to be dropped.
        $table = new xmldb_table('booking_other');

        // Conditionally launch drop table for booking_other.
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }

        // Define table booking_other to be created.
        $table = new xmldb_table('booking_other');

        // Adding fields to table booking_other.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field(
            'otheroptionid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            null
        );
        $table->add_field('userslimit', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_other.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_other.
        $index = new xmldb_index('optionid-otheroptionid', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'otheroptionid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Conditionally launch create table for booking_other.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016011901, 'booking');
    }

    if ($oldversion < 2016021100) {
        // Define field lblacceptingfrom to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'lblacceptingfrom',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'booktootherbooking'
        );

        // Conditionally launch add field lblacceptingfrom.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'lblnumofusers',
            XMLDB_TYPE_CHAR,
            '64',
            null,
            null,
            null,
            null,
            'lblacceptingfrom'
        );

        // Conditionally launch add field lblnumofusers.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016021100, 'booking');
    }

    if ($oldversion < 2016041500) {
        // Define field numgenerator to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'numgenerator',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'lblnumofusers'
        );

        // Conditionally launch add field numgenerator.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016041500, 'booking');
    }

    if ($oldversion < 2016041501) {
        // Define field numrec to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field(
            'numrec',
            XMLDB_TYPE_INTEGER,
            '11',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'frombookingid'
        );

        // Conditionally launch add field numrec.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016041501, 'booking');
    }

    if ($oldversion < 2016041502) {
        // Define field paginationnum to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'paginationnum',
            XMLDB_TYPE_INTEGER,
            '5',
            null,
            XMLDB_NOTNULL,
            null,
            '25',
            'numgenerator'
        );

        // Conditionally launch add field paginationnum.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016041502, 'booking');
    }

    if ($oldversion < 2016051201) {
        // Define index courseid (not unique) to be added to booking_tags.
        $table = new xmldb_table('booking_tags');
        $index = new xmldb_index('courseid', XMLDB_INDEX_NOTUNIQUE, ['courseid']);

        // Conditionally launch add index courseid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016051201, 'booking');
    }

    if ($oldversion < 2016051703) {
        // Course ids from all courses with booking instance.
        $courseids = $DB->get_fieldset_sql('SELECT DISTINCT course FROM {booking}', []);

        foreach ($courseids as $courseid) {
            // Delete all records made by now deleted users from booking_answers.
            $deletedusers = $DB->get_fieldset_select('user', 'id', " deleted = 1");
            [$insql, $params] = $DB->get_in_or_equal($deletedusers);
            $DB->delete_records_select(
                'booking_answers',
                " userid $insql AND bookingid IN ( SELECT id FROM {booking} WHERE course = $courseid)",
                $params
            );

            $guestenrol = false;
            $enrolmethods = enrol_get_instances($courseid, true);
            foreach ($enrolmethods as $method) {
                if ('guest' == $method->enrol) {
                    $guestenrol = true;
                    break;
                }
            }
            if (!$guestenrol) {
                continue;
            }

            // Delete unenrolled and deleted users from booking_answers. This is done via events in the future.
            $coursecontext = context_course::instance($courseid);
            [$enrolsql, $enrolparams] = get_enrolled_sql($coursecontext);
            $params = array_merge(['course' => $courseid], $enrolparams);
            $DB->delete_records_select(
                'booking_answers',
                ' userid NOT IN (' . $enrolsql .
                    ') AND bookingid IN ( SELECT id FROM {booking} WHERE course = :course)',
                $params
            );
            $DB->delete_records_select(
                'booking_teachers',
                ' userid NOT IN (' . $enrolsql .
                    ') AND bookingid IN ( SELECT id FROM {booking} WHERE course = :course)',
                $params
            );
        }

        upgrade_mod_savepoint(true, 2016051703, 'booking');
    }

    if ($oldversion < 2016053000) {
        // Define field banusernames to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'banusernames',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'paginationnum'
        );

        // Conditionally launch add field banusernames.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016053000, 'booking');
    }

    if ($oldversion < 2016053100) {
        // Define field showhelpfullnavigationlinks to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'showhelpfullnavigationlinks',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '1',
            'banusernames'
        );

        // Conditionally launch add field showhelpfullnavigationlinks.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016053100, 'booking');
    }

    if ($oldversion < 2016061500) {
        // Define field daystonotify to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'daystonotify',
            XMLDB_TYPE_INTEGER,
            '3',
            null,
            null,
            null,
            '0',
            'showhelpfullnavigationlinks'
        );

        // Conditionally launch add field daystonotify.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field daystonotify to be dropped from booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('daystonotify');

        // Conditionally launch drop field daystonotify.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Define field notifyemail to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'notifyemail',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'daystonotify'
        );

        // Conditionally launch add field notifyemail.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016061500, 'booking');
    }

    if ($oldversion < 2016061501) {
        // Define table booking_optiondates to be created.
        $table = new xmldb_table('booking_optiondates');

        // Adding fields to table booking_optiondates.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('bookingid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('coursestarttime', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('courseendtime', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Adding keys to table booking_optiondates.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_optiondates.
        $index = new xmldb_index('optionid', XMLDB_INDEX_NOTUNIQUE, ['optionid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Conditionally launch create table for booking_optiondates.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016061501, 'booking');
    }

    if ($oldversion < 2016062400) {
        // Define fields to be added to booking.
        $table = new xmldb_table('booking');

        $field = new xmldb_field(
            'assessed',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'notifyemail'
        );

        // Conditionally launch add field.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'assesstimestart',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'assessed'
        );

        // Conditionally launch add field.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'assesstimefinish',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'assesstimestart'
        );

        // Conditionally launch add field.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'scale',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'assesstimefinish'
        );

        // Conditionally launch add field.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016062400, 'booking');
    }

    if ($oldversion < 2016122300) {
        // Define field whichview to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'whichview',
            XMLDB_TYPE_CHAR,
            '32',
            null,
            XMLDB_NOTNULL,
            null,
            'showactive',
            'scale'
        );

        // Conditionally launch add field whichview.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2016122300, 'booking');
    }
    if ($oldversion < 2017021000) {
        $sql = "SELECT tc.id, tc.stringid
        FROM {tool_customlang} tc
        LEFT JOIN {tool_customlang_components} tcc ON tcc.id = tc.componentid
        WHERE tcc.name = 'mod_booking'";
        $langstrings = $DB->get_records_sql($sql);
        foreach ($langstrings as $langstring) {
            $langstring->stringid = strtolower($langstring->stringid);
            $DB->update_record('tool_customlang', $langstring, true);
        }
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017021000, 'booking');
    }
    if ($oldversion < 2017040600) {
        // Define table to be created.
        $table = new xmldb_table('booking_customfields');

        // Adding fields to table.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('bookingid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('cfgname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('value', XMLDB_TYPE_TEXT, 'medium', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table booking_other.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('bookingid', XMLDB_KEY_FOREIGN, ['bookingid'], 'booking', ['id']);
        $table->add_key(
            'optionid',
            XMLDB_KEY_FOREIGN,
            ['optionid'],
            'booking_options',
            ['id']
        );

        // Conditionally launch create table for booking_customfields.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017040600, 'booking');
    }

    if ($oldversion < 2017081401) {
        // Define field daystonotify2 to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'daystonotify2',
            XMLDB_TYPE_INTEGER,
            '3',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'whichview'
        );

        // Conditionally launch add field daystonotify2.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field sent2 to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'sent2',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'disablebookingusers'
        );

        // Conditionally launch add field sent2.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field status to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'numrec');

        // Conditionally launch add field status.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field enablepresence to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'enablepresence',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'daystonotify2'
        );

        // Conditionally launch add field enablepresence.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field completionmodule to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'completionmodule',
            XMLDB_TYPE_INTEGER,
            '20',
            null,
            null,
            null,
            '-1',
            'enablepresence'
        );

        // Conditionally launch add field completionmodule.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017081401, 'booking');
    }

    if ($oldversion < 2017082303) {
        // Changing type of field responsesfields on table booking to char.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'responsesfields',
            XMLDB_TYPE_CHAR,
            '1333',
            null,
            null,
            null,
            'completed,status,rating,numrec,fullname,timecreated,institution,waitinglist',
            'completionmodule'
        );

        // Launch change of type for field responsesfields.
        $dbman->add_field($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017082303, 'booking');
    }

    if ($oldversion < 2017082305) {
        // Changing type of field responsesfields on table booking to char.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'reportfields',
            XMLDB_TYPE_CHAR,
            '1333',
            null,
            null,
            null,
            'booking,location,coursestarttime,courseendtime,firstname,lastname',
            'responsesfields'
        );

        // Launch change of type for field responsesfields.
        $dbman->add_field($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017082305, 'booking');
    }

    if ($oldversion < 2017082500) {
        // Define field optionsfields to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'optionsfields',
            XMLDB_TYPE_CHAR,
            '1333',
            null,
            null,
            null,
            'text,coursestarttime,maxanswers',
            'reportfields'
        );

        // Conditionally launch add field optionsfields.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017082500, 'booking');
    }

    if ($oldversion < 2017082800) {
        // Define field beforebookedtext to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'beforebookedtext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'optionsfields'
        );

        // Conditionally launch add field beforebookedtext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field beforecompletedtext to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'beforecompletedtext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'beforebookedtext'
        );

        // Conditionally launch add field beforecompletedtext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field aftercompletedtext to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'aftercompletedtext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'beforecompletedtext'
        );

        // Conditionally launch add field aftercompletedtext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field beforebookedtext to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'beforebookedtext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'sent2'
        );

        // Conditionally launch add field beforebookedtext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field beforecompletedtext to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'beforecompletedtext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'beforebookedtext'
        );

        // Conditionally launch add field beforecompletedtext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field aftercompletedtext to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'aftercompletedtext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'beforecompletedtext'
        );

        // Conditionally launch add field aftercompletedtext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017082800, 'booking');
    }

    if ($oldversion < 2017090500) {
        // Define field signinsheetfields to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'signinsheetfields',
            XMLDB_TYPE_CHAR,
            '1333',
            null,
            null,
            null,
            'fullname,signature',
            'aftercompletedtext'
        );

        // Conditionally launch add field signinsheetfields.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017090500, 'booking');
    }

    if ($oldversion < 2017090600) {
        // Define field shorturl to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'shorturl',
            XMLDB_TYPE_CHAR,
            '1333',
            null,
            null,
            null,
            null,
            'aftercompletedtext'
        );

        // Conditionally launch add field shorturl.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017090600, 'booking');
    }
    if ($oldversion < 2017091200) {
        // Define field comments to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'comments',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            null,
            null,
            '0',
            'signinsheetfields'
        );

        // Conditionally launch add field comments.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017091200, 'booking');
    }
    if ($oldversion < 2017091400) {
        // Define table booking_ratings to be created.
        $table = new xmldb_table('booking_ratings');

        // Adding fields to table booking_ratings.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('rate', XMLDB_TYPE_INTEGER, '5', null, XMLDB_NOTNULL, null, '1');

        // Adding keys to table booking_ratings.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('uniq', XMLDB_KEY_UNIQUE, ['userid', 'optionid']);

        // Conditionally launch create table for booking_ratings.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017091400, 'booking');
    }

    if ($oldversion < 2017091401) {
        // Define index optionid (not unique) to be added to booking_ratings.
        $table = new xmldb_table('booking_ratings');
        $index = new xmldb_index('optionid', XMLDB_INDEX_NOTUNIQUE, ['optionid']);

        // Conditionally launch add index optionid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017091401, 'booking');
    }

    if ($oldversion < 2017091402) {
        // Define field ratings to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'ratings',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'comments'
        );

        // Conditionally launch add field ratings.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017091402, 'booking');
    }

    if ($oldversion < 2017112101) {
        // The deduplication can take a while on big tables, make sure the upgrade does not time out.
        upgrade_set_timeout();
        booking_delete_duplicate_customfields_2017112101();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2017112101, 'booking');
    }

    if ($oldversion < 2018011100) {
        // Define field removeuseronunenrol to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('removeuseronunenrol', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'ratings');

        // Conditionally launch add field removeuseronunenrol.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2018011100, 'booking');
    }

    if ($oldversion < 2018040600) {
        // Changing type of field institution on table booking_options to text.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('institution', XMLDB_TYPE_TEXT, null, null, null, null, null, 'location');

        // Launch change of type for field institution.
        $dbman->change_field_type($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2018040600, 'booking');
    }

    if ($oldversion < 2018052101) {
        // Add field notes to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('notes', XMLDB_TYPE_TEXT, null, null, null, null, null, 'status');

        // Conditionally launch add field notes.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2018052101, 'booking');
    }

    if ($oldversion < 2018062100) {
        // Define field additionalfields to be removed from booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'additionalfields',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'pollurltext'
        );
        // Conditionally launch drop field.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2018062100, 'booking');
    }

    if ($oldversion < 2018071601) {
        // Define table booking_institutions to be created.
        $table = new xmldb_table('booking_institutions');

        // The field to change. Name ist changed from text to char.
        $field = new xmldb_field('name', XMLDB_TYPE_CHAR, '255', null, null, null, null);

        // Change the field type.
        $dbman->change_field_type($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2018071601, 'booking');
    }

    if ($oldversion < 2018080701) {
        $ids = $DB->get_fieldset_sql('SELECT bo.id FROM {booking_options} bo WHERE bo.id > 0');
        if (!empty($ids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
            if (count($ids) > 1) {
                $sql = "DELETE FROM {booking_teachers}
                    WHERE optionid NOT $insql";
                $DB->execute($sql, $inparams);
            } else if (count($ids) == 1) {
                $sql = "DELETE FROM {booking_teachers}
                    WHERE optionid !$insql";
                $DB->execute($sql, $inparams);
            }
        } else {
            $sql = "DELETE FROM {booking_teachers}";
            $DB->execute($sql);
        }
        upgrade_mod_savepoint(true, 2018080701, 'booking');
    }

    if ($oldversion < 2018090600) {
        // Define field duration to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('duration', XMLDB_TYPE_INTEGER, '11', null, XMLDB_NOTNULL, null, '0', 'shorturl');

        // Conditionally launch add field duration.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2018090600, 'booking');
    }

    if ($oldversion < 2019071400) {
        // Define field calendarid to be added to booking_teachers.
        $table = new xmldb_table('booking_teachers');
        $field = new xmldb_field('calendarid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'completed');

        // Conditionally launch add field calendarid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field teacherroleid to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('teacherroleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '3', 'removeuseronunenrol');

        // Conditionally launch add field teacherroleid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2019071400, 'booking');
    }

    if ($oldversion < 2019071700) {
        // Define field enrolmentstatus to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('enrolmentstatus', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '2', 'courseendtime');

        // Conditionally launch add field teacherroleid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field allowupdatedays to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('allowupdatedays', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'teacherroleid');

        // Conditionally launch add field allowupdatedays.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2019071700, 'booking');
    }

    if ($oldversion < 2019071701) {
        // Change title of booking option to char.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('text', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'bookingid');
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_type($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2019071701, 'booking');
    }

    if ($oldversion < 2019072900) {
        // Changing precision of field enablecompletion on table booking to (3).
        $table = new xmldb_table('booking');
        $field = new xmldb_field('enablecompletion', XMLDB_TYPE_INTEGER, '3', null, null, null, '1', 'userleave');

        // Launch change of precision for field enablecompletion.
        $dbman->change_field_precision($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2019072900, 'booking');
    }

    if ($oldversion < 2019080101) {
        // Define field parentid to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('parentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'duration');

        // Conditionally launch add field parentid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('parentid', XMLDB_INDEX_NOTUNIQUE, ['parentid']);

        // Conditionally launch add index parentid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2019080101, 'booking');
    }

    if ($oldversion < 2019080300) {
        // Drop unused fields.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('maxoverbooking', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'maxanswers');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }
        $field = new xmldb_field('maxanswers', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'limitanswers');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }
        $field = new xmldb_field('limitanswers', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'timeclose');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2019080300, 'booking');
    }

    if ($oldversion < 2019080303) {
        // Add field for default template used for booking options of the booking instance.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('templateid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'allowupdatedays');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('templateid', XMLDB_INDEX_NOTUNIQUE, ['templateid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2019080303, 'booking');
    }

    if ($oldversion < 2019092601) {
        // Add field for default template used for booking options of the booking instance.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('defaultoptionsort', XMLDB_TYPE_CHAR, '255', null, null, null, 'text', 'templateid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'showviews',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            'mybooking,myoptions,showall,showactive,myinstitution',
            'defaultoptionsort'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('responsesfields', XMLDB_TYPE_TEXT, 'small', null, null, null, null, 'completionmodule');
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_type($table, $field);
        }
        $field = new xmldb_field('reportfields', XMLDB_TYPE_TEXT, 'small', null, null, null, null, 'responsesfields');
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_type($table, $field);
        }
        $field = new xmldb_field('optionsfields', XMLDB_TYPE_TEXT, 'small', null, null, null, null, 'reportfields');
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_type($table, $field);
        }
        $field = new xmldb_field(
            'signinsheetfields',
            XMLDB_TYPE_TEXT,
            'small',
            null,
            null,
            null,
            null,
            'aftercompletedtext'
        );
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_type($table, $field);
        }
        // Add field for views to show in view.php.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'showviews',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            null,
            null,
            'mybooking,myoptions,showall,showactive,myinstitution',
            'defaultoptionsort'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2019092601, 'booking');
    }

    if ($oldversion < 2020071300) {
        // Define field customtemplateid to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('customtemplateid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'showviews');

        // Conditionally launch add field customtemplateid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field autcractive to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('autcractive', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'customtemplateid');

        // Conditionally launch add field autcractive.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

         $field = new xmldb_field('autcrprofile', XMLDB_TYPE_CHAR, '264', null, null, null, null, 'autcractive');

        // Conditionally launch add field autcrprofile.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('autcrvalue', XMLDB_TYPE_CHAR, '264', null, null, null, null, 'autcrprofile');

        // Conditionally launch add field autcrvalue.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('autcrtemplate', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'autcrvalue');

        // Conditionally launch add field autcrtemplate.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2020071300, 'booking');
    }

    if ($oldversion < 2020082601) {
        // Define field to be renamed.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('customteplateid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'showviews');

        // Conditionally launch renaming the field.
        if ($dbman->field_exists($table, $field)) {
            $dbman->rename_field($table, $field, 'customtemplateid');
        }

        // Define table booking_instancetemplate to be created.
        $table = new xmldb_table('booking_instancetemplate');

        // Adding fields to table booking_instancetemplate.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '128', null, XMLDB_NOTNULL, null, null);
        $table->add_field('template', XMLDB_TYPE_BINARY, null, null, XMLDB_NOTNULL, null, null);

        // Adding keys to table booking_instancetemplate.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_instancetemplate.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table booking_customreport to be created.
        $table = new xmldb_table('booking_customreport');

        // Adding fields to table booking_customreport.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('course', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '128', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table booking_customreport.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_customreport.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $index = new xmldb_index('course', XMLDB_INDEX_NOTUNIQUE, ['course']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2020082601, 'booking');
    }

    if ($oldversion < 2021051901) {
        // Define field optiondateid and its foreign key to be added to booking_customfields.
        $table = new xmldb_table('booking_customfields');
        $field = new xmldb_field('optiondateid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'optionid');
        $key = new xmldb_key('optiondateid', XMLDB_KEY_FOREIGN, ['optiondateid'], 'booking_optiondates', ['id']);

        // Conditionally launch add field optiondateid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);

            // Launch add key optiondateid.
            $dbman->add_key($table, $key);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021051901, 'booking');
    }

    if ($oldversion < 2021052700) {
        // Define field eventid to be added to booking_optiondates.
        $table = new xmldb_table('booking_optiondates');
        $field = new xmldb_field('eventid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'optionid');
        $key = new xmldb_key('fk_eventid', XMLDB_KEY_FOREIGN, ['eventid'], 'event', ['id']);

        // Conditionally launch add field eventid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);

            // Launch add key fk_eventid.
            $dbman->add_key($table, $key);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021052700, 'booking');
    }

    if ($oldversion < 2021061400) {
        // Define field bookingchangedtext to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('bookingchangedtext', XMLDB_TYPE_TEXT, null, null, null, null, null, 'deletedtext');

        // Conditionally launch add field bookingchangedtext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021061400, 'booking');
    }

    if ($oldversion < 2021061601) {
        // Define field showdescriptionmode to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('showdescriptionmode', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'templateid');

        // Conditionally launch add field showdescriptionmode.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021061601, 'booking');
    }

    if ($oldversion < 2021061603) {
        // Define field showlistoncoursepage to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('showlistoncoursepage', XMLDB_TYPE_INTEGER, '1', null, null, null, '1', 'showdescriptionmode');

        // Conditionally launch add field showlistoncoursepage.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021061603, 'booking');
    }

    if ($oldversion < 2021062100) {
        // Define table booking_category to be created.
        $table = new xmldb_table('booking_icalsequence');

        // Adding fields to table booking_category.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sequencevalue', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_category.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_category.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021062100, 'booking');
    }
    if ($oldversion < 2021062200) {
        // Define table booking_optiondates to be created.
        $table = new xmldb_table('booking_optiondates');

        // Adding fields to table booking_optiondates.
        $daystonotify = new xmldb_field('daystonotify', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'courseendtime');
        $sent = new xmldb_field('sent', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'daystonotify');

        // Conditionally launch add field daystonotify.
        if (!$dbman->field_exists($table, $daystonotify)) {
            $dbman->add_field($table, $daystonotify);
        }
        // Conditionally launch add field sent.
        if (!$dbman->field_exists($table, $sent)) {
            $dbman->add_field($table, $sent);
        }
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021062200, 'booking');
    }

    if ($oldversion < 2021062500) {
        // Define table booking_optiondates to be created.
        $table = new xmldb_table('booking_userevents');

        // Adding fields to table booking_category.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('optiondateid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('eventid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Adding keys to table booking_category.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_category.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021062500, 'booking');
    }

    if ($oldversion < 2021062801) {
        // Define field coursepageshortinfo to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('coursepageshortinfo', XMLDB_TYPE_TEXT, null, null, null, null, null, 'showlistoncoursepage');

        // Conditionally launch add field coursepageshortinfo.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021062801, 'booking');
    }

    if ($oldversion < 2021070100) {
        // Define field activitycompletiontext to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'activitycompletiontext',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'pollurlteacherstext'
        );

        // Conditionally launch add field activitycompletiontext.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021070100, 'booking');
    }

    if ($oldversion < 2021080400) {
        // Define field mailtemplatessource to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'mailtemplatessource',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            null,
            null,
            '0',
            'bookingmanager'
        );

        // Conditionally launch add field mailtemplatessource.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021080400, 'booking');
    }

    if ($oldversion < 2021080900) {
        // Define fields daystonotifyteachers, notifyemailteachers to be added to booking.
        $table = new xmldb_table('booking');

        // Conditionally launch add field daystonotifyteachers.
        $field1 = new xmldb_field(
            'daystonotifyteachers',
            XMLDB_TYPE_INTEGER,
            '3',
            null,
            null,
            null,
            '0',
            'notifyemail'
        );
        if (!$dbman->field_exists($table, $field1)) {
            $dbman->add_field($table, $field1);
        }

        // Conditionally launch add field notifyemailteachers.
        $field2 = new xmldb_field(
            'notifyemailteachers',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'daystonotifyteachers'
        );
        if (!$dbman->field_exists($table, $field2)) {
            $dbman->add_field($table, $field2);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021080900, 'booking');
    }

    if ($oldversion < 2021080901) {
        // Define field sentteachers to be added to booking_options.
        $table = new xmldb_table('booking_options');

        $field = new xmldb_field(
            'sentteachers',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'sent2'
        );

        // Conditionally launch add field sentteachers.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021080901, 'booking');
    }

    if ($oldversion < 2021121703) {
        $table = new xmldb_table('booking_prices');

        // Adding fields to table.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', new xmldb_field('id'));
        $table->add_field(
            'pricecategoryidentifier',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            XMLDB_NOTNULL,
            null,
            null,
            new xmldb_field('optionid')
        );
        $table->add_field('price', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, '0', new xmldb_field('pricecategoryidentifier'));
        $table->add_field('currency', XMLDB_TYPE_CHAR, '10', null, null, null, '', new xmldb_field('price'));

        // Adding keys to table.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2021121703, 'booking');
    }

    if ($oldversion < 2022012607) {
        // Add new table.
        $table = new xmldb_table('booking_pricecategories');

        // Adding fields to table.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null, null);
        $table->add_field('ordernum', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', new xmldb_field('id'));
        $table->add_field('identifier', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, new xmldb_field('ordernum'));
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, new xmldb_field('identifier'));
        $table->add_field('defaultvalue', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, '0', new xmldb_field('name'));
        $table->add_field('disabled', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', new xmldb_field('defaultvalue'));

        // Adding keys to table.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022012607, 'booking');
    }

    if ($oldversion < 2022030100) {
        // Add new table.
        $table = new xmldb_table('booking_semesters');

        // Adding fields to table.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null, null);
        $table->add_field('identifier', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, new xmldb_field('id'));
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, new xmldb_field('identifier'));
        $table->add_field('startdate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', new xmldb_field('name'));
        $table->add_field('enddate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', new xmldb_field('startdate'));

        // Adding keys to table.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022030100, 'booking');
    }

    if ($oldversion < 2022030901) {
        // Define fields to be added to booking_options.
        $table = new xmldb_table('booking_options');

        // Fix #190 - https://github.com/Wunderbyte-GmbH/moodle-mod_booking/issues/190.
        $parentid = new xmldb_field('parentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'duration');
        if (!$dbman->field_exists($table, $parentid)) {
            $dbman->add_field($table, $parentid);
        }
        $index = new xmldb_index('parentid', XMLDB_INDEX_NOTUNIQUE, ['parentid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // End of fix #190.

        $semesterid = new xmldb_field('semesterid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'parentid');
        $dayofweektime = new xmldb_field('dayofweektime', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'semesterid');

        // Conditionally launch add field semesterid.
        if (!$dbman->field_exists($table, $semesterid)) {
            $dbman->add_field($table, $semesterid);
        }

        // Conditionally launch add field dayofweektime.
        if (!$dbman->field_exists($table, $dayofweektime)) {
            $dbman->add_field($table, $dayofweektime);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022030901, 'booking');
    }

    if ($oldversion < 2022032500) {
        // Define field bookingimagescustomfield to be added to table booking.
        $table = new xmldb_table('booking');

        $field = new xmldb_field(
            'bookingimagescustomfield',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            '0',
            'coursepageshortinfo'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022032500, 'booking');
    }

    if ($oldversion < 2022042900) {
        // Define field invisible to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('invisible', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'dayofweektime');

        // Conditionally launch add field invisible.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022042900, 'booking');
    }

    if ($oldversion < 2022050502) {
        // Define table booking_optiondates_teachers to be created.
        $table = new xmldb_table('booking_optiondates_teachers');

        // Adding fields to table booking_optiondates_teachers.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optiondateid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_optiondates_teachers.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fk_optiondateid', XMLDB_KEY_FOREIGN, ['optiondateid'], 'booking_optiondates', ['id']);
        $table->add_key('fk_userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);

        // Conditionally launch create table for booking_optiondates_teachers.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022050502, 'booking');
    }

    if ($oldversion < 2022051200) {
        // Add new table.
        $table = new xmldb_table('booking_holidays');

        // Adding fields to table.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null, null);
        $table->add_field('semesteridentifier', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, new xmldb_field('id'));
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, null, null, null, new xmldb_field('semesteridentifier'));
        $table->add_field('startdate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', new xmldb_field('name'));
        $table->add_field('enddate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', new xmldb_field('startdate'));

        // Adding keys to table.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fk_eventid', XMLDB_KEY_FOREIGN, ['semesteridentifier'], 'booking_semesters', ['identifier']);

        // Conditionally launch create table.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022051200, 'booking');
    }

    if ($oldversion < 2022060900) {
        // Define table booking_optionformconfig to be created.
        $table = new xmldb_table('booking_optionformconfig');

        // Adding fields to table booking_optionformconfig.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('elementname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');

        // Adding keys to table booking_optionformconfig.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_optionformconfig.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022060900, 'booking');
    }

    if ($oldversion < 2022062700) {
        // Define field annotation to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field(
            'annotation',
            XMLDB_TYPE_TEXT,
            null,
            null,
            null,
            null,
            null,
            'invisible'
        );

        // Conditionally launch add field.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022062700, 'booking');
    }

    if ($oldversion < 2022062800) {
        // Define field identifier to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $identifier = new xmldb_field('identifier', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'annotation');
        if (!$dbman->field_exists($table, $identifier)) {
            $dbman->add_field($table, $identifier);
        }

        $titleprefix = new xmldb_field('titleprefix', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'identifier');
        if (!$dbman->field_exists($table, $titleprefix)) {
            $dbman->add_field($table, $titleprefix);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022062800, 'booking');
    }

    if ($oldversion < 2022070100) {
        $table = new xmldb_table('booking_options');

        $priceformulaadd = new xmldb_field('priceformulaadd', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, '0', 'titleprefix');
        if (!$dbman->field_exists($table, $priceformulaadd)) {
            $dbman->add_field($table, $priceformulaadd);
        }

        $priceformulamultiply = new xmldb_field(
            'priceformulamultiply',
            XMLDB_TYPE_NUMBER,
            '10, 2',
            null,
            null,
            null,
            '1',
            'priceformulaadd'
        );
        if (!$dbman->field_exists($table, $priceformulamultiply)) {
            $dbman->add_field($table, $priceformulamultiply);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022070100, 'booking');
    }

    if ($oldversion < 2022070400) {
        // Define field semesterid to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('semesterid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'autcrtemplate');

        // Conditionally launch add field semesterid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022070400, 'booking');
    }

    if ($oldversion < 2022071100) {
        // Define field invisible to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('dayofweek', XMLDB_TYPE_CHAR, '255', null, null, null, '', 'priceformulamultiply');

        // Conditionally launch add field invisible.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022071100, 'booking');
    }

    if ($oldversion < 2022071900) {
        // Define field priceformulaoff to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('priceformulaoff', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'priceformulamultiply');

        // Conditionally launch add field priceformulaoff.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022071900, 'booking');
    }

    if ($oldversion < 2022080800) {
        // Define field bookingopeningtime to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('bookingopeningtime', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'maxoverbooking');

        // Conditionally launch add field bookingopeningtime.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022080800, 'booking');
    }

    if ($oldversion < 2022080900) {
        // Define field availability to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('availability', XMLDB_TYPE_TEXT, null, null, null, null, null, 'dayofweek');

        // Conditionally launch add field availability.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022080900, 'booking');
    }

    if ($oldversion < 2022082900) {
        // Define field semesteridentifier to be dropped from booking_holidays.
        $table = new xmldb_table('booking_holidays');
        $semesteridentifier = new xmldb_field('semesteridentifier');
        $name = new xmldb_field('name');
        $key = new xmldb_key(
            'fk_semesteridentifier',
            XMLDB_KEY_FOREIGN,
            ['semesteridentifier'],
            'booking_semesters',
            ['identifier']
        );

        // Launch drop key fk_semesteridentifier.
        $dbman->drop_key($table, $key);

        // Conditionally launch drop field semesteridentifier.
        if ($dbman->field_exists($table, $semesteridentifier)) {
            $dbman->drop_field($table, $semesteridentifier);
        }

        // Conditionally launch drop field name.
        if ($dbman->field_exists($table, $name)) {
            $dbman->drop_field($table, $name);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022082900, 'booking');
    }

    if ($oldversion < 2022090802) {
        // Get rid of the old "unique option names" workaround.
        // We use a separate "identifier" field now.
        booking_migrate_option_identifiers_2022090802();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022090802, 'booking');
    }

    if ($oldversion < 2022091901) {
        // Define field 'name' to be added to table booking_holidays.
        $table = new xmldb_table('booking_holidays');
        $field = new xmldb_field('name', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'enddate');

        // Conditionally launch add field 'name'.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022091901, 'booking');
    }

    if ($oldversion < 2022092900) {
        // Define table booking_rules to be created.
        $table = new xmldb_table('booking_rules');

        // Adding fields to table booking_rules.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('rulename', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('rulejson', XMLDB_TYPE_TEXT, null, null, null, null, null);

        // Adding keys to table booking_rules.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_rules.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022092900, 'booking');
    }

    if ($oldversion < 2022092901) {
        // Define field availability to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('availability', XMLDB_TYPE_TEXT, null, null, null, null, null, 'dayofweek');

        // Conditionally launch add field availability.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022092901, 'booking');
    }

    if ($oldversion < 2022100300) {
        // Define field reason to be added to booking_optiondates.
        $table = new xmldb_table('booking_optiondates');
        $field = new xmldb_field('reason', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'sent');

        // Conditionally launch add field reason.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022100300, 'booking');
    }

    if ($oldversion < 2022100600) {
        // Define field minanswers to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('minanswers', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'maxoverbooking');

        // Conditionally launch add field minanswers.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022100600, 'booking');
    }

    if ($oldversion < 2022110600) {
        // Define field bookingid to be added to booking_rules.
        $table = new xmldb_table('booking_rules');
        $field = new xmldb_field('bookingid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'id');

        // Conditionally launch add field bookingid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022110600, 'booking');
    }

    if ($oldversion < 2022110800) {
        // Define field status to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('status', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'availability');

        // Conditionally launch add field bookingid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022110800, 'booking');
    }
    if ($oldversion < 2022112201) {
        // Define index userid (not unique) to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $index = new xmldb_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);

        // Conditionally launch add index userid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Define index optionid-userid (not unique) to be added to booking_answers.
        $index = new xmldb_index('optionid-userid', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'userid']);
        // Conditionally launch add index optionid-userid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Define index optionid-userid-bookingid (not unique) to be added to booking_answers.
        $index = new xmldb_index('optionid-userid-bookingid', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'userid', 'bookingid']);

        // Conditionally launch add index optionid-userid-bookingid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Define index userid-bookingid-waitinglist (not unique) to be added to booking_answers.
        $index = new xmldb_index('userid-bookingid-waitinglist', XMLDB_INDEX_NOTUNIQUE, ['userid', 'bookingid', 'waitinglist']);

        // Conditionally launch add index userid-bookingid-waitinglist.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Define index userid-bookingid-waitinglist-optionid (not unique) to be added to booking_answers.
        $index = new xmldb_index(
            'userid-bookingid-waitinglist-optionid',
            XMLDB_INDEX_NOTUNIQUE,
            ['userid', 'bookingid', 'waitinglist', 'optionid']
        );

        // Conditionally launch add index userid-bookingid-waitinglist-optionid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Define index timemodified (not unique) to be added to booking_answers.
        $index = new xmldb_index('timemodified', XMLDB_INDEX_NOTUNIQUE, ['timemodified']);

        // Conditionally launch add index timemodified.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Define key course (foreign) to be added to booking_category.
        $table = new xmldb_table('booking_category');
        $key = new xmldb_key('course', XMLDB_KEY_FOREIGN, ['course'], 'course', ['id']);

        // Launch add key course.
        $dbman->add_key($table, $key);
        // Define index userid-optionid (unique) to be added to booking_teachers.
        $table = new xmldb_table('booking_teachers');
        $index = new xmldb_index('userid-optionid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'optionid']);

        // Conditionally launch add index userid-optionid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index course (not unique) to be added to booking_institutions.
        $table = new xmldb_table('booking_institutions');
        $index = new xmldb_index('course', XMLDB_INDEX_NOTUNIQUE, ['course']);

        // Conditionally launch add index course.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index id-optionid (not unique) to be added to booking_optiondates.
        $table = new xmldb_table('booking_optiondates');
        $index = new xmldb_index('id-optionid', XMLDB_INDEX_NOTUNIQUE, ['id', 'optionid']);

        // Conditionally launch add index id-optionid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index coursestarttime (not unique) to be added to booking_optiondates.
        $table = new xmldb_table('booking_optiondates');
        $index = new xmldb_index('coursestarttime', XMLDB_INDEX_NOTUNIQUE, ['coursestarttime']);

        // Conditionally launch add index coursestarttime.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Define index courseendtime (not unique) to be added to booking_optiondates.
        $table = new xmldb_table('booking_optiondates');
        $index = new xmldb_index('courseendtime', XMLDB_INDEX_NOTUNIQUE, ['courseendtime']);

        // Conditionally launch add index courseendtime.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index optiondateid-userid (not unique) to be added to booking_optiondates_teachers.
        $table = new xmldb_table('booking_optiondates_teachers');
        $index = new xmldb_index('optiondateid-userid', XMLDB_INDEX_NOTUNIQUE, ['optiondateid', 'userid']);

        // Conditionally launch add index optiondateid-userid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Define key bookingid (foreign) to be added to booking_rules.
        $table = new xmldb_table('booking_rules');
        $key = new xmldb_key('bookingid', XMLDB_KEY_FOREIGN, ['bookingid'], 'booking', ['id']);

        // Launch add key bookingid.
        $dbman->add_key($table, $key);

        // Define index id-bookingid (not unique) to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $index = new xmldb_index('id-bookingid', XMLDB_INDEX_NOTUNIQUE, ['id', 'bookingid']);

        // Conditionally launch add index id-bookingid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Define index id-invisible (not unique) to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $index = new xmldb_index('id-invisible', XMLDB_INDEX_NOTUNIQUE, ['id', 'invisible']);

        // Conditionally launch add index id-invisible.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // Define index invisible (not unique) to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $index = new xmldb_index('invisible', XMLDB_INDEX_NOTUNIQUE, ['invisible']);

        // Conditionally launch add index invisible.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022112201, 'booking');
    }

    if ($oldversion < 2022112400) {
        // Define table booking_subbooking_options to be created.
        $table = new xmldb_table('booking_subbooking_options');

        // Adding fields to table booking_subbooking_options.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('type', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Adding keys to table booking_subbooking_options.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_subbooking_options.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022112400, 'booking');
    }

    if ($oldversion < 2022112800) {
        // Define table booking_subbooking_answers to be created.
        $table = new xmldb_table('booking_subbooking_answers');

        // Adding fields to table booking_subbooking_answers.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('sboptionid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timestart', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('timeend', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('status', XMLDB_TYPE_INTEGER, '1', null, null, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_subbooking_answers.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for booking_subbooking_answers.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022112800, 'booking');
    }

    if ($oldversion < 2022112801) {
        // Define field block to be added to booking_subbooking_options.
        $table = new xmldb_table('booking_subbooking_options');
        $field = new xmldb_field('block', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'json');

        // Conditionally launch add field block.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022112801, 'booking');
    }

    if ($oldversion < 2022112900) {
        // Rename field optionid on table booking_prices to itemid.
        $table = new xmldb_table('booking_prices');

        $optionid = new xmldb_field('optionid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'id');

        // This field is only needed to check if it has already been renamed.
        $itemid = new xmldb_field('itemid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'id');

        if (!$dbman->field_exists($table, $itemid)) {
            $dbman->rename_field($table, $optionid, 'itemid');
        }

        $field = new xmldb_field('area', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'itemid');
        // Conditionally launch add field area.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022112900, 'booking');
    }

    if ($oldversion < 2022112901) {
        // We need to migrate optionids to itemids and set the area to 'option'.
        booking_migrate_optionids_for_prices_2022112901();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022112901, 'booking');
    }

    if ($oldversion < 2022120302) {
        // Define index userid (not unique) to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        // Define index optionid-userid-bookingid (not unique) to be added to booking_answers.
        $index = new xmldb_index('optionid-userid-bookingid', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'userid', 'bookingid']);
        // Conditionally launch drop index optionid-userid-bookingid.
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        // Define index userid-bookingid-waitinglist-optionid (not unique) to be added to booking_answers.
        $index = new xmldb_index(
            'userid-bookingid-waitinglist-optionid',
            XMLDB_INDEX_NOTUNIQUE,
            ['userid', 'bookingid', 'waitinglist', 'optionid']
        );

        // Conditionally launch drop index userid-bookingid-waitinglist-optionid.
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        // Define index timemodified (not unique) to be dropped from booking_answers.
        $index = new xmldb_index('timemodified', XMLDB_INDEX_NOTUNIQUE, ['timemodified']);
        // Conditionally launch add index timemodified.
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        // Define index id-optionid (not unique) to be dropped from booking_optiondates.
        $table = new xmldb_table('booking_optiondates');
        $index = new xmldb_index('id-optionid', XMLDB_INDEX_NOTUNIQUE, ['id', 'optionid']);

        // Conditionally launch add index id-optionid.
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        // Define index id-bookingid (not unique) to be dropped from booking_options.
        $table = new xmldb_table('booking_options');
        $index = new xmldb_index('id-bookingid', XMLDB_INDEX_NOTUNIQUE, ['id', 'bookingid']);

        // Conditionally launch add index id-bookingid.
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        // Define index id-invisible (not unique) to be dropped from booking_options.
        $table = new xmldb_table('booking_options');
        $index = new xmldb_index('id-invisible', XMLDB_INDEX_NOTUNIQUE, ['id', 'invisible']);

        // Conditionally launch drop index id-invisible.
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        // Changing nullability of field sendmailtobooker on table booking to null.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('sendmailtobooker', XMLDB_TYPE_INTEGER, '2', null, null, null, '0', 'maxperuser');

        // Launch change of nullability for field sendmailtobooker.
        $dbman->change_field_notnull($table, $field);

        // Define index templateid (not unique) to be dropped form booking.
        $table = new xmldb_table('booking');
        $index = new xmldb_index('templateid', XMLDB_INDEX_NOTUNIQUE, ['templateid']);

        // Conditionally launch drop index templateid.
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        booking_fix_templateid();

        $table = new xmldb_table('booking');
        $field = new xmldb_field('templateid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'allowupdatedays');

        // Launch change of type for field templateid.
        $dbman->change_field_type($table, $field);

        // Define index templateid (not unique) to be added to booking.
        $table = new xmldb_table('booking');
        $index = new xmldb_index('templateid', XMLDB_INDEX_NOTUNIQUE, ['templateid']);

        // Conditionally launch add index templateid.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Changing the default of field defaultoptionsort on table booking to text.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('defaultoptionsort', XMLDB_TYPE_CHAR, '255', null, null, null, 'text', 'bookingimagescustomfield');

        // Launch change of default for field defaultoptionsort.
        $dbman->change_field_default($table, $field);

        // Changing the default of field showviews on table booking to mybooking,myoptions,showall,showactive,myinstitution.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'showviews',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            XMLDB_NOTNULL,
            null,
            'mybooking,myoptions,showall,showactive,myinstitution',
            'defaultoptionsort'
        );

        // Launch change of default for field showviews.
        $dbman->change_field_default($table, $field);

        // Define field textformat to be added to booking_tags.
        $table = new xmldb_table('booking_tags');
        $field = new xmldb_field('textformat', XMLDB_TYPE_INTEGER, '2', null, null, null, '0', 'text');

        // Conditionally launch add field textformat.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define key bookingid (foreign) to be dropped form booking_customfields.
        $table = new xmldb_table('booking_customfields');
        $key = new xmldb_key('bookingid', XMLDB_KEY_FOREIGN, ['bookingid'], 'booking', ['id']);

        // Launch drop key bookingid.
        $dbman->drop_key($table, $key);

        // Changing the default of field bookingid on table booking_customfields to 0.
        $table = new xmldb_table('booking_customfields');
        $field = new xmldb_field('bookingid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'id');

        // Launch change of default for field bookingid.
        $dbman->change_field_default($table, $field);

        // Define key bookingid (foreign) to be added to booking_customfields.
        $table = new xmldb_table('booking_customfields');
        $key = new xmldb_key('bookingid', XMLDB_KEY_FOREIGN, ['bookingid'], 'booking', ['id']);

        // Launch add key bookingid.
        $dbman->add_key($table, $key);

        // Define key optionid (foreign) to be dropped form booking_customfields.
        $table = new xmldb_table('booking_customfields');
        $key = new xmldb_key('optionid', XMLDB_KEY_FOREIGN, ['optionid'], 'booking_options', ['id']);

        // Launch drop key optionid.
        $dbman->drop_key($table, $key);

        // Changing the default of field optionid on table booking_customfields to 0.
        $table = new xmldb_table('booking_customfields');
        $field = new xmldb_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'bookingid');

        // Launch change of default for field optionid.
        $dbman->change_field_default($table, $field);

        // Define key optionid (foreign) to be added to booking_customfields.
        $table = new xmldb_table('booking_customfields');
        $key = new xmldb_key('optionid', XMLDB_KEY_FOREIGN, ['optionid'], 'booking_options', ['id']);

        // Launch add key optionid.
        $dbman->add_key($table, $key);

        // Changing nullability of field userid on table booking_icalsequence to not null.
        $table = new xmldb_table('booking_icalsequence');
        $field = new xmldb_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'id');

        // Launch change of nullability for field userid.
        $dbman->change_field_notnull($table, $field);

        // Changing nullability of field optionid on table booking_icalsequence to not null.
        $table = new xmldb_table('booking_icalsequence');
        $field = new xmldb_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'userid');

        // Launch change of nullability for field optionid.
        $dbman->change_field_notnull($table, $field);

        // Changing nullability of field sequencevalue on table booking_icalsequence to not null.
        $table = new xmldb_table('booking_icalsequence');
        $field = new xmldb_field('sequencevalue', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'optionid');

        // Launch change of nullability for field sequencevalue.
        $dbman->change_field_notnull($table, $field);

        // Changing type of field price on table booking_prices to number.
        $table = new xmldb_table('booking_prices');
        $field = new xmldb_field('price', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, '0', 'pricecategoryidentifier');

        // Launch change of type for field price.
        $dbman->change_field_type($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022120302, 'booking');
    }

    if ($oldversion < 2022120400) {
        $table = new xmldb_table('booking_userevents');
        $key = new xmldb_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        // Launch add key.
        $dbman->add_key($table, $key);

        $table = new xmldb_table('booking_userevents');
        $key = new xmldb_key('optionid', XMLDB_KEY_FOREIGN, ['optionid'], 'booking_options', ['id']);
        // Launch add key.
        $dbman->add_key($table, $key);

        $table = new xmldb_table('booking_userevents');
        $index = new xmldb_index('optionid-optiondateid', XMLDB_INDEX_NOTUNIQUE, ['optionid, optiondateid']);
        // Conditionally launch add index.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $table = new xmldb_table('booking_userevents');
        $index = new xmldb_index('userid-optionid', XMLDB_INDEX_NOTUNIQUE, ['userid, optionid']);
        // Conditionally launch add index.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $table = new xmldb_table('booking_userevents');
        $index = new xmldb_index('userid-optionid-optiondateid', XMLDB_INDEX_NOTUNIQUE, ['userid, optionid, optiondateid']);
        // Conditionally launch add index.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $table = new xmldb_table('booking_customfields');
        $index = new xmldb_index('optionid-optiondateid', XMLDB_INDEX_NOTUNIQUE, ['optionid, optiondateid']);
        // Conditionally launch add index.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022120400, 'booking');
    }

    if ($oldversion < 2022122200) {
        // Define field pricecatsortorder to be added to booking_pricecategories.
        $table = new xmldb_table('booking_pricecategories');
        $field = new xmldb_field('pricecatsortorder', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'defaultvalue');

        // Conditionally launch add field pricecatsortorder.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2022122200, 'booking');
    }

    if ($oldversion < 2023011600) {
        // Define table booking_institutions to be dropped.
        $table = new xmldb_table('booking_institutions');

        // Conditionally launch drop table for booking_institutions.
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023011600, 'booking');
    }

    if ($oldversion < 2023020300) {
        // Define field showhelpfullnavigationlinks to be dropped from booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('showhelpfullnavigationlinks');

        // Conditionally launch drop field showhelpfullnavigationlinks.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023020300, 'booking');
    }

    if ($oldversion < 2023020600) {
        // Define field showdescriptionmode to be dropped from booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('showdescriptionmode');

        // Conditionally launch drop field showdescriptionmode.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023020600, 'booking');
    }

    if ($oldversion < 2023021000) {
        // Define field itemid to be added to booking_subbooking_answers.
        $table = new xmldb_table('booking_subbooking_answers');
        $field = new xmldb_field('itemid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'id');

        // Conditionally launch add field itemid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023021000, 'booking');
    }

    if ($oldversion < 2023021100) {
        // Define field optionid to be added to booking_subbooking_answers.
        $table = new xmldb_table('booking_subbooking_answers');
        $field = new xmldb_field('optionid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'itemid');

        // Conditionally launch add field optionid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023021100, 'booking');
    }

    if ($oldversion < 2023021700) {
        // Add field defaultoptionsort in case it was dropped.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('defaultoptionsort', XMLDB_TYPE_CHAR, '255', null, null, null, 'text', 'bookingimagescustomfield');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023021700, 'booking');
    }

    if ($oldversion < 2023022100) {
        // Add field optionsdownloadfields to table booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'optionsdownloadfields',
            XMLDB_TYPE_TEXT,
            'small',
            null,
            null,
            null,
            null,
            'optionsfields'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023022100, 'booking');
    }

    if ($oldversion < 2023022600) {
        // Define field json to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null, 'notes');

        // Conditionally launch add field json.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023022600, 'booking');
    }

    if ($oldversion < 2023022800) {
        // We need to migrate optionsfields for the new view.php.
        booking_migrate_optionsfields_2023022800();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023022800, 'booking');
    }

    if ($oldversion < 2023031301) {
        // Changing precision of field allowupdatedays on table booking to (10).
        $table = new xmldb_table('booking');
        $field = new xmldb_field('allowupdatedays', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'teacherroleid');

        // Launch change of precision for field allowupdatedays.
        $dbman->change_field_precision($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023031301, 'booking');
    }

    if ($oldversion < 2023040600) {
        // Define field reviewed to be added to booking_optiondates.
        $table = new xmldb_table('booking_optiondates');
        $field = new xmldb_field('reviewed', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'reason');

        // Conditionally launch add field reviewed.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023040600, 'booking');
    }

    if ($oldversion < 2023041101) {
        // Define table booking_campaigns to be created.
        $table = new xmldb_table('booking_campaigns');

        // Adding fields to table booking_campaigns.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, 'new campaign');
        $table->add_field('type', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('starttime', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('endtime', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('pricefactor', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, '1');
        $table->add_field('limitfactor', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, '1');

        // Adding keys to table booking_campaigns.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_campaigns.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023041101, 'booking');
    }

    if ($oldversion < 2023042600) {
        // Define field responsiblecontact to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('responsiblecontact', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'status');

        // Conditionally launch add field responsiblecontact.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023042600, 'booking');
    }

    // Add the elective tables & upgrades.
    if ($oldversion < 2023061200) {
        // Add booking combinations table.
        $table = new xmldb_table('booking_combinations');
        // Adding fields to table booking_instancetemplate.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('otheroptionid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('othercourseid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('cancombine', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        // Adding keys to table booking_instancetemplate.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_instancetemplate.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Add field consecutive to instance.
        $table = new xmldb_table('booking');

        $field = new xmldb_field('iselective', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Conditionally launch add field iselecitve.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('consumeatonce', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Conditionally launch add field consumeatonce.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('maxcredits', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Conditionally launch add field maxcredits.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('enforceorder', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Conditionally launch add field enforceorder.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('enforceteacherorder', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'enforceorder');

        // Conditionally launch add field enforteacherceorder.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add field credits to booking options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('credits', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Conditionally launch add field optiondateid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'credits');

        // Conditionally launch add field sortorder.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023061200, 'booking');
    }

    if ($oldversion < 2023082301) {
        // Define field json to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null, 'sortorder');

        // Conditionally launch add field json.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023082301, 'booking');
    }

    if ($oldversion < 2023091300) {
        // Define field json to be added to booking.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null, 'enforceteacherorder');

        // Conditionally launch add field json.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023091300, 'booking');
    }

    if ($oldversion < 2023102001) {
        // Define table booking_odt_deductions to be created.
        $table = new xmldb_table('booking_odt_deductions');

        // Adding fields to table booking_odt_deductions.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optiondateid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('reason', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_odt_deductions.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for booking_odt_deductions.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023102001, 'booking');
    }

    if ($oldversion < 2023112701) {
        // Add field for default sort order to booking instance table.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('defaultsortorder', XMLDB_TYPE_CHAR, '4', null, null, null, 'asc', 'defaultoptionsort');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2023112701, 'booking');
    }

    if ($oldversion < 2024021400) {
        // Define table booking_form_config to be created.
        $table = new xmldb_table('booking_form_config');

        // Adding fields to table booking_form_config.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('area', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('capability', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('contextid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null);

        // Adding keys to table booking_form_config.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_form_config.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024021400, 'booking');
    }

    if ($oldversion < 2024022700) {
        // Fix bugs with description format.
        booking_fix_bookingoption_descriptionformat_2024022700();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024022700, 'booking');
    }

    if ($oldversion < 2024022801) {
        // Changing the default of field whichview on table booking to showall.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('whichview', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, 'showall', 'scale');

        // Launch change of default for field whichview.
        $dbman->change_field_default($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024022801, 'booking');
    }

    if ($oldversion < 2024030800) {
        // Define table booking_optionformconfig to be dropped.
        $table = new xmldb_table('booking_optionformconfig');

        // Conditionally launch drop table for booking_optionformconfig.
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024030800, 'booking');
    }

    if ($oldversion < 2024030801) {
        // Fix bugs with showlistoncoursepage field.
        booking_fix_showlistoncoursepage_2024030801();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024030801, 'booking');
    }

    if ($oldversion < 2024040900) {
        // Define field eventname to be added to booking_rules.
        $table = new xmldb_table('booking_rules');
        $field = new xmldb_field('eventname', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'rulejson');

        // Conditionally launch add field eventname.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024040900, 'booking');
    }

    if ($oldversion < 2024040901) {
        // Define key bookingid (foreign) to be dropped form booking_rules.
        $table = new xmldb_table('booking_rules');
        $key = new xmldb_key('bookingid', XMLDB_KEY_FOREIGN, ['bookingid'], 'booking', ['id']);

        // Launch drop key bookingid.
        $dbman->drop_key($table, $key);

        $field = new xmldb_field('bookingid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'id');

        // Launch rename field bookingid.
        $dbman->rename_field($table, $field, 'contextid');

        // We need to migrate optionsfields for the new view.php.
        booking_migrate_contextids_2024040901();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024040901, 'booking');
    }

    if ($oldversion < 2024052200) {
        // Define field sqlfilter to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('sqlfilter', XMLDB_TYPE_INTEGER, '2', null, null, null, '0', 'json');

        // Conditionally launch add field sqlfilter.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024052200, 'booking');
    }

    if ($oldversion < 2024052300) {
        // Define field id to be added to booking_rules.
        $table = new xmldb_table('booking_rules');
        $field = new xmldb_field('useastemplate', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', null);

        // Conditionally launch add field id.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024052300, 'booking');
    }

    if ($oldversion < 2024081600) {
        // Changing precision of fields pollurlteachers & pollurl on table booking_options to (1000).
        $table = new xmldb_table('booking_options');
        $field1 = new xmldb_field('pollurl', XMLDB_TYPE_CHAR, '1000', null, null, null, null, 'address');
        $field2 = new xmldb_field('pollurlteachers', XMLDB_TYPE_CHAR, '1000', null, null, null, null, 'address');

        // Launch change of precision for fields pollurlteachers & pollurl.
        $dbman->change_field_type($table, $field1);
        $dbman->change_field_type($table, $field2);

        // Changing precision of fields pollurlteachers & pollurl on table booking_options to (1000).
        $table = new xmldb_table('booking');
        $field1 = new xmldb_field('pollurl', XMLDB_TYPE_CHAR, '1000', null, null, null, null);
        $field2 = new xmldb_field('pollurlteachers', XMLDB_TYPE_CHAR, '1000', null, null, null, null);

        // Launch change of precision for fields pollurlteachers & pollurl.
        $dbman->change_field_type($table, $field1);
        $dbman->change_field_type($table, $field2);
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024081600, 'booking');
    }

    if ($oldversion < 2024082903) {
        // Define field places to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('places', XMLDB_TYPE_INTEGER, '10', null, null, null, '1', 'status');

        // Conditionally launch add field places.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        booking_fix_places_for_booking_answers();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024082903, 'booking');
    }

    if ($oldversion < 2024101700) {
        // Define field extendlimitforoverbooked to be added to booking_campaigns.
        $table = new xmldb_table('booking_campaigns');
        $field = new xmldb_field('extendlimitforoverbooked', XMLDB_TYPE_INTEGER, '2', null, null, null, null, 'limitfactor');

        // Conditionally launch add field extendlimitforoverbooked.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024101700, 'booking');
    }

    if ($oldversion < 2024112601) {
        // Define table booking_enrollink_bundles to be created.
        $table = new xmldb_table('booking_enrollink_bundles');

        // Adding fields to table booking_enrollink_bundles.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '20', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('places', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('erlid', XMLDB_TYPE_CHAR, '255', null, null, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_enrollink_bundles.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_enrollink_bundles.
        $table->add_index('erlid', XMLDB_INDEX_UNIQUE, ['erlid']);

        // Conditionally launch create table for booking_enrollink_bundles.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table booking_enrollink_items to be created.
        $table = new xmldb_table('booking_enrollink_items');

        // Adding fields to table booking_enrollink_items.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('erlid', XMLDB_TYPE_CHAR, '255', null, null, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('consumed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '20', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Adding keys to table booking_enrollink_items.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_enrollink_items.
        $table->add_index('erlid', XMLDB_INDEX_UNIQUE, ['erlid']);

        // Conditionally launch create table for booking_enrollink_items.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024112601, 'booking');
    }

    if ($oldversion < 2024112602) {
        // Define field baid to be added to booking_enrollink_bundles.
        $table = new xmldb_table('booking_enrollink_bundles');
        $field = new xmldb_field('baid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'usermodified');

        // Conditionally launch add field baid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024112602, 'booking');
    }
    if ($oldversion < 2024112603) {
        // Define field optionid to be added to booking_enrollink_bundles.
        $table = new xmldb_table('booking_enrollink_bundles');
        $field = new xmldb_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'baid');

        // Conditionally launch add field optionid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024112603, 'booking');
    }

    if ($oldversion < 2024112604) {
        // Define index erlid (unique) to be dropped form booking_enrollink_items.
        $table = new xmldb_table('booking_enrollink_items');
        $index = new xmldb_index('erlid', XMLDB_INDEX_UNIQUE, ['erlid']);

        // Conditionally launch drop index erlid.
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024112604, 'booking');
    }

    if ($oldversion < 2024121600) {
        // Set empty or null availability to '[]' in one single statement instead of
        // loading and rewriting every affected booking option row one by one.
        $DB->set_field_select('booking_options', 'availability', '[]', "availability = '' OR availability IS NULL");

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024121600, 'booking');
    }

    if ($oldversion < 2024121701) {
        // Define field isactive to be added to booking_rules.
        $table = new xmldb_table('booking_rules');
        $field = new xmldb_field('isactive', XMLDB_TYPE_INTEGER, '2', null, null, null, '1', 'useastemplate');

        // Conditionally launch add field isactive.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2024121701, 'booking');
    }

    if ($oldversion < 2025010803) {
        // Remove values form completiongradeitemnumber and completionpassgrade to avoid #779 error after #629.
        booking_remove_completiongradeitemnumber_2025010803();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025010803, 'booking');
    }

    if ($oldversion < 2025013000) {
        // Define table booking_optiondates_answers to be created.
        $table = new xmldb_table('booking_optiondates_answers');

        // Adding fields to table booking_optiondates_answers.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optiondateid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('notes', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_optiondates_answers.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_optiondates_answers.
        $table->add_index('optid_idx', XMLDB_INDEX_NOTUNIQUE, ['optionid']);
        $table->add_index('optdatid_idx', XMLDB_INDEX_NOTUNIQUE, ['optiondateid']);
        $table->add_index('usid_idx', XMLDB_INDEX_NOTUNIQUE, ['userid']);

        // Conditionally launch create table for booking_optiondates_answers.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025013000, 'booking');
    }

    if ($oldversion < 2025022100) {
        // Add optionsiamresponsiblefor to the default of field showviews.
        $table = new xmldb_table('booking');
        $field = new xmldb_field(
            'showviews',
            XMLDB_TYPE_CHAR,
            '255',
            null,
            XMLDB_NOTNULL,
            null,
            'mybooking,myoptions,optionsiamresponsiblefor,showall,showactive,myinstitution',
            'defaultoptionsort'
        );

        // Launch change of default for field showviews.
        $dbman->change_field_default($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025022100, 'booking');
    }

    if ($oldversion < 2025022601) {
        /* For some reason, in some versions this field was not added.
        So we do it again. */
        // Define field places to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('places', XMLDB_TYPE_INTEGER, '10', null, null, null, 1, 'status');

        // Conditionally launch add field places.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        booking_fix_places_for_booking_answers();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025022601, 'booking');
    }

    if ($oldversion < 2025022800) {
        /* For some reason, in some versions these fields were not added.
        So we do it again. */
        // Define field id to be added to booking_rules.
        $table = new xmldb_table('booking_rules');
        $field = new xmldb_field('useastemplate', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'eventname');

        // Conditionally launch add field id.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Changing precision of fields pollurlteachers & pollurl on table booking_options to (1000).
        $table1 = new xmldb_table('booking_options');
        $field1 = new xmldb_field('pollurl', XMLDB_TYPE_CHAR, '1000');
        $field2 = new xmldb_field('pollurlteachers', XMLDB_TYPE_CHAR, '1000');

        // Launch change of precision for fields pollurlteachers & pollurl.
        $dbman->change_field_type($table1, $field1);
        $dbman->change_field_type($table1, $field2);

        // Changing precision of fields pollurlteachers & pollurl on table booking_options to (1000).
        $table2 = new xmldb_table('booking');
        $field3 = new xmldb_field('pollurl', XMLDB_TYPE_CHAR, '1000');
        $field4 = new xmldb_field('pollurlteachers', XMLDB_TYPE_CHAR, '1000');

        // Launch change of precision for fields pollurlteachers & pollurl.
        $dbman->change_field_type($table2, $field3);
        $dbman->change_field_type($table2, $field4);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025022800, 'booking');
    }
    if ($oldversion < 2025031100) {
        // Define table booking_history to be created.
        $table = new xmldb_table('booking_history');

        // Adding fields to table booking_history.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('bookingid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('answerid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_history.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for booking_history.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025031100, 'booking');
    }

    if ($oldversion < 2025031801) {
        // Define field id to be added to booking_history.
        $table = new xmldb_table('booking_history');
        $field = new xmldb_field('json', XMLDB_TYPE_CHAR, '1000', null, null, null, null, 'timecreated');

        // Conditionally launch add field id.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025031801, 'booking');
    }

    if ($oldversion < 2025040800) {
        // If the default price category does not yet exist, we create it.
        if (!$DB->record_exists('booking_pricecategories', ['identifier' => 'default'])) {
            // Define the default price category.
            $defaultcategory = new stdClass();
            $defaultcategory->ordernum = 1;
            $defaultcategory->identifier = 'default';
            $defaultcategory->name = 'Price';
            $defaultcategory->defaultvalue = 0.00;
            $DB->insert_record('booking_pricecategories', $defaultcategory);
        }
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025040800, 'booking');
    }

    if ($oldversion < 2025041700) {
        // Define field timemadevisible to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('timemadevisible', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'invisible');

        // Conditionally launch add field timemadevisible.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field timecreated to be added to booking_options.
        $field = new xmldb_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'limitanswers');

        // Conditionally launch add field timecreated.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // As we do not know the actual timecreated timestamps, we use the timemodified timestamps for first initialization.
        booking_options_initialize_timecreated();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025041700, 'booking');
    }

    if ($oldversion < 2025050200) {
        // Changing nullability of field enablepresence on table booking to null.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('enablepresence', XMLDB_TYPE_INTEGER, '2', null, null, null, '0', 'daystonotify2');

        // Launch change of nullability for field enablepresence.
        $dbman->change_field_notnull($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025050200, 'booking');
    }

    if ($oldversion < 2025050701) {
        // Define field competencies to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('competencies', XMLDB_TYPE_CHAR, '256', null, null, null, null, 'sqlfilter');

        // Conditionally launch add field competencies.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025050701, 'booking');
    }

    if ($oldversion < 2025072400) {
        // Changing type of field responsiblecontact on table booking_options to text.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('responsiblecontact', XMLDB_TYPE_CHAR, '255');

        // Launch change of type for field responsiblecontact.
        $dbman->change_field_type($table, $field);
        $dbman->change_field_precision($table, $field);

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025072400, 'booking');
    }

    if ($oldversion < 2025081201) {
        global $CFG;
        // Move ID 425 to 391 in JSON config.
        require_once($CFG->dirroot . '/mod/booking/db/upgradelib.php');
        booking_upgrade_change_id_425_to_391();

        // Upgrade savepoint.
        upgrade_mod_savepoint(true, 2025081201, 'booking');
    }

    if ($oldversion < 2025100101) {
        // Define field timebooked to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('timebooked', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'json');

        // Conditionally launch add field timebooked.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025100101, 'booking');
    }

    if ($oldversion < 2025102000) {
        // Define field pricecategory to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('pricecategory', XMLDB_TYPE_TEXT, null, null, null, null, null, 'timebooked');

        // Conditionally launch add field pricecategory.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025102000, 'booking');
    }

    if ($oldversion < 2025111701) {
        // Define table booking_customreport to be dropped.
        $tablecustomreport = new xmldb_table('booking_customreport');

        // Conditionally launch drop table for booking_customreport.
        if ($dbman->table_exists($tablecustomreport)) {
            $dbman->drop_table($tablecustomreport);
        }

        // Define field customtemplateid to be dropped from booking.
        $tablebooking = new xmldb_table('booking');

        $customtemplateid = new xmldb_field('customtemplateid', XMLDB_TYPE_INTEGER, '10');
        // Conditionally drop field customtemplateid.
        if ($dbman->field_exists($tablebooking, $customtemplateid)) {
            $dbman->drop_field($tablebooking, $customtemplateid);
        }

        // If the old field containing the typo is still there, we drop it too.
        $customteplateid = new xmldb_field('customteplateid', XMLDB_TYPE_INTEGER, '10');
        // Conditionally drop field customteplateid.
        if ($dbman->field_exists($tablebooking, $customteplateid)) {
            $dbman->drop_field($tablebooking, $customteplateid);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025111701, 'booking');
    }

    if ($oldversion < 2025112500) {
        // Define field toporientation to be added to the booking table.
        $table = new xmldb_table('booking');
        $field = new xmldb_field('toporientation', XMLDB_TYPE_CHAR, '1', null, XMLDB_NOTNULL, null, 'P', 'defaultsortorder');

        // Conditionally launch add field toporientation.
        if (!$dbman->field_exists($table, $field)) {
            // Add field if it does not exist.
            $dbman->add_field($table, $field);
        } else {
            // If it does exist, make sure it has a length of 1.
            $dbman->change_field_precision($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025112500, 'booking'); // Update to your new version number.
    }

    if ($oldversion < 2025121900) {
        // Define field type to be added to booking_options.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('type', XMLDB_TYPE_INTEGER, '2', null, null, null, null, 'status');

        // Conditionally launch add field type.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025121900, 'booking');
    }

    if ($oldversion < 2025122201) {
        // Migrate old selflearningcourse json flag to new type field.
        booking_migrate_selflearningcourse_json_to_type_2025122201();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2025122201, 'booking');
    }

    if ($oldversion < 2026013000) {
        // Define table booking_performance_measurements to be created.
        $table = new xmldb_table('booking_performance_measurements');

        // Adding fields to table booking_performance_measurements.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('starttime', XMLDB_TYPE_INTEGER, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('endtime', XMLDB_TYPE_INTEGER, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('shortcodename', XMLDB_TYPE_CHAR, '1333', null, XMLDB_NOTNULL, null, null);
        $table->add_field('shortcodehash', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('measurementname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('actions', XMLDB_TYPE_CHAR, '1333', null, null, null, null);
        $table->add_field('note', XMLDB_TYPE_TEXT, null, null, null, null, null);

        // Adding keys to table booking_performance_measurements.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_performance_measurements.
        $table->add_index('hashx', XMLDB_INDEX_NOTUNIQUE, ['shortcodehash']);
        $table->add_index('hashnameendx', XMLDB_INDEX_NOTUNIQUE, ['shortcodehash', 'endtime']);

        // Conditionally launch create table for booking_performance_measurements.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026013000, 'booking');
    }

    if ($oldversion < 2026021100) {
        // Define field completeddate to be added to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('completeddate', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'pricecategory');

        // Conditionally launch add field completeddate.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026021100, 'booking');
    }

    if ($oldversion < 2026030500) {
        // Run a script that deletes all custom fields within the tool_certificate component.
        booking_delete_customfields_in_tool_certificate_2026030500();
        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026030500, 'booking');
    }

    // Add certificate conditions tables (pro feature).
    if ($oldversion < 2026032700) {
        // Define table booking_cert_cond to be created.
        $table = new xmldb_table('booking_cert_cond');

        // Adding fields to table booking_cert_cond.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('contextid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('filterjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('logicjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('actionjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('isactive', XMLDB_TYPE_INTEGER, '2', null, null, null, '1');
        $table->add_field('useastemplate', XMLDB_TYPE_INTEGER, '2', null, null, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');

        // Adding keys to table booking_cert_cond.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_cert_cond.
        $table->add_index('contextid', XMLDB_INDEX_NOTUNIQUE, ['contextid']);

        // Conditionally launch create table for booking_cert_cond.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table booking_cert_cond_item to be created.
        $table = new xmldb_table('booking_cert_cond_item');

        // Adding fields to table booking_cert_cond_item.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('conditionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('component', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('area', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('configjson', XMLDB_TYPE_TEXT, null, null, null, null, null);

        // Adding keys to table booking_cert_cond_item.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_cert_cond_item.
        $table->add_index('conditionid-sort', XMLDB_INDEX_NOTUNIQUE, ['conditionid', 'sortorder']);
        $table->add_index('component', XMLDB_INDEX_NOTUNIQUE, ['component']);
        $table->add_index('area', XMLDB_INDEX_NOTUNIQUE, ['area']);

        // Conditionally launch create table for booking_cert_cond_item.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026032700, 'booking');
    }

    if ($oldversion < 2026040800) {
        $table = new xmldb_table('booking_options');

        // Add field usercreated.
        $field = new xmldb_field('usercreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timemodified');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add field usermodified.
        $field = new xmldb_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'usercreated');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026040800, 'booking');
    }

    if ($oldversion < 2026060100) {
        // Create booking_sync_rules table.
        $table = new xmldb_table('booking_sync_rules');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('bookingoptionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sourcetype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sourceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('syncenrol', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('syncunenrol', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('conditionpolicy', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('isenabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usercreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('bookingoptionid', XMLDB_KEY_FOREIGN, ['bookingoptionid'], 'booking_options', ['id']);
        $table->add_index('sourcetype-sourceid', XMLDB_INDEX_NOTUNIQUE, ['sourcetype', 'sourceid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create booking_sync_attempts table.
        $table = new xmldb_table('booking_sync_attempts');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('syncruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('bookingoptionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('action', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('reasoncode', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('reasonmessage', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('syncruleid', XMLDB_INDEX_NOTUNIQUE, ['syncruleid']);
        $table->add_index('bookingoptionid', XMLDB_INDEX_NOTUNIQUE, ['bookingoptionid']);
        $table->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Add syncruleid to booking_answers.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('syncruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'completeddate');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Add index on syncruleid.
        $index = new xmldb_index('syncruleid', XMLDB_INDEX_NOTUNIQUE, ['syncruleid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_mod_savepoint(true, 2026060100, 'booking');
    }

    if ($oldversion < 2026062302) {
        // Slotbooking schema (9.4.0). The savepoint is re-versioned ABOVE the current plugin
        // version (2026062301) so the upgrade re-triggers on sites where the previous run did
        // not complete; every create_table is table_exists-guarded and every add_field is
        // field_exists-guarded, so re-running on sites that already have the tables is a safe
        // no-op (no double creation).
        // Define table booking_slot_student_teacher to be created.
        $table = new xmldb_table('booking_slot_student_teacher');

        // Adding fields to table booking_slot_student_teacher.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('teacherid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_slot_student_teacher.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fk_optionid', XMLDB_KEY_FOREIGN, ['optionid'], 'booking_options', ['id']);

        // Adding indexes to table booking_slot_student_teacher.
        $table->add_index('optionid-userid', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'userid']);
        $table->add_index('optionid-teacherid', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'teacherid']);
        $table->add_index('optionid-userid-teacherid', XMLDB_INDEX_UNIQUE, ['optionid', 'userid', 'teacherid']);

        // Conditionally launch create table for booking_slot_student_teacher.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table booking_slot_config to be created.
        $table = new xmldb_table('booking_slot_config');

        // Adding fields to table booking_slot_config.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('slot_type', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'fixed');
        $table->add_field('slot_duration_minutes', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('slot_interval_minutes', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('slot_start_interval_minutes', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '30');
        $table->add_field('slot_max_days_per_slot', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('opening_time', XMLDB_TYPE_CHAR, '5', null, XMLDB_NOTNULL, null, '08:00');
        $table->add_field('closing_time', XMLDB_TYPE_CHAR, '5', null, XMLDB_NOTNULL, null, '18:00');
        $table->add_field('valid_from', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('valid_until', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('days_of_week', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, '1,2,3,4,5');
        $table->add_field('max_participants_per_slot', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('max_slots_per_user', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('booking_interface', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'list');
        $table->add_field('teacher_pool', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('teachers_required', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_slot_config.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fk_optionid', XMLDB_KEY_FOREIGN, ['optionid'], 'booking_options', ['id']);

        // Conditionally launch create table for booking_slot_config.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table booking_teacher_unavailability to be created.
        $table = new xmldb_table('booking_teacher_unavailability');

        // Adding fields to table booking_teacher_unavailability.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('teacherid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('unavailable_from', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('unavailable_until', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('reason', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_teacher_unavailability.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_teacher_unavailability.
        $table->add_index('optionid-teacherid', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'teacherid']);

        // Conditionally launch create table for booking_teacher_unavailability.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Add startdate and enddate to booking_answers for slot overlap queries.
        $table = new xmldb_table('booking_answers');
        $startdate = new xmldb_field('startdate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'completeddate');
        $enddate = new xmldb_field('enddate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'startdate');

        if (!$dbman->field_exists($table, $startdate)) {
            $dbman->add_field($table, $startdate);
        }
        if (!$dbman->field_exists($table, $enddate)) {
            $dbman->add_field($table, $enddate);
        }

        // Define table booking_slot_rule to be created.
        $table = new xmldb_table('booking_slot_rule');

        // Adding fields to table booking_slot_rule.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('ruletype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'closed');
        $table->add_field('priority', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '100');
        $table->add_field('activefrom', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('activeuntil', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('weekdays', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('timerangestart', XMLDB_TYPE_CHAR, '5', null, null, null, null);
        $table->add_field('timerangeend', XMLDB_TYPE_CHAR, '5', null, null, null, null);
        $table->add_field('valueint', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('payloadjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_slot_rule.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_slot_rule.
        $table->add_index('optionid-priority', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'priority']);
        $table->add_index('optionid-active', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'activefrom', 'activeuntil']);
        $table->add_index('optionid-ruletype', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'ruletype']);

        // Conditionally launch create table for booking_slot_rule.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table booking_slot_rule_price to be created.
        $table = new xmldb_table('booking_slot_rule_price');

        // Adding fields to table booking_slot_rule_price.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('ruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('pricecategoryidentifier', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, 'default');
        $table->add_field('mode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'absolute');
        $table->add_field('value', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('currency', XMLDB_TYPE_CHAR, '10', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table booking_slot_rule_price.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Adding indexes to table booking_slot_rule_price.
        $table->add_index('ruleid', XMLDB_INDEX_NOTUNIQUE, ['ruleid']);
        $table->add_index('category', XMLDB_INDEX_NOTUNIQUE, ['pricecategoryidentifier']);
        $table->add_index('ruleid-category', XMLDB_INDEX_NOTUNIQUE, ['ruleid', 'pricecategoryidentifier']);

        // Conditionally launch create table for booking_slot_rule_price.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Add self-service rebooking fields to booking_slot_config.
        $table = new xmldb_table('booking_slot_config');

        $allowfield = new xmldb_field(
            'allow_self_rebooking',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'teachers_required'
        );
        if (!$dbman->field_exists($table, $allowfield)) {
            $dbman->add_field($table, $allowfield);
        }

        $untilfield = new xmldb_field(
            'self_rebooking_until',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'allow_self_rebooking'
        );
        if (!$dbman->field_exists($table, $untilfield)) {
            $dbman->add_field($table, $untilfield);
        }

        // Unify the slot move/cancel deadline on a relative-to-slot-start model.
        // booking_slot_config: add nullable change_deadline_minutes (NULL = inherit), drop the
        // absolute self_rebooking_until.
        $table = new xmldb_table('booking_slot_config');

        $deadlinefield = new xmldb_field(
            'change_deadline_minutes',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'allow_self_rebooking'
        );
        if (!$dbman->field_exists($table, $deadlinefield)) {
            $dbman->add_field($table, $deadlinefield);
        }

        $olduntilfield = new xmldb_field('self_rebooking_until');
        if ($dbman->field_exists($table, $olduntilfield)) {
            $dbman->drop_field($table, $olduntilfield);
        }

        // The instance default lives in the booking instance JSON (booking::add_data_to_json),
        // consistent with the other instance cancellation settings — no extra column needed.

        // Single source of truth for slot moves with a price difference: pending holds (upgrades)
        // and committed/cancelled move records. See SLOTBOOKING_MOVE_PAYMENT_CONCEPT.md.
        $table = new xmldb_table('booking_slot_moves');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('baid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('newslots', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('oldslots', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('pricedelta', XMLDB_TYPE_NUMBER, '10, 2', null, null, null, null);
            $table->add_field('status', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('expiry', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('identifier', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('optionid-status-expiry', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'status', 'expiry']);
            $table->add_index('baid-status', XMLDB_INDEX_NOTUNIQUE, ['baid', 'status']);
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026062302, 'booking');
    }

    if ($oldversion < 2026071501) {
        // Warmup/cooldown buffer settings for slot booking (fixed slots).
        $table = new xmldb_table('booking_slot_config');

        $warmupfield = new xmldb_field(
            'buffer_warmup_minutes',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'change_deadline_minutes'
        );
        if (!$dbman->field_exists($table, $warmupfield)) {
            $dbman->add_field($table, $warmupfield);
        }

        $cooldownfield = new xmldb_field(
            'buffer_cooldown_minutes',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'buffer_warmup_minutes'
        );
        if (!$dbman->field_exists($table, $cooldownfield)) {
            $dbman->add_field($table, $cooldownfield);
        }

        $combinationmodefield = new xmldb_field(
            'buffer_combination_mode',
            XMLDB_TYPE_CHAR,
            '20',
            null,
            XMLDB_NOTNULL,
            null,
            'summed',
            'buffer_cooldown_minutes'
        );
        if (!$dbman->field_exists($table, $combinationmodefield)) {
            $dbman->add_field($table, $combinationmodefield);
        }

        upgrade_mod_savepoint(true, 2026071501, 'booking');
    }

    if ($oldversion < 2026071502) {
        // Configurable duration step (granularity) for userdefined slot type.
        $table = new xmldb_table('booking_slot_config');

        $stepfield = new xmldb_field(
            'slot_duration_step_minutes',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '15',
            'buffer_combination_mode'
        );
        if (!$dbman->field_exists($table, $stepfield)) {
            $dbman->add_field($table, $stepfield);
        }

        upgrade_mod_savepoint(true, 2026071502, 'booking');
    }

    if ($oldversion < 2026072200) {
        // The bookings tracker (report2.php) is always active now - its on/off
        // setting was removed, so drop the stale config value.
        unset_config('bookingstracker', 'booking');

        upgrade_mod_savepoint(true, 2026072200, 'booking');
    }

    if ($oldversion < 2026073100) {
        // The location hover card image setting was renamed to entitytreefiltershowlocationimages
        // to group it under the multilevel location filter setting. Migrate a stored value.
        $oldvalue = get_config('booking', 'showlocationimages');
        if ($oldvalue !== false) {
            set_config('entitytreefiltershowlocationimages', $oldvalue, 'booking');
            unset_config('showlocationimages', 'booking');
        }

        upgrade_mod_savepoint(true, 2026073100, 'booking');
    }

    if ($oldversion < 2026080701) {
        // Aggregated daily snapshots of the booking cache report metrics.
        $table = new xmldb_table('booking_cachereport_snapshots');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('samplesize', XMLDB_TYPE_INTEGER, '5', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('distinctstems', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sqlfilteroptions', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('querytimefiltered', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('querytimeplain', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('extrasjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('timecreatedx', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026080701, 'booking');
    }

    if ($oldversion < 2026083106) {
        // Stable element identity for the customform availability condition (issue #2195):
        // every form element gets a persistent elementid, the condition a monotonic
        // nextelementid counter. elementid := historical position, so every stored answer
        // key customform_{formtype}_{position} in booking_answers stays valid - no answer
        // data is rewritten. Idempotent: elements that already have an elementid are kept.
        // Stored subbookingadditemformlink values reference elements by position; since
        // elementid := position they remain valid as elementids without rewriting.
        $lockfactory = \core\lock\lock_config::get_lock_factory('mod_booking');
        $lock = $lockfactory->get_lock('customformelementidupgrade', 10, 600);

        $select = $DB->sql_like('availability', ':customform');
        $rs = $DB->get_recordset_select(
            'booking_options',
            $select,
            ['customform' => '%customform%'],
            'id',
            'id, availability'
        );
        foreach ($rs as $record) {
            $availability = json_decode($record->availability);
            if (!is_array($availability)) {
                continue;
            }
            $changed = false;
            foreach ($availability as $condition) {
                if (
                    empty($condition->class)
                    || strpos($condition->class, 'conditions\\customform') === false
                    || empty($condition->formsarray)
                ) {
                    continue;
                }
                $maxid = 0;
                foreach ($condition->formsarray as $form) {
                    foreach ($form as $formelement) {
                        if (isset($formelement->elementid)) {
                            $maxid = max($maxid, (int)$formelement->elementid);
                        }
                    }
                }
                foreach ($condition->formsarray as $form) {
                    foreach ($form as $key => $formelement) {
                        if (!isset($formelement->elementid)) {
                            $formelement->elementid = (int)$key;
                            $maxid = max($maxid, (int)$key);
                            $changed = true;
                        }
                    }
                }
                if (!isset($condition->nextelementid) || (int)$condition->nextelementid <= $maxid) {
                    $condition->nextelementid = $maxid + 1;
                    $changed = true;
                }
            }
            if ($changed) {
                $DB->set_field(
                    'booking_options',
                    'availability',
                    json_encode($availability),
                    ['id' => $record->id]
                );
            }
        }
        $rs->close();

        if ($lock) {
            $lock->release();
        }

        \cache_helper::purge_by_definition('mod_booking', 'bookingoptionsettings');

        upgrade_mod_savepoint(true, 2026083106, 'booking');
    }

    if ($oldversion < 2026090302) {
        // Waitlist-progression refactoring (Phase 2): single source of truth for the new
        // reconciler's offer/decision state, and the permanent K7 decline lockout list.
        $table = new xmldb_table('booking_waitlist_offers');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('baid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('roundid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '20', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('offeredat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('expiresat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('ruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('version', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('optionid', XMLDB_KEY_FOREIGN, ['optionid'], 'booking_options', ['id']);
        $table->add_key('optionid-roundid-userid', XMLDB_KEY_UNIQUE, ['optionid', 'roundid', 'userid']);
        $table->add_index('userid-optionid-status', XMLDB_INDEX_NOTUNIQUE, ['userid', 'optionid', 'status']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('booking_waitlist_declines');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('optionid', XMLDB_KEY_FOREIGN, ['optionid'], 'booking_options', ['id']);
        $table->add_key('optionid-userid', XMLDB_KEY_UNIQUE, ['optionid', 'userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026090302, 'booking');
    }

    if ($oldversion < 2026090303) {
        // Waitlist-progression: per-option recycling (T-recycling). An expired offer keeps
        // locking the user out permanently by default (reason=expired in booking_waitlist_declines,
        // same table/mechanism as the K7 decline lock) - but if waitlistrecycling is enabled for
        // the option, waitlist_heartbeat_task resets those expiry-locks (and only those, never
        // declined-locks) once nobody on the waiting list can receive an offer anymore.
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('waitlistrecycling', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('booking_waitlist_declines');
        $field = new xmldb_field('reason', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '3');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026090303, 'booking');
    }

    if ($oldversion < 2026090304) {
        // Waitlist-progression refactoring (Phase 3): migrate any still-running legacy chains
        // into the new booking_waitlist_offers model before the old chain code is removed.
        // Idempotent (M4) - a plain no-op on a site with nothing currently running.
        \mod_booking\local\waitlist\migration\upgrade_step::run();

        upgrade_mod_savepoint(true, 2026090304, 'booking');
    }

    if ($oldversion < 2026090305) {
        // Waitlist-progression: Typ 2 ("offen nach Durchlauf", waitlistrecycling=2) - runtime
        // flag, set/cleared exclusively by waitlist_heartbeat_task, see
        // db_waitlist_offer_repository::is_open_mode_active()/activate_open_mode()/
        // deactivate_open_mode().
        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('waitlistopenmode', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026090305, 'booking');
    }

    if ($oldversion < 2026091500) {
        // Split mod/booking:addeditownoption. The capabilities that replace it clone its permissions
        // (clonepermissionsfrom in db/access.php) - but Moodle only clones into capabilities
        // that are not installed yet. For those that are already installed we copy the permissions
        // here. cancelownoption and duplicateownoption are not cloned: addeditownoption never allowed
        // these actions (Wunderbyte-GmbH/moodle-mod_booking#1602).
        // This has to happen now: right after upgrade.php, Moodle removes addeditownoption.
        \mod_booking\local\ownoption_capabilities::copy_permissions_to_installed_capabilities();

        upgrade_mod_savepoint(true, 2026091500, 'booking');
    }

    if ($oldversion < 2026093000) {
        // Entry tickets are now owned by mod_booking instead of being tool_certificate issues.
        $table = new xmldb_table('booking_tickets');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('optiondateid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('answerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('templateid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('code', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'valid');
        $table->add_field('personalized', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timerevoked', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('code', XMLDB_INDEX_UNIQUE, ['code']);
        $table->add_index('optionid-userid', XMLDB_INDEX_NOTUNIQUE, ['optionid', 'userid']);
        $table->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // The ticket template is chosen per booking option now, so the global setting is gone.
        unset_config('bookingtickettemplateid', 'booking');
        // This setting was never read by any code. Delivery is configured with a booking rule now.
        unset_config('bookingticketsendmail', 'booking');

        upgrade_mod_savepoint(true, 2026093000, 'booking');
    }

    if ($oldversion < 2026093001) {
        // The booking confirmation button of the options overview became configurable
        // ("Bookings overview - page"). Keep it visible on every existing instance.
        $rs = $DB->get_recordset('booking', null, '', 'id, optionsfields');
        foreach ($rs as $record) {
            $fields = array_filter(array_map('trim', explode(',', (string) $record->optionsfields)));
            if (in_array('bookingconfirmation', $fields, true)) {
                continue;
            }
            $fields[] = 'bookingconfirmation';
            $DB->set_field('booking', 'optionsfields', implode(',', $fields), ['id' => $record->id]);
        }
        $rs->close();

        upgrade_mod_savepoint(true, 2026093001, 'booking');
    }

    if ($oldversion < 2026093003) {
        // A user can hold several separately purchased bookings on the same option, and the
        // payment component's cancel callback only knows the option - so cancelling one purchase
        // used to delete all of that user's bookings on it. This column links an answer to the
        // purchase that paid for it, so the cancellation can be scoped to that one booking.
        // Opaque to mod_booking and empty without a payment component; existing rows keep 0 and
        // fall back to the previous behaviour.
        $table = new xmldb_table('booking_answers');
        $field = new xmldb_field('purchaseidentifier', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'enddate');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026093003, 'booking');
    }

    if ($oldversion < 2026093004) {
        // Bulk send checker: rows of queued sends of bulk checked rule mails.
        $table = new xmldb_table('booking_bulk_check');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('ruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('taskid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('notified', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sendtime', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('scheduledtime', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timesent', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('taskdata', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('taskid_uix', XMLDB_INDEX_UNIQUE, ['taskid']);
        $table->add_index('rule_status_sched_ix', XMLDB_INDEX_NOTUNIQUE, ['ruleid', 'status', 'scheduledtime']);
        $table->add_index('rule_status_sent_ix', XMLDB_INDEX_NOTUNIQUE, ['ruleid', 'status', 'timesent']);
        $table->add_index('status_sched_ix', XMLDB_INDEX_NOTUNIQUE, ['status', 'scheduledtime']);
        $table->add_index('status_rule_ix', XMLDB_INDEX_NOTUNIQUE, ['status', 'ruleid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Bulk send checker: which rules are checked and their limit.
        $table = new xmldb_table('booking_bulk_config');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('ruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('limitcount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '50');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('ruleid_unique', XMLDB_KEY_UNIQUE, ['ruleid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026093004, 'booking');
    }

    if ($oldversion < 2026100300) {
        // Links to the booked users lead to the Bookings tracker (report2.php) or to "Manage bookings" (report.php).
        // Sites that had activated the Bookings tracker keep it, all others keep "Manage bookings". The old setting
        // was removed in step 2026072200, so its last saved value is read from the admin settings log as well.
        if (get_config('booking', 'bookingstrackerdefault') === false) {
            set_config(
                'bookingstrackerdefault',
                \mod_booking\local\bookingstracker\responses_url::default_for_upgrade(),
                'booking'
            );
        }

        upgrade_mod_savepoint(true, 2026100300, 'booking');
    }

    if ($oldversion < 2026101401) {
        // Step 2026013000 created three columns of booking_performance_measurements nullable; install.xml has NOT NULL.
        booking_performance_measurements_notnull_2026101401();

        // Repair step: sites upgrading from ines/v9.7.10 (2026091800) skipped the waitlist-progression
        // steps 2026090302 - 2026090305, as they were merged in with lower version numbers.
        // Re-run them here; every part is guarded and a no-op on sites that already have it.
        // It runs at 2026101401, so sites on the INES branch (2026101200) get it as well.
        $table = new xmldb_table('booking_waitlist_offers');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('baid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('roundid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '20', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('offeredat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('expiresat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('ruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('version', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('optionid', XMLDB_KEY_FOREIGN, ['optionid'], 'booking_options', ['id']);
        $table->add_key('optionid-roundid-userid', XMLDB_KEY_UNIQUE, ['optionid', 'roundid', 'userid']);
        $table->add_index('userid-optionid-status', XMLDB_INDEX_NOTUNIQUE, ['userid', 'optionid', 'status']);
        $offersmissing = !$dbman->table_exists($table);
        if ($offersmissing) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('booking_waitlist_declines');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('reason', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '3');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('optionid', XMLDB_KEY_FOREIGN, ['optionid'], 'booking_options', ['id']);
        $table->add_key('optionid-userid', XMLDB_KEY_UNIQUE, ['optionid', 'userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        } else {
            $field = new xmldb_field('reason', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '3');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $table = new xmldb_table('booking_options');
        $field = new xmldb_field('waitlistrecycling', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('waitlistopenmode', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Only on sites that really skipped the original steps: upgrade_step::run() deletes ALL
        // pending send_mail_by_rule_adhoc / confirm_bookinganswer_by_rule_adhoc tasks, which on a
        // correctly upgraded site are live rule mails, not legacy waitlist chains.
        if ($offersmissing) {
            \mod_booking\local\waitlist\migration\upgrade_step::run();
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026101401, 'booking');
    }

    if ($oldversion < 2026110501) {
        // Slot booking: rolling availability window (duration relative to now) as alternative to valid_until.
        // The step was written as 2026102700, but 10.0.6 (2026110300) and 10.0.7 (2026110500) were released
        // without it. With the old number these sites would skip it, so it runs above the last release.
        $table = new xmldb_table('booking_slot_config');

        $field = new xmldb_field('valid_duration_value', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'valid_until');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field(
            'valid_duration_unit',
            XMLDB_TYPE_CHAR,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            'months',
            'valid_duration_value'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026110501, 'booking');
    }

    if ($oldversion < 2026111800) {
        // A fixed cancellation date of the booking instance was not stored with the purchases of booking
        // options without dates (and of self-learning courses), so they could be cancelled forever.
        $changed = booking_add_fixed_canceluntil_to_purchases_without_dates_2026111800();

        // The step shortens the time in which these purchases can be cancelled, so it leaves a trace
        // (table upgrade_log): events are not logged while an upgrade is running.
        foreach ($changed as $canceluntil => $historyids) {
            upgrade_log(
                UPGRADE_LOG_NORMAL,
                'mod_booking',
                'Cancellation deadline ' . $canceluntil . ' (' . userdate($canceluntil) . ') added to '
                    . count($historyids) . ' purchases of booking options without dates',
                'Ids in local_shopping_cart_history: ' . implode(', ', $historyids)
            );
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026111800, 'booking');
    }

    if ($oldversion < 2026111900) {
        // The waiting list migration (step 2026090304) deleted all pending send_mail_by_rule_adhoc tasks,
        // also the reminders of rules that have nothing to do with the waiting list.
        // One adhoc task per active date based rule executes the rule again, like saving it in the rules form does.
        // Mails whose time has passed are not queued again and mails that are still queued are reused.
        \mod_booking\task\requeue_rule_mails_adhoc::queue_for_all_rules();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026111900, 'booking');
    }

    if ($oldversion < 2026112400) {
        // Position of a teacher within the booking option (PRO: order of the teachers in the option form).
        // The value 0 for all teachers of an option means that no order was set: they are sorted by name, as before.
        $table = new xmldb_table('booking_teachers');
        $field = new xmldb_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'calendarid');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026112400, 'booking');
    }

    if ($oldversion < 2026112502) {
        // Slot booking: minimum notice in minutes before each slot start for new bookings.
        // NULL = inherit the booking instance / site default.
        $table = new xmldb_table('booking_slot_config');
        $field = new xmldb_field(
            'booking_notice_minutes',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'change_deadline_minutes'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026112502, 'booking');
    }

    if ($oldversion < 2026113000) {
        // Data a user entered before booking (form values, slot selection) is kept for cart reservations,
        // so a payment confirmed after the reservation expired still books with this data.
        $table = new xmldb_table('booking_pending_data');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('area', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('json', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        $table->add_index('userid-optionid-area', XMLDB_INDEX_UNIQUE, ['userid', 'optionid', 'area']);
        $table->add_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026113000, 'booking');
    }

    if ($oldversion < 2026121000) {
        // The sent messages and the booking history of the bookings tracker (report2.php) got capabilities
        // of their own. Every role that could open the tracker so far gets both, so nobody loses a section.
        // The capabilities have to exist before they can be assigned.
        update_capabilities('mod_booking');
        report2_access::grant_section_capabilities_to_report_roles();

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026121000, 'booking');
    }

    if ($oldversion < 2026121600) {
        // The default of the sign-in sheet mode changes to the HTML template, the classic mode is deprecated.
        // A site that never saved the mode has no value stored and used the classic mode so far. Without
        // a stored value it would get the new default after this upgrade, so the classic mode is stored here.
        if (get_config('booking', 'signinsheetmode') === false) {
            set_config('signinsheetmode', 'legacy', 'booking');
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026121600, 'booking');
    }

    if ($oldversion < 2026121701) {
        // Define index identifier (not unique) to be added to booking_options.
        // The restore searches the identifier of every option it restores. Without an index, every search
        // read the whole table, which made duplicating big booking instances slow (MUSI-953).
        // Not unique: existing sites might have options with the same identifier, the upgrade must not fail.
        $table = new xmldb_table('booking_options');
        $index = new xmldb_index('identifier', XMLDB_INDEX_NOTUNIQUE, ['identifier']);

        // Conditionally launch add index identifier.
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026121701, 'booking');
    }

    if ($oldversion < 2026122200) {
        // Last known cancellation deadline of each booking option, to detect changes
        // (event bookingoption_canceluntil_changed, Wunderbyte-GmbH/Wunderbyte-GmbH#2640).
        $table = new xmldb_table('booking_canceluntil');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('optionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('canceluntil', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('firststart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('optionid', XMLDB_INDEX_UNIQUE, ['optionid']);

        // Conditionally launch create table for booking_canceluntil.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Booking savepoint reached.
        upgrade_mod_savepoint(true, 2026122200, 'booking');
    }

    return true;
}
