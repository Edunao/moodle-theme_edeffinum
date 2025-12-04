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
 * Catalog lib.
 *
 * @package     theme_edeffinum
 * @copyright   2025 Edunao SAS (contact@edunao.com)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Single source of truth for catalogue filter shortnames.
 * Keep this array authoritative: HTML form, renderer, WS and SQL all derive from it.
 */
const THEME_EDEFFINUM_CATALOG_FILTER_FIELDS = ['techno', 'domain', 'thematic', 'degree'];

/* -------------------------------------------------------------------------
 * 1. Filter form (checkboxes only — no button, no search input).
 * ---------------------------------------------------------------------- */

/**
 * Build the filter form (checkbox groups only; search is in Mustache).
 *
 * @return string HTML snippet of the filter form.
 * @throws moodle_exception
 */
function theme_edeffinum_get_courses_filter(): string {
    $html = '';

    // Only render checkbox groups derived from the authoritative constant.
    foreach (THEME_EDEFFINUM_CATALOG_FILTER_FIELDS as $shortname) {
        $selected = optional_param_array($shortname, [], PARAM_RAW);
        $labelkey = $shortname;
        $html .= theme_edeffinum_render_custom_field_filter(
            $shortname, $selected, $labelkey, $shortname . '[]'
        );
    }

    return $html;
}

/* -------------------------------------------------------------------------
 * 2. Helper : render a checkbox list for a given custom course field.
 * ---------------------------------------------------------------------- */
/**
 * Renders a checkbox filter block based on a custom field and its values.
 *
 * For 'select' fields, all defined options are shown (value = zero-based index).
 * For other field types, distinct used values from the DB are listed.
 *
 * @param string $shortname The shortname of the customfield_field.
 * @param array $selected   Selected values from the current request.
 * @param string $labelkey  Lang string key for the legend.
 * @param string $fieldname HTML name attribute for the checkboxes (e.g., 'techno[]').
 * @return string HTML of the filter block.
 */
function theme_edeffinum_render_custom_field_filter(
    string $shortname,
    array $selected,
    string $labelkey,
    string $fieldname
): string {
    global $DB;

    $field = $DB->get_record('customfield_field', ['shortname' => $shortname], '*');
    if (!$field) {
        return '';
    }

    $config = json_decode($field->configdata ?? '{}', true);
    $isselect = ($field->type === 'select');

    $options = [];

    if ($isselect && !empty($config['options'])) {
        // Each line is an option label.
        $rawoptions = preg_split('/\R/u', (string)$config['options']);
        foreach ($rawoptions as $index => $label) {
            $label = trim((string)$label);
            if ($label !== '') {
                $options[(string)($index + 1)] = $label;
            }
        }
    } else {
        // For non-select fields, list distinct used values (trimmed, non-empty).
        $usedvalues = $DB->get_fieldset_sql(
            "SELECT DISTINCT(value)
               FROM {customfield_data}
              WHERE fieldid = :fid AND value IS NOT NULL AND value <> ''
           ORDER BY value ASC",
            ['fid' => $field->id]
        );
        foreach ($usedvalues as $val) {
            $val = trim((string)$val);
            if ($val !== '') {
                $options[$val] = $val; // Info : value = label (free text).
            }
        }
    }

    if (empty($options)) {
        return '';
    }

    $output = html_writer::start_div('customfield-filter');
    $output .= html_writer::tag('strong', get_string($labelkey, 'theme_edeffinum') . ':') . '<br />';

    foreach ($options as $value => $label) {
        $ischecked = in_array($value, $selected, true) ? ' checked' : '';
        $input = '<input type="checkbox" name="' . s($fieldname) . '" value="' . s($value) . '"' . $ischecked . '>';
        $output .= html_writer::tag('label', $input . ' ' . s($label)) . "<br />\n";
    }

    $output .= html_writer::end_div();
    return $output;
}


/* -------------------------------------------------------------------------
 * 3. Course list builder.
 * ---------------------------------------------------------------------- */
