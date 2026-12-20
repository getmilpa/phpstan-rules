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

use Milpa\Http\Routing\Route;
use Milpa\PhpStan\AttributeInspector;
use Milpa\PhpStan\Diagnostics;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\AttributeReflection;
use PHPStan\Rules\Rule;

/**
 * Enforces statically that every `#[Route]` attribute targets a public non-static non-magic
 * controller method and declares a path starting with `/`.
 *
 * @implements Rule<InClassMethodNode>
 */
final readonly class RouteMethodRule implements Rule
{
    /**
     * Target AST node type analyzed by this rule.
     */
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    /**
     * Analyzes class methods carrying `#[Route]` attributes.
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $method = $node->getMethodReflection();
        $routes = AttributeInspector::findAllOnMethod($method, Route::class);
        if ($routes === []) {
            return [];
        }

        $label = $node->getClassReflection()->getDisplayName() . '::' . $method->getName() . '()';
        $invalidHandler = !$method->isPublic() || $method->isStatic() || str_starts_with($method->getName(), '__');

        return Diagnostics::at(
            $node->getOriginalNode(),
            $invalidHandler ? ['milpa.route.invalidHandlerMethod', "Milpa #[Route] handler {$label} must be a public, non-static, non-magic method."] : null,
            ...array_map(static function (AttributeReflection $route) use ($label): ?array {
                $path = AttributeInspector::constantString($route, 'path');

                return $path !== null && !str_starts_with($path, '/')
                    ? ['milpa.route.invalidPath', "Milpa #[Route] path \"{$path}\" on {$label} must start with \"/\"."]
                    : null;
            }, $routes),
        );
    }
}
