<?php

declare(strict_types=1);

namespace App\Entity;

use Proand\Bitrix\Iblock\Entity\AbstractIblockEntity;

final class Author extends AbstractIblockEntity
{
    public const IBLOCK_CODE = 'authors';

    public const IBLOCK_TYPE = 'content';
}
