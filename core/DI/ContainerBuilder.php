<?php

declare(strict_types=1);

namespace Bare\DI;

use Bare\Auth\Auth;
use Bare\Auth\UserProvider;
use Bare\Database\Database;
use Bare\Security\Csrf;
use Bare\Services\FlashMessageService;
use Bare\Support\Env;
use Bare\Support\Url;
use League\Container\Container;
use League\Container\ReflectionContainer;
use League\Plates\Engine;

/**
 * Builds the dependency injection container.
 *
 * Controllers and services do not need to be registered: they are autowired
 * from their constructor signature, and created only when first used.
 */
class ContainerBuilder
{
    public static function build(): Container
    {
        $container = new Container();
        // "true" caches resolved objects, so services are shared.
        $container->delegate(new ReflectionContainer(true));

        $auth = require __DIR__ . '/../../config/auth.php';
        $container->addShared(
            UserProvider::class,
            static fn (): UserProvider => $container->get($auth['user_provider'])
        );
        $container->addShared(
            Auth::class,
            static fn (): Auth => new Auth($container->get(UserProvider::class), $auth['roles'])
        );

        $container->addShared(
            Engine::class,
            static function () use ($container): Engine {
                $templates = new Engine(__DIR__ . '/../../resources/templates');
                $templates->registerFunction(
                    'asset',
                    static fn (string $path): string => '/assets' . $path
                );
                $templates->registerFunction('url', Url::to(...));
                $templates->registerFunction(
                    'stylesheets',
                    static fn (): array => (require __DIR__ . '/../../config/theme.php')['stylesheets']
                );
                $templates->registerFunction(
                    'flashMessages',
                    static fn (): array => $container->get(FlashMessageService::class)->all()
                );

                $templates->registerFunction(
                    'isLoggedIn',
                    static fn (): bool => $container->get(Auth::class)->check()
                );
                $templates->registerFunction(
                    'can',
                    static fn (string $permission): bool => $container->get(Auth::class)->can($permission)
                );
                $templates->registerFunction('csrfToken', Csrf::token(...));

                return $templates;
            }
        );

        // The database is optional: pages that do not need one still work.
        if (Env::get('DB_DATABASE') !== null) {
            Database::boot();
        }

        return $container;
    }
}
