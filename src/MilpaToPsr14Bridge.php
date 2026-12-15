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

use Milpa\Interfaces\Event\MilpaEventDispatcherInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Explicit opt-in bridge that subscribes chosen string event patterns on
 * {@see MilpaEventDispatcherInterface} and forwards them into a PSR-14
 * {@see EventDispatcherInterface} with loop prevention guaranteeing zero double-dispatch.
 */
final readonly class MilpaToPsr14Bridge
{
    public function __construct(
        private MilpaEventDispatcherInterface $milpaDispatcher,
        private EventDispatcherInterface $psr14Dispatcher,
    ) {
    }

    /**
     * Subscribes `$pattern` (exact name or Milpa dot-segment wildcard) on Milpa and forwards matching
     * dispatches into PSR-14, skipping any dispatch that already originated from {@see Psr14EventDispatcher}.
     *
     * @param (callable(string, array<string, mixed>): object)|null $factory custom typed event builder
     */
    public function bridge(string $pattern, ?callable $factory = null, int $priority = 0): self
    {
        $this->milpaDispatcher->subscribe(
            $pattern,
            function (string $eventName, array $payload) use ($factory): void {
                if (($payload[Psr14EventDispatcher::ORIGIN_KEY] ?? false) === true) {
                    return;
                }

                $event = $factory !== null
                    ? $factory($eventName, $payload)
                    : new MilpaBridgedEvent($eventName, $payload);

                if ($this->psr14Dispatcher instanceof Psr14EventDispatcher) {
                    $this->psr14Dispatcher->dispatchFromMilpa($event);

                    return;
                }

                $this->psr14Dispatcher->dispatch($event);
            },
            $priority,
        );

        return $this;
    }
}
