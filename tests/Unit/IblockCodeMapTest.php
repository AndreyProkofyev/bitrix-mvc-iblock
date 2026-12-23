<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Proand\Bitrix\Iblock\Config\IblockCodeMap;
use Proand\Bitrix\Iblock\Contract\IblockGatewayInterface;

final class IblockCodeMapTest extends TestCase
{
    public function testResolvesByCodeAndType(): void
    {
        $gateway = $this->createMock(IblockGatewayInterface::class);
        $gateway->expects($this->once())->method('findIblockIds')->with('news', 'content')->willReturn([17]);

        $this->assertSame(17, (new IblockCodeMap($gateway))->resolve(code: 'news', type: 'content'));
    }

    public function testOptionalLookupDistinguishesAbsenceFromAnId(): void
    {
        $gateway = $this->createMock(IblockGatewayInterface::class);
        $gateway->expects($this->exactly(2))->method('findIblockIds')
            ->with('shops', 'content')->willReturn([], [17]);
        $map = new IblockCodeMap($gateway);

        $this->assertNull($map->find('shops', 'content'));
        $this->assertSame(17, $map->find('shops', 'content'));
    }

    public function testOptionalLookupPropagatesQueryFailures(): void
    {
        $gateway = $this->createStub(IblockGatewayInterface::class);
        $gateway->method('findIblockIds')->willThrowException(new RuntimeException('Unavailable'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unavailable');
        (new IblockCodeMap($gateway))->find('shops');
    }

    public function testOptionalLookupRejectsDuplicates(): void
    {
        $gateway = $this->createStub(IblockGatewayInterface::class);
        $gateway->method('findIblockIds')->willReturn([17, 18]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is ambiguous');
        (new IblockCodeMap($gateway))->find('shops');
    }

    public function testMissingIblockFails(): void
    {
        $gateway = $this->createStub(IblockGatewayInterface::class);
        $gateway->method('findIblockIds')->willReturn([]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('was not found');
        (new IblockCodeMap($gateway))->resolve('news');
    }

    public function testAmbiguousCodeFails(): void
    {
        $gateway = $this->createStub(IblockGatewayInterface::class);
        $gateway->method('findIblockIds')->willReturn([17, 18]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is ambiguous');
        (new IblockCodeMap($gateway))->resolve('news');
    }

    public function testBlankCodeFailsBeforeCallingTheGateway(): void
    {
        $gateway = $this->createMock(IblockGatewayInterface::class);
        $gateway->expects($this->never())->method('findIblockIds');

        $this->expectException(InvalidArgumentException::class);
        (new IblockCodeMap($gateway))->resolve(' ');
    }
}
