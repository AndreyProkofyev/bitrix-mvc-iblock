<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Cache;

use LogicException;
use RuntimeException;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Contracts\Cache\ItemInterface;
use Proand\Bitrix\Iblock\Contract\CachePortInterface;

final class SymfonyFilesystemCache implements CachePortInterface
{
    public function __construct(private readonly string $directory)
    {
        if (!class_exists(FilesystemAdapter::class)) {
            throw new LogicException('Install symfony/cache to enable filesystem caching.');
        }
    }

    public function remember(int $iblockId, string $key, int $ttl, callable $load): array
    {
        return $this->adapter($iblockId)->get(
            key: $key,
            callback: static function (ItemInterface $item) use ($ttl, $load): array {
                $item->expiresAfter($ttl);

                return $load();
            },
            beta: 0.0,
        );
    }

    public function invalidate(int $iblockId): void
    {
        if (!$this->adapter($iblockId)->clear()) {
            throw new RuntimeException("Unable to invalidate the filesystem cache for iblock {$iblockId}.");
        }
    }

    private function adapter(int $iblockId): FilesystemAdapter
    {
        return new FilesystemAdapter(namespace: "proand-mvc-iblock-{$iblockId}", directory: $this->directory);
    }
}
