<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Contract;

interface CachePortInterface
{
    /**
     * @param callable(): list<array<string, mixed>> $load
     * @return list<array<string, mixed>>
     */
    public function remember(int $iblockId, string $key, int $ttl, callable $load): array;

    public function invalidate(int $iblockId): void;
}
