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

namespace Milpa\Psr14Bridge\Tests;

use Milpa\Eventing\EventDispatcher;
use Milpa\Psr14Bridge\ListenerProvider;
use Milpa\Psr14Bridge\MilpaBridgedEvent;
use Milpa\Psr14Bridge\MilpaToPsr14Bridge;
use Milpa\Psr14Bridge\Psr14EventDispatcher;
use Milpa\Psr14Bridge\StoppableEvent;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\NullLogger;

interface SampleEventMarker
{
}

class SampleParentEvent extends StoppableEvent implements SampleEventMarker
{
    public function __construct(public readonly string $id)
    {
    }
}

final class SampleChildEvent extends SampleParentEvent
{
}

/**
 * F4.3 falsifier for milpa/psr14-bridge:
 * 1. Listener priority, FIFO order, parent-class/interface matching.
 * 2. StoppableEventInterface halts subsequent PSR-14 listeners AND prevents forwarding.
 * 3. Listener exceptions propagate per PSR-14 without corrupting loop guards.
 * 4. Bidirectional bridging produces ZERO double-dispatch in either direction.
 */
final class Psr14BridgeFalsifierTest extends TestCase
{
    public function testPriorityFifoOrderHierarchyAndStoppableEventRespected(): void
    {
        $log = [];
        $provider = (new ListenerProvider())
            ->listen(SampleEventMarker::class, static function (object $e) use (&$log): void {
                $log[] = 'iface-low';
            }, priority: -5)
            ->listen(SampleChildEvent::class, static function (object $e) use (&$log): void {
                $log[] = 'child-fifo-1';
            }, priority: 10)
            ->listen(SampleParentEvent::class, static function (object $e) use (&$log): void {
                $log[] = 'parent-fifo-2';
            }, priority: 10)
            ->listen(SampleChildEvent::class, static function (object $e) use (&$log): void {
                $log[] = 'child-highest';
            }, priority: 50);

        $dispatcher = new Psr14EventDispatcher($provider);
        $event = new SampleChildEvent('ev-1');
        $returned = $dispatcher->dispatch($event);

        self::assertSame($event, $returned);
        self::assertSame(['child-highest', 'child-fifo-1', 'parent-fifo-2', 'iface-low'], $log);

        // Pre-stopped event triggers zero listeners.
        $log = [];
        $stopped = new SampleChildEvent('ev-stopped');
        $stopped->stopPropagation();
        $dispatcher->dispatch($stopped);
        self::assertSame([], $log);

        // Listener stopping propagation mid-chain halts remaining listeners AND Milpa forwarding.
        $milpa = new EventDispatcher(new NullLogger());
        $milpaEvents = new \ArrayObject();
        $milpa->subscribe('custom.event', static function (string $name) use ($milpaEvents): void {
            $milpaEvents->append($name);
        });

        $stopLog = [];
        $stopProvider = (new ListenerProvider())
            ->listen(SampleChildEvent::class, static function (object $e) use (&$stopLog): void {
                $stopLog[] = 'first';
                if ($e instanceof StoppableEvent) {
                    $e->stopPropagation();
                }
            }, priority: 10)
            ->listen(SampleChildEvent::class, static function (object $e) use (&$stopLog): void {
                $stopLog[] = 'never-runs';
            }, priority: 0);

        $bridgedDispatcher = new Psr14EventDispatcher(
            $stopProvider,
            $milpa,
            static fn (object $e): string => 'custom.event',
        );
        $bridgedDispatcher->dispatch(new SampleChildEvent('ev-halt'));

        self::assertSame(['first'], $stopLog);
        self::assertCount(0, $milpaEvents);

        // Last listener stopping propagation also blocks Milpa forwarding.
        $lastStopProvider = (new ListenerProvider())
            ->listen(SampleChildEvent::class, static function (object $e): void {
                if ($e instanceof StoppableEvent) {
                    $e->stopPropagation();
                }
            });
        (new Psr14EventDispatcher($lastStopProvider, $milpa, static fn (): string => 'custom.event'))
            ->dispatch(new SampleChildEvent('ev-last-halt'));
        self::assertCount(0, $milpaEvents);
    }

