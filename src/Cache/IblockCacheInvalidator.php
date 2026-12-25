<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Cache;

use Bitrix\Main\EventManager;
use CIBlock;
use Proand\Bitrix\Iblock\Contract\CachePortInterface;

final class IblockCacheInvalidator
{
    /** @var list<CachePortInterface> */
    private readonly array $caches;

    public function __construct(CachePortInterface ...$caches)
    {
        $this->caches = array_values($caches);
    }

    public function register(): void
    {
        $events = EventManager::getInstance();

        foreach (['OnAfterIBlockElementAdd', 'OnAfterIBlockElementUpdate', 'OnAfterIBlockElementDelete'] as $event) {
            $events->addEventHandlerCompatible(
                fromModuleId: 'iblock',
                eventType: $event,
                callback: $this->onElementChange(...),
            );
        }

        foreach (['OnAfterIBlockElementSetPropertyValues', 'OnAfterIBlockElementSetPropertyValuesEx'] as $event) {
            $events->addEventHandlerCompatible(
                fromModuleId: 'iblock',
                eventType: $event,
                callback: $this->onPropertyChange(...),
            );
        }
    }

    /** @param array<string, mixed> $fields */
    private function onElementChange(array $fields): void
    {
        if (($fields['RESULT'] ?? true) !== false && CIBlock::isEnabledClearTagCache()) {
            $this->invalidate((int) ($fields['IBLOCK_ID'] ?? 0));
        }
    }

    private function onPropertyChange(int $elementId, int $iblockId): void
    {
        if (!CIBlock::isEnabledClearTagCache() || $iblockId < 1) {
            return;
        }

        CIBlock::clearIblockTagCache($iblockId);
        $this->invalidate($iblockId);
    }

    private function invalidate(int $iblockId): void
    {
        if ($iblockId > 0) {
            foreach ($this->caches as $cache) {
                $cache->invalidate($iblockId);
            }
        }
    }
}
