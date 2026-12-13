<?php

declare(strict_types=1);

namespace Bare\Middleware;

use Bare\Auth\Auth;
use Laminas\Diactoros\Response\RedirectResponse;
use League\Route\Http\Exception\ForbiddenException;
use League\Route\Http\Exception\UnauthorizedException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Protects a route, see Bare\Auth\Access.
 *
 * Without a permission, being logged in is enough. Anonymous visitors are sent
 * to the login page (401 for /api/ paths), others get a 403.
 */
class AccessMiddleware implements MiddlewareInterface
{
    public const INTENDED_KEY = 'auth_intended';

    public function __construct(
        private readonly Auth $auth,
        private readonly ?string $permission = null
    ) {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $allowed = $this->permission === null
            ? $this->auth->check()
            : $this->auth->can($this->permission);

        if ($allowed) {
            // Never let a proxy or the browser cache a protected page.
            return $handler->handle($request)->withHeader('Cache-Control', 'no-store');
        }

        if ($this->auth->check()) {
            throw new ForbiddenException('You are not allowed to access this page.');
        }

        $path = $request->getUri()->getPath();

        if (str_starts_with($path, '/api/')) {
            throw new UnauthorizedException('Authentication required.');
        }

        // Only remember a local path: "//host" would redirect to another site.
        if ($request->getMethod() === 'GET' && !str_starts_with($path, '//')) {
            $_SESSION[self::INTENDED_KEY] = $path;
        }

        return new RedirectResponse('/login');
    }
}
