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
        foreach ($class->getAttributes() as $attribute) {
            if ($attribute->getName() === $attributeClass) {
                return $attribute;
            }
        }

        return null;
    }

    /**
     * Finds all attributes of class `$attributeClass` declared on `$method`.
     *
     * @return list<AttributeReflection>
     */
    public static function findAllOnMethod(ExtendedMethodReflection $method, string $attributeClass): array
    {
        $found = [];
        foreach ($method->getAttributes() as $attribute) {
            if ($attribute->getName() === $attributeClass) {
                $found[] = $attribute;
            }
        }

        return $found;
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
        $type = self::argumentType($attribute, $name);
        if ($type === null) {
            return null;
        }
        $strings = $type->getConstantStrings();

        return \count($strings) === 1 ? $strings[0]->getValue() : null;
    }

    /**
     * Extracts a statically known list of constant strings from an array argument, or `null` when absent.
     *
     * @return list<string>|null
     */
    public static function constantStringList(AttributeReflection $attribute, string $name): ?array
    {
        $type = self::argumentType($attribute, $name);
        if ($type === null) {
            return null;
        }
        $arrays = $type->getConstantArrays();
        if (\count($arrays) !== 1) {
            return null;
        }

        $values = [];
        foreach ($arrays[0]->getValueTypes() as $valueType) {
            $strings = $valueType->getConstantStrings();
            if (\count($strings) === 1) {
                $values[] = $strings[0]->getValue();
            }
        }

        return $values;
    }

    /**
     * Extracts the enum case name (e.g. `'None'`, `'Persistent'`) when the argument is a constant enum case.
     */
    public static function enumCaseName(AttributeReflection $attribute, string $name): ?string
    {
        $type = self::argumentType($attribute, $name);
        if ($type === null) {
            return null;
        }
        $cases = $type->getEnumCases();

        return \count($cases) === 1 ? $cases[0]->getEnumCaseName() : null;
    }
}
