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

namespace mod_booking;

use advanced_testcase;
use core_component;
use mod_booking\plugininfo\bookingextension_interface;
use ReflectionClass;

/**
 * The developer guides describe every interface other plugins can use.
 *
 * @package    mod_booking
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class docs_interfaces_test extends advanced_testcase {
    /**
     * Folder of the developer guides.
     *
     * @return string
     */
    private static function root(): string {
        global $CFG;
        return $CFG->dirroot . '/mod/booking/docs/developer-guides';
    }

    /**
     * Every hook has a row in the guide, and its public members are named there.
     */
    public function test_hooks_are_documented(): void {
        $guide = file_get_contents(self::root() . '/HOOKS_API.md');
        $hooks = array_keys(core_component::get_component_classes_in_namespace('mod_booking', 'hook'));
        $this->assertNotEmpty($hooks);
        foreach ($hooks as $hook) {
            $class = new ReflectionClass($hook);
            $this->assertStringContainsString("| [`{$class->getShortName()}`]", $guide, "$hook is not documented.");
            foreach ($class->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
                $this->assertStringContainsString("`{$property->getName()}`", $guide, "$hook: a property is not documented.");
            }
        }
    }

    /**
     * Every method of the interfaces for booking extensions is named in the guide.
     */
    public function test_extension_interfaces_are_documented(): void {
        global $CFG;
        $guide = file_get_contents(self::root() . '/BOOKING_EXTENSIONS_API.md');
        $folder = $CFG->dirroot . '/mod/booking/classes/local/interfaces/bookingextension';
        $interfaces = array_map(
            static fn(string $file): string => 'mod_booking\local\interfaces\bookingextension\\' . basename($file, '.php'),
            glob($folder . '/*.php')
        );
        $this->assertNotEmpty($interfaces);
        $interfaces[] = bookingextension_interface::class;
        foreach ($interfaces as $interface) {
            $class = new ReflectionClass($interface);
            $this->assertStringContainsString($class->getShortName(), $guide, "$interface is not documented.");
            foreach ($class->getMethods() as $method) {
                $this->assertStringContainsString(
                    "`{$method->getName()}(",
                    $guide,
                    "$interface: {$method->getName()}() is not documented."
                );
            }
        }
    }

    /**
     * The links of the developer guides lead to existing files and headings.
     */
    public function test_links_work(): void {
        $problems = [];
        foreach (glob(self::root() . '/*.md') as $page) {
            preg_match_all('/\]\(([^)\s]+)\)/', self::without_code(file_get_contents($page)), $matches);
            foreach ($matches[1] as $href) {
                if (preg_match('/^([a-z][a-z0-9+.-]*:|\/)/i', $href)) {
                    continue;
                }
                [$file, $anchor] = explode('#', $href, 2) + [1 => ''];
                $target = $file === '' ? $page : dirname($page) . '/' . $file;
                if (!file_exists($target)) {
                    $problems[] = basename($page) . ": $href does not exist";
                } else if ($anchor !== '' && !in_array($anchor, self::anchors($target), true)) {
                    $problems[] = basename($page) . ": $href has no such heading";
                }
            }
        }
        $this->assertSame([], $problems, implode("\n", $problems));
    }

    /**
     * A page without its code blocks.
     *
     * @param string $markdown
     * @return string
     */
    private static function without_code(string $markdown): string {
        $fence = str_repeat(chr(96), 3);
        return preg_replace('/^' . $fence . '.*?^' . $fence . '/ms', '', $markdown);
    }

    /**
     * The anchors GitHub gives to the headings of a page.
     *
     * @param string $file
     * @return string[]
     */
    private static function anchors(string $file): array {
        preg_match_all('/^#+\s+(.+)$/m', self::without_code(file_get_contents($file)), $matches);
        return array_map(static function (string $heading): string {
            $heading = \core_text::strtolower(trim($heading));
            return str_replace(' ', '-', preg_replace('/[^\p{L}\p{N}\s_-]/u', '', $heading));
        }, $matches[1]);
    }
}
