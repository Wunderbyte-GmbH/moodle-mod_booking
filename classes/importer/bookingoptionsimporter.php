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

namespace mod_booking\importer;

use mod_booking\booking_option;
use mod_booking\import\csvsettings;
use mod_booking\import\fileparser;
use mod_booking\option\fields\json;
use stdClass;

/**
 * Renderable class for the catscalemanagers
 *
 * @package    mod_booking
 * @copyright  2023 Wunderbyte GmbH
 * @author     Georg Maißer, Magdalena Holczik
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bookingoptionsimporter {
    /**
     * Define settings and call fileparser.
     *
     * @param stdClass $data ajaxdata from import form
     * @param string $content
     * @return array
     *
     */
    public static function execute_bookingoptions_csv_import(stdClass $data, string $content) {

        $definedcolumns = self::define_bookingoption_columns();
        $callback = self::get_callbackfunction();

        $settings = self::define_settings(
            $definedcolumns,
            $callback,
            true,
            $data->delimiter_name,
            $data->encoding,
            $data->dateparseformat,
        );

        // Every entry should have this value here.
        $settings->set_columnswithvalues(['cmid' => $data->cmid]);

        $parser = new fileparser($settings);

        return $parser->process_csv_data($content);
    }

    /**
     * First step of the import in chunks: checks the CSV file and keeps it on the server.
     *
     * The import form calls this for the preview and for the import itself. No row is treated here.
     * The page then asks for the rows chunk by chunk (web service mod_booking_import_csv_chunk), so
     * that a large file does not have to be treated within the time limit of a single request.
     *
     * @param stdClass $data ajaxdata from import form
     * @param string $content raw CSV content
     * @return array result of fileparser::prepare_csv_data() plus what the page needs for the chunks
     */
    public static function prepare_bookingoptions_csv_import(stdClass $data, string $content): array {
        $settings = self::define_settings(
            self::define_bookingoption_columns(),
            self::get_callbackfunction(),
            true,
            $data->delimiter_name,
            $data->encoding,
            $data->dateparseformat,
        );

        $parser = new fileparser($settings);
        $result = $parser->prepare_csv_data($content);

        $result['chunked'] = true;
        $result['preview'] = !empty($data->previewmode);
        $result['dateparseformat'] = $data->dateparseformat;
        return $result;
    }

    /**
     * Treats the next rows of a CSV file stored by prepare_bookingoptions_csv_import().
     *
     * Delimiter and encoding are not needed any more: the stored file is already normalised.
     *
     * @param int $cmid course module id of the booking instance
     * @param int $iid import id returned by prepare_bookingoptions_csv_import()
     * @param int $offset number of data rows that were already treated
     * @param bool $preview true for a dry run that saves nothing
     * @param string $dateparseformat date format of the file
     * @param int $maxrows maximum number of rows to treat in this call
     * @param int $maxseconds no further row is started after this number of seconds
     * @return array see fileparser::process_csv_chunk()
     */
    public static function process_bookingoptions_csv_chunk(
        int $cmid,
        int $iid,
        int $offset,
        bool $preview,
        string $dateparseformat,
        int $maxrows = fileparser::CHUNK_MAXROWS,
        int $maxseconds = fileparser::CHUNK_MAXSECONDS
    ): array {
        $settings = self::define_settings(
            self::define_bookingoption_columns(),
            self::get_callbackfunction(),
            true,
            null,
            null,
            $dateparseformat,
        );

        // Every entry should have this value here.
        $settings->set_columnswithvalues(['cmid' => $cmid]);

        $parser = new fileparser($settings);
        return $parser->process_csv_chunk($iid, $offset, $preview, $maxrows, $maxseconds);
    }

    /**
     * Return ajax formdata.
     *
     * Both buttons of the form (preview and upload) only prepare the file, the rows are treated in
     * chunks afterwards. The key previewcallback makes the form show the preview button.
     *
     * @return array formdata for filepicker
     *
     */
    public static function return_ajaxformdata(): array {
        $ajaxformdata = [
            'id' => 'mbo_csv_import_form',
            'settingscallback' => 'mod_booking\\importer\\bookingoptionsimporter::prepare_bookingoptions_csv_import',
            'previewcallback' => 'mod_booking\\importer\\bookingoptionsimporter::prepare_bookingoptions_csv_import',
        ];
        return $ajaxformdata;
    }

    /**
     * Define settings and run fileparser in preview (dry-run) mode without saving any data.
     *
     * @param stdClass $data ajaxdata from import form
     * @param string $content raw CSV content
     * @return array preview data with 'validrows' and 'skippedrows'
     *
     */
    public static function execute_bookingoptions_csv_import_preview(stdClass $data, string $content): array {

        $definedcolumns = self::define_bookingoption_columns();
        $callback = self::get_callbackfunction();

        $settings = self::define_settings(
            $definedcolumns,
            $callback,
            true,
            $data->delimiter_name,
            $data->encoding,
            $data->dateparseformat,
        );

        $settings->set_columnswithvalues(['cmid' => $data->cmid]);

        $parser = new fileparser($settings);

        return $parser->preview_csv_data($content);
    }

    /**
     * Get callback function.
     *
     * @return mixed callbackfunction
     *
     */
    private static function get_callbackfunction() {
        return self::class . '::import_option';
    }

    /**
     * Saves one row of the CSV file as booking option.
     *
     * A column "json" sets the internal json of the option as a whole. Some of its keys need a right
     * of their own, so the column is passed on under another name: the json field class then only
     * takes over the keys the importing user may set, see json::merge_imported_json().
     *
     * @param array $data
     * @return int the id of the booking option
     */
    public static function import_option(array $data): int {
        if (array_key_exists('json', $data)) {
            $data[json::IMPORTEDJSON] = $data['json'];
            unset($data['json']);
        }
        return (int)booking_option::update($data);
    }

    /**
     * Configure and return settings object.
     *
     * @param array $definedcolumns
     * @param string|null $callbackfunction
     * @param bool $acceptunknowncolumns
     * @param string|null $delimiter
     * @param string|null $encoding
     * @param string|null $dateformat
     *
     * @return mixed
     *
     * @return csvsettings
     *
     */
    private static function define_settings(
        array $definedcolumns,
        ?string $callbackfunction = null,
        bool $acceptunknowncolumns = false,
        ?string $delimiter = null,
        ?string $encoding = null,
        ?string $dateformat = null
    ) {

        $settings = new csvsettings($definedcolumns);

        if (!empty($callbackfunction)) {
            $settings->set_callback($callbackfunction);
        }

        if (!empty($acceptunknowncolumns)) {
            $settings->set_acceptunknowncolumns($acceptunknowncolumns);
        }

        if (!empty($delimiter)) {
            $settings->set_delimiter($delimiter);
        }
        if (!empty($encoding)) {
            $settings->set_encoding($encoding);
        }
        if (!empty($dateformat)) {
            $settings->set_dateformat($dateformat);
        }

        return $settings;
    }

    /**
     * Define settings for csv import form.
     *
     * @return array
     *
     */
    private static function define_bookingoption_columns() {

        $columnssequential = [
            [
                'name' => 'identifier',
                'mandatory' => false,
                'format' => PARAM_TEXT,
                'importinstruction' => get_string('importidentifier', 'mod_booking'),
            ],
            [
                'name' => 'titleprefix',
                'mandatory' => false,
                'format' => PARAM_TEXT,
                'importinstruction' => get_string('importtileprefix', 'mod_booking'),
            ],
            [
                'name' => 'title',
                'mandatory' => false,
                'format' => PARAM_TEXT,
                'importinstruction' => get_string('importtitle', 'mod_booking'),
            ],
            [
                'name' => 'text',
                'mandatory' => false,
                'format' => PARAM_TEXT,
                'importinstruction' => get_string('importtext', 'mod_booking'),
            ],
            [
                'name' => 'location',
                'mandatory' => false,
                'format' => PARAM_TEXT,
                'importinstruction' => get_string('importlocation', 'mod_booking'),
            ],
             [
                'name' => 'institution',
                'mandatory' => false,
                'format' => PARAM_TEXT,
                'importinstruction' => get_string('importlocation', 'mod_booking'),
            ],
             [
                'name' => 'address',
                'mandatory' => false,
                'format' => PARAM_TEXT,
                'defaultvalue' => '',
                'importinstruction' => get_string('importlocation', 'mod_booking'),
            ],
            [
                'name' => 'maxanswers',
                'mandatory' => false,
                'type' => PARAM_INT,
                'importinstruction' => get_string('importmaxanswers', 'mod_booking'),
            ],
            [
                'name' => 'maxoverbooking',
                'mandatory' => false,
                'type' => PARAM_INT,
                'importinstruction' => get_string('importmaxoverbooking', 'mod_booking'),
            ],
            [
                'name' => 'coursenumber',
                'mandatory' => false,
                'type' => PARAM_INT,
                'importinstruction' => get_string('importcoursenumber', 'mod_booking'),
            ],
            [
                'name' => 'courseshortname',
                'mandatory' => false,
                'type' => PARAM_ALPHANUM,
                'importinstruction' => get_string('importcourseshortname', 'mod_booking'),
            ],
            [
                'name' => 'addtocalendar',
                'mandatory' => false,
                'type' => PARAM_INT,
                'importinstruction' => get_string('importaddtocalendar', 'mod_booking'),
            ],
            [
                'name' => 'dayofweek',
                'mandatory' => false,
                'type' => PARAM_TEXT,
                'importinstruction' => get_string('importdayofweek', 'mod_booking'),
            ],
            [
                'name' => 'dayofweektime',
                'mandatory' => false,
                'type' => PARAM_TEXT,
                'importinstruction' => get_string('importdayofweektime', 'mod_booking'),
            ],
            [
                'name' => 'dayofweekstarttime',
                'mandatory' => false,
                'type' => PARAM_TEXT,
                'importinstruction' => get_string('importdayofweekstarttime', 'mod_booking'),
            ],
            [
                'name' => 'dayofweekendtime',
                'mandatory' => false,
                'type' => PARAM_TEXT,
                'importinstruction' => get_string('importdayofweekendtime', 'mod_booking'),
            ],
            [
                'name' => 'description',
                'mandatory' => false,
                'type' => PARAM_TEXT,
                'importinstruction' => get_string('importdescription', 'mod_booking'),
            ],
            [
                'name' => 'default', // Price of default category.
                'mandatory' => false,
                'type' => PARAM_FLOAT,
                'importinstruction' => get_string('importdefault', 'mod_booking'),
            ],
            [
                'name' => 'teacheremail', // Price of default category.
                'mandatory' => false,
                'type' => PARAM_EMAIL,
                'importinstruction' => get_string('importteacheremail', 'mod_booking'),
            ],
            [
                'name' => 'useremail', // Price of default category.
                'mandatory' => false,
                'type' => PARAM_EMAIL,
                'importinstruction' => get_string('importuseremail', 'mod_booking'),
            ],
            [
                'name' => 'coursestarttime',
                'mandatory' => false,
                'type' => PARAM_TEXT,
                'importinstruction' => "coursestarttime",
            ],
            [
                'name' => 'courseendtime',
                'mandatory' => false,
                'type' => PARAM_TEXT,
                'importinstruction' => "courseendtime",
            ],
            [
                'name' => 'completed',
                'mandatory' => false,
                'type' => PARAM_INT,
                'importinstructions' => "completed",
            ],
        ];
        return $columnssequential;
    }

    /**
     * Export columns for template.
     *
     * @return mixed
     *
     */
    public static function export_columns_for_template() {
        return self::define_bookingoption_columns();
    }
}
