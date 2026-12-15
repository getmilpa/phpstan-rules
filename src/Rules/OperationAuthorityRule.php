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
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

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

        $errors = [];
        $line = $node->getOriginalNode()->getStartLine();
        $needs = AttributeInspector::findOnClass($class, Needs::class);
        $mutates = AttributeInspector::findOnClass($class, Mutates::class);

        $scopes = $needs !== null ? (AttributeInspector::constantStringList($needs, 'scopes') ?? []) : [];
        $permission = $needs !== null ? AttributeInspector::constantString($needs, 'permission') : null;

        $hasNonEmptyScopes = false;
        foreach ($scopes as $scopeValue) {
            if (trim($scopeValue) === '') {
                $errors[] = RuleErrorBuilder::message(\sprintf(
                    'Milpa #[Needs] on %s contains a blank scope entry.',
                    $class->getDisplayName(),
                ))
                    ->identifier('milpa.operation.blankScope')
                    ->line($line)
                    ->build();
            } else {
                $hasNonEmptyScopes = true;
            }
        }

        $hasPermission = $permission !== null && trim($permission) !== '';

        if ($hasNonEmptyScopes && $hasPermission) {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[Needs] on %s declares both scopes and permission; declare scopes XOR permission.',
                $class->getDisplayName(),
            ))
                ->identifier('milpa.operation.mutuallyExclusiveAuthority')
                ->line($line)
                ->build();
        }

        if ($mutates !== null && !$hasNonEmptyScopes && !$hasPermission) {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Mutating Milpa #[Operation] %s must declare #[Needs(scopes: [...])] or #[Needs(permission: ...)] so policies can judge it.',
                $class->getDisplayName(),
            ))
                ->identifier('milpa.operation.unscopedMutation')
                ->line($line)
                ->build();
        }

        return $errors;
    }
}
