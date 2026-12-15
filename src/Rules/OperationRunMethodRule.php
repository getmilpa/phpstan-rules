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
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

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

        $line = $node->getOriginalNode()->getStartLine();
        if (!$class->hasNativeMethod('run')) {
            return [
                RuleErrorBuilder::message(\sprintf(
                    'Milpa #[Operation] %s must define a public non-static run() method.',
                    $class->getDisplayName(),
                ))
                    ->identifier('milpa.operation.missingRun')
                    ->line($line)
                    ->build(),
            ];
        }

        $run = $class->getNativeMethod('run');
        if (!$run->isPublic() || $run->isStatic()) {
            return [
                RuleErrorBuilder::message(\sprintf(
                    'Milpa #[Operation] %s::run() must be public and non-static.',
                    $class->getDisplayName(),
                ))
                    ->identifier('milpa.operation.invalidRunVisibility')
                    ->line($line)
                    ->build(),
            ];
        }

        return [];
    }
}
