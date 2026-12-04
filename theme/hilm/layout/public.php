<?php
// This file is part of Moodle - http://moodle.org/
//
// Clean public page layout (HILM Royal Navy Navbar + Light Canvas + 4-Column Footer)
// Used by public-facing pages such as Support HILM Donations.

defined('MOODLE_INTERNAL') || die();

$PAGE->requires->js_call_amd('theme_hilm/hilm_ui', 'init');

$bodyattributes = $OUTPUT->body_attributes(['hilm-public-page']);
$hilmcontext = theme_hilm_get_template_context();

$templatecontext = array_merge($hilmcontext, [
    'output' => $OUTPUT,
    'bodyattributes' => $bodyattributes,
    'maincontent' => $OUTPUT->main_content(),
    'aiwidget' => $OUTPUT->render_hilm_ai_widget(),
]);

echo $OUTPUT->render_from_template('theme_hilm/public', $templatecontext);
