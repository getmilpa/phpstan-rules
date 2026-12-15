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

use Milpa\PhpStan\Rules\PluginMetadataRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<PluginMetadataRule>
 */
final class PluginMetadataRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new PluginMetadataRule();
    }

    /**
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/fixtures.neon'];
    }

    public function testDetectsMissingAndInvalidPluginMetadata(): void
    {
        $this->analyse([
            __DIR__ . '/Fixtures/AbstractFixturePlugin.php',
            __DIR__ . '/Fixtures/PluginAndRouteFixtures.php',
        ], [
            [
                'Milpa plugin Milpa\PhpStan\Tests\Fixtures\BrokenMissingMetadataPlugin must declare #[PluginMetadata(...)].',
                31,
            ],
            [
                'Milpa #[PluginMetadata] on Milpa\PhpStan\Tests\Fixtures\BrokenInvalidMetadataPlugin must declare a non-empty version.',
                35,
            ],
            [
                'Milpa #[PluginMetadata] on Milpa\PhpStan\Tests\Fixtures\BrokenInvalidMetadataPlugin must declare a non-empty name.',
                35,
            ],
            [
                'Milpa #[PluginMetadata] type "InvalidKind" on Milpa\PhpStan\Tests\Fixtures\BrokenInvalidMetadataPlugin must be one of: Web, CLI, Service, Mixed.',
                35,
            ],
        ]);
    }
}
