<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ExampleService;
use Laminas\Diactoros\Response\TextResponse;

class ExampleController
{
    public function __construct(private readonly ExampleService $service)
    {
    }

    public function index(): TextResponse
    {
        return new TextResponse($this->service->getMessage());
    }
}
