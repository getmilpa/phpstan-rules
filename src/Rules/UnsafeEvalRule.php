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

use Milpa\PhpStan\Diagnostics;
use PhpParser\Node;
use PhpParser\Node\Expr\Eval_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * Reject every evaluation of source text, including a constant string.
 *
 * @implements Rule<Eval_>
 */
final readonly class UnsafeEvalRule implements Rule
{
    /** Target only the language construct. */
    public function getNodeType(): string
    {
        return Eval_::class;
    }

    /** Report the boundary without copying source text into the diagnostic. */
    public function processNode(Node $node, Scope $scope): array
    {
        return Diagnostics::at($node, ['milpa.boundary.unsafeEval', 'Milpa forbids eval(). Use a declared callable instead.']);
    }
}
