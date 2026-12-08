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

namespace local_healthcheck\task;

/**
 * Ad hoc task that always fails. Queued only by cli/selftest.php to prove that failing
 * tasks show up in the metrics and alerts. Remove it with cli/selftest.php --cleanup.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class selftest_fail extends \core\task\adhoc_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('selftestfail', 'local_healthcheck');
    }

    /**
     * Always throws.
     *
     * @return void
     */
    public function execute() {
        throw new \moodle_exception('selftestfail', 'local_healthcheck');
    }
}
