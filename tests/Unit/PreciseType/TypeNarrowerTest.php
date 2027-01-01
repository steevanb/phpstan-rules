<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Unit\PreciseType;

use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\{
    IntegerType,
    MixedType,
    VerbosityLevel,
};
use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider,
};
use Steevanb\PhpStanRules\PreciseType\{
    CommonObjectTypeFinder,
    RefinementEnum,
    TypeGeneralizer,
    TypeNarrower,
};

#[CoversClass(TypeNarrower::class)]
final class TypeNarrowerTest extends PHPStanTestCase
{
    /** @return iterable<non-empty-string, array{string, string, string, list<RefinementEnum>}> */
    public static function narrowedDataProvider(): iterable
    {
        $cases = [
            // mixed
            ['mixed', 'int', 'int', [RefinementEnum::MIXED]],
            ['mixed', '1', 'int', [RefinementEnum::MIXED]],
            ['mixed', '1|2', 'int', [RefinementEnum::MIXED]],
            ['mixed', "'a'", 'string', [RefinementEnum::MIXED]],
            ['mixed', 'true', 'bool', [RefinementEnum::MIXED]],
            ['mixed', '1.5', 'float', [RefinementEnum::MIXED]],
            ['mixed', 'int|null', 'int|null', [RefinementEnum::MIXED]],
            ['mixed', 'int|string', 'int|string', [RefinementEnum::MIXED]],
            ['mixed', 'array<mixed>', 'array<mixed>', [RefinementEnum::MIXED]],
            ['mixed', 'array', 'array<mixed>', [RefinementEnum::MIXED]],
            ['mixed', 'object', 'object', [RefinementEnum::MIXED]],
            ['mixed', 'DateTime', 'DateTime', [RefinementEnum::MIXED]],
            ['mixed', 'LogicException|RuntimeException', 'Exception', [RefinementEnum::MIXED]],
            ['mixed', 'Closure(int): int', 'Closure(int): int', [RefinementEnum::MIXED]],

            // object
            ['object', 'DateTime', 'DateTime', [RefinementEnum::OBJECT]],
            ['object|null', 'DateTime|null', 'DateTime|null', [RefinementEnum::OBJECT]],
            ['object', 'DateTime|DateTimeImmutable', 'DateTimeInterface', [RefinementEnum::OBJECT]],
            ['object|string', 'DateTime|string', 'DateTime|string', [RefinementEnum::OBJECT]],
            ['list<object>', 'list<DateTime>', 'list<DateTime>', [RefinementEnum::OBJECT]],

            // Concrete class
            ['DateTimeInterface', 'DateTime', 'DateTime', [RefinementEnum::CONCRETE_CLASS]],
            ['DateTimeInterface|null', 'DateTime', 'DateTime|null', [RefinementEnum::CONCRETE_CLASS]],
            [
                'array<int, DateTimeInterface>',
                'array<int, DateTime>',
                'array<int, DateTime>',
                [RefinementEnum::CONCRETE_CLASS],
            ],
            ['Traversable<int, int>', 'ArrayIterator<never, never>', 'ArrayIterator', [RefinementEnum::CONCRETE_CLASS]],

            // Array shape
            ['array<string, int>', 'array{a: 1}', 'array{a: int}', [RefinementEnum::ARRAY_SHAPE]],
            ['array<string, mixed>', "array{a: 1, b: 'c'}", 'array{a: int, b: string}', [RefinementEnum::ARRAY_SHAPE]],
            ['array<string, int>', 'array{a: 1, b?: 2}', 'array{a: int, b?: int}', [RefinementEnum::ARRAY_SHAPE]],
            ['array<string, int>', 'array{}|array{a: 1}', 'array{}|array{a: int}', [RefinementEnum::ARRAY_SHAPE]],
            ['non-empty-array<string, int>', 'array{a: 1}', 'array{a: int}', [RefinementEnum::ARRAY_SHAPE]],
            ['array<string, int>|null', 'array{a: 1}|null', 'array{a: int}|null', [RefinementEnum::ARRAY_SHAPE]],
            ['array<mixed>', 'array{5: 1}', 'array{5: int}', [RefinementEnum::ARRAY_SHAPE]],
            [
                'array<string, object>',
                'array{a: DateTime|DateTimeImmutable}',
                'array{a: DateTimeInterface}',
                [RefinementEnum::ARRAY_SHAPE],
            ],

            // List
            ['array<string>', 'list<string>', 'list<string>', [RefinementEnum::LIST]],
            ['array<int, string>', 'list<string>', 'list<string>', [RefinementEnum::LIST]],
            ['non-empty-array<string>', 'non-empty-list<string>', 'non-empty-list<string>', [RefinementEnum::LIST]],
            ['array<string>|null', 'list<string>|null', 'list<string>|null', [RefinementEnum::LIST]],
            [
                'array<string>',
                'array{string, string}',
                'non-empty-list<string>',
                [RefinementEnum::LIST, RefinementEnum::NON_EMPTY_ARRAY],
            ],
            [
                'array<mixed>',
                'non-empty-list<string>',
                'non-empty-list<string>',
                [RefinementEnum::MIXED, RefinementEnum::LIST, RefinementEnum::NON_EMPTY_ARRAY],
            ],

            // Key and emptiness
            ['array<int>', 'array<string, int>', 'array<string, int>', [RefinementEnum::ARRAY_KEY]],
            ['array<int>', 'array<int, int>', 'array<int, int>', [RefinementEnum::ARRAY_KEY]],
            ['array<int>', "array<'a'|'b', int>", 'array<string, int>', [RefinementEnum::ARRAY_KEY]],
            ['list<int>', 'non-empty-list<int>', 'non-empty-list<int>', [RefinementEnum::NON_EMPTY_ARRAY]],
            [
                'array<string, int>',
                'non-empty-array<string, int>',
                'non-empty-array<string, int>',
                [RefinementEnum::NON_EMPTY_ARRAY],
            ],

            // Values
            ['list<mixed>', 'list<int>', 'list<int>', [RefinementEnum::MIXED]],
            ['list<list<mixed>>', 'list<list<int>>', 'list<list<int>>', [RefinementEnum::MIXED]],
            ['array{a: mixed}', 'array{a: 1}', 'array{a: int}', [RefinementEnum::MIXED]],
            ['array{a?: mixed}', 'array{a: 1}', 'array{a?: int}', [RefinementEnum::MIXED]],

            // Strings
            ['string', 'class-string', 'class-string', [RefinementEnum::CLASS_STRING]],
            ['string', 'class-string<DateTime>', 'class-string<DateTime>', [RefinementEnum::CLASS_STRING]],
            ['class-string', 'class-string<DateTime>', 'class-string<DateTime>', [RefinementEnum::CLASS_STRING]],
            [
                'string',
                'class-string<DateTime>|class-string<DateTimeImmutable>',
                'class-string<DateTimeInterface>',
                [RefinementEnum::CLASS_STRING],
            ],
            ['string', 'numeric-string', 'numeric-string', [RefinementEnum::NUMERIC_STRING]],
            ['non-empty-string', 'numeric-string', 'numeric-string', [RefinementEnum::NUMERIC_STRING]],
            ['string', 'non-empty-string', 'non-empty-string', [RefinementEnum::NON_EMPTY_STRING]],
            ['string', 'non-falsy-string', 'non-empty-string', [RefinementEnum::NON_EMPTY_STRING]],
            ['string|null', 'non-empty-string|null', 'non-empty-string|null', [RefinementEnum::NON_EMPTY_STRING]],
            ['int|string', 'int|non-empty-string', 'int|non-empty-string', [RefinementEnum::NON_EMPTY_STRING]],

            // Ranges
            ['int', 'int<0, max>', 'int<0, max>', [RefinementEnum::INT_RANGE]],
            ['int', 'int<min, -1>', 'int<min, -1>', [RefinementEnum::INT_RANGE]],
            ['int', 'int<1, max>|0', 'int<0, max>', [RefinementEnum::INT_RANGE]],
            ['int<0, max>', 'int<1, max>', 'int<1, max>', [RefinementEnum::INT_RANGE]],
            ['int|null', 'int<0, max>|null', 'int<0, max>|null', [RefinementEnum::INT_RANGE]],
        ];

        foreach ($cases as $case) {
            yield $case[0] . ' with ' . $case[1] => $case;
        }
    }

