# Contributing to Milpa PHPStan Rules

Thanks for your interest in contributing! Milpa PHPStan Rules provides pure static analysis rules
for Milpa `#[Operation]`, `#[Reads]`/`#[Mutates]`, `#[Needs]`, `#[PluginMetadata]`, and `#[Route]`
declarations with zero application boot.

## Getting started

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
php tools/validate-docblocks.php
```

These run in CI on PHP 8.3 and 8.4 (alongside `composer validate --strict`, `php-cs-fixer`,
coverage floor, attribution gate, and deterministic family gates); run them locally before opening
a PR.

## Guidelines

- **PHP >= 8.3**, with `declare(strict_types=1);` in every file.
- **Document every public symbol.** A public class/interface/enum/trait or public method without a
  DocBlock summary fails CI (`tools/validate-docblocks.php`).
- **Zero runtime boot.** Rules MUST operate purely over PHPStan AST and reflection without ever
  booting a `Kernel`, instantiating user plugins, or opening sockets/files beyond PHPStan's scope.
- **[Conventional Commits](https://www.conventionalcommits.org/)** — releases and the CHANGELOG are
  generated automatically from commit messages.

## Code style

The whole Milpa family shares one coding standard, committed verbatim in every repo as
`.php-cs-fixer.dist.php` and enforced by CI.

## License

By contributing, you agree that your contributions are licensed under the
[Apache License 2.0](LICENSE).

---

Milpa is developed and maintained by [TeamX Agency](https://teamx.agency).
