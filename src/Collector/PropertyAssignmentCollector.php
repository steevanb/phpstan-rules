<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Collector;

use PhpParser\Node;
use PhpParser\Node\{
    Expr,
    Expr\AssignRef,
    Expr\PropertyFetch,
    Expr\StaticPropertyFetch,
    Identifier,
    Name,
};
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\PropertyAssignNode;
use PHPStan\Type\{
    MixedType,
    Type,
};
use Steevanb\PhpStanRules\PreciseType\TypeConverter;

/**
 * Types of the values assigned to the properties.
 *
 * @implements Collector<Node, non-empty-list<array{string, string}>>
 */
final readonly class PropertyAssignmentCollector implements Collector
{
    public function __construct(private TypeConverter $typeConverter)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    /** @return non-empty-list<array{string, string}>|null */
    #[\Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        $assignments = match (true) {
            $node instanceof PropertyAssignNode => $this->getAssignments(
                $node->getPropertyFetch(),
                $scope->getType($node->getAssignedExpr()),
                $scope,
            ),
            // What is written through the reference is unknown.
            $node instanceof AssignRef => $this->getAssignments($node->expr, new MixedType(), $scope),
            default => [],
        };

        return count($assignments) > 0 ? $assignments : null;
    }

    /** @return list<array{string, string}> */
    private function getAssignments(Expr $fetch, Type $assignedType, Scope $scope): array
    {
        if (
            ($fetch instanceof PropertyFetch === false && $fetch instanceof StaticPropertyFetch === false)
            || $fetch->name instanceof Identifier === false
        ) {
            return [];
        }

        $name = $fetch->name->toString();
        $assignments = [];
        foreach ($this->getObjectType($fetch, $scope)->getObjectClassReflections() as $class) {
            if ($class->hasNativeProperty($name)) {
                $assignments[] = [
                    PropertyDeclarationCollector::createPropertyKey(
                        $class->getNativeProperty($name)->getDeclaringClass()->getName(),
                        $name,
                    ),
                    $this->typeConverter->inferredTypeToString($assignedType),
                ];
            }
        }

        return $assignments;
    }

    private function getObjectType(PropertyFetch|StaticPropertyFetch $fetch, Scope $scope): Type
    {
        return match (true) {
            $fetch instanceof PropertyFetch => $scope->getType($fetch->var),
            $fetch->class instanceof Name => $scope->resolveTypeByName($fetch->class),
            default => $scope->getType($fetch->class)->getObjectTypeOrClassStringObjectType(),
        };
    }
}
