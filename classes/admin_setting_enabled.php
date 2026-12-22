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
 * Turns sending on, and only then asks Hence for a secret.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_hence;

/**
 * Checkbox that registers this site when an administrator turns sending on.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_enabled extends \admin_setting_configcheckbox {

    /**
     * Save the setting. Contact Hence only after sending is turned on.
     *
     * @param mixed $data
     * @return string Empty when the setting was saved.
     */
    public function write_setting($data) {
        $result = parent::write_setting($data);
        if ($result === '' && (int) $data === 1) {
            registrar::ensure();
        }
        return $result;
    }
}
