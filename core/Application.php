<?php

declare(strict_types=1);

namespace Bare;

use Bare\DI\ContainerBuilder;
use Bare\Middleware\CsrfMiddleware;
use Bare\Middleware\SessionMiddleware;
use Bare\Routing\RouteBuilder;
use Bare\Support\Env;
use Dotenv\Dotenv;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use League\Container\Container;
use League\Route\Http\Exception as HttpException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

/**
 * Bootstraps the application and handles the incoming HTTP request.
 */
class Application
{
    private const ROOT = __DIR__ . '/..';

    private const SECURITY_HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        // Only our own files, plus Google Fonts. No inline script or style.
        'Content-Security-Policy' => "default-src 'self'; "
            . "style-src 'self' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data:; object-src 'none'; base-uri 'self'; "
            . "form-action 'self'; frame-ancestors 'self'",
    ];

    private readonly bool $debug;

    private readonly Container $container;

    private readonly RouteBuilder $router;

    public function __construct()
    {
        // Never leak errors, even if the bootstrap itself fails.
        ini_set('display_errors', '0');

        // The .env file is optional: real environment variables work too.
        Dotenv::createImmutable(self::ROOT)->safeLoad();

        $this->debug = filter_var(Env::get('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN);
        ini_set('display_errors', $this->debug ? '1' : '0');

        $this->container = ContainerBuilder::build();
        $this->router = new RouteBuilder($this->container, self::ROOT . '/routes');
        $this->router->middleware(new SessionMiddleware());
        $this->router->middleware(new CsrfMiddleware());
    }

    public function getContainer(): Container
    {
        return $this->container;
    }

    public function getRouter(): RouteBuilder
    {
        return $this->router;
    }

    /**
     * Handles the incoming HTTP request and sends the response.
     */
    public function handleRequest(): void
    {
        (new SapiEmitter())->emit($this->handle(ServerRequestFactory::fromGlobals()));
    }

    /**
     * Builds the response of a request, without sending it.
     *
     * Use one Application per request.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $response = $this->dispatch($request);

        foreach (self::SECURITY_HEADERS as $name => $value) {
            if (!$response->hasHeader($name)) {
                $response = $response->withHeader($name, $value);
            }
        }

        return $response;
    }

    /**
     * Turns a request into a response, including when something goes wrong.
     */
    private function dispatch(ServerRequestInterface $request): ResponseInterface
    {
        try {
            return $this->router->dispatch($request);
        } catch (HttpException $e) {
            return $this->errorResponse(
                $e->getStatusCode(),
                $e->getMessage(),
                $e->getHeaders()
            );
        } catch (Throwable $e) {
            error_log((string) $e);

            return $this->errorResponse(
                500,
                $this->debug ? (string) $e : 'Internal Server Error'
            );
        }
    }

    private function errorResponse(
        int $status,
        string $message,
        array $headers = []
    ): HtmlResponse {
        $html = sprintf(
            '<!DOCTYPE html><title>Error %d</title><h1>Error %d</h1><pre>%s</pre>',
            $status,
            $status,
            htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE)
        );

        return new HtmlResponse($html, $status, $headers);
    }
}
