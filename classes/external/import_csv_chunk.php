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
 * This class contains a webservice function related to the Booking Module by Wunderbyte.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace mod_booking\external;

use context_module;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_booking\importer\bookingoptionsimporter;

/**
 * External service: import (or preview) the next rows of an uploaded CSV file with booking options.
 *
 * The import page (mod_booking/csvimport) uploads the file once with the import form and then
 * calls this service until the whole file is treated. Each call is short, so the import of a
 * large file does not depend on the time limits of PHP, the web server or a proxy.
 *
 * @package   mod_booking
 * @copyright 2026 Wunderbyte GmbH {@link http://www.wunderbyte.at}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_csv_chunk extends external_api {
    /**
     * Parameter description.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'course module id of the booking instance'),
            'iid' => new external_value(PARAM_INT, 'import id of the uploaded file, returned by the import form'),
            'offset' => new external_value(PARAM_INT, 'number of data rows that were already treated'),
            'preview' => new external_value(PARAM_BOOL, 'true for a dry run that saves nothing'),
            'dateparseformat' => new external_value(PARAM_NOTAGS, 'date format of the file'),
        ]);
    }

    /**
     * Treat the next rows of the file.
     *
     * @param int $cmid course module id of the booking instance
     * @param int $iid import id of the uploaded file, returned by the import form
     * @param int $offset number of data rows that were already treated
     * @param bool $preview true for a dry run that saves nothing
     * @param string $dateparseformat date format of the file
     * @return array see execute_returns()
     */
    public static function execute(int $cmid, int $iid, int $offset, bool $preview, string $dateparseformat): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'iid' => $iid,
            'offset' => $offset,
            'preview' => $preview,
            'dateparseformat' => $dateparseformat,
        ]);

        $context = context_module::instance($params['cmid']);
        self::validate_context($context);
        // The same rights as the import page (importoptions.php) and the import form.
        require_capability('mod/booking:importoptions', $context);
        require_capability('mod/booking:updatebooking', $context);

        return bookingoptionsimporter::process_bookingoptions_csv_chunk(
            $params['cmid'],
            $params['iid'],
            max(0, $params['offset']),
            $params['preview'],
            $params['dateparseformat']
        );
    }

    /**
     * Return value description.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        $cells = new external_multiple_structure(
            new external_value(PARAM_RAW, 'value of one cell'),
            'cells of the row in the order of the columns of the file'
        );

        return new external_single_structure([
            'done' => new external_value(PARAM_BOOL, 'true when the end of the file is reached'),
            'nextoffset' => new external_value(PARAM_INT, 'offset for the next call'),
            'processed' => new external_value(PARAM_INT, 'number of rows treated by this call'),
            'imported' => new external_value(PARAM_INT, 'number of rows saved (preview: that would be saved)'),
            'validrows' => new external_multiple_structure(
                new external_single_structure([
                    'linenumber' => new external_value(PARAM_INT, 'line of the file'),
                    'cells' => $cells,
                ]),
                'preview only: rows that would be imported'
            ),
            'skippedrows' => new external_multiple_structure(
                new external_single_structure([
                    'linenumber' => new external_value(PARAM_INT, 'line of the file'),
                    'cells' => $cells,
                    'reason' => new external_value(PARAM_RAW, 'why the row is skipped'),
                ]),
                'preview only: rows that would be skipped'
            ),
            'lineerrors' => new external_multiple_structure(
                new external_value(PARAM_RAW, 'error message, may contain line breaks as HTML'),
                'rows that were not imported because of their values'
            ),
            'generalerrors' => new external_multiple_structure(
                new external_value(PARAM_RAW, 'error message'),
                'rows that could not be saved'
            ),
            'warnings' => new external_multiple_structure(
                new external_value(PARAM_RAW, 'warning, may contain line breaks as HTML'),
                'rows that were imported with a warning'
            ),
        ]);
    }
}
