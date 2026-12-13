<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\UsersTable;
use App\Models\User;
use Bare\Application;
use Bare\Auth\LoginThrottle;
use Bare\Security\Csrf;
use Laminas\Diactoros\ServerRequestFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Tests\Support\TemporaryDirectory;

/**
 * Sends requests through the whole application, without a web server.
 */
abstract class FeatureTestCase extends TestCase
{
    use TemporaryDirectory;

    protected function setUp(): void
    {
        $_SESSION = [];

        // Each request builds a new Application, so the database must be a file.
        $database = $this->temporaryDirectory() . '/database.sqlite';
        touch($database);
        $this->setEnv('DB_DATABASE', $database);

        new Application();
        UsersTable::migrate();
    }

    protected function tearDown(): void
    {
        $this->setEnv('DB_DATABASE', ':memory:');
        $this->removeTemporaryDirectory();
    }

    protected function get(string $path): ResponseInterface
    {
        return $this->request('GET', $path);
    }

    /**
     * Posts a form, with a valid CSRF token.
     */
    protected function post(string $path, array $data = []): ResponseInterface
    {
        return $this->request('POST', $path, $data + [Csrf::FIELD => Csrf::token()]);
    }

    protected function request(
        string $method,
        string $path,
        ?array $body = null,
        array $headers = []
    ): ResponseInterface {
        $app = new Application();
        // Keep login attempts out of the project's var/ directory.
        $throttle = new LoginThrottle($this->temporaryDirectory() . '/throttle');
        $app->getContainer()->addShared(LoginThrottle::class, static fn () => $throttle);

        $request = (new ServerRequestFactory())->createServerRequest(
            $method,
            'http://localhost' . $path,
            ['REMOTE_ADDR' => '127.0.0.1']
        );
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $app->handle($body === null ? $request : $request->withParsedBody($body));
    }

    protected function createUser(
        string $email,
        string $role = 'authenticated',
        string $password = 'secret-password'
    ): User {
        $user = new User();
        $user->name = 'Test';
        $user->email = $email;
        $user->password = password_hash($password, PASSWORD_DEFAULT);
        $user->role = $role;
        $user->save();

        return $user;
    }

    /**
     * Logs in as a new user. The first user created is the superadmin, so one
     * is created before when the test asks for a normal user.
     */
    protected function loginAs(string $role): User
    {
        if (User::query()->count() === 0) {
            $this->createUser('superadmin@example.test', 'admin');
        }
        $user = $this->createUser("$role@example.test", $role);
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password']);

        return $user;
    }

    protected function assertStatus(int $expected, ResponseInterface $response): void
    {
        self::assertSame($expected, $response->getStatusCode(), (string) $response->getBody());
    }

    protected function assertRedirect(string $location, ResponseInterface $response): void
    {
        $this->assertStatus(302, $response);
        self::assertSame($location, $response->getHeaderLine('Location'));
    }

    private function setEnv(string $name, string $value): void
    {
        putenv("$name=$value");
        $_ENV[$name] = $value;
    }
}
