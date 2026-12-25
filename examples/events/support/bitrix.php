<?php

// Минимальные заглушки API Битрикс для запуска примера. В проекте эти классы даёт ядро.

declare(strict_types=1);

use Examples\Support\Fixtures;

const B_PROLOG_INCLUDED = true;

/** Как в ядре: одиночный & остаётся без изменений. */
function htmlspecialcharsEx(string $value): string
{
    return strtr($value, [
        '&amp;' => '&amp;amp;', '&lt;' => '&amp;lt;', '&gt;' => '&amp;gt;', '&quot;' => '&amp;quot;',
        '<' => '&lt;', '>' => '&gt;', '"' => '&quot;',
    ]);
}

final class CIBlock
{
    public static function registerWithTagCache(int $iblockId): void
    {
    }
}

final class CIBlockElement
{
    /** @param list<array<string, mixed>> $rows */
    private function __construct(private array $rows)
    {
    }

    public static function GetByID(int|string $id): self
    {
        Fixtures::$calls[] = "GetByID({$id})";

        return new self(Fixtures::find(Fixtures::AUTHORS, ['ID' => (int) $id], 1));
    }

    /**
     * Поддерживает только выборку из примера before/main_event.php.
     *
     * @param array<string, string> $order
     * @param array<string, mixed> $filter
     * @param array{nTopCount: int} $navigation
     * @param list<string> $select
     */
    public static function GetList(array $order, array $filter, bool $group, array $navigation, array $select): self
    {
        $rows = [];
        foreach (Fixtures::find(Fixtures::EVENTS, ['=CODE' => $filter['=CODE']], $navigation['nTopCount']) as $source) {
            $row = [];
            foreach ($select as $name) {
                if (str_starts_with($name, 'PROPERTY_')) {
                    $row[$name . '_VALUE'] = $source[substr($name, strlen('PROPERTY_'))];
                } else {
                    $row[$name] = $source[$name];
                }
            }
            $rows[] = $row;
        }

        return new self($rows);
    }

    /** @return array<string, mixed>|false */
    public function GetNext(): array|false
    {
        $row = array_shift($this->rows);
        if ($row === null) {
            return false;
        }

        $result = [];
        foreach ($row as $name => $value) {
            $result['~' . $name] = $value;
            $result[$name] = is_string($value) ? htmlspecialcharsEx($value) : $value;
        }

        return $result;
    }
}

final class CMain
{
    public function SetTitle(string $title): void
    {
    }

    public function IncludeFile(string $path): void
    {
        require $_SERVER['DOCUMENT_ROOT'] . $path;
    }

    /** @param array<string, mixed> $arParams */
    public function IncludeComponent(string $name, string $template, array $arParams): void
    {
        $arResult = self::result($name, $arParams);
        $directory = dirname(__DIR__) . '/local/templates/.default/components/' . str_replace(':', '/', $name) . '/' . $template;
        require $directory . '/result_modifier.php';
        require $directory . '/template.php';
    }

    /**
     * Повторяет форму $arResult штатных компонентов: исходные значения под ~, экранированные рядом.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public static function result(string $name, array $params): array
    {
        $isList = $name === 'bitrix:news.list';
        $filter = $isList ? ($GLOBALS[$params['FILTER_NAME'] ?? ''] ?? []) : ['=CODE' => $params['ELEMENT_CODE']];
        $rows = Fixtures::find($params['IBLOCK_ID'], $filter, $isList ? $params['NEWS_COUNT'] : 1);

        $items = [];
        foreach ($rows as $row) {
            $item = ['PROPERTIES' => []];
            foreach ($params['FIELD_CODE'] as $field) {
                $item['~' . $field] = $row[$field];
                $item[$field] = self::escape($row[$field]);
            }
            foreach ($params['PROPERTY_CODE'] as $code) {
                $item['PROPERTIES'][$code] = ['~VALUE' => $row[$code], 'VALUE' => self::escape($row[$code])];
            }
            $items[] = $item;
        }

        return $isList ? ['ITEMS' => $items] : $items[0] ?? throw new RuntimeException('Element was not found.');
    }

    private static function escape(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => array_map(self::escape(...), $value),
            is_string($value) => htmlspecialcharsEx($value),
            default => $value,
        };
    }
}
