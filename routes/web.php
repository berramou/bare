<?php

declare(strict_types=1);

use App\Controllers\ExampleController;
use App\Controllers\FormExampleController;
use App\Controllers\HomeController;
use App\Controllers\UserController;
use Bare\Routing\RouteBuilder;

return static function (RouteBuilder $router): void {
    // Home page.
    $router->get('/', [HomeController::class, 'index']);

    // Controller with an injected service.
    $router->get('/example', [ExampleController::class, 'index']);

    // Form example.
    $router->get('/form/example', [FormExampleController::class, 'form']);
    $router->post('/form/example', [FormExampleController::class, 'submit']);

    // User creation.
    $router->get('/user/create', [UserController::class, 'create']);
    $router->post('/user/store', [UserController::class, 'store']);
};
