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
 * Admin settings for local_healthcheck.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_healthcheck', new lang_string('pluginname', 'local_healthcheck'));

    $settings->add(new admin_setting_configcheckbox(
        'local_healthcheck/enabled',
        new lang_string('enabled', 'local_healthcheck'),
        new lang_string('enabled_desc', 'local_healthcheck'),
        0
    ));

    $settings->add(new admin_setting_configiplist(
        'local_healthcheck/allowedips',
        new lang_string('allowedips', 'local_healthcheck'),
        new lang_string('allowedips_desc', 'local_healthcheck'),
        ''
    ));

    $configured = get_config('local_healthcheck', 'tokenhash') ? get_string('yes') : get_string('no');
    $settings->add(new admin_setting_heading(
        'local_healthcheck/tokenstatus',
        new lang_string('tokenstatus', 'local_healthcheck'),
        new lang_string('tokenstatus_desc', 'local_healthcheck', $configured)
    ));

    $url = (new moodle_url('/local/healthcheck/metrics.php'))->out(false);
    $settings->add(new admin_setting_heading(
        'local_healthcheck/endpoint',
        new lang_string('endpoint', 'local_healthcheck'),
        new lang_string('endpoint_desc', 'local_healthcheck', s($url))
    ));

    $ADMIN->add('localplugins', $settings);
}
