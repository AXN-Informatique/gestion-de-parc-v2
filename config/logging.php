<?php

return [

    'channels' => [
        'deprecations' => [
            'driver' => 'daily',
            'path' => storage_path('logs/php-deprecation-warnings.log'),
            'days' => 7,
            'replace_placeholders' => true,
        ],

        'artisan_command' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel-command.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => 14,
            'replace_placeholders' => true,
        ],
    ],

];
