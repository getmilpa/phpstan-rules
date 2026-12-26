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

use Milpa\PhpStan\Rules\NoVendorInternalReflectionRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoVendorInternalReflectionRule> */
final class NoVendorInternalReflectionRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoVendorInternalReflectionRule();
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/reflection.neon'];
    }

    public function testRejectsResolvedInternalsAtTheReflectionCall(): void
    {
        $expected = [];
        foreach ([
            26 => 'Endpoint::reset()',
            27 => 'Endpoint::$state',
            28 => 'Endpoint::stage()',
            29 => 'Endpoint::$count',
            30 => 'Endpoint::stage()',
            31 => 'Endpoint::reset()',
            32 => 'Endpoint::stage()',
            33 => 'Endpoint::debug()',
            34 => 'Endpoint::$detail',
            35 => 'Assembly::build()',
            36 => 'Internal\Queue::$size',
            38 => 'Endpoint::reset()',
            39 => 'Endpoint::$state',
            40 => 'Endpoint::$count',
            41 => 'Endpoint::$count',
            43 => 'Endpoint::stage()',
            44 => 'Endpoint::$state',
            45 => 'Endpoint::reset()',
            46 => 'Endpoint::$state',
            48 => 'Endpoint::stage()',
            49 => 'Endpoint::$state',
            51 => 'FactoryProduct::__construct()',
            52 => 'FactoryProduct::__construct()',
        ] as $line => $symbol) {
            $expected[] = ["Cannot reflect on Milpa\\Sibling\\{$symbol} across Milpa packages. Use the package's public contract.", $line];
        }

        $this->analyse([__DIR__ . '/Fixtures/ReflectedInternals.php'], $expected);
    }

    public function testAllowsOwnMembersPublicContractsAndAttributeDiscovery(): void
    {
        $provider = self::createReflectionProvider();
        self::assertTrue($provider->getClass('Milpa\Sibling\Endpoint')->getNativeMethod('execute')->isPublic());
        self::assertFalse($provider->getClass('Milpa\PhpStan\Tests\Fixtures\Local')->getNativeProperty('counter')->isPublic());
        $this->analyse([__DIR__ . '/Fixtures/PublicReflection.php'], []);
    }
}
