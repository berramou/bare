<?php

/**
 * Runs the migrations in database/migrations that have not run yet.
 *
 * Usage: php scripts/migrate.php   (or: composer migrate)
 */

declare(strict_types=1);

use Bare\Database\Database;
use Bare\Database\Migrator;
use Dotenv\Dotenv;

require_once __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
Database::boot();

$ran = (new Migrator(__DIR__ . '/../database/migrations'))->run();

echo $ran === []
    ? "Nothing to migrate.\n"
    : implode('', array_map(static fn (string $name): string => "Migrated $name\n", $ran));
