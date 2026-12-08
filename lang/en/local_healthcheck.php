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
 * Language strings for local_healthcheck.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allowedips'] = 'Allowed IP addresses';
$string['allowedips_desc'] = 'Only these addresses may read the metrics endpoint. One per line; subnets such as 10.0.0.0/24 are accepted. An empty list denies every request.';
$string['cachedef_collectors'] = 'Health check collector results';
$string['enabled'] = 'Enable metrics endpoint';
$string['enabled_desc'] = 'When disabled, the endpoint answers 403 to every request.';
$string['endpoint'] = 'Endpoint';
$string['endpoint_desc'] = 'Metrics URL: {$a}. Requests need the header "Authorization: Bearer &lt;token&gt;" and must come from an allowed IP address.';
$string['pluginname'] = 'Health check (Prometheus metrics)';
$string['privacy:metadata'] = 'The Health check plugin only reports aggregated counters and does not store any personal data.';
$string['selftestfail'] = 'local_healthcheck self-test: intentional failure';
$string['tokenstatus'] = 'Access token';
$string['tokenstatus_desc'] = 'Token configured: {$a}. Tokens are generated and rotated only from the command line: php local/healthcheck/cli/token.php --generate';
