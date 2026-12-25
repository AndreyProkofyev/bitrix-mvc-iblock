<?php

declare(strict_types=1);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

/** @var CMain $APPLICATION */
$APPLICATION->IncludeComponent('bitrix:search.page', 'site', [
    'PAGE_RESULT_COUNT' => 10,
    'DEFAULT_SORT' => 'rank',
    'CHECK_DATES' => 'Y',
]);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
