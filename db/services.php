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
 * Web‑service function declarations for the **Edeffinum** theme.
 *
 * Two Ajax‑ready read‑only WS endpoints are registered here:
 *   • **theme_edeffinum_get_course_details** – supplies data for the drawer modal.
 *   • **theme_edeffinum_get_catalog_tiles** – returns filtered catalogue tiles +
 *     result count for the new instant‑filtering UX.
 *
 * Keeping this file explicit avoids accidental regressions when adding new
 * services and makes cross‑checking against `externallib.php` straightforward.
 *
 * @package     theme_edeffinum
 * @copyright   2025 Edunao SAS (contact@edunao.com)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/*
 * Each function entry follows Moodle’s array syntax:
 *   'local_function_name' => [
 *       'classname'     => '...\external_class',
 *       'methodname'    => 'method_in_external_class',
 *       'description'   => 'Human readable description.',
 *       'type'          => 'read' | 'write',
 *       'loginrequired' => true|false,
 *       'ajax'          => true|false,
 *   ],
 *
 * Important : `ajax => true` allows the JS core Ajax helper to call the service
 * without a token while the user’s session is valid.
 */

$functions = [
    // Drawer / Course‑detail endpoint.
    'theme_edeffinum_get_course_details' => [
        'classname'      => 'theme_edeffinum_external',
        'methodname'     => 'get_course_details',
        'description'    => 'Return course details ready for the drawer modal.',
        'type'           => 'read',
        'ajax'           => true,
        'loginrequired'  => false,
    ],

    // Instant‑catalog filtering endpoint.
    'theme_edeffinum_get_catalog_tiles' => [
        'classname'      => 'theme_edeffinum_external',
        'methodname'     => 'get_catalog_tiles',
        'description'    => 'Return filtered course tiles and the matching count.',
        'type'           => 'read',
        'ajax'           => true,
        'loginrequired'  => false,
    ],
];

/*
 * No $services array is declared because we expose each function individually
 * for Ajax use rather than bundling them into a named service collection.
 */
