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
 * Tests for endpoint access control. Every path must fail closed.
 *
 * @package    local_healthcheck
 * @copyright  2026 Emprove
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_healthcheck\auth
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_healthcheck\auth::class)]
final class auth_test extends \advanced_testcase {
    /** @var string */
    protected $token;

    /**
     * Configure an enabled endpoint with a known token and allowlist before each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->token = auth::generate_token();
        set_config('enabled', 1, 'local_healthcheck');
        set_config('allowedips', "203.0.113.10\n10.20.0.0/16", 'local_healthcheck');
        set_config('tokenhash', auth::hash_token($this->token), 'local_healthcheck');
    }

    /**
     * Valid request is authorized.
     */
    public function test_valid_request_is_authorized(): void {
        $this->assertTrue(auth::authorize('203.0.113.10', $this->token));
        $this->assertTrue(auth::authorize('10.20.5.7', $this->token));
    }

    /**
     * Missing or wrong token is denied.
     */
    public function test_missing_or_wrong_token_is_denied(): void {
        $this->assertFalse(auth::authorize('203.0.113.10', null));
        $this->assertFalse(auth::authorize('203.0.113.10', ''));
        $this->assertFalse(auth::authorize('203.0.113.10', auth::generate_token()));
    }

    /**
     * Ip outside allowlist is denied.
     */
    public function test_ip_outside_allowlist_is_denied(): void {
        $this->assertFalse(auth::authorize('198.51.100.1', $this->token));
    }

    /**
     * Disabled endpoint is denied.
     */
    public function test_disabled_endpoint_is_denied(): void {
        set_config('enabled', 0, 'local_healthcheck');
        $this->assertFalse(auth::authorize('203.0.113.10', $this->token));
    }

    /**
     * Empty allowlist denies everyone.
     */
    public function test_empty_allowlist_denies_everyone(): void {
        set_config('allowedips', '', 'local_healthcheck');
        $this->assertFalse(auth::authorize('203.0.113.10', $this->token));
    }

    /**
     * Missing token hash denies everyone.
     */
    public function test_missing_token_hash_denies_everyone(): void {
        unset_config('tokenhash', 'local_healthcheck');
        $this->assertFalse(auth::authorize('203.0.113.10', $this->token));
    }

    /**
     * Only hash is stored.
     */
    public function test_only_hash_is_stored(): void {
        $stored = get_config('local_healthcheck', 'tokenhash');
        $this->assertNotSame($this->token, $stored);
        $this->assertSame(64, strlen($stored));
        $this->assertSame(64, strlen($this->token));
    }

    /**
     * Bearer header parsing.
     */
    public function test_bearer_header_parsing(): void {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $this->token;
        $this->assertSame($this->token, auth::get_bearer_token());
        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic dXNlcjpwYXNz';
        $this->assertNull(auth::get_bearer_token());
        unset($_SERVER['HTTP_AUTHORIZATION']);
    }
}
