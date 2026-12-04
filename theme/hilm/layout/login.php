<?php
// This file is part of Moodle - http://moodle.org/
//
// Custom split-screen login layout for HILM Institute LMS (theme_hilm).

defined('MOODLE_INTERNAL') || die();

$bodyattributes = $OUTPUT->body_attributes(['hilm-login-page']);
$hilmcontext = theme_hilm_get_template_context();

$templatecontext = array_merge($hilmcontext, [
    'output' => $OUTPUT,
    'bodyattributes' => $bodyattributes,
    'maincontent' => $OUTPUT->main_content(),
]);

echo $OUTPUT->render_from_template('theme_hilm/login', $templatecontext);
