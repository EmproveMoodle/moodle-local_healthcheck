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

namespace local_healthcheck\collector;

use local_healthcheck\metric;

/**
 * Group 5 — scheduled and ad hoc tasks.
 *
 * Series labelled per task/class are only emitted when something is failing. Timestamps of
 * "oldest" items are only emitted when such an item exists, so an empty queue never looks old.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tasks extends base {
    /** @var int Seconds after nextruntime a scheduled task counts as overdue. */
    const OVERDUE_AFTER = 3600;

    /**
     * Name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'tasks';
    }

    /**
     * Collect.
     *
     * @return metric[]
     */
    public function collect(): array {
        global $DB;
        $now = time();
        $metrics = [];

        // Scheduled tasks failing (only tasks cron would actually run).
        $candidates = $DB->get_records_select('task_scheduled', 'faildelay > 0 AND disabled = 0', null, 'classname');
        $failing = array_filter($candidates, [$this, 'runnable']);
        $metrics[] = metric::single(
            'moodle_scheduled_tasks_failing',
            'Enabled scheduled tasks with faildelay greater than 0.',
            count($failing)
        );
        $detail = new metric(
            'moodle_scheduled_task_faildelay_seconds',
            'Current faildelay per failing scheduled task (only failing tasks are listed).'
        );
        foreach ($failing as $task) {
            $detail->add((int)$task->faildelay, ['task' => $task->classname]);
        }
        $metrics[] = $detail;

        // Scheduled tasks overdue. Tasks of disabled plugins never run and would look overdue forever,
        // so only tasks cron would actually run are counted.
        $candidates = $DB->get_records_select(
            'task_scheduled',
            'disabled = 0 AND nextruntime IS NOT NULL AND nextruntime > 0 AND nextruntime < :threshold',
            ['threshold' => $now - self::OVERDUE_AFTER]
        );
        $overdue = array_filter($candidates, [$this, 'runnable']);
        $metrics[] = metric::single(
            'moodle_scheduled_tasks_overdue',
            'Runnable scheduled tasks whose next run time passed more than one hour ago.',
            count($overdue)
        );

        // Running tasks (timestarted exists since the "tasks running now" feature).
        $running = new metric('moodle_tasks_running', 'Tasks currently running (timestarted is set).');
        $oldest = new metric(
            'moodle_task_running_oldest_start_timestamp_seconds',
            'Start time of the longest running task; absent when nothing is running.'
        );
        foreach (['scheduled' => 'task_scheduled', 'adhoc' => 'task_adhoc'] as $type => $table) {
            if (!$this->has_field($table, 'timestarted')) {
                continue;
            }
            $row = $DB->get_record_sql(
                "SELECT COUNT(1) AS cnt, MIN(timestarted) AS oldest FROM {{$table}} WHERE timestarted IS NOT NULL"
            );
            $running->add((int)$row->cnt, ['type' => $type]);
            if (!empty($row->oldest)) {
                $oldest->add((int)$row->oldest, ['type' => $type]);
            }
        }
        $metrics[] = $running;
        $metrics[] = $oldest;

        // Ad hoc queue.
        $queued = $DB->count_records('task_adhoc');
        $metrics[] = metric::single('moodle_adhoc_tasks_queued', 'Ad hoc tasks in the queue.', $queued);

        $adhocfailing = new metric(
            'moodle_adhoc_tasks_failing',
            'Ad hoc tasks with faildelay greater than 0, per class (only failing classes are listed).'
        );
        $rows = $DB->get_records_sql(
            "SELECT classname, COUNT(1) AS cnt FROM {task_adhoc} WHERE faildelay > 0 GROUP BY classname ORDER BY classname"
        );
        foreach ($rows as $row) {
            $adhocfailing->add((int)$row->cnt, ['classname' => $row->classname]);
        }
        $metrics[] = $adhocfailing;

        $pendingwhere = $this->has_field('task_adhoc', 'timestarted') ? 'WHERE timestarted IS NULL' : '';
        $oldestqueued = $DB->get_field_sql("SELECT MIN(nextruntime) FROM {task_adhoc} {$pendingwhere}");
        $oldestmetric = new metric(
            'moodle_adhoc_task_oldest_queued_timestamp_seconds',
            'Next run time of the oldest pending ad hoc task; absent when the queue is empty.'
        );
        if (!empty($oldestqueued)) {
            $oldestmetric->add((int)$oldestqueued);
        }
        $metrics[] = $oldestmetric;

        return $metrics;
    }

    /**
     * Whether cron would actually run a scheduled task: its class exists, it is not disabled (config overrides
     * included) and its component is enabled or the task runs anyway. Mirrors \core\task\manager.
     *
     * @param \stdClass $record Full task_scheduled record.
     * @return bool
     */
    public function runnable(\stdClass $record): bool {
        if (!class_exists('\\' . ltrim($record->classname, '\\'))) {
            return false;
        }
        $task = \core\task\manager::scheduled_task_from_record($record);
        if (!$task || $task->get_disabled()) {
            return false;
        }
        $plugininfo = \core_plugin_manager::instance()->get_plugin_info($task->get_component());
        return !($plugininfo && $plugininfo->is_enabled() === false && !$task->get_run_if_component_disabled());
    }

    /**
     * Whether a table has a field (schema differences across supported versions).
     *
     * @param string $table
     * @param string $field
     * @return bool
     */
    protected function has_field(string $table, string $field): bool {
        global $DB;
        $columns = $DB->get_columns($table);
        return isset($columns[$field]);
    }
}
