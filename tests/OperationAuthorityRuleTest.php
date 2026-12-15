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

use Milpa\PhpStan\Rules\OperationAuthorityRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<OperationAuthorityRule>
 */
final class OperationAuthorityRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new OperationAuthorityRule();
    }

    /**
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/fixtures.neon'];
    }

    public function testDetectsUnscopedMutationMutuallyExclusiveAuthorityAndBlankScopes(): void
    {
        $this->analyse([
            __DIR__ . '/Fixtures/OperationEffectsFixtures.php',
            __DIR__ . '/Fixtures/OperationAuthorityAndRunFixtures.php',
        ], [
            [
                'Mutating Milpa #[Operation] Milpa\PhpStan\Tests\Fixtures\BrokenUnscopedMutationOperation must declare #[Needs(scopes: [...])] or #[Needs(permission: ...)] so policies can judge it.',
                23,
            ],
            [
                'Milpa #[Needs] on Milpa\PhpStan\Tests\Fixtures\BrokenBothScopesAndPermissionOperation declares both scopes and permission; declare scopes XOR permission.',
                34,
            ],
            [
                'Milpa #[Needs] on Milpa\PhpStan\Tests\Fixtures\BrokenBlankScopeOperation contains a blank scope entry.',
                46,
            ],
        ]);
    }
}
