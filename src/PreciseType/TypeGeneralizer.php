<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\PreciseType;

use PHPStan\Type\{
    Accessory\AccessoryArrayListType,
    Accessory\AccessoryNonEmptyStringType,
    Accessory\AccessoryNumericStringType,
    Accessory\NonEmptyArrayType,
    ArrayType,
    BooleanType,
    Constant\ConstantArrayType,
    Constant\ConstantBooleanType,
    Constant\ConstantFloatType,
    Constant\ConstantIntegerType,
    Constant\ConstantStringType,
    Enum\EnumCaseObjectType,
    FloatType,
    IntegerType,
    IntersectionType,
    MixedType,
    ObjectType,
    StringType,
    Type,
    TypeCombinator,
    TypeTraverser,
};

/** Keeps what a developer would write: no literal value, and only the refinements of RefinementEnum. */
final readonly class TypeGeneralizer
{
    /** @var list<string> */
    private const array MOCK_INTERFACES = [
        'PHPUnit\Framework\MockObject\MockObject',
        'PHPUnit\Framework\MockObject\Stub',
    ];

    public function generalize(Type $type): Type
    {
        $generalizedType = TypeTraverser::map($type, $this->generalizeType(...));

        // The union of several array shapes can be an array whose keys are literals.
        return TypeTraverser::map($generalizedType, $this->generalizeType(...));
    }

    /** A Dog&MockObject given by a test is a Dog. */
    public function removeMocks(Type $type): Type
    {
        return TypeTraverser::map(
            $type,
            static fn (Type $type, callable $traverse): Type => $type instanceof IntersectionType
                && $type->isObject()->yes()
                    ? TypeCombinator::intersect(
                        ...array_filter(
                            $type->getTypes(),
                            static fn (Type $type): bool => array_intersect(
                                $type->getObjectClassNames(),
                                self::MOCK_INTERFACES
                            ) === []
                        )
                    )
                    : $traverse($type)
        );
    }

    /** @param callable(Type): Type $traverse */
    private function generalizeType(Type $type, callable $traverse): Type
    {
        return match (true) {
            $type instanceof MixedType => new MixedType(true),
            $type instanceof ConstantStringType => new StringType(),
            $type instanceof ConstantIntegerType => new IntegerType(),
            $type instanceof ConstantFloatType => new FloatType(),
            $type instanceof ConstantBooleanType => new BooleanType(),
            $type instanceof EnumCaseObjectType => new ObjectType($type->getClassName()),
            $type instanceof ConstantArrayType => $this->generalizeConstantArray($type, $traverse),
            $type instanceof ArrayType => $this->generalizeArray($type),
            $type instanceof IntersectionType => $this->generalizeIntersection($type, $traverse),
            default => $traverse($type),
        };
    }

    /** @param callable(Type): Type $traverse */
    private function generalizeConstantArray(ConstantArrayType $type, callable $traverse): Type
    {
        return count($type->getKeyTypes()) > 0 && $type->isList()->yes()
            ? $this->generalizeArray($type)
            : $traverse($type);
    }

    private function generalizeArray(Type $type): Type
    {
        $types = [
            new ArrayType(
                $this->generalizeKey($type->getIterableKeyType()),
                $this->generalize($type->getIterableValueType()),
            ),
        ];
        if ($type->isList()->yes()) {
            $types[] = new AccessoryArrayListType();
        }
        if ($type->isIterableAtLeastOnce()->yes()) {
            $types[] = new NonEmptyArrayType();
        }

        return TypeCombinator::intersect(...$types);
    }

    private function generalizeKey(Type $type): Type
    {
        return match (true) {
            $type->isInteger()->yes() => new IntegerType(),
            $type->isString()->yes() => new StringType(),
            default => $this->generalize($type),
        };
    }

    /** @param callable(Type): Type $traverse */
    private function generalizeIntersection(IntersectionType $type, callable $traverse): Type
    {
        return match (true) {
            $type->isString()->yes() => $this->generalizeString($type),
            $type->isArray()->yes() => $this->generalizeArray($type),
            default => $traverse($type),
        };
    }

    private function generalizeString(IntersectionType $type): Type
    {
        return match (true) {
            $type->isClassString()->yes() => $this->getClassString($type),
            $type->isNumericString()->yes()
                => TypeCombinator::intersect(new StringType(), new AccessoryNumericStringType()),
            $type->isNonEmptyString()->yes()
                => TypeCombinator::intersect(new StringType(), new AccessoryNonEmptyStringType()),
            default => new StringType(),
        };
    }

    private function getClassString(IntersectionType $type): Type
    {
        foreach ($type->getTypes() as $innerType) {
            if ($innerType->isClassString()->yes()) {
                return $innerType;
            }
        }

        return new StringType();
    }
}
