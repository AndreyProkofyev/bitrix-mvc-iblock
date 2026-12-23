<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Dto;

use Attribute;
use InvalidArgumentException;

#[Attribute(Attribute::TARGET_PROPERTY)]
final class IblockProperty
{
    public function __construct(public readonly string $code)
    {
        if (preg_match('/^[A-Za-z0-9_]+$/D', $code) !== 1) {
            throw new InvalidArgumentException("Invalid iblock property code '{$code}'.");
        }
    }
}
