<?php

declare(strict_types=1);

namespace Examples\Support;

use InvalidArgumentException;

/** Вымышленные инфоблоки в памяти. Значения хранятся исходными, как в базе. */
final class Fixtures
{
    public const EVENTS = 1;

    public const AUTHORS = 2;

    /** @var list<string> Журнал обращений к источнику данных. */
    public static array $calls = [];

    private const ROWS = [
        self::EVENTS => [
            ['ID' => 10, 'NAME' => 'Квадраты & круги', 'CODE' => 'tiles', 'PREVIEW_TEXT' => 'Собрать узор <ромб>', 'EVENT_TYPE' => 'Мозаика', 'CITY' => 'Кубоград', 'REGISTER_UNTIL' => '31.12.2099', 'TAGS' => ['Узор', 'Круг & ромб'], 'AUTHORS' => ['21', '22']],
            ['ID' => 11, 'NAME' => 'Три тропы', 'CODE' => 'paths', 'PREVIEW_TEXT' => 'Найти путь по клеткам', 'EVENT_TYPE' => 'Лабиринт', 'CITY' => '', 'REGISTER_UNTIL' => '10.01.2020', 'TAGS' => ['Путь'], 'AUTHORS' => ['22']],
            ['ID' => 12, 'NAME' => 'Кольцо', 'CODE' => 'circle', 'PREVIEW_TEXT' => '', 'EVENT_TYPE' => null, 'CITY' => 'Ромбоград', 'REGISTER_UNTIL' => null, 'TAGS' => false, 'AUTHORS' => ['21', '22', '23']],
        ],
        self::AUTHORS => [
            ['ID' => 21, 'NAME' => 'Искра', 'CODE' => 'spark'],
            ['ID' => 22, 'NAME' => 'Контур', 'CODE' => 'line'],
            ['ID' => 23, 'NAME' => "О'вал", 'CODE' => 'oval'],
        ],
    ];

    /**
     * @param array<array-key, mixed> $filter
     * @return list<array<string, mixed>>
     */
    public static function find(int $iblockId, array $filter, ?int $limit): array
    {
        $rows = self::ROWS[$iblockId];
        foreach ($filter as $name => $expected) {
            $field = match ($name) {
                'ID' => 'ID',
                '=CODE' => 'CODE',
                '=PROPERTY_CITY' => 'CITY',
                default => throw new InvalidArgumentException("Unsupported example filter '{$name}'."),
            };
            $rows = array_filter($rows, static fn (array $row): bool => in_array($row[$field] ?? null, (array) $expected, true));
        }

        return array_slice(array_values($rows), 0, $limit);
    }
}
