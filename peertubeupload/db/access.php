<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Capability to access the PeerTube upload page.
 *
 * By default this is granted to the standard Moodle "editingteacher"
 * role (Trainer/in mit Bearbeitungsrecht) in any course context, and to
 * managers. It is deliberately NOT granted to students.
 */
$capabilities = [
    'local/peertubeupload:upload' => [
        'captype'      => 'write',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes'   => [
            'editingteacher' => CAP_ALLOW,
            'manager'        => CAP_ALLOW,
        ],
    ],
];
