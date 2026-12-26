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
| `DirectOperationRule` | `milpa.operation.invalidName`, `milpa.operation.emptyDescription`, `milpa.operation.contradictoryEffect`, `milpa.operation.mutuallyExclusiveAuthority`, `milpa.operation.blankScope`, `milpa.operation.blankPermission` | Malformed literal names, blank descriptions, contradictory read-only effects and invalid authority declarations on `new Operation` and `new DryRunOperation`. |
| `UnsafeEvalRule` | `milpa.boundary.unsafeEval` | Any PHP `eval` expression, even with literal input. |
| `NoVendorInternalReflectionRule` | `milpa.boundary.vendorInternalReflection` | Reflection on a private, protected or internal member of another Milpa package. |

## Package boundaries

The default extension checks `ReflectionMethod`, `ReflectionProperty` and named member
lookups on class reflectors. It follows the declaring class, including inherited members,
`@internal` declarations and `Internal` namespaces. The same boundary applies to
`getConstructor()` and `newInstanceWithoutConstructor()` when the constructor
is private, protected or internal. The diagnostic cannot be ignored.
Run PHPStan on your tests too. When it reports a dependency, exercise the published
operation or another public contract of the package.

Reflection on your own package, public members and attribute discovery with
`ReflectionClass::getAttributes()` remain available. PHPStan must resolve the target
and member. The rule uses source locations for Composer installs and sibling `src/`
trees, with the Milpa namespace as a fallback. Unknown runtime names are outside
this static check.

## Direct constructors

`ExpressionRule` dispatches both checks. It resolves imports, aliases, fully qualified names,
named arguments and positional arguments from the syntax tree. A literal `mutating: true`
conflicts with `EffectProfile::readOnly()` or an inline profile with `Mutation::None`.
The default accepts historical lowercase single-word and dotted names.

For new code, include `strict.neon` **after** the extension. If the extension installer
already loads `extension.neon`, include only `strict.neon`.

```neon
includes:
    - vendor/milpa/phpstan-rules/extension.neon
    - vendor/milpa/phpstan-rules/strict.neon
```

- `milpa.operation.invalidName` then requires the lowercase `domain:verb` prefix.
- `milpa.effect.incomplete` reports omitted or `Unknown` axes on direct `new EffectProfile`
  calls and missing or null profiles on literal mutations. Review intentional conservative
  defaults separately when applying this check to existing code.
- `milpa.consent.coverage` asks for a scope, permission or confirmation when a literal
  mutation has none and its inline subject or authority is provably below the threshold
  for derived consent. An executable subject plus privileged authority meets that threshold.

Unknown spreads, variables and opaque factories can leave a check undecided. The rules
never invoke a handler, evaluate a factory or load the inspected application. Runtime
policies still decide authority and consent for each call.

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
