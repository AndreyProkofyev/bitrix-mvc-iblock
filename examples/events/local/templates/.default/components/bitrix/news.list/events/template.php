<?php

declare(strict_types=1);

use App\View\EventCard;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

/** @var array{CARDS: list<EventCard>} $arResult */
?>
<div class="events">
    <?php foreach ($arResult['CARDS'] as $card): ?>
        <?php $event = $card->event; ?>
        <article class="event event--<?= $event->cssClass() ?>">
            <h2><a href="<?= $event->url() ?>"><?= $event->titleHtml() ?></a></h2>
            <?php if ((string) $event->propertyCity !== ''): ?>
                <p class="event__city"><?= $event->cityHtml() ?></p>
            <?php endif; ?>
            <?php if ($event->preview !== ''): ?>
                <p><?= $event->previewHtml() ?></p>
            <?php endif; ?>
            <?php if ($event->propertyTags !== []): ?>
                <ul class="event__tags">
                    <?php foreach ($event->tagsHtml() as $tagHtml): ?>
                        <li><?= $tagHtml ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($card->authors !== []): ?>
                <p class="event__authors"><?= $card->authorNamesHtml() ?></p>
            <?php endif; ?>
            <?php if ($event->isRegistrationOpen()): ?>
                <a class="event__register" href="<?= $event->url() ?>#register">Зарегистрироваться</a>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
