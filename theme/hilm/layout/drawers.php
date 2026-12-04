<?php
// This file is part of Moodle - http://moodle.org/
//
// Internal LMS drawers layout inheriting Boost structure with HILM branding & AI assistant.

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/behat/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

$PAGE->requires->js_call_amd('theme_hilm/hilm_ui', 'init');

// Delegate to Boost's drawers layout with HILM AI assistant appended cleanly.
ob_start();
require($CFG->dirroot . '/theme/boost/layout/drawers.php');
$html = ob_get_clean();

$aiwidget = $OUTPUT->render_hilm_ai_widget();
if (!empty($aiwidget)) {
    $html = str_replace('</body>', $aiwidget . '</body>', $html);
}

echo $html;
