# Contributing to Milpa PSR-14 Bridge

Thanks for your interest in contributing! Milpa PSR-14 Bridge adapts PSR-14
`EventDispatcherInterface` and `ListenerProviderInterface` explicitly alongside
`MilpaEventDispatcherInterface` with zero double-dispatch.

## Getting started

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
php tools/validate-docblocks.php
```

## Guidelines

- **PHP >= 8.3**, with `declare(strict_types=1);` in every file.
- **Keep Milpa's native dispatcher untouched.** Never rename or replace `MilpaEventDispatcherInterface`.
- **Honor PSR-14 strictly.** Preserve listener priority/FIFO order, `StoppableEventInterface`,
  exception propagation, and re-entrancy guards preventing double-dispatch.

## License

By contributing, you agree that your contributions are licensed under the
[Apache License 2.0](LICENSE).

---

Milpa is developed and maintained by [TeamX Agency](https://teamx.agency).
