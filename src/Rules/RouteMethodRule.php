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
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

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

        $errors = [];
        $line = $node->getOriginalNode()->getStartLine();
        $label = $node->getClassReflection()->getDisplayName() . '::' . $method->getName() . '()';

        if (!$method->isPublic() || $method->isStatic() || str_starts_with($method->getName(), '__')) {
            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Milpa #[Route] handler %s must be a public, non-static, non-magic method.',
                $label,
            ))
                ->identifier('milpa.route.invalidHandlerMethod')
                ->line($line)
                ->build();
        }

        foreach ($routes as $route) {
            $path = AttributeInspector::constantString($route, 'path');
            if ($path !== null && !str_starts_with($path, '/')) {
                $errors[] = RuleErrorBuilder::message(\sprintf(
                    'Milpa #[Route] path "%s" on %s must start with "/".',
                    $path,
                    $label,
                ))
                    ->identifier('milpa.route.invalidPath')
                    ->line($line)
                    ->build();
            }
        }

        return $errors;
    }
}
