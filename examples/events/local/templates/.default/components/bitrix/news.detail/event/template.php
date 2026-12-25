<?php

declare(strict_types=1);

use App\View\EventView;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

/** @var array{EVENT: EventView} $arResult */
$event = $arResult['EVENT'];
?>
<article class="event-page event--<?= $event->cssClass() ?>">
    <h1><?= $event->titleHtml() ?></h1>
    <p><?= $event->previewHtml() ?></p>
    <?php if ($event->isRegistrationOpen()): ?>
        <form id="register" method="post"><button>Зарегистрироваться</button></form>
    <?php endif; ?>
</article>
