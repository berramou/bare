<?php

declare(strict_types=1);

namespace Bare\Middleware;

use Bare\Security\Csrf;
use League\Route\Http\Exception\ForbiddenException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Rejects state changing requests that do not carry a valid CSRF token.
 */
class CsrfMiddleware implements MiddlewareInterface
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        if (!in_array($request->getMethod(), self::SAFE_METHODS, true)) {
            $body = (array) $request->getParsedBody();
            $token = $body[Csrf::FIELD] ?? $request->getHeaderLine(Csrf::HEADER);

            if (!Csrf::isValid($token)) {
                throw new ForbiddenException('Invalid or missing CSRF token.');
            }
        }

        return $handler->handle($request);
    }
}
