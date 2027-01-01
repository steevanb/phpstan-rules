<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Unit\PreciseType;

use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider,
};
use PHPUnit\Framework\TestCase;
use Steevanb\PhpStanRules\PreciseType\RefinementEnum;

#[CoversClass(RefinementEnum::class)]
final class RefinementEnumTest extends TestCase
{
    /** @return iterable<non-empty-string, array{RefinementEnum, non-empty-string, non-empty-string}> */
    public static function refinementDataProvider(): iterable
    {
        yield 'mixed' => [RefinementEnum::MIXED, 'mixed', 'the type behind mixed is known'];
        yield 'object' => [RefinementEnum::OBJECT, 'object', 'the class behind object is known'];
        yield 'concrete class' => [
            RefinementEnum::CONCRETE_CLASS,
            'concreteClass',
            'it is always the same class',
        ];
        yield 'array shape' => [RefinementEnum::ARRAY_SHAPE, 'arrayShape', 'the keys of the array are known'];
        yield 'list' => [RefinementEnum::LIST, 'list', 'the array is always a list'];
        yield 'array key' => [RefinementEnum::ARRAY_KEY, 'arrayKey', 'the type of the array keys is known'];
        yield 'non empty array' => [RefinementEnum::NON_EMPTY_ARRAY, 'nonEmptyArray', 'the array is never empty'];
        yield 'class-string' => [
            RefinementEnum::CLASS_STRING,
            'classString',
            'the string is always the name of a class',
        ];
        yield 'numeric-string' => [RefinementEnum::NUMERIC_STRING, 'numericString', 'the string is always numeric'];
        yield 'non-empty-string' => [
            RefinementEnum::NON_EMPTY_STRING,
            'nonEmptyString',
            'the string is never empty',
        ];
        yield 'int range' => [RefinementEnum::INT_RANGE, 'intRange', 'the range of the integer is known'];
    }

    /**
     * @param non-empty-string $expectedIdentifier
     * @param non-empty-string $expectedReason
     */
    #[DataProvider('refinementDataProvider')]
    public function testRefinement(
        RefinementEnum $refinement,
        string $expectedIdentifier,
        string $expectedReason,
    ): void {
        static::assertSame($expectedIdentifier, $refinement->value);
        static::assertSame($expectedReason, $refinement->getReason());
    }

    public function testEveryRefinementIsTested(): void
    {
        static::assertCount(
            count(RefinementEnum::cases()),
            iterator_to_array(static::refinementDataProvider())
        );
    }
}
