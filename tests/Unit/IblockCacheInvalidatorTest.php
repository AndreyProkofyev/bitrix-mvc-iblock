<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Tests\Unit;

use Bitrix\Main\EventManager;
use CIBlock;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Iblock\Cache\IblockCacheInvalidator;
use Proand\Bitrix\Iblock\Contract\CachePortInterface;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;
use Throwable;

final class IblockCacheInvalidatorTest extends TestCase
{
    private RecordingLogger $logger;

    protected function setUp(): void
    {
        require_once __DIR__ . '/../Fixtures/BitrixRuntimeStub.php';
        EventManager::reset();
        CIBlock::$enabled = true;
        CIBlock::$failClear = false;
        CIBlock::$cleared = [];
        $this->logger = new RecordingLogger();
    }

    public function testFailureOfFirstAdapterDoesNotStopTheOthersOrTheSave(): void
    {
        $first = new RecordingCache(fail: true);
        $second = new RecordingCache();
        $third = new RecordingCache();
        $invalidator = new IblockCacheInvalidator($first, $second, $third);
        $invalidator->setLogger(logger: $this->logger);
        $invalidator->register();

        EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementUpdate', arguments: [['ID' => 7, 'IBLOCK_ID' => 3, 'RESULT' => true, 'NAME' => 'Private name']]);

        $this->assertSame([3], $second->invalidated);
        $this->assertSame([3], $third->invalidated);
        $this->assertCount(1, $this->logger->records);
        $this->assertSame('OnAfterIBlockElementUpdate', $this->logger->records[0]['context']['event']);
        $this->assertSame(3, $this->logger->records[0]['context']['iblock_id']);
        $this->assertSame(RecordingCache::class, $this->logger->records[0]['context']['step']);
        $this->assertStringNotContainsString('Private name', json_encode($this->logger->records, JSON_THROW_ON_ERROR));
    }

    public function testFailureOfLastAdapterIsLoggedAndDoesNotEscape(): void
    {
        $first = new RecordingCache();
        $last = new RecordingCache(fail: true);
        $invalidator = new IblockCacheInvalidator($first, $last);
        $invalidator->setLogger(logger: $this->logger);
        $invalidator->register();

        EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementAdd', arguments: [['ID' => 8, 'IBLOCK_ID' => 4, 'RESULT' => 8]]);

        $this->assertSame([4], $first->invalidated);
        $this->assertCount(1, $this->logger->records);
    }

    /** @return iterable<string, array{string}> */
    public static function propertyEvents(): iterable
    {
        yield 'SetPropertyValues' => ['OnAfterIBlockElementSetPropertyValues'];
        yield 'SetPropertyValuesEx' => ['OnAfterIBlockElementSetPropertyValuesEx'];
    }

    /** @dataProvider propertyEvents */
    public function testNativeClearFailureStillInvalidatesAdapters(string $event): void
    {
        CIBlock::$failClear = true;
        $cache = new RecordingCache();
        $invalidator = new IblockCacheInvalidator($cache);
        $invalidator->setLogger(logger: $this->logger);
        $invalidator->register();

        EventManager::getInstance()->dispatch(eventType: $event, arguments: [7, 5]);

        $this->assertSame([5], $cache->invalidated);
        $this->assertCount(1, $this->logger->records);
        $this->assertSame('native', $this->logger->records[0]['context']['step']);
        $this->assertSame($event, $this->logger->records[0]['context']['event']);
    }

    public function testPropertyChangeClearsNativeTagAndAdapters(): void
    {
        $cache = new RecordingCache();
        $invalidator = new IblockCacheInvalidator($cache);
        $invalidator->setLogger(logger: $this->logger);
        $invalidator->register();

        EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementSetPropertyValuesEx', arguments: [7, 5]);

        $this->assertSame([5], CIBlock::$cleared);
        $this->assertSame([5], $cache->invalidated);
        $this->assertSame([], $this->logger->records);
    }

