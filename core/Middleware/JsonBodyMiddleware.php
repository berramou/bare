<?php

declare(strict_types=1);

namespace Bare\Middleware;

use League\Route\Http\Exception\BadRequestException;
use League\Route\Http\Exception as HttpException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Makes a JSON request body available through getParsedBody(), as PHP does
 * for a submitted form. The body must be a JSON object.
 */
class JsonBodyMiddleware implements MiddlewareInterface
{
    /**
     * Largest body, in bytes. Forms are limited by post_max_size, JSON is not.
     */
    public const MAX_BYTES = 1048576;

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        if ($this->isJson($request)) {
            $request = $request->withParsedBody($this->decode($request));
        }

        return $handler->handle($request);
    }

    private function isJson(ServerRequestInterface $request): bool
    {
        $type = strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'))[0]));

        return $type === 'application/json' || str_ends_with($type, '+json');
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(ServerRequestInterface $request): array
    {
        $body = $request->getBody();

        if ($body->getSize() > self::MAX_BYTES) {
            throw new HttpException(413, 'The request body is too large.');
        }

        $json = (string) $body;
        if (trim($json) === '') {
            return [];
        }

        try {
            $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestException('The request body is not valid JSON.');
        }

        // A list, a string or a number cannot be read as named fields.
        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            throw new BadRequestException('The request body must be a JSON object.');
        }

        return $data;
    }
}
