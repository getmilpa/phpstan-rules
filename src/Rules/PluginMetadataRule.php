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
use Milpa\PhpStan\Diagnostics;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\AttributeReflection;
use PHPStan\Rules\Rule;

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

        $label = $class->getDisplayName();
        $metadata = AttributeInspector::findOnClass($class, PluginMetadata::class);
        if ($metadata === null) {
            return Diagnostics::at($node->getOriginalNode(), ['milpa.plugin.missingMetadata', "Milpa plugin {$label} must declare #[PluginMetadata(...)]."]);
        }

        $type = AttributeInspector::constantString($metadata, 'type');

        return Diagnostics::at(
            $node->getOriginalNode(),
            self::emptyField($metadata, $label, 'version'),
            self::emptyField($metadata, $label, 'name'),
            $type !== null && !\in_array($type, self::SANCTIONED_TYPES, true)
                ? [
                    'milpa.plugin.invalidType',
                    "Milpa #[PluginMetadata] type \"{$type}\" on {$label} must be one of: " . implode(', ', self::SANCTIONED_TYPES) . '.',
                ]
                : null,
        );
    }

    /** @return array{non-empty-string, string}|null */
    private static function emptyField(AttributeReflection $metadata, string $label, string $field): ?array
    {
        $value = AttributeInspector::constantString($metadata, $field);

        return $value !== null && trim($value) === ''
            ? ['milpa.plugin.emptyMetadataField', "Milpa #[PluginMetadata] on {$label} must declare a non-empty {$field}."]
            : null;
    }
}
