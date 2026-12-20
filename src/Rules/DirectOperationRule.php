<?php

/**
 * This file is part of milpa/phpstan-rules — static PHPStan rules for Milpa contracts.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/phpstan-rules
 */

declare(strict_types=1);

namespace Milpa\PhpStan\Rules;

use Milpa\Command\Effect\EffectProfile;
use Milpa\Command\Operation;
use Milpa\PhpStan\Diagnostics;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/**
 * Check explicit constructor arguments without evaluating a producer or its defaults.
 *
 * @implements Rule<New_>
 */
final readonly class DirectOperationRule implements Rule
{
    private const DRY_RUN = 'Milpa\AppRuntime\Operations\DryRunOperation';
    private const OPERATION = [
        'name', 'description', 'handler', 'inputSchema', 'mutating', 'requiresConfirmation',
        'scopes', 'outputSchema', 'version', 'path', 'surfaces', 'permission', 'namedTarget', 'effects',
    ];
    private const PROFILE = ['mutation', 'externality', 'reversibility', 'authority', 'escalatesOn', 'subject'];
    private const AXES = ['mutation', 'externality', 'reversibility', 'authority', 'subject'];

    /** Opt into prescriptive checks separately from contradictions. */
    public function __construct(private bool $strict = false)
    {
    }

    /** Visit each constructor once, including profiles nested in an operation. */
    public function getNodeType(): string
    {
        return New_::class;
    }

    /** Resolve imported names through the analysis scope. */
    public function processNode(Node $node, Scope $scope): array
    {
        return match (self::target($node, $scope)) {
            Operation::class, self::DRY_RUN => $this->operation($node, $scope, self::arguments($node, self::OPERATION)),
            EffectProfile::class => $this->profile($node, $scope, self::arguments($node, self::PROFILE)),
            default => [],
        };
    }

    private static function target(New_|Expr\StaticCall $call, Scope $scope): ?string
    {
        return $call->class instanceof Node\Name ? $scope->resolveName($call->class) : null;
    }

    /**
     * Preserve known arguments on either side of a spread. Its unknown keys cannot prove absence.
     *
     * @param list<string> $signature
     *
     * @return array<string, Expr>
     */
    private static function arguments(New_ $node, array $signature): array
    {
        $out = [];
        foreach ($node->getArgs() as $index => $arg) {
            $key = $arg->unpack ? '...' : ($arg->name->name ?? $signature[$index] ?? null);
            if ($key !== null) {
                $out[$key] = $arg->value;
            }
        }

        return $out;
    }

    /**
     * @param array<string, Expr> $arguments
     *
     * @return list<IdentifierRuleError>
     */
    private function operation(New_ $node, Scope $scope, array $arguments): array
    {
        $mutating = self::literal($arguments['mutating'] ?? null) === 'true';
        $effects = $arguments['effects'] ?? null;
        $axes = $effects instanceof New_ && self::target($effects, $scope) === EffectProfile::class
            ? self::arguments($effects, self::PROFILE)
            : [];

        return Diagnostics::at(
            $node,
            $this->name($arguments['name'] ?? null),
            self::description($arguments['description'] ?? null),
            $mutating ? $this->effect($effects, $axes, $scope, isset($arguments['...'])) : null,
            $this->authority($arguments, $axes, $scope, $mutating),
        );
    }

    /** @return array{non-empty-string, string}|null */
    private function name(?Expr $name): ?array
    {
        // Shipped CLI commands also use a single word and dot-separated legacy names.
        $pattern = $this->strict
            ? '/^[a-z][a-z0-9_-]*:[a-z][a-z0-9_-]*(?:[.:][a-z][a-z0-9_-]*)*$/D'
            : '/^[a-z][a-z0-9_-]*(?:[:.][a-z][a-z0-9_-]*)*$/D';

        return $name instanceof String_ && !preg_match($pattern, $name->value)
            ? ['milpa.operation.invalidName', 'Use a lowercase domain:verb operation name.'] : null;
    }

    /** @return array{non-empty-string, string}|null */
    private static function description(?Expr $description): ?array
    {
        return $description instanceof String_ && trim($description->value) === ''
            ? ['milpa.operation.emptyDescription', 'Give the operation a non-empty description.'] : null;
    }

    /**
     * @param array<string, Expr> $axes
     *
     * @return array{non-empty-string, string}|null
     */
    private function effect(?Expr $effects, array $axes, Scope $scope, bool $spread): ?array
    {
        return match (true) {
            self::axis($axes, 'mutation', $scope) === 'None', self::readOnly($effects, $scope) =>
                ['milpa.operation.contradictoryEffect', 'A mutating operation cannot have a read-only effect profile.'],
            $this->strict && !$spread && ($effects === null || self::literal($effects) === 'null') =>
                ['milpa.effect.incomplete', 'Declare an explicit effect profile for the mutation.'],
            default => null,
        };
    }

    private static function literal(?Expr $value): ?string
    {
        return $value instanceof Expr\ConstFetch ? $value->name->toLowerString() : null;
    }

    private static function readOnly(?Expr $value, Scope $scope): bool
    {
        return $value instanceof Expr\StaticCall && !$value->isFirstClassCallable() && $value->name instanceof Node\Identifier
            && $value->name->toLowerString() === 'readonly' && self::target($value, $scope) === EffectProfile::class;
    }

    /** @param array<string, Expr> $axes */
    private static function axis(array $axes, string $key, Scope $scope): ?string
    {
        $value = $axes[$key] ?? null;

        return $value instanceof Expr\ClassConstFetch && $value->class instanceof Node\Name
            && $value->name instanceof Node\Identifier && $scope->resolveName($value->class) === 'Milpa\\Command\\Effect\\' . ucfirst($key)
            ? $value->name->name : null;
    }

    /**
     * @param array<string, Expr> $axes
     *
     * @return list<IdentifierRuleError>
     */
    private function profile(New_ $node, Scope $scope, array $axes): array
    {
        $missing = array_filter(
            self::AXES,
            static fn (string $key): bool => (!isset($axes[$key]) && !isset($axes['...']))
                || self::axis($axes, $key, $scope) === 'Unknown',
        );

        return $this->strict && $missing !== []
            ? Diagnostics::at($node, ['milpa.effect.incomplete', 'Declare concrete effect axes for ' . implode(', ', $missing) . '.'])
            : [];
    }

    /**
     * @param array<string, Expr> $arguments
     * @param array<string, Expr> $axes
     *
     * @return array{non-empty-string, string}|null
     */
    private function authority(array $arguments, array $axes, Scope $scope, bool $mutating): ?array
    {
        $scopes = $arguments['scopes'] ?? null;
        $permission = $arguments['permission'] ?? null;
        $invalid = self::invalidAuthority($scopes, $permission);
        if ($invalid !== null) {
            return $invalid;
        }

        return $this->strict && $mutating && self::uncovered($arguments, $scopes, $permission)
            && self::belowConsent($axes, $scope)
            ? ['milpa.consent.coverage', 'Declare a scope, a permission or confirmation for this mutation.'] : null;
    }

    /** @return array{non-empty-string, string}|null */
    private static function invalidAuthority(?Expr $scopes, ?Expr $permission): ?array
    {
        if ($permission instanceof String_ && trim($permission->value) === '') {
            return ['milpa.operation.blankPermission', 'Use a non-empty permission.'];
        }
        foreach ($scopes instanceof Expr\Array_ ? $scopes->items : [] as $item) {
            if ($item->unpack) {
                continue;
            }
            if ($item->value instanceof String_ && trim($item->value->value) === '') {
                return ['milpa.operation.blankScope', 'Use a non-empty scope.'];
            }
            if ($permission instanceof String_) {
                return ['milpa.operation.mutuallyExclusiveAuthority', 'An operation must choose scopes or a permission.'];
            }
        }

        return null;
    }

    /** @param array<string, Expr> $arguments */
    private static function uncovered(array $arguments, ?Expr $scopes, ?Expr $permission): bool
    {
        return !isset($arguments['...'])
            && ($scopes === null || ($scopes instanceof Expr\Array_ && $scopes->items === []))
            && ($permission === null || self::literal($permission) === 'null')
            && (!isset($arguments['requiresConfirmation']) || self::literal($arguments['requiresConfirmation']) === 'false');
    }

    /**
     * Consent is derived at Executable and Privileged. An opaque or conservatively
     * unclassified ceiling alone cannot establish that a call will lack confirmation.
     *
     * @param array<string, Expr> $axes
     */
    private static function belowConsent(array $axes, Scope $scope): bool
    {
        return \in_array(self::axis($axes, 'subject', $scope), ['None', 'Data', 'Configuration'], true)
            || \in_array(self::axis($axes, 'authority', $scope), ['None', 'Read', 'WriteAsUser'], true);
    }
}
