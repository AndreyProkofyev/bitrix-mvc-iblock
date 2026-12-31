<?php

declare(strict_types=1);

namespace Proand\Bitrix\Iblock\Cache;

use Bitrix\Main\EventManager;
use CIBlock;
use Closure;
use Psr\Log\LoggerInterface;
use Proand\Bitrix\Iblock\Contract\CachePortInterface;
use Throwable;

/**
 * Subscribes to Bitrix iblock events and invalidates the data cache adapters of the package.
 *
 * A cache failure never escapes an event handler, so the already completed element save continues
 * and the remaining adapters are still invalidated. Every failed step is logged once.
 */
final class IblockCacheInvalidator
{
    /** @var list<CachePortInterface> */
    private readonly array $caches;

    private ?LoggerInterface $logger = null;

    /** @var (Closure(Throwable): void)|null */
    private ?Closure $onError = null;

    private bool $registered = false;

    /**
     * @param CachePortInterface ...$caches Data cache adapters invalidated after iblock events.
     */
    public function __construct(CachePortInterface ...$caches)
    {
        $this->caches = array_values($caches);
    }

    /**
     * Sets the optional PSR-3 logger. Invalidation failures go to the PHP error log when the logger is absent or fails.
     * Event fields are never written to the log.
     */
    public function setLogger(?LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    /**
     * Sets an optional observer of an invalidation failure, called after the failure was logged.
     * An exception of the observer is logged and does not escape the event handler.
     *
     * @param (Closure(Throwable): void)|null $onError
     */
    public function setOnError(?Closure $onError): void
    {
        $this->onError = $onError;
    }

    /**
     * Subscribes the handlers. A repeated call on the same instance does not subscribe them twice.
     */
    public function register(): void
    {
        if ($this->registered) {
            return;
        }

        $events = EventManager::getInstance();

        foreach (['OnAfterIBlockElementAdd', 'OnAfterIBlockElementUpdate', 'OnAfterIBlockElementDelete'] as $event) {
            $events->addEventHandlerCompatible(
                fromModuleId: 'iblock',
                eventType: $event,
                callback: function (array $fields) use ($event): void {
                    $this->guardHandler(event: $event, handler: function () use ($event, $fields): void {
                        $this->onElementChange(event: $event, fields: $fields);
                    });
                },
            );
        }

        foreach (['OnAfterIBlockElementSetPropertyValues', 'OnAfterIBlockElementSetPropertyValuesEx'] as $event) {
            $events->addEventHandlerCompatible(
                fromModuleId: 'iblock',
                eventType: $event,
                callback: function (int $elementId, int $iblockId) use ($event): void {
                    $this->guardHandler(
                        event: $event,
                        handler: function () use ($event, $iblockId): void {
                            $this->onPropertyChange(event: $event, iblockId: $iblockId);
                        },
                    );
                },
            );
        }

        $this->registered = true;
    }

    /**
     * Runs an event handler and keeps any failure inside the invalidator.
     *
     * @param Closure(): void $handler
     */
    private function guardHandler(string $event, Closure $handler): void
    {
        try {
            $handler();
        } catch (Throwable $throwable) {
            $this->report(event: $event, iblockId: null, step: 'handler', error: $throwable);
        }
    }

    /** @param array<string, mixed> $fields */
    private function onElementChange(string $event, array $fields): void
    {
        if (($fields['RESULT'] ?? true) !== false && CIBlock::isEnabledClearTagCache()) {
            $this->invalidate(iblockId: (int) ($fields['IBLOCK_ID'] ?? 0), event: $event);
        }
    }

    private function onPropertyChange(string $event, int $iblockId): void
    {
        if (!CIBlock::isEnabledClearTagCache() || $iblockId < 1) {
            return;
        }

        try {
            CIBlock::clearIblockTagCache($iblockId);
        } catch (Throwable $throwable) {
            $this->report(event: $event, iblockId: $iblockId, step: 'native', error: $throwable);
        }

        $this->invalidate(iblockId: $iblockId, event: $event);
    }

    /**
     * Invalidates every adapter independently: a failing adapter does not stop the next ones.
     */
    private function invalidate(int $iblockId, string $event): void
    {
        if ($iblockId < 1) {
            return;
        }

        foreach ($this->caches as $cache) {
            try {
                $cache->invalidate($iblockId);
            } catch (Throwable $throwable) {
                $this->report(event: $event, iblockId: $iblockId, step: $cache::class, error: $throwable);
            }
        }
    }

    private function report(string $event, ?int $iblockId, string $step, Throwable $error): void
    {
        $context = [
            'event' => $event,
            'iblock_id' => $iblockId,
            'step' => $step,
            'exception_class' => $error::class,
        ];
        $this->failure(message: 'Iblock cache invalidation failed', context: $context);

        if (!$this->onError instanceof Closure) {
            return;
        }

        try {
            ($this->onError)($error);
        } catch (Throwable $throwable) {
            $this->failure(message: 'Iblock cache invalidation error observer failed', context: [
                ...$context,
                'exception_class' => $throwable::class,
            ]);
        }
    }

    /**
     * @param array<string, scalar|null> $context
     */
    private function failure(string $message, array $context): void
    {
        if ($this->logger instanceof LoggerInterface) {
            try {
                $this->logger->error(message: $message, context: $context);

                return;
            } catch (Throwable) {
                # Fall through to the PHP error log.
            }
        }

        try {
            error_log('proand/bitrix-mvc-iblock: ' . $message . ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        } catch (Throwable) {
            # The last resort failed as well; the save still continues.
        }
    }
}
