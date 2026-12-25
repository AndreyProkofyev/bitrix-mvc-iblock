<?php

declare(strict_types=1);

use App\Content;
use Proand\Bitrix\Iblock\Cache\IblockCacheInvalidator;
use Proand\Bitrix\Iblock\Cache\BitrixTaggedCache;
use Proand\Bitrix\Iblock\Gateway\BitrixIblockGateway;

// В проекте выше подключается Composer autoload, где App\ указывает на local/classes.
$cache = new BitrixTaggedCache();
Content::boot(new BitrixIblockGateway(anonymous: true), $cache);
(new IblockCacheInvalidator($cache))->register();
