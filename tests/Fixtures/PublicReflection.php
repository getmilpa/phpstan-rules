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

namespace Milpa\PhpStan\Tests\Fixtures;

use Milpa\PhpStan\Rules\NoVendorInternalReflectionRule;
use Milpa\Sibling\Endpoint;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/** @param list<string> $args */
function allowed(Endpoint $remote, Local $own, string $unknown, array $args): void
{
    new ReflectionMethod($own, 'update');
    new ReflectionProperty(Local::class, 'counter');
    new ReflectionMethod(NoVendorInternalReflectionRule::class, 'external');
    ReflectionMethod::createFromMethodName(Local::class . '::update');
    (new ReflectionClass($remote))->getMethod(...);
    new ReflectionProperty(\DateInterval::class, 'days');
    new ReflectionMethod(\PHPUnit\Framework\TestCase::class, 'setUp');
    new ReflectionProperty($remote, 'name');
    new ReflectionMethod(Endpoint::class, 'execute');
    (new ReflectionClass(Endpoint::class))->getAttributes();
    (new ReflectionClass($remote))->getMethod('execute')->getAttributes();
    new ReflectionMethod($remote, $unknown);
    new ReflectionMethod($remote, 'doesNotExist');
    new ReflectionMethod(...$args);
    new ReflectionMethod('unresolved');
    new ReflectionMethod('Missing::command');
    new ReflectionProperty('Unknown', 'counter');
    (new ReflectionClass(Local::class))->getConstructor();
    (new ReflectionClass(Local::class))->newInstanceWithoutConstructor();
    (new ReflectionClass(Endpoint::class))->getConstructor()?->getAttributes();
    (new ReflectionClass(Endpoint::class))->newInstanceWithoutConstructor();
    $product = new ReflectionClass(\Milpa\Sibling\FactoryProduct::class);
    $product->getAttributes();
    $product->getConstructor(...);
    $product->newInstanceWithoutConstructor(...);
}
