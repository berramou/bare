<?php

/**
 * Creates or upgrades the users table.
 *
 * Usage: php scripts/create_users_table.php
 */

declare(strict_types=1);

use App\Database\UsersTable;
use Bare\Database\Database;
use Dotenv\Dotenv;

require_once __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
new Database();

echo UsersTable::migrate() . "\n";
