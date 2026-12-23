<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Dto;

use Proand\Bitrix\Iblock\Contract\IblockEntityViewInterface;
use Proand\Bitrix\Iblock\Support\ResultModifier;

final class ArrayToViewFactory
{
    /**
     * @param class-string<IblockEntityViewInterface> $view
     * @param array<string, mixed> $row
     */
    public static function create(string $view, array $row): IblockEntityViewInterface
    {
        return $view::fromArray(ResultModifier::normalize($row));
    }
}
