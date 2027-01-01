<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Unit\Rule;

use PhpParser\Node;
use PHPStan\Analyser\Error;
use PHPStan\Collectors\Collector;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider,
};
use Steevanb\PhpStanRules\Collector\{
    ArgumentCollector,
    DeclarationCollector,
    InheritedImplementationCollector,
    PropertyAssignmentCollector,
    PropertyDeclarationCollector,
    ReturnCollector,
};
use Steevanb\PhpStanRules\PreciseType\{
    CommonObjectTypeFinder,
    TypeConverter,
    TypeGeneralizer,
    TypeNarrower,
};
use Steevanb\PhpStanRules\Rule\PreciseTypeRule;

/**
 * The expected errors are written in the fixtures, as a comment on the line where they are reported:
 * - "✘ <end of the identifier>: <type to write>", once per error
 * - "✘ [closed] …" when it is only reported with projectType: closed
 * - "✘ [overridable] …" when checkTooWideReturnTypesInProtectedAndPublicMethods also enables it
 * - "✔ <reason>" when nothing is reported
 *
 * @extends RuleTestCase<PreciseTypeRule>
 */
#[CoversClass(PreciseTypeRule::class)]
final class PreciseTypeRuleTest extends RuleTestCase
{
    private const string FIXTURES_NAMESPACE = 'Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\\';

    /** @return iterable<non-empty-string, array{non-empty-string, 'closed'|'open', bool}> */
    public static function fixtureDataProvider(): iterable
    {
        foreach (
            [
                'ReturnMixed',
                'ReturnObject',
                'ReturnArray',
                'ReturnArrayShape',
                'ReturnString',
                'ReturnInteger',
                'Parameter',
                'ParameterCallable',
                'Property',
                'Constructor',
                'Function',
                'Overriding',
                'Visibility',
                'Trait',
                'Mock',
                'Receiver',
                'Write',
                'Hierarchy',
                'Flow',
                'Union',
                'Signature',
                'Framework',
                'Question',
                'Application',
            ] as $fixture
        ) {
            yield $fixture . ', open project' => [$fixture, 'open', false];
            yield $fixture . ', open project with overridable methods' => [$fixture, 'open', true];
            yield $fixture . ', closed project' => [$fixture, 'closed', false];
        }
    }

