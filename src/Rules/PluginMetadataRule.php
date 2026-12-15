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

namespace Milpa\PhpStan\Rules;

use Milpa\Attributes\PluginMetadata;
use Milpa\Interfaces\Plugin\PluginInterface;
use Milpa\PhpStan\AttributeInspector;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Enforces statically that every concrete {@see PluginInterface} implementation declares a valid
 * `#[PluginMetadata]` attribute with non-empty `name`/`version` and a sanctioned `type`
 * (`Web`, `CLI`, `Service`, or `Mixed`).
 *
 * @implements Rule<InClassNode>
 */
final readonly class PluginMetadataRule implements Rule
{
    /** @var list<string> */
    private const SANCTIONED_TYPES = ['Web', 'CLI', 'Service', 'Mixed'];

    /**
     * Target AST node type analyzed by this rule.
     */
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * Analyzes concrete {@see PluginInterface} classes for complete `#[PluginMetadata]`.
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        if ($class->isAbstract() || $class->isInterface() || !$class->implementsInterface(PluginInterface::class)) {
            return [];
        }

        $line = $node->getOriginalNode()->getStartLine();
        $metadata = AttributeInspector::findOnClass($class, PluginMetadata::class);
        if ($metadata === null) {
            return [
                RuleErrorBuilder::message(\sprintf(
                    'Milpa plugin %s must declare #[PluginMetadata(...)].',
                    $class->getDisplayName(),
                ))
                    ->identifier('milpa.plugin.missingMetadata')
                    ->line($line)
                    ->build(),
            ];
        }

        $errors = [];

        $version = AttributeInspector::constantString($metadata, 'version');
        if ($version !== null && trim($version) === '') {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[PluginMetadata] on %s must declare a non-empty version.',
                $class->getDisplayName(),
            ))
                ->identifier('milpa.plugin.emptyMetadataField')
                ->line($line)
                ->build();
        }

        $name = AttributeInspector::constantString($metadata, 'name');
        if ($name !== null && trim($name) === '') {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[PluginMetadata] on %s must declare a non-empty name.',
                $class->getDisplayName(),
            ))
                ->identifier('milpa.plugin.emptyMetadataField')
                ->line($line)
                ->build();
        }

        $type = AttributeInspector::constantString($metadata, 'type');
        if ($type !== null && !\in_array($type, self::SANCTIONED_TYPES, true)) {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[PluginMetadata] type "%s" on %s must be one of: %s.',
                $type,
                $class->getDisplayName(),
                implode(', ', self::SANCTIONED_TYPES),
            ))
                ->identifier('milpa.plugin.invalidType')
                ->line($line)
                ->build();
        }

        return $errors;
    }
}
