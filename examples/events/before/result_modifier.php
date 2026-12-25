<?php

// Исходный шаблон вымышленного раздела игры.

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

foreach ($arResult['ITEMS'] as $key => $arItem) {
    // Правило отображения типа живёт здесь и ещё раз в карточке и на главной.
    $arResult['ITEMS'][$key]['TYPE_CLASS'] = 'other';
    if (!empty($arItem['PROPERTIES']['EVENT_TYPE']['VALUE'])) {
        if ($arItem['PROPERTIES']['EVENT_TYPE']['VALUE'] == 'Лабиринт') {
            $arResult['ITEMS'][$key]['TYPE_CLASS'] = 'maze';
        } elseif ($arItem['PROPERTIES']['EVENT_TYPE']['VALUE'] == 'Мозаика') {
            $arResult['ITEMS'][$key]['TYPE_CLASS'] = 'mosaic';
        }
    }

    // Бизнес-правило дописывает текст прямо в название.
    $arResult['ITEMS'][$key]['CLOSED'] = 'N';
    if (!empty($arItem['PROPERTIES']['REGISTER_UNTIL']['VALUE'])) {
        if (strtotime($arItem['PROPERTIES']['REGISTER_UNTIL']['VALUE'] . ' 23:59:59') < time()) {
            $arResult['ITEMS'][$key]['CLOSED'] = 'Y';
            $arResult['ITEMS'][$key]['NAME'] = '[Регистрация завершена] ' . $arItem['NAME'];
        }
    }

    // Запрос внутри двух циклов. Одного автора читаем столько раз, сколько он встретился.
    $arResult['ITEMS'][$key]['AUTHORS'] = [];
    if (!empty($arItem['PROPERTIES']['AUTHORS']['VALUE'])) {
        foreach ($arItem['PROPERTIES']['AUTHORS']['VALUE'] as $authorId) {
            $rsAuthor = CIBlockElement::GetByID($authorId);
            if ($arAuthor = $rsAuthor->GetNext()) {
                $arResult['ITEMS'][$key]['AUTHORS'][] = $arAuthor['NAME'];
            }
        }
    }
}
