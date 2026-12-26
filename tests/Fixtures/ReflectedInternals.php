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

use Milpa\Sibling\Assembly;
use Milpa\Sibling\Endpoint as Remote;
use Milpa\Sibling\Internal\Queue;
use ReflectionMethod as Inspect;
use ReflectionProperty;

/** @param class-string<Remote> $class */
function consumer(Remote $remote, string $class, bool $switch): void
{
    new Inspect(Remote::class, 'reset');
    new ReflectionProperty($remote, 'state');
    new \ReflectionMethod(method: 'stage', objectOrMethod: $remote);
    new ReflectionProperty(property: 'count', class: $class);
    new Inspect(LocalChild::class, 'stage');
    new Inspect(Remote::class . '::reset');
    Inspect::createFromMethodName(Remote::class . '::stage');
    new Inspect($remote, 'debug');
    new ReflectionProperty($remote, 'detail');
    new Inspect(Assembly::class, 'build');
    new ReflectionProperty(Queue::class, 'size');
    $reflector = new \ReflectionClass($remote);
    $reflector->getMethod('reset');
    $reflector->getProperty('state');
    $reflector->getStaticPropertyValue('count');
    $reflector->setStaticPropertyValue('count', 10);
    $method = $switch ? 'execute' : 'stage';
    new Inspect($remote, $method);
    new ReflectionProperty('Milpa\\Sibling\\Endpoint', 'state');
    new Inspect(...[$remote, 'reset']);
    new ReflectionProperty(...['property' => 'state', 'class' => $remote]);
    $constructor = Inspect::class;
    new $constructor($remote, 'stage');
    (new \ReflectionObject($remote))->getProperty('state');
    $product = new \ReflectionClass(\Milpa\Sibling\FactoryProduct::class);
    $product->getConstructor();
    $product->newInstanceWithoutConstructor();
}
