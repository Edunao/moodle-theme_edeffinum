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
 * Plugin lib.
 *
 * @package    theme_edeffinum
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialize the page using AlmondB's logic (menus, drawers, etc.).
 */
function theme_edeffinum_page_init(moodle_page $PAGE): void {
    $PAGE->requires->css('/theme/almondb/style/frontpage.css');
    $PAGE->requires->css('/theme/almondb/style/splide.min.css');
    $PAGE->requires->js('/theme/almondb/js/splide.min.js');

    $homestr = get_string('home');
    // Inject JavaScript to handle accessibility alt/role logic on images.
    $js = <<<JS
        document.querySelectorAll('img').forEach(function(image) {
            const alt = image.getAttribute('alt');
            const hasEmptyAlt = alt === '' || alt === null;

            // Special case: logo above navbar → prepend "Accueil "
            const logoContainer = document.querySelector('#logo-above-navbar img');
            if (image === logoContainer) {
                image.setAttribute('alt', '$homestr ' + (alt || ''));
                return;
            }

            if (hasEmptyAlt) {
                // Decorative image → must be ignored by assistive technologies.
                image.setAttribute('alt', '');
                image.setAttribute('aria-hidden', 'true');

                // Remove any accidental role if present.
                if (image.hasAttribute('role')) {
                    image.removeAttribute('role');
                }
            }
        });

        // Remove drawer logo (duplicate + hidden = accessibility error)
        const drawerLogoLink = document.querySelector('.drawerheader a[data-region="site-home-link"]');
        if (drawerLogoLink) {
            drawerLogoLink.remove();
        }

        // Clean wrong ARIA roles in Moodle dropdowns to avoid accessibility audit errors (keep tabindex behavior untouched)
        document.querySelectorAll('#navbarhy [role="menu"]').forEach(function(menu) {

            // Remove ARIA menu role from empty dropdowns
            if (!menu.querySelector('a, button, [role="menuitem"]')) {
                menu.removeAttribute('role');
                return;
            }

            // Clean ARIA roles that trigger audit issues
            menu.removeAttribute('role');
            menu.querySelectorAll('[role="menuitem"]').forEach(function(item) {
                item.removeAttribute('role');
            });
        });

    JS;

    $PAGE->requires->js_init_code($js);
}

/**
 * PRE-SCSS: Inject variables before any imports.
 * Exposes admin settings as SCSS variables.
 */
function theme_edeffinum_get_pre_scss(theme_config $theme): string {
    $scss = "";

    // Body brand color.
    if (!empty($theme->settings->brandcolor)) {
        $scss .= '$brand-color: ' . $theme->settings->brandcolor . ";\n";
    }

    // Accent site color.
    if (!empty($theme->settings->sitecolor)) {
        $scss .= '$site-color: ' . $theme->settings->sitecolor . ";\n";
    }

    return $scss;
}

/**
 * MAIN SCSS: Return the full SCSS content including parent preset and custom preset.
 */
function theme_edeffinum_get_main_scss_content(theme_config $theme): string {
    return file_get_contents(__DIR__ . '/scss/presets/edeffinum.scss');
}


/**
 * EXTRA-SCSS: Inject additional SCSS after all imports.
 * Leverage AlmondB's extra SCSS logic.
 */
function theme_edeffinum_get_extra_scss(theme_config $theme): string {
    $themeparent = theme_config::load('almondb');
    return theme_almond_get_extra_scss($themeparent);
}

/**
 * Build context for frontpage block06 (call-to-action block).
 */
