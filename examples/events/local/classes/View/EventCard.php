<?php

declare(strict_types=1);

namespace App\View;

/** Событие вместе с загруженными связями. */
final class EventCard
{
    /** @param list<AuthorView> $authors */
    public function __construct(
        public readonly EventView $event,
        public readonly array $authors,
    ) {
    }

    public function authorNamesHtml(): string
    {
        return htmlspecialchars(implode(', ', array_map(static fn (AuthorView $author): string => $author->name, $this->authors)));
    }
}
