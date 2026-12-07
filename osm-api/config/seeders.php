<?php

return [
    'admin_user' => [
        'name' => env('SEED_ADMIN_NAME', 'System Admin'),
        'email' => env('SEED_ADMIN_EMAIL', 'admin@example.test'),
        'password' => env('SEED_ADMIN_PASSWORD', 'Lucky@1234'),
        'role_slug' => env('SEED_ADMIN_ROLE_SLUG', 'admin'),
    ],
];