function theme_edeffinum_frontpageblock06(): array {
    global $OUTPUT;
    $themechild  = theme_config::load('edeffinum');
    $themeparent = theme_config::load('almondb');

    $get = function($name) use ($themechild, $themeparent) {
        if (!empty($themechild->settings->$name)) {
            return $themechild->settings->$name;
        }
        return $themeparent->settings->$name ?? null;
    };

    $ctx = ['block06enabled' => !empty($get('block06enabled'))];
    if (!$ctx['block06enabled']) {
        return $ctx;
    }

    $ctx['block06color']  = $get('block06color');
    $ctx['block06design' . $get('block06design')] = true;
    $ctx['block06header']  = format_string(str_replace('-', '&#8209;', $get('block06header')));
    $ctx['block06caption'] = format_text($get('block06caption'));

    $img = $themechild->setting_file_url('sliderimageblock06img', 'sliderimageblock06img')
        ?: $themeparent->setting_file_url('sliderimageblock06img', 'sliderimageblock06img')
            ?: $OUTPUT->image_url('almondb/block06/1', 'theme')->out(false);
    $ctx['block06image'] = $img;

    // Button 1 (fallback to parent single button if empty).
    $text1 = $get('block06_button1_text') ?? $get('block06button');
    $link1 = $get('block06_button1_url') ?? $get('block06buttonlink');
    $ctx['block06button1']     = format_string($text1);
    $ctx['block06buttonlink1'] = $link1;

    // Button 2 and 3.
    $ctx['block06button2']     = format_string($get('block06_button2_text'));
    $ctx['block06buttonlink2'] = $get('block06_button2_url');
    $ctx['block06button3']     = format_string($get('block06_button3_text'));
    $ctx['block06buttonlink3'] = $get('block06_button3_url');

    return $ctx;
}


/**
 * Frontpage block07.
 * @return url
 */
function theme_edeffinum_frontpageblock07() {
    GLOBAL  $CFG, $DB, $OUTPUT;
    $rootcatid = $DB->get_field('course_categories', 'id', ['idnumber' => 'IOOT']);
    if (!$rootcatid) {
        $templatecontext['block07enabled'] = false;
        $templatecontext['block07teacherenabled'] = false;
        return $templatecontext;
    }

    $theme = theme_config::load('almondb');
    $templatecontext['block07enabled'] = $theme->settings->block07enabled;
    $templatecontext['block07teacherenabled'] = $theme->settings->block07teacherenabled;
    if (empty($templatecontext['block07enabled'])) {
        return $templatecontext;
    }
    $templatecontext['block07design'.$theme->settings->block07design] = $theme->settings->block07design;
    $templatecontext['block07header'] = format_string($theme->settings->block07header);
    $templatecontext['block07button'] = format_string($theme->settings->block07button);
    $templatecontext['block07buttonlink'] = $theme->settings->block07buttonlink;
    $templatecontext['block07fullname'] = 0;
    $templatecontext['block07shortname'] = 0;
    if ($theme->settings->block07title == 'shortname') {
        $templatecontext['block07shortname'] = 1;
    } else {
        $templatecontext['block07fullname'] = 1;
    }
    require_once( $CFG->libdir . '/filelib.php' );
    $count = $theme->settings->block07count;
    // SQL Server.
    if ($CFG->dbtype === 'sqlsrv') {
        $sql = "SELECT TOP ". $count ." c.id, c.fullname, c.shortname, c.summary, c.timemodified, c.category, c.visible";
    } else {
        $sql = "SELECT  c.id, c.fullname, c.shortname, c.summary, c.timemodified, c.category, c.visible";
    }
    $sql = $sql." FROM {course} c
              JOIN {course_categories} cc ON cc.id = c.category";
    $sql = $sql." WHERE c.visible = 1 AND (cc.idnumber = :catidnumber OR cc.path LIKE :pathlike)";
    $sql = $sql." ORDER BY c.fullname ASC";
    if ($CFG->dbtype != 'sqlsrv') {
        $sql = $sql." LIMIT ". $count;
    }
    $params = [
        'catidnumber' => 'IOOT',
        'pathlike' => '%/' . $rootcatid . '/%',
    ];
    $courses = $DB->get_records_sql($sql, $params);
    foreach ($courses as $id => $course) {
        $category = $DB->get_record('course_categories', ['id' => $course->category]);
        if (!empty($category)) {
            $course->categoryName = $category->name;
            $course->categoryId = $category->id;
            $allcourses[$id] = $course;
        }
    };
    $j = 0;
    $sql = "SELECT  en.id, en.courseid, en.cost, en.currency";
    $sql = $sql." FROM {enrol} en";
    $sql = $sql." WHERE en.courseid = :courseid and en.status = 0 and en.cost != 'NULL'";
    $templatecontext['block07priceshow'] = $theme->settings->block07priceshow;
    if (!empty($allcourses)) {
        foreach ($allcourses as $id => $course) {
            $context = context_course::instance($id);
            $summary = file_rewrite_pluginfile_urls($course->summary, 'pluginfile.php',
                $context->id, 'course', 'summary', false);
            $templatecontext['block07'][$j]['fullname'] = format_string($course->fullname);
            $templatecontext['block07'][$j]['shortname'] = format_string($course->shortname);
            $templatecontext['block07'][$j]['summary'] = format_text($summary);
            $templatecontext['block07'][$j]['update'] = gmdate("M d,Y", $course->timemodified);
            $templatecontext['block07'][$j]['categoryName'] = format_string($course->categoryName);
            $templatecontext['block07'][$j]['courselink'] = "course/view.php?id=".$id;
            $templatecontext['block07'][$j]['categorylink'] = "course/index.php?categoryid=".$course->categoryId;
            $templatecontext['block07'][$j]['imgurl'] = almondb_get_course_image($id);
            $enrol = $DB->get_records_sql($sql, ['courseid' => $id]);
            if (empty($enrol)) {
                $templatecontext['block07'][$j]['currency'] = get_string('block07enrol', 'theme_almondb');
            } else {
                foreach ($enrol as $enrols) {
                    $templatecontext['block07'][$j]['cost'] = $enrols->cost;
                    $templatecontext['block07'][$j]['currency'] = $enrols->currency;
                };
            }
            $context = context_course::instance($id);
            $role = $theme->settings->block07studentrole;
            $students = get_role_users($role, $context);
            $templatecontext['block07'][$j]['studentscount'] = count($students);
            $role = $theme->settings->block07teacherrole;
            $teachers = get_role_users($role, $context);
            if (!empty($theme->settings->block07teacherenabled)) {
                foreach ($teachers as $id => $teacher) {
                    $templatecontext['block07'][$j]['teachername'] = format_string(fullname($teacher));
                    $teacher->imagealt = "teacher";
                    $templatecontext['block07'][$j]['userpicture'] = $OUTPUT->user_picture($teacher);
                }
            }
            $j++;
            if ($j > $count) {
                break;
            }
        };
    }
    return $templatecontext;
}

