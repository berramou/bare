<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * A directory removed after each test.
 */
trait TemporaryDirectory
{
    private ?string $directory = null;

    protected function temporaryDirectory(): string
    {
        if ($this->directory === null) {
            $this->directory = sys_get_temp_dir() . '/bare-test-' . bin2hex(random_bytes(8));
            mkdir($this->directory, 0700);
        }

        return $this->directory;
    }

    private function removeTemporaryDirectory(): void
    {
        if ($this->directory === null) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->directory);
        $this->directory = null;
    }
}
