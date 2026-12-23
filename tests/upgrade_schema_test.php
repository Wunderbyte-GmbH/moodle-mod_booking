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
 * Checks that new tables and fields of db/install.xml also have an upgrade step.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_booking;

/**
 * Compares db/install.xml with db/upgrade.php.
 *
 * Moodle reads install.xml only when the plugin is installed. Sites that already run the plugin get
 * schema changes through the steps of upgrade.php alone. A table or field that is only added to
 * install.xml therefore exists on new installations, but is missing on every upgraded site.
 *
 * The test compares the current install.xml with the one of the last release and expects every new
 * table and field to be named in an upgrade step that is not part of that release either.
 *
 * @coversNothing
 */
final class upgrade_schema_test extends \basic_testcase {
    /**
     * Tables and fields that are new since the last release appear in a new upgrade step.
     *
     * The last release is the git tag with the highest $plugin->version, on whatever branch it was
     * made. Needs the git history with its tags, the test is skipped without it.
     */
    public function test_new_tables_and_fields_have_an_upgrade_step(): void {
        $dir = dirname(__DIR__);

        // The plugin has to be a git repository of its own, not a directory inside the Moodle repository.
        $toplevel = self::git($dir, 'rev-parse --show-toplevel');
        $tags = self::git($dir, 'tag --list');
        if (empty($toplevel) || realpath($toplevel[0]) !== realpath($dir) || empty($tags)) {
            $this->markTestSkipped('mod_booking is not a git checkout with release tags.');
        }

        // One git call for all tags. Each line reads "<tag>:version.php:$plugin->version = 2026110500;".
        $lines = self::git(
            $dir,
            'grep -E ' . escapeshellarg('^\$plugin->version') . ' '
                . implode(' ', array_map('escapeshellarg', $tags)) . ' -- version.php'
        );
        $releasetag = '';
        $releaseversion = 0;
        foreach ($lines as $line) {
            if (preg_match('/^(.+):version\.php:\$plugin->version\s*=\s*(\d+)/', $line, $matches)) {
                if ((int)$matches[2] > $releaseversion) {
                    [$releasetag, $releaseversion] = [$matches[1], (int)$matches[2]];
                }
            }
        }
        $releasedinstall = self::git($dir, 'show ' . escapeshellarg($releasetag . ':db/install.xml'));
        $releasedupgrade = self::git($dir, 'show ' . escapeshellarg($releasetag . ':db/upgrade.php'));
        if ($releasetag === '' || empty($releasedinstall) || empty($releasedupgrade)) {
            $this->markTestSkipped('Could not read the last release from the git tags.');
        }

        $missing = self::missing_in_upgrade(
            file_get_contents($dir . '/db/install.xml'),
            implode("\n", $releasedinstall),
            file_get_contents($dir . '/db/upgrade.php'),
            implode("\n", $releasedupgrade)
        );

        $this->assertSame(
            [],
            $missing,
            "db/install.xml contains tables or fields that are not part of the last release $releasetag"
                . " ($releaseversion), but no upgrade step since that release names them. Upgraded sites would not"
                . ' get them. Add a step to db/upgrade.php (with a number above ' . $releaseversion
                . ') and raise $plugin->version in version.php, in the same commit.'
        );
    }

    /**
     * The comparison itself, with small examples instead of the real files and without git.
     */
    public function test_missing_in_upgrade(): void {
        $released = self::install_xml(['booking' => ['id', 'name']]);
        $current = self::install_xml(['booking' => ['id', 'name', 'newfield'], 'booking_new' => ['id', 'optionid']]);
        $oldstep = "    if (\$oldversion < 2026010100) {\n        \$table = new xmldb_table('booking');\n"
            . "        upgrade_mod_savepoint(true, 2026010100, 'booking');\n    }\n";
        $tablestep = "    if (\$oldversion < 2026020100) {\n        \$table = new xmldb_table('booking_new');\n"
            . "        upgrade_mod_savepoint(true, 2026020100, 'booking');\n    }\n";
        $fieldstep = "    if (\$oldversion < 2026020200) {\n        \$table = new xmldb_table('booking');\n"
            . "        \$field = new xmldb_field('newfield', XMLDB_TYPE_INTEGER, '10');\n"
            . "        upgrade_mod_savepoint(true, 2026020200, 'booking');\n    }\n";

        // Nothing changed.
        $this->assertSame([], self::missing_in_upgrade($released, $released, $oldstep, $oldstep));

        // Only install.xml changed: both the table and the field are reported.
        $this->assertSame(
            ['table booking_new', 'field booking.newfield'],
            self::missing_in_upgrade($current, $released, $oldstep, $oldstep)
        );

        // A step for the table only: the field is still reported.
        $this->assertSame(
            ['field booking.newfield'],
            self::missing_in_upgrade($current, $released, $oldstep . $tablestep, $oldstep)
        );

        // Steps for both.
        $this->assertSame([], self::missing_in_upgrade($current, $released, $oldstep . $tablestep . $fieldstep, $oldstep));

        // A step that is already part of the release does not count: sites running the release do not run it again.
        $this->assertSame(
            ['table booking_new', 'field booking.newfield'],
            self::missing_in_upgrade($current, $released, $oldstep . $tablestep . $fieldstep, $oldstep . $tablestep . $fieldstep)
        );
    }

