<?php

declare(strict_types=1);

namespace Bare\Security;

/**
 * One CSRF token per session, so several open tabs keep working.
 *
 * The session must be started before using this class.
 */
final class Csrf
{
    public const FIELD = 'csrf_token';
    public const HEADER = 'X-CSRF-Token';

    public static function token(): string
    {
        return $_SESSION[self::FIELD] ??= bin2hex(random_bytes(32));
    }

    public static function isValid(mixed $token): bool
    {
        return is_string($token)
            && isset($_SESSION[self::FIELD])
            && hash_equals($_SESSION[self::FIELD], $token);
    }
}
