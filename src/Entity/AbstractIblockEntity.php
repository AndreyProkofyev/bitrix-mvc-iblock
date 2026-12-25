<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Entity;

use Generator;
use Proand\Bitrix\Iblock\Dto\AbstractIblockEntityView;
use Proand\Bitrix\Iblock\Gateway\BitrixIblockGateway;
use InvalidArgumentException;
use Proand\Bitrix\Iblock\Config\IblockCodeMap;
use Proand\Bitrix\Iblock\Contract\CachePortInterface;
use Proand\Bitrix\Iblock\Contract\IblockCacheScopeInterface;
use Proand\Bitrix\Iblock\Contract\IblockEntityInterface;
use Proand\Bitrix\Iblock\Contract\IblockEntityViewInterface;
use Proand\Bitrix\Iblock\Contract\IblockGatewayInterface;
use Proand\Bitrix\Iblock\Dto\ArrayToViewFactory;

abstract class AbstractIblockEntity implements IblockEntityInterface
{
    protected const IBLOCK_CODE = '';

    protected const IBLOCK_TYPE = null;

    private readonly IblockCodeMap $codeMap;

    public function __construct(
        private readonly IblockGatewayInterface $gateway,
        private readonly ?CachePortInterface $cachePort = null,
    ) {
        $this->codeMap = new IblockCodeMap($gateway);
    }

    final public function list(
        array $order = ['SORT' => 'ASC', 'ID' => 'ASC'],
        array $filter = [],
        array $select = ['ID', 'CODE', 'NAME'],
        ?int $limit = null,
        int|false $cache = false,
        ?string $dto = null,
        bool $generator = false,
    ): array|Generator {
        if ($limit !== null && $limit < 1) {
            throw new InvalidArgumentException('The limit must be positive.');
        }
        if ($cache !== false && $cache < 1) {
            throw new InvalidArgumentException('The cache TTL must be positive.');
        }
        if ($dto !== null && !is_subclass_of($dto, IblockEntityViewInterface::class)) {
            throw new InvalidArgumentException('A DTO must implement IblockEntityViewInterface.');
        }

        $iblockId = $this->resolveIblockId();
        $strict = $dto !== null && is_subclass_of($dto, AbstractIblockEntityView::class) && $dto::REQUIRE_LOADED_FIELDS;
        $gateway = $strict && $this->gateway instanceof BitrixIblockGateway
            ? $this->gateway->forStrictProjection()
            : $this->gateway;
        $load = fn (): array => $gateway->fetchElements(
            iblockId: $iblockId,
            order: $order,
            filter: $filter,
            select: $select,
            limit: $limit,
        );

        $scope = null;
        if ($cache !== false && $this->cachePort instanceof CachePortInterface) {
            $scope = $this->gateway instanceof IblockCacheScopeInterface
                ? $this->gateway->cacheScopeForIblock($iblockId)
                : $this->gateway->cacheScope();
        }
        if ($scope === null) {
            $rows = $load();
        } else {
            $key = hash('sha256', serialize([static::class, $scope, $order, $filter, $select, $limit, $cache]));
            // Legacy rows may contain synthesized nulls for missing properties.
            $key = $strict ? 'strict.' . $key : $key;
            $rows = $this->cachePort->remember(iblockId: $iblockId, key: $key, ttl: $cache, load: $load);
        }

        $items = $this->mapRows(rows: $rows, dto: $dto);

        return $generator ? $items : iterator_to_array($items, preserve_keys: false);
    }

    final public function get(
        int $id,
        array $select = ['ID', 'CODE', 'NAME'],
        int|false $cache = false,
        ?string $dto = null,
    ): array|IblockEntityViewInterface|null {
        if ($id < 1) {
            throw new InvalidArgumentException('The element ID must be positive.');
        }

        $rows = $this->list(filter: ['ID' => $id], select: $select, limit: 1, cache: $cache, dto: $dto);

        return $rows[0] ?? null;
    }

    final public function clearCache(): void
    {
        $this->cachePort?->invalidate($this->resolveIblockId());
    }

    private function resolveIblockId(): int
    {
        return $this->codeMap->resolve(code: static::IBLOCK_CODE, type: static::IBLOCK_TYPE);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param class-string<IblockEntityViewInterface>|null $dto
     * @return Generator<int, array<string, mixed>|IblockEntityViewInterface>
     */
    private function mapRows(array $rows, ?string $dto): Generator
    {
        foreach ($rows as $row) {
            yield $dto === null ? $row : ArrayToViewFactory::create(view: $dto, row: $row);
        }
    }
}
