<?php

declare(strict_types=1);

use App\View\EventView;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

/** @var array<string, mixed> $arResult */

$arResult['EVENT'] = EventView::fromComponent($arResult);