    /**
     * Finds the tables and fields that are new in install.xml but not named in a new upgrade step.
     *
     * A new table has to be named (in quotes) in a step that the released upgrade.php does not have.
     * A new field of an existing table needs a new step that names both the table and the field.
     * The fields of a new table are not checked one by one. The definitions (type, length, default)
     * are not compared either.
     *
     * @param string $install content of the current db/install.xml
     * @param string $releasedinstall content of db/install.xml of the last release
     * @param string $upgrade content of the current db/upgrade.php
     * @param string $releasedupgrade content of db/upgrade.php of the last release
     * @return string[] e.g. ['table booking_new', 'field booking.newfield'], empty if nothing is missing
     */
    private static function missing_in_upgrade(
        string $install,
        string $releasedinstall,
        string $upgrade,
        string $releasedupgrade
    ): array {
        $tables = self::parse_install($install);
        $releasedtables = self::parse_install($releasedinstall);
        $newsteps = array_diff_key(self::parse_steps($upgrade), self::parse_steps($releasedupgrade));

        $named = function (string ...$names) use ($newsteps): bool {
            foreach ($newsteps as $code) {
                $found = true;
                foreach ($names as $name) {
                    $found = $found && preg_match('/([\'"])' . preg_quote($name, '/') . '\1/', $code);
                }
                if ($found) {
                    return true;
                }
            }
            return false;
        };

        $missingtables = [];
        $missingfields = [];
        foreach ($tables as $table => $fields) {
            if (!isset($releasedtables[$table])) {
                if (!$named($table)) {
                    $missingtables[] = "table $table";
                }
                continue;
            }
            foreach (array_diff($fields, $releasedtables[$table]) as $field) {
                if (!$named($table, $field)) {
                    $missingfields[] = "field $table.$field";
                }
            }
        }

        return array_merge($missingtables, $missingfields);
    }

    /**
     * Reads the tables and their fields from an install.xml.
     *
     * @param string $xml content of db/install.xml
     * @return array<string, string[]> the names of the fields, indexed by the name of their table
     */
    private static function parse_install(string $xml): array {
        $tables = [];
        foreach (simplexml_load_string($xml)->TABLES->TABLE as $table) {
            $fields = [];
            foreach ($table->FIELDS->FIELD as $field) {
                $fields[] = (string)$field['NAME'];
            }
            $tables[(string)$table['NAME']] = $fields;
        }
        return $tables;
    }

    /**
     * Reads the code of the steps of an upgrade.php.
     *
     * @param string $code content of db/upgrade.php
     * @return array<int, string> the code of each step, indexed by the number of the step
     */
    private static function parse_steps(string $code): array {
        $parts = preg_split('/if \(\$oldversion < (\d+)\)/', $code, -1, PREG_SPLIT_DELIM_CAPTURE);
        $steps = [];
        // The parts are: code before the first step, number, code, number, code, ...
        for ($i = 1; $i + 1 < count($parts); $i += 2) {
            $steps[(int)$parts[$i]] = $parts[$i + 1];
        }
        return $steps;
    }

    /**
     * Builds a minimal install.xml for the examples.
     *
     * @param array $tables the names of the fields (string[]), indexed by the name of their table
     * @return string
     */
    private static function install_xml(array $tables): string {
        $xml = '<XMLDB><TABLES>';
        foreach ($tables as $table => $fields) {
            $xml .= '<TABLE NAME="' . $table . '"><FIELDS>';
            foreach ($fields as $field) {
                $xml .= '<FIELD NAME="' . $field . '"/>';
            }
            $xml .= '</FIELDS></TABLE>';
        }
        return $xml . '</TABLES></XMLDB>';
    }

    /**
     * Runs a read-only git command in a directory.
     *
     * @param string $dir
     * @param string $arguments already escaped arguments
     * @return string[] the lines of the output, empty if git is not available or the command failed
     */
    private static function git(string $dir, string $arguments): array {
        if (!function_exists('exec')) {
            return [];
        }
        $output = [];
        $exitcode = 1;
        exec('git -C ' . escapeshellarg($dir) . ' ' . $arguments . ' 2>&1', $output, $exitcode);

        return $exitcode === 0 ? $output : [];
    }
}
