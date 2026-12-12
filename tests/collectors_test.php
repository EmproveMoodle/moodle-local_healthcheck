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
 * Tests for the collectors and the manager against a real test database.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_healthcheck\collector_manager
 * @covers     \local_healthcheck\collector\maintenance
 * @covers     \local_healthcheck\collector\cron
 * @covers     \local_healthcheck\collector\tasks
 * @covers     \local_healthcheck\collector\users
 * @covers     \local_healthcheck\collector\plugins
 * @covers     \local_healthcheck\collector\checks
 * @covers     \local_healthcheck\collector\platform
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\collector_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\collector\maintenance::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\collector\cron::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\collector\tasks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\collector\users::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\collector\plugins::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\collector\checks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\collector\platform::class)]
final class collectors_test extends \advanced_testcase {
    /**
     * Index metrics by name.
     *
     * @param metric[] $metrics
     * @return metric[]
     */
    protected function by_name(array $metrics): array {
        $out = [];
        foreach ($metrics as $metric) {
            $out[$metric->name] = $metric;
        }
        return $out;
    }

    /**
     * Maintenance.
     */
    public function test_maintenance(): void {
        $this->resetAfterTest();
        $m = $this->by_name((new collector\maintenance())->collect());
        $this->assertSame(0, $m['moodle_maintenance_enabled']->samples[0]['value']);
        set_config('maintenance_enabled', 1);
        $m = $this->by_name((new collector\maintenance())->collect());
        $this->assertSame(1, $m['moodle_maintenance_enabled']->samples[0]['value']);
    }

    /**
     * Cron timestamp.
     */
    public function test_cron_timestamp(): void {
        $this->resetAfterTest();
        set_config('lastcronstart', 1796662800, 'tool_task');
        $m = $this->by_name((new collector\cron())->collect());
        $this->assertSame(1796662800, $m['moodle_cron_last_start_timestamp_seconds']->samples[0]['value']);
    }

    /**
     * Failing scheduled task is listed.
     */
    public function test_failing_scheduled_task_is_listed(): void {
        global $DB;
        $this->resetAfterTest();
        $m = $this->by_name((new collector\tasks())->collect());
        $before = $m['moodle_scheduled_tasks_failing']->samples[0]['value'];

        $task = $DB->get_record('task_scheduled', ['classname' => '\\core\\task\\session_cleanup_task'], '*', MUST_EXIST);
        $DB->set_field('task_scheduled', 'faildelay', 240, ['id' => $task->id]);
        $DB->set_field('task_scheduled', 'disabled', 0, ['id' => $task->id]);

        $m = $this->by_name((new collector\tasks())->collect());
        $this->assertSame($before + 1, $m['moodle_scheduled_tasks_failing']->samples[0]['value']);
        $labels = array_column(array_column($m['moodle_scheduled_task_faildelay_seconds']->samples, 'labels'), 'task');
        $this->assertContains('\\core\\task\\session_cleanup_task', $labels);
    }

    /**
     * Overdue ignores tasks of disabled plugins.
     */
    public function test_overdue_ignores_tasks_of_disabled_plugins(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('enrol_plugins_enabled', 'manual,guest,self,cohort');
        \core_plugin_manager::reset_caches();
        $core = '\\core\\task\\session_cleanup_task';
        $disabledplugin = '\\enrol_flatfile\\task\\flatfile_sync_task';
        foreach ([$core, $disabledplugin] as $classname) {
            $DB->set_field('task_scheduled', 'nextruntime', time() + HOURSECS, ['classname' => $classname]);
            $DB->set_field('task_scheduled', 'disabled', 0, ['classname' => $classname]);
        }
        $m = $this->by_name((new collector\tasks())->collect());
        $before = $m['moodle_scheduled_tasks_overdue']->samples[0]['value'];

        foreach ([$core, $disabledplugin] as $classname) {
            $DB->set_field('task_scheduled', 'nextruntime', time() - 2 * HOURSECS, ['classname' => $classname]);
        }
        $m = $this->by_name((new collector\tasks())->collect());
        // Only the core task counts: enrol_flatfile is disabled, so cron never runs its task.
        $this->assertSame($before + 1, $m['moodle_scheduled_tasks_overdue']->samples[0]['value']);
    }

