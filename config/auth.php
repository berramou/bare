<?php

/**
 * Authentication and permissions.
 */

declare(strict_types=1);

use App\Auth\EloquentUserProvider;

return [
    'user_provider' => EloquentUserProvider::class,

    // Permissions of each role. Logged in users also get the "authenticated"
    // ones, and user 1 (the superadmin) is allowed everything.
    'roles' => [
        'anonymous' => [],
        'authenticated' => [],
        'admin' => ['user.create', 'user.list'],
    ],
];
