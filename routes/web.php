<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ExampleController;
use App\Controllers\FormExampleController;
use App\Controllers\HomeController;
use App\Controllers\UserController;
use Bare\Auth\Access;
use Bare\Routing\RouteBuilder;
use Psr\Container\ContainerInterface;

return static function (RouteBuilder $router, ContainerInterface $container): void {
    $access = $container->get(Access::class);

    // Home page.
    $router->get('/', [HomeController::class, 'index']);

    // A page that only shows a template.
    $router->view('/about', 'about');

    // Controller with an injected service.
    $router->get('/example', [ExampleController::class, 'index']);

    // Form example.
    $router->get('/form/example', [FormExampleController::class, 'form']);
    $router->post('/form/example', [FormExampleController::class, 'submit']);

    // Login and logout.
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logout']);

    // Any logged in user.
    $router->get('/account', [AuthController::class, 'account'])
        ->middleware($access->authenticated());

    $router->get('/account/password', [AuthController::class, 'showPassword'])
        ->middleware($access->authenticated());
    $router->post('/account/password', [AuthController::class, 'changePassword'])
        ->middleware($access->authenticated());

    // User creation, for users with the permission.
    $router->get('/user/create', [UserController::class, 'create'])
        ->middleware($access->can('user.create'));
    $router->post('/user/store', [UserController::class, 'store'])
        ->middleware($access->can('user.create'));
};