    /** @return iterable<non-empty-string, array{string, string}> */
    public static function preciseDataProvider(): iterable
    {
        $cases = [
            ['mixed', 'mixed'],
            ['mixed', 'never'],
            ['mixed', 'null'],
            ['int', '1'],
            ['int', '1|2'],
            ['int', 'int'],
            ['int', 'mixed'],
            ['int|null', 'int'],
            ['int|string', 'int'],
            ['int<1, max>', 'int<0, max>'],
            ['1|2', '1'],
            ['float', 'int<0, max>'],
            ['string', "'a'"],
            ['string', "'DateTime'"],
            ['string', 'lowercase-string'],
            ['string', 'literal-string'],
            ["'a'|'b'", "'a'"],
            ['non-falsy-string', 'non-falsy-string'],
            ['class-string', 'class-string'],
            ['class-string<DateTimeInterface>', 'class-string<DateTime>'],
            ['object', 'object'],
            ['DateTime', 'DateTime'],
            ['DateTimeInterface', 'DateTimeInterface'],
            ['DateTimeInterface', 'DateTime|DateTimeImmutable'],
            ['Countable&Traversable', 'ArrayObject<int, int>'],
            ['IteratorAggregate<int, int|string>', 'ArrayObject<int, int>|ArrayObject<int, string>'],
            ['ArrayObject<int, mixed>', 'ArrayObject<int, int>'],
            ['array', 'list<int>'],
            ['array', 'array{a: 1}'],
            ['array<mixed>', 'array<mixed>'],
            ['list<string>', 'array{}'],
            ['list<string>', 'list<string>'],
            ['list<int|string>', 'list<int>'],
            ['array<int, string>', 'array<int, string>'],
            ['array<string, int>', 'array<string, int>'],
            ['array{a: int}', 'array{a: 1}'],
            ['array{a: int, b?: int}', 'array{a: 1}'],
            ['array{a: int}|array{b: int}', 'array{a: 1}'],
            ['iterable<mixed>', 'list<int>'],
            ['callable(): mixed', 'Closure(): int'],
        ];

        foreach ($cases as $case) {
            yield $case[0] . ' with ' . $case[1] => $case;
        }
    }

