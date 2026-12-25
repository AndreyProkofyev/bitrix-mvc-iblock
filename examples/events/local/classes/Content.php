<?php

declare(strict_types=1);

namespace App;

use App\Entity\Event;
use App\Entity\Author;
use LogicException;
use Proand\Bitrix\Iblock\Config\IblockCodeMap;
use Proand\Bitrix\Iblock\Contract\CachePortInterface;
use Proand\Bitrix\Iblock\Contract\IblockGatewayInterface;

/** Единственное место, где проект собирает свои Entity. Настраивается в init.php. */
final class Content
{
    private static ?IblockGatewayInterface $gateway = null;

    private static ?CachePortInterface $cache = null;

    public static function boot(IblockGatewayInterface $gateway, ?CachePortInterface $cache = null): void
    {
        self::$gateway = $gateway;
        self::$cache = $cache;
    }

    public static function events(): Event
    {
        return new Event(self::gateway(), self::$cache);
    }

    public static function authors(): Author
    {
        return new Author(self::gateway(), self::$cache);
    }

    public static function iblockId(string $code, string $type): int
    {
        return (new IblockCodeMap(self::gateway()))->resolve($code, $type);
    }

    private static function gateway(): IblockGatewayInterface
    {
        return self::$gateway ?? throw new LogicException('Call Content::boot() in init.php first.');
    }
}