/**
 * Build context for frontpage block03 (domains & technologies block).
 */
function theme_edeffinum_frontpageblock03(): array {
    global $OUTPUT;
    $themechild  = theme_config::load('edeffinum');
    $themeparent = theme_config::load('almondb');

    $get = function($name) use ($themechild, $themeparent) {
        if (!empty($themechild->settings->$name)) {
            return $themechild->settings->$name;
        }
        return $themeparent->settings->$name ?? null;
    };

    $ctx = ['block03enabled' => !empty($get('block03enabled'))];
    if (!$ctx['block03enabled']) {
        return $ctx;
    }

    $design = $get('block03design') ?: 1;
    $ctx['block03design' . $design] = true;

    $ctx['domain_header'] = format_string(
        $get('block03_domain_header') ?: get_string('block03domaindefault', 'theme_edeffinum')
    );
    $domaincount = (int)($get('block03_domain_count') ?: 3);
    $ctx['domain_items'] = [];

    for ($i = 1; $i <= $domaincount; $i++) {
        $rawicon = $get("block03_domain_icon{$i}") ?: get_string("block03icondefault{$i}", 'theme_edeffinum');
        list($plugin, $icon) = explode(':', $rawicon, 2) + ['', ''];
        if (strpos($icon, '/') !== false) {
            [$unused, $icon] = explode('/', $icon, 2);
        }
        $ctx['domain_items'][] = [
            'iconhtml' => $OUTPUT->pix_icon($icon, '', $plugin ?: 'core', ['class' => 'fa-fw icon fa']),
            'title'    => format_string($get("block03_domain_title{$i}") ?: get_string('block03titledefault', 'theme_edeffinum')),
            'caption'  => $get("block03_domain_caption{$i}") ?: get_string('block03captiondefault', 'theme_edeffinum'),
            'link'     => $get("block03_domain_link{$i}") ?: get_string('buttonlink', 'theme_edeffinum'),
        ];
    }

    $ctx['tech_header'] = format_string($get('block03_tech_header') ?: get_string('block03techdefault', 'theme_edeffinum'));
    $techcount = (int)($get('block03_tech_count') ?: 3);
    $ctx['tech_items'] = [];

    for ($i = 1; $i <= $techcount; $i++) {
        $rawicon = $get("block03_tech_icon{$i}") ?: get_string("block03icondefault{$i}", 'theme_edeffinum');
        list($plugin, $icon) = explode(':', $rawicon, 2) + ['', ''];
        if (strpos($icon, '/') !== false) {
            [$unused, $icon] = explode('/', $icon, 2);
        }
        $ctx['tech_items'][] = [
            'iconhtml' => $OUTPUT->pix_icon($icon, '', $plugin ?: 'core', ['class' => 'fa-fw icon fa']),
            'title'    => format_string($get("block03_tech_title{$i}") ?: get_string('block03titledefault', 'theme_edeffinum')),
            'caption'  => $get("block03_tech_caption{$i}") ?: get_string('block03captiondefault', 'theme_edeffinum'),
            'link'     => $get("block03_tech_link{$i}") ?: get_string('buttonlink', 'theme_edeffinum'),
        ];
    }

    return $ctx;
}

