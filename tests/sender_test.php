<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Tests for sending facts to Hence.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_hence;

defined('MOODLE_INTERNAL') || die();

/**
 * Sender tests.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_hence\sender
 */
final class sender_test extends \advanced_testcase {

    /**
     * Sending stays off until an administrator turns it on.
     *
     * @return void
     */
    public function test_send_does_nothing_while_disabled(): void {
        $this->resetAfterTest();
        set_config('enabled', 0, 'local_hence');
        set_config('endpoint', sender::DEFAULT_ENDPOINT, 'local_hence');

        $result = sender::send();
        $this->assertSame('disabled', $result['error']);
        $this->assertSame(0, $result['count']);
        $this->assertFalse(sender::enabled());
    }

    /**
     * An empty address does not fall back to hence.today.
     *
     * @return void
     */
    public function test_empty_endpoint_does_not_send(): void {
        $this->resetAfterTest();
        set_config('enabled', 1, 'local_hence');
        set_config('endpoint', '', 'local_hence');

        $this->assertSame('', sender::endpoint());
        $result = sender::send();
        $this->assertSame('noendpoint', $result['error']);
        $this->assertSame('', registrar::register_endpoint());
    }

    /**
     * A custom address registers on that host, not on hence.today.
     *
     * @return void
     */
    public function test_custom_endpoint_does_not_register_at_hence_today(): void {
        $this->resetAfterTest();
        set_config('endpoint', 'https://facts.example.edu/collect', 'local_hence');

        $this->assertSame('https://facts.example.edu/api/register', registrar::register_endpoint());
    }
}
