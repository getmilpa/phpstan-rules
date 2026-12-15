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
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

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

        $errors = [];
        $line = $node->getOriginalNode()->getStartLine();

        $opName = AttributeInspector::constantString($operation, 'name');
        if ($opName !== null && preg_match(self::NAME_PATTERN, $opName) !== 1) {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[Operation] name "%s" on %s must follow "domain:verb" lowercase format.',
                $opName,
                $class->getDisplayName(),
            ))
                ->identifier('milpa.operation.invalidName')
                ->line($line)
                ->build();
        }

        $description = AttributeInspector::constantString($operation, 'description');
        if ($description !== null && trim($description) === '') {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[Operation] on %s must declare a non-empty description.',
                $class->getDisplayName(),
            ))
                ->identifier('milpa.operation.emptyDescription')
                ->line($line)
                ->build();
        }

        $reads = AttributeInspector::findOnClass($class, Reads::class);
        $mutates = AttributeInspector::findOnClass($class, Mutates::class);

        if ($reads !== null && $mutates !== null) {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[Operation] %s declares both #[Reads] and #[Mutates]; declare exactly one.',
                $class->getDisplayName(),
            ))
                ->identifier('milpa.operation.ambiguousEffect')
                ->line($line)
                ->build();

            return $errors;
        }

        if ($reads === null && $mutates === null) {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[Operation] %s must declare either #[Milpa\\Command\\Declaration\\Reads] or #[Milpa\\Command\\Declaration\\Mutates] — silence is not a permissive default.',
                $class->getDisplayName(),
            ))
                ->identifier('milpa.operation.missingEffect')
                ->line($line)
                ->build();

            return $errors;
        }

        if ($mutates !== null && AttributeInspector::enumCaseName($mutates, 'mutation') === 'None') {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[Operation] %s declares #[Mutates] with Mutation::None; use #[Reads] or declare the real mutation level.',
                $class->getDisplayName(),
            ))
                ->identifier('milpa.operation.contradictoryEffect')
                ->line($line)
                ->build();
        }

        return $errors;
    }
}
