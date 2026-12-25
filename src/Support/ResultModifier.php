<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Support;

use UnexpectedValueException;

final class ResultModifier
{
    /**
     * @param array<string, mixed> $item
     * @param list<string> $fieldNames
     * @param list<string> $propertyCodes
     * @return array<string, mixed>
     */
    public static function projectComponentItem(array $item, array $fieldNames, array $propertyCodes): array
    {
        $fields = [];
        foreach ($fieldNames as $name) {
            $fields[$name] = self::rawValue(source: $item, key: $name);
        }

        // Components keep the property code case from the iblock settings, Gateway rows use upper case.
        $properties = $item['PROPERTIES'] ?? [];
        $upperCaseProperties = array_change_key_case($properties, CASE_UPPER);
        foreach ($propertyCodes as $code) {
            if (array_key_exists($code, $fields)) {
                throw new UnexpectedValueException("Duplicate component field '{$code}'.");
            }
            $property = $properties[$code] ?? $upperCaseProperties[strtoupper($code)] ?? [];
            $fields[$code] = self::rawValue(source: is_array($property) ? $property : [], key: 'VALUE');
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $source
     */
    private static function rawValue(array $source, string $key): mixed
    {
        $rawKey = '~' . $key;

        return array_key_exists($rawKey, $source) ? $source[$rawKey] : ($source[$key] ?? null);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function normalize(array $row): array
    {
        $fields = [];

        foreach ($row as $name => $value) {
            if (preg_match('/^PROPERTY_(.+)_VALUE$/D', $name, $property) === 1) {
                $name = $property[1];
            }
            if (array_key_exists($name, $fields)) {
                throw new UnexpectedValueException("Duplicate field '{$name}' after property normalization.");
            }

            $fields[$name] = $value;
        }

        return $fields;
    }
}
