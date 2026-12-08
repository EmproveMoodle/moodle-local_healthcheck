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
 * Base class for collectors. Each collector owns one group of the metric schema.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {
    /**
     * Short name, used as cache key and as the "collector" label.
     *
     * @return string
     */
    abstract public function get_name(): string;

    /**
     * Seconds a result may be served from cache.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 60;
    }

    /**
     * Collect the metrics of this group.
     *
     * @return metric[]
     */
    abstract public function collect(): array;
}
