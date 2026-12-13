<?php

declare(strict_types=1);

namespace Bare\Routing;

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
