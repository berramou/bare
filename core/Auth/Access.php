<?php

declare(strict_types=1);

namespace Bare\Auth;

use Bare\Middleware\AccessMiddleware;

/**
 * Access rules to attach to routes.
 *
 * $router->get('/account', $handler)->middleware($access->authenticated());
 * $router->get('/admin', $handler)->middleware($access->can('admin.view'));
 */
class Access
{
    public function __construct(private readonly Auth $auth)
    {
    }

    public function authenticated(): AccessMiddleware
    {
        return new AccessMiddleware($this->auth);
    }

    public function can(string $permission): AccessMiddleware
    {
        return new AccessMiddleware($this->auth, $permission);
    }
}
