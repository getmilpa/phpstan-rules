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
use Milpa\Command\Declaration\Operation;
use Milpa\Command\Declaration\Reads;
use Milpa\PhpStan\AttributeInspector;
use Milpa\PhpStan\Diagnostics;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;

/**
 * Enforces statically that every `#[Operation]` class declares a valid `domain:verb` name,
 * non-empty description, and exactly one coherent effect attribute (`#[Reads]` XOR `#[Mutates]`,
 * never `Mutation::None` on `#[Mutates]`).
 *
 * @implements Rule<InClassNode>
 */
final readonly class OperationEffectProfileRule implements Rule
{
    private const NAME_PATTERN = '/^[a-z][a-z0-9_-]*[:.][a-z][a-z0-9_.:-]*$/';

    /**
     * Target AST node type analyzed by this rule.
     */
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * Analyzes a class node for `#[Operation]` effect-profile completeness and coherence.
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $operation = AttributeInspector::findOnClass($class, Operation::class);
        if ($operation === null) {
            return [];
        }

        $label = $class->getDisplayName();
        $name = AttributeInspector::constantString($operation, 'name');
        $description = AttributeInspector::constantString($operation, 'description');
        $reads = AttributeInspector::findOnClass($class, Reads::class);
        $mutates = AttributeInspector::findOnClass($class, Mutates::class);

        return Diagnostics::at(
            $node->getOriginalNode(),
            $name !== null && preg_match(self::NAME_PATTERN, $name) !== 1
                ? ['milpa.operation.invalidName', "Milpa #[Operation] name \"{$name}\" on {$label} must follow \"domain:verb\" lowercase format."]
                : null,
            $description !== null && trim($description) === ''
                ? ['milpa.operation.emptyDescription', "Milpa #[Operation] on {$label} must declare a non-empty description."]
                : null,
            match (true) {
                $reads !== null && $mutates !== null => [
                    'milpa.operation.ambiguousEffect',
                    "Milpa #[Operation] {$label} declares both #[Reads] and #[Mutates]; declare exactly one.",
                ],
                $reads === null && $mutates === null => [
                    'milpa.operation.missingEffect',
                    "Milpa #[Operation] {$label} must declare either #[Milpa\\Command\\Declaration\\Reads] or #[Milpa\\Command\\Declaration\\Mutates] — silence is not a permissive default.",
                ],
                $mutates !== null && AttributeInspector::enumCaseName($mutates, 'mutation') === 'None' => [
                    'milpa.operation.contradictoryEffect',
                    "Milpa #[Operation] {$label} declares #[Mutates] with Mutation::None; use #[Reads] or declare the real mutation level.",
                ],
                default => null,
            },
        );
    }
}
