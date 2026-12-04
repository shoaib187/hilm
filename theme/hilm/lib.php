<?php
// This file is part of Moodle - http://moodle.org/
//
// Core library callbacks for theme_hilm.

defined('MOODLE_INTERNAL') || die();

/**
 * Returns the main SCSS content combining Boost base with HILM design tokens and styles.
 */
function theme_hilm_get_main_scss_content($theme) {
    global $CFG;

    $scss = '';
    $filename = !empty($theme->settings->preset) ? $theme->settings->preset : 'default.scss';
    $fs = get_file_storage();
    $context = context_system::instance();

    if ($filename === 'default.scss') {
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    } else if ($filename === 'plain.scss') {
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/plain.scss');
    } else {
        $presetfile = $fs->get_file($context->id, 'theme_hilm', 'preset', 0, '/', $filename);
        if ($presetfile) {
            $scss .= $presetfile->get_content();
        } else {
            $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
        }
    }

    $pre = file_get_contents($CFG->dirroot . '/theme/hilm/scss/pre.scss');
    $post = file_get_contents($CFG->dirroot . '/theme/hilm/scss/post.scss');

    return $pre . "\n" . $scss . "\n" . $post;
}

/**
 * Inject dynamic configurable SCSS variables before Boost compilation.
 */
function theme_hilm_get_pre_scss($theme) {
    $scss = '';
    $configurable = [
        'brandprimary' => ['hilm-navy-royal'],
        'brandgold'    => ['hilm-gold'],
        'brandnavy'    => ['hilm-navy-deep'],
    ];

    foreach ($configurable as $configkey => $targets) {
        $value = isset($theme->settings->{$configkey}) ? $theme->settings->{$configkey} : null;
        if (empty($value)) {
            continue;
        }
        foreach ($targets as $target) {
            $scss .= '$' . $target . ': ' . $value . ";\n";
        }
    }

    if (!empty($theme->settings->scsspre)) {
        $scss .= $theme->settings->scsspre;
    }

    return $scss;
}

/**
 * Append admin-defined custom SCSS.
 */
function theme_hilm_get_extra_scss($theme) {
    return !empty($theme->settings->scss) ? $theme->settings->scss : '';
}

/**
 * Serves theme setting files (hero images, custom logos, etc.).
 */
function theme_hilm_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel == CONTEXT_SYSTEM && in_array($filearea, ['logo', 'heroimage', 'ctaimage'])) {
        $theme = theme_config::load('hilm');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    }
    send_file_not_found();
}

/**
 * Helper: Build template context for HILM frontpage, navbar, and footer.
 * Reuses local_hilm_button\renderer for every Solid & Outlined button.
 */
