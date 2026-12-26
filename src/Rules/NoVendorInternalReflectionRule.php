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

namespace Milpa\PhpStan\Rules;

use Milpa\PhpStan\ReflectedMember;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Keep consumers on the published API of other Milpa packages, including in tests.
 *
 * @implements Rule<Expr>
 */
final readonly class NoVendorInternalReflectionRule implements Rule
{
    /** Inspect constructor calls and named lookups on class reflectors. */
    public function getNodeType(): string
    {
        return Expr::class;
    }

    /** Reject a proven dependency on another package's implementation at its call site. */
    public function processNode(Node $node, Scope $scope): array
    {
        foreach (ReflectedMember::at($node, $scope) as $target) {
            $owner = $target->internalOwner();
            if ($owner === null || !self::external($owner, $scope)) {
                continue;
            }

            $symbol = $owner->getName() . '::' . ($target->method ? $target->name . '()' : '$' . $target->name);

            return [RuleErrorBuilder::message("Cannot reflect on {$symbol} across Milpa packages. Use the package's public contract.")
                ->identifier('milpa.boundary.vendorInternalReflection')
                ->line($node->getStartLine())
                ->nonIgnorable()
                ->build()];
        }

        return [];
    }

    private static function external(ClassReflection $owner, Scope $scope): bool
    {
        $file = str_replace('\\', '/', (string) $owner->getFileName());
        $caller = str_replace('\\', '/', $scope->getFile());

        // Composer dist installs are authoritative even if the caller imports the vendor namespace.
        if (preg_match('~^(.*/vendor/milpa/[^/]+/)~i', $file, $match)) {
            return !str_starts_with($caller, $match[1]);
        }
        if (!str_starts_with(strtolower($owner->getName()), 'milpa\\') || $file === $caller) {
            return false;
        }

        // Composer path installs can resolve to a sibling checkout. Use PHPStan's source paths
        // without loading a manifest, executing the autoloader or booting a kernel.
        if (preg_match('~^(.+/)src/~', $file, $match)) {
            return !str_starts_with($caller, $match[1]);
        }

        $namespace = explode('\\', $owner->getName());
        $package = $namespace[0] . '\\' . $namespace[1] . '\\';

        return !str_starts_with(strtolower($scope->getNamespace() . '\\'), strtolower($package));
    }
}