    public function testListenerExceptionsPropagatePerPsr14WithoutCorruptingGuard(): void
    {
        $provider = (new ListenerProvider())
            ->listen(SampleChildEvent::class, static function (object $e): void {
                throw new \RuntimeException('listener failure');
            });

        $milpa = new EventDispatcher(new NullLogger());
        $dispatcher = new Psr14EventDispatcher($provider, $milpa);
        $event = new SampleChildEvent('ev-err');

        try {
            $dispatcher->dispatchFromMilpa($event);
            self::fail('Expected PSR-14 listener exception to propagate.');
        } catch (\RuntimeException $e) {
            self::assertSame('listener failure', $e->getMessage());
        }

        // Subsequent dispatch on a clean provider still works cleanly (guard cleaned in finally).
        $cleanDispatcher = new Psr14EventDispatcher(new ListenerProvider(), $milpa);
        $seen = 0;
        $milpa->subscribe('sample.ok', static function () use (&$seen): void {
            ++$seen;
        });
        $cleanDispatcher->dispatch(new MilpaBridgedEvent('sample.ok'));
        self::assertSame(1, $seen);
    }

    public function testBidirectionalBridgeHasZeroDoubleDispatchInEitherDirection(): void
    {
        $milpa = new EventDispatcher(new NullLogger());
        $psr14Runs = 0;
        $milpaRuns = 0;

        $provider = (new ListenerProvider())
            ->listen(SampleChildEvent::class, static function (object $e) use (&$psr14Runs): void {
                ++$psr14Runs;
            })
            ->listen(MilpaBridgedEvent::class, static function (object $e) use (&$psr14Runs): void {
                ++$psr14Runs;
            });

        $psr14 = new Psr14EventDispatcher(
            $provider,
            $milpa,
            static fn (object $e): string => $e instanceof MilpaBridgedEvent ? $e->name : 'domain.created',
        );

        // Wire BOTH directions: PSR-14 -> Milpa (via constructor) AND Milpa -> PSR-14 (via bridge).
        (new MilpaToPsr14Bridge($milpa, $psr14))->bridge('domain.*');

        $milpa->subscribe('domain.created', static function (string $name, array $payload) use (&$milpaRuns): void {
            ++$milpaRuns;
        });

        // Direction 1: originate in PSR-14 -> runs PSR-14 once + Milpa once (NEVER loops back to PSR-14!).
        $psr14->dispatch(new SampleChildEvent('from-psr14'));
        self::assertSame(1, $psr14Runs);
        self::assertSame(1, $milpaRuns);

        // Direction 2: originate in Milpa -> runs Milpa once + PSR-14 once (NEVER loops back to Milpa!).
        $milpa->dispatch('domain.created', ['key' => 'val']);
        self::assertSame(2, $psr14Runs);
        self::assertSame(2, $milpaRuns);
    }

    public function testCustomFactoryDefaultNamingAndExternalPsr14DispatcherCompatibility(): void
    {
        $milpa = new EventDispatcher(new NullLogger());
        $forwardedName = null;
        $milpa->subscribe('psr14.*', static function (string $name) use (&$forwardedName): void {
            $forwardedName = $name;
        });

        // Default class-name mapping when no custom resolver is supplied.
        $psr14 = new Psr14EventDispatcher(new ListenerProvider(), $milpa);
        $psr14->dispatch(new \stdClass());
        self::assertSame('psr14.stdclass', $forwardedName);

        // Custom factory + generic EventDispatcherInterface (non-Psr14EventDispatcher) target.
        /** @var list<object> $dispatched */
        $dispatched = [];
        $externalDispatcher = new class ($dispatched) implements EventDispatcherInterface {
            /** @param list<object> $dispatched */
            public function __construct(private array &$dispatched)
            {
            }

            public function dispatch(object $event): object
            {
                $this->dispatched[] = $event;

                return $event;
            }
        };

        (new MilpaToPsr14Bridge($milpa, $externalDispatcher))->bridge(
            'records.saved',
            static fn (string $name, array $payload): object => new SampleChildEvent((string) ($payload['id'] ?? '')),
        );

        $milpa->dispatch('records.saved', ['id' => 'rec-7']);
        self::assertCount(1, $dispatched);
        self::assertInstanceOf(SampleChildEvent::class, $dispatched[0]);
        self::assertSame('rec-7', $dispatched[0]->id);
    }
}
