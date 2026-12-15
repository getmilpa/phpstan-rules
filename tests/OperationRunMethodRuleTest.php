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

use Milpa\PhpStan\Rules\OperationRunMethodRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<OperationRunMethodRule>
 */
final class OperationRunMethodRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new OperationRunMethodRule();
    }

    /**
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/fixtures.neon'];
    }

    public function testDetectsMissingAndNonPublicOrStaticRunMethods(): void
    {
        $this->analyse([
            __DIR__ . '/Fixtures/OperationEffectsFixtures.php',
            __DIR__ . '/Fixtures/OperationAuthorityAndRunFixtures.php',
        ], [
            [
                'Milpa #[Operation] Milpa\PhpStan\Tests\Fixtures\BrokenMissingRunOperation must define a public non-static run() method.',
                58,
            ],
            [
                'Milpa #[Operation] Milpa\PhpStan\Tests\Fixtures\BrokenPrivateRunOperation::run() must be public and non-static.',
                64,
            ],
            [
                'Milpa #[Operation] Milpa\PhpStan\Tests\Fixtures\BrokenStaticRunOperation::run() must be public and non-static.',
                75,
            ],
        ]);
    }
}
