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

/**
 * Self-test tools: print the metrics locally and simulate a failing task.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

// Moodle >= 5.1 serves code from public/ while config.php may live one level up.
require(file_exists(__DIR__ . '/../../../config.php') ? __DIR__ . '/../../../config.php' : __DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognized] = cli_get_params([
    'print' => false,
    'queue-failing-task' => false,
    'cleanup' => false,
    'help' => false,
], ['h' => 'help']);

if ($unrecognized) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognized)));
}

$help = <<<EOT
local_healthcheck self-test.

Options:
  --print                Print the full metrics output (no cache, no auth).
  --queue-failing-task   Queue an ad hoc task that always fails (test failing-task metrics/alerts).
  --cleanup              Delete the self-test ad hoc tasks.
  -h, --help             Print this help.

EOT;

if ($options['help'] || !($options['print'] || $options['queue-failing-task'] || $options['cleanup'])) {
    echo $help;
    exit(0);
}

$classname = '\\' . \local_healthcheck\task\selftest_fail::class;

if ($options['queue-failing-task']) {
    \core\task\manager::queue_adhoc_task(new \local_healthcheck\task\selftest_fail());
    cli_writeln("Queued {$classname}. It fails on every cron run; faildelay grows each time.");
}
if ($options['cleanup']) {
    $deleted = $DB->count_records('task_adhoc', ['classname' => $classname]);
    $DB->delete_records('task_adhoc', ['classname' => $classname]);
    cli_writeln("Deleted {$deleted} self-test task(s).");
}
if ($options['print']) {
    echo (new \local_healthcheck\collector_manager(null, false))->render();
}
exit(0);
