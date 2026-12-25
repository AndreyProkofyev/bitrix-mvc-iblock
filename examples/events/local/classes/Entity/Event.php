<?php

declare(strict_types=1);

namespace App\Entity;

use App\Generated\EventBase;

final class Event extends EventBase
{
    /** Набор полей, при котором EventView заполнен полностью. */
    public const SELECT = [...parent::SELECT, 'PREVIEW_TEXT'];
}
