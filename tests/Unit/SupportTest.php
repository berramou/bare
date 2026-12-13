<?php

declare(strict_types=1);

namespace Tests\Unit;

use Bare\Enum\FlashMessageType;
use Bare\Middleware\SessionMiddleware;
use Bare\Services\FlashMessageService;
use Bare\Support\Env;
use Bare\Support\Url;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequestFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

class SupportTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('APP_URL=');
        putenv('BARE_TEST');
        unset($_ENV['BARE_TEST']);
    }

    public function testRealEnvironmentVariableWinsOverDotEnv(): void
    {
        $_ENV['BARE_TEST'] = 'from-file';
        self::assertSame('from-file', Env::get('BARE_TEST'));

        putenv('BARE_TEST=from-server');
        self::assertSame('from-server', Env::get('BARE_TEST'));
        self::assertSame('default', Env::get('BARE_MISSING', 'default'));
    }

    public function testUrlUsesTheConfiguredAddress(): void
    {
        self::assertSame('/login', Url::to('/login'));

        putenv('APP_URL=https://example.test/');
        self::assertSame('https://example.test/login', Url::to('login'));
        self::assertSame('https://example.test/', Url::to());
    }

    public function testFlashMessagesAreReadOnce(): void
    {
        $_SESSION = [];
        $messages = new FlashMessageService();
        $messages->add(FlashMessageType::ERROR, 'Oops');
        $messages->add(FlashMessageType::INFO, 'Hi');

        self::assertSame(['Oops'], $messages->get(FlashMessageType::ERROR));
        self::assertSame(['info' => ['Hi']], $messages->all());
        self::assertSame([], $messages->all());
    }

    public function testSessionCookieIsProtected(): void
    {
        $handler = $this->createStub(RequestHandlerInterface::class);
        $handler->method('handle')->willReturn(new TextResponse('ok'));
        session_write_close();

        $request = (new ServerRequestFactory())->createServerRequest('GET', 'https://localhost/');
        (new SessionMiddleware())->process($request, $handler);

        $cookie = session_get_cookie_params();
        self::assertTrue($cookie['httponly']);
        self::assertTrue($cookie['secure']);
        self::assertSame('Lax', $cookie['samesite']);
    }
}
