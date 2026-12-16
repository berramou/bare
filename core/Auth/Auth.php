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

    /**
     * Longest password, in bytes, that bcrypt takes into account.
     */
    public const MAX_PASSWORD_BYTES = 72;

    /**
     * The hash of a random password, checked when the email is unknown.
     */
    private const DUMMY_HASH = '$2y$10$JLIwU1tjNKkrjDjIo7wdh.EoRA/ezlXKssXERE3mAefDyEwa1iruK';

    private const SESSION_KEY = 'auth_user_id';

    /**
     * Identifies the password the session was opened with. When the password
     * changes, the session no longer matches and its owner is logged out.
     */
    private const PASSWORD_KEY = 'auth_password';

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

        // An unknown email is checked against a dummy hash, so the time spent
        // does not reveal which emails exist.
        $valid = password_verify($password, $user?->getPasswordHash() ?? self::DUMMY_HASH);

        if ($user === null || !$valid) {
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
        $_SESSION[self::PASSWORD_KEY] = $this->fingerprint($user);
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

        if ($this->user !== null) {
            return $this->user;
        }

        $user = $this->users->findById((int) $id);
        $opened = (string) ($_SESSION[self::PASSWORD_KEY] ?? '');

        if ($user === null || !hash_equals($this->fingerprint($user), $opened)) {
            // The user was deleted, or their password changed since this login.
            unset($_SESSION[self::SESSION_KEY], $_SESSION[self::PASSWORD_KEY]);

            return null;
        }

        return $this->user = $user;
    }

    /**
     * Changes the password of the logged in user, after checking the current one.
     *
     * Every other session of the user ends, and this one gets a new id.
     */
    public function changePassword(string $current, string $new): bool
    {
        $user = $this->user();

        if ($user === null || !password_verify($current, $user->getPasswordHash())) {
            return false;
        }

        $this->users->updatePassword($user, password_hash($new, PASSWORD_DEFAULT));

        // Load the user again: this session now belongs to the new password.
        $fresh = $this->users->findById($user->getAuthId());
        if ($fresh === null) {
            return false;
        }

        $this->login($fresh);

        return true;
    }

    private function fingerprint(Authenticatable $user): string
    {
        return hash('sha256', $user->getPasswordHash());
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
