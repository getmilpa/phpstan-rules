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

use Milpa\Attributes\PluginMetadata;
use Milpa\Http\Routing\Route;

#[PluginMetadata(
    version: '0.1.0',
    author: 'TeamX Agency',
    site: 'https://milpa.dev',
    name: 'ValidPlugin',
    type: 'Mixed',
)]
final class ValidFixturePlugin extends AbstractFixturePlugin
{
}

final class BrokenMissingMetadataPlugin extends AbstractFixturePlugin
{
}

#[PluginMetadata(
    version: ' ',
    author: 'TeamX Agency',
    site: 'https://milpa.dev',
    name: '',
    type: 'InvalidKind',
)]
final class BrokenInvalidMetadataPlugin extends AbstractFixturePlugin
{
}

final class FixtureController
{
    #[Route('/healthy')]
    public function validAction(): void
    {
    }

    #[Route('missing-slash')]
    public function badPathAction(): void
    {
    }

    #[Route('/private-handler')]
    private function privateAction(): void
    {
    }

    #[Route('/static-handler')]
    public static function staticAction(): void
    {
    }

    #[Route('/magic-handler')]
    public function __invoke(): void
    {
    }

    public function plainHelper(): void
    {
    }
}
