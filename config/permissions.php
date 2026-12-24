<?php

return [
    /*
     * Permissions without route: the pages of the front, and the exemption
     * from two-factor authentication.
     */
    'additional' => [
        'DUMMY_ADMINISTRATION',
        'DUMMY_STYLEGUIDE',
        'DUMMY_TOOLS',
        'DUMMY_LOGS',
        'RIVET_BYPASS_2FA',
    ],
];
