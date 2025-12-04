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
 * The configuration for theme_edeffinum is defined here.
 *
 * @package     theme_edeffinum
 * @copyright   2025 Edunao SAS (contact@edunao.com)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// This line protects the file from being accessed by a URL directly.
defined('MOODLE_INTERNAL') || die();

// Var $THEME is defined before this page is included and we can define settings by adding properties to this global object.

/* The first setting we need is the name of the theme. This should be the last part of the component name, and the same
 As the directory name for our theme. */
$THEME->name = 'edeffinum';

/* This setting list the style sheets we want to include in our theme. Because we want to use SCSS instead of CSS - we won't
list any style sheets. If we did we would list the name of a file in the /style/ folder for our theme without any css file
extensions. */
$THEME->sheets = [];

/* This is a setting that can be used to provide some styling to the content in the TinyMCE text editor. This is no longer the
default text editor and "Atto" does not need this setting so we won't provide anything. If we did it would work the same
as the previous setting - listing a file in the /styles/ folder. */
$THEME->editor_sheets = [];

/* This is a critical setting. We want to inherit from theme_boost because it provides a great starting point for SCSS bootstrap4
themes. We could add more than one parent here to inherit from multiple parents, and if we did they would be processed in
order of importance (later themes overriding earlier ones). Things we will inherit from the parent theme include
styles and mustache templates and some (not all) settings. */
$THEME->parents = ['almondb', 'boost'];
$THEME->sheets = [];
$THEME->usefallback = true;
$THEME->prescsscallback = 'theme_edeffinum_get_pre_scss';
$THEME->scss = function (theme_config $theme): string {
    return theme_edeffinum_get_main_scss_content($theme);
};
$THEME->extrascsscallback = 'theme_edeffinum_get_extra_scss';

$THEME->layouts = [
    // The site home page.
    'frontpage' => [
        'file' => 'frontpage.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['nonavbar' => true],
    ],
];

$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
// By default, all boost theme do not need their titles displayed.
$THEME->activityheaderconfig = [
    'notitle' => true,
];
