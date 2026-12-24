<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Condition;

use PhpParser\Node\{
    Arg,
    Expr,
    Expr\BinaryOp\BooleanAnd,
    Expr\BinaryOp\BooleanOr,
    Expr\BinaryOp\Greater,
    Expr\BinaryOp\Identical,
    Expr\ConstFetch,
    Expr\FuncCall,
    Expr\Instanceof_,
    Name,
    Name\FullyQualified,
    Scalar\Int_,
};
use PHPStan\Analyser\Scope;
use PHPStan\Node\Printer\ExprPrinter;
use PHPStan\Type\{
    Constant\ConstantBooleanType,
    NullType,
    Type,
    TypeCombinator,
    UnionType,
};

/** Prints the condition testing what is wanted, to write instead of a comparison with an absence */
final readonly class WantedConditionPrinter
{
    private const string UNKNOWN_TYPE = 'its type with is_string(), is_int(), is_float(), is_array() or instanceof';

    public function __construct(private ExprPrinter $exprPrinter)
    {
    }

    public function print(AbsenceComparison $comparison, Scope $scope): string
    {
        $expression = $comparison->expression;
        $condition = match ($comparison->absence) {
            AbsenceEnum::NULL => $this->createTypeCondition(
                $expression,
                TypeCombinator::remove($scope->getType($expression), new NullType())
            ),
            AbsenceEnum::FALSE => $this->createTypeCondition(
                $expression,
                TypeCombinator::remove($scope->getType($expression), new ConstantBooleanType(false))
            ),
            AbsenceEnum::EMPTY_ARRAY => new Greater($this->createCall('count', $expression), new Int_(0)),
            AbsenceEnum::EMPTY_STRING => new Greater($this->createCall('strlen', $expression), new Int_(0)),
        };

        return $condition instanceof Expr ? $this->exprPrinter->printExpr($condition) : self::UNKNOWN_TYPE;
    }

    /** Null when a part of the type has no test of its own: mixed, iterable, callable, ... */
    private function createTypeCondition(Expr $expression, Type $wantedType): ?Expr
    {
        $conditions = [];
        foreach ($wantedType instanceof UnionType ? $wantedType->getTypes() : [$wantedType] as $type) {
            $condition = $this->createSingleTypeCondition($expression, $type);
            if ($condition instanceof Expr === false) {
                return null;
            }

            $conditions[$this->exprPrinter->printExpr($condition)] = $condition;
        }

        return array_reduce(
            $conditions,
            static fn(?Expr $left, Expr $right): Expr => $left instanceof Expr
                ? new BooleanOr($left, $right)
                : $right
        );
    }

    private function createSingleTypeCondition(Expr $expression, Type $type): ?Expr
    {
        return match (true) {
            $type->isTrue()->yes() => new Identical($expression, new ConstFetch(new Name('true'))),
            $type->isBoolean()->yes() => $this->createCall('is_bool', $expression),
            $type->isString()->yes() => $this->createCall('is_string', $expression),
            $type->isInteger()->yes() => $this->createCall('is_int', $expression),
            $type->isFloat()->yes() => $this->createCall('is_float', $expression),
            $type->isArray()->yes() => $this->createCall('is_array', $expression),
            $type->isObject()->yes() => $this->createObjectCondition($expression, $type),
            default => null,
        };
    }

    private function createObjectCondition(Expr $expression, Type $type): Expr
    {
        $condition = null;
        foreach ($type->getObjectClassReflections() as $classReflection) {
            if ($classReflection->isAnonymous()) {
                return $this->createCall('is_object', $expression);
            }

            $instanceof = new Instanceof_($expression, new FullyQualified($classReflection->getName()));
            $condition = $condition instanceof Expr ? new BooleanAnd($condition, $instanceof) : $instanceof;
        }

        return $condition ?? $this->createCall('is_object', $expression);
    }

    private function createCall(string $function, Expr $expression): FuncCall
    {
        return new FuncCall(new Name($function), [new Arg($expression)]);
    }
}
