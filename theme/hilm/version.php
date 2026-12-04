<?php
// This file is part of Moodle - http://moodle.org/
//
// HILM Institute LMS Theme (theme_hilm)
// Built as a modern Boost child theme for structured, batch-based Islamic & academic education.

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'theme_hilm';
$plugin->version   = 2026120100;
$plugin->requires  = 2024100700; // Moodle 4.5 LTS or higher.
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.0.0 (HILM Institute Edition)';
$plugin->dependencies = [
    'theme_boost' => 2024100700,
];
