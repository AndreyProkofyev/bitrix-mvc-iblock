<?php

// Исходный шаблон вымышленного раздела игры.

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="events">
    <?php foreach ($arResult['ITEMS'] as $arItem): ?>
        <article class="event event--<?= $arItem['TYPE_CLASS'] ?>">
            <h2><a href="/events/detail.php?code=<?= rawurlencode($arItem['~CODE']) ?>"><?= $arItem['NAME'] ?></a></h2>
            <?php if (!empty($arItem['PROPERTIES']['CITY']['VALUE'])): ?>
                <p class="event__city"><?= $arItem['PROPERTIES']['CITY']['VALUE'] ?></p>
            <?php endif; ?>
            <?php if (strlen($arItem['PREVIEW_TEXT']) > 0): ?>
                <p><?= $arItem['PREVIEW_TEXT'] ?></p>
            <?php endif; ?>
            <?php if (is_array($arItem['PROPERTIES']['TAGS']['VALUE']) && count($arItem['PROPERTIES']['TAGS']['VALUE']) > 0): ?>
                <ul class="event__tags">
                    <?php foreach ($arItem['PROPERTIES']['TAGS']['VALUE'] as $tag): ?>
                        <li><?= $tag ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if (count($arItem['AUTHORS']) > 0): ?>
                <p class="event__authors"><?= implode(', ', $arItem['AUTHORS']) ?></p>
            <?php endif; ?>
            <?php if ($arItem['CLOSED'] != 'Y'): ?>
                <a class="event__register" href="/events/detail.php?code=<?= rawurlencode($arItem['~CODE']) ?>#register">Зарегистрироваться</a>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
