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
 * Tests for the CSV import of booking options in chunks.
 *
 * @package    mod_booking
 * @category   test
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use core_external\external_api;
use mod_booking\event\records_imported;
use mod_booking\external\import_csv_chunk;
use mod_booking\importer\bookingoptionsimporter;
use mod_booking\tests\booking_advanced_testcase;
use moodle_exception;
use required_capability_exception;
use stdClass;

/**
 * A large CSV file is not imported by one long request any more: the form stores the file and
 * the page asks for the rows chunk by chunk. These tests run the chunks the way the page does.
 *
 * @covers \mod_booking\import\fileparser::prepare_csv_data
 * @covers \mod_booking\import\fileparser::process_csv_chunk
 * @covers \mod_booking\importer\bookingoptionsimporter::prepare_bookingoptions_csv_import
 * @covers \mod_booking\importer\bookingoptionsimporter::process_bookingoptions_csv_chunk
 * @covers \mod_booking\external\import_csv_chunk
 */
final class booking_importer_chunk_test extends booking_advanced_testcase {
    /**
     * Tests set up.
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        singleton_service::destroy_instance();
    }

    /**
     * Creates a course with a booking instance.
     *
     * @return array [$course, $cm]
     */
    private function create_booking_instance(): array {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $bookingmanager = $this->getDataGenerator()->create_user();
        $booking = $this->getDataGenerator()->create_module('booking', [
            'course' => $course->id,
            'bookingmanager' => $bookingmanager->username,
        ]);
        $cm = get_coursemodule_from_instance('booking', $booking->id);
        return [$course, $cm];
    }

    /**
     * The data of the import form.
     *
     * @param int $cmid course module id of the booking instance
     * @param bool $preview true when the preview button was used
     * @return stdClass
     */
    private function get_formdata(int $cmid, bool $preview = false): stdClass {
        $formdata = new stdClass();
        $formdata->delimiter_name = 'comma';
        $formdata->encoding = 'utf-8';
        $formdata->dateparseformat = 'j.n.Y H:i:s';
        $formdata->cmid = $cmid;
        $formdata->previewmode = $preview ? 1 : 0;
        return $formdata;
    }

    /**
     * A CSV file with the given number of booking options.
     *
     * @param int $rows number of data rows
     * @return string
     */
    private function get_csv(int $rows): string {
        $csv = "text,identifier,maxanswers\n";
        for ($i = 1; $i <= $rows; $i++) {
            $csv .= "\"Chunk option {$i}\",chunk{$i},10\n";
        }
        return $csv;
    }

    /**
     * Preparing the file stores it and treats no row.
     */
    public function test_prepare_stores_file_without_importing(): void {
        global $DB;
        [, $cm] = $this->create_booking_instance();

        $prepared = bookingoptionsimporter::prepare_bookingoptions_csv_import(
            $this->get_formdata((int)$cm->id),
            $this->get_csv(5)
        );

        $this->assertSame(1, $prepared['success']);
        $this->assertTrue($prepared['chunked']);
        $this->assertFalse($prepared['preview']);
        $this->assertSame(5, $prepared['total']);
        $this->assertSame(['text', 'identifier', 'maxanswers'], $prepared['columns']);
        $this->assertNotEmpty($prepared['iid']);
        $this->assertSame(0, $DB->count_records('booking_options'));
    }

    /**
     * A file that cannot be read reports the error and leaves nothing to treat.
     */
    public function test_prepare_reports_unusable_file(): void {
        [, $cm] = $this->create_booking_instance();

        // The file uses semicolons, the form says comma: all column names end up in one column.
        $prepared = bookingoptionsimporter::prepare_bookingoptions_csv_import(
            $this->get_formdata((int)$cm->id),
            "text;identifier;maxanswers\n\"Option\";chunk1;10\n"
        );

        $this->assertSame(0, $prepared['success']);
        $this->assertNotEmpty($prepared['errors']['generalerrors']);
        $this->assertSame(0, $prepared['iid']);
    }

