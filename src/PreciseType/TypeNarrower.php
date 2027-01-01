<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\PreciseType;

use PHPStan\Type\{
    Accessory\AccessoryArrayListType,
    Accessory\AccessoryNonEmptyStringType,
    Accessory\NonEmptyArrayType,
    ArrayType,
    ClassStringType,
    Constant\ConstantArrayType,
    Generic\GenericClassStringType,
    IntegerType,
    MixedType,
    NeverType,
    ObjectType,
    ObjectWithoutClassType,
    StringType,
    Type,
    TypeCombinator,
    UnionType,
};

/**
 * Compares a declared type with the one PHPStan infers.
 *
 * Only what PHPStan does not report is narrowed: a member of an union which is never used is kept.
 */
final readonly class TypeNarrower
{
    public function __construct(
        private TypeGeneralizer $typeGeneralizer,
        private CommonObjectTypeFinder $commonObjectTypeFinder,
    ) {
    }

    /**
     * @param bool $isAbstractionAllowed an interface or a parent class is what is wanted for a parameter or a property
     * @param list<RefinementEnum> $allowedRefinements
     */
    public function narrow(
        Type $declaredType,
        Type $inferredType,
        bool $isAbstractionAllowed,
        array $allowedRefinements,
    ): NarrowedType {
        return $this->narrowType(
            $declaredType,
            $this->typeGeneralizer->generalize(
                $isAbstractionAllowed ? $this->typeGeneralizer->removeMocks($inferredType) : $inferredType
            ),
            $isAbstractionAllowed,
            $allowedRefinements,
        );
    }

    /** @param list<RefinementEnum> $allowedRefinements */
    private function narrowType(
        Type $declaredType,
        Type $inferredType,
        bool $isAbstractionAllowed,
        array $allowedRefinements,
    ): NarrowedType {
        // Only null: the value is never given, its type is unknown.
        if (
            $inferredType instanceof MixedType
            || $inferredType instanceof NeverType
            || $inferredType->isNull()->yes()
        ) {
            return new NarrowedType($declaredType);
        }

        if ($declaredType instanceof MixedType) {
            return $declaredType->isExplicitMixed() && in_array(RefinementEnum::MIXED, $allowedRefinements, true)
                ? new NarrowedType($this->commonObjectTypeFinder->simplify($inferredType), [RefinementEnum::MIXED])
                : new NarrowedType($declaredType);
        }

        $inferredMembers = $this->getMembers($inferredType);
        $narrowedTypes = [];
        $refinements = [];
        foreach ($this->getMembers($declaredType) as $declaredMember) {
            $memberTypes = array_filter(
                $inferredMembers,
                static fn (Type $inferredMember): bool => $declaredMember->isSuperTypeOf($inferredMember)->yes()
            );
            $narrowedType = count($memberTypes) > 0
                ? $this->narrowMember(
                    $declaredMember,
                    TypeCombinator::union(...$memberTypes),
                    $isAbstractionAllowed,
                    $allowedRefinements,
                )
                : new NarrowedType($declaredMember);
            $narrowedTypes[] = $narrowedType->type;
            $refinements = $this->mergeRefinements($refinements, $narrowedType->refinements);
        }

        return count($refinements) > 0
            ? new NarrowedType(TypeCombinator::union(...$narrowedTypes), $refinements)
            : new NarrowedType($declaredType);
    }

    /** @param list<RefinementEnum> $allowedRefinements */
    private function narrowMember(
        Type $declaredType,
        Type $inferredType,
        bool $isAbstractionAllowed,
        array $allowedRefinements,
    ): NarrowedType {
        $narrowedType = match (true) {
            $declaredType->isConstantArray()->yes()
                => $this->narrowArrayShape($declaredType, $inferredType, $isAbstractionAllowed, $allowedRefinements),
            $declaredType->isArray()->yes()
                => $this->narrowArray($declaredType, $inferredType, $isAbstractionAllowed, $allowedRefinements),
            $declaredType->isString()->yes() => $this->narrowString($declaredType, $inferredType),
            $declaredType->isInteger()->yes() => $this->narrowInteger($declaredType, $inferredType),
            $declaredType->isObject()->yes()
                => $this->narrowObject($declaredType, $inferredType, $isAbstractionAllowed),
            default => new NarrowedType($declaredType),
        };

        return array_all(
            $narrowedType->refinements,
            static fn (RefinementEnum $refinement): bool => in_array($refinement, $allowedRefinements, true)
        )
            ? $narrowedType
            : new NarrowedType($declaredType);
    }

    private function narrowString(Type $declaredType, Type $inferredType): NarrowedType
    {
        return match (true) {
            $inferredType->isClassString()->yes()
                => $this->narrowClassString($declaredType, $inferredType),
            $inferredType->isNumericString()->yes() && $declaredType->isNumericString()->yes() === false
                => new NarrowedType($inferredType, [RefinementEnum::NUMERIC_STRING]),
            $inferredType->isNonEmptyString()->yes() && $declaredType->isNonEmptyString()->yes() === false
                => new NarrowedType(
                    TypeCombinator::intersect(new StringType(), new AccessoryNonEmptyStringType()),
                    [RefinementEnum::NON_EMPTY_STRING],
                ),
            default => new NarrowedType($declaredType),
        };
    }

    private function narrowClassString(Type $declaredType, Type $inferredType): NarrowedType
    {
        $objectType = $this->commonObjectTypeFinder->simplify($inferredType->getClassStringObjectType());
        $isClassKnown = count($objectType->getObjectClassNames()) > 0;

        return $declaredType->isClassString()->yes()
            && ($declaredType instanceof GenericClassStringType || $isClassKnown === false)
                ? new NarrowedType($declaredType)
                : new NarrowedType(
                    $isClassKnown ? new GenericClassStringType($objectType) : new ClassStringType(),
                    [RefinementEnum::CLASS_STRING],
                );
    }

    private function narrowInteger(Type $declaredType, Type $inferredType): NarrowedType
    {
        return $inferredType->isSuperTypeOf(new IntegerType())->yes()
            || $inferredType->isSuperTypeOf($declaredType)->yes()
                ? new NarrowedType($declaredType)
                : new NarrowedType($inferredType, [RefinementEnum::INT_RANGE]);
    }

    private function narrowObject(Type $declaredType, Type $inferredType, bool $isAbstractionAllowed): NarrowedType
    {
        if ($declaredType instanceof ObjectWithoutClassType) {
            $narrowedType = $this->commonObjectTypeFinder->simplify($inferredType);

            return $narrowedType instanceof ObjectWithoutClassType
                ? new NarrowedType($declaredType)
                : new NarrowedType($this->removeEmptyGenerics($narrowedType), [RefinementEnum::OBJECT]);
        }

        $inferredClassNames = $this->typeGeneralizer->removeMocks($inferredType)->getObjectClassNames();

        return $isAbstractionAllowed
            || $declaredType instanceof ObjectType === false
            || $inferredType instanceof UnionType
            || count($inferredClassNames) !== 1
            || $inferredClassNames === $declaredType->getObjectClassNames()
                ? new NarrowedType($declaredType)
                : new NarrowedType($this->removeEmptyGenerics($inferredType), [RefinementEnum::CONCRETE_CLASS]);
    }

    /** new ArrayCollection() is an ArrayCollection<never, never>, which is not what will be in it. */
    private function removeEmptyGenerics(Type $type): Type
    {
        return $type instanceof ObjectType && str_contains((string) $type->toPhpDocNode(), 'never')
            ? new ObjectType($type->getClassName())
            : $type;
    }

    /** @param list<RefinementEnum> $allowedRefinements */
    private function narrowArray(
        Type $declaredType,
        Type $inferredType,
        bool $isAbstractionAllowed,
        array $allowedRefinements,
    ): NarrowedType {
        $declaredValueType = $declaredType->getIterableValueType();
        $filledTypes = array_filter(
            $this->getMembers($inferredType),
            static fn (Type $type): bool => $type->isIterableAtLeastOnce()->no() === false
        );
        if (
            count($filledTypes) === 0
            // array without the type of its values: reported by PHPStan.
            || ($declaredValueType instanceof MixedType && $declaredValueType->isExplicitMixed() === false)
        ) {
            return new NarrowedType($declaredType);
        }

        if (
            in_array(RefinementEnum::ARRAY_SHAPE, $allowedRefinements, true)
            && array_all($filledTypes, static fn (Type $type): bool => $type->isConstantArray()->yes())
        ) {
            return new NarrowedType($this->simplifyShapes($inferredType), [RefinementEnum::ARRAY_SHAPE]);
        }

        $narrowedValueType = $this->narrowType(
            $declaredValueType,
            $inferredType->getIterableValueType(),
            $isAbstractionAllowed,
            $allowedRefinements,
        );
        $refinements = $narrowedValueType->refinements;
        $keyType = $declaredType->getIterableKeyType();
        $isList = $declaredType->isList()->yes();
        $isNonEmpty = $declaredType->isIterableAtLeastOnce()->yes();
        if ($isList === false && $inferredType->isList()->yes()) {
            $isList = true;
            $refinements = $this->mergeRefinements($refinements, [RefinementEnum::LIST]);
        } elseif (
            $isList === false
            && $this->isKeyNarrower($keyType, $inferredType->getIterableKeyType())
            && in_array(RefinementEnum::ARRAY_KEY, $allowedRefinements, true)
        ) {
            $keyType = $inferredType->getIterableKeyType()->isInteger()->yes() ? new IntegerType() : new StringType();
            $refinements = $this->mergeRefinements($refinements, [RefinementEnum::ARRAY_KEY]);
        }
        if (
            $isNonEmpty === false
            && $inferredType->isIterableAtLeastOnce()->yes()
            && in_array(RefinementEnum::NON_EMPTY_ARRAY, $allowedRefinements, true)
        ) {
            $isNonEmpty = true;
            $refinements = $this->mergeRefinements($refinements, [RefinementEnum::NON_EMPTY_ARRAY]);
        }

        return count($refinements) > 0
            ? new NarrowedType(
                $this->createArray($keyType, $narrowedValueType->type, $isList, $isNonEmpty),
                $refinements,
            )
            : new NarrowedType($declaredType);
    }

    private function isKeyNarrower(Type $declaredKeyType, Type $inferredKeyType): bool
    {
        return $declaredKeyType->isInteger()->yes() === false
            && $declaredKeyType->isString()->yes() === false
            && ($inferredKeyType->isInteger()->yes() || $inferredKeyType->isString()->yes());
    }

    private function createArray(Type $keyType, Type $valueType, bool $isList, bool $isNonEmpty): Type
    {
        $types = [new ArrayType($isList ? new IntegerType() : $keyType, $valueType)];
        if ($isList) {
            $types[] = new AccessoryArrayListType();
        }
        if ($isNonEmpty) {
            $types[] = new NonEmptyArrayType();
        }

        return TypeCombinator::intersect(...$types);
    }

    /**
     * A shape is already written: only the types of its values can be more precise.
     *
     * @param list<RefinementEnum> $allowedRefinements
     */
    private function narrowArrayShape(
        Type $declaredType,
        Type $inferredType,
        bool $isAbstractionAllowed,
        array $allowedRefinements,
    ): NarrowedType {
        $declaredShapes = $declaredType->getConstantArrays();
        if (count($declaredShapes) !== 1) {
            return new NarrowedType($declaredType);
        }

        $valueTypes = $declaredShapes[0]->getValueTypes();
        $refinements = [];
        foreach ($declaredShapes[0]->getKeyTypes() as $position => $keyType) {
            if ($inferredType->hasOffsetValueType($keyType)->no()) {
                continue;
            }

            $narrowedType = $this->narrowType(
                $valueTypes[$position],
                $inferredType->getOffsetValueType($keyType),
                $isAbstractionAllowed,
                $allowedRefinements,
            );
            $valueTypes[$position] = $narrowedType->type;
            $refinements = $this->mergeRefinements($refinements, $narrowedType->refinements);
        }

        return count($refinements) > 0
            ? new NarrowedType(
                // The values are given in the order of the keys.
                $declaredShapes[0]->traverse(
                    static function (Type $type) use (&$valueTypes): Type {
                        return array_shift($valueTypes) ?? $type;
                    }
                ),
                $refinements,
            )
            : new NarrowedType($declaredType);
    }

    private function simplifyShapes(Type $type): Type
    {
        return TypeCombinator::union(
            ...array_map(
                fn (Type $shape): Type => $shape instanceof ConstantArrayType
                    ? $shape->traverse($this->commonObjectTypeFinder->simplify(...))
                    : $shape,
                $this->getMembers($type)
            )
        );
    }

    /** @return non-empty-list<Type> */
    private function getMembers(Type $type): array
    {
        $types = $type instanceof UnionType ? $type->getTypes() : [];

        return count($types) > 0 ? $types : [$type];
    }

    /**
     * @param list<RefinementEnum> $refinements
     * @param list<RefinementEnum> $addedRefinements
     * @return list<RefinementEnum>
     */
    private function mergeRefinements(array $refinements, array $addedRefinements): array
    {
        foreach ($addedRefinements as $refinement) {
            if (in_array($refinement, $refinements, true) === false) {
                $refinements[] = $refinement;
            }
        }

        return $refinements;
    }
}
