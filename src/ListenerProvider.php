<?php

/**
 * This file is part of milpa/psr14-bridge — explicit PSR-14 event bridge for Milpa apps.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/psr14-bridge
 */

declare(strict_types=1);

namespace Milpa\Psr14Bridge;

use Psr\EventDispatcher\ListenerProviderInterface;

/**
 * Priority-ordered PSR-14 {@see ListenerProviderInterface} matching concrete event classes,
 * parent classes, and implemented interfaces while preserving exact registration order within
 * identical priorities.
 */
final class ListenerProvider implements ListenerProviderInterface
{
    /**
     * @var array<string, list<array{priority: int, sequence: int, listener: callable(object): void}>>
     */
    private array $listeners = [];

    private int $sequence = 0;

    /**
     * Registers `$listener` for `$eventType` (class or interface) with optional `$priority` (higher runs first).
     *
     * @param class-string|string    $eventType
     * @param callable(object): void $listener
     */
    public function listen(string $eventType, callable $listener, int $priority = 0): self
    {
        $this->listeners[$eventType][] = [
            'priority' => $priority,
            'sequence' => $this->sequence++,
            'listener' => $listener,
        ];

        return $this;
    }

    /**
     * Returns all listeners applicable to `$event` sorted by descending priority, then FIFO registration order.
     *
     * @return iterable<callable(object): void>
     */
    public function getListenersForEvent(object $event): iterable
    {
        $types = array_values(array_unique(array_merge(
            [$event::class],
            array_values(class_parents($event) ?: []),
            array_values(class_implements($event) ?: []),
        )));

        $matched = [];
        foreach ($types as $type) {
            foreach ($this->listeners[$type] ?? [] as $entry) {
                $matched[] = $entry;
            }
        }

        usort(
            $matched,
            static fn (array $a, array $b): int => ($b['priority'] <=> $a['priority'])
                ?: ($a['sequence'] <=> $b['sequence']),
        );

        foreach ($matched as $entry) {
            yield $entry['listener'];
        }
    }
}
