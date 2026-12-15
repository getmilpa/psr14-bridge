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
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * Standards-compliant PSR-14 {@see EventDispatcherInterface} with optional, loop-safe forwarding
 * into {@see MilpaEventDispatcherInterface}.
 *
 * Strictly honors {@see StoppableEventInterface}, listener order from {@see ListenerProviderInterface},
 * and PSR-14 exception propagation (never swallowing listener exceptions), while guaranteeing zero
 * double-dispatch when paired with {@see MilpaToPsr14Bridge}.
 */
final class Psr14EventDispatcher implements EventDispatcherInterface
{
    public const string ORIGIN_KEY = '__milpa_psr14_origin';

    /** @var array<int, true> active bridged object IDs guarded against double-dispatch */
    private array $activeMilpaOrigin = [];

    /** @var (\Closure(object): string)|null */
    private readonly ?\Closure $nameResolver;

    /**
     * @param (callable(object): string)|null $nameResolver maps a PSR-14 event object to a Milpa string event name
     */
    public function __construct(
        private readonly ListenerProviderInterface $provider,
        private readonly ?MilpaEventDispatcherInterface $milpaDispatcher = null,
        ?callable $nameResolver = null,
    ) {
        $this->nameResolver = $nameResolver !== null ? $nameResolver(...) : null;
    }

    /**
     * Dispatches `$event` to all PSR-14 listeners in provider order, then optionally forwards to Milpa.
     */
    public function dispatch(object $event): object
    {
        if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
            return $event;
        }

        foreach ($this->provider->getListenersForEvent($event) as $listener) {
            if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
                return $event;
            }
            $listener($event);
        }

        if ($this->milpaDispatcher === null) {
            return $event;
        }

        if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
            return $event;
        }

        $objectId = spl_object_id($event);
        if (isset($this->activeMilpaOrigin[$objectId])) {
            return $event;
        }

        $milpaName = $this->resolveEventName($event);
        $this->milpaDispatcher->dispatch($milpaName, [
            'event' => $event,
            self::ORIGIN_KEY => true,
        ]);

        return $event;
    }

    /**
     * Dispatches an event that originated from {@see MilpaToPsr14Bridge}, suppressing reverse forwarding
     * back to {@see MilpaEventDispatcherInterface} so bidirectional bridging produces zero double-dispatch.
     */
    public function dispatchFromMilpa(object $event): object
    {
        $objectId = spl_object_id($event);
        $this->activeMilpaOrigin[$objectId] = true;

        try {
            return $this->dispatch($event);
        } finally {
            unset($this->activeMilpaOrigin[$objectId]);
        }
    }

    private function resolveEventName(object $event): string
    {
        if ($this->nameResolver !== null) {
            return ($this->nameResolver)($event);
        }

        if ($event instanceof MilpaBridgedEvent) {
            return $event->name;
        }

        $normalized = strtolower(str_replace('\\', '.', ltrim($event::class, '\\')));

        return 'psr14.' . $normalized;
    }
}
