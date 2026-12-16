<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return static function (Builder $schema): void {
    // Also accepts a table made by an earlier version of Bare.
    if (!$schema->hasTable('users')) {
        $schema->create('users', static function (Blueprint $table): void {
            $table->increments('id');
            $table->string('email')->unique();
            $table->string('name');
            $table->string('password');
            $table->string('role')->default('authenticated');
            $table->timestamps();
        });

        return;
    }

    if (!$schema->hasColumn('users', 'role')) {
        $schema->table('users', static function (Blueprint $table): void {
            $table->string('role')->default('authenticated');
        });
    }
};
