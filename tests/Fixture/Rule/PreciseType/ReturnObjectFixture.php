<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\ReturnObject;

interface AnimalInterface {}
interface NamedInterface {}
class Dog implements AnimalInterface, NamedInterface {}
final class Poodle extends Dog {}
final class Cat implements AnimalInterface {}
final class Bird implements AnimalInterface {}
final class Person implements NamedInterface {}
final class House implements \Stringable
{
    public function __toString(): string
    {
        return 'house';
    }
}
final class Car implements \Stringable
{
    public function __toString(): string
    {
        return 'car';
    }
}
enum SizeEnum { case SMALL; case BIG; }

/** The concrete class when a single one is returned, the common interface when several are. */
final class ReturnObjectFixture
{
    public function getObject(): object // ✘ returnType.object: Dog
    {
        return new Dog();
    }

    public function getObjectOrNull(bool $isNull): ?object // ✘ returnType.object: Dog|null
    {
        return $isNull ? null : new Dog();
    }

    public function getObjects(bool $isDog): object // ✘ returnType.object: AnimalInterface
    {
        return $isDog ? new Dog() : new Cat();
    }

    public function getThreeObjects(int $value): object // ✘ returnType.object: AnimalInterface
    {
        return match ($value) {
            1 => new Dog(),
            2 => new Cat(),
            default => new Bird(),
        };
    }

    public function getSubclasses(bool $isDog): object // ✘ returnType.object: Dog
    {
        return $isDog ? new Dog() : new Poodle();
    }

    public function getNamed(bool $isDog): object // ✘ returnType.object: NamedInterface
    {
        return $isDog ? new Dog() : new Person();
    }

    public function getWithoutCommonInterface(bool $isCat): object // ✘ returnType.object: Cat|Person
    {
        return $isCat ? new Cat() : new Person();
    }

    public function getWithCommonPhpInterface(bool $isCar): object // ✘ returnType.object: Car|House
    {
        return $isCar ? new Car() : new House();
    }

    public function getExceptions(bool $isLogic): object // ✘ returnType.object: \Exception
    {
        return $isLogic ? new \LogicException() : new \RuntimeException();
    }

    public function getEnum(): object // ✘ returnType.object: SizeEnum
    {
        return SizeEnum::BIG;
    }

    public function getInterface(): AnimalInterface // ✘ returnType.concreteClass: Dog
    {
        return new Dog();
    }

    public function getInterfaceOrNull(bool $isNull): ?AnimalInterface // ✘ returnType.concreteClass: Dog|null
    {
        return $isNull ? null : new Dog();
    }

    public function getParentClass(): Dog // ✘ returnType.concreteClass: Poodle
    {
        return new Poodle();
    }

    public function getDate(): \DateTimeInterface // ✘ returnType.concreteClass: \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }

    /** @return \Traversable<int, int> */
    public function getTraversable(): \Traversable // ✘ returnType.concreteClass: @return \ArrayIterator<int, int>
    {
        return new \ArrayIterator([1]);
    }

    /** @return list<AnimalInterface> */
    public function getListOfInterface(Dog ...$dogs): array // ✘ returnType.concreteClass: @return list<Dog>
    {
        return array_values($dogs);
    }

    public function getSeveralClasses(bool $isDog): AnimalInterface // ✔ several classes can be returned
    {
        if ($isDog) {
            return new Dog();
        }

        return new Cat();
    }

    public function getGivenInterface(AnimalInterface $animal): AnimalInterface // ✔ the class is unknown
    {
        return $animal;
    }

    public function getGivenObject(object $object): object // ✔ the class is unknown
    {
        return $object;
    }

    public function getAnonymousClass(): object // ✔ an anonymous class has no name
    {
        return new class {};
    }

    public function getDog(): Dog // ✔
    {
        return new Dog();
    }

    public function getSelf(): self // ✔
    {
        return new self();
    }

    public function getStatic(): static // ✔
    {
        return $this;
    }

    public function getClosure(): \Closure // ✔
    {
        return static fn (): int => 1;
    }

    /** @return \ArrayObject<int, mixed> */
    public function getGeneric(): \ArrayObject // ✔ the types of a generic class are not checked
    {
        return new \ArrayObject([1]);
    }

    /** @return callable(): int */
    public function getCallable(): callable // ✔ callable is not checked
    {
        return static fn (): int => 1;
    }

    /** @return iterable<int> */
    public function getIterable(): iterable // ✔ iterable is not checked
    {
        return [1];
    }
}
