<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Dto;

use LogicException;
use ReflectionClass;
use UnexpectedValueException;
use Proand\Bitrix\Iblock\Contract\IblockEntityViewInterface;
use Proand\Bitrix\Iblock\Support\ResultModifier;

abstract class AbstractIblockEntityView implements IblockEntityViewInterface
{
    public const REQUIRE_LOADED_FIELDS = false;

    protected const FIELD_NAMES = [];

    protected const PROPERTY_CODES = [];

    /** @var array<class-string, array{codes: list<string>, aliases: array<string, string>}> */
    private static array $propertyMetadata = [];

    /** @param array<string, mixed> $fields */
    abstract protected function __construct(array $fields);

    /** @param array<string, mixed> $fields */
    final public static function fromArray(array $fields): static
    {
        if (static::REQUIRE_LOADED_FIELDS) {
            self::assertLoaded($fields, fromComponent: false);
        }

        return new static(static::mapFields($fields, fromComponent: false));
    }

    /** @param array<string, mixed> $item One item of a list component or the result of a detail component. */
    final public static function fromComponent(array $item): static
    {
        if (static::REQUIRE_LOADED_FIELDS) {
            self::assertLoaded($item, fromComponent: true);
        }

        return new static(static::mapFields($item, fromComponent: true));
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    protected static function mapFields(array $fields, bool $fromComponent): array
    {
        $metadata = self::metadata();
        if ($fromComponent) {
            $fields = ResultModifier::projectComponentItem($fields, static::FIELD_NAMES, $metadata['codes']);
        }

        $mapped = $fields;
        foreach ($metadata['aliases'] as $name => $code) {
            if ($name === $code || !array_key_exists($code, $fields)) {
                continue;
            }
            if (array_key_exists($name, $fields)) {
                throw new UnexpectedValueException("Iblock property '{$code}' collides with View field '{$name}'.");
            }

            $mapped[$name] = $fields[$code];
        }

        return $mapped;
    }

    /** @param array<string, mixed> $row */
    private static function assertLoaded(array $row, bool $fromComponent): void
    {
        $codes = self::metadata()['codes'];
        foreach (static::FIELD_NAMES as $name) {
            if (!array_key_exists($name, $row) && (!$fromComponent || !array_key_exists('~' . $name, $row))) {
                throw new UnexpectedValueException(static::class . ": field '{$name}' was not loaded.");
            }
        }

        $properties = $fromComponent && is_array($row['PROPERTIES'] ?? null)
            ? array_change_key_case($row['PROPERTIES'], CASE_UPPER)
            : [];
        foreach ($codes as $code) {
            if ($fromComponent) {
                $property = $row['PROPERTIES'][$code] ?? $properties[strtoupper($code)] ?? null;
                $loaded = is_array($property) && (array_key_exists('~VALUE', $property) || array_key_exists('VALUE', $property));
            } else {
                $loaded = array_key_exists($code, $row);
            }
            if (!$loaded) {
                throw new UnexpectedValueException(static::class . ": field '{$code}' was not loaded.");
            }
        }
    }

    /** @return array{codes: list<string>, aliases: array<string, string>} */
    private static function metadata(): array
    {
        return self::$propertyMetadata[static::class] ??= self::readPropertyMetadata();
    }

    /** @return array{codes: list<string>, aliases: array<string, string>} */
    private static function readPropertyMetadata(): array
    {
        $aliases = [];
        foreach ((new ReflectionClass(static::class))->getProperties() as $property) {
            $attributes = $property->getAttributes(IblockProperty::class);
            if ($attributes === []) {
                continue;
            }
            if (!$property->isPublic() || $property->isStatic()) {
                throw new LogicException('IblockProperty requires a public instance property.');
            }

            $aliases[$property->getName()] = $attributes[0]->newInstance()->code;
        }

        $additionalCodes = array_diff(array_unique($aliases), static::PROPERTY_CODES);

        return [
            'codes' => [...static::PROPERTY_CODES, ...array_values($additionalCodes)],
            'aliases' => $aliases,
        ];
    }
}
