<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;

class RoutingTest extends FeatureTestCase
{
    /**
     * @return list<array{string}>
     */
    public static function publicPages(): array
    {
        return [['/'], ['/example'], ['/about'], ['/form/example'], ['/login']];
    }

    #[DataProvider('publicPages')]
    public function testPublicPageIsDisplayed(string $path): void
    {
        $this->assertStatus(200, $this->get($path));
    }

    public function testControllerReceivesItsService(): void
    {
        self::assertSame('Hello from ExampleService!', (string) $this->get('/example')->getBody());
    }

    public function testUnknownPageIsNotFound(): void
    {
        $response = $this->get('/nope');

        $this->assertStatus(404, $response);
        self::assertStringNotContainsString('Stack trace', (string) $response->getBody());
    }

    public function testWrongMethodIsRefused(): void
    {
        $response = $this->request('DELETE', '/example', [], ['X-CSRF-Token' => \Bare\Security\Csrf::token()]);

        $this->assertStatus(405, $response);
    }

    public function testUnexpectedErrorDoesNotLeakDetails(): void
    {
        \Illuminate\Database\Capsule\Manager::schema()->drop('users');
        $_SESSION['auth_user_id'] = 1;
        $log = ini_set('error_log', $this->temporaryDirectory() . '/error.log');

        $response = $this->get('/account');
        ini_set('error_log', (string) $log);

        $this->assertStatus(500, $response);
        self::assertStringContainsString('Internal Server Error', (string) $response->getBody());
        self::assertStringNotContainsString('users', (string) $response->getBody());
    }

    public function testSecurityHeadersAreSentEvenOnErrors(): void
    {
        foreach (['/', '/nope'] as $path) {
            $response = $this->get($path);

            self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
            self::assertSame('SAMEORIGIN', $response->getHeaderLine('X-Frame-Options'));
            self::assertStringContainsString("default-src 'self'", $response->getHeaderLine('Content-Security-Policy'));
        }
    }

    /**
     * The Content-Security-Policy blocks inline code, which would fail silently.
     */
    public function testHomePageHasNoInlineScriptOrStyle(): void
    {
        $html = (string) $this->get('/')->getBody();

        self::assertDoesNotMatchRegularExpression('/<style|\sstyle=|\son\w+=|<script(?![^>]*\ssrc=)/', $html);
    }

    public function testHomePageLinksAndAssetsExist(): void
    {
        $html = (string) $this->get('/')->getBody();

        self::assertStringNotContainsString('href="#"', $html);
        preg_match_all('#(?:href|src)="(/assets/[^"]+)"#', $html, $matches);
        self::assertNotEmpty($matches[1]);
        foreach ($matches[1] as $asset) {
            self::assertFileExists(__DIR__ . '/../../public' . $asset);
        }
    }
}
