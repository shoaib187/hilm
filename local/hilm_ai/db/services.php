<?php
// External Web Service registration for local_hilm_ai.

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_hilm_ai_ask' => [
        'classname'     => 'local_hilm_ai\external\ask',
        'description'   => 'Permission-aware read-only AI guidance for Visitor, Student, Parent, and Teacher.',
        'type'          => 'read',
        'ajax'          => true,
        'loginrequired' => false,
    ],
];
