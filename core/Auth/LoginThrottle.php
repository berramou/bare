<?php

declare(strict_types=1);

namespace Bare\Auth;

use RuntimeException;

/**
 * Limits login attempts.
 *
 * Attempts are counted in files, not in the session: an attacker can simply
 * drop the session cookie.
 */
class LoginThrottle
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 900;

    public function __construct(
        private readonly string $directory = __DIR__ . '/../../var/throttle'
    ) {
    }

    /**
     * Records an attempt and tells whether it is allowed.
     */
    public function attempt(string $key): bool
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException("Cannot create directory {$this->directory}");
        }

        $handle = fopen($this->path($key), 'c+');
        if ($handle === false) {
            throw new RuntimeException('Cannot write the login throttle file.');
        }

        // The lock stops parallel requests from all reading the same count.
        flock($handle, LOCK_EX);
        [$count, $since] = json_decode((string) stream_get_contents($handle), true) ?: [0, time()];

        if (time() - $since >= self::WINDOW_SECONDS) {
            [$count, $since] = [0, time()];
        }

        $allowed = $count < self::MAX_ATTEMPTS;
        if ($allowed) {
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode([$count + 1, $since]));
        }

        flock($handle, LOCK_UN);
        fclose($handle);

        return $allowed;
    }

    public function clear(string $key): void
    {
        if (is_file($this->path($key))) {
            unlink($this->path($key));
        }
    }

    private function path(string $key): string
    {
        return $this->directory . '/' . hash('sha256', $key);
    }
}
