<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Iblock\Codegen\Command;

final class CommandTest extends TestCase
{
    private const SYNC = [
        '--docroot=.', '--type=content', '--code=news', '--namespace=App\Generated',
        '--class=NewsBase', '--part=entity', '--output=NewsBase.php',
    ];

    public function testCheckIsOptInForSync(): void
    {
        $command = new Command();
        $this->assertArrayNotHasKey('check', $command->options('sync', self::SYNC));
        $this->assertSame('1', $command->options('sync', [...self::SYNC, '--check'])['check']);
    }

    #[DataProvider('invalidOptions')]
    public function testRejectsAmbiguousOrIncompleteCommands(string $verb, array $arguments): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Command())->options($verb, $arguments);
    }

    public static function invalidOptions(): iterable
    {
        yield 'duplicate output' => ['sync', [...self::SYNC, '--output=other.php']];
        yield 'missing output' => ['sync', array_slice(self::SYNC, 0, -1)];
        yield 'duplicate check' => ['sync', [...self::SYNC, '--check', '--check']];
        yield 'check on generate' => ['generate', [...array_slice(self::SYNC, 0, -1), '--check']];
        yield 'unknown verb' => ['write', self::SYNC];
    }
}
