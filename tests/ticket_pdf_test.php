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
 * Tests for the ticket PDF renderer.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

use mod_booking\local\ticket\ticket_pdf;
use mod_booking\local\ticket\ticket_template_installer;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/booking/lib.php');

/**
 * Test that a ticket PDF can be rendered without ever creating a tool_certificate issue.
 *
 * @package mod_booking
 * @copyright 2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \mod_booking\local\ticket\ticket_pdf
 * @covers \mod_booking\local\ticket\ticket_template_installer
 */
final class ticket_pdf_test extends \advanced_testcase {
    /**
     * Build a template carrying one of each element type the renderer has to handle.
     *
     * @return int The template id.
     */
    protected function create_template(): int {
        $generator = $this->getDataGenerator()->get_plugin_generator('tool_certificate');
        $template = $generator->create_template((object) ['name' => 'Ticket render test']);
        $pageid = $generator->create_page($template)->get_id();

        // Delegated unchanged to the element classes. Note that each element type expects its own
        // form field name here, not the raw data column.
        $generator->create_element($pageid, 'text', ['text' => 'TICKET', 'name' => 'Title']);
        $generator->create_element($pageid, 'userfield', ['userfield' => 'fullname', 'name' => 'Holder']);
        // Intercepted by ticket_pdf: no customfield data exists for a ticket.
        $generator->create_element(
            $pageid,
            'program',
            ['display' => 'bookingoptionname', 'name' => 'Option']
        );
        // Intercepted by ticket_pdf: must encode mod_booking's own verification URL.
        $generator->create_element($pageid, 'code', ['display' => 4, 'width' => 30, 'name' => 'QR']);

        return (int) $template->get_id();
    }

