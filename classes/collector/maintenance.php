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
 * Group 3 — maintenance mode set from the web UI.
 *
 * CLI maintenance (climaintenance.html) makes Moodle answer 503 before this plugin loads,
 * so it is detected outside, by the HTTP probe (status 503).
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class maintenance extends base {
    /**
     * Name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'maintenance';
    }

    /**
     * Freshness: maintenance changes must show quickly.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 30;
    }

    /**
     * Collect.
     *
     * @return metric[]
     */
    public function collect(): array {
        $enabled = (int)!empty(get_config('core', 'maintenance_enabled'));
        $later = (int)get_config('core', 'maintenance_later');
        return [
            metric::single('moodle_maintenance_enabled', '1 if site maintenance mode is enabled from the UI.', $enabled),
            metric::single(
                'moodle_maintenance_scheduled_timestamp_seconds',
                'Unix time of the scheduled maintenance start (maintenance_later), 0 if none.',
                $later > 0 ? $later : 0
            ),
        ];
    }
}
