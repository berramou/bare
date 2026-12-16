<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Capsule\Manager as Capsule;

class ErrorPagesTest extends FeatureTestCase
{
    public function testNotFoundUsesThePageOfTheSite(): void
    {
        $response = $this->get('/nope');

        $this->assertStatus(404, $response);
        self::assertStringContainsString('Page not found', (string) $response->getBody());
        self::assertStringContainsString('<nav', (string) $this->withLogin('/nope')->getBody());
    }

    public function testOtherStatusesUseTheDefaultPage(): void
    {
        $response = $this->request('DELETE', '/example', [], ['X-CSRF-Token' => \Bare\Security\Csrf::token()]);

        $this->assertStatus(405, $response);
        self::assertStringContainsString('<h1>Error 405</h1>', (string) $response->getBody());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
    }

    public function testServerErrorIsGenericEvenWhenThePageCannotRender(): void
    {
        // The layout asks for the logged in user, which needs the missing table.
        Capsule::schema()->drop('users');
        $_SESSION['auth_user_id'] = 1;
        $log = ini_set('error_log', $this->temporaryDirectory() . '/error.log');

        $response = $this->get('/about');
        ini_set('error_log', (string) $log);

        $this->assertStatus(500, $response);
        $body = (string) $response->getBody();
        self::assertStringContainsString('Internal Server Error', $body);
        self::assertStringNotContainsString('users', $body);
    }

    public function testApiErrorsAreJson(): void
    {
        $response = $this->get('/api/nope');

        $this->assertStatus(404, $response);
        self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
        self::assertArrayHasKey('error', json_decode((string) $response->getBody(), true));
    }

    public function testClientAskingForJsonGetsJson(): void
    {
        $response = $this->request('GET', '/nope', null, ['Accept' => 'application/json']);

        $this->assertStatus(404, $response);
        self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
    }

    private function withLogin(string $path): \Psr\Http\Message\ResponseInterface
    {
        $this->loginAs('authenticated');

        return $this->get($path);
    }
}
