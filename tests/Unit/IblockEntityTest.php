<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Tests\Unit;

use DomainException;
use Generator;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Iblock\Contract\CachePortInterface;
use Proand\Bitrix\Iblock\Contract\IblockCacheScopeInterface;
use Proand\Bitrix\Iblock\Contract\IblockEntityViewInterface;
use Proand\Bitrix\Iblock\Contract\IblockGatewayInterface;
use Proand\Bitrix\Iblock\Entity\AbstractIblockEntity;

final class IblockEntityTest extends TestCase
{
    public function testQueryCanReuseTheSameRowsForRawAndDtoResults(): void
    {
        $gateway = $this->createMock(IblockGatewayInterface::class);
        $gateway->method('findIblockIds')->willReturn([17]);
        $gateway->method('cacheScope')->willReturn('public-test');
        $gateway->expects($this->exactly(2))
            ->method('fetchElements')
            ->willReturn([['ID' => 4, 'PROPERTY_LABEL_VALUE' => 'Test']]);
        $cache = new class implements CachePortInterface {
            private array $entries = [];

            public function remember(int $iblockId, string $key, int $ttl, callable $load): array
            {
                return $this->entries[$iblockId][$key] ??= $load();
            }

            public function invalidate(int $iblockId): void
            {
                unset($this->entries[$iblockId]);
            }
        };
        $news = new TestNews(gateway: $gateway, cachePort: $cache);

        $this->assertSame([['ID' => 4, 'PROPERTY_LABEL_VALUE' => 'Test']], $news->list(cache: 60));
        $views = $news->list(cache: 60, dto: TestNewsView::class, generator: true);
        $this->assertInstanceOf(Generator::class, $views);
        $this->assertSame('Test', $views->current()->label);

        $news->clearCache();
        $news->list(cache: 60);
    }

    public function testIblockSpecificScopeIsCheckedBeforeReadingWarmRows(): void
    {
        $gateway = $this->createMock(IblockCacheScopeInterface::class);
        $gateway->method('findIblockIds')->willReturn([17]);
        $gateway->expects($this->never())->method('cacheScope');
        $gateway->expects($this->once())->method('cacheScopeForIblock')->with(17)
            ->willThrowException(new DomainException('Unsupported permission mode'));
        $gateway->expects($this->never())->method('fetchElements');
        $cache = $this->createMock(CachePortInterface::class);
        $cache->expects($this->never())->method('remember');

        $this->expectException(DomainException::class);
        (new TestNews($gateway, $cache))->list(cache: 60);
    }

    public function testUnknownIblockScopeDoesNotFallBackToSharedCache(): void
    {
        $gateway = $this->createMock(IblockCacheScopeInterface::class);
        $gateway->method('findIblockIds')->willReturn([17]);
        $gateway->expects($this->never())->method('cacheScope');
        $gateway->expects($this->once())->method('cacheScopeForIblock')->with(17)->willReturn(null);
        $gateway->expects($this->once())->method('fetchElements')->willReturn([]);
        $cache = $this->createMock(CachePortInterface::class);
        $cache->expects($this->never())->method('remember');

        $this->assertSame([], (new TestNews($gateway, $cache))->list(cache: 60));
    }

    public function testGetUsesIdAndBypassesCacheForAnUnknownScope(): void
    {
        $gateway = $this->createMock(IblockGatewayInterface::class);
        $gateway->method('findIblockIds')->willReturn([17]);
        $gateway->method('cacheScope')->willReturn(null);
        $gateway->expects($this->once())
            ->method('fetchElements')
            ->with(17, ['SORT' => 'ASC', 'ID' => 'ASC'], ['ID' => 4], ['NAME'], 1)
            ->willReturn([]);
        $cache = $this->createMock(CachePortInterface::class);
        $cache->expects($this->never())->method('remember');

        $news = new TestNews(gateway: $gateway, cachePort: $cache);

        $this->assertNull($news->get(id: 4, select: ['NAME'], cache: 60));
    }
}

final class TestNews extends AbstractIblockEntity
{
    protected const IBLOCK_CODE = 'news';
}

final class TestNewsView implements IblockEntityViewInterface
{
    private function __construct(public readonly string $label)
    {
    }

    public static function fromArray(array $fields): static
    {
        return new self($fields['LABEL']);
    }
}
