<?php

declare(strict_types=1);

namespace Tests\Feature;

use Bare\Security\Csrf;

class AccessTest extends FeatureTestCase
{
    public function testAnonymousVisitorIsSentToLogin(): void
    {
        $this->assertRedirect('/login', $this->get('/account'));
        $this->assertRedirect('/login', $this->get('/user/create'));
        $this->assertRedirect('/login', $this->post('/user/store'));
        $this->assertStatus(401, $this->get('/api/users'));
    }

    public function testUserWithoutPermissionIsRefused(): void
    {
        $this->loginAs('authenticated');

        $this->assertStatus(200, $this->get('/account'));
        $this->assertStatus(403, $this->get('/user/create'));
        $this->assertStatus(403, $this->post('/user/store'));
        $this->assertStatus(403, $this->get('/api/users'));
    }

    public function testAdminIsAllowed(): void
    {
        $this->loginAs('admin');

        $response = $this->get('/user/create');

        $this->assertStatus(200, $response);
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
        $this->assertStatus(200, $this->get('/api/users'));
    }

    public function testFirstUserIsAllowedEverythingWhateverTheRole(): void
    {
        $this->createUser('first@example.test', 'authenticated');
        $this->post('/login', ['email' => 'first@example.test', 'password' => 'secret-password']);

        $this->assertStatus(200, $this->get('/user/create'));
    }

    public function testDeletedUserLosesAccess(): void
    {
        $this->loginAs('admin')->delete();

        $this->assertRedirect('/login', $this->get('/account'));
    }

    public function testLoginReturnsToTheRequestedPage(): void
    {
        $this->createUser('first@example.test');
        $this->get('/user/create');

        $response = $this->post('/login', ['email' => 'first@example.test', 'password' => 'secret-password']);

        $this->assertRedirect('/user/create', $response);
    }

    public function testLoginRenewsTheSessionAndTheToken(): void
    {
        $this->createUser('first@example.test');
        $token = Csrf::token();
        $session = session_id();

        $this->post('/login', ['email' => 'first@example.test', 'password' => 'secret-password']);

        self::assertNotSame($session, session_id());
        self::assertNotSame($token, Csrf::token());
    }

    public function testWrongPasswordAndUnknownEmailGiveTheSameAnswer(): void
    {
        $this->createUser('first@example.test');

        foreach (['first@example.test', 'nobody@example.test'] as $email) {
            $response = $this->post('/login', ['email' => $email, 'password' => 'wrong']);

            $this->assertStatus(422, $response);
            self::assertStringContainsString('Wrong email or password.', (string) $response->getBody());
        }
        $this->assertRedirect('/login', $this->get('/account'));
    }

    public function testTooManyAttemptsAreBlocked(): void
    {
        $this->createUser('first@example.test');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'first@example.test', 'password' => 'wrong']);
        }

        $response = $this->post('/login', ['email' => 'first@example.test', 'password' => 'secret-password']);

        $this->assertStatus(429, $response);
    }

    public function testLogout(): void
    {
        $this->loginAs('admin');

        $this->assertRedirect('/login', $this->post('/logout'));
        $this->assertRedirect('/login', $this->get('/account'));
    }
}
