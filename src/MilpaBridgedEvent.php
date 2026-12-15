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

/**
 * Default PSR-14 event envelope created when {@see MilpaToPsr14Bridge} forwards a string-named
 * Milpa event into a PSR-14 {@see \Psr\EventDispatcher\EventDispatcherInterface}.
 */
final class MilpaBridgedEvent extends StoppableEvent
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $name,
        public readonly array $payload = [],
    ) {
    }
}
