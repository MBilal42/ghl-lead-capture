<?php

declare(strict_types=1);

/**
 * Copy this file to config.php and fill in real values.
 * config.php is gitignored — never commit real credentials.
 */
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'ghl_lead_capture',
        'user' => 'db_user',
        'pass' => 'db_password',
    ],

    'ghl' => [
        'api_key'     => 'YOUR_GHL_PRIVATE_INTEGRATION_TOKEN',
        'location_id' => 'YOUR_GHL_LOCATION_ID',
    ],

    'notifications' => [
        'to'   => 'team@example.com',
        'from' => 'leads@example.com',
    ],

    // Set to false in production to hide error details from responses.
    'debug' => true,
];
