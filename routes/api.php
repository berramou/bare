<?php

declare(strict_types=1);

use App\Controllers\UserController;
use Bare\Auth\Access;
use Bare\Routing\RouteBuilder;
use Psr\Container\ContainerInterface;

return static function (RouteBuilder $router, ContainerInterface $container): void {
    $router->get('/api/users', [UserController::class, 'index'])
        ->middleware($container->get(Access::class)->can('user.list'));
};
