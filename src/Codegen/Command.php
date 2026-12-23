<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Codegen;

use InvalidArgumentException;

final class Command
{
    public const USAGE = <<<'TXT'
Usage:
  iblock-mvc inspect --docroot=PATH --type=TYPE --code=CODE
  iblock-mvc generate --docroot=PATH --type=TYPE --code=CODE --namespace=NAME --class=NAME --part=entity|dto
  iblock-mvc sync --docroot=PATH --type=TYPE --code=CODE --namespace=NAME --class=BASE --part=entity|dto --output=PATH [--check]

inspect prints active property metadata as JSON. generate prints one PHP file to stdout.
sync writes one managed base class. --check reports missing or outdated output without writing it.
TXT;

    /**
     * @param list<string> $arguments
     * @return array<string, string>
     */
    public function options(string $verb, array $arguments): array
    {
        $required = match ($verb) {
            'inspect' => ['docroot', 'type', 'code'],
            'generate' => ['docroot', 'type', 'code', 'namespace', 'class', 'part'],
            'sync' => ['docroot', 'type', 'code', 'namespace', 'class', 'part', 'output'],
            default => throw new InvalidArgumentException('Unknown command. See --help.'),
        };
        $options = [];
        foreach ($arguments as $argument) {
            if ($verb === 'sync' && $argument === '--check' && !isset($options['check'])) {
                $options['check'] = '1';
                continue;
            }

            if (preg_match('/^--([a-z]+)=(.+)$/D', $argument, $match) !== 1
                || !in_array($match[1], $required, true)
                || isset($options[$match[1]])
            ) {
                throw new InvalidArgumentException('Unexpected or repeated option. See --help.');
            }

            $options[$match[1]] = $match[2];
        }

        $missing = array_diff($required, array_keys($options));
        if ($missing !== []) {
            throw new InvalidArgumentException('Missing options: ' . implode(', ', $missing) . '.');
        }

        return $options;
    }

    /**
     * @param array<string, string> $options
     */
    public function run(string $verb, array $options): string
    {
        $schema = (new BitrixSchemaReader())->read($options['type'], $options['code']);

        if ($verb === 'inspect') {
            return json_encode($schema, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
        }

        $sync = $verb === 'sync';
        $source = (new ModelGenerator())->generate($schema, $options['namespace'], $options['class'], $options['part'], baseClass: $sync);
        if (!$sync) {
            return $source;
        }

        $identity = hash('sha256', serialize([
            $schema['type'], $schema['code'], $options['namespace'], $options['class'], $options['part'],
        ]));

        return (new GeneratedModelFile())->sync($options['output'], $identity, $source, check: isset($options['check'])) . "\n";
    }
}
