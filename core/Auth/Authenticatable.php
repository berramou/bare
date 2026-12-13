<?php

declare(strict_types=1);

namespace Bare\Auth;

/**
 * A user who can log in.
 */
interface Authenticatable
{
    public function getAuthId(): int;

    public function getRole(): string;

    public function getPasswordHash(): string;
}
