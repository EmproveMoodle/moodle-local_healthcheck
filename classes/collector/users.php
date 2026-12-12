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
 * Group 7a — aggregated user counts. Never exposes identities.
 *
 * Registered = not deleted, excluding the guest account. Active = registered and not suspended.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class users extends base {
    /**
     * Name.
     *
     * @return string
     */
    public function get_name(): string {
        return 'users';
    }

    /**
     * Business values change slowly: refresh every 15 minutes.
     *
     * @return int
     */
    public function get_ttl(): int {
        return 900;
    }

    /**
     * Collect.
     *
     * @return metric[]
     */
    public function collect(): array {
        global $DB, $CFG;
        $guestid = (int)($CFG->siteguest ?? 0);
        $now = time();

        $rows = $DB->get_records_sql(
            "SELECT suspended, COUNT(1) AS cnt FROM {user} WHERE deleted = 0 AND id <> :guestid GROUP BY suspended",
            ['guestid' => $guestid]
        );
        $active = 0;
        $suspended = 0;
        foreach ($rows as $row) {
            if ((int)$row->suspended === 1) {
                $suspended = (int)$row->cnt;
            } else {
                $active += (int)$row->cnt;
            }
        }
        $users = (new metric('moodle_users', 'Registered accounts (not deleted, excluding guest) by status.'))
            ->add($active, ['status' => 'active'])
            ->add($suspended, ['status' => 'suspended']);

        $accessed = new metric('moodle_users_accessed', 'Registered accounts that accessed the site within the window.');
        foreach (['1d' => DAYSECS, '30d' => 30 * DAYSECS] as $window => $seconds) {
            $count = $DB->count_records_select(
                'user',
                'deleted = 0 AND id <> :guestid AND lastaccess > :since',
                ['guestid' => $guestid, 'since' => $now - $seconds]
            );
            $accessed->add($count, ['window' => $window]);
        }
        return [$users, $accessed];
    }
}
