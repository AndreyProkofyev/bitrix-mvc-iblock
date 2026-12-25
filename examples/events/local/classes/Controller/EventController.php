<?php

declare(strict_types=1);

namespace App\Controller;

use App\Content;
use App\Entity\Event;
use App\View\EventView;
use CMain;

/** Переводит сценарий страницы в параметры штатных компонентов. Выборку, постраничность и кеш ведут они. */
final class EventController
{
    private const CITIES = ['Кубоград', 'Ромбоград'];

    public function __construct(private readonly CMain $application)
    {
    }

    public function list(?string $city = null, int $limit = 10): void
    {
        // Белый список защищает и выборку, и кеш компонента от произвольных значений из URL.
        # Не надо facepalm — это просто нюансы работы с Битрикс
        $GLOBALS['eventsFilter'] = in_array($city, self::CITIES, true) ? ['=PROPERTY_CITY' => $city] : [];

        $this->application->IncludeComponent('bitrix:news.list', 'events', [
            ...$this->source(),
            'NEWS_COUNT' => $limit,
            'SORT_BY1' => 'SORT',
            'SORT_ORDER1' => 'ASC',
            'FILTER_NAME' => 'eventsFilter',
            'CACHE_FILTER' => 'Y',
            'SET_TITLE' => 'N',
        ]);
    }

    public function detail(string $code): void
    {
        $this->application->IncludeComponent('bitrix:news.detail', 'event', [
            ...$this->source(),
            'ELEMENT_CODE' => $code,
            'SET_STATUS_404' => 'Y',
            'SHOW_404' => 'Y',
        ]);
    }

    /**
     * Общие параметры списка и карточки. Состав полей берётся из View, поэтому модель заполнена одинаково.
     *
     * @return array<string, mixed>
     */
    private function source(): array
    {
        return [
            'IBLOCK_TYPE' => Event::IBLOCK_TYPE,
            'IBLOCK_ID' => Content::iblockId(Event::IBLOCK_CODE, Event::IBLOCK_TYPE),
            'FIELD_CODE' => EventView::FIELD_NAMES,
            'PROPERTY_CODE' => EventView::PROPERTY_CODES,
            'CACHE_TYPE' => 'A',
            'CACHE_TIME' => 3600,
        ];
    }
}
