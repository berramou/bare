<?php

declare(strict_types=1);

namespace Tests\Feature;

use Bare\Security\Csrf;

class JsonBodyTest extends FeatureTestCase
{
    public function testJsonBodyIsReadLikeAForm(): void
    {
        $this->createUser('ann@example.test');

        $response = $this->postJson('/login', ['email' => 'ann@example.test', 'password' => 'secret-password']);

        $this->assertRedirect('/account', $response);
    }

    public function testCsrfTokenIsStillRequired(): void
    {
        $request = (new \Laminas\Diactoros\ServerRequestFactory())
            ->createServerRequest('POST', 'http://localhost/login')
            ->withHeader('Content-Type', 'application/json');
        $request->getBody()->write('{"email":"a@b.test","password":"x"}');

        $this->assertStatus(403, $this->send($request));
    }

    public function testCsrfTokenCanBeInTheJsonBody(): void
    {
        $this->createUser('ann@example.test');

        $response = $this->postJson('/login', [
            'email' => 'ann@example.test',
            'password' => 'secret-password',
            Csrf::FIELD => Csrf::token(),
        ], [Csrf::HEADER => '']);

        $this->assertRedirect('/account', $response);
    }

    public function testInvalidJsonIsABadRequest(): void
    {
        $response = $this->postJson('/login', '{"email":');

        $this->assertStatus(400, $response);
        self::assertStringContainsString('not valid JSON', (string) $response->getBody());
    }

    public function testBodyMustBeAnObject(): void
    {
        foreach (['[1,2]', '"text"', '42', 'null'] as $body) {
            $this->assertStatus(400, $this->postJson('/login', $body));
        }
    }

    public function testBodyThatIsTooLargeIsRefused(): void
    {
        $body = json_encode(['x' => str_repeat('a', 1048576)]);

        $this->assertStatus(413, $this->postJson('/login', $body));
    }

    public function testContentTypeWithCharsetAndSuffixIsAccepted(): void
    {
        $this->createUser('ann@example.test');

        foreach (['application/json; charset=utf-8', 'application/vnd.api+json'] as $type) {
            $response = $this->postJson(
                '/login',
                ['email' => 'ann@example.test', 'password' => 'wrong-password'],
                ['Content-Type' => $type]
            );

            $this->assertStatus(422, $response);
        }
    }
}
