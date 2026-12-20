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

use Milpa\Command\Declaration\Operation;
use Milpa\PhpStan\AttributeInspector;
use Milpa\PhpStan\Diagnostics;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;

/**
 * Enforces statically that every concrete `#[Operation]` class exposes a public non-static `run()`
 * method as required by `DeclaredOperation::from()`.
 *
 * @implements Rule<InClassNode>
 */
final readonly class OperationRunMethodRule implements Rule
{
    /**
     * Target AST node type analyzed by this rule.
     */
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * Analyzes a class node for a valid `run()` entry point on `#[Operation]` classes.
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        if ($class->isAbstract() || $class->isInterface() || AttributeInspector::findOnClass($class, Operation::class) === null) {
            return [];
        }

        $label = $class->getDisplayName();
        $run = $class->hasNativeMethod('run') ? $class->getNativeMethod('run') : null;

        return Diagnostics::at($node->getOriginalNode(), match (true) {
            $run === null => ['milpa.operation.missingRun', "Milpa #[Operation] {$label} must define a public non-static run() method."],
            !$run->isPublic() || $run->isStatic() => ['milpa.operation.invalidRunVisibility', "Milpa #[Operation] {$label}::run() must be public and non-static."],
            default => null,
        });
    }
}
