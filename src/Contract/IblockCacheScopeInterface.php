<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Contract;

/** Gateways whose cache eligibility depends on the resolved iblock. */
interface IblockCacheScopeInterface extends IblockGatewayInterface
{
    public function cacheScopeForIblock(int $iblockId): ?string;
}
