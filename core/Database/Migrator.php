<?php

declare(strict_types=1);

namespace Bare\Database;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

/**
 * Runs the migration files that have not run yet, in file name order.
 *
 * A migration is a PHP file that returns a function receiving the schema
 * builder. There is no rollback: to undo a change, write a new migration.
 * Each file name is recorded in the "migrations" table once it has run.
 */
class Migrator
{
    private const TABLE = 'migrations';

    public function __construct(private readonly string $directory)
    {
    }

    /**
     * @return list<string> The names of the migrations that ran.
     */
    public function run(): array
    {
        $schema = Capsule::schema();
        $this->createTable($schema);

        $done = Capsule::table(self::TABLE)->pluck('name')->all();
        $ran = [];

        foreach ($this->files() as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $done, true)) {
                continue;
            }

            $migration = require $file;
            if (!is_callable($migration)) {
                throw new \RuntimeException("Migration $name must return a function.");
            }

            $migration($schema);
            Capsule::table(self::TABLE)->insert(['name' => $name, 'ran_at' => date('Y-m-d H:i:s')]);
            $ran[] = $name;
        }

        return $ran;
    }

    /**
     * @return list<string>
     */
    private function files(): array
    {
        $files = glob($this->directory . '/*.php') ?: [];
        sort($files);

        return $files;
    }

    private function createTable(Builder $schema): void
    {
        if ($schema->hasTable(self::TABLE)) {
            return;
        }

        $schema->create(self::TABLE, static function (Blueprint $table): void {
            $table->string('name')->primary();
            $table->dateTime('ran_at');
        });
    }
}