    /**
     * Adhoc queue and failing.
     */
    public function test_adhoc_queue_and_failing(): void {
        $this->resetAfterTest();
        $m = $this->by_name((new collector\tasks())->collect());
        $this->assertEmpty($m['moodle_adhoc_task_oldest_queued_timestamp_seconds']->samples,
            'An empty queue must not expose an oldest timestamp.');

        $task = new task\selftest_fail();
        \core\task\manager::queue_adhoc_task($task);
        global $DB;
        $DB->set_field('task_adhoc', 'faildelay', 60, ['classname' => '\\local_healthcheck\\task\\selftest_fail']);

        $m = $this->by_name((new collector\tasks())->collect());
        $this->assertGreaterThanOrEqual(1, $m['moodle_adhoc_tasks_queued']->samples[0]['value']);
        $this->assertSame('\\local_healthcheck\\task\\selftest_fail',
            $m['moodle_adhoc_tasks_failing']->samples[0]['labels']['classname']);
        $this->assertNotEmpty($m['moodle_adhoc_task_oldest_queued_timestamp_seconds']->samples);
    }

    /**
     * User counts.
     */
    public function test_user_counts(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $base = $this->by_name((new collector\users())->collect());
        $active = $base['moodle_users']->samples[0]['value'];
        $suspended = $base['moodle_users']->samples[1]['value'];

        $gen->create_user();
        $gen->create_user();
        $gen->create_user(['suspended' => 1]);
        $gen->create_user(['deleted' => 1]);

        $m = $this->by_name((new collector\users())->collect());
        $this->assertSame($active + 2, $m['moodle_users']->samples[0]['value']);
        $this->assertSame($suspended + 1, $m['moodle_users']->samples[1]['value']);
    }

    /**
     * Plugins summary has every status.
     */
    public function test_plugins_summary_has_every_status(): void {
        $this->resetAfterTest();
        $m = $this->by_name((new collector\plugins())->collect());
        $statuses = array_column(array_column($m['moodle_plugins_problem']->samples, 'labels'), 'status');
        sort($statuses);
        $this->assertSame(['delete', 'downgrade', 'missing', 'new', 'upgrade'], $statuses);
    }

    /**
     * Checks have valid severity.
     */
    public function test_checks_have_valid_severity(): void {
        $this->resetAfterTest();
        $m = $this->by_name((new collector\checks())->collect());
        foreach ($m['moodle_check_result']->samples as $sample) {
            $this->assertGreaterThanOrEqual(-2, $sample['value']);
            $this->assertLessThanOrEqual(4, $sample['value']);
            $this->assertMatchesRegularExpression('/^[a-z0-9_]+$/', $sample['labels']['check']);
        }
    }

    /**
     * Manager isolates collector errors.
     */
    public function test_manager_isolates_collector_errors(): void {
        $this->resetAfterTest();
        $broken = new class extends collector\base {
            /**
             * Name of the test collector.
             */
            public function get_name(): string {
                return 'broken';
            }
            /**
             * Always fails, to prove the manager isolates errors.
             */
            public function collect(): array {
                throw new \RuntimeException('boom');
            }
        };
        $out = (new collector_manager([new collector\maintenance(), $broken], false))->render();
        // The manager reports the failure through debugging(); the test expects exactly that call.
        $this->assertDebuggingCalled('local_healthcheck collector broken failed: boom');
        $this->assertStringContainsString('moodle_healthcheck_collect_errors{collector="broken"} 1', $out);
        $this->assertStringContainsString('moodle_healthcheck_collect_errors{collector="maintenance"} 0', $out);
        $this->assertStringContainsString('moodle_maintenance_enabled 0', $out);
        $this->assertStringContainsString('moodle_healthcheck_info{plugin_version=', $out);
    }

    /**
     * Full output contains the approved schema.
     */
    public function test_full_output_contains_the_approved_schema(): void {
        $this->resetAfterTest();
        $out = (new collector_manager(null, false))->render();
        $expected = [
            'moodle_healthcheck_info', 'moodle_healthcheck_collect_duration_seconds', 'moodle_healthcheck_collect_errors',
            'moodle_info', 'moodle_upgrade_pending',
            'moodle_maintenance_enabled', 'moodle_maintenance_scheduled_timestamp_seconds',
            'moodle_cron_last_start_timestamp_seconds', 'moodle_cron_last_interval_seconds', 'moodle_cron_keepalive_enabled',
            'moodle_scheduled_tasks_failing', 'moodle_scheduled_task_faildelay_seconds', 'moodle_scheduled_tasks_overdue',
            'moodle_tasks_running', 'moodle_task_running_oldest_start_timestamp_seconds', 'moodle_adhoc_tasks_queued',
            'moodle_adhoc_tasks_failing', 'moodle_adhoc_task_oldest_queued_timestamp_seconds',
            'moodle_plugins_problem', 'moodle_plugin_problem',
            'moodle_users', 'moodle_users_accessed', 'moodle_check_result',
        ];
        $this->assertCount(23, $expected);
        foreach ($expected as $name) {
            $this->assertStringContainsString("# TYPE {$name} gauge", $out, $name);
        }
        $this->assertStringNotContainsString('@', $out, 'No e-mail addresses may leak into the output.');
    }
}
