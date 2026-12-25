<?php

declare(strict_types=1);

namespace App\View;

/** Значения списочного свойства EVENT_TYPE и их отображение. */
enum EventType: string
{
    case Maze = 'Лабиринт';
    case Mosaic = 'Мозаика';

    public function cssClass(): string
    {
        return match ($this) {
            self::Maze => 'maze',
            self::Mosaic => 'mosaic',
        };
    }
}
