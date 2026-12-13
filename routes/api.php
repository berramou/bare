<?php

declare(strict_types=1);

use App\Controllers\UserController;
use Bare\Routing\RouteBuilder;

return static function (RouteBuilder $router): void {
    $router->get('/api/users', [UserController::class, 'index']);
};
