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
 * Saves the Hence address, and registers only while sending is on.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_hence;

/**
 * Endpoint field that asks Hence for a secret only after an administrator saves it with sending on.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_endpoint extends \admin_setting_configtext {

    /**
     * Save the address. Contact Hence only when sending is already on.
     *
     * @param mixed $data
     * @return string Empty when the setting was saved.
     */
    public function write_setting($data) {
        $result = parent::write_setting($data);
        if ($result === '' && sender::enabled() && sender::endpoint() !== '') {
            registrar::ensure();
        }
        return $result;
    }
}
