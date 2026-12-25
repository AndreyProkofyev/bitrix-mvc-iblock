<?php

// Исходный шаблон вымышленного раздела игры.

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<article class="event-page event--<?= $arResult['TYPE_CLASS'] ?>">
    <h1><?= $arResult['NAME'] ?></h1>
    <p><?= $arResult['PREVIEW_TEXT'] ?></p>
    <?php if ($arResult['CLOSED'] != 'Y'): ?>
        <form id="register" method="post"><button>Зарегистрироваться</button></form>
    <?php endif; ?>
</article>