function theme_hilm_get_template_context() {
    global $CFG, $USER, $OUTPUT, $DB;

    $isloggedin = isloggedin() && !isguestuser();
    $isadmin = is_siteadmin();
    $lang = current_language();
    $langshort = strtoupper(substr($lang, 0, 2));
    $isrtl = in_array(substr($lang, 0, 2), ['ar', 'ur', 'fa', 'he']);

    // Fetch live published courses for navbar dropdown / catalog.
    $featuredcourses = [];
    try {
        $courses = $DB->get_records_select(
            'course',
            'id > 1 AND visible = 1',
            null,
            'sortorder ASC',
            'id, fullname, shortname, summary, category, startdate',
            0,
            6
        );
        foreach ($courses as $course) {
            $featuredcourses[] = [
                'id' => $course->id,
                'fullname' => format_string($course->fullname),
                'shortname' => format_string($course->shortname),
                'summary' => shorten_text(strip_tags($course->summary), 130),
                'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
                'startdate' => $course->startdate ? userdate($course->startdate, '%b %Y') : get_string('rollingbatches', 'theme_hilm'),
            ];
        }
    } catch (Exception $e) {
        $featuredcourses = [];
    }

    $urls = [
        'home' => (new moodle_url('/'))->out(false),
        'courses' => (new moodle_url('/course/index.php'))->out(false),
        'search' => (new moodle_url('/course/search.php'))->out(false),
        'dashboard' => (new moodle_url('/my/'))->out(false),
        'login' => (new moodle_url('/sign-in'))->out(false),
        'signup' => (new moodle_url('/sign-up'))->out(false),
        'logout' => (new moodle_url('/login/logout.php', ['sesskey' => sesskey()]))->out(false),
        'donations' => (new moodle_url('/donate'))->out(false),
        'about' => (new moodle_url('/about'))->out(false),
        'contact' => (new moodle_url('/contact'))->out(false),
        'support' => (new moodle_url('/support'))->out(false),
        'howitworks' => (new moodle_url('/how-it-works'))->out(false),
        'forgotpassword' => (new moodle_url('/forgot-password'))->out(false),
        'contactinbox' => (new moodle_url('/contact-inquiries'))->out(false),
        'batches' => (new moodle_url('/batches-admin'))->out(false),
        'mybatches' => (new moodle_url('/my-batches'))->out(false),
        'zoominvites' => (new moodle_url('/zoom-classes'))->out(false),
        'parentportal' => (new moodle_url('/parent-portal'))->out(false),
        'verifycert' => (new moodle_url('/verify-certificate'))->out(false),
        'lang_en' => (new moodle_url('/', ['lang' => 'en']))->out(false),
        'lang_ur' => (new moodle_url('/', ['lang' => 'ur']))->out(false),
        'lang_fr' => (new moodle_url('/', ['lang' => 'fr']))->out(false),
        'lang_ar' => (new moodle_url('/', ['lang' => 'ar']))->out(false),
    ];

    // Build reusable Solid & Outlined buttons via local_hilm_button plugin!
    $hasbtnplugin = class_exists('\local_hilm_button\renderer');
    $makebtn = function(string $label, string $variant, array $opts) use ($hasbtnplugin) {
        if ($hasbtnplugin) {
            return \local_hilm_button\renderer::context($label, $variant, $opts);
        }
        return [
            'label' => $label, 'variant' => $variant, 'surface' => $opts['surface'] ?? 'dark',
            'size' => $opts['size'] ?? 'md', 'href' => $opts['href'] ?? '', 'islink' => !empty($opts['href']),
            'hasarrow' => ($opts['icon'] ?? '') === 'arrow-right', 'extraclass' => $opts['extraclass'] ?? '',
        ];
    };

    return [
        'sitename' => format_string(get_site()->fullname ?: 'Hilm Institute'),
        'isloggedin' => $isloggedin,
        'isadmin' => $isadmin,
        'isrtl' => $isrtl,
        'langshort' => $langshort,
        'currentyear' => date('Y'),
        'logourl' => $OUTPUT->image_url('logo', 'theme_hilm')->out(false),
        'heroimageurl' => $OUTPUT->image_url('hero_quran', 'theme_hilm')->out(false),
        'ctaimageurl' => $OUTPUT->image_url('cta_image', 'theme_hilm')->out(false),
        'urls' => $urls,
        'stats' => [
            'students' => '12,400+',
            'teachers' => '340+',
            'courses' => '58+',
            'countries' => '40+',
        ],
        'featuredcourses' => $featuredcourses,
        'hasfeaturedcourses' => !empty($featuredcourses),
        'aienabled' => (bool)get_config('local_hilm_ai', 'enabled'),
        'userfullname' => $isloggedin ? fullname($USER) : '',
        // Reusable local_hilm_button contexts
        'btn_signin' => $makebtn(get_string('signin', 'theme_hilm'), 'solid', [
            'href' => $urls['login'], 'size' => 'sm', 'surface' => 'dark', 'extraclass' => 'hilm-nav-signin',
        ]),
        'btn_dashboard' => $makebtn(get_string('mydashboard', 'theme_hilm'), 'solid', [
            'href' => $urls['dashboard'], 'size' => 'sm', 'surface' => 'dark', 'extraclass' => 'hilm-nav-signin',
        ]),
        'btn_hero_browse' => $makebtn(get_string('browse_courses', 'theme_hilm'), 'solid', [
            'href' => $urls['courses'], 'size' => 'md', 'surface' => 'dark', 'icon' => 'arrow-right',
        ]),
        'btn_hero_learn' => $makebtn(get_string('learn_more', 'theme_hilm'), 'outline', [
            'href' => '#hilm-about', 'size' => 'md', 'surface' => 'dark',
        ]),
        'btn_guest_explore' => $makebtn(get_string('explore_guest', 'theme_hilm'), 'outline', [
            'href' => $urls['courses'], 'size' => 'md', 'surface' => 'dark',
        ]),
        'btn_cta_browse' => $makebtn(get_string('browse_courses', 'theme_hilm'), 'solid', [
            'href' => $urls['courses'], 'size' => 'md', 'surface' => 'light', 'icon' => 'arrow-right',
        ]),
        'btn_cta_guest' => $makebtn(get_string('explore_guest', 'theme_hilm'), 'outline', [
            'href' => $urls['courses'], 'size' => 'md', 'surface' => 'light',
        ]),
    ];
}
