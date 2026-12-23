<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Contract;

interface IblockEntityViewInterface
{
    /** @param array<string, mixed> $fields */
    public static function fromArray(array $fields): static;
}
