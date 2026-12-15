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

use Psr\EventDispatcher\StoppableEventInterface;

/**
 * Optional convenience base class implementing PSR-14 {@see StoppableEventInterface}.
 */
abstract class StoppableEvent implements StoppableEventInterface
{
    private bool $propagationStopped = false;

    /**
     * Marks propagation as stopped so no subsequent PSR-14 listeners or bridged handlers run.
     */
    public function stopPropagation(): void
    {
        $this->propagationStopped = true;
    }

    /**
     * Whether a listener has stopped further propagation of this event.
     */
    public function isPropagationStopped(): bool
    {
        return $this->propagationStopped;
    }
}
