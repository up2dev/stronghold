<?php

return [
    'connections' => [
        // Only used by the journal (see README.md).
        'mongodb' => [
            'driver' => 'mongodb',
            'host' => env('MONGO_HOST', 'mongo'),
            'port' => env('MONGO_PORT', 27017),
            'database' => env('MONGO_DATABASE', 'logs'),
            'username' => env('MONGO_USERNAME'),
            'password' => env('MONGO_PASSWORD'),
            'options' => ['database' => 'admin'],
        ],
    ],
];
