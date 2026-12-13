<?php

declare(strict_types=1);

namespace Bare\Support;

/**
 * Builds links from the optional APP_URL setting, like Drupal's base_url.
 *
 * Use it where a full address is needed, for example in an email. The base
 * address is never guessed from the request: the Host header can be forged.
 */
final class Url
{
    public static function to(string $path = '/'): string
    {
        return rtrim((string) Env::get('APP_URL', ''), '/') . '/' . ltrim($path, '/');
    }
}
