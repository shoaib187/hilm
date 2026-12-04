<?php
// This file is part of Moodle - http://moodle.org/
//
// Custom frontpage layout for HILM Institute LMS (theme_hilm).

defined('MOODLE_INTERNAL') || die();

$PAGE->requires->js_call_amd('theme_hilm/hilm_ui', 'init');

$bodyattributes = $OUTPUT->body_attributes(['hilm-frontpage']);
$hilmcontext = theme_hilm_get_template_context();

$templatecontext = array_merge($hilmcontext, [
    'output' => $OUTPUT,
    'bodyattributes' => $bodyattributes,
    'maincontent' => $OUTPUT->main_content(),
    'aiwidget' => $OUTPUT->render_hilm_ai_widget(),
]);

echo $OUTPUT->render_from_template('theme_hilm/frontpage', $templatecontext);