    /** @return iterable<non-empty-string, array{string, string, string, list<RefinementEnum>}> */
    public static function abstractionDataProvider(): iterable
    {
        yield 'interface' => ['DateTimeInterface', 'DateTime', 'DateTimeInterface', []];
        yield 'interface in a list' => ['list<DateTimeInterface>', 'list<DateTime>', 'list<DateTimeInterface>', []];
        yield 'object' => ['object', 'DateTime', 'DateTime', [RefinementEnum::OBJECT]];
        yield 'mixed' => ['mixed', 'DateTime', 'DateTime', [RefinementEnum::MIXED]];
        yield 'list of interface' => [
            'array<DateTimeInterface>',
            'list<DateTime>',
            'list<DateTimeInterface>',
            [RefinementEnum::LIST],
        ];
        yield 'mock' => [
            'object',
            'DateTime&PHPUnit\Framework\MockObject\MockObject',
            'DateTime',
            [RefinementEnum::OBJECT],
        ];
        yield 'stub' => [
            'mixed',
            'DateTime&PHPUnit\Framework\MockObject\Stub',
            'DateTime',
            [RefinementEnum::MIXED],
        ];
    }

    /** @return iterable<non-empty-string, array{string, string, string, list<RefinementEnum>}> */
    public static function allowedRefinementsDataProvider(): iterable
    {
        yield 'mixed' => ['mixed', 'int<0, max>', 'int<0, max>', [RefinementEnum::MIXED]];
        yield 'object' => ['object', 'DateTime', 'DateTime', [RefinementEnum::OBJECT]];
        yield 'list, without its emptiness' => [
            'array<string>',
            'non-empty-list<non-empty-string>',
            'list<string>',
            [RefinementEnum::LIST],
        ];
        yield 'concrete class' => ['DateTimeInterface', 'DateTime', 'DateTimeInterface', []];
        yield 'array shape' => ['array<string, int>', 'array{a: 1}', 'array<string, int>', []];
        yield 'array key' => ['array<int>', 'array<string, int>', 'array<int>', []];
        yield 'class-string' => ['string', 'class-string', 'string', []];
        yield 'integer range' => ['int', 'int<0, max>', 'int', []];
    }

