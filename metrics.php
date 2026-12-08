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
 * Prometheus metrics endpoint.
 *
 * Access: plugin enabled + remote IP in the allowlist + "Authorization: Bearer <token>".
 * No session, no debug output, no log entries per request. Any failure answers a bare 403.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.RequireLogin.Missing -- Machine endpoint protected by IP allowlist + token.
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);
define('NO_UPGRADE_CHECK', true);

// Moodle >= 5.1 serves code from public/ while config.php may live one level up.
require(file_exists(__DIR__ . '/../../config.php') ? __DIR__ . '/../../config.php' : __DIR__ . '/../../../config.php');

if (!\local_healthcheck\auth::authorize(getremoteaddr(), \local_healthcheck\auth::get_bearer_token())) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo "Forbidden\n";
    exit;
}

$body = (new \local_healthcheck\collector_manager())->render();

header('Content-Type: ' . \local_healthcheck\exporter::CONTENT_TYPE);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
echo $body;
