---
name: milpa-phpstan-rules
description: Use milpa/phpstan-rules to enforce Milpa operation, effect profile, authority, plugin metadata, and route contracts statically via PHPStan without booting the application.
---

# Using `milpa/phpstan-rules`

Enforce Milpa's declared operation, authority, plugin metadata, and route contracts statically inside PHPStan with zero application boot and zero production runtime overhead.

## 1. Enable in `phpstan.neon`

```neon
includes:
    - vendor/milpa/phpstan-rules/extension.neon
```

## 2. Contracts verified statically

- Every concrete `#[Operation]` class declares a `domain:verb` name, non-empty description, public non-static `run()` method, and **exactly one** of `#[Reads]` or `#[Mutates]` (never `Mutation::None` on `#[Mutates]`).
- Every `#[Mutates]` operation declares `#[Needs(scopes: ['<domain>:<action>'])]` XOR `#[Needs(permission: '<namespace>.<resource>:<action>')]` (never both, never blank).
- Every concrete `PluginInterface` carries `#[PluginMetadata]` with a sanctioned `type` (`Web`, `CLI`, `Service`, or `Mixed`) and non-empty `name` and `version`.
- Every `#[Route]` attribute targets a public non-static non-magic method and starts its path with `/`.
- Analyse tests as well as application code. A `milpa.boundary.vendorInternalReflection` diagnostic requires replacing reflection on another Milpa package's internals with a call through its public contract. The default extension enforces this rule without exceptions.
