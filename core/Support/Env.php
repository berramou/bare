<?php

declare(strict_types=1);

namespace Bare\Support;

/**
 * Reads environment variables, whether they come from .env or the server.
 */
final class Env
{
    public static function get(string $key, ?string $default = null): ?string
    {
        // getenv() first: a real variable wins over the .env file, and it is
        // not always copied into $_ENV (see the "variables_order" php.ini).
        $value = getenv($key);
        if ($value === false) {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        }

        return is_string($value) ? $value : $default;
    }
}
