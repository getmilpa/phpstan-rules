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

use Milpa\Command\Declaration\Mutates;
use Milpa\Command\Declaration\Needs;
use Milpa\Command\Declaration\Operation;
use Milpa\Command\Declaration\Reads;
use Milpa\Command\Effect\Mutation;

#[Operation(name: 'beta:unscoped', description: 'Mutates without Needs.')]
#[Mutates(Mutation::Persistent)]
final class BrokenUnscopedMutationOperation
{
    /** @return array<string, mixed> */
    public function run(): array
    {
        return ['ok' => true];
    }
}

#[Operation(name: 'beta:both-auth', description: 'Declares scopes and permission simultaneously.')]
#[Mutates(Mutation::Persistent)]
#[Needs(scopes: ['beta:write'], permission: 'beta.item:write')]
final class BrokenBothScopesAndPermissionOperation
{
    /** @return array<string, mixed> */
    public function run(): array
    {
        return ['ok' => true];
    }
}

#[Operation(name: 'beta:blank-scope', description: 'Contains a blank scope entry.')]
#[Reads]
#[Needs(scopes: ['   '])]
final class BrokenBlankScopeOperation
{
    /** @return array<string, mixed> */
    public function run(): array
    {
        return ['ok' => true];
    }
}

#[Operation(name: 'beta:no-run', description: 'Missing run() method.')]
#[Reads]
final class BrokenMissingRunOperation
{
}

#[Operation(name: 'beta:private-run', description: 'Non-public run() method.')]
#[Reads]
final class BrokenPrivateRunOperation
{
    /** @return array<string, mixed> */
    private function run(): array
    {
        return ['ok' => true];
    }
}

#[Operation(name: 'beta:static-run', description: 'Static run() method.')]
#[Reads]
final class BrokenStaticRunOperation
{
    /** @return array<string, mixed> */
    public static function run(): array
    {
        return ['ok' => true];
    }
}

#[Operation(name: 'beta:abstract', description: 'Abstract base operation.')]
#[Reads]
abstract class AbstractOperationBase
{
}
