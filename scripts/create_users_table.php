<?php

/**
 * Example of creating a table with the Capsule schema builder.
 *
 * Usage: php scripts/create_users_table.php
 */

declare(strict_types=1);

use Bare\Database\Database;
use Dotenv\Dotenv;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

require_once __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
new Database();

if (Capsule::schema()->hasTable('users')) {
    // Upgrade a table created before roles existed.
    if (!Capsule::schema()->hasColumn('users', 'role')) {
        Capsule::schema()->table('users', static function (Blueprint $table): void {
            $table->string('role')->default('authenticated');
        });
        echo "Added the role column to the users table.\n";
        exit(0);
    }

    echo "The users table already exists, nothing to do.\n";
    exit(0);
}

Capsule::schema()->create('users', static function (Blueprint $table): void {
    $table->increments('id');
    $table->string('email')->unique();
    $table->string('name');
    $table->string('password');
    $table->string('role')->default('authenticated');
    $table->timestamps();
});

echo "Users table created.\n";
