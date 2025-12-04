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
 * Upgrade.
 *
 * @package     theme_edeffinum
 * @copyright   2025 Edunao SAS (contact@edunao.com)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Performs theme upgrade steps by initializing custom fields and recording the plugin savepoint.
 * @param $oldversion
 * @return true
 * @throws downgrade_exception
 * @throws moodle_exception
 * @throws upgrade_exception
 */
function xmldb_theme_edeffinum_upgrade($oldversion) {
    $result = true;

    if ($oldversion < 2025070100) {
        theme_edeffinum_init_customfields();
        upgrade_plugin_savepoint(true, 2025070100, 'theme', 'edeffinum');
    }

    return $result;
}
