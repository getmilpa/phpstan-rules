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

use PHPUnit\Framework\TestCase;

/**
 * F4.3 end-to-end falsifier: loads extension.neon through PHPStan's real CLI over a broken vs
 * fixed Milpa operation fixture with zero application boot.
 */
final class ExtensionNeonTest extends TestCase
{
    public function testComposerAndTheHouseResolveTheExtensionFromTheirRespectiveRoots(): void
    {
        $root = \dirname(__DIR__);
        $manifest = json_decode((string) file_get_contents($root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $extra = $manifest['extra'];

        self::assertSame(['extension.neon'], $extra['phpstan']['includes']);
        self::assertSame(
            ['vendor/milpa/phpstan-rules/extension.neon'],
            $extra['milpa']['capability']['phpstan_extensions'],
        );
        self::assertFileExists($root . '/extension.neon');
    }

    public function testExtensionNeonFailsOnBrokenFixtureAndPassesOnValidFixtureWithoutBootingApp(): void
    {
        $root = \dirname(__DIR__);
        $tmpDir = sys_get_temp_dir() . '/milpa-phpstan-rules-' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0o775, true);

        try {
            $neon = $tmpDir . '/phpstan.neon';
            file_put_contents($neon, "includes:\n    - {$root}/extension.neon\nparameters:\n    level: 8\n");

            $broken = $tmpDir . '/BrokenOp.php';
            file_put_contents($broken, <<<'PHP'
                <?php
                declare(strict_types=1);
                use Milpa\Command\Declaration\Mutates;
                use Milpa\Command\Declaration\Operation;
                use Milpa\Command\Effect\Mutation;
                #[Operation(name: 'demo:broken', description: 'Unscoped mutation.')]
                #[Mutates(Mutation::Persistent)]
                final class BrokenOp {
                    /** @return array<string, mixed> */
                    public function run(): array { return ['ok' => true]; }
                }
                PHP);

            $valid = $tmpDir . '/ValidOp.php';
            file_put_contents($valid, <<<'PHP'
                <?php
                declare(strict_types=1);
                use Milpa\Command\Declaration\Mutates;
                use Milpa\Command\Declaration\Needs;
                use Milpa\Command\Declaration\Operation;
                use Milpa\Command\Effect\Mutation;
                #[Operation(name: 'demo:valid', description: 'Scoped mutation.')]
                #[Mutates(Mutation::Persistent)]
                #[Needs(scopes: ['demo:write'])]
                final class ValidOp {
                    /** @return array<string, mixed> */
                    public function run(): array { return ['ok' => true]; }
                }
                PHP);

            $bin = escapeshellarg($root . '/vendor/bin/phpstan');
            $cfg = escapeshellarg($neon);

            exec("{$bin} analyse --no-progress --error-format=raw -c {$cfg} " . escapeshellarg($broken) . ' 2>&1', $brokenOut, $brokenRc);
            self::assertNotSame(0, $brokenRc, 'Broken fixture must fail PHPStan.');
            self::assertStringContainsString('must declare #[Needs', implode("\n", $brokenOut));

            exec("{$bin} analyse --no-progress --error-format=raw -c {$cfg} " . escapeshellarg($valid) . ' 2>&1', $validOut, $validRc);
            self::assertSame(0, $validRc, "Valid fixture must pass PHPStan:\n" . implode("\n", $validOut));
        } finally {
            foreach (glob($tmpDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($tmpDir);
        }
    }
}
