<?php
declare(strict_types=1);

return [
    'name'     => getenv('APP_NAME') ?: 'Alipurduar Heritage Society',
    'env'      => getenv('APP_ENV') ?: 'production',
    'debug'    => filter_var(getenv('APP_DEBUG') ?: false, FILTER_VALIDATE_BOOLEAN),
    'url'      => rtrim(getenv('APP_URL') ?: '', '/'),
    'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Kolkata',
    'paths'    => [
        'root'    => dirname(__DIR__),
        'public'  => dirname(__DIR__) . '/public',
        'uploads' => dirname(__DIR__) . '/public/uploads',
        'storage' => dirname(__DIR__) . '/storage',
        'data'    => dirname(__DIR__) . '/storage/data',
        'logs'    => dirname(__DIR__) . '/storage/logs',
    ],
];
