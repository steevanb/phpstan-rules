<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Collector;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\{
    FunctionReturnStatementsNode,
    MethodReturnStatementsNode,
    ReturnStatementsNode,
};
use Steevanb\PhpStanRules\PreciseType\TypeConverter;

/**
 * Types of the values returned by the functions and the methods, null for a generator.
 *
 * @implements Collector<ReturnStatementsNode, array{string, list<string>|null}>
 */
final readonly class ReturnCollector implements Collector
{
    public function __construct(private TypeConverter $typeConverter)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return ReturnStatementsNode::class;
    }

    /** @return array{string, list<string>|null}|null */
    #[\Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        $key = match (true) {
            $node instanceof MethodReturnStatementsNode => DeclarationCollector::createMethodKey(
                $node->getClassReflection()->getName(),
                $node->getMethodName(),
            ),
            $node instanceof FunctionReturnStatementsNode
                => DeclarationCollector::createFunctionKey($node->getFunctionReflection()->getName()),
            default => null,
        };
        if ($key === null) {
            return null;
        }

        return [$key, $node->isGenerator() ? null : $this->getTypes($node)];
    }

    /** @return list<string> */
    private function getTypes(ReturnStatementsNode $node): array
    {
        $types = [];
        foreach ($node->getReturnStatements() as $returnStatement) {
            $expression = $returnStatement->getReturnNode()->expr;
            if ($expression instanceof Expr) {
                $types[] = $this->typeConverter->inferredTypeToString(
                    $returnStatement->getScope()->getType($expression)
                );
            }
        }

        return array_values(array_unique($types));
    }
}
