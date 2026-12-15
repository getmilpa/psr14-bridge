---
name: milpa-psr14-bridge
description: Use milpa/psr14-bridge to interoperate with PSR-14 EventDispatcherInterface and ListenerProviderInterface alongside MilpaEventDispatcherInterface without double-dispatch.
---

# Using `milpa/psr14-bridge`

Integrate third-party PSR-14 libraries or typed domain events explicitly alongside `MilpaEventDispatcherInterface` without renaming or replacing Milpa's native dispatcher.

## 1. Register typed PSR-14 listeners and dispatch

```php
use Milpa\Psr14Bridge\ListenerProvider;
use Milpa\Psr14Bridge\Psr14EventDispatcher;

$provider = (new ListenerProvider())
    ->listen(MyEvent::class, $handler, priority: 10);

$dispatcher = new Psr14EventDispatcher($provider, $milpaDispatcher);
$dispatcher->dispatch(new MyEvent());
```

## 2. Bridge selected Milpa string events into PSR-14

```php
use Milpa\Psr14Bridge\MilpaToPsr14Bridge;

(new MilpaToPsr14Bridge($milpaDispatcher, $dispatcher))
    ->bridge('<domain>.*');
```
