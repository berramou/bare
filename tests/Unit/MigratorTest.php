<?php

declare(strict_types=1);

namespace Tests\Unit;

use Bare\Database\Migrator;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\TestCase;
use Tests\Support\TemporaryDirectory;

class MigratorTest extends TestCase
{
    use TemporaryDirectory;

    protected function setUp(): void
    {
        $capsule = new Capsule();
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $capsule->setAsGlobal();
    }

    protected function tearDown(): void
    {
        $this->removeTemporaryDirectory();
    }

    private function migration(string $name, string $table): void
    {
        $directory = $this->temporaryDirectory();
        file_put_contents(
            "$directory/$name.php",
            "<?php return static function (\$schema): void {"
            . " \$schema->create('$table', static function (\$t): void { \$t->increments('id'); }); };"
        );
    }

    public function testMigrationsRunOnceInNameOrder(): void
    {
        $this->migration('0002_second', 'second');
        $this->migration('0001_first', 'first');
        $migrator = new Migrator($this->temporaryDirectory());

        self::assertSame(['0001_first', '0002_second'], $migrator->run());
        self::assertTrue(Capsule::schema()->hasTable('first'));
        self::assertTrue(Capsule::schema()->hasTable('second'));
        self::assertSame([], $migrator->run());
    }

    public function testOnlyNewMigrationsRunLater(): void
    {
        $this->migration('0001_first', 'first');
        $migrator = new Migrator($this->temporaryDirectory());
        $migrator->run();

        $this->migration('0002_second', 'second');

        self::assertSame(['0002_second'], $migrator->run());
    }

    public function testFailedMigrationIsNotRecorded(): void
    {
        Capsule::schema()->create('first', static fn (Blueprint $t) => $t->increments('id'));
        $this->migration('0001_first', 'first');
        $migrator = new Migrator($this->temporaryDirectory());

        try {
            $migrator->run();
            self::fail('The table exists, the migration should fail.');
        } catch (\Throwable) {
            self::assertSame(0, Capsule::table('migrations')->count());
        }
    }

    public function testFileThatReturnsNothingIsRefused(): void
    {
        file_put_contents($this->temporaryDirectory() . '/0001_bad.php', '<?php return 1;');

        $this->expectException(\RuntimeException::class);

        (new Migrator($this->temporaryDirectory()))->run();
    }
}