    public function testRepeatedRegistrationDoesNotDuplicateHandlers(): void
    {
        $cache = new RecordingCache();
        $invalidator = new IblockCacheInvalidator($cache);
        $invalidator->setLogger(logger: $this->logger);
        $invalidator->register();
        $invalidator->register();

        $this->assertSame(1, EventManager::getInstance()->countHandlers(eventType: 'OnAfterIBlockElementUpdate'));
        EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementUpdate', arguments: [['IBLOCK_ID' => 3, 'RESULT' => true]]);
        $this->assertSame([3], $cache->invalidated);
    }

    public function testFailedSaveAndDisabledTagCacheDoNotInvalidate(): void
    {
        $cache = new RecordingCache();
        $invalidator = new IblockCacheInvalidator($cache);
        $invalidator->setLogger(logger: $this->logger);
        $invalidator->register();

        EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementUpdate', arguments: [['IBLOCK_ID' => 3, 'RESULT' => false]]);
        CIBlock::$enabled = false;
        EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementUpdate', arguments: [['IBLOCK_ID' => 3, 'RESULT' => true]]);
        EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementSetPropertyValues', arguments: [7, 3]);

        $this->assertSame([], $cache->invalidated);
        $this->assertSame([], CIBlock::$cleared);
    }

    public function testObserverReceivesFailureAndItsOwnExceptionIsIsolated(): void
    {
        $seen = [];
        $cache = new RecordingCache(fail: true);
        $invalidator = new IblockCacheInvalidator($cache);
        $invalidator->setLogger(logger: $this->logger);
        $invalidator->setOnError(onError: static function (Throwable $error) use (&$seen): never {
            $seen[] = $error::class;
            throw new RuntimeException(message: 'Observer failed.');
        });
        $invalidator->register();

        EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementDelete', arguments: [['IBLOCK_ID' => 3]]);

        $this->assertSame([RuntimeException::class], $seen);
        $this->assertCount(2, $this->logger->records);
        $this->assertSame('Iblock cache invalidation error observer failed', $this->logger->records[1]['message']);
    }

    public function testFailingLoggerFallsBackToErrorLog(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'mvc-log-');
        $previous = ini_set('error_log', $file);
        try {
            $invalidator = new IblockCacheInvalidator(new RecordingCache(fail: true));
            $invalidator->setLogger(logger: new FailingLogger());
            $invalidator->register();
            EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementUpdate', arguments: [['IBLOCK_ID' => 3, 'RESULT' => true]]);
            $this->assertStringContainsString('proand/bitrix-mvc-iblock: Iblock cache invalidation failed', (string) file_get_contents($file));
        } finally {
            ini_set('error_log', $previous === false ? '' : $previous);
            unlink($file);
        }
    }

    public function testDirectAdapterInvalidationStillReportsFailure(): void
    {
        $this->expectException(RuntimeException::class);
        (new RecordingCache(fail: true))->invalidate(iblockId: 3);
    }
}

final class RecordingCache implements CachePortInterface
{
    /** @var list<int> */
    public array $invalidated = [];

    public function __construct(private readonly bool $fail = false)
    {
    }

    public function remember(int $iblockId, string $key, int $ttl, callable $load): array
    {
        return $load();
    }

    public function invalidate(int $iblockId): void
    {
        if ($this->fail) {
            throw new RuntimeException(message: 'Cache storage refused invalidation.');
        }

        $this->invalidated[] = $iblockId;
    }
}

final class RecordingLogger extends AbstractLogger
{
    /** @var list<array{level: string, message: string, context: array<string, mixed>}> */
    public array $records = [];

    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => (string) $level, 'message' => (string) $message, 'context' => $context];
    }
}

final class FailingLogger extends AbstractLogger
{
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        throw new RuntimeException(message: 'Logger is unavailable.');
    }
}
