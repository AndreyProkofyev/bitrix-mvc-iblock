<?php

declare(strict_types=1);

namespace App\Query;

use App\Entity\Author;
use App\View\EventCard;
use App\View\EventView;
use App\View\AuthorView;

/** Загружает авторов для всех событий одной выборкой и собирает карточки через карту по ID. */
final class EventCards
{
    public function __construct(private readonly Author $authors)
    {
    }

    /**
     * @param list<EventView> $events
     * @return list<EventCard>
     */
    public function build(array $events): array
    {
        $ids = array_values(array_unique(array_merge(
            ...array_map(static fn (EventView $event): array => $event->propertyAuthors, $events),
        )));

        $authorsById = [];
        if ($ids !== []) {
            /** @var list<AuthorView> $rows */
            $rows = $this->authors->list(filter: ['ID' => $ids], select: ['ID', 'NAME'], dto: AuthorView::class);
            foreach ($rows as $author) {
                $authorsById[$author->id] = $author;
            }
        }

        $cards = [];
        foreach ($events as $event) {
            $authors = [];
            foreach ($event->propertyAuthors as $id) {
                if (isset($authorsById[$id])) {
                    $authors[] = $authorsById[$id];
                }
            }
            $cards[] = new EventCard($event, $authors);
        }

        return $cards;
    }
}
