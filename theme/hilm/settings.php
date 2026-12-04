<?php
// This file is part of Moodle - http://moodle.org/
//
// Site Administration settings for theme_hilm.

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings = new theme_boost_admin_settingspage_tabs('themesettinghilm', get_string('configtitle', 'theme_hilm'));

    // Tab 1: General & Brand Identity.
    $page = new admin_settingpage('theme_hilm_general', get_string('generalsettings', 'theme_hilm'));

    $page->add(new admin_setting_configcolourpicker(
        'theme_hilm/brandnavy',
        get_string('brandnavy', 'theme_hilm'),
        get_string('brandnavy_desc', 'theme_hilm'),
        '#031329'
    ));

    $page->add(new admin_setting_configcolourpicker(
        'theme_hilm/brandprimary',
        get_string('brandprimary', 'theme_hilm'),
        get_string('brandprimary_desc', 'theme_hilm'),
        '#1C396E'
    ));

    $page->add(new admin_setting_configcolourpicker(
        'theme_hilm/brandgold',
        get_string('brandgold', 'theme_hilm'),
        get_string('brandgold_desc', 'theme_hilm'),
        '#C6A15B'
    ));

    $page->add(new admin_setting_configstoredfile(
        'theme_hilm/logo',
        get_string('logo', 'theme_hilm'),
        get_string('logo_desc', 'theme_hilm'),
        'logo'
    ));

    $page->add(new admin_setting_configstoredfile(
        'theme_hilm/heroimage',
        get_string('heroimage', 'theme_hilm'),
        get_string('heroimage_desc', 'theme_hilm'),
        'heroimage'
    ));

    $settings->add($page);

    // Tab 2: Frontpage Content & Stats.
    $page = new admin_settingpage('theme_hilm_frontpage', get_string('frontpagesettings', 'theme_hilm'));

    $page->add(new admin_setting_configtext(
        'theme_hilm/heroeyebrow',
        get_string('heroeyebrow', 'theme_hilm'),
        '',
        'A Structured LMS For The Ummah',
        PARAM_TEXT
    ));

    $page->add(new admin_setting_configtextarea(
        'theme_hilm/herodescription',
        get_string('herodescription_setting', 'theme_hilm'),
        '',
        'A complete Learning Management System combining live classes, controlled recordings, assignments, exams, parent monitoring, and certificates — all structured around teacher-led batches.',
        PARAM_TEXT
    ));

    $settings->add($page);

    // Tab 3: Advanced SCSS.
    $page = new admin_settingpage('theme_hilm_advanced', get_string('advancedsettings', 'theme_hilm'));

    $page->add(new admin_setting_scsscode(
        'theme_hilm/scsspre',
        get_string('rawscsspre', 'theme_hilm'),
        get_string('rawscsspre_desc', 'theme_hilm'),
        '',
        PARAM_RAW
    ));

    $page->add(new admin_setting_scsscode(
        'theme_hilm/scss',
        get_string('rawscss', 'theme_hilm'),
        get_string('rawscss_desc', 'theme_hilm'),
        '',
        PARAM_RAW
    ));

    $settings->add($page);
}
