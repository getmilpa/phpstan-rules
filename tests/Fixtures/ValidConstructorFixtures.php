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

namespace Milpa\PhpStan\Tests\Fixtures\Valid;

use Milpa\AppRuntime\Operations\DryRunOperation;
use Milpa\Command\Effect\Authority as Access;
use Milpa\Command\Effect\EffectProfile as Profile;
use Milpa\Command\Effect\Externality;
use Milpa\Command\Effect\Mutation as Change;
use Milpa\Command\Effect\Reversibility;
use Milpa\Command\Effect\Subject as ObjectType;
use Milpa\Command\Operation as Action;

throw new \LogicException('Analysis must never run this fixture.');

function constructors(string $dynamic, array $spread, bool $writes, callable $handler, Profile $profile): void
{
    new Action('test:read', 'Read', $handler, effects: Profile::readOnly());
    new Action(
        name: 'test:edit',
        description: 'Scoped',
        handler: $handler,
        mutating: true,
        scopes: ['edit'],
        effects: new Profile(
            Change::Persistent,
            Externality::None,
            Reversibility::Compensatable,
            Access::WriteAsUser,
            [],
            ObjectType::Data,
        ),
    );
    new Action(
        'test:edit',
        'Confirmed',
        $handler,
        null,
        true,
        true,
        [],
        null,
        null,
        null,
        null,
        null,
        null,
        new Profile(
            Change::Persistent,
            Externality::None,
            Reversibility::Compensatable,
            Access::WriteAsUser,
            [],
            ObjectType::Data,
        ),
    );
    new Action(
        'test:edit',
        'Permission',
        $handler,
        mutating: true,
        permission: 'edit',
        effects: new Profile(
            Change::Ephemeral,
            Externality::None,
            Reversibility::Compensatable,
            Access::WriteAsUser,
            [],
            ObjectType::Configuration,
        ),
    );
    new DryRunOperation(
        'test:deploy',
        'Derived confirmation',
        $handler,
        mutating: true,
        effects: new Profile(
            subject: ObjectType::Executable,
            authority: Access::Privileged,
            reversibility: Reversibility::ManualRecovery,
            externality: Externality::None,
            mutation: Change::Persistent,
        ),
    );
    new \Milpa\Command\Operation(
        'test:multi:part',
        'Full name',
        $handler,
        effects: new \Milpa\Command\Effect\EffectProfile(
            Change::None,
            Externality::None,
            Reversibility::NotApplicable,
            Access::Read,
            [],
            ObjectType::None,
        ),
    );

    // These expressions test abstention. Their runtime types are outside this rule.
    new Action($dynamic, $dynamic, $handler, mutating: $writes, effects: $profile);
    new Action(...$spread);
    new Action(...$spread, mutating: true);
    new Action('test:dynamic', 'Unknown spread', $handler, scopes: [...$spread], permission: 'edit');
    new Action('test:dynamic', 'Opaque profile', $handler, mutating: true, effects: $profile);
    new Profile(...$spread);
    new Profile(...$spread, authority: Access::Privileged);
    new Action('test:dynamic', 'Callable', $handler, mutating: true, effects: Profile::readOnly(...));
    new Action('test:dynamic', 'Factory', $handler, mutating: true, effects: Factory::readOnly());
    new Operation('Bad', '', $handler, mutating: true);
    new EffectProfile();
    new $dynamic();
    new class () {
    };
    $text = 'eval("ignored")';
}
