<?php

declare(strict_types=1);

namespace App\View;

use App\Generated\EventViewBase;
use DateTimeImmutable;

/** Каноническая модель события. Поля приходят из генератора, правила проекта описаны здесь. */
final class EventView extends EventViewBase
{
    public const REQUIRE_LOADED_FIELDS = true;

    /** Публичная константа нужна контроллеру для параметра FIELD_CODE. */
    public const FIELD_NAMES = [...parent::FIELD_NAMES, 'PREVIEW_TEXT'];

    public readonly string $preview;

    protected function __construct(array $fields)
    {
        parent::__construct($fields);
        if ($this->id < 1 || trim($this->code) === '') {
            throw new \UnexpectedValueException('EventView requires a positive ID and a non-empty CODE.');
        }
        $this->preview = (string) ($fields['PREVIEW_TEXT'] ?? '');
    }

    public function url(): string
    {
        return '/events/detail.php?code=' . rawurlencode($this->code);
    }

    public function cssClass(): string
    {
        return EventType::tryFrom((string) $this->propertyEventType)?->cssClass() ?? 'other';
    }

    public function isRegistrationOpen(DateTimeImmutable $now = new DateTimeImmutable()): bool
    {
        if ($this->propertyRegisterUntil === null || $this->propertyRegisterUntil === '') {
            return true;
        }

        if (str_contains($this->propertyRegisterUntil, "\0")) {
            return false;
        }
        $day = DateTimeImmutable::createFromFormat('!d.m.Y', $this->propertyRegisterUntil, $now->getTimezone());

        return $day !== false && $day->format('d.m.Y') === $this->propertyRegisterUntil && $now < $day->modify('+1 day');
    }

    public function titleHtml(): string
    {
        return htmlspecialchars($this->title());
    }

    public function previewHtml(): string
    {
        return htmlspecialchars($this->preview);
    }

    public function cityHtml(): string
    {
        return htmlspecialchars((string) $this->propertyCity);
    }

    /** @return list<string> */
    public function tagsHtml(): array
    {
        return array_map(htmlspecialchars(...), $this->propertyTags);
    }

    public function title(): string
    {
        return ($this->isRegistrationOpen() ? '' : '[Регистрация завершена] ') . $this->name;
    }
}
