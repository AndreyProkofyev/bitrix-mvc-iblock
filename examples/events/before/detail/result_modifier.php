<?php

// Те же правила, что в списке, скопированы для карточки.

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arResult['TYPE_CLASS'] = 'other';
if (!empty($arResult['PROPERTIES']['EVENT_TYPE']['VALUE'])) {
    if ($arResult['PROPERTIES']['EVENT_TYPE']['VALUE'] == 'Лабиринт') {
        $arResult['TYPE_CLASS'] = 'maze';
    } elseif ($arResult['PROPERTIES']['EVENT_TYPE']['VALUE'] == 'Мозаика') {
        $arResult['TYPE_CLASS'] = 'mosaic';
    }
}

$arResult['CLOSED'] = 'N';
if (!empty($arResult['PROPERTIES']['REGISTER_UNTIL']['VALUE'])) {
    if (strtotime($arResult['PROPERTIES']['REGISTER_UNTIL']['VALUE'] . ' 23:59:59') < time()) {
        $arResult['CLOSED'] = 'Y';
        $arResult['NAME'] = '[Регистрация завершена] ' . $arResult['NAME'];
    }
}
