<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Dependencies point inwards. These tests fail when a layer imports something it should not know. */
class ArchitectureTest extends TestCase
{
    public function test_domain_depends_on_nothing_but_itself(): void
    {
        $this->assertImportsOnly('Domain', ['App\Domain\\']);
    }



    /** @param list<string> $allowed */
    private function assertImportsOnly(string $layer, array $allowed): void
    {
        foreach ($this->importsIn($layer) as [$file, $import]) {
            $ok = array_filter($allowed, fn ($prefix) => str_starts_with($import, $prefix));
            $this->assertNotEmpty($ok, "{$file} imports {$import}");
        }
        $this->addToAssertionCount(1);
    }

    private function importsIn(string $layer): iterable
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            dirname(__DIR__, 2)."/app/{$layer}", \FilesystemIterator::SKIP_DOTS,
        ));
        foreach ($files as $file) {
            preg_match_all('/^use ([^;]+);/m', file_get_contents($file), $matches);
            foreach ($matches[1] as $import) {
                yield [$file->getFilename(), $import];
            }
        }
    }
}
