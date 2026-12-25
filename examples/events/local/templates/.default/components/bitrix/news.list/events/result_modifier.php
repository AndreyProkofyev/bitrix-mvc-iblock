<?php

declare(strict_types=1);

use App\Content;
use App\Entity\Author;
use App\Query\EventCards;
use App\View\EventView;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

/** @var array{ITEMS: array<array-key, array<string, mixed>>} $arResult */

// HTML списка зависит и от авторов, поэтому кеш компонента получает тег их инфоблока.
CIBlock::registerWithTagCache(Content::iblockId(Author::IBLOCK_CODE, Author::IBLOCK_TYPE));

$events = array_map(EventView::fromComponent(...), array_values($arResult['ITEMS']));
$arResult['CARDS'] = (new EventCards(Content::authors()))->build($events);
