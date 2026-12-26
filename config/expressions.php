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

use Milpa\PhpStan\Rules\ExpressionRule;
use Milpa\PhpStan\Rules\NoVendorInternalReflectionRule;

return [
    'services' => [
        [
            'class' => ExpressionRule::class,
            'arguments' => ['strict' => '%milpaStrictConstructors%'],
            'tags' => ['phpstan.rules.rule'],
        ],
        [
            'class' => NoVendorInternalReflectionRule::class,
            'tags' => ['phpstan.rules.rule'],
        ],
    ],
];
