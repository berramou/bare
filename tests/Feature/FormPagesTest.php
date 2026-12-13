<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;

class FormPagesTest extends FeatureTestCase
{
    public function testValidExampleFormRedirectsAndShowsMessageOnce(): void
    {
        $response = $this->post('/form/example', ['name' => 'Ann', 'email' => 'ann@example.test', 'country' => 'ca']);

        $this->assertRedirect('/form/example', $response);
        self::assertStringContainsString('Form submitted.', (string) $this->get('/form/example')->getBody());
        self::assertStringNotContainsString('Form submitted.', (string) $this->get('/form/example')->getBody());
    }

    public function testCreateUser(): void
    {
        $this->loginAs('admin');

        $response = $this->post('/user/store', [
            'name' => 'New',
            'email' => 'new@example.test',
            'password' => 'long-enough',
            'role' => 'admin',
        ]);

        $this->assertRedirect('/user/create', $response);
        $user = User::query()->where('email', 'new@example.test')->firstOrFail();
        self::assertTrue(password_verify('long-enough', $user->password));
        // The role cannot be chosen by adding a field to the request.
        self::assertSame('authenticated', $user->fresh()->role);
    }

    public function testInvalidUserIsNotCreated(): void
    {
        $this->loginAs('admin');
        $count = User::query()->count();

        foreach (['short', str_repeat('a', 73)] as $password) {
            $response = $this->post('/user/store', ['name' => 'N', 'email' => 'n@x.test', 'password' => $password]);
            $this->assertStatus(422, $response);
        }

        self::assertSame($count, User::query()->count());
    }

    public function testDuplicateEmailIsReported(): void
    {
        $user = $this->loginAs('admin');

        $response = $this->post('/user/store', [
            'name' => 'N',
            'email' => $user->email,
            'password' => 'long-enough',
        ]);

        $this->assertStatus(422, $response);
        self::assertStringContainsString('already used', (string) $response->getBody());
    }

    public function testApiListsUsersWithoutPrivateData(): void
    {
        $this->loginAs('admin');

        $users = json_decode((string) $this->get('/api/users')->getBody(), true);

        self::assertSame(['id', 'name'], array_keys($users[0]));
    }
}
