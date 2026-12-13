<?php

declare(strict_types=1);

namespace App\Database;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

class UsersTable
{
    /**
     * Creates the table, or upgrades an older one. Safe to run again.
     *
     * @return string What was done.
     */
    public static function migrate(): string
    {
        $schema = Capsule::schema();

        if (!$schema->hasTable('users')) {
            $schema->create('users', static function (Blueprint $table): void {
                $table->increments('id');
                $table->string('email')->unique();
                $table->string('name');
                $table->string('password');
                $table->string('role')->default('authenticated');
                $table->timestamps();
            });

            return 'Users table created.';
        }

        // Upgrade a table created before roles existed.
        if (!$schema->hasColumn('users', 'role')) {
            $schema->table('users', static function (Blueprint $table): void {
                $table->string('role')->default('authenticated');
            });

            return 'Added the role column to the users table.';
        }

        return 'The users table already exists, nothing to do.';
    }
}
