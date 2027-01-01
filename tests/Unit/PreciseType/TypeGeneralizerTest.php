<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Unit\PreciseType;

use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\{
    Accessory\HasOffsetType,
    Constant\ConstantStringType,
    TypeCombinator,
    VerbosityLevel,
};
use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider,
};
use Steevanb\PhpStanRules\PreciseType\TypeGeneralizer;

#[CoversClass(TypeGeneralizer::class)]
final class TypeGeneralizerTest extends PHPStanTestCase
{
    /** @return iterable<non-empty-string, array{string, string}> */
    public static function typeDataProvider(): iterable
    {
        $cases = [
            ['1', 'int'],
            ['1|2|3', 'int'],
            ['1.5', 'float'],
            ['true', 'bool'],
            ["'a'", 'string'],
            ["'a'|1|null", 'int|string|null'],
            ['null', 'null'],
            ['mixed', 'mixed'],
            ['int<0, max>', 'int<0, max>'],
            ['int<0, max>|-5', 'int'],
            ['RoundingMode::HalfEven', 'RoundingMode'],
            ['non-empty-string', 'non-empty-string'],
            ['non-falsy-string', 'non-empty-string'],
            ['numeric-string', 'numeric-string'],
            ['non-falsy-string&numeric-string', 'numeric-string'],
            ['lowercase-string', 'string'],
            ['uppercase-string', 'string'],
            ['literal-string', 'string'],
            ['lowercase-string&non-empty-string', 'non-empty-string'],
            ['class-string', 'class-string'],
            ['class-string<DateTime>', 'class-string<DateTime>'],
            ['class-string<DateTime>&literal-string', 'class-string<DateTime>'],
            ['array', 'array<mixed>'],
            ['array{}', 'array{}'],
            ['array{1, 2}', 'non-empty-list<int>'],
            ["array{1, 'a'}", 'non-empty-list<int|string>'],
            ['array{0?: 1}', 'list<int>'],
            ["array{a: 1, b?: 'c'}", 'array{a: int, b?: string}'],
            ['array{a: array{1, 2}}', 'array{a: non-empty-list<int>}'],
            ["array<'a'|'b', 1>", 'array<string, int>'],
            ['array<1|2, 1>', 'array<int, int>'],
            ['list<1|2>', 'list<int>'],
            ['non-empty-list<non-falsy-string>', 'non-empty-list<non-empty-string>'],
            ['non-empty-array<string, 1>', 'non-empty-array<string, int>'],
            ['array{a: 1}|array{a: 2}', 'array{a: int}'],
            ['array<int<0, max>, 1>', 'array<int, int>'],
            ['array<non-empty-string, 1>', 'array<string, int>'],
            ['DateTime', 'DateTime'],
            ['ArrayObject<int, 1>', 'ArrayObject<int, int>'],
        ];

        foreach ($cases as $case) {
            yield $case[0] => $case;
        }
    }

    /** @return iterable<non-empty-string, array{string, string}> */
    public static function mockDataProvider(): iterable
    {
        $mock = 'PHPUnit\Framework\MockObject\MockObject';

        yield 'mock' => ['DateTime&' . $mock, 'DateTime'];
        yield 'stub' => ['DateTime&PHPUnit\Framework\MockObject\Stub', 'DateTime'];
        yield 'mock or null' => ['(DateTime&' . $mock . ')|null', 'DateTime|null'];
        yield 'list of mocks' => ['list<DateTime&' . $mock . '>', 'list<DateTime>'];
        yield 'mock without class' => [$mock, $mock];
        yield 'intersection without mock' => ['Countable&Traversable', 'Countable&Traversable'];
        yield 'string' => ['non-empty-string', 'non-empty-string'];
        yield 'list' => ['non-empty-list<int>', 'non-empty-list<int>'];
    }

    #[DataProvider('typeDataProvider')]
    public function testGeneralize(string $type, string $expectedType): void
    {
        $typeStringResolver = static::getContainer()->getByType(TypeStringResolver::class);

        static::assertSame(
            $typeStringResolver->resolve($expectedType)->describe(VerbosityLevel::precise()),
            new TypeGeneralizer()
                ->generalize($typeStringResolver->resolve($type))
                ->describe(VerbosityLevel::precise())
        );
    }

    /** After array_key_exists('a', $array), for example. */
    public function testArrayWithKnownKeyIsArray(): void
    {
        static::assertSame(
            'non-empty-array<string, int>',
            new TypeGeneralizer()
                ->generalize(
                    TypeCombinator::intersect(
                        static::getContainer()->getByType(TypeStringResolver::class)->resolve('array<string, int>'),
                        new HasOffsetType(new ConstantStringType('a'))
                    )
                )
                ->describe(VerbosityLevel::precise())
        );
    }

    #[DataProvider('mockDataProvider')]
    public function testRemoveMocks(string $type, string $expectedType): void
    {
        $typeStringResolver = static::getContainer()->getByType(TypeStringResolver::class);

        static::assertSame(
            $typeStringResolver->resolve($expectedType)->describe(VerbosityLevel::precise()),
            new TypeGeneralizer()
                ->removeMocks($typeStringResolver->resolve($type))
                ->describe(VerbosityLevel::precise())
        );
    }
}
