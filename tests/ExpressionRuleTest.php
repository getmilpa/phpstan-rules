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

namespace Milpa\PhpStan\Tests;

use Milpa\PhpStan\Rules\ExpressionRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\TestWith;

/** @extends RuleTestCase<ExpressionRule> */
final class ExpressionRuleTest extends RuleTestCase
{
    private bool $strict = true;

    protected function getRule(): Rule
    {
        return new ExpressionRule($this->strict);
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/fixtures.neon'];
    }

    public function testReportsEachProvableViolationAtTheDeclaringExpression(): void
    {
        $name = 'Use a lowercase domain:verb operation name.';
        $read = 'A mutating operation cannot have a read-only effect profile.';
        $missing = 'Declare an explicit effect profile for the mutation.';
        $guard = 'Declare a scope, a permission or confirmation for this mutation.';

        $this->analyse([__DIR__ . '/Fixtures/DirectOperationFixtures.php'], [
            [$name, 30],
            ['Give the operation a non-empty description.', 30],
            [$read, 31],
            [$read, 32],
            ['An operation must choose scopes or a permission.', 40],
            ['Use a non-empty scope.', 41],
            ['Use a non-empty permission.', 42],
            [$name, 43],
            [$name, 45],
            [$name, 46],
            ['Declare concrete effect axes for mutation, externality, reversibility, authority, subject.', 47],
            ['Declare concrete effect axes for externality.', 48],
            [$missing, 56],
            [$missing, 57],
            [$guard, 58],
            [$guard, 72],
            ['Declare concrete effect axes for mutation.', 86],
            ['Declare concrete effect axes for externality, reversibility, subject.', 87],
            [$read, 88],
            ['Milpa forbids eval(). Use a declared callable instead.', 90],
        ]);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testAllowsDerivedConsentAndAbstainsOnUnknownArgumentsAndUnrelatedClasses(bool $strict): void
    {
        $this->strict = $strict;
        $this->analyse([__DIR__ . '/Fixtures/ValidConstructorFixtures.php'], []);
    }
}
