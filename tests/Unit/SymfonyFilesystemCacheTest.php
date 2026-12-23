<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Proand\Bitrix\Iblock\Cache\SymfonyFilesystemCache;

final class SymfonyFilesystemCacheTest extends TestCase
{
    public function testEmptyHitsAndInvalidationAreIsolatedByIblock(): void
    {
        $directory = sys_get_temp_dir() . '/mvc-cache-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        try {
            $cache = new SymfonyFilesystemCache($directory);
            $empty = static fn (): array => [];
            $fresh = static fn (): array => [['ID' => 1]];
            $this->assertSame([], $cache->remember(1, 'same', 60, $empty));
            $this->assertSame([], $cache->remember(1, 'same', 60, $fresh));
            $this->assertSame([['ID' => 1]], $cache->remember(2, 'same', 60, $fresh));
            $cache->invalidate(1);
            $this->assertSame([['ID' => 1]], $cache->remember(1, 'same', 60, $fresh));
            $this->assertSame([['ID' => 1]], $cache->remember(2, 'same', 60, $empty));
        } finally {
            $files = new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS);
            foreach (new RecursiveIteratorIterator($files, RecursiveIteratorIterator::CHILD_FIRST) as $file) {
                if ($file->isDir()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }
            rmdir($directory);
        }
    }
}
