<?php

declare(strict_types=1);

namespace Bare\Routing;

use Laminas\Diactoros\Response\HtmlResponse;
use League\Plates\Engine;
use League\Route\Route;
use League\Route\Router;
use League\Route\Strategy\ApplicationStrategy;
use Psr\Container\ContainerInterface;

/**
 * A router that loads its routes from a directory.
 *
 * Handlers written as [Controller::class, 'method'] are resolved through the
 * container, only for the route that matches.
 */
class RouteBuilder extends Router
{
    public function __construct(
        private readonly ContainerInterface $container,
        string $routesDirectory
    ) {
        parent::__construct();

        $strategy = new ApplicationStrategy();
        $strategy->setContainer($container);
        $this->setStrategy($strategy);

        $this->loadRoutes($routesDirectory);
    }

    /**
     * A page that only shows a template, without a controller.
     *
     * @param array<string, mixed> $data Variables for the template.
     */
    public function view(string $path, string $template, array $data = []): Route
    {
        return $this->get(
            $path,
            fn (): HtmlResponse => new HtmlResponse(
                $this->container->get(Engine::class)->render($template, $data)
            )
        );
    }

    /**
     * Each PHP file in the directory returns a callable registering routes.
     */
    private function loadRoutes(string $directory): void
    {
        foreach (glob($directory . '/*.php') ?: [] as $file) {
            $routeDefinitions = require $file;
            if (is_callable($routeDefinitions)) {
                $routeDefinitions($this, $this->container);
            }
        }
    }
}
