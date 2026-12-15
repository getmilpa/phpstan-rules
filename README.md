<p align="center">
  <a href="https://github.com/getmilpa">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/getmilpa/core/main/art/lockup/milpa-lockup-v-color-dark.svg">
      <img src="https://raw.githubusercontent.com/getmilpa/core/main/art/lockup/milpa-lockup-v-color-light.svg" alt="Milpa" width="300">
    </picture>
  </a>
</p>

# Milpa PHPStan Rules

> Pure static **PHPStan rules** for Milpa's governed contracts — `#[Operation]`, `#[Reads]` / `#[Mutates]`, `#[Needs]`, `#[PluginMetadata]`, and `#[Route]` — checked before a single line of the application ever boots. Zero runtime cost, PHPStan Level 8 clean.

[![CI](https://github.com/getmilpa/phpstan-rules/actions/workflows/ci.yml/badge.svg)](https://github.com/getmilpa/phpstan-rules/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/milpa/phpstan-rules.svg)](https://packagist.org/packages/milpa/phpstan-rules)
[![PHP](https://img.shields.io/badge/php-%E2%89%A5%208.3-777bb4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-Apache--2.0-blue.svg)](LICENSE)
[![Docs](https://img.shields.io/badge/docs-API%20reference-blue.svg)](https://getmilpa.github.io/phpstan-rules/)

Milpa's runtime already fails closed when an operation omits its effect profile or contradicts its authority declarations. `milpa/phpstan-rules` moves those exact invariants into **static analysis**, catching broken governance contracts in the editor and CI with zero `Kernel::boot()`.

## Install

```bash
composer require --dev milpa/phpstan-rules
```

Or through Milpa's governed capability path:

```bash
php bin/coa capabilities:enable phpstan-rules
```

Include `extension.neon` in your project's `phpstan.neon` (or let `phpstan/extension-installer` load it automatically):

```neon
includes:
    - vendor/milpa/phpstan-rules/extension.neon
```

## Rules included

| Rule | Identifiers | What it catches statically |
|---|---|---|
| `OperationEffectProfileRule` | `milpa.operation.missingEffect`, `milpa.operation.ambiguousEffect`, `milpa.operation.contradictoryEffect`, `milpa.operation.invalidName`, `milpa.operation.emptyDescription` | Any `#[Operation]` missing `#[Reads]`/`#[Mutates]`, carrying both, declaring `Mutation::None` inside `#[Mutates]`, using a malformed name, or omitting a description. |
| `OperationAuthorityRule` | `milpa.operation.mutuallyExclusiveAuthority`, `milpa.operation.blankScope`, `milpa.operation.unscopedMutation` | Any `#[Operation]` declaring both `scopes` and `permission` in `#[Needs]`, blank scopes, or any `#[Mutates]` operation missing declared authority (`scopes` or `permission`). |
| `OperationRunMethodRule` | `milpa.operation.missingRun`, `milpa.operation.invalidRunVisibility` | Any concrete `#[Operation]` class missing a public non-static `run()` method. |
| `PluginMetadataRule` | `milpa.plugin.missingMetadata`, `milpa.plugin.invalidType`, `milpa.plugin.emptyMetadataField` | Any concrete `PluginInterface` missing `#[PluginMetadata]`, using an unsanctioned `type` (must be `Web`, `CLI`, `Service`, or `Mixed`), or leaving `name`/`version` blank. |
| `RouteMethodRule` | `milpa.route.invalidHandlerMethod`, `milpa.route.invalidPath` | Any `#[Route]` placed on a non-public, static, or magic method, or declaring a path without a leading slash. |

## Requirements

- PHP **≥ 8.3**
- `phpstan/phpstan ^2.1`
- Milpa declaration contracts (`milpa/core`, `milpa/command`, `milpa/http`)

## Documentation

**Full API reference: [getmilpa.github.io/phpstan-rules](https://getmilpa.github.io/phpstan-rules/)** —
generated straight from the source DocBlocks and dressed with the Milpa design system.

Bundled agent skill: [`skills/phpstan-rules/SKILL.md`](skills/phpstan-rules/SKILL.md).

## License

[Apache-2.0](LICENSE) © Rodrigo Vicente - TeamX Agency.

---

Milpa is designed, built, and maintained by **[Rodrigo Vicente - TeamX Agency](https://teamx.agency/?utm_source=github&utm_medium=readme&utm_campaign=milpa&utm_content=phpstan-rules)**.