    /**
     * A ticket renders to a valid PDF without touching tool_certificate_issues or customfield data.
     */
    public function test_render_produces_pdf_without_issue(): void {
        global $DB;

        $this->resetAfterTest(true);
        $this->setAdminUser();

        $templateid = $this->create_template();
        $user = $this->getDataGenerator()->create_user();

        $issuesbefore = $DB->count_records('tool_certificate_issues');
        $customfieldsbefore = $DB->count_records('customfield_data');

        $ticket = (object) [
            'id' => 1,
            'optionid' => 1,
            'userid' => $user->id,
            'templateid' => $templateid,
            'code' => 'ABCDEFGH12345678',
            'status' => 'valid',
            'timecreated' => time(),
        ];
        $data = [
            'bookingoptionname' => 'Wunderbyte Sommerfest',
            'sessions' => '01.08.2026 18:00',
            'location' => 'Vienna',
        ];

        $pdf = ticket_pdf::render($templateid, $ticket, $user, $data);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf), 'The rendered PDF looks suspiciously small.');

        $this->assertEquals(
            $issuesbefore,
            $DB->count_records('tool_certificate_issues'),
            'Rendering a ticket must not create a certificate issue.'
        );
        $this->assertEquals(
            $customfieldsbefore,
            $DB->count_records('customfield_data'),
            'Rendering a ticket must not write customfield data.'
        );

        // The program element really takes its value from the data snapshot. Look for the text in
        // the page content. Comparing the sizes of the two documents does not work: the size of a
        // PDF changes from run to run (compression, font subsets, document id).
        $name = $data['bookingoptionname'];
        $this->assertTrue(
            $this->pdf_contains_text($pdf, $name),
            'The program element intercept did not put the booking option name on the ticket.'
        );
        // Control: the element delegated to tool_certificate is found the same way.
        $this->assertTrue($this->pdf_contains_text($pdf, 'TICKET'));

        // Without the value in the snapshot the element stays empty, the rest still renders.
        $empty = ticket_pdf::render($templateid, $ticket, $user, []);
        $this->assertStringStartsWith('%PDF', $empty);
        $this->assertFalse($this->pdf_contains_text($empty, $name));
        $this->assertTrue($this->pdf_contains_text($empty, 'TICKET'));
    }

    /**
     * Check whether a text was written on a page of a PDF generated by TCPDF.
     *
     * TCPDF compresses the content streams and writes text of unicode fonts as UTF-16BE, so the
     * text cannot be found in the raw document. Only use needles of ASCII letters, digits and
     * spaces: other characters can contain bytes that TCPDF escapes in the stream.
     *
     * @param string $pdf The PDF document.
     * @param string $needle The text to look for.
     * @return bool
     */
    protected function pdf_contains_text(string $pdf, string $needle): bool {
        // TCPDF frames every stream as "stream\n<data>\nendstream". Do not accept an optional \r:
        // compressed data can end in 0x0D, which the pattern would cut off, so gzuncompress fails.
        preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $matches);
        $this->assertNotEmpty($matches[1], 'The PDF has no content streams.');

        $needle = mb_convert_encoding($needle, 'UTF-16BE', 'UTF-8');
        foreach ($matches[1] as $stream) {
            // Streams that are not compressed (or not with zlib) are searched as they are.
            $content = @gzuncompress($stream);
            if (str_contains($content === false ? $stream : $content, $needle)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The helper finds the text in a compressed stream whose last byte is a carriage return.
     *
     * Regression test for a flaky failure of test_render_produces_pdf_without_issue: the pattern
     * of the helper took an optional \r before "\nendstream" away from the stream, so the stream
     * could not be uncompressed and the text was not found.
     */
    public function test_pdf_contains_text_in_stream_ending_with_carriage_return(): void {
        $name = 'Wunderbyte Sommerfest';
        $text = mb_convert_encoding($name, 'UTF-16BE', 'UTF-8');

        // A zlib stream ends with the Adler-32 checksum of the uncompressed data, and the last byte
        // of it is (1 + sum of all bytes) modulo 256 for short data. Every added "A" (65, an odd
        // number) changes it, so all 256 values are reached within 256 steps.
        $padding = '';
        do {
            $padding .= 'A';
            $stream = gzcompress($text . $padding);
        } while (!str_ends_with($stream, "\r") && strlen($padding) < 256);
        $this->assertStringEndsWith("\r", $stream, 'The test could not build a stream that ends with \r.');

        // Framed like TCPDF does it.
        $pdf = "%PDF-1.7\n1 0 obj\n<< /Filter /FlateDecode /Length " . strlen($stream) . " >>\n"
            . "stream\n" . $stream . "\nendstream\nendobj\n%%EOF";

        $this->assertTrue($this->pdf_contains_text($pdf, $name));
        $this->assertFalse($this->pdf_contains_text($pdf, 'Winterfest'));
    }

    /**
     * An unknown template id yields an empty string instead of an exception.
     */
    public function test_render_with_missing_template_is_safe(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $user = $this->getDataGenerator()->create_user();
        $ticket = (object) [
            'id' => 1, 'optionid' => 1, 'userid' => $user->id,
            'templateid' => 0, 'code' => 'ABCDEFGH12345678', 'timecreated' => time(),
        ];

        $this->assertSame('', ticket_pdf::render(0, $ticket, $user, []));
        $this->assertSame('', ticket_pdf::render(99999, $ticket, $user, []));
    }

    /**
     * The fake issue only carries the properties the shipped element classes read.
     */
    public function test_build_fake_issue(): void {
        $this->resetAfterTest(true);

        $ticket = (object) [
            'id' => 7, 'userid' => 42, 'templateid' => 3,
            'code' => 'ABCDEFGH12345678', 'timecreated' => 1000,
        ];
        $issue = ticket_pdf::build_fake_issue($ticket, ['courseid' => 9]);

        // Zero, so nothing can ever look up customfield data by this id.
        $this->assertSame(0, $issue->id);
        $this->assertSame(42, $issue->userid);
        $this->assertSame('ABCDEFGH12345678', $issue->code);
        $this->assertSame(1000, $issue->timecreated);
        $this->assertSame(0, $issue->expires);
        $this->assertSame(9, $issue->courseid);
        $this->assertSame('mod_booking', $issue->component);
    }

    /**
     * The shipped ticket template installs once and is idempotent.
     */
    public function test_shipped_template_installer_is_idempotent(): void {
        global $DB;

        $this->resetAfterTest(true);
        $this->setAdminUser();

        $this->assertFalse(ticket_template_installer::is_installed());

        $templateid = ticket_template_installer::ensure_installed();
        $this->assertGreaterThan(0, $templateid);
        $this->assertTrue(ticket_template_installer::is_installed());

        // The template has a page with elements, including the intercepted QR code.
        $pages = \tool_certificate\template::instance($templateid)->get_pages();
        $this->assertCount(1, $pages);
        $elements = reset($pages)->get_elements();
        $this->assertNotEmpty($elements);
        $types = array_map(fn($element) => $element->get_element(), $elements);
        $this->assertContains('code', $types);
        $this->assertContains('program', $types);
        $this->assertContains('userfield', $types);

        // Calling it again returns the same template, it does not create a second one.
        $this->assertEquals($templateid, ticket_template_installer::ensure_installed());
        $this->assertEquals(
            1,
            $DB->count_records('tool_certificate_templates', ['name' => ticket_template_installer::get_template_name()])
        );
    }
}
