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

use Milpa\PhpStan\ExpressionChecks;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * Route the two expression checks through the common rule interface available since PHPStan 2.1.
 *
 * @implements Rule<Expr>
 */
final readonly class ExpressionRule implements Rule
{
    private DirectOperationRule $constructors;
    private UnsafeEvalRule $evaluation;

    /** Both policies use the same source scope and run without the application. */
    public function __construct(bool $strict = false)
    {
        $this->constructors = new DirectOperationRule($strict);
        $this->evaluation = new UnsafeEvalRule();
    }

    /** Only expression nodes can carry these contracts. */
    public function getNodeType(): string
    {
        return Expr::class;
    }

    /**
     * Forward the original scope and location to the matching rule.
     */
    public function processNode(Node $node, Scope $scope): array
    {
        return ExpressionChecks::apply($this->constructors, $node, $scope)
            ?? ExpressionChecks::apply($this->evaluation, $node, $scope)
            ?? [];
    }
}
