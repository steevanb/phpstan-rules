<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Collector;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;

/**
 * Methods of an interface implemented by a parent class which does not know this interface.
 *
 * Each value is the key of the implementation, then the one of the method of the interface.
 *
 * @implements Collector<InClassNode, non-empty-list<array{non-empty-string, non-empty-string}>>
 */
final readonly class InheritedImplementationCollector implements Collector
{
    #[\Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /** @return non-empty-list<array{non-empty-string, non-empty-string}>|null */
    #[\Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        $class = $node->getClassReflection();
        $implementations = [];
        foreach ($class->isInterface() ? [] : $class->getInterfaces() as $interface) {
            $implementations = [...$implementations, ...$this->getImplementations($class, $interface)];
        }

        return count($implementations) > 0 ? $implementations : null;
    }

    /** @return list<array{non-empty-string, non-empty-string}> */
    private function getImplementations(ClassReflection $class, ClassReflection $interface): array
    {
        $implementations = [];
        foreach ($interface->getNativeReflection()->getMethods() as $method) {
            $declaringClass = $class->getNativeMethod($method->getName())->getDeclaringClass();
            if (
                $declaringClass->isInterface() === false
                && $declaringClass->getName() !== $class->getName()
                && $declaringClass->implementsInterface($interface->getName()) === false
            ) {
                $implementations[] = [
                    DeclarationCollector::createMethodKey($declaringClass->getName(), $method->getName()),
                    DeclarationCollector::createMethodKey($method->getDeclaringClass()->getName(), $method->getName()),
                ];
            }
        }

        return $implementations;
    }
}