/**
 * Convert a list of filter entries [{name, values[]}] into an associative map.
 * This keeps the transport format (list) decoupled from the SQL builder (assoc).
 *
 * @param array<int, array{name:string, values:array<int,string>}> $list
 * @return array<string, string[]>
 */
function theme_edeffinum_filters_list_to_assoc(array $list): array {
    $assoc = [];
    foreach ($list as $entry) {
        $name   = isset($entry['name']) ? (string)$entry['name'] : '';
        $values = isset($entry['values']) && is_array($entry['values']) ? $entry['values'] : [];
        if ($name === '' || empty($values)) {
            continue;
        }
        // Keep "0" values; only drop NULL or empty-string.
        $assoc[$name] = array_values(array_filter(array_map('strval', $values), static function($v) {
            return $v !== '' && $v !== null;
        }));
    }
    return $assoc;
}

/**
 * Query the database and build paginated course tiles.
 *
 * Notes:
 * - Keeps image link and course URL intact.
 * - Filters are generic (derived from THEME_EDEFFINUM_CATALOG_FILTER_FIELDS).
 * - $page is 1-based, $perpage is the number of items per page.
 *
 * @param string $search
 * @param array<string, string[]> $filters
 * @param int $page
 * @param int $perpage
 * @return array{tiles: array<int,array<string,mixed>>, total:int}
 * @throws \dml_exception
 * @throws \coding_exception
 */
function theme_edeffinum_get_courses_tiles(string $search = '', array $filters = [], int $page = 1, int $perpage = 12): array {
    global $DB, $OUTPUT;

    $cataloguecatid = $DB->get_field('course_categories', 'id', ['idnumber' => 'CATALOGUE']);
    if (!$cataloguecatid) {
        return ['tiles' => [], 'total' => 0];
    }

    // Base SELECT.
    $sql = "SELECT c.* FROM {course} c
            JOIN {course_categories} cc ON cc.id = c.category
           WHERE (cc.id = :catid OR cc.path LIKE :catpath)";
    $params = [
        'catid'   => $cataloguecatid,
        'catpath' => '%/' . $cataloguecatid . '/%',
    ];

    // Free text search.
    if ($search !== '') {
        $sql .= " AND (c.fullname LIKE :s1 OR c.shortname LIKE :s2 OR c.summary LIKE :s3)";
        $params['s1'] = '%' . $search . '%';
        $params['s2'] = '%' . $search . '%';
        $params['s3'] = '%' . $search . '%';
    }

    // Generic EXISTS filters based on the authoritative list of shortnames.
    foreach (THEME_EDEFFINUM_CATALOG_FILTER_FIELDS as $shortname) {
        if (!empty($filters[$shortname])) {
            $in = $filters[$shortname];
            list($insql, $inparams) = $DB->get_in_or_equal($in, SQL_PARAMS_NAMED, 'p_' . $shortname);
            $sql .= " AND EXISTS (
                        SELECT 1 FROM {customfield_data} d
                        JOIN   {customfield_field} f ON f.id = d.fieldid
                       WHERE d.instanceid = c.id
                         AND f.shortname  = :sn_{$shortname}
                         AND d.value {$insql}
                     )";
            $params = array_merge($params, $inparams, ['sn_' . $shortname => $shortname]);
        }
    }

    // Total for the result set (without LIMIT/OFFSET).
    $countsql = "SELECT COUNT(1) FROM ({$sql}) x";
    $total = (int)$DB->get_field_sql($countsql, $params);

    // Pagination.
    $page = max(1, (int)$page);
    $perpage = max(1, (int)$perpage);
    $offset = ($page - 1) * $perpage;

    $sql .= " ORDER BY c.fullname ASC";
    $courses = $DB->get_records_sql($sql, $params, $offset, $perpage);

    // Transform raw DB rows into Mustache-friendly tiles.
    $fs = get_file_storage();
    $tiles = [];
    foreach ($courses as $course) {
        $ctx = \context_course::instance($course->id);
        if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $ctx)) {
            continue;
        }

        // Image link (keep consistent with Moodle overviewfiles behaviour).
        $files = $fs->get_area_files($ctx->id, 'course', 'overviewfiles', false, 'filename', false);
        if ($files) {
            $file = reset($files);
            $imagelink = moodle_url::make_pluginfile_url(
                $file->get_contextid(), $file->get_component(), $file->get_filearea(),
                null, $file->get_filepath(), $file->get_filename()
            )->out(false);
        } else {
            $imagelink = $OUTPUT->get_generated_image_for_id($course->id);
        }

        // Assemble the tile payload (keep courseurl + imagelink).
        $tile = [
            'courseid'  => $course->id,
            'title'     => format_string($course->fullname),
            'summary'   => format_text($course->summary, $course->summaryformat),
            'imagelink' => $imagelink,
            'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
        ];

        // Optional custom fields to show under cards (degree + others).
        foreach (THEME_EDEFFINUM_CATALOG_FILTER_FIELDS as $field) {
            $val = theme_edeffinum_get_customfield_value($course->id, $field);
            if ($val !== '') {
                $tile[$field] = $val;
            }
        }

        $tiles[] = $tile;
    }

    return ['tiles' => $tiles, 'total' => $total];
}