    /**
     * Five rows in chunks of two: three calls, every row is imported exactly once.
     */
    public function test_chunks_import_every_row_once(): void {
        global $DB;
        [, $cm] = $this->create_booking_instance();
        $cmid = (int)$cm->id;

        $prepared = bookingoptionsimporter::prepare_bookingoptions_csv_import($this->get_formdata($cmid), $this->get_csv(5));

        $sink = $this->redirectEvents();
        $offset = 0;
        $calls = [];
        do {
            $chunk = bookingoptionsimporter::process_bookingoptions_csv_chunk(
                $cmid,
                $prepared['iid'],
                $offset,
                false,
                'j.n.Y H:i:s',
                2
            );
            $calls[] = $chunk;
            $offset = $chunk['nextoffset'];
            $this->assertLessThan(10, count($calls), 'The import does not come to an end.');
        } while (!$chunk['done']);
        $importevents = array_filter($sink->get_events(), fn($event) => $event instanceof records_imported);
        $sink->close();

        $this->assertCount(3, $calls);
        $this->assertSame([2, 2, 1], array_column($calls, 'imported'));
        $this->assertSame([2, 4, 5], array_column($calls, 'nextoffset'));
        $this->assertSame([false, false, true], array_column($calls, 'done'));
        // The rows are only sent back for the preview.
        $this->assertSame([], $calls[0]['validrows']);
        // One log entry per chunk, together they count every imported row.
        $this->assertSame(5, array_sum(array_map(fn($event) => $event->other['itemcount'], $importevents)));

        $this->assertSame(5, $DB->count_records('booking_options'));
        for ($i = 1; $i <= 5; $i++) {
            $this->assertSame(1, $DB->count_records('booking_options', ['identifier' => "chunk{$i}"]));
        }

        // The file is removed with the last chunk: a further call cannot import anything again.
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('importfilenotfound', 'mod_booking'));
        bookingoptionsimporter::process_bookingoptions_csv_chunk($cmid, $prepared['iid'], 0, false, 'j.n.Y H:i:s');
    }

    /**
     * When the time budget is used up, the call stops after the row it is working on.
     */
    public function test_chunk_stops_when_time_is_up(): void {
        global $DB;
        [, $cm] = $this->create_booking_instance();
        $cmid = (int)$cm->id;

        $prepared = bookingoptionsimporter::prepare_bookingoptions_csv_import($this->get_formdata($cmid), $this->get_csv(3));

        // A budget of 0 seconds: one row is always treated, so the import makes progress in any case.
        $chunk = bookingoptionsimporter::process_bookingoptions_csv_chunk($cmid, $prepared['iid'], 0, false, 'j.n.Y H:i:s', 100, 0);

        $this->assertSame(1, $chunk['processed']);
        $this->assertSame(1, $chunk['nextoffset']);
        $this->assertFalse($chunk['done']);
        $this->assertSame(1, $DB->count_records('booking_options'));
    }

    /**
     * A row that cannot be imported is reported with its line and does not stop the other rows.
     */
    public function test_chunk_reports_line_of_failed_row(): void {
        global $DB;
        [, $cm] = $this->create_booking_instance();
        $cmid = (int)$cm->id;

        // Line 3 has no value at all.
        $csv = "text,identifier,maxanswers\n\"Chunk option 1\",chunk1,10\n,,\n\"Chunk option 3\",chunk3,10\n";
        $prepared = bookingoptionsimporter::prepare_bookingoptions_csv_import($this->get_formdata($cmid, true), $csv);
        $this->assertTrue($prepared['preview']);
        $this->assertSame(3, $prepared['total']);

        $chunk = bookingoptionsimporter::process_bookingoptions_csv_chunk($cmid, $prepared['iid'], 0, true, 'j.n.Y H:i:s');

        $this->assertTrue($chunk['done']);
        $this->assertSame(3, $chunk['processed']);
        $this->assertSame(2, $chunk['imported']);
        $this->assertSame([2, 4], array_column($chunk['validrows'], 'linenumber'));
        $this->assertSame(['Chunk option 1', 'chunk1', '10'], $chunk['validrows'][0]['cells']);
        $this->assertSame([3], array_column($chunk['skippedrows'], 'linenumber'));
        $this->assertNotEmpty($chunk['skippedrows'][0]['reason']);
        $this->assertCount(1, $chunk['lineerrors']);
    }

    /**
     * A row that passes the checks but cannot be saved is reported with the line of the file.
     */
    public function test_chunk_reports_line_of_row_that_cannot_be_saved(): void {
        [, $cm] = $this->create_booking_instance();
        $cmid = (int)$cm->id;

        // Both rows book a user who does not exist.
        $csv = "text,identifier,useremail\n"
            . "\"Chunk option 1\",chunk1,nobody@example.invalid\n"
            . "\"Chunk option 2\",chunk2,nobodyelse@example.invalid\n";
        $prepared = bookingoptionsimporter::prepare_bookingoptions_csv_import($this->get_formdata($cmid), $csv);

        $chunk = bookingoptionsimporter::process_bookingoptions_csv_chunk($cmid, $prepared['iid'], 0, false, 'j.n.Y H:i:s');

        $this->assertTrue($chunk['done']);
        $this->assertSame(2, $chunk['processed']);
        $this->assertSame(0, $chunk['imported']);
        $this->assertCount(2, $chunk['generalerrors']);
        $this->assertStringStartsWith('Line 2: ', $chunk['generalerrors'][0]);
        $this->assertStringStartsWith('Line 3: ', $chunk['generalerrors'][1]);
    }

    /**
     * The web service runs the import for a user with the rights of the import page.
     */
    public function test_webservice_imports_chunk(): void {
        global $DB;
        [, $cm] = $this->create_booking_instance();
        $cmid = (int)$cm->id;

        $prepared = bookingoptionsimporter::prepare_bookingoptions_csv_import($this->get_formdata($cmid), $this->get_csv(3));

        $result = import_csv_chunk::execute($cmid, $prepared['iid'], 0, false, 'j.n.Y H:i:s');
        $result = external_api::clean_returnvalue(import_csv_chunk::execute_returns(), $result);

        $this->assertTrue($result['done']);
        $this->assertSame(3, $result['imported']);
        $this->assertSame(3, $result['nextoffset']);
        $this->assertSame(3, $DB->count_records('booking_options'));
    }

    /**
     * A student cannot import through the web service.
     */
    public function test_webservice_requires_capability(): void {
        global $DB;
        [$course, $cm] = $this->create_booking_instance();
        $cmid = (int)$cm->id;

        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);

        try {
            import_csv_chunk::execute($cmid, 1, 0, false, 'j.n.Y H:i:s');
            $this->fail('A student must not be able to import booking options.');
        } catch (required_capability_exception $e) {
            $this->assertSame(0, $DB->count_records('booking_options'));
        }
    }

    /**
     * The stored file belongs to the user who uploaded it: another user cannot import it.
     */
    public function test_webservice_does_not_import_file_of_another_user(): void {
        global $DB;
        [$course, $cm] = $this->create_booking_instance();
        $cmid = (int)$cm->id;

        $prepared = bookingoptionsimporter::prepare_bookingoptions_csv_import($this->get_formdata($cmid), $this->get_csv(3));

        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'manager');
        $this->setUser($teacher);

        try {
            import_csv_chunk::execute($cmid, $prepared['iid'], 0, false, 'j.n.Y H:i:s');
            $this->fail('The file of another user must not be found.');
        } catch (moodle_exception $e) {
            $this->assertSame('importfilenotfound', $e->errorcode);
            $this->assertSame(0, $DB->count_records('booking_options'));
        }
    }
}
