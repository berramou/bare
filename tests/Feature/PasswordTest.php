<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;

class PasswordTest extends FeatureTestCase
{
    private function change(string $current, string $new, ?string $again = null): \Psr\Http\Message\ResponseInterface
    {
        return $this->post('/account/password', [
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $again ?? $new,
        ]);
    }

    public function testPageNeedsALogin(): void
    {
        $this->assertRedirect('/login', $this->get('/account/password'));
        $this->assertRedirect('/login', $this->post('/account/password'));

        $this->loginAs('authenticated');
        $this->assertStatus(200, $this->get('/account/password'));
    }

    public function testPasswordIsChanged(): void
    {
        $user = $this->loginAs('authenticated');

        $this->assertRedirect('/account', $this->change('secret-password', 'a-new-password'));

        self::assertTrue(password_verify('a-new-password', (string) User::query()->find($user->id)?->password));
        // The visitor stays logged in.
        $this->assertStatus(200, $this->get('/account'));
    }

    public function testOtherSessionsEnd(): void
    {
        $user = $this->loginAs('authenticated');
        $otherDevice = $_SESSION;

        $this->change('secret-password', 'a-new-password');
        $thisDevice = $_SESSION;

        $_SESSION = $otherDevice;
        $this->assertRedirect('/login', $this->get('/account'));

        $_SESSION = $thisDevice;
        $this->assertStatus(200, $this->get('/account'));
        self::assertSame($user->email, User::query()->find($user->id)?->email);
    }

    public function testPasswordChangedBehindTheAppEndsSessionsToo(): void
    {
        $user = $this->loginAs('authenticated');

        $user->password = password_hash('reset-by-admin', PASSWORD_DEFAULT);
        $user->save();

        $this->assertRedirect('/login', $this->get('/account'));
    }

    public function testWrongCurrentPasswordChangesNothing(): void
    {
        $user = $this->loginAs('authenticated');

        $response = $this->change('not-my-password', 'a-new-password');

        $this->assertStatus(422, $response);
        self::assertStringContainsString('The current password is wrong.', (string) $response->getBody());
        self::assertTrue(password_verify('secret-password', (string) User::query()->find($user->id)?->password));
    }

    public function testNewPasswordIsChecked(): void
    {
        $this->loginAs('authenticated');

        self::assertStringContainsString(
            'do not match',
            (string) $this->change('secret-password', 'a-new-password', 'another-one')->getBody()
        );
        self::assertStringContainsString(
            'at least 8',
            (string) $this->change('secret-password', 'short')->getBody()
        );
        self::assertStringContainsString(
            'too long',
            (string) $this->change('secret-password', str_repeat('a', 73))->getBody()
        );
    }

    public function testGuessingTheCurrentPasswordIsLimited(): void
    {
        $this->loginAs('authenticated');

        for ($i = 0; $i < 5; $i++) {
            $this->assertStatus(422, $this->change('wrong-' . $i, 'a-new-password'));
        }

        $this->assertStatus(429, $this->change('secret-password', 'a-new-password'));
    }
}
