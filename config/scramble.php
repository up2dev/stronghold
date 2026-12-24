<?php

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;
use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;

/*
 * Documentation of the routes, computed from the code: http://localhost:8000/docs/api.
 */

return [
    'info' => [
        'version' => '1.0.0',
        'description' => 'Log in with `POST /auth/login`, then give the second factor: the answer contains the token.',
    ],

    'renderers' => [
        'elements' => [
            'view' => 'docs',
            'theme' => 'light',
            'logo' => '/images/logo.png',
            'tryItCredentialsPolicy' => 'omit',
            'layout' => 'responsive',
            'router' => 'hash',
        ],
    ],

    'middleware' => [RestrictedDocsAccess::class],

    // The routes that need a token.
    'security_strategy' => [
        MiddlewareAuthSecurityStrategy::class,
        ['middleware' => ['rivet.auth:sanctum']],
    ],
];
