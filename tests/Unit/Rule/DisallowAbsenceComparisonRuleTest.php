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
    Rule\DisallowAbsenceComparisonRule,
};

/** @extends RuleTestCase<DisallowAbsenceComparisonRule> */
#[CoversClass(DisallowAbsenceComparisonRule::class)]
final class DisallowAbsenceComparisonRuleTest extends RuleTestCase
{
    private const string WANTED = ' tests what is not wanted, test what is wanted: ';

    private const string WANTED_AND_SWAP = ' tests what is not wanted, test what is wanted and swap the branches: ';

    private const string UNKNOWN_TYPE = 'its type with is_string(), is_int(), is_float(), is_array() or instanceof.';

    /** @return iterable<string, array{string, array<string, int>}> */
    public static function identifierDataProvider(): iterable
    {
        yield 'NotNull' => ['NotNullFixture', ['steevanb.notNullComparison' => 19]];
        yield 'NotFalse' => ['NotFalseFixture', ['steevanb.notFalseComparison' => 10]];
        yield 'NotEmpty' => [
            'NotEmptyFixture',
            [
                'steevanb.notEmptyArrayComparison' => 3,
                'steevanb.notEmptyStringComparison' => 3,
            ],
        ];
        yield 'PregMatch' => ['PregMatchFixture', ['steevanb.notPregMatchComparison' => 4]];
    }

    public function testNotNull(): void
    {
        $this->analyse(
            [$this->getFixture('NotNullFixture')],
            [
                ['Condition $string !== null' . self::WANTED . 'is_string($string).', 31],
                ['Condition $int !== null' . self::WANTED . 'is_int($int).', 32],
                ['Condition $float !== null' . self::WANTED . 'is_float($float).', 33],
                ['Condition $bool !== null' . self::WANTED . 'is_bool($bool).', 34],
                ['Condition $array !== null' . self::WANTED . 'is_array($array).', 35],
                ['Condition $literal !== null' . self::WANTED . 'is_string($literal).', 36],
                ['Condition $date !== null' . self::WANTED . '$date instanceof \DateTimeImmutable.', 37],
                ['Condition $object !== null' . self::WANTED . 'is_object($object).', 38],
                ['Condition $scalars !== null' . self::WANTED . 'is_string($scalars) || is_int($scalars).', 39],
                [
                    'Condition $dateOrString !== null'
                        . self::WANTED
                        . '$dateOrString instanceof \DateTimeImmutable || is_string($dateOrString).',
                    40,
                ],
                [
                    'Condition $intersection !== null'
                        . self::WANTED
                        . '$intersection instanceof \Countable && $intersection instanceof \Iterator.',
                    41,
                ],
                ['Condition $iterable !== null' . self::WANTED . self::UNKNOWN_TYPE, 42],
                ['Condition $mixed !== null' . self::WANTED . self::UNKNOWN_TYPE, 43],
                ['Condition $self?->find() !== null' . self::WANTED . '$self?->find() instanceof \ArrayObject.', 44],
                [
                    'Condition ($string ?? $int) !== null'
                        . self::WANTED
                        . 'is_string($string ?? $int) || is_int($string ?? $int).',
                    45,
                ],
                [
                    'Condition ($found = $this->find()) !== null'
                        . self::WANTED
                        . '($found = $this->find()) instanceof \ArrayObject.',
                    46,
                ],
                ['Condition $string !== NULL' . self::WANTED . 'is_string($string).', 47],
                ['Condition $string !== \null' . self::WANTED . 'is_string($string).', 48],
                ['Condition $anonymous !== null' . self::WANTED . 'is_object($anonymous).', 50],
            ]
        );
    }

    public function testNotFalse(): void
    {
        $this->analyse(
            [$this->getFixture('NotFalseFixture')],
            [
                ['Condition strtotime($value) !== false' . self::WANTED . 'is_int(strtotime($value)).', 12],
                ['Condition strpos($value, \'a\') !== false' . self::WANTED . 'is_int(strpos($value, \'a\')).', 13],
                [
                    'Condition file_get_contents($value) !== false'
                        . self::WANTED
                        . 'is_string(file_get_contents($value)).',
                    14,
                ],
                ['Condition file($value) !== false' . self::WANTED . 'is_array(file($value)).', 15],
                [
                    'Condition array_search(\'a\', $lines, true) !== false'
                        . self::WANTED
                        . 'is_int(array_search(\'a\', $lines, true)) || is_string(array_search(\'a\', $lines, true)).',
                    16,
                ],
                ['Condition $date !== false' . self::WANTED . '$date instanceof \DateTimeImmutable.', 17],
                ['Condition $bool !== false' . self::WANTED . '$bool === true.', 18],
                [
                    'Condition $date instanceof \DateTimeImmutable !== false'
                        . self::WANTED
                        . '$date instanceof \DateTimeImmutable === true.',
                    19,
                ],
                [
                    'Condition preg_match(\'/a/\', $value) !== false'
                        . self::WANTED
                        . 'is_int(preg_match(\'/a/\', $value)).',
                    20,
                ],
                ['Condition $mixed !== false' . self::WANTED . self::UNKNOWN_TYPE, 21],
            ]
        );
    }

