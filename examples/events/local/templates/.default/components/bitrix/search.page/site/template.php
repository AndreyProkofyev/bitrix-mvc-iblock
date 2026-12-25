<?php

declare(strict_types=1);

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}
?>
<form method="get">
    <label>Поиск по сайту <input name="q" value="<?= $arResult['REQUEST']['QUERY'] ?? '' ?>"></label>
    <button>Найти</button>
</form>
<?php if (!empty($arResult['ERROR_CODE'])): ?>
    <p>Проверьте поисковый запрос.</p>
<?php elseif (!empty($arResult['REQUEST']['QUERY']) && empty($arResult['SEARCH'])): ?>
    <p>Ничего не найдено.</p>
<?php endif; ?>
<?php foreach ($arResult['SEARCH'] ?? [] as $hit): ?>
    <?php require __DIR__ . '/hit.php'; ?>
<?php endforeach; ?>
<?= $arResult['NAV_STRING'] ?? '' ?>
