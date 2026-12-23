<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Contract;

interface IblockGatewayInterface
{
    /** @return list<int> */
    public function findIblockIds(string $code, ?string $type = null): array;

    /**
     * Return a stable key for the data and permission scope, or null if shared caching is unsafe.
     */
    public function cacheScope(): ?string;

    /**
     * @param array<array-key, mixed> $order
     * @param array<array-key, mixed> $filter
     * @param list<string> $select
     * @return list<array<string, mixed>>
     */
    public function fetchElements(
        int $iblockId,
        array $order,
        array $filter,
        array $select,
        ?int $limit,
    ): array;
}
