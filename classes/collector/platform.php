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
 * Group 2 — platform: Moodle version and pending upgrade.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class platform extends base {
    /**
     * Name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'platform';
    }

    /**
     * Collect.
     *
     * @return metric[]
     */
    public function collect(): array {
        global $CFG;
        return [
            (new metric('moodle_info', 'Moodle version information (value is always 1).'))
                ->add(1, ['release' => (string)($CFG->release ?? ''), 'branch' => (string)($CFG->branch ?? '')]),
            metric::single(
                'moodle_upgrade_pending',
                '1 if new code is on disk and admin/cli/upgrade.php has not been run.',
                (int)moodle_needs_upgrading()
            ),
        ];
    }
}
