<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Collector;

use PhpParser\Node;
use PhpParser\Node\{
    Arg,
    Attribute,
    Expr,
    Expr\Array_,
    Expr\CallLike,
    Expr\FuncCall,
    Expr\MethodCall,
    Expr\New_,
    Expr\NullsafeMethodCall,
    Expr\StaticCall,
    Identifier,
    Name,
    Name\FullyQualified,
    Scalar\String_,
};
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\{
    FunctionCallableNode,
    MethodCallableNode,
    StaticMethodCallableNode,
};
use PHPStan\Reflection\{
    ExtendedMethodReflection,
    FunctionReflection,
    ParameterReflection,
    ReflectionProvider,
};
use PHPStan\Type\{
    ObjectType,
    Type,
};
use Steevanb\PhpStanRules\PreciseType\TypeConverter;

/**
 * Types given to the parameters by each call, null when the callee is used as a callable: what it receives is unknown.
 *
 * The last value says if the callee calls itself.
 *
 * @phpstan-type Call array{non-empty-string, list<list<string>>|null, bool}
 * @implements Collector<Node, list<Call>>
 */
final readonly class ArgumentCollector implements Collector
{
    public function __construct(
        private TypeConverter $typeConverter,
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    /** @return non-empty-list<Call>|null */
    #[\Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        $calls = match (true) {
            $node instanceof CallLike => $this->getCalls($node, $scope),
            $node instanceof Attribute
                => $this->getCalls(new New_($node->name, $node->args, $node->getAttributes()), $scope),
            $node instanceof MethodCallableNode, $node instanceof StaticMethodCallableNode,
            $node instanceof FunctionCallableNode
                => $this->getCallables($this->getCallees($node->getOriginalNode(), $scope)),
            $node instanceof Array_ => $this->getCallables($this->getArrayCallees($node, $scope)),
            $node instanceof String_ => $this->getCallables($this->getStringCallees($node)),
            default => [],
        };

        return count($calls) > 0 ? $calls : null;
    }

    /** @return list<Call> */
    private function getCalls(CallLike $node, Scope $scope): array
    {
        $callees = $this->getCallees($node, $scope);
        if (
            $node->isPartialFunctionApplication()
            || array_any($node->getArgs(), static fn (Arg $arg): bool => $arg->unpack)
        ) {
            return $this->getCallables($callees);
        }

        $caller = $scope->getFunction();
        $callerKey = $caller instanceof ExtendedMethodReflection || $caller instanceof FunctionReflection
            ? $this->getKey($caller)
            : null;
        $calls = [];
        foreach ($callees as $callee) {
            $parameters = $callee->getVariants()[0]->getParameters();
            $types = [];
            foreach ($parameters as $position => $parameter) {
                $types[] = array_map(
                    $this->typeConverter->inferredTypeToString(...),
                    $this->getArgumentTypes($node, $parameters, $parameter, $position, $scope)
                );
            }
            $key = $this->getKey($callee);
            $calls[] = [$key, $types, $key === $callerKey];
        }

        return $calls;
    }

    /**
     * @param list<ParameterReflection> $parameters
     * @param int<0, max> $position
     * @return list<Type>
     */
    private function getArgumentTypes(
        CallLike $node,
        array $parameters,
        ParameterReflection $parameter,
        int $position,
        Scope $scope,
    ): array {
        $names = array_map(static fn (ParameterReflection $parameter): string => $parameter->getName(), $parameters);
        $types = [];
        foreach ($node->getArgs() as $argPosition => $arg) {
            $name = $arg->name?->toString();
            $isParameter = is_string($name)
                ? $name === $parameter->getName()
                    || ($parameter->isVariadic() && in_array($name, $names, true) === false)
                : $argPosition === $position || ($parameter->isVariadic() && $argPosition > $position);
            if ($isParameter) {
                $types[] = $scope->getType($arg->value);
            }
        }

        $defaultType = $parameter->getDefaultValue();

        return count($types) === 0 && $defaultType instanceof Type ? [$defaultType] : $types;
    }

    /**
     * @param list<ExtendedMethodReflection|FunctionReflection> $callees
     * @return list<Call>
     */
    private function getCallables(array $callees): array
    {
        return array_map(
            fn (ExtendedMethodReflection|FunctionReflection $callee): array => [$this->getKey($callee), null, false],
            $callees
        );
    }

    /** @return non-empty-string */
    private function getKey(ExtendedMethodReflection|FunctionReflection $callee): string
    {
        return $callee instanceof ExtendedMethodReflection
            ? DeclarationCollector::createMethodKey($callee->getDeclaringClass()->getName(), $callee->getName())
            : DeclarationCollector::createFunctionKey($callee->getName());
    }

    /** @return list<ExtendedMethodReflection|FunctionReflection> */
    private function getCallees(CallLike $node, Scope $scope): array
    {
        return match (true) {
            $node instanceof FuncCall => $node->name instanceof Name
                ? $this->getFunctions($node->name, $scope)
                : $this->getMethods($scope->getType($node->name), '__invoke'),
            $node instanceof New_ => $this->getMethods($this->getClassType($node->class, $scope), '__construct'),
            ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) && $node->name instanceof Identifier
                => $this->getMethods($scope->getType($node->var), $node->name->toString()),
            $node instanceof StaticCall && $node->name instanceof Identifier
                => $this->getMethods($this->getClassType($node->class, $scope), $node->name->toString()),
            default => [],
        };
    }

    private function getClassType(Node $class, Scope $scope): ?Type
    {
        return match (true) {
            $class instanceof Name => $scope->resolveTypeByName($class),
            $class instanceof Expr => $scope->getType($class)->getObjectTypeOrClassStringObjectType(),
            default => null,
        };
    }

    /** @return list<ExtendedMethodReflection> */
    private function getMethods(?Type $type, string $name): array
    {
        $methods = [];
        foreach ($type?->getObjectClassReflections() ?? [] as $class) {
            $method = $class->hasNativeMethod($name) ? $class->getNativeMethod($name) : null;
            if ($method instanceof ExtendedMethodReflection && $method->getDeclaringClass()->isBuiltin() === false) {
                $methods[] = $method;
            }
        }

        return $methods;
    }

    /** @return list<FunctionReflection> */
    private function getFunctions(Name $name, ?Scope $scope): array
    {
        $function = $this->reflectionProvider->hasFunction($name, $scope)
            ? $this->reflectionProvider->getFunction($name, $scope)
            : null;

        return $function instanceof FunctionReflection && $function->isBuiltin() === false ? [$function] : [];
    }

    /** @return list<ExtendedMethodReflection> */
    private function getArrayCallees(Array_ $node, Scope $scope): array
    {
        if (count($node->items) !== 2) {
            return [];
        }

        $methods = [];
        foreach ($scope->getType($node)->getConstantArrays() as $array) {
            foreach ($array->findTypeAndMethodNames() as $typeAndMethodName) {
                if ($typeAndMethodName->isUnknown() === false) {
                    $methods = [
                        ...$methods,
                        ...$this->getMethods($typeAndMethodName->getType(), $typeAndMethodName->getMethod()),
                    ];
                }
            }
        }

        return $methods;
    }

    /** @return list<ExtendedMethodReflection|FunctionReflection> */
    private function getStringCallees(String_ $node): array
    {
        $parts = preg_match('/^\\\\?[a-z_]\w*(\\\\\w+)*(::\w+)?$/i', $node->value) === 1
            ? explode('::', $node->value)
            : [];

        return match (count($parts)) {
            1 => $this->getFunctions(new FullyQualified($parts[0]), null),
            2 => $this->getMethods(new ObjectType($parts[0]), $parts[1]),
            default => [],
        };
    }
}
