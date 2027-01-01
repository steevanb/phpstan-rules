<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Question;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/*
 * The examples of the open questions of https://github.com/steevanb/phpstan-rules/issues/7 and of its pull request (#8),
 * with the reaction of the rule today: it will change with the answers.
 */

interface AnimalInterface {}
interface HasOwnerInterface {}
interface HasOwnersInterface {}
final class Dog implements AnimalInterface { public string $name = ''; public int $age = 1; }
final class House {}
final class Invoice {}
final class Car {}
final class HasOwner implements HasOwnerInterface {}
final class HasOwners implements HasOwnersInterface {}

// Issue, question 1: PHP accepts a narrower return type, the rule does not ask for it.

/** @implements \IteratorAggregate<int, Dog> */
final class Dogs implements \IteratorAggregate
{
    public function getIterator(): \Traversable // ✔ the type is imposed by PHP
    {
        yield new Dog();
    }
}

/** @implements \IteratorAggregate<int, Dog> */
final class NarrowDogs implements \IteratorAggregate
{
    public function getIterator(): \Generator // ✔ accepted by PHP
    {
        yield new Dog();
    }
}

abstract class AbstractRequest
{
    /** @return array<string, mixed>|string */
    protected function getPayload(): array|string // ✘ [overridable] returnType.arrayShape: @return array{name: string}|string
    {
        return ['name' => 'Medor'];
    }
}

final class MalformedRequest extends AbstractRequest
{
    protected function getPayload(): array|string // ✔ the type is imposed by the parent class
    {
        return '{malformed';
    }
}

final class NarrowMalformedRequest extends AbstractRequest
{
    protected function getPayload(): string // ✔ accepted by PHP
    {
        return '{malformed';
    }
}

final class CreateDogRequest extends AbstractRequest
{
    protected function getPayload(): array|string // ✔ the PHPDoc is inherited
    {
        return ['name' => 'Rex'];
    }
}

// Issue, question 2: an abstract method is only checked for mixed, object and list.

abstract class AbstractDogTestCase
{
    /** @return \Iterator<string, list<int>> */
    abstract public static function provider(): \Iterator; // ✔ \Iterator is not vague

    /** @return array<string, string> */
    abstract protected function getReasons(): array; // ✔ an abstract method is only checked for vague types
}

final class SmallDogTest extends AbstractDogTestCase
{
    public static function provider(): \Generator // ✔ generators are not checked
    {
        yield 'small' => [1];
    }

    protected function getReasons(): array // ✔ the PHPDoc is inherited
    {
        return ['reason' => 'a'];
    }
}

final class BigDogTest extends AbstractDogTestCase
{
    public static function provider(): \Generator // ✔ generators are not checked
    {
        yield 'big' => [50];
    }

    protected function getReasons(): array // ✔ the PHPDoc is inherited
    {
        return ['reason' => 'a', 'comment' => 'b'];
    }
}

final class QuestionFixture
{
    // Issue, question 3: object is checked, iterable and callable are not.

    private function feed(object $dog): void {} // ✘ parameterType.object: Dog

    private function getOwnerName(object $entity): void {} // ✘ parameterType.object: HasOwner|HasOwners

    private function getInterfaceOwnerName(object $entity): void {} // ✘ parameterType.object: HasOwnerInterface|HasOwnersInterface

    /** @param iterable<Dog> $dogs */
    private function countDogs(iterable $dogs): void {} // ✔ iterable is not checked

    /** @param callable(): void $operation */
    private function run(callable $operation): void {} // ✔ callable is not checked

    private function feedAnimal(AnimalInterface $animal): void {} // ✔ depending on the abstraction is what is wanted

    private function log(object $subject): void {} // ✘ parameterType.object: Dog|House

    private function dispatch(object $subject): void {} // ✘ parameterType.object: Car|Dog|House|Invoice

