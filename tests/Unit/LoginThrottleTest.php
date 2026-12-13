<?php

declare(strict_types=1);

namespace Tests\Unit;

use Bare\Auth\LoginThrottle;
use PHPUnit\Framework\TestCase;
use Tests\Support\TemporaryDirectory;

class LoginThrottleTest extends TestCase
{
    use TemporaryDirectory;

    protected function tearDown(): void
    {
        $this->removeTemporaryDirectory();
    }

    public function testAttemptsAreLimitedPerKeyUntilCleared(): void
    {
        $throttle = new LoginThrottle($this->temporaryDirectory(), 2);

        self::assertTrue($throttle->attempt('a'));
        self::assertTrue($throttle->attempt('a'));
        self::assertFalse($throttle->attempt('a'));
        self::assertTrue($throttle->attempt('b'));

        $throttle->clear('a');
        self::assertTrue($throttle->attempt('a'));
    }

    public function testLimitEndsAfterTheWindow(): void
    {
        $throttle = new LoginThrottle($this->temporaryDirectory(), 1, 0);

        self::assertTrue($throttle->attempt('a'));
        self::assertTrue($throttle->attempt('a'));
    }
}
