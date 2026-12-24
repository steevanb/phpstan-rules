<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Unit\Condition;

use PhpParser\Node\Expr\Variable;
use PHPStan\Analyser\Scope;
use PHPStan\Node\Printer\ExprPrinter;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\Type;
use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider,
};
use Steevanb\PhpStanRules\Condition\{
    AbsenceComparison,
    AbsenceEnum,
    WantedConditionPrinter,
};

#[CoversClass(WantedConditionPrinter::class)]
final class WantedConditionPrinterTest extends PHPStanTestCase
{
    private const string UNKNOWN_TYPE = 'its type with is_string(), is_int(), is_float(), is_array() or instanceof';

    /** @return iterable<string, array{string, AbsenceEnum, string}> */
    public static function typeDataProvider(): iterable
    {
        foreach (['null' => AbsenceEnum::NULL, 'false' => AbsenceEnum::FALSE] as $name => $absence) {
            yield 'string|' . $name => ['string|' . $name, $absence, 'is_string($a)'];
            yield 'non-empty-string|' . $name => ['non-empty-string|' . $name, $absence, 'is_string($a)'];
            yield 'int|' . $name => ['int|' . $name, $absence, 'is_int($a)'];
            yield 'int<1, 5>|' . $name => ['int<1, 5>|' . $name, $absence, 'is_int($a)'];
            yield 'float|' . $name => ['float|' . $name, $absence, 'is_float($a)'];
            yield 'array|' . $name => ['array<string>|' . $name, $absence, 'is_array($a)'];
            yield 'list|' . $name => ['list<int>|' . $name, $absence, 'is_array($a)'];
            yield 'object|' . $name => ['object|' . $name, $absence, 'is_object($a)'];
            yield 'class|' . $name => ['\DateTime|' . $name, $absence, '$a instanceof \DateTime'];
            yield 'enum|' . $name => ['\RoundingMode|' . $name, $absence, '$a instanceof \RoundingMode'];
            yield 'int|float|' . $name => ['int|float|' . $name, $absence, 'is_int($a) || is_float($a)'];
            yield 'literals|' . $name => ["'a'|'b'|1|2|" . $name, $absence, 'is_string($a) || is_int($a)'];
            yield 'classes|' . $name => [
                '\DateTime|\DateTimeZone|' . $name,
                $absence,
                '$a instanceof \DateTime || $a instanceof \DateTimeZone',
            ];
            yield 'callable|' . $name => ['callable|' . $name, $absence, self::UNKNOWN_TYPE];
            yield 'string|callable|' . $name => ['string|callable|' . $name, $absence, self::UNKNOWN_TYPE];
            yield 'mixed without ' . $name => ['mixed', $absence, self::UNKNOWN_TYPE];
            yield 'only ' . $name => [$name, $absence, self::UNKNOWN_TYPE];
        }

        yield 'bool|null' => ['bool|null', AbsenceEnum::NULL, 'is_bool($a)'];
        yield 'true|null' => ['true|null', AbsenceEnum::NULL, '$a === true'];
        yield 'bool without false' => ['bool', AbsenceEnum::FALSE, '$a === true'];
        yield 'array' => ['array<string>', AbsenceEnum::EMPTY_ARRAY, 'count($a) > 0'];
        yield 'string' => ['string', AbsenceEnum::EMPTY_STRING, 'strlen($a) > 0'];
    }

    #[DataProvider('typeDataProvider')]
    public function testPrint(string $type, AbsenceEnum $absence, string $expected): void
    {
        static::assertSame(
            $expected,
            $this->print(static::getContainer()->getByType(TypeStringResolver::class)->resolve($type), $absence)
        );
    }

    private function print(Type $type, AbsenceEnum $absence): string
    {
        $scope = static::createStub(Scope::class);
        $scope->method('getType')->willReturn($type);

        return new WantedConditionPrinter(static::getContainer()->getByType(ExprPrinter::class))
            ->print(new AbsenceComparison(new Variable('a'), $absence), $scope);
    }
}
