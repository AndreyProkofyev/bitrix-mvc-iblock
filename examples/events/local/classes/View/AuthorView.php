<?php

declare(strict_types=1);

namespace App\View;

use Proand\Bitrix\Iblock\Dto\AbstractIblockEntityView;

final class AuthorView extends AbstractIblockEntityView
{
    protected const FIELD_NAMES = ['ID', 'NAME'];

    public readonly int $id;

    public readonly string $name;

    protected function __construct(array $fields)
    {
        $this->id = (int) $fields['ID'];
        $this->name = (string) $fields['NAME'];
    }
}