    public function testNotEmpty(): void
    {
        $this->analyse(
            [$this->getFixture('NotEmptyFixture')],
            [
                ['Condition $lines !== []' . self::WANTED . 'count($lines) > 0.', 12],
                ['Condition $lines !== array()' . self::WANTED . 'count($lines) > 0.', 13],
                ['Condition array_filter($lines) !== []' . self::WANTED . 'count(array_filter($lines)) > 0.', 14],
                ['Condition $line !== \'\'' . self::WANTED . 'strlen($line) > 0.', 15],
                ['Condition $line !== ""' . self::WANTED . 'strlen($line) > 0.', 16],
                ['Condition trim($line) !== \'\'' . self::WANTED . 'strlen(trim($line)) > 0.', 17],
            ]
        );
    }

    public function testPregMatch(): void
    {
        $this->analyse(
            [$this->getFixture('PregMatchFixture')],
            [
                [
                    'Condition preg_match(\'/a/\', $value) !== 1'
                        . self::WANTED_AND_SWAP
                        . 'preg_match(\'/a/\', $value) === 1.',
                    11,
                ],
                [
                    'Condition \preg_match(\'/a/\', $value, $matches) !== 1'
                        . self::WANTED_AND_SWAP
                        . '\preg_match(\'/a/\', $value, $matches) === 1.',
                    12,
                ],
                [
                    'Condition 1 !== preg_match(\'/a/\', $value)'
                        . self::WANTED_AND_SWAP
                        . 'preg_match(\'/a/\', $value) === 1.',
                    13,
                ],
                [
                    'Condition preg_match(\'/a/\', $value) != 1'
                        . self::WANTED_AND_SWAP
                        . 'preg_match(\'/a/\', $value) === 1.',
                    14,
                ],
            ]
        );
    }

    public function testOperandsAndLoose(): void
    {
        $this->analyse(
            [$this->getFixture('OperandsAndLooseFixture')],
            [
                ['Condition null !== $error' . self::WANTED . 'is_string($error).', 12],
                ['Condition false !== $timestamp' . self::WANTED . 'is_int($timestamp).', 13],
                ['Condition [] !== $lines' . self::WANTED . 'count($lines) > 0.', 14],
                ['Condition \'\' !== $line' . self::WANTED . 'strlen($line) > 0.', 15],
                ['Condition $error != null' . self::WANTED . 'is_string($error).', 17],
                ['Condition $timestamp != false' . self::WANTED . 'is_int($timestamp).', 18],
                ['Condition $lines != []' . self::WANTED . 'count($lines) > 0.', 19],
                ['Condition $line != \'\'' . self::WANTED . 'strlen($line) > 0.', 20],
                ['Condition null != $error' . self::WANTED . 'is_string($error).', 21],
                ['Condition $error != null' . self::WANTED . 'is_string($error).', 22],
            ]
        );
    }

    public function testPosition(): void
    {
        $this->analyse(
            [$this->getFixture('PositionFixture')],
            [
                ['Condition $error !== null' . self::WANTED . 'is_string($error).', 12],
                ['Condition $date !== null' . self::WANTED . '$date instanceof \DateTimeImmutable.', 14],
                ['Condition $error !== null' . self::WANTED . 'is_string($error).', 18],
                ['Condition $date !== null' . self::WANTED . '$date instanceof \DateTimeImmutable.', 23],
                ['Condition $date !== null' . self::WANTED . '$date instanceof \DateTimeImmutable.', 27],
                ['Condition $item !== null' . self::WANTED . 'is_string($item).', 28],
                ['Condition $date !== null' . self::WANTED . '$date instanceof \DateTimeImmutable.', 29],
                ['Condition $other !== null' . self::WANTED . 'is_string($other).', 31],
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

        return new DisallowAbsenceComparisonRule(
            new AbsenceComparisonFactory(),
            new WantedConditionPrinter($exprPrinter),
            $exprPrinter,
            static::createReflectionProvider(),
        );
    }

    /** @return non-empty-string */
    private function getFixture(string $fixture): string
    {
        return dirname(__DIR__, 2) . '/Fixture/Rule/DisallowAbsenceComparison/' . $fixture . '.php';
    }
}