/**
 * Build context for frontpage block21 (assets library block).
 *
 * @return array Context for the Mustache template.
 */
function theme_edeffinum_frontpageblock21(): array {
    global $OUTPUT;

    $themechild  = theme_config::load('edeffinum');
    $themeparent = theme_config::load('almondb');

    $get = function($name) use ($themechild, $themeparent) {
        if (!empty($themechild->settings->$name)) {
            return $themechild->settings->$name;
        }
        return $themeparent->settings->$name ?? null;
    };

    $ctx = ['block21enabled' => !empty($get('block21enabled'))];
    if (!$ctx['block21enabled']) {
        return $ctx;
    }

    $ctx['title']    = format_string($get('block21_title'));
    $ctx['subtext']  = format_string($get('block21_subtext'));
    $ctx['buttontext'] = format_string($get('block21_button_text'));
    $ctx['buttonurl']  = $get('block21_button_url');

    // Get up to 3 images.
    $ctx['images'] = [];
    for ($i = 1; $i <= 3; $i++) {
        $imageurl = $themechild->setting_file_url("block21_image{$i}", "block21_image{$i}")
            ?: $themeparent->setting_file_url("block21_image{$i}", "block21_image{$i}");
        if ($imageurl) {
            $ctx['images'][] = [
                'url' => $imageurl,
                'alignclass' => match($i) {
                    1 => 'align-self-end',
                    2 => 'align-self-start',
                    3 => 'align-self-center',
                },
            ];
        }
    }

    return $ctx;
}

/**
 * Build data context for the "project partners" block.
 *
 * @return array
 */
function theme_edeffinum_get_partners_context(): array {
    $lines = [];
    $theme = theme_config::load('edeffinum');

    for ($line = 1; $line <= 3; $line++) {
        $logos = [];
        for ($slot = 1; $slot <= 8; $slot++) {
            $partnerid   = "partner{$line}_{$slot}";
            $imgsetting  = "{$partnerid}_image";
            $linksetting = "{$partnerid}_link";
            $altsetting  = "{$partnerid}_alt";

            $imageurl = $theme->setting_file_url($imgsetting, $partnerid);

            if (!empty($imageurl)) {
                $link     = $theme->settings->$linksetting ?? '';
                $alt      = $theme->settings->$altsetting ?? '';

                // Normalise link: if not starting with http:// or https://, prepend https://.
                if (!empty($link) && !preg_match('#^https?://#i', $link)) {
                    $link = 'https://' . $link;
                }
                $logos[] = [
                    'image' => $imageurl,
                    'link'  => !empty($link) ? $link : '#',
                    'alt'   => !empty($alt) ? $alt : '',
                ];
            }
        }

        if (!empty($logos)) {
            $count = count($logos);
            $width = round(100 / $count, 4);

            // Inject width for each logo.
            foreach ($logos as &$logo) {
                $logo['width'] = min(25, $width);
            }

            $lines[] = ['logos' => $logos];
        }
    }

    return ['lines' => $lines];
}


