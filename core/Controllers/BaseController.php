<?php

declare(strict_types=1);

namespace Bare\Controllers;

use Laminas\Diactoros\Response\HtmlResponse;
use League\Plates\Engine;

/**
 * Base class for controllers that render templates.
 */
abstract class BaseController
{
    public function __construct(protected readonly Engine $view)
    {
    }

    /**
     * @param array<string, mixed> $data Variables for the template.
     */
    protected function render(
        string $template,
        array $data = [],
        int $status = 200
    ): HtmlResponse {
        return new HtmlResponse($this->view->render($template, $data), $status);
    }
}
