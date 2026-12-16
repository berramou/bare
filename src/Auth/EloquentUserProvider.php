<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;
use Bare\Auth\Authenticatable;
use Bare\Auth\UserProvider;

class EloquentUserProvider implements UserProvider
{
    public function findById(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    public function updatePassword(Authenticatable $user, string $passwordHash): void
    {
        User::query()
            ->whereKey($user->getAuthId())
            ->update(['password' => $passwordHash, 'updated_at' => date('Y-m-d H:i:s')]);
    }
}
