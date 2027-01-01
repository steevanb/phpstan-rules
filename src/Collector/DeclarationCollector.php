<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Collector;

use PhpParser\Node;
use PhpParser\Node\{
    Expr\Variable,
    Param,
    Stmt\ClassMethod,
    Stmt\Function_,
};
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\{
    InClassMethodNode,
    InFunctionNode,
};
use PHPStan\Reflection\{
    ClassReflection,
    ExtendedMethodReflection,
    FunctionReflection,
    ParameterReflection,
};
use PHPStan\Type\Type;
use Steevanb\PhpStanRules\PreciseType\TypeConverter;

/**
 * Functions and methods, with their declared types.
 *
 * @phpstan-type ParameterDeclaration array{
 *     name: string,
 *     position: int<0, max>,
 *     type: string,
 *     line: int,
 *     isPromoted: bool,
 *     isWrittenOutside: bool,
 * }
 * @phpstan-type Declaration array{
 *     key: non-empty-string,
 *     owner: non-empty-string,
 *     name: non-empty-string,
 *     file: string,
 *     line: int,
 *     isPrivate: bool,
 *     isOverridable: bool,
 *     isAbstract: bool,
 *     overriddenKeys: list<non-empty-string>,
 *     returnType: string|null,
 *     parameters: list<ParameterDeclaration>,
 * }
 * @implements Collector<Node, Declaration>
 */
final readonly class DeclarationCollector implements Collector
{
    /** @return non-empty-string */
    public static function createMethodKey(string $className, string $methodName): string
    {
        return $className . '::' . strtolower($methodName);
    }

    /** @return non-empty-string */
    public static function createFunctionKey(string $functionName): string
    {
        return 'function ' . $functionName;
    }

    public function __construct(private TypeConverter $typeConverter)
    {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    /** @return Declaration|null */
    #[\Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        return match (true) {
            $node instanceof InClassMethodNode => $this->createFromMethod($node, $scope),
            $node instanceof InFunctionNode => $this->createFromFunction($node, $scope),
            default => null,
        };
    }

    /** @return Declaration */
    private function createFromMethod(InClassMethodNode $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $method = $node->getMethodReflection();
        $owner = $scope->getTraitReflection() ?? $class;
        $overriddenMethods = $method->isPrivate() ? [] : $this->getOverriddenMethods($class, $method->getName());

        return [
            'key' => static::createMethodKey($class->getName(), $method->getName()),
            'owner' => static::createMethodKey($owner->getName(), $method->getName()),
            'name' => sprintf('%s::%s()', $owner->getDisplayName(), $method->getName()),
            'file' => $owner->getFileName() ?? $scope->getFile(),
            'line' => $node->getOriginalNode()->getStartLine(),
            'isPrivate' => $method->isPrivate(),
            'isOverridable' => $method->isPrivate() === false
                && $method->isFinal()->yes() === false
                && $class->isFinal() === false
                && $class->isAnonymous() === false
                && $class->isEnum() === false,
            'isAbstract' => $node->getOriginalNode()->stmts === null,
            'overriddenKeys' => array_map(
                static fn (ExtendedMethodReflection $overriddenMethod): string => static::createMethodKey(
                    $overriddenMethod->getDeclaringClass()->getName(),
                    $overriddenMethod->getName(),
                ),
                $overriddenMethods
            ),
            'returnType' => $method->isConstructor()
                || $this->isInherited($method->getReturnType(), $overriddenMethods)
                    ? null
                    : $this->getReturnType($method, $node->getOriginalNode()),
            // The types of the parameters can't be narrower than the ones of the overridden method.
            'parameters' => count($overriddenMethods) > 0
                ? []
                : $this->getParameters($method->getParameters(), $node->getOriginalNode(), $class->isReadOnly()),
        ];
    }

    /** @return Declaration */
    private function createFromFunction(InFunctionNode $node, Scope $scope): array
    {
        $function = $node->getFunctionReflection();

        return [
            'key' => static::createFunctionKey($function->getName()),
            'owner' => static::createFunctionKey($function->getName()),
            'name' => $function->getName() . '()',
            'file' => $scope->getFile(),
            'line' => $node->getOriginalNode()->getStartLine(),
            'isPrivate' => false,
            'isOverridable' => false,
            'isAbstract' => false,
            'overriddenKeys' => [],
            'returnType' => $this->getReturnType($function, $node->getOriginalNode()),
            'parameters' => $this->getParameters($function->getParameters(), $node->getOriginalNode(), false),
        ];
    }

    private function getReturnType(
        ExtendedMethodReflection|FunctionReflection $function,
        ClassMethod|Function_ $node,
    ): ?string {
        return $node->byRef
            ? null
            : $this->typeConverter->declaredTypeToString($function->getVariants()[0]->getReturnType());
    }

    /**
     * @param list<ParameterReflection> $parameters
     * @return list<ParameterDeclaration>
     */
    private function getParameters(array $parameters, ClassMethod|Function_ $node, bool $isReadonlyClass): array
    {
        $lines = [];
        foreach ($node->params as $param) {
            if ($param->var instanceof Variable && is_string($param->var->name)) {
                $lines[$param->var->name] = $param;
            }
        }

        $declarations = [];
        foreach ($parameters as $position => $parameter) {
            $type = $this->typeConverter->declaredTypeToString($parameter->getType());
            $param = $lines[$parameter->getName()] ?? null;
            if (is_string($type) && $param instanceof Param && $param->byRef === false) {
                $declarations[] = [
                    'name' => $parameter->getName(),
                    'position' => $position,
                    'type' => $type,
                    'line' => $param->getStartLine(),
                    'isPromoted' => $param->isPromoted(),
                    'isWrittenOutside' => $param->isPromoted()
                        && $param->isPrivate() === false
                        && $param->isPrivateSet() === false
                        && $param->isReadonly() === false
                        && $isReadonlyClass === false,
                ];
            }
        }

        return $declarations;
    }

    /**
     * A constructor, or the method of a trait, only imposes its signature when it is abstract.
     *
     * @return list<ExtendedMethodReflection>
     */
    private function getOverriddenMethods(ClassReflection $class, string $methodName): array
    {
        $isConstructor = strtolower($methodName) === '__construct';
        $methods = [];
        foreach ($class->getAncestors() as $ancestor) {
            if (
                $ancestor->getName() === $class->getName()
                || $ancestor->hasNativeMethod($methodName) === false
            ) {
                continue;
            }

            $method = $ancestor->getNativeMethod($methodName);
            $isAbstract = $ancestor->getNativeReflection()->getMethod($methodName)->isAbstract();
            if (
                $method->isPrivate() === false
                && ($isAbstract || ($ancestor->isTrait() === false && $isConstructor === false))
            ) {
                $methods[] = $method;
            }
        }

        return $methods;
    }

    /**
     * The abstract method of a trait is not analysed: its type is only reported on the method of the class.
     *
     * @param list<ExtendedMethodReflection> $overriddenMethods
     */
    private function isInherited(Type $type, array $overriddenMethods): bool
    {
        return array_any(
            $overriddenMethods,
            static fn (ExtendedMethodReflection $method): bool => $method->getDeclaringClass()->isTrait() === false
                && $method->getVariants()[0]->getReturnType()->equals($type)
        );
    }
}
