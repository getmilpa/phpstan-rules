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

use Milpa\PhpStan\Rules\OperationEffectProfileRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<OperationEffectProfileRule>
 */
final class OperationEffectProfileRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new OperationEffectProfileRule();
    }

    /**
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/fixtures.neon'];
    }

    public function testDetectsMissingAmbiguousContradictoryEffectsAndBadMetadata(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/OperationEffectsFixtures.php'], [
            [
                'Milpa #[Operation] name "BadName" on Milpa\PhpStan\Tests\Fixtures\BrokenMissingEffectAndBadNameOperation must follow "domain:verb" lowercase format.',
                51,
            ],
            [
                'Milpa #[Operation] on Milpa\PhpStan\Tests\Fixtures\BrokenMissingEffectAndBadNameOperation must declare a non-empty description.',
                51,
            ],
            [
                'Milpa #[Operation] Milpa\PhpStan\Tests\Fixtures\BrokenMissingEffectAndBadNameOperation must declare either #[Milpa\Command\Declaration\Reads] or #[Milpa\Command\Declaration\Mutates] — silence is not a permissive default.',
                51,
            ],
            [
                'Milpa #[Operation] Milpa\PhpStan\Tests\Fixtures\BrokenAmbiguousEffectOperation declares both #[Reads] and #[Mutates]; declare exactly one.',
                61,
            ],
            [
                'Milpa #[Operation] Milpa\PhpStan\Tests\Fixtures\BrokenContradictoryEffectOperation declares #[Mutates] with Mutation::None; use #[Reads] or declare the real mutation level.',
                74,
            ],
        ]);
    }
}
