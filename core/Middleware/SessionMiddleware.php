<?php

declare(strict_types=1);

namespace Bare\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Starts the session with hardened cookie settings.
 */
class SessionMiddleware implements MiddlewareInterface
{
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        self::start($request);

        return $handler->handle($request);
    }

    public static function start(ServerRequestInterface $request): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => $request->getUri()->getScheme() === 'https',
                'use_strict_mode' => true,
            ]);
        }
    }
}
