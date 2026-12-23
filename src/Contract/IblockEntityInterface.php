<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Contract;

use Generator;

interface IblockEntityInterface
{
    /**
     * @param array<array-key, mixed> $order
     * @param array<array-key, mixed> $filter
     * @param list<string> $select
     * @param class-string<IblockEntityViewInterface>|null $dto
     * @return list<array<string, mixed>|IblockEntityViewInterface>
     *     |Generator<int, array<string, mixed>|IblockEntityViewInterface>
     */
    public function list(
        array $order = ['SORT' => 'ASC', 'ID' => 'ASC'],
        array $filter = [],
        array $select = ['ID', 'CODE', 'NAME'],
        ?int $limit = null,
        int|false $cache = false,
        ?string $dto = null,
        bool $generator = false,
    ): array|Generator;

    /**
     * @param list<string> $select
     * @param class-string<IblockEntityViewInterface>|null $dto
     * @return array<string, mixed>|IblockEntityViewInterface|null
     */
    public function get(
        int $id,
        array $select = ['ID', 'CODE', 'NAME'],
        int|false $cache = false,
        ?string $dto = null,
    ): array|IblockEntityViewInterface|null;
}
