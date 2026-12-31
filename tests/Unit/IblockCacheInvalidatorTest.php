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

    /**
     * The core saves the element first and then runs OnAfterIBlockElementUpdate handlers.
     * A cache adapter that throws must not turn the completed save into an exception for the caller.
     */
    public function testCompletedElementSaveSucceedsWhenCacheInvalidationThrows(): void
    {
        $failing = new RecordingCache(fail: true);
        $healthy = new RecordingCache();
        $invalidator = new IblockCacheInvalidator($failing, $healthy);
        $invalidator->setLogger(logger: $this->logger);
        $invalidator->register();

        $saved = [];
        $saveElement = static function (array $fields) use (&$saved): bool {
            $saved[] = $fields['ID'];
            EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementUpdate', arguments: [$fields]);

            return true;
        };

        $this->assertTrue($saveElement(['ID' => 7, 'IBLOCK_ID' => 3, 'RESULT' => true]));
        $this->assertSame([7], $saved);
        $this->assertSame([3], $healthy->invalidated);
        $this->assertCount(1, $this->logger->records);
        $this->assertSame('error', $this->logger->records[0]['level']);
        $this->assertSame(RuntimeException::class, $this->logger->records[0]['context']['exception_class']);
    }

    public function testCompletedPropertySaveSucceedsWhenNativeClearAndAdapterThrow(): void
    {
        CIBlock::$failClear = true;
        $failing = new RecordingCache(fail: true);
        $invalidator = new IblockCacheInvalidator($failing);
        $invalidator->setLogger(logger: $this->logger);
        $invalidator->register();

        $setPropertyValuesEx = static function (int $elementId, int $iblockId): bool {
            EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementSetPropertyValuesEx', arguments: [$elementId, $iblockId]);

            return true;
        };

        $this->assertTrue($setPropertyValuesEx(7, 5));
        $this->assertCount(2, $this->logger->records);
        $this->assertSame(['native', RecordingCache::class], array_column(array_column($this->logger->records, 'context'), 'step'));
    }

    /**
     * Regression for the behaviour of 0.0.2: the adapter exception escaped the event handler.
     * Uses only the constructor and register() that already existed in 0.0.2, and reads the PHP error log.
     */
    public function testSaveSucceedsAndFailureIsLoggedWithoutAnyLogger(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'mvc-log-');
        $previous = ini_set('error_log', $file);
        try {
            (new IblockCacheInvalidator(new RecordingCache(fail: true), new RecordingCache()))->register();
            $result = true;
            EventManager::getInstance()->dispatch(eventType: 'OnAfterIBlockElementUpdate', arguments: [['ID' => 7, 'IBLOCK_ID' => 3, 'RESULT' => true]]);
            $this->assertTrue($result);
            $this->assertStringContainsString('Iblock cache invalidation failed', (string) file_get_contents($file));
        } finally {
            ini_set('error_log', $previous === false ? '' : $previous);
            unlink($file);
        }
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

    public function log($level, $message, array $context = []): void
    {
        $this->records[] = ['level' => (string) $level, 'message' => (string) $message, 'context' => $context];
    }
}

final class FailingLogger extends AbstractLogger
{
    public function log($level, $message, array $context = []): void
    {
        throw new RuntimeException(message: 'Logger is unavailable.');
    }
}