/* -------------------------------------------------------------------------
 * 4. Utility : fetch a single custom‑field value for a course.
 * ---------------------------------------------------------------------- */
/**
 * Fetch the human‑readable value of a course custom field (any type).
 *
 * @param int    $courseid  Course ID.
 * @param string $shortname Custom field shortname (“techno”, “domain”, …).
 * @return string Empty string when the field is absent.
 * @throws \dml_exception
 */
function theme_edeffinum_get_customfield_value(int $courseid, string $shortname): string {
    global $DB;

    $ctx = \context_course::instance($courseid);
    $sql = "SELECT d.*, f.type
              FROM {customfield_data} d
              JOIN {customfield_field} f ON f.id = d.fieldid
             WHERE d.contextid = :ctxid AND f.shortname = :short
          ORDER BY d.id DESC LIMIT 1";
    $rec = $DB->get_record_sql($sql, ['ctxid' => $ctx->id, 'short' => $shortname]);

    if (!$rec) {
        return '';
    }
    /* Use Moodle’s controller to obtain the formatted value. */
    $class = 'customfield_' . $rec->type . '\data_controller';
    return class_exists($class)
        ? $class::create(0, $rec)->export_value() ?? ''
        : ($rec->value ?? '');
}

/**
 * Build an associative array with all metadata required by the course drawer.
 *
 * @param int $courseid Unique course identifier.
 * @return array Course metadata indexed by stable keys.
 * @throws dml_exception When the database cannot be queried.
 */
function theme_edeffinum_get_course_details(int $courseid): array {
    /* Fetch each custom field once, keeping the call signature uniform. */
    $techno         = theme_edeffinum_get_customfield_value($courseid, 'techno');
    $domain         = theme_edeffinum_get_customfield_value($courseid, 'domain');
    $thematic       = theme_edeffinum_get_customfield_value($courseid, 'thematic');
    $degree         = theme_edeffinum_get_customfield_value($courseid, 'degree');
    $length         = theme_edeffinum_get_customfield_value($courseid, 'length');
    $skills         = theme_edeffinum_get_customfield_value($courseid, 'skills');
    $video          = theme_edeffinum_get_customfield_value($courseid, 'video');
    $downloadlink   = theme_edeffinum_get_customfield_value($courseid, 'downloadlink');
    $targetaudience = theme_edeffinum_get_customfield_value($courseid, 'targetaudience');
    $languages      = theme_edeffinum_get_customfield_value($courseid, 'languages');

    /* Return a compact array; empty strings are acceptable for missing data. */
    return [
        'techno'          => $techno,
        'domain'          => $domain,
        'thematic'        => $thematic,
        'degree'          => $degree,
        'length'          => $length,
        'targetaudience'  => $targetaudience,
        'languages'       => $languages,
        'skills'          => $skills,
        'video'           => $video,
        'downloadlink'    => $downloadlink,
    ];
}


