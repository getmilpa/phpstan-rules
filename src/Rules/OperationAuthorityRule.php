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

use Milpa\Command\Declaration\Mutates;
use Milpa\Command\Declaration\Needs;
use Milpa\Command\Declaration\Operation;
use Milpa\PhpStan\AttributeInspector;
use Milpa\PhpStan\Diagnostics;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;

/**
 * Enforces statically that `#[Needs]` never mixes `scopes` with `permission`, never includes blank
 * scope entries, and that every `#[Mutates]` operation declares explicit authority (`scopes` or
 * `permission`) so HTTP and agent policies can judge it fail-closed.
 *
 * @implements Rule<InClassNode>
 */
final readonly class OperationAuthorityRule implements Rule
{
    /**
     * Target AST node type analyzed by this rule.
     */
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * Analyzes a class node for `#[Needs]` authority coherence on `#[Operation]` classes.
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        if (AttributeInspector::findOnClass($class, Operation::class) === null) {
            return [];
        }

        $label = $class->getDisplayName();
        $needs = AttributeInspector::findOnClass($class, Needs::class);
        $scopes = $needs === null ? [] : (AttributeInspector::constantStringList($needs, 'scopes') ?? []);
        $blank = \count(array_keys(array_map(trim(...), $scopes), '', true));
        $hasScope = \count($scopes) > $blank;
        $hasPermission = $needs !== null && trim(AttributeInspector::constantString($needs, 'permission') ?? '') !== '';
        $errors = array_fill(0, $blank, ['milpa.operation.blankScope', "Milpa #[Needs] on {$label} contains a blank scope entry."]);
        $errors[] = match (true) {
            $hasScope && $hasPermission => [
                'milpa.operation.mutuallyExclusiveAuthority',
                "Milpa #[Needs] on {$label} declares both scopes and permission; declare scopes XOR permission.",
            ],
            !$hasScope && !$hasPermission && AttributeInspector::findOnClass($class, Mutates::class) !== null => [
                'milpa.operation.unscopedMutation',
                "Mutating Milpa #[Operation] {$label} must declare #[Needs(scopes: [...])] or #[Needs(permission: ...)] so policies can judge it.",
            ],
            default => null,
        };

        return Diagnostics::at($node->getOriginalNode(), ...$errors);
    }
}
