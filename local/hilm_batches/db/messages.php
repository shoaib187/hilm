<?php
// Message provider registration for HILM Zoom Class Invitations.

defined('MOODLE_INTERNAL') || die();

$messageproviders = [
    'zoom_invitation' => [
        'defaults' => [
            'popup' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
            'email' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
        ],
    ],
];
