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

use core_plugin_manager;
use local_healthcheck\metric;

/**
 * Group 6 — plugins in an abnormal state according to core_plugin_manager.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plugins extends base {
    /**
     * Name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'plugins';
    }

    /**
     * Plugin scans read the filesystem: refresh every 5 minutes.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 300;
    }

    /**
     * Map of abnormal plugin manager statuses to label values.
     *
     * @return array
     */
    public static function status_map(): array {
        return [
            core_plugin_manager::PLUGIN_STATUS_MISSING => 'missing',
            core_plugin_manager::PLUGIN_STATUS_UPGRADE => 'upgrade',
            core_plugin_manager::PLUGIN_STATUS_NEW => 'new',
            core_plugin_manager::PLUGIN_STATUS_DOWNGRADE => 'downgrade',
            core_plugin_manager::PLUGIN_STATUS_DELETE => 'delete',
        ];
    }

    /**
     * Collect.
     *
     * @return metric[]
     */
    public function collect(): array {
        $map = self::status_map();
        $counts = array_fill_keys(array_values($map), 0);
        $detail = new metric(
            'moodle_plugin_problem',
            'Plugin in an abnormal state (value is always 1; only abnormal plugins are listed).'
        );

        $manager = core_plugin_manager::instance();
        foreach ($manager->get_plugins() as $type => $plugins) {
            foreach ($plugins as $name => $plugininfo) {
                $status = $plugininfo->get_status();
                if (!isset($map[$status])) {
                    continue;
                }
                $label = $map[$status];
                $counts[$label]++;
                $detail->add(1, ['plugin' => $type . '_' . $name, 'status' => $label]);
            }
        }

        $summary = new metric('moodle_plugins_problem', 'Number of plugins per abnormal status.');
        foreach ($counts as $label => $count) {
            $summary->add($count, ['status' => $label]);
        }
        return [$summary, $detail];
    }
}
