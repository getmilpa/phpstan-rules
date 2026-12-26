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

namespace Milpa\PhpStan;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/** A method or property selected by a statically known reflection argument. */
final readonly class ReflectedMember
{
    private function __construct(
        private ClassReflection $class,
        public string $name,
        public bool $method,
    ) {
    }

    /**
     * Resolve names and aliases with the analyser. Unknown dynamic targets remain unclassified.
     *
     * @return iterable<self>
     */
    public static function at(Expr $node, Scope $scope): iterable
    {
        if (($node instanceof MethodCall || $node instanceof NullsafeMethodCall) && $node->name instanceof Identifier) {
            $lookup = strtolower($node->name->toString());
            if (($lookup === 'getconstructor' || $lookup === 'newinstancewithoutconstructor') && !$node->isFirstClassCallable()) {
                // Both operations target the same constructor. Let internalOwner decide its visibility.
                yield from self::named(self::reflectedType($node->var, $scope), new ConstantStringType('__construct'), true);

                return;
            }
            if (!in_array($lookup, ['getmethod', 'getproperty', 'getstaticpropertyvalue', 'setstaticpropertyvalue'], true)) {
                return;
            }
            $args = self::arguments($node, $scope);
            $member = $args['name'] ?? $args[0] ?? null;
            if ($member !== null) {
                $object = self::reflectedType($node->var, $scope);
                yield from self::named($object, $member, $lookup === 'getmethod');
            }

            return;
        }

        if ($node instanceof StaticCall && $node->class instanceof Name
            && $node->name instanceof Identifier && strtolower($node->name->toString()) === 'createfrommethodname'
            && strcasecmp($scope->resolveName($node->class), \ReflectionMethod::class) === 0) {
            $args = self::arguments($node, $scope);
            $name = $args['method'] ?? $args[0] ?? null;
            if ($name !== null) {
                yield from self::qualified($name);
            }

            return;
        }

        if (!$node instanceof New_) {
            return;
        }

        $constructors = $node->class instanceof Name
            ? [$scope->resolveName($node->class)] : $scope->getType($node)->getObjectClassNames();
        foreach ($constructors as $constructor) {
            if (!in_array(strtolower($constructor), ['reflectionmethod', 'reflectionproperty'], true)) {
                continue;
            }
            $method = strcasecmp($constructor, \ReflectionMethod::class) === 0;
            $args = self::arguments($node, $scope);
            $object = $args[0] ?? $args['objectOrMethod'] ?? $args['objectOrClass'] ?? $args['class'] ?? null;
            $member = $args[1] ?? $args[$method ? 'method' : 'property'] ?? null;
            if ($object !== null && $member !== null) {
                yield from self::named($object->getObjectTypeOrClassStringObjectType(), $member, $method);
            } elseif ($method && $object !== null) {
                yield from self::qualified($object);
            }
        }
    }

    /** Return the declaring class even when a consumer reflects on an inherited member. */
    public function internalOwner(): ?ClassReflection
    {
        if ($this->method && $this->class->hasNativeMethod($this->name)) {
            $member = $this->class->getNativeMethod($this->name);
        } elseif (!$this->method && $this->class->hasNativeProperty($this->name)) {
            $member = $this->class->getNativeProperty($this->name);
        } else {
            return null;
        }

        $owner = $member->getDeclaringClass();
        if (!$member->isPublic() || $member->isInternal()->yes() || $owner->isInternal()
            || str_contains(strtolower($owner->getName()), '\\internal\\')) {
            return $owner;
        }

        return null;
    }

    private static function reflectedType(Expr $reflector, Scope $scope): Type
    {
        // PHPStan 2.1.0 does not retain the generic type of a freshly constructed ReflectionObject.
        if ($reflector instanceof New_ && $reflector->class instanceof Name
            && strcasecmp($scope->resolveName($reflector->class), \ReflectionObject::class) === 0) {
            $args = self::arguments($reflector, $scope);
            $object = $args['object'] ?? $args[0] ?? null;
            if ($object !== null) {
                return $object;
            }
        }

        return $scope->getType($reflector)->getTemplateType(\ReflectionClass::class, 'T');
    }

    /** @return array<int|string, Type> */
    private static function arguments(CallLike $call, Scope $scope): array
    {
        if ($call->isFirstClassCallable()) {
            return [];
        }

        $args = [];
        foreach ($call->getArgs() as $arg) {
            $value = $scope->getType($arg->value);
            if (!$arg->unpack) {
                $args[$arg->name?->toString() ?? count($args)] = $value;
                continue;
            }
            $arrays = $value->getConstantArrays();
            if (count($arrays) !== 1) {
                return [];
            }
            foreach ($arrays[0]->getKeyTypes() as $index => $key) {
                $name = $key->getValue();
                $args[is_string($name) ? $name : count($args)] = $arrays[0]->getValueTypes()[$index];
            }
        }

        return $args;
    }

    /** @return iterable<self> */
    private static function named(Type $object, Type $member, bool $method): iterable
    {
        foreach ($object->getObjectClassReflections() as $class) {
            foreach ($member->getConstantStrings() as $name) {
                yield new self($class, $name->getValue(), $method);
            }
        }
    }

    /** @return iterable<self> */
    private static function qualified(Type $qualified): iterable
    {
        foreach ($qualified->getConstantStrings() as $value) {
            $parts = explode('::', $value->getValue(), 2);
            if (count($parts) === 2) {
                foreach ((new ObjectType(ltrim($parts[0], '\\')))->getObjectClassReflections() as $class) {
                    yield new self($class, $parts[1], true);
                }
            }
        }
    }
}