    /** @param list<RefinementEnum> $expectedRefinements */
    #[DataProvider('narrowedDataProvider')]
    public function testNarrowed(
        string $declaredType,
        string $inferredType,
        string $expectedType,
        array $expectedRefinements,
    ): void {
        $this->assertNarrowed(
            $declaredType,
            $inferredType,
            $expectedType,
            $expectedRefinements,
            false,
            RefinementEnum::cases(),
        );
    }

    #[DataProvider('preciseDataProvider')]
    public function testPrecise(string $declaredType, string $inferredType): void
    {
        $this->assertNarrowed($declaredType, $inferredType, $declaredType, [], false, RefinementEnum::cases());
    }

    public function testMissingTypeIsNotNarrowed(): void
    {
        $declaredType = new MixedType();

        static::assertSame(
            $declaredType,
            new TypeNarrower(new TypeGeneralizer(), new CommonObjectTypeFinder())
                ->narrow($declaredType, new IntegerType(), false, RefinementEnum::cases())
                ->type
        );
    }

    /** @param list<RefinementEnum> $expectedRefinements */
    #[DataProvider('abstractionDataProvider')]
    public function testAbstractionAllowed(
        string $declaredType,
        string $inferredType,
        string $expectedType,
        array $expectedRefinements,
    ): void {
        $this->assertNarrowed(
            $declaredType,
            $inferredType,
            $expectedType,
            $expectedRefinements,
            true,
            RefinementEnum::cases(),
        );
    }

    /** @param list<RefinementEnum> $expectedRefinements */
    #[DataProvider('allowedRefinementsDataProvider')]
    public function testAllowedRefinements(
        string $declaredType,
        string $inferredType,
        string $expectedType,
        array $expectedRefinements,
    ): void {
        $this->assertNarrowed(
            $declaredType,
            $inferredType,
            $expectedType,
            $expectedRefinements,
            false,
            [RefinementEnum::MIXED, RefinementEnum::OBJECT, RefinementEnum::LIST],
        );
    }

    /**
     * @param list<RefinementEnum> $expectedRefinements
     * @param non-empty-list<RefinementEnum> $allowedRefinements
     */
    private function assertNarrowed(
        string $declaredType,
        string $inferredType,
        string $expectedType,
        array $expectedRefinements,
        bool $isAbstractionAllowed,
        array $allowedRefinements,
    ): void {
        $typeStringResolver = static::getContainer()->getByType(TypeStringResolver::class);
        $narrowedType = new TypeNarrower(new TypeGeneralizer(), new CommonObjectTypeFinder())->narrow(
            $typeStringResolver->resolve($declaredType),
            $typeStringResolver->resolve($inferredType),
            $isAbstractionAllowed,
            $allowedRefinements,
        );

        static::assertSame(
            $typeStringResolver->resolve($expectedType)->describe(VerbosityLevel::precise()),
            $narrowedType->type->describe(VerbosityLevel::precise())
        );
        static::assertSame($expectedRefinements, $narrowedType->refinements);
    }
}
