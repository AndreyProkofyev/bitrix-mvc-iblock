<?php

declare(strict_types=1);

// Runtime stand-ins for the Bitrix event manager and CIBlock used by the invalidator tests.

namespace Bitrix\Main {
    if (!class_exists(EventManager::class)) {
        final class EventManager
        {
            private static ?self $instance = null;

            /** @var list<array{module: string, event: string, callback: callable}> */
            public array $handlers = [];

            public static function getInstance(): self
            {
                return self::$instance ??= new self();
            }

            public static function reset(): void
            {
                self::$instance = new self();
            }

            public function addEventHandlerCompatible(string $fromModuleId, string $eventType, callable $callback): int
            {
                $this->handlers[] = ['module' => $fromModuleId, 'event' => $eventType, 'callback' => $callback];

                return count($this->handlers);
            }

            /**
             * Calls handlers of one event in registration order, as the core does after a successful write.
             */
            /** @param list<mixed> $arguments */
            public function dispatch(string $eventType, array $arguments): void
            {
                foreach ($this->handlers as $handler) {
                    if ($handler['module'] === 'iblock' && $handler['event'] === $eventType) {
                        ($handler['callback'])(...array_values($arguments));
                    }
                }
            }

            public function countHandlers(string $eventType): int
            {
                return count(array_filter($this->handlers, static fn (array $handler): bool => $handler['event'] === $eventType));
            }
        }
    }
}

namespace {
    if (!class_exists(CIBlock::class)) {
        final class CIBlock
        {
            public static bool $enabled = true;

            public static bool $failClear = false;

            /** @var list<int> */
            public static array $cleared = [];

            public static function isEnabledClearTagCache(): bool
            {
                return self::$enabled;
            }

            public static function clearIblockTagCache(int $iblock_id): void
            {
                if (self::$failClear) {
                    throw new RuntimeException('Native tag cache is not writable.');
                }

                self::$cleared[] = $iblock_id;
            }
        }
    }
}
