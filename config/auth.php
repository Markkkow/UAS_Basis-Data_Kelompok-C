<?php

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'pedagang'),
        'passwords' => env('AUTH_PASSWORD_BROKER'),
    ],

    'guards' => [

        'pedagang' => [
            'driver' => 'session',
            'provider' => 'pedagangs',
        ],

        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ],

    'providers' => [

        'pedagangs' => [
            'driver' => 'eloquent',
            'model' => App\Models\Pedagang::class,
        ],

        'admins' => [
            'driver' => 'eloquent',
            'model' => App\Models\Admin::class,
        ],
    ],

    'passwords' => [],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];