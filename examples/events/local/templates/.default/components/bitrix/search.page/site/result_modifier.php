<?php

declare(strict_types=1);

use App\Content;
use App\Entity\Event;
use App\View\EventView;
use Proand\Bitrix\Iblock\Codegen\PropertyValue;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true || empty($arResult['SEARCH'])) {
    return;
}

// ID в строке поиска относится к индексу. ITEM_ID относится к объекту модуля.
$eventsId = Content::iblockId(Event::IBLOCK_CODE, Event::IBLOCK_TYPE);
$eventIds = [];
foreach ($arResult['SEARCH'] as $key => $hit) {
    if ($hit['MODULE_ID'] === 'iblock' && (int) $hit['PARAM2'] === $eventsId) {
        $id = PropertyValue::id($hit['ITEM_ID']);
        if ($id !== null) {
            $eventIds[$key] = $id;
        }
    }
}

if ($eventIds !== []) {
    /** @var list<EventView> $events */
    $events = Content::events()->list(
        filter: ['ID' => array_values(array_unique($eventIds))],
        select: Event::SELECT,
        dto: EventView::class,
    );
    $byId = array_column($events, null, 'id');
    foreach ($eventIds as $key => $id) {
        if (isset($byId[$id])) {
            $arResult['SEARCH'][$key]['EVENT'] = $byId[$id];
        } else {
            // Элемент больше не доступен через Gateway, хотя индекс ещё содержит строку.
            unset($arResult['SEARCH'][$key]);
        }
    }
}
