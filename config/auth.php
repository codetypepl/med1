<?php

declare(strict_types=1);

return [

    'defaults' => [
        'guard' => 'web',
        'passwords' => 'patients',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'patients',
        ],

        'api' => [
            'driver' => 'jwt',
            'provider' => 'patients',
        ],
    ],

    'providers' => [
        'patients' => [
            'driver' => 'eloquent',
            'model' => App\Models\Patient::class,
        ],
    ],

    'passwords' => [
        'patients' => [
            'provider' => 'patients',
            'table' => 'password_resets',
            'expire' => 60,
        ],
    ],

    'password_timeout' => 10800,

];