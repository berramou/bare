<?php

declare(strict_types=1);

namespace Tests\Feature;

use Bare\Security\Csrf;

class CsrfTest extends FeatureTestCase
{
    public function testPostWithoutTokenIsRefused(): void
    {
        $this->assertStatus(403, $this->request('POST', '/form/example', ['name' => 'x']));
    }

    public function testPostWithWrongTokenIsRefused(): void
    {
        Csrf::token();

        $this->assertStatus(403, $this->request('POST', '/form/example', [Csrf::FIELD => 'wrong']));
        $this->assertStatus(403, $this->request('POST', '/form/example', [Csrf::FIELD => ['array']]));
    }

    public function testTokenIsAcceptedFromTheForm(): void
    {
        $this->assertStatus(422, $this->post('/form/example'));
    }

    public function testTokenIsAcceptedFromTheHeader(): void
    {
        $response = $this->request('POST', '/form/example', [], [Csrf::HEADER => Csrf::token()]);

        $this->assertStatus(422, $response);
    }

    public function testTokenStaysTheSameDuringTheSession(): void
    {
        $token = Csrf::token();

        self::assertSame($token, Csrf::token());
        self::assertStringContainsString($token, (string) $this->get('/form/example')->getBody());
    }
}
