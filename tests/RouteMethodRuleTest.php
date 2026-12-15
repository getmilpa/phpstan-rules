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

use Milpa\PhpStan\Rules\RouteMethodRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<RouteMethodRule>
 */
final class RouteMethodRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RouteMethodRule();
    }

    /**
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/fixtures.neon'];
    }

    public function testDetectsInvalidRouteHandlerVisibilityAndPath(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/PluginAndRouteFixtures.php'], [
            [
                'Milpa #[Route] path "missing-slash" on Milpa\PhpStan\Tests\Fixtures\FixtureController::badPathAction() must start with "/".',
                53,
            ],
            [
                'Milpa #[Route] handler Milpa\PhpStan\Tests\Fixtures\FixtureController::privateAction() must be a public, non-static, non-magic method.',
                58,
            ],
            [
                'Milpa #[Route] handler Milpa\PhpStan\Tests\Fixtures\FixtureController::staticAction() must be a public, non-static, non-magic method.',
                63,
            ],
            [
                'Milpa #[Route] handler Milpa\PhpStan\Tests\Fixtures\FixtureController::__invoke() must be a public, non-static, non-magic method.',
                68,
            ],
        ]);
    }
}
