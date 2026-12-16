<?php

declare(strict_types=1);

namespace Bare\Auth;

/**
 * Finds users. The application chooses the implementation in config/auth.php.
 */
interface UserProvider
{
    public function findById(int $id): ?Authenticatable;

    public function findByEmail(string $email): ?Authenticatable;

    /**
     * Stores a new password hash (from password_hash) for the user.
     */
    public function updatePassword(Authenticatable $user, string $passwordHash): void;
}
