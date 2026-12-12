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

use core\check\result;
use local_healthcheck\metric;

/**
 * Group 7b — results of Moodle's own status checks (Check API, same as admin/cli/checks.php).
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checks extends base {
    /**
     * Name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'checks';
    }

    /**
     * Some checks are expensive: refresh every 5 minutes.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 300;
    }

    /**
     * Numeric severity per check status.
     *
     * @param string $status
     * @return int
     */
    public static function severity(string $status): int {
        $map = [
            result::OK => 0,
            result::INFO => 1,
            result::WARNING => 2,
            result::ERROR => 3,
            result::CRITICAL => 4,
            result::NA => -1,
            result::UNKNOWN => -2,
        ];
        return $map[$status] ?? -2;
    }

    /**
     * Collect.
     *
     * @return metric[]
     */
    public function collect(): array {
        $metric = new metric(
            'moodle_check_result',
            'Moodle status check result: 0 ok, 1 info, 2 warning, 3 error, 4 critical, -1 n/a, -2 unknown.'
        );
        foreach (\core\check\manager::get_checks('status') as $check) {
            try {
                $status = $check->get_result()->get_status();
            } catch (\Throwable $e) {
                $status = result::UNKNOWN;
            }
            $ref = preg_replace('/[^a-z0-9_]/', '_', strtolower($check->get_ref()));
            $metric->add(self::severity($status), ['check' => $ref, 'type' => 'status']);
        }
        return [$metric];
    }
}
