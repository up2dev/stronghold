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

    /*
     * Routes without permission, open to any logged-in user. This list replaces
     * the one of Rivet, repeated here.
     */
    'route_exceptions' => [
        'auth:*',
        'auth/login:*',
        'auth/refresh:*',
        'auth/logout:*',
        'auth/user/email/{token}:*',
        'auth/user/login:*',
        'auth/pwd/*:*',
        'auth/2fa/*:*',
        'auth/notification*:*',
    ],
];
