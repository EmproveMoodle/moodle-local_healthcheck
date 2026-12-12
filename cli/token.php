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
 * Manage the access token, allowlist and enabled flag of the metrics endpoint.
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
    'generate' => false,
    'revoke' => false,
    'status' => false,
    'allow-ips' => null,
    'enable' => false,
    'disable' => false,
    'quiet' => false,
    'help' => false,
], ['h' => 'help', 'q' => 'quiet']);

if ($unrecognized) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognized)));
}

$help = <<<EOT
Manage local_healthcheck access.

Options:
  --generate         Generate a new token (replaces the current one). Prints it ONCE.
  --revoke           Remove the token (endpoint answers 403).
  --allow-ips=LIST   Set the allowlist (comma separated IPs or subnets).
  --enable           Enable the endpoint.
  --disable          Disable the endpoint.
  --status           Show the current configuration (never the token).
  -q, --quiet        With --generate, print only the token (for scripts).
  -h, --help         Print this help.

Example:
  sudo -u www-data php local/healthcheck/cli/token.php --generate --allow-ips=203.0.113.10 --enable

EOT;

$actions = [
    $options['generate'],
    $options['revoke'],
    $options['status'],
    $options['allow-ips'] !== null,
    $options['enable'],
    $options['disable'],
];
if ($options['help'] || !array_filter($actions)) {
    echo $help;
    exit(0);
}

if ($options['allow-ips'] !== null) {
    $list = implode("\n", array_filter(array_map('trim', explode(',', $options['allow-ips']))));
    set_config('allowedips', $list, 'local_healthcheck');
    if (!$options['quiet']) {
        cli_writeln('Allowlist: ' . str_replace("\n", ', ', $list));
    }
}
if ($options['enable']) {
    set_config('enabled', 1, 'local_healthcheck');
}
if ($options['disable']) {
    set_config('enabled', 0, 'local_healthcheck');
}
if ($options['revoke']) {
    unset_config('tokenhash', 'local_healthcheck');
    if (!$options['quiet']) {
        cli_writeln('Token revoked.');
    }
}
if ($options['generate']) {
    $token = \local_healthcheck\auth::generate_token();
    set_config('tokenhash', \local_healthcheck\auth::hash_token($token), 'local_healthcheck');
    if ($options['quiet']) {
        echo $token;
    } else {
        cli_writeln('New token (shown only once, store it in the monitoring server secrets):');
        cli_writeln($token);
    }
}
if ($options['status']) {
    $config = get_config('local_healthcheck');
    cli_writeln('enabled: ' . (!empty($config->enabled) ? 'yes' : 'no'));
    cli_writeln('token: ' . (!empty($config->tokenhash) ? 'configurado' : 'no configurado'));
    cli_writeln('allowlist: ' . (!empty($config->allowedips) ? str_replace("\n", ', ', $config->allowedips) : '(empty: deny all)'));
}
exit(0);
