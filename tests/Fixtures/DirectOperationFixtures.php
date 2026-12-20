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

use Milpa\AppRuntime\Operations\DryRunOperation as Preview;
use Milpa\Command\Effect\Authority;
use Milpa\Command\Effect\EffectProfile as Profile;
use Milpa\Command\Effect\Externality;
use Milpa\Command\Effect\Mutation as Change;
use Milpa\Command\Effect\Reversibility;
use Milpa\Command\Effect\Subject;
use Milpa\Command\Operation as Action;

throw new \LogicException('An analyzer must never load the application fixture.');

function constructors(string $dynamic, array $spread, bool $writes, callable $handler): void
{
    new Action('Bad', '   ', $handler);
    new Action('test:read', 'Read', $handler, null, true, false, ['test'], null, null, null, null, null, null, Profile::readOnly());
    new Preview(
        effects: new Profile(Change::None, Externality::None, Reversibility::NotApplicable, Authority::Read, [], Subject::None),
        mutating: true,
        name: 'test:preview',
        handler: $handler,
        description: 'Preview',
        scopes: ['test'],
    );
    new Action('test:both', 'Both', $handler, scopes: ['edit'], permission: 'edit');
    new Action('test:blank', 'Blank scope', $handler, scopes: [' ']);
    new Action('test:blank', 'Blank permission', $handler, permission: '');
    new \Milpa\Command\Operation('test:end:', 'Malformed', $handler);

    new Action('simple', 'Legacy', $handler);
    new Action('old.name', 'Legacy', $handler);
    new Profile();
    new Profile(
        Change::Persistent,
        Externality::Unknown,
        Reversibility::Compensatable,
        Authority::WriteAsUser,
        [],
        Subject::Configuration,
    );
    new Action('test:missing', 'Missing profile', $handler, mutating: true);
    new Action('test:null', 'Null profile', $handler, mutating: true, effects: null);
    new Action(
        'test:write',
        'Without a guard',
        $handler,
        mutating: true,
        effects: new Profile(
            Change::Persistent,
            Externality::None,
            Reversibility::Compensatable,
            Authority::WriteAsUser,
            [],
            Subject::Data,
        ),
    );
    new Preview(
        'test:preview',
        'Dry-run producer',
        $handler,
        mutating: true,
        effects: new Profile(
            mutation: Change::Persistent,
            externality: Externality::None,
            reversibility: Reversibility::Compensatable,
            authority: Authority::Privileged,
            subject: Subject::Configuration,
        ),
    );

    new Profile(...$spread, mutation: Change::Unknown);
    new Profile(mutation: Change::Persistent, authority: Authority::Privileged);
    new Action('test:read', 'Read', $handler, mutating: true, effects: Profile::READONLY());

    eval('return true;');
}
