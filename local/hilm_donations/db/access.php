<?php
// Capabilities for local_hilm_donations.

defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/hilm_donations:manage' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ],
    ],
];
