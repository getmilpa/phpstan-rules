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
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;

/** Preserve the order, multiplicity and source line of the failures at one declaration. */
final class Diagnostics
{
    /**
     * Each failed check contributes an identifier and a message. A successful check contributes null.
     *
     * @param array{non-empty-string, string}|null ...$failures
     *
     * @return list<IdentifierRuleError>
     */
    public static function at(Node $node, ?array ...$failures): array
    {
        return array_map(
            static fn (array $failure): IdentifierRuleError => RuleErrorBuilder::message($failure[1])
                ->identifier($failure[0])
                ->line($node->getStartLine())
                ->build(),
            array_values(array_filter($failures)),
        );
    }
}
