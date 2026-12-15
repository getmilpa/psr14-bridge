<p align="center">
  <a href="https://github.com/getmilpa">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/getmilpa/core/main/art/lockup/milpa-lockup-v-color-dark.svg">
      <img src="https://raw.githubusercontent.com/getmilpa/core/main/art/lockup/milpa-lockup-v-color-light.svg" alt="Milpa" width="300">
    </picture>
  </a>
</p>

# Milpa PSR-14 Bridge

> Explicit opt-in **PSR-14** `EventDispatcherInterface` and `ListenerProviderInterface` bridge over `MilpaEventDispatcherInterface` — strict priority and FIFO order, `StoppableEventInterface`, exception propagation, and guaranteed **zero double-dispatch**. PHPStan Level 8 clean.

[![CI](https://github.com/getmilpa/psr14-bridge/actions/workflows/ci.yml/badge.svg)](https://github.com/getmilpa/psr14-bridge/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/milpa/psr14-bridge.svg)](https://packagist.org/packages/milpa/psr14-bridge)
[![PHP](https://img.shields.io/badge/php-%E2%89%A5%208.3-777bb4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-Apache--2.0-blue.svg)](LICENSE)
[![Docs](https://img.shields.io/badge/docs-API%20reference-blue.svg)](https://getmilpa.github.io/psr14-bridge/)

## Install

```bash
composer require milpa/psr14-bridge
```

Or via Milpa's governed capability path:

```bash
php bin/coa capabilities:enable psr14-bridge
```

## Quick example

```php
use Milpa\Psr14Bridge\ListenerProvider;
use Milpa\Psr14Bridge\MilpaToPsr14Bridge;
use Milpa\Psr14Bridge\Psr14EventDispatcher;

$provider = (new ListenerProvider())
    ->listen(MyEvent::class, $firstListener, priority: 10)
    ->listen(MyEvent::class, $secondListener, priority: 0);

// Optional forwarding into MilpaEventDispatcherInterface with re-entrancy loop guard:
$psr14 = new Psr14EventDispatcher($provider, $milpaDispatcher);

// Explicit opt-in bridging from selected Milpa string events into PSR-14:
(new MilpaToPsr14Bridge($milpaDispatcher, $psr14))
    ->bridge('<domain>.*');
```

## Documentation

**Full API reference: [getmilpa.github.io/psr14-bridge](https://getmilpa.github.io/psr14-bridge/)** —
generated straight from the source DocBlocks and dressed with the Milpa design system.

Bundled agent skill: [`skills/psr14-bridge/SKILL.md`](skills/psr14-bridge/SKILL.md).

## License

[Apache-2.0](LICENSE) © Rodrigo Vicente - TeamX Agency.

---

Milpa is designed, built, and maintained by **[Rodrigo Vicente - TeamX Agency](https://teamx.agency/?utm_source=github&utm_medium=readme&utm_campaign=milpa&utm_content=psr14-bridge)**.
