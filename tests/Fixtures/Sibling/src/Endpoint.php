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

namespace Milpa\Sibling;

class Endpoint
{
    private string $state = 'idle';
    protected static int $count = 0;
    public string $name = 'publish';

    /** @internal */
    public bool $detail = false;

    public function __construct()
    {
    }

    private function reset(): void
    {
    }

    protected function stage(): void
    {
    }

    /** @internal */
    public function debug(): void
    {
    }

    public function execute(): void
    {
    }
}

final class FactoryProduct
{
    private function __construct()
    {
    }
}

/** @internal */
final class Assembly
{
    public function build(): void
    {
    }
}

namespace Milpa\Sibling\Internal;

final class Queue
{
    public int $size = 0;
}
