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

/** Exercise the installed extension and the same inputs without the extension in a fresh CLI. */
final class ReflectionExtensionTest extends TestCase
{
    public function testTheDefaultExtensionEnforcesThePackageBoundaryWithoutSuppressions(): void
    {
        $root = \dirname(__DIR__);
        $dir = sys_get_temp_dir() . '/milpa-boundary-' . bin2hex(random_bytes(8));
        $package = $dir . '/vendor/milpa/fixture';
        mkdir($package . '/src', 0o700, true);
        mkdir($package . '/tests', 0o700, true);
        try {
            $source = $package . '/src/Contract.php';
            $own = $package . '/tests/Own.php';
            $consumer = $dir . '/Consumer.php';
            file_put_contents($source, <<<'PHP'
                <?php
                namespace Milpa\Fixture;
                final class Contract {
                    private int $state = 1;
                    private function __construct() {}
                    private function reset(): void {}
                    public function execute(): void {}
                }
                PHP);
            $calls = <<<'PHP'
                <?php
                namespace Milpa\Fixture\Tests;
                use Milpa\Fixture\Contract;
                function inspect(Contract $object): void {
                    new \ReflectionMethod(Contract::class, 'reset');
                    new \ReflectionProperty($object, 'state');
                    new \ReflectionMethod($object, 'execute');
                    (new \ReflectionClass($object))->getAttributes();
                    (new \ReflectionClass(Contract::class))->getConstructor();
                    (new \ReflectionClass(Contract::class))->newInstanceWithoutConstructor();
                }
                PHP;
            file_put_contents($own, $calls);
            file_put_contents($consumer, str_replace('function inspect', 'function consumer', $calls));

            // Both callers share a namespace. Only one belongs to the Composer package.
            foreach ([false, true] as $enabled) {
                $config = $dir . '/phpstan.neon';
                $include = $enabled ? "includes:\n    - {$root}/extension.neon\n" : '';
                file_put_contents($config, $include . "parameters:\n    level: 0\n    scanFiles:\n        - {$source}\n");
                $cmd = [\PHP_BINARY, $root . '/vendor/bin/phpstan', 'analyse', '--no-progress', '--error-format=json', '-c', $config, $own, $consumer];
                $out = [];
                exec(implode(' ', array_map('escapeshellarg', $cmd)) . ' 2>' . escapeshellarg($dir . '/stderr'), $out, $code);
                self::assertSame($enabled ? 1 : 0, $code, implode("\n", $out) . file_get_contents($dir . '/stderr'));
                $report = json_decode(implode("\n", $out), true, flags: JSON_THROW_ON_ERROR);
                self::assertSame([], $report['errors']);
                self::assertSame($enabled ? [$consumer] : [], array_keys($report['files']));
                if ($enabled) {
                    $messages = $report['files'][$consumer]['messages'];
                    self::assertSame([5, 6, 9, 10], array_column($messages, 'line'));
                    foreach ($messages as $error) {
                        self::assertSame('milpa.boundary.vendorInternalReflection', $error['identifier']);
                        self::assertFalse($error['ignorable']);
                    }
                }
            }
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
