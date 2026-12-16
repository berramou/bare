<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;

/**
 * Runs the command line scripts, as a developer would.
 */
class ScriptsTest extends FeatureTestCase
{
    public function testFirstUserIsTheSuperadminThenRolesApply(): void
    {
        [$status] = $this->script('create_user.php', "Root\nroot@example.test\nroot-password\n");
        self::assertSame(0, $status);
        $this->script('create_user.php', "Ed\ned@example.test\ned-password\n");
        $this->script('create_user.php admin', "Ad\nad@example.test\nad-password\n");

        self::assertSame(
            [1 => 'admin', 2 => 'authenticated', 3 => 'admin'],
            User::query()->orderBy('id')->pluck('role', 'id')->all()
        );
    }

    public function testUnknownRoleIsRefused(): void
    {
        $this->createUser('first@example.test');

        [$status, $output] = $this->script('create_user.php nope');

        self::assertSame(1, $status);
        self::assertStringContainsString('Unknown role', $output);
    }

    public function testDemoAccountsNeedDebugMode(): void
    {
        [$status] = $this->script('create_user.php --demo');
        self::assertSame(1, $status);
        self::assertSame(0, User::query()->count());

        [$status] = $this->script('create_user.php --demo', '', 'APP_DEBUG=true');
        self::assertSame(0, $status);
        self::assertSame(2, User::query()->count());
    }

    public function testMigrateScriptHasNothingLeftToDo(): void
    {
        [$status, $output] = $this->script('migrate.php');

        self::assertSame(0, $status);
        self::assertStringContainsString('Nothing to migrate', $output);
    }

    /**
     * @return array{int, string} Exit status and output.
     */
    private function script(string $command, string $input = '', string $env = ''): array
    {
        $process = proc_open(
            trim("$env exec " . escapeshellarg(PHP_BINARY) . " scripts/$command 2>&1"),
            [['pipe', 'r'], ['pipe', 'w']],
            $pipes,
            __DIR__ . '/../..'
        );
        fwrite($pipes[0], $input);
        fclose($pipes[0]);
        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        return [proc_close($process), $output];
    }
}