    public function call(
        HasOwnerInterface $hasOwner,
        HasOwnersInterface $hasOwners,
        string $name,
        int $id,
    ): void {
        $this->feed(new Dog());
        $this->getOwnerName(new HasOwner());
        $this->getOwnerName(new HasOwners());
        $this->getInterfaceOwnerName($hasOwner);
        $this->getInterfaceOwnerName($hasOwners);
        $this->countDogs(new \ArrayObject([new Dog()]));
        $this->run(function (): void {});
        $this->feedAnimal(new Dog());
        $this->log(new Dog());
        $this->log(new House());
        $this->dispatch(new Dog());
        $this->dispatch(new House());
        $this->dispatch(new Invoice());
        $this->dispatch(new Car());
        $this->setDogs([$name => new Dog()]);
        $this->setDogs([]);
        $this->createMocks([]);
        $this->createMocks(['id' => $id]);
        $this->createMocks(['id' => $id, 'name' => $name]);
        $this->createMocks(['name' => $name]);
        $this->createOptionalMocks(['id' => $id]);
        $this->createOptionalMocks(['id' => $id, 'name' => $name]);
        $this->createOtherMocks(['id' => $id]);
        $this->createOtherMocks(['name' => $name]);
        $this->createOtherMocks(['size' => $id, 'color' => $name]);
        $this->onlyNull(null);
        $this->onlyDefault();
    }

    // Issue, question 4: array<Dog> and array<array-key, Dog> are the same type for PHPStan.

    /** @return array<mixed> */
    public function decode(string $json): array // ✔ the missing key is not reported
    {
        return (array) json_decode($json, true);
    }

    /** @return array<array-key, mixed> */
    public function decodeWithKey(string $json): array // ✔
    {
        return (array) json_decode($json, true);
    }

    /** @return Dog[] */
    public function getDogs(): array // ✘ returnType.list: @return non-empty-list<Dog> ✘ returnType.nonEmptyArray: @return non-empty-list<Dog>
    {
        return [new Dog(), new Dog()];
    }

    /** @param array<Dog> $dogs */
    private function setDogs(array $dogs): void {} // ✘ parameterType.arrayKey: @param array<string, Dog> $dogs

    // Issue, question 6: class-string, non-empty-string and numeric-string, but not for a literal.

    public function getType(): string // ✘ returnType.classString: @return class-string<Dog>
    {
        return Dog::class;
    }

    public function getErrorName(): string // ✔ a message, not the \Error class
    {
        return 'Error';
    }

    public function getLabel(Dog $dog): string // ✘ returnType.nonEmptyString: @return non-empty-string
    {
        return 'Dog ' . $dog->name;
    }

    public function getAge(Dog $dog): string // ✘ returnType.numericString: @return numeric-string
    {
        return (string) $dog->age;
    }

    /** @return 'kept'|'deleted' */
    public function getPreciseStatus(bool $isDeleted): string // ✔ more precise than what the rule asks for
    {
        return $isDeleted ? 'deleted' : 'kept';
    }

    public function getStatus(bool $isDeleted): string // ✔ a literal is a string
    {
        return $isDeleted ? 'deleted' : 'kept';
    }

    // Pull request, question 1: PHPStan merges the shapes when nothing is lost, the other ones stay an union.

    /** @param array<string, mixed> $args */
    private function createMocks(array $args): void {} // ✘ parameterType.arrayShape: @param array{id?: int, name?: string} $args

    /** @param array<string, mixed> $args */
    private function createOptionalMocks(array $args): void {} // ✘ parameterType.arrayShape: @param array{id: int, name?: string} $args

    /** @param array<string, mixed> $args */
    private function createOtherMocks(array $args): void {} // ✘ parameterType.arrayShape: @param array{id: int}|array{name: string}|array{size: int, color: string} $args

    // Pull request, question 4: only null is not reported.

    private function onlyNull(?Dog $dog = null): void {} // ✔ the type of the value is unknown

    private function onlyDefault(mixed $dog = null): void {} // ✔ the type of the value is unknown
}

// Issue, question 5: a mock is the mocked class.

final class DogTest extends TestCase
{
    private Dog|MockObject $dog; // ✔ MockObject is never reported

    public function call(): void
    {
        $this->dog = $this->createMock(Dog::class);
    }

    private function getDogMock(): Dog // ✔ the mock is a Dog
    {
        return $this->createMock(Dog::class);
    }
}

// Pull request, question 3: nobody else can write or call them, but only private and private(set) are checked.

final readonly class ReadonlyDog
{
    public mixed $age; // ✘ [closed] propertyType.mixed: int

    public function __construct()
    {
        $this->age = 1;
    }
}

final class Cat
{
    protected function feed(mixed $food): void {} // ✘ [closed] parameterType.mixed: int

    public function call(): void
    {
        $this->feed(1);
    }
}
