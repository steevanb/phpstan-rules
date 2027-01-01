<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Unit\PreciseType;

use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\VerbosityLevel;
use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider,
};
use Steevanb\PhpStanRules\PreciseType\CommonObjectTypeFinder;

#[CoversClass(CommonObjectTypeFinder::class)]
final class CommonObjectTypeFinderTest extends PHPStanTestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function typeDataProvider(): iterable
    {
        $fixtures = 'Steevanb\PhpStanRules\Tests\Fixture\PreciseType\CommonObjectType\\';
        $cases = [
            ['int', 'int'],
            ['object', 'object'],
            ['DateTime', 'DateTime'],
            ['DateTime|null', 'DateTime|null'],
            ['ArrayObject<int, int>|null', 'ArrayObject<int, int>|null'],
            ['DateTime|DateTimeImmutable', 'DateTimeInterface'],
            ['DateTime|DateTimeImmutable|int|null', 'DateTimeInterface|int|null'],
            ['LogicException|RuntimeException', 'Exception'],
            ['Exception|Error', 'Throwable'],
            [$fixtures . 'Dog|' . $fixtures . 'Cat', $fixtures . 'AnimalInterface'],
            [$fixtures . 'Dog|' . $fixtures . 'Wolf', $fixtures . 'AbstractCanine'],
            [$fixtures . 'Wolf|' . $fixtures . 'Cat', $fixtures . 'AnimalInterface'],
            [
                $fixtures . 'Dog|' . $fixtures . 'Horse',
                $fixtures . 'AnimalInterface&' . $fixtures . 'PetInterface',
            ],
            // A trait is not a type.
            [$fixtures . 'Wood|' . $fixtures . 'Stone', $fixtures . 'Wood|' . $fixtures . 'Stone'],
            [$fixtures . 'Cat|' . $fixtures . 'Fish', $fixtures . 'AnimalInterface'],
            // Both are \Stringable: PHP interfaces say nothing of the classes of the project.
            [$fixtures . 'House|' . $fixtures . 'Car', $fixtures . 'House|' . $fixtures . 'Car'],
            [$fixtures . 'House|' . $fixtures . 'Dog', $fixtures . 'House|' . $fixtures . 'Dog'],
        ];

        foreach ($cases as $case) {
            yield str_replace($fixtures, '', $case[0]) => $case;
        }
    }

    #[DataProvider('typeDataProvider')]
    public function testSimplify(string $type, string $expectedType): void
    {
        $typeStringResolver = static::getContainer()->getByType(TypeStringResolver::class);

        static::assertSame(
            $typeStringResolver->resolve($expectedType)->describe(VerbosityLevel::precise()),
            new CommonObjectTypeFinder()
                ->simplify($typeStringResolver->resolve($type))
                ->describe(VerbosityLevel::precise())
        );
    }
}
