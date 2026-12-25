<?php

// Третья копия тех же правил, уже с другими ключами массива.

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$rsEvent = CIBlockElement::GetList(
    [],
    ['IBLOCK_CODE' => 'events', '=CODE' => 'tiles', 'ACTIVE' => 'Y'],
    false,
    ['nTopCount' => 1],
    ['ID', 'NAME', 'CODE', 'PROPERTY_EVENT_TYPE', 'PROPERTY_REGISTER_UNTIL']
);
if ($arEvent = $rsEvent->GetNext()) {
    $typeClass = 'other';
    if ($arEvent['PROPERTY_EVENT_TYPE_VALUE'] == 'Лабиринт') {
        $typeClass = 'maze';
    } elseif ($arEvent['PROPERTY_EVENT_TYPE_VALUE'] == 'Мозаика') {
        $typeClass = 'mosaic';
    }

    if (!empty($arEvent['PROPERTY_REGISTER_UNTIL_VALUE'])) {
        if (strtotime($arEvent['PROPERTY_REGISTER_UNTIL_VALUE'] . ' 23:59:59') < time()) {
            $arEvent['NAME'] = '[Регистрация завершена] ' . $arEvent['NAME'];
        }
    }
    ?>
    <aside class="main-event event--<?= $typeClass ?>">
        <a href="/events/detail.php?code=<?= rawurlencode($arEvent['~CODE']) ?>"><?= $arEvent['NAME'] ?></a>
    </aside>
    <?php
}
