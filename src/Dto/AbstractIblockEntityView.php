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
    protected const FIELD_NAMES = [];

    protected const PROPERTY_CODES = [];

    /** @var array<class-string, array{codes: list<string>, aliases: array<string, string>}> */
    private static array $propertyMetadata = [];

    /** @param array<string, mixed> $fields */
    abstract protected function __construct(array $fields);

    /** @param array<string, mixed> $fields */
    final public static function fromArray(array $fields): static
    {
        return new static(static::mapFields($fields, fromComponent: false));
    }

    /** @param array<string, mixed> $item One news.list item or the news.detail result. */
    final public static function fromComponent(array $item): static
    {
        return new static(static::mapFields($item, fromComponent: true));
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    protected static function mapFields(array $fields, bool $fromComponent): array
    {
        $metadata = self::$propertyMetadata[static::class] ??= self::readPropertyMetadata();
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
