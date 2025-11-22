<?php
// FILE: /config/app.php

/**
 * SplashDesk - Application Configuration
 *
 * General application settings
 *
 * @package SplashDesk
 * @version 1.0.0
 */

return [
    'name' => getenv('APP_NAME') ?: 'SplashDesk',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => getenv('APP_DEBUG') === 'true',
    'url' => getenv('APP_URL') ?: 'http://localhost',
    'timezone' => getenv('APP_TIMEZONE') ?: 'UTC',

    // Session configuration
    'session' => [
        'lifetime' => (int) (getenv('SESSION_LIFETIME') ?: 7200),
        'path' => '/',
        'domain' => null,
        'secure' => false,
        'httponly' => true,
    ],

    // File upload configuration
    'upload' => [
        'max_size' => (int) (getenv('MAX_UPLOAD_SIZE') ?: 10485760), // 10MB default
        'allowed_extensions' => explode(',', getenv('ALLOWED_EXTENSIONS') ?: 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,txt,zip'),
        'path' => __DIR__ . '/../storage/uploads/',
    ],

    // Pagination
    'per_page' => 20,

    // Ticket numbering
    'ticket_prefix' => 'SD',
    'ticket_number_length' => 6,
];
