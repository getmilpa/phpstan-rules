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

/** Exercise the packaged service definitions, including the opt-in parameter. */
final class ExpressionExtensionTest extends TestCase
{
    public function testDefaultAndStrictExtensionIdentifiersAreStable(): void
    {
        $defaults = [
            '30 milpa.operation.emptyDescription',
            '30 milpa.operation.invalidName',
            '31 milpa.operation.contradictoryEffect',
            '32 milpa.operation.contradictoryEffect',
            '40 milpa.operation.mutuallyExclusiveAuthority',
            '41 milpa.operation.blankScope',
            '42 milpa.operation.blankPermission',
            '43 milpa.operation.invalidName',
            '88 milpa.operation.contradictoryEffect',
            '90 milpa.boundary.unsafeEval',
        ];
        self::assertSame($defaults, $this->check(false));

        $strict = [
            ...$defaults,
            '45 milpa.operation.invalidName',
            '46 milpa.operation.invalidName',
            '47 milpa.effect.incomplete',
            '48 milpa.effect.incomplete',
            '56 milpa.effect.incomplete',
            '57 milpa.effect.incomplete',
            '58 milpa.consent.coverage',
            '72 milpa.consent.coverage',
            '86 milpa.effect.incomplete',
            '87 milpa.effect.incomplete',
        ];
        sort($strict);
        self::assertSame($strict, $this->check(true));
    }

    /** @return list<string> */
    private function check(bool $strict): array
    {
        $root = \dirname(__DIR__);
        $dir = sys_get_temp_dir() . '/milpa-expression-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($dir, 0o700));
        $config = $dir . '/test.neon';
        $stderr = $dir . '/stderr';
        $broken = __DIR__ . '/Fixtures/DirectOperationFixtures.php';
        $valid = __DIR__ . '/Fixtures/ValidConstructorFixtures.php';
        try {
            $includes = "includes:\n    - {$root}/extension.neon\n";
            if ($strict) {
                $includes .= "    - {$root}/strict.neon\n";
            }
            file_put_contents($config, $includes . "parameters:\n    customRulesetUsed: true\n");
            $command = [
                PHP_BINARY, $root . '/vendor/bin/phpstan', 'analyse', '-c', $config,
                '--error-format=json', '--no-progress', $broken, $valid,
            ];
            $shell = implode(' ', array_map('escapeshellarg', $command));
            exec($shell . ' 2>' . escapeshellarg($stderr), $stdout, $exit);
            self::assertSame(1, $exit, (string) file_get_contents($stderr));
            $report = json_decode(implode("\n", $stdout), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame([], $report['errors']);
            self::assertSame([$broken], array_keys($report['files']));
            $errors = [];
            foreach ($report['files'][$broken]['messages'] as $row) {
                $errors[] = $row['line'] . ' ' . $row['identifier'];
            }
            sort($errors);

            return $errors;
        } finally {
            if (is_file($stderr)) {
                unlink($stderr);
            }
            unlink($config);
            rmdir($dir);
        }
    }
}
