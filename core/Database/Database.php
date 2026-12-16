<?php

declare(strict_types=1);

namespace Bare\Database;

use Bare\Support\Env;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Sets up the Eloquent ORM from environment variables.
 */
class Database
{
    /**
     * Connects Eloquent, and makes the connection available everywhere.
     *
     * Eloquent only opens the connection when the first query runs.
     */
    public static function boot(): void
    {
        $capsule = new Capsule();
        $capsule->addConnection([
            'driver' => Env::get('DB_DRIVER', 'mysql'),
            'host' => Env::get('DB_HOST', '127.0.0.1'),
            'port' => Env::get('DB_PORT', '3306'),
            'database' => Env::get('DB_DATABASE'),
            'username' => Env::get('DB_USERNAME'),
            'password' => Env::get('DB_PASSWORD'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
        ]);

        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }
}
