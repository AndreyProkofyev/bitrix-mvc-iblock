<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Codegen;

use InvalidArgumentException;
use ParseError;
use Proand\Bitrix\Iblock\Dto\AbstractIblockEntityView;
use Proand\Bitrix\Iblock\Entity\AbstractIblockEntity;

/**
 * @phpstan-type Property array{code: string, type: string, userType: string, multiple: bool}
 * @phpstan-type GeneratedProperty array{key: string, name: string, code: string, type: string, userType: string, multiple: bool}
 */
final class ModelGenerator
{
    private const RESERVED_CLASS_NAMES = [
        'bool', 'int', 'float', 'string', 'null', 'true', 'false', 'object',
        'mixed', 'never', 'void', 'iterable', 'self', 'parent', 'static',
    ];

    /**
     * @param array{code: string, type: string, properties: list<Property>} $schema
     */
    public function generate(array $schema, string $namespace, string $class, string $part, bool $baseClass = false): string
    {
        foreach ([$class, ...explode('\\', $namespace)] as $identifier) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $identifier) !== 1) {
                throw new InvalidArgumentException('Expected a PHP namespace and a valid class name.');
            }
        }
        $className = $part === 'dto' && !$baseClass ? $class . 'View' : $class;
        if (in_array(strtolower($className), self::RESERVED_CLASS_NAMES, true)) {
            throw new InvalidArgumentException("Reserved PHP class name '{$className}'.");
        }

        $properties = [];
        foreach ($schema['properties'] as $property) {
            if ($property['code'] === '') {
                continue;
            }

            $code = strtoupper($property['code']);
            if (preg_match('/^[A-Z0-9_]+$/D', $code) !== 1) {
                throw new InvalidArgumentException("Unsupported property code {$property['code']}.");
            }
            if (in_array($code, ['ID', 'IBLOCK_ID', 'NAME', 'CODE', 'SORT'], true)) {
                throw new InvalidArgumentException("Property code {$code} collides with a Bitrix element field.");
            }

            $name = 'property' . str_replace('_', '', ucwords(strtolower($code), '_'));
            if (isset($properties[strtolower($name)])) {
                throw new InvalidArgumentException("Property code {$code} produces duplicate field {$name}.");
            }

            $properties[strtolower($name)] = ['key' => "PROPERTY_{$code}", 'name' => $name, 'code' => $code] + $property;
        }

        $source = "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$namespace};\n\n";
        $source .= match ($part) {
            'entity' => $this->entity($schema, $className, $properties, $baseClass),
            'dto' => $this->dto($className, $properties, $baseClass),
            default => throw new InvalidArgumentException('Expected --part=entity or --part=dto.'),
        };
        try {
            // @phpstan-ignore function.resultUnused (TOKEN_PARSE throws on invalid generated PHP.)
            token_get_all($source, TOKEN_PARSE);
        } catch (ParseError $parseError) {
            throw new InvalidArgumentException('Invalid PHP name or generated source.', previous: $parseError);
        }

        return $source;
    }

    /**
     * @param array<string, GeneratedProperty> $properties
     * @param array{code: string, type: string} $schema
     */
    private function entity(array $schema, string $class, array $properties, bool $baseClass): string
    {
        $code = var_export($schema['code'], true);
        $type = var_export($schema['type'], true);
        $fields = ['ID', 'NAME', 'CODE', ...array_column($properties, 'key')];
        $select = implode("\n", array_map(static fn(string $field): string => '        ' . var_export($field, true) . ',', $fields));
        $modifier = $baseClass ? 'abstract' : 'final';
        $parent = AbstractIblockEntity::class;

        return <<<PHP
{$modifier} class {$class} extends \\{$parent}
{
    public const IBLOCK_CODE = {$code};
    public const IBLOCK_TYPE = {$type};
    public const SELECT = [
{$select}
    ];
}

PHP;
    }

    /**
     * @param array<string, GeneratedProperty> $properties
     */
    private function dto(string $class, array $properties, bool $baseClass): string
    {
        $declarations = [
            '    public readonly int $id;',
            '    public readonly string $name;',
            '    public readonly string $code;',
        ];
        $assignments = [
            '        $this->id = (int) ($fields[\'ID\'] ?? 0);',
            '        $this->name = (string) ($fields[\'NAME\'] ?? \'\');',
            '        $this->code = (string) ($fields[\'CODE\'] ?? \'\');',
        ];
        foreach ($properties as $property) {
            [$type, $converter] = $this->mapping($property['type'], $property['userType']);
            $value = '$fields[' . var_export($property['code'], true) . '] ?? null';
            $parameterType = $type === 'mixed' ? $type : "?{$type}";
            if ($property['multiple']) {
                $declarations[] = "    /** @var list<{$type}> */";
                $parameterType = 'array';
                $callback = $converter === null ? '' : ", PropertyValue::{$converter}(...)";
                $value = "PropertyValue::values({$value}{$callback})";
            } elseif ($converter !== null) {
                $value = "PropertyValue::{$converter}({$value})";
            }

            $declarations[] = '    public readonly ' . $parameterType . ' $' . $property['name'] . ';';
            $assignments[] = '        $this->' . $property['name'] . " = {$value};";
        }

        $codes = implode(', ', array_map(static fn(string $code): string => var_export($code, true), array_column($properties, 'code')));
        $propertyDeclarations = implode("\n", $declarations);
        $values = implode("\n", $assignments);
        $helper = '';
        if (strcasecmp($class, 'PropertyValue') === 0) {
            $values = str_replace('PropertyValue::', '\\' . PropertyValue::class . '::', $values);
        } elseif (str_contains($values, 'PropertyValue::')) {
            $helper = 'use ' . PropertyValue::class . ";\n\n";
        }
        $parent = AbstractIblockEntityView::class;
        $modifier = $baseClass ? 'abstract ' : '';
        $codesVisibility = $baseClass ? 'public' : 'protected';

        return <<<PHP
{$helper}{$modifier}class {$class} extends \\{$parent}
{
    protected const FIELD_NAMES = ['ID', 'NAME', 'CODE'];
    {$codesVisibility} const PROPERTY_CODES = [{$codes}];

{$propertyDeclarations}

    protected function __construct(array \$fields)
    {
{$values}
    }
}

PHP;
    }

    /** @return array{string, string|null} */
    private function mapping(string $type, string $userType): array
    {
        if (!in_array($userType, ['', 'Date', 'DateTime'], true)) {
            return ['mixed', null];
        }

        return match ($type) {
            'S', 'L' => ['string', 'text'],
            'N' => ['float', 'number'],
            'E', 'G', 'F' => ['int', 'id'],
            default => ['mixed', null],
        };
    }
}
