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
 * Custom renderer that extends Boost’s one for the Edeffinum theme.
 *
 * Main responsibility in this context : build the *Course catalogue* page
 * (URL `/theme/edeffinum/pages/catalog.php`) and bootstrap the new *instant
 * filtering* JavaScript module.
 *
 * @package     theme_edeffinum
 * @copyright   2025 Edunao SAS (contact@edunao.com)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_edeffinum\output;

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->dirroot/theme/edeffinum/classes/edeffinumnavbar.php");
require_once("$CFG->dirroot/theme/edeffinum/lib/catalog_lib.php");

/**
 * Extends the base Almondb renderer.
 */
class core_renderer extends \theme_almondb\output\core_renderer {

    /**
     * Initialises catalog filtering, loads user query settings, and renders the course catalog template.
     * @return string
     * @throws \coding_exception
     * @throws \core\exception\moodle_exception
     * @throws \moodle_exception
     */
    public function edeffinum_catalog(): string {
        // Build the checkbox groups (search lives in the Mustache).
        $filtersformhtml = theme_edeffinum_get_courses_filter();

        // Read initial state from URL (kept in sync by AMD).
        $search  = optional_param('q', '', PARAM_RAW_TRIMMED);
        $perpage = max(1, (int)optional_param('perpage', 12, PARAM_INT));

        // Add JS to catalog.
        $this->page->requires->js_call_amd('theme_edeffinum/catalogfilter', 'init', [[
            'search'  => $search,
            'perpage' => $perpage,
        ]]);

        // Course drawer to enable if wanted.
        // $this->page->requires->js_call_amd('theme_edeffinum/coursecatalog', 'init', []);

        return $this->render_from_template('theme_edeffinum/catalog', [
            'filtersform' => $filtersformhtml,
            'search'      => $search,
        ]);
    }
}
