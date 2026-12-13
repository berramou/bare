<?php

declare(strict_types=1);

namespace Bare\Auth;

use Bare\Security\Csrf;

/**
 * Login, logout and permission checks for the current visitor.
 *
 * The session is started by SessionMiddleware. The user is only loaded when
 * the session holds one, so anonymous pages never touch the database.
 */
class Auth
{
    /**
     * As in Drupal, the first user is allowed everything.
     */
    public const SUPERADMIN_ID = 1;

    public const ROLE_ANONYMOUS = 'anonymous';
    public const ROLE_AUTHENTICATED = 'authenticated';

    private const SESSION_KEY = 'auth_user_id';

    private ?Authenticatable $user = null;

    /**
     * @param array<string, list<string>> $roles
     *   Permissions granted by each role.
     */
    public function __construct(
        private readonly UserProvider $users,
        private readonly array $roles
    ) {
    }

    public function attempt(string $email, string $password): bool
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            // Spend the same time as a verification, to not reveal which emails exist.
            password_hash($password, PASSWORD_DEFAULT);

            return false;
        }

        if (!password_verify($password, $user->getPasswordHash())) {
            return false;
        }

        $this->login($user);

        return true;
    }

    public function login(Authenticatable $user): void
    {
        // A new session id and CSRF token prevent session fixation.
        session_regenerate_id(true);
        unset($_SESSION[Csrf::FIELD]);

        $_SESSION[self::SESSION_KEY] = $user->getAuthId();
        $this->user = $user;
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $this->user = null;
    }

    public function user(): ?Authenticatable
    {
        $id = $_SESSION[self::SESSION_KEY] ?? null;

        if ($id === null) {
            return null;
        }

        return $this->user ??= $this->users->findById((int) $id);
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function can(string $permission): bool
    {
        $user = $this->user();

        if ($user?->getAuthId() === self::SUPERADMIN_ID) {
            return true;
        }

        // A logged in user has the "authenticated" permissions plus their role's.
        $roles = $user === null
            ? [self::ROLE_ANONYMOUS]
            : [self::ROLE_AUTHENTICATED, $user->getRole()];

        foreach ($roles as $role) {
            if (in_array($permission, $this->roles[$role] ?? [], true)) {
                return true;
            }
        }

        return false;
    }
}
