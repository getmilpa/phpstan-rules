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

use PHPStan\Reflection\AttributeReflection;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Type\Type;

/**
 * Pure static inspection helpers over PHPStan's {@see AttributeReflection} metadata — extracts
 * declared attribute arguments (strings, string lists, enum cases) without booting or instantiating
 * any application code.
 */
final class AttributeInspector
{
    private function __construct()
    {
    }

    /**
     * Finds the first attribute of class `$attributeClass` on `$class`, or `null` if absent.
     */
    public static function findOnClass(ClassReflection $class, string $attributeClass): ?AttributeReflection
    {
        return self::matching($class, $attributeClass)[0] ?? null;
    }

    /**
     * Finds all attributes of class `$attributeClass` declared on `$method`.
     *
     * @return list<AttributeReflection>
     */
    public static function findAllOnMethod(ExtendedMethodReflection $method, string $attributeClass): array
    {
        return self::matching($method, $attributeClass);
    }

    /** @return list<AttributeReflection> */
    private static function matching(ClassReflection|ExtendedMethodReflection $source, string $name): array
    {
        return array_values(array_filter(
            $source->getAttributes(),
            static fn (AttributeReflection $attribute): bool => $attribute->getName() === $name,
        ));
    }

    /**
     * Resolves an attribute argument's static {@see Type} by parameter `$name`.
     */
    public static function argumentType(AttributeReflection $attribute, string $name): ?Type
    {
        return $attribute->getArgumentTypes()[$name] ?? null;
    }

    /**
     * Extracts a statically known constant string argument, or `null` if omitted or non-constant.
     */
    public static function constantString(AttributeReflection $attribute, string $name): ?string
    {
        return self::singleString(self::argumentType($attribute, $name));
    }

    private static function singleString(?Type $type): ?string
    {
        $strings = $type?->getConstantStrings() ?? [];

        return \count($strings) === 1 ? $strings[0]->getValue() : null;
    }

    /**
     * Extracts a statically known list of constant strings from an array argument, or `null` when absent.
     *
     * @return list<string>|null
     */
    public static function constantStringList(AttributeReflection $attribute, string $name): ?array
    {
        $arrays = self::argumentType($attribute, $name)?->getConstantArrays() ?? [];

        return \count($arrays) === 1
            ? array_values(array_filter(array_map(self::singleString(...), $arrays[0]->getValueTypes()), \is_string(...)))
            : null;
    }

    /**
     * Extracts the enum case name (e.g. `'None'`, `'Persistent'`) when the argument is a constant enum case.
     */
    public static function enumCaseName(AttributeReflection $attribute, string $name): ?string
    {
        $cases = self::argumentType($attribute, $name)?->getEnumCases() ?? [];

        return \count($cases) === 1 ? $cases[0]->getEnumCaseName() : null;
    }
}
