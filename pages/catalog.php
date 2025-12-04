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
 * Course catalog page.
 *
 * This file displays the custom course catalog using the theme renderer.
 *
 * @package    theme_edeffinum
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once("$CFG->dirroot/theme/edeffinum/lib.php");

// Set up the page context and layout.
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/theme/edeffinum/pages/catalog.php'));
$PAGE->set_pagelayout('coursecategory');
$PAGE->set_title(get_string('coursecatalog', 'theme_edeffinum'));
$PAGE->set_heading(get_string('coursecatalog', 'theme_edeffinum'));

require_login();

// Output starts here.
echo $OUTPUT->header();

// Output a placeholder div for the drawer content.
echo html_writer::div('', 'course-drawer', ['id' => 'course-drawer']);

// Render the custom catalog content.
$renderer = $PAGE->get_renderer('core');
/**
 * @var $renderer \theme_edeffinum\output\core_renderer
 */
echo $renderer->edeffinum_catalog();

// Output the page footer.
echo $OUTPUT->footer();
