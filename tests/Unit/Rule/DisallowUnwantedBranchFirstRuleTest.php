<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Unit\Rule;

use PHPStan\Analyser\Error;
use PHPStan\Node\Printer\ExprPrinter;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider,
};
use Steevanb\PhpStanRules\{
    Condition\AbsenceComparisonFactory,
    Condition\WantedConditionPrinter,
    Rule\DisallowUnwantedBranchFirstRule,
};

/** @extends RuleTestCase<DisallowUnwantedBranchFirstRule> */
#[CoversClass(DisallowUnwantedBranchFirstRule::class)]
final class DisallowUnwantedBranchFirstRuleTest extends RuleTestCase
{
    private const string WANTED = ' is not the wanted one, test what is wanted and swap the branches: ';

    private const string UNKNOWN_TYPE = 'its type with is_string(), is_int(), is_float(), is_array() or instanceof.';

    /** @return iterable<string, array{string, array<string, int>}> */
    public static function identifierDataProvider(): iterable
    {
        yield 'Ternary' => ['TernaryFixture', ['steevanb.unwantedTernaryBranchFirst' => 12]];
        yield 'If' => ['IfFixture', ['steevanb.unwantedIfBranchFirst' => 8]];
        yield 'Instanceof' => [
            'InstanceofFixture',
            [
                'steevanb.unwantedIfBranchFirst' => 3,
                'steevanb.unwantedTernaryBranchFirst' => 3,
            ],
        ];
    }

    public function testTernary(): void
    {
        $this->analyse(
            [$this->getFixture('TernaryFixture')],
            [
                ['The first branch of $date === null' . self::WANTED . '$date instanceof \DateTimeImmutable.', 18],
                ['The first branch of $error === null' . self::WANTED . 'is_string($error).', 19],
                ['The first branch of $value === \'\'' . self::WANTED . 'strlen($value) > 0.', 20],
                ['The first branch of $lines === []' . self::WANTED . 'count($lines) > 0.', 21],
                ['The first branch of $timestamp === false' . self::WANTED . 'is_int($timestamp).', 22],
                ['The first branch of $mixed === null' . self::WANTED . self::UNKNOWN_TYPE, 23],
                ['The first branch of null === $date' . self::WANTED . '$date instanceof \DateTimeImmutable.', 24],
                ['The first branch of \'\' === $value' . self::WANTED . 'strlen($value) > 0.', 25],
                ['The first branch of $error == null' . self::WANTED . 'is_string($error).', 26],
                ['The first branch of $error === null' . self::WANTED . 'is_string($error).', 27],
                ['The first branch of $error === null' . self::WANTED . 'is_string($error).', 28],
                ['The first branch of $date === null' . self::WANTED . '$date instanceof \DateTimeImmutable.', 30],
            ]
        );
    }

    public function testIf(): void
    {
        $this->analyse(
            [$this->getFixture('IfFixture')],
            [
                ['The first branch of $date === null' . self::WANTED . '$date instanceof \DateTimeImmutable.', 17],
                ['The first branch of $error == null' . self::WANTED . 'is_string($error).', 23],
                ['The first branch of \'\' === $value' . self::WANTED . 'strlen($value) > 0.', 29],
                ['The first branch of $lines === []' . self::WANTED . 'count($lines) > 0.', 35],
                ['The first branch of $timestamp === false' . self::WANTED . 'is_int($timestamp).', 41],
                ['The first branch of $error === null' . self::WANTED . 'is_string($error).', 48],
                ['The first branch of $error === null' . self::WANTED . 'is_string($error).', 55],
                ['The first branch of $error === null' . self::WANTED . 'is_string($error).', 65],
            ]
        );
    }

    public function testInstanceof(): void
    {
        $this->analyse(
            [$this->getFixture('InstanceofFixture')],
            [
                [
                    'The first branch of $date instanceof \DateTimeImmutable === false'
                        . self::WANTED
                        . '$date instanceof \DateTimeImmutable.',
                    11,
                ],
                [
                    'The first branch of false === $date instanceof \DateTimeImmutable'
                        . self::WANTED
                        . '$date instanceof \DateTimeImmutable.',
                    17,
                ],
                [
                    'The first branch of !$date instanceof \DateTimeImmutable'
                        . self::WANTED
                        . '$date instanceof \DateTimeImmutable.',
                    23,
                ],
                [
                    'The first branch of $date instanceof \DateTimeImmutable === false'
                        . self::WANTED
                        . '$date instanceof \DateTimeImmutable.',
                    29,
                ],
                [
                    'The first branch of !$date instanceof \DateTimeImmutable'
                        . self::WANTED
                        . '$date instanceof \DateTimeImmutable.',
                    30,
                ],
                [
                    'The first branch of $date instanceof \DateTimeImmutable == false'
                        . self::WANTED
                        . '$date instanceof \DateTimeImmutable.',
                    31,
                ],
            ]
        );
    }

    public function testAllowed(): void
    {
        $this->analyse([$this->getFixture('AllowedFixture')], []);
    }

    /** @param array<string, int> $expectedCounts */
    #[DataProvider('identifierDataProvider')]
    public function testIdentifier(string $fixture, array $expectedCounts): void
    {
        $identifiers = array_map(
            static fn(Error $error): string => (string) $error->getIdentifier(),
            $this->gatherAnalyserErrors([$this->getFixture($fixture)])
        );

        static::assertSame($expectedCounts, array_count_values($identifiers));
    }

    #[\Override]
    protected function getRule(): Rule
    {
        $exprPrinter = static::getContainer()->getByType(ExprPrinter::class);

        return new DisallowUnwantedBranchFirstRule(
            new AbsenceComparisonFactory(),
            new WantedConditionPrinter($exprPrinter),
            $exprPrinter,
        );
    }

    /** @return non-empty-string */
    private function getFixture(string $fixture): string
    {
        return dirname(__DIR__, 2) . '/Fixture/Rule/DisallowUnwantedBranchFirst/' . $fixture . '.php';
    }
}
