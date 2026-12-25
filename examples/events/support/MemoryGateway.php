<?php

declare(strict_types=1);

namespace Examples\Support;

use Proand\Bitrix\Iblock\Contract\IblockGatewayInterface;

/** Замена BitrixIblockGateway для запуска примера без Битрикс. Так же модели проверяются в unit-тестах. */
final class MemoryGateway implements IblockGatewayInterface
{
    public function findIblockIds(string $code, ?string $type = null): array
    {
        return match ($code) {
            'events' => [Fixtures::EVENTS],
            'authors' => [Fixtures::AUTHORS],
            default => [],
        };
    }

    public function cacheScope(): ?string
    {
        return null;
    }

    public function fetchElements(int $iblockId, array $order, array $filter, array $select, ?int $limit): array
    {
        Fixtures::$calls[] = "fetchElements({$iblockId})";

        $rows = [];
        foreach (Fixtures::find($iblockId, $filter, $limit) as $source) {
            $row = [];
            foreach ($select as $name) {
                if (str_starts_with($name, 'PROPERTY_')) {
                    $row[$name . '_VALUE'] = $source[substr($name, strlen('PROPERTY_'))] ?? null;
                } else {
                    $row[$name] = $source[$name] ?? null;
                }
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
