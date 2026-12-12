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
 * Group 4 — cron. Exposes timestamps; the age is computed in PromQL with time() - x.
 *
 * Uses the same values as the core check tool_task\check\cronrunning.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cron extends base {
    /**
     * Name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'cron';
    }

    /**
     * Collect.
     *
     * @return metric[]
     */
    public function collect(): array {
        $laststart = (int)get_config('tool_task', 'lastcronstart');
        $interval = (int)get_config('tool_task', 'lastcroninterval');
        $keepalive = (int)!empty(get_config('core', 'cron_keepalive'));
        return [
            metric::single(
                'moodle_cron_last_start_timestamp_seconds',
                'Unix time of the last cron start (tool_task/lastcronstart); 0 if cron never ran.',
                $laststart
            ),
            metric::single(
                'moodle_cron_last_interval_seconds',
                'Seconds between the two most recent cron runs (tool_task/lastcroninterval).',
                $interval
            ),
            metric::single(
                'moodle_cron_keepalive_enabled',
                '1 if the cron_keepalive setting is configured with a value greater than 0.',
                $keepalive
            ),
        ];
    }
}
