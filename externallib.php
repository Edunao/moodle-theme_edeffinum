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
 * External API entry‑point for all Ajax services used by the Edeffinum theme.
 *
 * Two endpoints are exposed:
 *   • theme_edeffinum_get_course_details — returns full data for the drawer modal.
 *   • theme_edeffinum_get_catalog_tiles  — returns the HTML of filtered tiles +
 *     the count to update the catalogue dynamically.
 *
 * Comment style: single‑sentence English phrases starting with a capital and
 * ending with a full stop, as requested by the user.
 *
 * @package     theme_edeffinum
 * @copyright   2025 Edunao SAS (contact@edunao.com)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->libdir/externallib.php");
require_once($CFG->dirroot . '/theme/edeffinum/lib/catalog_lib.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;
use external_multiple_structure;
use context_system;
use moodle_url;
use core\external\external_format_text;

/**
 * Provides web service endpoints that deliver course details and filtered catalog tiles for dynamic UI rendering.
 */
class theme_edeffinum_external extends external_api {

    /* ---------------------------------------------------------------------
     * 1. Course details for the drawer.
     * ------------------------------------------------------------------ */

    /**
     * Parameter definition for get_course_details.
     * @return \external_function_parameters
     */
    public static function get_course_details_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'Course ID.'),
        ]);
    }

    /**
     * Service implementation returning all data needed by the drawer.
     * @param int $id
     * @return array
     * @throws \core\exception\moodle_exception
     * @throws coding_exception
     * @throws dml_exception
     * @throws invalid_parameter_exception
     */
    public static function get_course_details(int $id): array {
        global $DB, $OUTPUT, $PAGE;

        $PAGE->set_context(context_system::instance());

        $params  = self::validate_parameters(self::get_course_details_parameters(), ['id' => $id]);
        $course  = $DB->get_record('course', ['id' => $params['id']], '*', MUST_EXIST);
        $details = theme_edeffinum_get_course_details($course->id);

        // Format the course summary using Moodle format_text helper.
        $formattedsummary = format_text($course->summary, $course->summaryformat);

        // Build the payload for the template and JSON response.
        $data = [
            'courseid'       => $course->id,
            'fullname'       => format_string($course->fullname),
            'description'    => $formattedsummary,
            'techno'         => $details['techno'] ?? '',
            'domain'         => $details['domain'] ?? '',
            'thematic'       => $details['thematic'] ?? '',
            'degree'         => $details['degree'] ?? '',
            'length'         => $details['length'] ?? '',
            'languages'      => $details['languages'] ?? '',
            'targetaudience' => $details['targetaudience'] ?? '',
            'skills'         => $details['skills'] ?? '',
            'video'          => $details['video'] ?? '',
            'downloadlink'   => $details['downloadlink'] ?? '',
            'courseurl'      => (new moodle_url('/course/view.php',
                ['id' => $course->id]))->out(false),
        ];

        // Render the drawer body once server‑side (less JS work).
        $data['html_content'] = $OUTPUT->render_from_template(
            'theme_edeffinum/course_drawer',
            $data
        );

        return $data;
    }

    /**
     * Return structure for get_course_details.
     * @return \external_single_structure
     */
    public static function get_course_details_returns(): external_single_structure {
        return new external_single_structure([
            'courseid'       => new external_value(PARAM_INT,  'Course ID.'),
            'fullname'       => new external_value(PARAM_RAW,  'Course title.'),
            'description'    => new external_value(PARAM_RAW,  'Course summary (HTML).'),
            'techno'         => new external_value(PARAM_RAW,  'Technology value.'),
            'domain'         => new external_value(PARAM_RAW,  'Domain value.'),
            'thematic'       => new external_value(PARAM_RAW,  'Thematic value.'),
            'degree'         => new external_value(PARAM_RAW,  'Degree value.'),
            'length'         => new external_value(PARAM_RAW,  'Estimated duration.'),
            'languages'      => new external_value(PARAM_RAW,  'Languages.'),
            'targetaudience' => new external_value(PARAM_RAW,  'Audience.'),
            'skills'         => new external_value(PARAM_RAW,  'Skills.'),
            'video'          => new external_value(PARAM_RAW,  'Preview video URL.'),
            'downloadlink'   => new external_value(PARAM_RAW,  'Download link.'),
            'courseurl'      => new external_value(PARAM_RAW,  'Direct link to the course.'),
            'html_content'   => new external_value(PARAM_RAW,  'Rendered HTML for the modal.'),
        ]);
    }

    /* ---------------------------------------------------------------------
     * 2. Filtered catalogue tiles for Ajax refresh.
     * ------------------------------------------------------------------ */

    /**
     * Define parameters for get_catalog_tiles.
     * Using a list [{name, values[]}] keeps transport stable and generic.
     */
    public static function get_catalog_tiles_parameters(): external_function_parameters {
        return new external_function_parameters([
            'search'  => new external_value(PARAM_RAW_TRIMMED, 'Search text', VALUE_DEFAULT, ''),
            'filters' => new external_multiple_structure(
                new external_single_structure([
                    'name'   => new external_value(PARAM_ALPHANUMEXT, 'Filter name'),
                    'values' => new external_multiple_structure(
                        new external_value(PARAM_TEXT, 'Value'), 'Values'
                    ),
                ]),
                'Filters (list form)', VALUE_DEFAULT, []
            ),
            'page'    => new external_value(PARAM_INT, 'Page number', VALUE_DEFAULT, 1),
            'perpage' => new external_value(PARAM_INT, 'Items per page', VALUE_DEFAULT, 12),
        ]);
    }

    /**
     * Ajax endpoint: returns rendered tiles HTML + total count.
     *
     * @param string $search
     * @param array $filters
     * @param int $page
     * @param int $perpage
     * @return array
     * @throws \core\exception\moodle_exception
     * @throws \core_external\restricted_context_exception
     * @throws coding_exception
     * @throws dml_exception
     * @throws invalid_parameter_exception
     */
    public static function get_catalog_tiles(string $search = '', array $filters = [], int $page = 1, int $perpage = 12): array {
        global $DB, $OUTPUT, $PAGE;

        $params = self::validate_parameters(self::get_catalog_tiles_parameters(), [
            'search'  => $search,
            'filters' => $filters,
            'page'    => $page,
            'perpage' => $perpage,
        ]);

        // Ensure page context is set.
        if (empty($PAGE->context)) {
            $PAGE->set_context(context_system::instance());
        }

        // Normalisations robustes.
        $search  = (string)$params['search'];
        $page    = max(1, (int)$params['page']);
        $perpage = max(1, (int)$params['perpage']);

        $filtersassoc = theme_edeffinum_filters_list_to_assoc($params['filters']);

        $cataloguecatid = $DB->get_field('course_categories', 'id', ['idnumber' => 'CATALOGUE']);
        if ($cataloguecatid) {
            ['tiles' => $tiles, 'total' => $total] =
                theme_edeffinum_get_courses_tiles($search, $filtersassoc, $page, $perpage);
            $html = $OUTPUT->render_from_template('theme_edeffinum/coursestiles', [
                'courses' => $tiles,
            ]);
        } else {
            $total = 0;
            $html = get_string('nocataloguecategory', 'theme_edeffinum');
        }

        return ['html' => $html, 'total' => $total];
    }

    /**
     * Defines the response structure containing rendered tiles HTML and the total number of matched courses.
     * @return \external_single_structure
     */
    public static function get_catalog_tiles_returns(): external_single_structure {
        return new external_single_structure([
            'html'    => new external_value(PARAM_RAW, 'Rendered HTML for tiles'),
            'total'   => new external_value(PARAM_INT, 'Total matching courses'),
        ]);
    }

}