    /** @return non-empty-list<non-empty-string> */
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [
            dirname(__DIR__, 3) . '/extension.neon',
            dirname(__DIR__, 2) . '/Fixture/Rule/PreciseType/framework.neon',
        ];
    }

    /** @var 'closed'|'open' */
    private string $projectType = 'open';

    private bool $areOverridableMethodsChecked = false;

    /**
     * @param non-empty-string $fixture
     * @param 'closed'|'open' $projectType
     */
    #[DataProvider('fixtureDataProvider')]
    public function testFixture(string $fixture, string $projectType, bool $areOverridableMethodsChecked): void
    {
        $this->projectType = $projectType;
        $this->areOverridableMethodsChecked = $areOverridableMethodsChecked;

        static::assertSame($this->getExpectedErrors($fixture), $this->getErrors($fixture));
    }

    public function testMessages(): void
    {
        require_once $this->getFixture('Message');

        $this->analyse(
            [$this->getFixture('Message')],
            [
                [
                    'Type object of property ' . self::FIXTURES_NAMESPACE . 'Message\MessageFixture::$date is not '
                        . 'precise enough, the class behind object is known: write \DateTimeImmutable.',
                    9,
                ],
                [
                    'Return type array<string> of ' . self::FIXTURES_NAMESPACE . 'Message\MessageFixture::getNames() '
                        . 'is not precise enough, the array is always a list: write @return non-empty-list<string>.',
                    17,
                ],
                [
                    'Return type array<string> of ' . self::FIXTURES_NAMESPACE . 'Message\MessageFixture::getNames() '
                        . 'is not precise enough, the array is never empty: write @return non-empty-list<string>.',
                    17,
                ],
                [
                    'Type string of parameter $name of ' . self::FIXTURES_NAMESPACE
                        . 'Message\MessageFixture::setName() '
                        . 'is not precise enough, the string is never empty: write @param non-empty-string $name.',
                    24,
                ],
                [
                    'Return type mixed of ' . self::FIXTURES_NAMESPACE . 'Message\getAge() '
                        . 'is not precise enough, the type behind mixed is known: write int.',
                    29,
                ],
            ]
        );
    }

    public function testErrorsOfTraitAreInItsFile(): void
    {
        $directory = dirname(__DIR__, 2) . '/Fixture/Rule/PreciseType/SplitTrait';

        static::assertSame(
            [
                $directory . '/SplitTrait.php:11 steevanb.returnType.mixed',
                $directory . '/SplitTrait.php:9 steevanb.propertyType.mixed',
            ],
            array_map(
                static fn (Error $error): string => sprintf(
                    '%s:%d %s',
                    $error->getFile(),
                    $error->getLine(),
                    $error->getIdentifier(),
                ),
                $this->gatherAnalyserErrors([$directory . '/SplitTraitUser.php', $directory . '/SplitTrait.php'])
            )
        );
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new PreciseTypeRule(
            static::getContainer()->getByType(TypeConverter::class),
            new TypeNarrower(new TypeGeneralizer(), new CommonObjectTypeFinder()),
            $this->projectType,
            $this->areOverridableMethodsChecked,
        );
    }

    /** @return non-empty-list<Collector<Node, mixed>> */
    #[\Override]
    protected function getCollectors(): array
    {
        $container = static::getContainer();

        return [
            $container->getByType(ArgumentCollector::class),
            $container->getByType(DeclarationCollector::class),
            $container->getByType(InheritedImplementationCollector::class),
            $container->getByType(PropertyAssignmentCollector::class),
            $container->getByType(PropertyDeclarationCollector::class),
            $container->getByType(ReturnCollector::class),
        ];
    }

    /**
     * @param non-empty-string $fixture
     * @return list<non-empty-string>
     */
    private function getExpectedErrors(string $fixture): array
    {
        $errors = [];
        foreach (explode("\n", (string) file_get_contents($this->getFixture($fixture))) as $index => $line) {
            $expectations = array_slice(explode('✘ ', $line), 1);
            foreach ($expectations as $expectation) {
                $isClosedOnly = str_starts_with($expectation, '[closed] ');
                $isOverridableOnly = str_starts_with($expectation, '[overridable] ');
                if (
                    $this->projectType === 'closed'
                    || ($isClosedOnly === false && $isOverridableOnly === false)
                    || ($isOverridableOnly && $this->areOverridableMethodsChecked)
                ) {
                    $errors[] = sprintf(
                        '%d steevanb.%s',
                        $index + 1,
                        trim(str_replace(['[closed] ', '[overridable] '], '', $expectation)),
                    );
                }
            }
        }
        sort($errors);

        return $errors;
    }

    /**
     * @param non-empty-string $fixture
     * @return list<non-empty-string>
     */
    private function getErrors(string $fixture): array
    {
        $fileName = $this->getFixture($fixture);
        // A fixture declares several classes: they can't be autoloaded.
        require_once $fileName;

        $errors = array_map(
            static fn (Error $error): string => sprintf(
                '%d %s: %s',
                $error->getLine(),
                $error->getIdentifier(),
                (string) preg_replace(
                    ['/^.*: write (.+)\.$/s', '/\\\\' . preg_quote(self::FIXTURES_NAMESPACE, '/') . '\w+\\\\/'],
                    ['$1', ''],
                    $error->getMessage()
                ),
            ),
            $this->gatherAnalyserErrors([$fileName])
        );
        sort($errors);

        return $errors;
    }

    /**
     * @param non-empty-string $fixture
     * @return non-empty-string
     */
    private function getFixture(string $fixture): string
    {
        return dirname(__DIR__, 2) . '/Fixture/Rule/PreciseType/' . $fixture . 'Fixture.php';
    }
}
