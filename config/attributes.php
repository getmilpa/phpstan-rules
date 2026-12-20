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

use Milpa\PhpStan\Rules\OperationAuthorityRule;
use Milpa\PhpStan\Rules\OperationEffectProfileRule;
use Milpa\PhpStan\Rules\OperationRunMethodRule;
use Milpa\PhpStan\Rules\PluginMetadataRule;
use Milpa\PhpStan\Rules\RouteMethodRule;

return [
    'services' => [
        ['class' => OperationEffectProfileRule::class, 'tags' => ['phpstan.rules.rule']],
        ['class' => OperationAuthorityRule::class, 'tags' => ['phpstan.rules.rule']],
        ['class' => OperationRunMethodRule::class, 'tags' => ['phpstan.rules.rule']],
        ['class' => PluginMetadataRule::class, 'tags' => ['phpstan.rules.rule']],
        ['class' => RouteMethodRule::class, 'tags' => ['phpstan.rules.rule']],
    ],
];
