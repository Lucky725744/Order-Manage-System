<?php

return [
    'admin_user' => [
        'name' => env('SEED_ADMIN_NAME', 'Lucky'),
        'email' => env('SEED_ADMIN_EMAIL', 'kundanmishra.793@gmail.com'),
        'password' => env('SEED_ADMIN_PASSWORD', 'Lucky@1234'),
        'role_slug' => env('SEED_ADMIN_ROLE_SLUG', 'admin'),
    ],
];
