<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Unit\Condition;

use PhpParser\Node\{
    ArrayItem,
    Expr,
    Expr\Array_,
    Expr\BinaryOp\Identical,
    Expr\ConstFetch,
    Expr\Variable,
    Name,
    Name\FullyQualified,
    Scalar\Int_,
    Scalar\String_,
};
use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider,
};
use PHPUnit\Framework\TestCase;
use Steevanb\PhpStanRules\Condition\{
    AbsenceComparisonFactory,
    AbsenceEnum,
};

#[CoversClass(AbsenceComparisonFactory::class)]
final class AbsenceComparisonFactoryTest extends TestCase
{
    /** @return iterable<string, array{Expr, AbsenceEnum}> */
    public static function absenceDataProvider(): iterable
    {
        yield 'null' => [new ConstFetch(new Name('null')), AbsenceEnum::NULL];
        yield 'NULL' => [new ConstFetch(new Name('NULL')), AbsenceEnum::NULL];
        yield '\null' => [new ConstFetch(new FullyQualified('null')), AbsenceEnum::NULL];
        yield 'false' => [new ConstFetch(new Name('false')), AbsenceEnum::FALSE];
        yield 'empty array' => [new Array_(), AbsenceEnum::EMPTY_ARRAY];
        yield 'empty string' => [new String_(''), AbsenceEnum::EMPTY_STRING];
    }

    /** @return iterable<string, array{Expr}> */
    public static function noAbsenceDataProvider(): iterable
    {
        yield 'variable' => [new Variable('b')];
        yield 'true' => [new ConstFetch(new Name('true'))];
        yield 'constant' => [new ConstFetch(new Name('PHP_INT_MAX'))];
        yield 'zero' => [new Int_(0)];
        yield 'space' => [new String_(' ')];
        yield '"0"' => [new String_('0')];
        yield 'array of one item' => [new Array_([new ArrayItem(new String_(''))])];
    }

    #[DataProvider('absenceDataProvider')]
    public function testAbsenceOnTheRight(Expr $operand, AbsenceEnum $expectedAbsence): void
    {
        $expression = new Variable('a');
        $comparison = new AbsenceComparisonFactory()->create(new Identical($expression, $operand));

        static::assertSame($expression, $comparison?->expression);
        static::assertSame($expectedAbsence, $comparison->absence);
    }

    #[DataProvider('absenceDataProvider')]
    public function testAbsenceOnTheLeft(Expr $operand, AbsenceEnum $expectedAbsence): void
    {
        $expression = new Variable('a');
        $comparison = new AbsenceComparisonFactory()->create(new Identical($operand, $expression));

        static::assertSame($expression, $comparison?->expression);
        static::assertSame($expectedAbsence, $comparison->absence);
    }

    #[DataProvider('noAbsenceDataProvider')]
    public function testNoAbsence(Expr $operand): void
    {
        static::assertNull(new AbsenceComparisonFactory()->create(new Identical(new Variable('a'), $operand)));
    }
}
