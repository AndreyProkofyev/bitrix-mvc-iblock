<?php

declare(strict_types=1);

use App\Content;
use App\Entity\Event;
use App\View\EventView;

// Компонент здесь не нужен. Та же модель приходит через Entity.
/** @var list<EventView> $events */
$events = Content::events()->list(
    filter: ['=CODE' => 'tiles'],
    select: Event::SELECT,
    limit: 1,
    cache: 3600,
    dto: EventView::class,
);
$event = $events[0] ?? null;
?>
<?php if ($event !== null): ?>
    <aside class="main-event event--<?= $event->cssClass() ?>">
        <a href="<?= $event->url() ?>"><?= $event->titleHtml() ?></a>
    </aside>
<?php endif; ?>
