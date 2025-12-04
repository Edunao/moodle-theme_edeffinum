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
 * Theme edeffinum settings file.
 *
 * @package    theme_edeffinum
 * @copyright   2025 Edunao SAS (contact@edunao.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings = new theme_boost_admin_settingspage_tabs('themesettingedeffinum', get_string('pluginname', 'theme_edeffinum'));
    $page = new admin_settingpage('theme_edeffinum_general', get_string('pluginname', 'theme_edeffinum'));

    $setting = new admin_setting_configtext(
        'theme_edeffinum/block06_button1_text',
        get_string('block06_button1_text', 'theme_edeffinum'),
        get_string('block06_button1_text_desc', 'theme_edeffinum'),
        get_string('block06button', 'theme_edeffinum'),
        PARAM_TEXT
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configtext(
        'theme_edeffinum/block06_button1_url',
        get_string('block06_button1_url', 'theme_edeffinum'),
        get_string('block06_button1_url_desc', 'theme_edeffinum'),
        '#',
        PARAM_URL
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configtext(
        'theme_edeffinum/block06_button2_text',
        get_string('block06_button2_text', 'theme_edeffinum'),
        get_string('block06_button2_text_desc', 'theme_edeffinum'),
        get_string('block06button', 'theme_edeffinum'),
        PARAM_TEXT
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configtext(
        'theme_edeffinum/block06_button2_url',
        get_string('block06_button2_url', 'theme_edeffinum'),
        get_string('block06_button2_url_desc', 'theme_edeffinum'),
        '#',
        PARAM_URL
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configtext(
        'theme_edeffinum/block06_button3_text',
        get_string('block06_button3_text', 'theme_edeffinum'),
        get_string('block06_button3_text_desc', 'theme_edeffinum'),
        get_string('block06button', 'theme_edeffinum'),
        PARAM_TEXT
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configtext(
        'theme_edeffinum/block06_button3_url',
        get_string('block06_button3_url', 'theme_edeffinum'),
        get_string('block06_button3_url_desc', 'theme_edeffinum'),
        '#',
        PARAM_URL
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $name        = 'theme_edeffinum/block03enabled';
    $title       = get_string('block03enabled', 'theme_edeffinum');
    $desc        = get_string('block03enableddesc', 'theme_edeffinum');
    $setting     = new admin_setting_configcheckbox($name, $title, $desc, 1);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $name        = 'theme_edeffinum/block03design';
    $title       = get_string('block03design', 'theme_edeffinum');
    $desc        = get_string('block03designdesc', 'theme_edeffinum');
    $default     = 1;
    $options     = [1 => '1', 2 => '2', 3 => '3'];
    $setting     = new admin_setting_configselect($name, $title, $desc, $default, $options);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $name    = 'theme_edeffinum/block03_domain_header';
    $title   = get_string('block03_domain_header', 'theme_edeffinum');
    $desc    = get_string('block03_domain_header_desc', 'theme_edeffinum');
    $default = get_string('block03domaindefault', 'theme_edeffinum');
    $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_TEXT);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $name    = 'theme_edeffinum/block03_domain_count';
    $title   = get_string('block03_domain_count', 'theme_edeffinum');
    $desc    = get_string('block03_domain_count_desc', 'theme_edeffinum');
    $default = 3;
    $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_INT);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    for ($i = 1; $i <= 6; $i++) {
        // Icon.
        $name    = "theme_edeffinum/block03_domain_icon{$i}";
        $title   = get_string('block03icon', 'theme_edeffinum', ['block' => $i]);
        $desc    = get_string('block03icondesc', 'theme_edeffinum', ['block' => $i]);
        $default = get_string("block03icondefault{$i}", 'theme_edeffinum', ['block' => $i]);
        $options = theme_almondb_get_core_icon_list();
        $setting = new admin_setting_configselect($name, $title, $desc, $default, $options);
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);

        // Title.
        $name    = "theme_edeffinum/block03_domain_title{$i}";
        $title   = get_string('block03title', 'theme_edeffinum', ['block' => $i]);
        $desc    = get_string('block03titledesc', 'theme_edeffinum', ['block' => $i]);
        $default = get_string('block03titledefault', 'theme_edeffinum', ['block' => $i]);
        $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_TEXT);
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);

        // Caption.
        $name    = "theme_edeffinum/block03_domain_caption{$i}";
        $title   = get_string('block03caption', 'theme_edeffinum', ['block' => $i]);
        $desc    = get_string('block03captiondesc', 'theme_edeffinum', ['block' => $i]);
        $default = get_string('block03captiondefault', 'theme_edeffinum', ['block' => $i]);
        $setting = new admin_setting_confightmleditor($name, $title, $desc, $default);
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);

        // Link.
        $name    = "theme_edeffinum/block03_domain_link{$i}";
        $title   = get_string('block03link', 'theme_edeffinum', ['block' => $i]);
        $desc    = get_string('block03linkdesc', 'theme_edeffinum', ['block' => $i]);
        $default = get_string('buttonlink', 'theme_edeffinum', ['block' => $i]);
        $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_URL);
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);
    }

    $name    = 'theme_edeffinum/block03_tech_header';
    $title   = get_string('block03_tech_header', 'theme_edeffinum');
    $desc    = get_string('block03_tech_header_desc', 'theme_edeffinum');
    $default = get_string('block03techdefault', 'theme_edeffinum');
    $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_TEXT);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $name    = 'theme_edeffinum/block03_tech_count';
    $title   = get_string('block03_tech_count', 'theme_edeffinum');
    $desc    = get_string('block03_tech_count_desc', 'theme_edeffinum');
    $default = 3;
    $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_INT);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    for ($i = 1; $i <= 6; $i++) {
        $name    = "theme_edeffinum/block03_tech_icon{$i}";
        $title   = get_string('block03icon', 'theme_edeffinum', ['block' => $i]);
        $desc    = get_string('block03icondesc', 'theme_edeffinum', ['block' => $i]);
        $default = get_string("block03icondefault{$i}", 'theme_edeffinum', ['block' => $i]);
        $options = theme_almondb_get_core_icon_list();
        $setting = new admin_setting_configselect($name, $title, $desc, $default, $options);
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);

        $name    = "theme_edeffinum/block03_tech_title{$i}";
        $title   = get_string('block03title', 'theme_edeffinum', ['block' => $i]);
        $desc    = get_string('block03titledesc', 'theme_edeffinum', ['block' => $i]);
        $default = get_string('block03titledefault', 'theme_edeffinum', ['block' => $i]);
        $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_TEXT);
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);

        $name    = "theme_edeffinum/block03_tech_caption{$i}";
        $title   = get_string('block03caption', 'theme_edeffinum', ['block' => $i]);
        $desc    = get_string('block03captiondesc', 'theme_edeffinum', ['block' => $i]);
        $default = get_string('block03captiondefault', 'theme_edeffinum', ['block' => $i]);
        $setting = new admin_setting_confightmleditor($name, $title, $desc, $default);
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);

        $name    = "theme_edeffinum/block03_tech_link{$i}";
        $title   = get_string('block03link', 'theme_edeffinum', ['block' => $i]);
        $desc    = get_string('block03linkdesc', 'theme_edeffinum', ['block' => $i]);
        $default = get_string('buttonlink', 'theme_edeffinum', ['block' => $i]);
        $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_URL);
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);
    }

    // Bloc 21 : Bibliothèque d'assets.

    // Activer ou désactiver le bloc.
    $name = 'theme_edeffinum/block21enabled';
    $title = get_string('block21enabled', 'theme_edeffinum');
    $desc = get_string('block21enabled_desc', 'theme_edeffinum');
    $setting = new admin_setting_configcheckbox($name, $title, $desc, 1);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Titre principal.
    $name = 'theme_edeffinum/block21_title';
    $title = get_string('block21_title', 'theme_edeffinum');
    $desc = get_string('block21_title_desc', 'theme_edeffinum');
    $default = get_string('block21_title_default', 'theme_edeffinum');
    $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_TEXT);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Texte secondaire.
    $name = 'theme_edeffinum/block21_subtext';
    $title = get_string('block21_subtext', 'theme_edeffinum');
    $desc = get_string('block21_subtext_desc', 'theme_edeffinum');
    $default = get_string('block21_subtext_default', 'theme_edeffinum');
    $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_TEXT);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // 3 images.
    for ($i = 1; $i <= 3; $i++) {
        $name = "theme_edeffinum/block21_image{$i}";
        $title = get_string('block21_image', 'theme_edeffinum', $i);
        $desc = get_string('block21_image_desc', 'theme_edeffinum', $i);
        $setting = new admin_setting_configstoredfile($name, $title, $desc, "block21_image{$i}");
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);
    }

    // Texte du bouton.
    $name = 'theme_edeffinum/block21_button_text';
    $title = get_string('block21_button_text', 'theme_edeffinum');
    $desc = get_string('block21_button_text_desc', 'theme_edeffinum');
    $default = get_string('block21_button_text_default', 'theme_edeffinum');
    $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_TEXT);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // URL du bouton.
    $name = 'theme_edeffinum/block21_button_url';
    $title = get_string('block21_button_url', 'theme_edeffinum');
    $desc = get_string('block21_button_url_desc', 'theme_edeffinum');
    $default = '#';
    $setting = new admin_setting_configtext($name, $title, $desc, $default, PARAM_URL);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);


    // Variable $body-color.
    // We use an empty default value because the default colour should come from the preset.
    $name = 'theme_edeffinum/brandcolor';
    $title = get_string('brandcolor', 'theme_edeffinum');
    $description = get_string('brandcolor_desc', 'theme_edeffinum');
    $setting = new admin_setting_configcolourpicker($name, $title, $description, '');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Frontpage color palet.
    $name = 'theme_edeffinum/sitecolor';
    $title = get_string('sitecolor', 'theme_edeffinum');
    $description = get_string('sitecolor_desc', 'theme_edeffinum');
    $setting = new admin_setting_configcolourpicker($name, $title, $description, '');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Must add the page after definiting all the settings!
    $settings->add($page);

    // Create a new settings page for partners.
    $partnerspage = new admin_settingpage(
        'theme_edeffinum_partners',
        get_string('partnerssettings', 'theme_edeffinum')
    );

    // Each line supports up to 8 logos (repeatable groups).
    for ($line = 1; $line <= 3; $line++) {
        for ($slot = 1; $slot <= 8; $slot++) {
            $partnerid = "partner{$line}_{$slot}";
            $idimg = "theme_edeffinum/{$partnerid}_image";
            $idlink = "theme_edeffinum/{$partnerid}_link";
            $idalt = "theme_edeffinum/{$partnerid}_alt";

            $partnerspage->add(new admin_setting_configstoredfile(
                $idimg,
                get_string('partnerimage', 'theme_edeffinum', ['line' => $line, 'slot' => $slot]),
                '',
                $partnerid
            ));

            $partnerspage->add(new admin_setting_configtext(
                $idlink,
                get_string('partnerlink', 'theme_edeffinum', ['line' => $line, 'slot' => $slot]),
                '',
                '',
                PARAM_URL
            ));

            $partnerspage->add(new admin_setting_configtext(
                $idalt,
                get_string('partneralt', 'theme_edeffinum', ['line' => $line, 'slot' => $slot]),
                '',
                '',
                PARAM_TEXT
            ));
        }
    }

    $settings->add($partnerspage);

}
