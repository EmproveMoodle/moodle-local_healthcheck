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

namespace local_healthcheck;

/**
 * Access control for the metrics endpoint: enabled flag + IP allowlist + bearer token.
 *
 * The token belongs to this plugin only (it grants no web service capability). Only its
 * SHA-256 hash is stored; comparison is constant time. Every check fails closed.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class auth {
    /**
     * Whether the request may read the metrics.
     *
     * @param string $ip Remote address as resolved by Moodle (getremoteaddr()).
     * @param string|null $token Bearer token from the request.
     * @return bool
     */
    public static function authorize(string $ip, ?string $token): bool {
        $config = get_config('local_healthcheck');
        if (empty($config->enabled)) {
            return false;
        }
        if (!self::ip_allowed($ip, (string)($config->allowedips ?? ''))) {
            return false;
        }
        return self::token_valid($token, (string)($config->tokenhash ?? ''));
    }

    /**
     * Whether an IP address is inside the allowlist. Empty list denies.
     *
     * @param string $ip
     * @param string $allowedlist Newline or comma separated addresses/subnets.
     * @return bool
     */
    public static function ip_allowed(string $ip, string $allowedlist): bool {
        $entries = array_filter(array_map('trim', preg_split('/[\s,]+/', $allowedlist)));
        if ($ip === '' || empty($entries)) {
            return false;
        }
        return address_in_subnet($ip, implode(',', $entries));
    }

    /**
     * Constant-time token check against the stored hash.
     *
     * @param string|null $token
     * @param string $storedhash
     * @return bool
     */
    public static function token_valid(?string $token, string $storedhash): bool {
        if ($token === null || $token === '' || $storedhash === '') {
            return false;
        }
        return hash_equals($storedhash, self::hash_token($token));
    }

    /**
     * Hash a token for storage.
     *
     * @param string $token
     * @return string
     */
    public static function hash_token(string $token): string {
        return hash('sha256', $token);
    }

    /**
     * Generate a new random token (256 bits, hex).
     *
     * @return string
     */
    public static function generate_token(): string {
        return bin2hex(random_bytes(32));
    }

    /**
     * Read the bearer token from the Authorization header.
     *
     * @return string|null
     */
    public static function get_bearer_token(): ?string {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        if ($header === null && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strtolower($name) === 'authorization') {
                    $header = $value;
                    break;
                }
            }
        }
        if ($header !== null && preg_match('/^Bearer\s+([A-Za-z0-9._~+\/=-]{16,256})$/', trim($header), $m)) {
            return $m[1];
        }
        return null;
    }
}
