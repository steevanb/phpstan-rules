<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\PreciseType;

use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\{
    ObjectType,
    Type,
    TypeCombinator,
    UnionType,
};

/** Dog|Cat is written AnimalInterface, when both implement it. */
final readonly class CommonObjectTypeFinder
{
    public function simplify(Type $type): Type
    {
        if ($type instanceof UnionType === false) {
            return $type;
        }

        $objectTypes = [];
        $otherTypes = [];
        foreach ($type->getTypes() as $innerType) {
            if (count($innerType->getObjectClassReflections()) === 1) {
                $objectTypes[] = $innerType;
            } else {
                $otherTypes[] = $innerType;
            }
        }

        $commonType = count($objectTypes) > 1 ? $this->findCommonType($objectTypes) : null;

        return $commonType instanceof Type ? TypeCombinator::union($commonType, ...$otherTypes) : $type;
    }

    /** @param non-empty-list<Type> $types */
    private function findCommonType(array $types): ?Type
    {
        $classes = array_map(static fn (Type $type): ClassReflection => $type->getObjectClassReflections()[0], $types);

        $commonClasses = $classes[0]->getAncestors();
        foreach ($classes as $class) {
            $commonClasses = array_intersect_key($commonClasses, $class->getAncestors());
        }

        // \Stringable or \Countable say nothing of what unrelated classes of the project have in common.
        $areBuiltin = array_all($classes, static fn (ClassReflection $class): bool => $class->isBuiltin());
        $commonClasses = array_filter(
            $commonClasses,
            static fn (ClassReflection $class): bool => $class->isTrait() === false
                && ($areBuiltin || $class->isBuiltin() === false || $class->isInterface() === false)
        );

        // The intersection only keeps the closest ones.
        return count($commonClasses) > 0
            ? TypeCombinator::intersect(
                ...array_map(
                    static fn (ClassReflection $class): ObjectType => new ObjectType($class->getName()),
                    array_values($commonClasses)
                )
            )
            : null;
    }
}
