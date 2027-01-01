<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Collector;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\DependencyInjection\Container;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Reflection\{
    ClassReflection,
    ExtendedPropertyReflection,
};
use PHPStan\Rules\Properties\ReadWritePropertiesExtension;
use Steevanb\PhpStanRules\PreciseType\TypeConverter;

/**
 * Properties, with their declared type and the one of their default value.
 *
 * @phpstan-type PropertyDeclaration array{
 *     key: non-empty-string,
 *     owner: non-empty-string,
 *     name: non-empty-string,
 *     file: string,
 *     line: int,
 *     isPrivate: bool,
 *     type: string,
 *     defaultType: string|null,
 * }
 * @implements Collector<ClassPropertyNode, PropertyDeclaration>
 */
final readonly class PropertyDeclarationCollector implements Collector
{
    /** @return non-empty-string */
    public static function createPropertyKey(string $className, string $propertyName): string
    {
        return $className . '::$' . $propertyName;
    }

    public function __construct(private TypeConverter $typeConverter, private Container $container)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    /** @return PropertyDeclaration|null */
    #[\Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        $class = $node->getClassReflection();
        // The type of a promoted property is the one of the parameter.
        if ($node->isPromoted() || $node->hasHooks() || $this->isInherited($class, $node->getName())) {
            return null;
        }

        $property = $class->getNativeProperty($node->getName());
        $type = $this->typeConverter->declaredTypeToString($property->getReadableType());
        if ($type === null || $this->isWrittenByFramework($property, $node->getName())) {
            return null;
        }

        $owner = $scope->getTraitReflection() ?? $class;
        $default = $node->getDefault();

        return [
            'key' => static::createPropertyKey($class->getName(), $node->getName()),
            'owner' => static::createPropertyKey($owner->getName(), $node->getName()),
            'name' => static::createPropertyKey($owner->getDisplayName(), $node->getName()),
            'file' => $owner->getFileName() ?? $scope->getFile(),
            'line' => $node->getStartLine(),
            'isPrivate' => $node->isPrivate() || $node->isPrivateSet(),
            'type' => $type,
            'defaultType' => $default instanceof Expr
                ? $this->typeConverter->inferredTypeToString($scope->getType($default))
                : null,
        ];
    }

    /** @param non-empty-string $propertyName */
    private function isInherited(ClassReflection $class, string $propertyName): bool
    {
        return array_any(
            $class->getAncestors(),
            static fn (ClassReflection $ancestor): bool => $ancestor->getName() !== $class->getName()
                && $ancestor->isTrait() === false
                && $ancestor->hasNativeProperty($propertyName)
                && $ancestor->getNativeProperty($propertyName)->isPrivate() === false
        );
    }

    /**
     * phpstan-doctrine says it for the columns of the entities, for example: they are read, or written, by Doctrine.
     *
     * @param non-empty-string $propertyName
     */
    private function isWrittenByFramework(ExtendedPropertyReflection $property, string $propertyName): bool
    {
        return array_any(
            $this->container->getServicesByTag('phpstan.properties.readWriteExtension'),
            static fn (mixed $extension): bool => $extension instanceof ReadWritePropertiesExtension
                && ($extension->isAlwaysWritten($property, $propertyName)
                    || $extension->isAlwaysRead($property, $propertyName))
        );
    }
}
