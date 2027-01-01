<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\PreciseType;

use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\PhpDocParser\Parser\ParserException;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\{
    ClassStringType,
    Constant\ConstantStringType,
    GeneralizePrecision,
    Generic\GenericClassStringType,
    Generic\TemplateType,
    LateResolvableType,
    MixedType,
    ObjectType,
    StaticType,
    Type,
    TypeTraverser,
    VerbosityLevel,
};

/** Collectors can only return scalars and arrays: types are converted to strings, then back to types. */
final readonly class TypeConverter
{
    public function __construct(private TypeStringResolver $typeStringResolver)
    {
    }

    /** Type of a declaration: null when there is nothing to compare, as it is missing, generic or conditional. */
    public function declaredTypeToString(Type $type): ?string
    {
        if (
            $type->hasTemplateOrLateResolvableType()
            || ($type instanceof MixedType && $type->isExplicitMixed() === false)
        ) {
            return null;
        }

        $string = $this->toString($type);

        return $this->isWritable($type, $string) ? $string : null;
    }

    /** Type of an expression: mixed when it can't be written in a PHPDoc. */
    public function inferredTypeToString(Type $type): string
    {
        $writableType = TypeTraverser::map($type, $this->toWritableType(...));
        $string = $this->toString($writableType);

        return $this->isWritable($writableType, $string) ? $string : 'mixed';
    }

    public function toType(string $type): Type
    {
        return $this->typeStringResolver->resolve($type);
    }

    /** For a message: the name of the classes is fully qualified, so that the type can be pasted. */
    public function toMessage(Type $type): string
    {
        $message = $type->describe(VerbosityLevel::precise());
        foreach ($type->getReferencedClasses() as $className) {
            $message = (string) preg_replace_callback(
                '/(?<![\w\\\\])' . preg_quote($className, '/') . '(?![\w\\\\])/',
                static fn (array $matches): string => '\\' . $matches[0],
                $message
            );
        }

        return $message;
    }

    private function toString(Type $type): string
    {
        return (string) $type->toPhpDocNode();
    }

    /** @param callable(Type): Type $traverse */
    private function toWritableType(Type $type, callable $traverse): Type
    {
        return match (true) {
            $type instanceof TemplateType => $this->mapWritableType($type->getBound()),
            $type instanceof LateResolvableType => $this->mapWritableType($type->resolve()),
            $type instanceof StaticType => $this->mapWritableType($type->getStaticObjectType()),
            $type instanceof ConstantStringType && $this->isClassConstant($type)
                => new GenericClassStringType(new ObjectType($type->getValue())),
            default => $traverse($type),
        };
    }

    /** Foo::class is a class-string, not the string 'Foo'. PHPStan also says it of trim('a'), which is not a class. */
    private function isClassConstant(ConstantStringType $type): bool
    {
        return $type->generalize(GeneralizePrecision::moreSpecific()) instanceof ClassStringType
            && new ObjectType($type->getValue())->getClassReflection() instanceof ClassReflection;
    }

    private function mapWritableType(Type $type): Type
    {
        return TypeTraverser::map($type, $this->toWritableType(...));
    }

    /** A type can be lost on the way, as the name of an anonymous class: the written type must accept what it replaces. */
    private function isWritable(Type $type, string $string): bool
    {
        try {
            return $this->toType($string)->isSuperTypeOf($type)->yes();
        } catch (ParserException) {
            return false;
        }
    }
}
