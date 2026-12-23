<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Codegen;

final class PropertyValue
{
    public static function text(mixed $value): ?string
    {
        return is_string($value) || is_int($value) || is_float($value) ? (string) $value : null;
    }

    public static function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    public static function id(mixed $value): ?int
    {
        if ((!is_int($value) && !is_string($value)) || preg_match('/^[0-9]+$/D', (string) $value) !== 1) {
            return null;
        }

        $id = (int) $value;

        return $id > 0 && (string) $id === ltrim((string) $value, '0') ? $id : null;
    }

    /** @return list<mixed> */
    public static function values(mixed $value, ?callable $convert = null): array
    {
        if ($value === null || $value === false) {
            return [];
        }

        $values = [];
        foreach (is_array($value) ? $value : [$value] as $item) {
            $normalized = $convert === null ? $item : $convert($item);
            if ($normalized !== null) {
                $values[] = $normalized;
            }
        }

        return $values;
    }
}
