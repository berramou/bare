<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Bare\Application;
use Bare\Auth\LoginThrottle;
use Bare\Database\Migrator;
use Bare\Security\Csrf;
use Illuminate\Database\Capsule\Manager as Capsule;
use Laminas\Diactoros\ServerRequestFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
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
        $this->configureDatabase();

        new Application();
        // Start from an empty table, whatever the database engine.
        Capsule::schema()->dropIfExists('users');
        Capsule::schema()->dropIfExists('migrations');
        (new Migrator(__DIR__ . '/../../database/migrations'))->run();
    }

    protected function tearDown(): void
    {
        $this->setEnv('DB_DRIVER', 'sqlite');
        $this->setEnv('DB_DATABASE', ':memory:');
        $this->removeTemporaryDirectory();
    }

    /**
     * SQLite in a temporary file by default. Set TEST_DB_DRIVER=mysql, and the
     * TEST_DB_HOST, _PORT, _DATABASE, _USERNAME and _PASSWORD variables, to run
     * on MySQL. The database name must contain "test": the tests drop tables.
     */
    private function configureDatabase(): void
    {
        if (getenv('TEST_DB_DRIVER') !== 'mysql') {
            // Each request builds a new Application, so this must be a file.
            $database = $this->temporaryDirectory() . '/database.sqlite';
            touch($database);
            $this->setEnv('DB_DRIVER', 'sqlite');
            $this->setEnv('DB_DATABASE', $database);

            return;
        }

        $name = (string) getenv('TEST_DB_DATABASE');
        if (!str_contains($name, 'test')) {
            self::fail('TEST_DB_DATABASE must contain "test", the tests drop tables.');
        }

        $this->setEnv('DB_DRIVER', 'mysql');
        foreach (['HOST', 'PORT', 'DATABASE', 'USERNAME', 'PASSWORD'] as $setting) {
            $this->setEnv("DB_$setting", (string) getenv("TEST_DB_$setting"));
        }
    }

    protected function get(string $path): ResponseInterface
    {
        return $this->request('GET', $path);
    }

    /**
     * Posts a form, with a valid CSRF token.
     */
    /**
     * @param array<string, mixed> $data
     */
    protected function post(string $path, array $data = []): ResponseInterface
    {
        return $this->request('POST', $path, $data + [Csrf::FIELD => Csrf::token()]);
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $headers
     */
    protected function request(
        string $method,
        string $path,
        ?array $body = null,
        array $headers = []
    ): ResponseInterface {
        $request = $this->newRequest($method, $path, $headers);

        return $this->send($body === null ? $request : $request->withParsedBody($body));
    }

    /**
     * Sends a JSON body, with a valid CSRF token in the header.
     */
    /**
     * @param array<string, mixed>|string $payload
     * @param array<string, string> $headers
     */
    protected function postJson(string $path, array|string $payload, array $headers = []): ResponseInterface
    {
        $request = $this->newRequest('POST', $path, $headers + [
            'Content-Type' => 'application/json',
            Csrf::HEADER => Csrf::token(),
        ]);
        $request->getBody()->write(is_string($payload) ? $payload : json_encode($payload, JSON_THROW_ON_ERROR));

        return $this->send($request);
    }

    protected function send(ServerRequestInterface $request): ResponseInterface
    {
        $app = new Application();
        // Keep login attempts out of the project's var/ directory.
        $throttle = new LoginThrottle($this->temporaryDirectory() . '/throttle');
        $app->getContainer()->addShared(LoginThrottle::class, static fn () => $throttle);

        return $app->handle($request);
    }

    /**
     * @param array<string, string> $headers
     */
    private function newRequest(string $method, string $path, array $headers): ServerRequestInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest(
            $method,
            'http://localhost' . $path,
            ['REMOTE_ADDR' => '127.0.0.1']
        );
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $request;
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
