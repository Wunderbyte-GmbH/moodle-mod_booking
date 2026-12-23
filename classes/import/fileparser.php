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
 * Class fileparser.
 *
 * @package    mod_booking
 * @copyright  2023 Wunderbyte GmbH <georg.maisser@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking\import;

use core_php_time_limit;
use csv_import_reader;
use DateTime;
use Exception;
use html_writer;
use mod_booking\event\records_imported;
use mod_booking\event\testitem_imported;
use moodle_exception;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . "/csvlib.class.php");

/**
 * Fileparser for import.
 *
 * @package    mod_booking
 * @copyright  2023 Wunderbyte GmbH <georg.maisser@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fileparser {
    /**
     * @var int Maximum number of rows one call of process_csv_chunk() treats.
     */
    public const CHUNK_MAXROWS = 100;

    /**
     * @var int Seconds after which process_csv_chunk() starts no further row.
     */
    public const CHUNK_MAXSECONDS = 10;

    /**
     * @var string
     */
    protected $pluginname = "mod_booking";

    /**
     * @var string
     */
    protected $delimiter = 'comma';

    /**
     * @var string
     */
    protected $enclosure = '';

    /**
     * @var string
     */
    protected $encoding = 'UTF-8';

    /**
     * @var array of column names
     */
    protected $columns = [];

    /**
     * @var array of fieldnames imported from csv
     */
    protected $fieldnames = [];

    /**
     * @var array with errors one per line
     * Error will break the import of this record
     */
    protected $csverrors = [];

    /**
     * @var array with warnings one per line
     * Import of record
     */
    protected $csvwarnings = [];

    /**
     * @var object
     */
    protected $settings = null;

    /**
     * @var array error message
     */
    protected $errors = [];

    /**
     * @var array of fieldnames from other db tables
     */
    protected $additionalfields = [];

    /**
     * @var array of objects
     */
    protected $customfields = [];

    /**
     * @var object of strings
     */
    protected $requirements;

    /**
     * @var string columnname
     */
    public $uniquekey;

    /**
     * @var array of objects
     */
    protected $records = [];

    /**
     * @var bool acceptunknowncolumns
     */
    protected $acceptunknowncolumns = false;

    /**
     * Instantioate attributes.
     *
     * @param mixed $settings
     *
     */
    public function __construct($settings) {
        // Optional: switch on type of settings object -> process data according to type (csv, ...).
        $this->apply_settings($settings);
    }

    /**
     * Validate and apply settings
     *
     * @param mixed $settings
     *
     * @return bool|void
     *
     */
    private function apply_settings($settings) {
        global $DB;
        $this->settings = $settings;

        if (!empty($this->settings->columns)) {
            $this->columns = $this->settings->columns;
        } else {
            $this->errors[] = get_string('nolabels', 'mod_booking');
            return false;
        }

        $this->delimiter = !empty($this->settings->delimiter) ? $this->settings->delimiter : 'comma';
        $this->enclosure = !empty($this->settings->enclosure) ? $this->settings->enclosure : '"';
        $this->encoding = !empty($this->settings->encoding) ? $this->settings->encoding : 'utf-8';
        $this->acceptunknowncolumns = !empty($this->settings->acceptunknowncolumns) ? $this->settings->acceptunknowncolumns : false;
    }

    /**
     * Imports content and compares to settings.
     *
     * Returns array of records, associative if first column is defined mandatory and unique,
     * otherwise sequential. Line errors might have happend.
     *
     * @param mixed $content
     * @return array
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function process_csv_data($content) {
        // The whole file is treated in this one request: do not stop at the default time limit of PHP.
        core_php_time_limit::raise();
        $data = [];
        $iid = csv_import_reader::get_new_iid($this->pluginname);
        if (empty($iid)) {
            $this->errors[] = "Could not get new import id.";
        }
        $cir = new csv_import_reader($iid, $this->pluginname);

        // TODO MDL-00000: Check if delimiter, enclosure and encoding is correctly set.
        // In $content, is the delimiter set?
        $readcount = $cir->load_csv_content($content, $this->encoding, $this->delimiter, null, $this->enclosure);

        if (empty($readcount)) {
            $this->errors[] = $cir->get_error();
            return $this->exit_and_return_records($cir);
        }

        $fieldnames = $cir->get_columns();
        // Csv column headers.
        if ($fieldnames == false) {
            $this->errors[] = $cir->get_error();
            $this->errors[] = get_string('checkdelimiteroremptycontent', 'mod_booking');
            return $this->exit_and_return_records($cir);
        }
        $this->fieldnames = $fieldnames;
        if (!empty($this->validate_fieldnames())) {
            $this->errors[] = $this->validate_fieldnames();
            return $this->exit_and_return_records($cir);
        }

        // Check if first column is set mandatory and unique.
        // If unique column existis -> key.
        $firstcolumn = $this->fieldnames[0];
        if (
            $this->get_param_value($firstcolumn, 'mandatory') == true
            && $this->get_param_value($firstcolumn, 'unique') == true
        ) {
            $this->uniquekey = $firstcolumn;
        }

        $cir->init();
        $this->records = [];
        while ($line = $cir->next()) {
            $csvrecord = array_combine($fieldnames, $line);

            // Add static values from settings.
            foreach ($this->settings->columnswithvalues as $key => $value) {
                $csvrecord[$key] = $value;
            }
            // We treat each line, if validation is successfull.
            if ($this->validate_data($csvrecord, $line)) {
                $data = [];
                foreach ($csvrecord as $columnname => $value) {
                    $data[$columnname] = $value;
                }

                // Add the dateformat from settings to data so it can be used in date parsing.
                if (!empty($this->settings->dateformat)) {
                    $data['dateparseformat'] = $this->settings->dateformat;
                }

                // Execute the callback. If this doesn't work, don't treat the record.
                $callbackresponse = $this->execute_callback($data);
                if ($callbackresponse['success'] == 0) {
                    $this->errors[] = $callbackresponse['message'];
                    continue;
                } else if ($callbackresponse['success'] == 2) {
                    $this->csvwarnings[] = $callbackresponse['message'];
                    unset($callbackresponse['message']);
                }
                $this->records['callbackresponse'] = $callbackresponse;

                if (isset($this->uniquekey)) {
                    // With unique key set, we build an associative array.
                    if (!isset($this->records[$firstcolumn])) {
                        $this->records[$firstcolumn] = [];
                    }
                    $this->records[$firstcolumn][$csvrecord[$firstcolumn]] = $data;
                } else {
                    // Without unique key, we build a sequential array.
                    array_push($this->records, $data);
                }
            }
        }
        return $this->exit_and_return_records($cir);
    }

    /**
     * Parses and validates CSV content in preview (dry-run) mode.
     *
     * Returns structured data showing which rows would be imported and which would be skipped.
     *
     * In preview mode, the real callback is executed in a delegated transaction that is
     * always rolled back to prevent any DB changes.
     *
     * @param mixed $content raw CSV content
     * @return array
     */
    public function preview_csv_data($content): array {
        // The whole file is treated in this one request: do not stop at the default time limit of PHP.
        core_php_time_limit::raise();
        $iid = csv_import_reader::get_new_iid($this->pluginname);
        if (empty($iid)) {
            $this->errors[] = "Could not get new import id.";
        }
        $cir = new csv_import_reader($iid, $this->pluginname);

        $readcount = $cir->load_csv_content($content, $this->encoding, $this->delimiter, null, $this->enclosure);

        if (empty($readcount)) {
            $this->errors[] = $cir->get_error();
            return $this->exit_preview_records($cir, [], []);
        }

        $fieldnames = $cir->get_columns();
        if ($fieldnames == false) {
            $this->errors[] = $cir->get_error();
            $this->errors[] = get_string('checkdelimiteroremptycontent', 'mod_booking');
            return $this->exit_preview_records($cir, [], []);
        }
        $this->fieldnames = $fieldnames;

        if (!empty($this->validate_fieldnames())) {
            $this->errors[] = $this->validate_fieldnames();
            return $this->exit_preview_records($cir, [], []);
        }

        $validrows = [];
        $skippedrows = [];
        $linenumber = 2; // Line 1 is the header row.

        $cir->init();
        while ($line = $cir->next()) {
            $csvrecord = array_combine($fieldnames, $line);

            // Add static values from settings.
            foreach ($this->settings->columnswithvalues as $key => $value) {
                $csvrecord[$key] = $value;
            }

            // Only keep original CSV columns for display (exclude server-injected values).
            $displayrecord = array_intersect_key($csvrecord, array_flip($fieldnames));

            $errorsbefore = count($this->csverrors);
            if (!$this->validate_data($csvrecord, $line)) {
                $reason = '';
                if (count($this->csverrors) > $errorsbefore) {
                    $reason = strip_tags(implode(' ', array_slice($this->csverrors, $errorsbefore)));
                }
                $skippedrows[] = ['linenumber' => $linenumber, 'data' => $displayrecord, 'reason' => $reason];
                $linenumber++;
                continue;
            }

            $data = [];
            foreach ($csvrecord as $columnname => $value) {
                $data[$columnname] = $value;
            }

            // Add the dateformat from settings to data so it can be used in date parsing.
            if (!empty($this->settings->dateformat)) {
                $data['dateparseformat'] = $this->settings->dateformat;
            }

            $callbackresponse = $this->execute_callback($data, true);
            if ($callbackresponse['success'] == 0) {
                $skippedrows[] = [
                    'linenumber' => $linenumber,
                    'data' => $displayrecord,
                    'reason' => $callbackresponse['message'],
                ];
            } else {
                $validrows[] = ['linenumber' => $linenumber, 'data' => $displayrecord];
            }
            $linenumber++;
        }

        return $this->exit_preview_records($cir, $validrows, $skippedrows);
    }

    /**
     * First step of an import in chunks: parses the CSV content, checks its columns and keeps it on the server.
     *
     * No row is treated here. csv_import_reader stores the parsed content in a temporary file of the
     * current user. The returned import id (iid) leads back to this file, so that the rows can be
     * treated by several short requests, see process_csv_chunk().
     *
     * @param string $content raw CSV content
     * @return array with the keys success (1 or 0), iid, total (number of data rows), columns and errors
     */
    public function prepare_csv_data(string $content): array {
        $result = [
            'success' => 0,
            'iid' => 0,
            'total' => 0,
            'columns' => [],
            'errors' => [],
        ];

        $iid = csv_import_reader::get_new_iid($this->pluginname);
        $cir = new csv_import_reader($iid, $this->pluginname);
        $readcount = $cir->load_csv_content($content, $this->encoding, $this->delimiter, null, $this->enclosure);

        if (empty($readcount)) {
            $this->errors[] = $cir->get_error();
        } else if (($fieldnames = $cir->get_columns()) == false) {
            $this->errors[] = $cir->get_error();
            $this->errors[] = get_string('checkdelimiteroremptycontent', 'mod_booking');
        } else {
            $this->fieldnames = $fieldnames;
            $fieldnameerror = $this->validate_fieldnames();
            if (!empty($fieldnameerror)) {
                $this->errors[] = $fieldnameerror;
            }
        }

        if ($this->errors !== []) {
            // Nothing will be imported from this file, so it is not kept.
            $cir->cleanup();
            $cir->close();
            $result['errors']['generalerrors'] = $this->errors;
            return $result;
        }

        $cir->close();
        $result['success'] = 1;
        $result['iid'] = (int)$iid;
        // The first line holds the column names.
        $result['total'] = $readcount - 1;
        $result['columns'] = $this->fieldnames;
        return $result;
    }

    /**
     * Treats the next rows of a CSV file that was stored with prepare_csv_data().
     *
     * Starts at the data row $offset (0 is the first row after the column names) and stops when the
     * file ends, after $maxrows rows or when $maxseconds have passed, whatever comes first. The caller
     * goes on with the returned nextoffset until done is true. Then the temporary file is removed.
     *
     * Every row is saved on its own, there is no transaction around the chunk: a request that fails
     * leaves the rows before it imported.
     *
     * @param int $iid import id returned by prepare_csv_data()
     * @param int $offset number of data rows to skip
     * @param bool $preview true to roll back every row after it was saved (dry run)
     * @param int $maxrows maximum number of rows to treat in this call
     * @param int $maxseconds no further row is started after this number of seconds
     * @return array with the keys done, nextoffset, processed, imported, validrows, skippedrows,
     *               lineerrors, generalerrors and warnings
     */
    public function process_csv_chunk(
        int $iid,
        int $offset,
        bool $preview = false,
        int $maxrows = self::CHUNK_MAXROWS,
        int $maxseconds = self::CHUNK_MAXSECONDS
    ): array {
        // A single row can be slow (recurring options, mails). The time budget only decides whether
        // another row is started, so the limit of PHP has to leave room for the last one.
        core_php_time_limit::raise($maxseconds + 300);

        $cir = new csv_import_reader($iid, $this->pluginname);
        $fieldnames = $cir->get_columns();
        if ($fieldnames == false) {
            // The file is gone (already finished, cleaned up) or belongs to another user.
            throw new moodle_exception('importfilenotfound', 'mod_booking');
        }
        $this->fieldnames = $fieldnames;

        $cir->init();
        for ($i = 0; $i < $offset; $i++) {
            if ($cir->next() === false) {
                break;
            }
        }

        $validrows = [];
        $skippedrows = [];
        $processed = 0;
        $imported = 0;
        $done = true;
        // Real time on purpose: the budget protects the request, it has nothing to do with a mocked clock.
        $starttime = microtime(true);

        while ($line = $cir->next()) {
            if ($processed >= $maxrows || ($processed > 0 && (microtime(true) - $starttime) >= $maxseconds)) {
                // This row is read again by the next call, because the calls work with offsets.
                $done = false;
                break;
            }

            // Line 1 of the file holds the column names.
            $linenumber = $offset + $processed + 2;
            $processed++;

            $csvrecord = array_combine($fieldnames, $line);
            // Only the columns of the file are shown in the preview, not the values added by the server.
            $cells = array_map(fn($value) => (string)$value, array_values($line));

            // Add static values from settings.
            foreach ($this->settings->columnswithvalues as $key => $value) {
                $csvrecord[$key] = $value;
            }

            $errorsbefore = count($this->csverrors);
            if (!$this->validate_data($csvrecord, $line)) {
                $reason = strip_tags(implode(' ', array_slice($this->csverrors, $errorsbefore)));
                $skippedrows[] = ['linenumber' => $linenumber, 'cells' => $cells, 'reason' => $reason];
                continue;
            }

            $data = $csvrecord;
            // Add the dateformat from settings to data so it can be used in date parsing.
            if (!empty($this->settings->dateformat)) {
                $data['dateparseformat'] = $this->settings->dateformat;
            }

            $callbackresponse = $this->execute_callback($data, $preview);
            if ($callbackresponse['success'] == 0) {
                $skippedrows[] = [
                    'linenumber' => $linenumber,
                    'cells' => $cells,
                    'reason' => $callbackresponse['message'],
                ];
                // The message of the exception alone does not tell which of many rows failed.
                $this->errors[] = get_string(
                    'importlineerror',
                    'mod_booking',
                    (object)['line' => $linenumber, 'message' => $callbackresponse['message']]
                );
                continue;
            }

            $imported++;
            $validrows[] = ['linenumber' => $linenumber, 'cells' => $cells];
        }

        if ($done) {
            // Only the file of this import: the user might run another import in a second tab.
            $cir->cleanup();
        }
        $cir->close();

        if (!$preview && $imported > 0) {
            $this->trigger_records_imported_event($imported);
        }

        return [
            'done' => $done,
            'nextoffset' => $offset + $processed,
            'processed' => $processed,
            'imported' => $imported,
            // The rows themselves are only needed to show the preview.
            'validrows' => $preview ? $validrows : [],
            'skippedrows' => $preview ? $skippedrows : [],
            'lineerrors' => $this->csverrors,
            'generalerrors' => $this->errors,
            'warnings' => $this->csvwarnings,
        ];
    }

    /**
     * Build and return the preview result array.
     *
     * @param object $cir csv_import_reader instance
     * @param array $validrows rows that passed validation
     * @param array $skippedrows rows that failed validation, each with 'data' and 'reason'
     * @return array
     */
    private function exit_preview_records(object $cir, array $validrows, array $skippedrows): array {
        $cir->cleanup(true);
        $cir->close();

        $result = [
            'preview' => true,
            'columns' => $this->fieldnames,
            'validrows' => $validrows,
            'skippedrows' => $skippedrows,
            'success' => empty($this->errors) ? 1 : 0,
            'errors' => [],
        ];

        if ($this->errors !== []) {
            $result['errors']['generalerrors'] = $this->errors;
        }
        if ($this->csverrors !== []) {
            $result['errors']['lineerrors'] = $this->csverrors;
        }

        return $result;
    }

    /**
     * Exit and return
     *
     * @param object $cir
     *
     * @return array
     */
    private function exit_and_return_records(object $cir) {

        // Collecting errors, warnings and general successinformation for $this->records.
        $this->checksuccess();
        $cir->cleanup(true);
        $cir->close();
        return $this->records;
    }


    /**
     * Executes callback
     *
     * @param array $data
     * @param bool $rollbackaftercallback true to always rollback DB changes after callback
     *
     * @return array
     */
    private function execute_callback(array $data, bool $rollbackaftercallback = false) {
        global $DB;

        if (!$callback = $this->settings->callback) {
            throw new moodle_exception('callbackfunctionnotdefined', 'mod_booking');
        };

        $rollbackmarker = '__mod_booking_import_preview_rollback__';
        $observerstate = null;

        try {
            if ($rollbackaftercallback) {
                // Deactivate observers for Preview.
                $observerstate = $this->suspend_event_observers();
                $transaction = $DB->start_delegated_transaction();
                $callback($data);
                // Force rollback after a successful callback in preview mode.
                $transaction->rollback(new Exception($rollbackmarker));
            } else {
                $callback($data);
            }

            $result = ['success' => 1, 'message' => ''];
            if ($result['success'] != 1 && $result['success'] != 2) {
                return [
                    'success' => 0,
                    'message' => $result['message'],
                ];
            } else {
                return [
                    'success' => $result['success'],
                    'message' => $result['message'],
                ];
            }
        } catch (Exception $e) {
            if ($rollbackaftercallback && $e->getMessage() === $rollbackmarker) {
                return [
                    'success' => 1,
                    'message' => '',
                ];
            }
            return [
                'success' => 0,
                'message' => $e->getMessage(),
            ];
        } finally {
            if ($observerstate !== null) {
                $this->restore_event_observers($observerstate);
            }
        }
    }

    /**
     * Temporarily suspend event observers for preview callback execution.
     *
     * @return array observer manager state to be restored
     */
    private function suspend_event_observers(): array {
        $managerreflection = new \ReflectionClass(\core\event\manager::class);

        $allobserversproperty = $managerreflection->getProperty('allobservers');
        $allobserversproperty->setAccessible(true);

        $bufferproperty = $managerreflection->getProperty('buffer');
        $bufferproperty->setAccessible(true);

        $extbufferproperty = $managerreflection->getProperty('extbuffer');
        $extbufferproperty->setAccessible(true);

        $state = [
            'allobservers' => $allobserversproperty->getValue(),
            'buffer' => $bufferproperty->getValue(),
            'extbuffer' => $extbufferproperty->getValue(),
        ];

        // Keep callback logic execution, but prevent observer side effects during preview.
        $allobserversproperty->setValue(null, []);
        $bufferproperty->setValue(null, []);
        $extbufferproperty->setValue(null, []);

        return $state;
    }

    /**
     * Restore event observer manager state after preview callback execution.
     *
     * @param array $state state returned by suspend_event_observers
     * @return void
     */
    private function restore_event_observers(array $state): void {
        $managerreflection = new \ReflectionClass(\core\event\manager::class);

        $allobserversproperty = $managerreflection->getProperty('allobservers');
        $allobserversproperty->setAccessible(true);

        $bufferproperty = $managerreflection->getProperty('buffer');
        $bufferproperty->setAccessible(true);

        $extbufferproperty = $managerreflection->getProperty('extbuffer');
        $extbufferproperty->setAccessible(true);

        $allobserversproperty->setValue(null, $state['allobservers']);
        $bufferproperty->setValue(null, $state['buffer']);
        $extbufferproperty->setValue(null, $state['extbuffer']);
    }

    /**
     * Collecting errors, warnings and general successinformation.
     *
     * @return void
     *
     */
    private function checksuccess() {
        if ($this->records !== []) {
            $this->records['numberofsuccessfullyupdatedrecords'] = count($this->records) - 1;
            // If data was parsed successfully, return 1, else return 0.
            $this->records['success'] = 1;
            $this->trigger_records_imported_event($this->records['numberofsuccessfullyupdatedrecords']);
        } else {
            $this->records['success'] = 0;
        }

        $this->records['errors'] = [];

        if ($this->errors !== []) {
            $this->records['errors']['generalerrors'] = $this->errors;
        }
        if ($this->csverrors !== []) {
            // Lines with error will not be imported.
            $this->records['errors']['lineerrors'] = $this->csverrors;
        }
        if ($this->csvwarnings !== []) {
            // Lines with warning are imported.
            $this->records['errors']['warnings'] = $this->csvwarnings;
        }
    }

    /**
     * Validate each records by comparing to settings.
     *
     * @param array $csvrecord
     * @param array $line
     */
    private function validate_data($csvrecord, $line) {
        // Validate data.

        // We want to have at least one column with data, even when nothing is mandatory.
        $foundvalues = array_filter($line, fn($a) => !empty($a));
        if (empty($foundvalues)) {
            $this->add_csverror("No data was found in this record", implode(', ', $line));
            return false;
        }

        foreach ($csvrecord as $column => $value) {
            // Value "0" counts as value and returns valueisset true.
            !$valueisset = (("" !== $value) && (null !== $value)) ? true : false;

            $linevalues = implode(', ', $line);

            // Check if empty fields are mandatory.
            if (!$valueisset) {
                if ($this->field_is_mandatory($column)) {
                    $this->add_csverror("The field $column is mandatory but contains no value.", $linevalues);
                    return false;
                }
                // If no value is set, use defaultvalue.
                if (isset($this->settings->columns->$column->defaultvalue)) {
                    $value = $this->settings->columns->$column->defaultvalue;
                }
            } else {
                // Validation of field type.
                switch ($this->get_param_value($column, "type")) {
                    case "date":
                        if (!$this->validate_datefields($value)) {
                            $format = $this->settings->dateformat;
                            $this->add_csvwarnings(
                                "$value is not a valid date format in $column. Format should be Unix timestamp or like: $format",
                                $line[0]
                            );
                            break;
                        }
                        break;
                    default:
                        break;
                }
                // Validation of field format.
                switch ($this->get_param_value($column, "format")) {
                    case PARAM_INT:
                        $value = $this->cast_string_to_int($value);
                        if (is_string($value)) {
                            $this->add_csvwarnings("$value is not a valid integer in $column", $linevalues);
                        }
                        break;
                    case PARAM_FLOAT:
                        $value = $this->cast_string_to_float($value);
                        if (is_string($value)) {
                            $this->add_csvwarnings("$value is not a valid float in $column", $linevalues);
                        }
                        break;
                    case PARAM_ALPHANUM:
                        if (!ctype_alnum($value)) {
                            $this->add_csvwarnings("$value is not a valid alphanum in $column", $linevalues);
                        }
                        break;
                    default:
                        break;
                }
            }
        };
        return true;
    }
    /**
     * Check if the given string is a valid float.
     * If separated via comma, replace by dot and - if possible -, cast to float.
     *
     * @param string $value
     * @return * either float or the given value (string)
     */
    protected function cast_string_to_float($value) {

        // Check if separated by comma.
        $commacount = substr_count($value, ',');
        if ($commacount == 1) {
            $floatstring = str_replace(',', '.', $value);
        } else {
            $floatstring = $value;
        }
        $validation = filter_var($floatstring, FILTER_VALIDATE_FLOAT);
        if ($validation !== false) {
            return $validation;
        } else {
            return $value;
        }
    }

    /**
     * Check if the given string is a valid int and if possible, cast to int.
     *
     * @param string $value
     * @return * either int or the given value (string)
     */
    protected function cast_string_to_int($value) {

        $validation = filter_var($value, FILTER_VALIDATE_INT);

        if ($validation !== false) {
            // The string is a valid integer.
            $int = (int)$value; // Casting to integer.
            return $int;
        } else {
            return $value;
        }
    }
    /**
     * Comparing labels of content to required labels.
     * @return string empty if ok, errormsg if fieldname not correct in csv file.
     */
    protected function validate_fieldnames() {
        $error = '';
        if (count($this->fieldnames) == 1 && count($this->columns) > 1) {
            $error .= get_string('checkdelimiter', 'mod_booking');
            return $error;
        }
        foreach ($this->columns as $column) {
            if (
                !in_array($column->columnname, array_values($this->fieldnames))
                && $column->mandatory == true
            ) {
                // Should all keys be there or only mandatory?
                $error .= get_string('missinglabel', 'mod_booking', $column->columnname);
                break;
            }
        }

        // This check is only performed if we don't accept unknown columns.
        if (!$this->acceptunknowncolumns) {
            foreach ($this->fieldnames as $fieldname) {
                if (!in_array($fieldname, array_keys($this->columns))) {
                    $error .= get_string('wronglabels', 'mod_booking', $fieldname);
                    break;
                }
            }
        }

        return $error;
    }

    /**
     * Check if field is mandatory have values. Adds error and returns false in case of fail.
     *
     * @param string $columnname
     * @return bool true on validation false on error
     */
    protected function field_is_mandatory($columnname) {

        return $this->settings->columns[$columnname]->mandatory ?? false;
    }

    /**
     * Check if date fields format is valid. Adds error and returns false in case of fail.
     * @param string $value
     * @return bool true on validation false on error
     */
    protected function validate_datefields($value) {
        // Check if we have a readable string in correct format.
        $readablestring = false;
        $dateformat = !empty($this->settings->dateformat) ? $this->settings->dateformat : "j.n.Y H:i:s";
        if (
            date_create_from_format($dateformat, $value) &&
                strtotime($value, time())
        ) {
                    $readablestring = true;
        }
        // Check accepts all ints.
        $date = DateTime::createFromFormat('U', $value);

        if (($date && $date->format('U') == $value) || $readablestring) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Checks the value of a given param of the column.
     * @param string $columnname
     * @param string $param
     * @return string param value on success, empty string if not found.
     */
    protected function get_param_value($columnname, $param) {
        if (isset($this->settings->columns[$columnname]->$param)) {
            return $this->settings->columns[$columnname]->$param;
        } else {
            return "";
        }
    }

    /**
     * Sets the value of a given param of the column.
     *
     * @param mixed $columnname
     * @param mixed $param
     * @param mixed $value
     *
     * @return boolean true if successful false on error
     *
     */
    protected function set_param_value($columnname, $param, $value) {
        if (isset($this->settings->columns[$columnname]->$param)) {
            $this->settings->columns[$columnname]->$param = $value;
            return true;
        } else {
            return false;
        }
    }

    /**
     * Add error message to $this->csverrors
     *
     * @param mixed $errorstring
     * @param mixed $i id of record
     *
     * @return void
     *
     */
    protected function add_csverror($errorstring, $i) {
        $this->csverrors[] = nl2br($errorstring . ".\nIn line with values: $i ");
    }

    /**
     * Add error message to $this->csvwarnings
     *
     * @param mixed $errorstring
     * @param mixed $i id of record
     *
     * @return void
     *
     */
    protected function add_csvwarnings($errorstring, $i) {
        $this->csvwarnings[] = nl2br($errorstring . ".\nIn line with values: $i ");
    }
    /**
     * Get line errors.
     *
     * @return array line errors
     */
    public function get_line_errors() {
        return $this->csverrors;
    }

    /**
     * Get line warnings.
     *
     * @return array line warnings
     */
    public function get_line_warnings() {
        return $this->csvwarnings;
    }
    /**
     * Get errors.
     *
     * @return array errors
     */
    public function get_error() {
        return $this->errors;
    }

    /**
     * Trigger event for records to be imported.
     * @param int $numberofimporteditems
     */
    private function trigger_records_imported_event($numberofimporteditems) {
        $event = records_imported::create([
            'context' => \context_system::instance(),
            'other' => [
                'itemcount' => $numberofimporteditems,
            ],
            ]);
        $event->trigger();
    }
}
