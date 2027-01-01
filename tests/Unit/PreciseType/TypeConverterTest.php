<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Unit\PreciseType;

use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\{
    Constant\ConstantStringType,
    Generic\TemplateType,
    Generic\TemplateTypeFactory,
    Generic\TemplateTypeScope,
    Generic\TemplateTypeVariance,
    IntegerType,
    MixedType,
    OffsetAccessType,
    StaticType,
    Type,
    VerbosityLevel,
};
use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider,
};
use Steevanb\PhpStanRules\PreciseType\TypeConverter;

#[CoversClass(TypeConverter::class)]
final class TypeConverterTest extends PHPStanTestCase
{
    /** @return iterable<non-empty-string, array{non-empty-string}> */
    public static function typeDataProvider(): iterable
    {
        foreach (
            [
                'int',
                '1',
                'int<0, max>',
                'int<0, max>|null',
                'int|string',
                "'a'",
                "'it''s \\n'|'b'",
                'class-string<DateTime>',
                'array<mixed>',
                'array<string, int|string>',
                'non-empty-list<int|null>',
                "array{id: int, 'first name'?: string, 5: bool}",
                'array{}',
                'array{int, string}',
                'DateTime&Countable',
                '(DateTime&Countable)|null',
                'ArrayObject<int, list<string>>',
                'Closure(int, string=): (int|null)',
                'callable(): void',
                'iterable<int, string>',
                'RoundingMode::HalfEven',
                'object{id: int}',
            ] as $type
        ) {
            yield $type => [str_replace("''", "\\'", $type)];
        }
    }

    /** @return iterable<non-empty-string, array{string, string}> */
    public static function messageDataProvider(): iterable
    {
        yield 'scalar' => ['int|string|null', 'int|string|null'];
        yield 'class' => ['DateTime|null', '\DateTime|null'];
        yield 'class of a namespace' => [static::class, '\\' . static::class];
        yield 'class whose name starts as another' => ['DateTime|DateTimeImmutable', '\DateTime|\DateTimeImmutable'];
        yield 'list of class' => ['list<DateTime>', 'list<\DateTime>'];
        yield 'class-string' => ['class-string<DateTime>', 'class-string<\DateTime>'];
        yield 'shape' => ['array{date: DateTime, id?: int}', 'array{date: \DateTime, id?: int}'];
        yield 'generic class' => ['ArrayObject<int, DateTime>', '\ArrayObject<int, \DateTime>'];
    }

    /** @param non-empty-string $type */
    #[DataProvider('typeDataProvider')]
    public function testRoundTrip(string $type): void
    {
        $typeConverter = $this->getTypeConverter();
        $expectedType = $this->resolve($type);

        static::assertSame(
            $expectedType->describe(VerbosityLevel::precise()),
            $typeConverter
                ->toType($typeConverter->inferredTypeToString($expectedType))
                ->describe(VerbosityLevel::precise())
        );
        static::assertSame(
            $expectedType->describe(VerbosityLevel::precise()),
            $typeConverter
                ->toType((string) $typeConverter->declaredTypeToString($expectedType))
                ->describe(VerbosityLevel::precise())
        );
    }

    #[DataProvider('messageDataProvider')]
    public function testToMessage(string $type, string $expectedMessage): void
    {
        static::assertSame($expectedMessage, $this->getTypeConverter()->toMessage($this->resolve($type)));
    }

    public function testClassConstantIsClassString(): void
    {
        static::assertSame(
            'class-string<\DateTime>',
            $this->getTypeConverter()->inferredTypeToString(new ConstantStringType('DateTime', true))
        );
    }

    public function testLiteralNameOfClassIsString(): void
    {
        static::assertSame(
            "'DateTime'",
            $this->getTypeConverter()->inferredTypeToString(new ConstantStringType('DateTime'))
        );
    }

    /** PHPStan creates this type for trim('a'). */
    public function testClassStringOfUnknownClassIsString(): void
    {
        static::assertSame("'a'", $this->getTypeConverter()->inferredTypeToString(new ConstantStringType('a', true)));
    }

    public function testStaticIsItsClass(): void
    {
        $class = $this->createReflectionProvider()->getClass(\DateTime::class);

        static::assertSame('\DateTime', $this->getTypeConverter()->inferredTypeToString(new StaticType($class)));
    }

    public function testInferredTemplateIsItsBound(): void
    {
        static::assertSame('int', $this->getTypeConverter()->inferredTypeToString($this->createTemplateType()));
    }

    public function testInferredTypeWithTemplateIsResolved(): void
    {
        static::assertSame(
            'int',
            $this->getTypeConverter()->inferredTypeToString(
                new OffsetAccessType($this->resolve('array<string, int>'), $this->resolve('string'))
            )
        );
    }

    public function testDeclaredTemplateIsNotCompared(): void
    {
        static::assertNull($this->getTypeConverter()->declaredTypeToString($this->createTemplateType()));
    }

    public function testMissingTypeIsNotCompared(): void
    {
        static::assertNull($this->getTypeConverter()->declaredTypeToString(new MixedType()));
    }

    public function testExplicitMixedIsCompared(): void
    {
        static::assertSame('mixed', $this->getTypeConverter()->declaredTypeToString(new MixedType(true)));
    }

    private function createTemplateType(): TemplateType
    {
        return TemplateTypeFactory::create(
            TemplateTypeScope::createWithFunction('foo'),
            'T',
            new IntegerType(),
            TemplateTypeVariance::createInvariant(),
        );
    }

    private function getTypeConverter(): TypeConverter
    {
        return new TypeConverter(static::getContainer()->getByType(TypeStringResolver::class));
    }

    private function resolve(string $type): Type
    {
        return static::getContainer()->getByType(TypeStringResolver::class)->resolve($type);
    }
}
