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
use Milpa\Command\Effect\Authority;
use Milpa\Command\Effect\Externality;
use Milpa\Command\Effect\Mutation;
use Milpa\Command\Effect\Reversibility;
use Milpa\Command\Effect\Subject;

#[Operation(name: 'alpha:read', description: 'Valid read-only operation.')]
#[Reads]
#[Needs(scopes: ['alpha:read'])]
final class ValidReadOperation
{
    /** @return array<string, mixed> */
    public function run(): array
    {
        return ['ok' => true];
    }
}

#[Operation(name: 'alpha:write', description: 'Valid mutating operation with permission.')]
#[Mutates(Mutation::Persistent, Externality::None, Reversibility::Compensatable, Authority::WriteAsUser, Subject::Data)]
#[Needs(permission: 'alpha.records:write')]
final class ValidMutateOperation
{
    /** @return array<string, mixed> */
    public function run(): array
    {
        return ['ok' => true];
    }
}

#[Operation('BadName', '')]
final class BrokenMissingEffectAndBadNameOperation
{
    /** @return array<string, mixed> */
    public function run(): array
    {
        return ['ok' => true];
    }
}

#[Operation(name: 'alpha:both', description: 'Declares both Reads and Mutates.')]
#[Reads]
#[Mutates(Mutation::Persistent)]
#[Needs(scopes: ['alpha:write'])]
final class BrokenAmbiguousEffectOperation
{
    /** @return array<string, mixed> */
    public function run(): array
    {
        return ['ok' => true];
    }
}

#[Operation(name: 'alpha:contradict', description: 'Declares Mutates with Mutation::None.')]
#[Mutates(Mutation::None)]
#[Needs(scopes: ['alpha:write'])]
final class BrokenContradictoryEffectOperation
{
    /** @return array<string, mixed> */
    public function run(): array
    {
        return ['ok' => true];
    }
}

final class NotAnOperationClass
{
    public function helper(): void
    {
    }
}
