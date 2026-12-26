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

use Milpa\Sibling\Endpoint;

final class LocalChild extends Endpoint
{
}

final class Local
{
    private int $counter = 0;

    private function __construct()
    {
    }

    private function update(): void
    {
    }
}