/**
 * Initializes course-level custom fields for the theme_edeffinum theme.
 * Creates the custom field category and adds the fields (with options if needed).
 *
 * @return void
 */
function theme_edeffinum_init_customfields() {
    global $DB;

    // Define the list of custom fields: shortname, type, and optional raw options (as arrays).
    $customfields = [
        [
            'shortname' => 'thematic',
            'type' => 'select',
            'options' => [
                'Petite enfance & urgences',
                'Petite enfance & maltraitance',
                'Petite enfance & animation',
                'Transmission médicale',
                'Maintenance industrielle',
                'Hygiène, sécurité & qualité',
                'Bâtiment durable',
                'Création digitale',
                'Développement web',
                'Mobilité et ouverture à l\'international',
                'Citoyenneté européenne',
                'Recrutement',
                'Management & résolution de conflits',
                'Coaching professionnel',
                'Fabrication additive',
                'Plateau technique électrotechnique',
            ],
        ],
        [
            'shortname' => 'techno',
            'type' => 'select',
            'options' => [
                'RV', '360', 'RA', 'JS PC', 'JS',
            ],
        ],
        [
            'shortname' => 'domain',
            'type' => 'select',
            'options' => [
                'Santé',
                'Innovation des entreprises, industries et services',
                'Transition écologique et énergétique',
                'Technologie du numérique',
            ],
        ],
        ['shortname' => 'degree', 'type' => 'select'],
        ['shortname' => 'length', 'type' => 'text'],
        ['shortname' => 'video', 'type' => 'text'],
        ['shortname' => 'downloadlink', 'type' => 'text'],
        ['shortname' => 'targetaudience', 'type' => 'select'],
        ['shortname' => 'languages', 'type' => 'select'],
        ['shortname' => 'skills', 'type' => 'textarea'],
    ];

    // Get or create the custom field category.
    $category = $DB->get_record('customfield_category', [
        'name' => 'Theme Edeffinum',
        'component' => 'core_course',
        'area' => 'course',
        'itemid' => 0,
    ]);

    if (!$category) {
        $category = (object)[
            'name' => 'Theme Edeffinum',
            'component' => 'core_course',
            'area' => 'course',
            'itemid' => 0,
            'sortorder' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ];
        $category->id = $DB->insert_record('customfield_category', $category);
    }

    // Loop through and insert each custom field if it doesn't already exist.
    foreach ($customfields as $fielddef) {
        $shortname = $fielddef['shortname'];

        if (!$DB->record_exists('customfield_field', [
            'shortname' => $shortname,
            'categoryid' => $category->id,
        ])) {
            $configdata = [
                'required' => '0',
                'uniquevalues' => '0',
                'locked' => '0',
                'visibility' => '2',
            ];

            // Add select options to configdata, imploded as newline-separated string.
            if (isset($fielddef['options']) && !empty($fielddef['options'])) {
                $configdata['options'] = implode("\n", $fielddef['options']);
            }

            $field = (object)[
                'categoryid' => $category->id,
                'shortname' => $shortname,
                'name' => get_string($shortname, 'theme_edeffinum'),
                'type' => $fielddef['type'],
                'description' => '',
                'descriptionformat' => FORMAT_HTML,
                'sortorder' => 0,
                'configdata' => json_encode($configdata),
                'timecreated' => time(),
                'timemodified' => time(),
            ];

            $DB->insert_record('customfield_field', $field);
        }
    }
}

/**
 * Serves any files associated with the theme settings.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_edeffinum_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if (
        $context->contextlevel == CONTEXT_SYSTEM && (
            $filearea === 'logo' ||
            $filearea === 'loginbackgroundimage' ||
            $filearea === 'backgroundimage' ||
            substr($filearea, 0, 11) === 'sliderimage' ||
            substr($filearea, 0, 5) === 'block' ||
            substr($filearea, 0, 7) === 'partner' ||
            substr($filearea, 0, 3) === 'img'
        )
    ) {
        $theme = theme_config::load('edeffinum');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    } else {
        send_file_not_found();
    }
}
