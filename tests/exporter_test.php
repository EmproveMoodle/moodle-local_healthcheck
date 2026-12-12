<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_healthcheck;

/**
 * Tests for the Prometheus text exporter and the metric model.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_healthcheck\exporter
 * @covers     \local_healthcheck\metric
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\exporter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\metric::class)]
final class exporter_test extends \basic_testcase {
    /**
     * Render unlabeled and labeled.
     */
    public function test_render_unlabeled_and_labeled(): void {
        $out = exporter::render([
            metric::single('moodle_maintenance_enabled', 'Maintenance.', 0),
            (new metric('moodle_users', 'Users.'))->add(10, ['status' => 'active'])->add(2, ['status' => 'suspended']),
        ]);
        $expected = "# HELP moodle_maintenance_enabled Maintenance.\n"
            . "# TYPE moodle_maintenance_enabled gauge\n"
            . "moodle_maintenance_enabled 0\n"
            . "# HELP moodle_users Users.\n"
            . "# TYPE moodle_users gauge\n"
            . "moodle_users{status=\"active\"} 10\n"
            . "moodle_users{status=\"suspended\"} 2\n";
        $this->assertSame($expected, $out);
    }

    /**
     * Label escaping of task classnames.
     */
    public function test_label_escaping_of_task_classnames(): void {
        $out = exporter::render([
            (new metric('moodle_scheduled_task_faildelay_seconds', 'x'))
                ->add(240, ['task' => '\\core\\task\\send_new_user_passwords_task']),
        ]);
        $this->assertStringContainsString(
            'moodle_scheduled_task_faildelay_seconds{task="\\\\core\\\\task\\\\send_new_user_passwords_task"} 240', $out);
        $this->assertSame('a\\"b\\nc', exporter::escape_label("a\"b\nc"));
    }

    /**
     * Empty family still declares type.
     */
    public function test_empty_family_still_declares_type(): void {
        $out = exporter::render([new metric('moodle_plugin_problem', 'Only abnormal.')]);
        $this->assertSame("# HELP moodle_plugin_problem Only abnormal.\n# TYPE moodle_plugin_problem gauge\n", $out);
    }

    /**
     * Format value.
     */
    public function test_format_value(): void {
        $this->assertSame('3', exporter::format_value(3));
        $this->assertSame('1', exporter::format_value(true ? 1 : 0));
        $this->assertSame('0.25', exporter::format_value(0.25));
        $this->assertSame('1796662800', exporter::format_value(1796662800.0));
        $this->assertSame('NaN', exporter::format_value(NAN));
        $this->assertSame('+Inf', exporter::format_value(INF));
    }

    /**
     * Families with same name are merged.
     */
    public function test_families_with_same_name_are_merged(): void {
        $out = exporter::render([
            (new metric('m', 'h'))->add(1, ['a' => 'x']),
            (new metric('m', 'h'))->add(2, ['a' => 'y']),
        ]);
        $this->assertSame(1, substr_count($out, '# TYPE m gauge'));
        $this->assertStringContainsString("m{a=\"y\"} 2\n", $out);
    }

    /**
     * Invalid names are rejected.
     */
    public function test_invalid_names_are_rejected(): void {
        $this->expectException(\coding_exception::class);
        new metric('moodle-bad-name', 'x');
    }

    /**
     * Reserved label names are rejected.
     */
    public function test_reserved_label_names_are_rejected(): void {
        $this->expectException(\coding_exception::class);
        (new metric('ok', 'x'))->add(1, ['__name__' => 'nope']);
    }
}
