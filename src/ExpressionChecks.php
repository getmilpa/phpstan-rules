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

namespace Milpa\PhpStan;

use PhpParser\Node;
use PHPStan\Analyser\CollectedDataEmitter;
use PHPStan\Analyser\DependencyTracker;
use PHPStan\Analyser\NodeCallbackInvoker;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/** Type-safe dispatch for rules with disjoint expression types. */
final class ExpressionChecks
{
    /**
     * A non-matching rule abstains. An empty result from a matching rule is final.
     *
     * @template T of Node
     *
     * @param Rule<T>                                                          $rule
     * @param Scope&NodeCallbackInvoker&CollectedDataEmitter&DependencyTracker $scope
     *
     * @return list<IdentifierRuleError>|null
     */
    public static function apply(Rule $rule, Node $node, Scope $scope): ?array
    {
        $type = $rule->getNodeType();

        return $node instanceof $type ? $rule->processNode($node, $scope) : null;
    }
}
