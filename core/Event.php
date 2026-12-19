<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Event Bus & Async Listeners
 */
class Event
{
    /** @var array<string, array<int, callable|string>> */
    private static array $listeners = [];

    public static function listen(string $event, callable|string $listener): void
    {
        self::$listeners[$event][] = $listener;
    }

    /**
     * Dispatch an event to all registered listeners.
     * Class-string listeners implementing static $shouldQueue = true are pushed to Queue.
     */
    public static function dispatch(string $event, array $payload = []): int
    {
        $count = 0;
        foreach (self::$listeners[$event] ?? [] as $listener) {
            if (is_string($listener) && class_exists($listener)) {
                if (property_exists($listener, 'shouldQueue') && $listener::$shouldQueue === true) {
                    Queue::push($listener, $payload);
                    $count++;
                    continue;
                }
                $instance = Application::$app->make($listener) ?? new $listener();
                if (method_exists($instance, 'handle')) {
                    $instance->handle($payload);
                    $count++;
                }
            } elseif (is_callable($listener)) {
                $listener($payload);
                $count++;
            }
        }
        return $count;
    }

    public static function listeners(string $event): array
    {
        return self::$listeners[$event] ?? [];
    }

    public static function clear(?string $event = null): void
    {
        if ($event === null) {
            self::$listeners = [];
        } else {
            unset(self::$listeners[$event]);
        }
    }
}
