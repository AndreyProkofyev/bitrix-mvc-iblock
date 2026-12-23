<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Cache;

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Throwable;
use Proand\Bitrix\Iblock\Contract\CachePortInterface;

final class BitrixTaggedCache implements CachePortInterface
{
    public function remember(int $iblockId, string $key, int $ttl, callable $load): array
    {
        $cache = Cache::createInstance();
        $path = $this->path($iblockId);
        if (!$cache->startDataCache(TTL: $ttl, uniqueString: $key, initDir: $path)) {
            return $cache->getVars();
        }

        try {
            $tags = Application::getInstance()->getTaggedCache();
            $tags->startTagCache($path);
            try {
                $tags->registerTag($this->tag($iblockId));
                $tags->registerTag("iblock_id_{$iblockId}");
                $value = $load();
            } catch (Throwable $error) {
                $tags->abortTagCache();
                throw $error;
            }
            $tags->endTagCache();
            $cache->endDataCache($value);
        } catch (Throwable $throwable) {
            $cache->abortDataCache();
            throw $throwable;
        }

        return $value;
    }

    public function invalidate(int $iblockId): void
    {
        Application::getInstance()->getTaggedCache()->clearByTag($this->tag($iblockId));
    }

    private function path(int $iblockId): string
    {
        return "/proand/bitrix-mvc-iblock/{$iblockId}";
    }

    private function tag(int $iblockId): string
    {
        return "proand_mvc_iblock_{$iblockId}";
    }
}
