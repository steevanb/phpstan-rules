<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Overriding;

interface FoodInterface {}
final class Meat implements FoodInterface {}
final class Fish implements FoodInterface {}

interface AnimalInterface
{
    public function getAge(): mixed; // ✘ [overridable] returnType.mixed: int

    public function getFood(): object; // ✘ [overridable] returnType.object: FoodInterface

    /** @return array<string> */
    public function getNames(): array; // ✘ [overridable] returnType.list: @return list<string>

    /** @return list<string> */
    public function getNonEmptyNames(): array; // ✔ an abstract method is only checked for vague types

    /** @return array<string, int> */
    public function getShape(): array; // ✔ an abstract method is only checked for vague types

    public function getLength(): int; // ✔ an abstract method is only checked for vague types

    public function getType(): string; // ✔ an abstract method is only checked for vague types

    public function getFavoriteFood(): FoodInterface; // ✔ an abstract method is only checked for vague types

    public function getDecoded(): mixed; // ✔ an implementation returns mixed

    public function eat(mixed $food): void; // ✘ [closed] parameterType.mixed: Meat
}

final class Dog implements AnimalInterface
{
    public function getAge(): mixed // ✔ the type is imposed by the interface
    {
        return 1;
    }

    public function getFood(): object // ✔ the type is imposed by the interface
    {
        return new Meat();
    }

    public function getNames(): array // ✔ the PHPDoc is the one of the interface
    {
        return ['Rex'];
    }

    public function getNonEmptyNames(): array // ✔ the PHPDoc is the one of the interface
    {
        return ['Rex'];
    }

    public function getShape(): array // ✔ the PHPDoc is the one of the interface
    {
        return ['age' => 1];
    }

    public function getLength(): int // ✔ the type is imposed by the interface
    {
        return strlen('Rex');
    }

    public function getType(): string // ✔ the type is imposed by the interface
    {
        return self::class;
    }

    public function getFavoriteFood(): FoodInterface // ✔ the type is imposed by the interface
    {
        return new Meat();
    }

    public function getDecoded(): mixed // ✔ the type is imposed by the interface
    {
        return 1;
    }

    public function eat(mixed $food): void {} // ✔ PHP forbids a narrower type than the one of the interface
}

final class Cat implements AnimalInterface
{
    public function getAge(): int // ✔
    {
        return 2;
    }

    /** @return FoodInterface|null */
    public function getFood(): Fish // ✔
    {
        return new Fish();
    }

    /** @return array<int, string> */
    public function getNames(): array // ✘ returnType.list: @return list<string>
    {
        return array_values(array_filter(['Tom', 'Kitty'], static fn (string $name): bool => rand(0, 1) === 1));
    }

    public function getNonEmptyNames(): array // ✔ the PHPDoc is the one of the interface
    {
        return ['Tom'];
    }

    public function getShape(): array // ✔ the PHPDoc is the one of the interface
    {
        return ['age' => 2];
    }

    public function getLength(): int // ✔ the type is imposed by the interface
    {
        return strlen('Tom');
    }

    public function getType(): string // ✔ the type is imposed by the interface
    {
        return self::class;
    }

    public function getFavoriteFood(): Fish // ✔ more precise than the interface
    {
        return new Fish();
    }

    public function getDecoded(): mixed // ✔ the type is imposed by the interface
    {
        return json_decode(file_get_contents('php://stdin') ?: '');
    }

    public function eat(mixed $food): void {} // ✔ PHP forbids a narrower type than the one of the interface
}

abstract class AbstractVehicle
{
    public function getWheels(): mixed // ✘ [overridable] returnType.mixed: int|string
    {
        return 4;
    }

    public function getSpeed(): mixed // ✔ an overriding method returns mixed
    {
        return 130;
    }

    /** @return list<string> */
    protected function getColors(): array // ✔ an overriding method returns an empty list
    {
        return ['red'];
    }

    /** @return list<string> */
    protected function getDoors(): array // ✘ [overridable] returnType.nonEmptyArray: @return non-empty-list<string>
    {
        return ['left'];
    }

    protected function start(mixed $key): void {} // ✘ [closed] parameterType.mixed: int|string
}

final class Bike extends AbstractVehicle
{
    public function __construct(mixed $owner) // ✘ [closed] parameterType.mixed: string
    {
        $this->start(1);
    }

    public function getWheels(): mixed // ✔ the type is imposed by the parent class
    {
        return 'two';
    }

    public function getSpeed(): mixed // ✔ the type is imposed by the parent class
    {
        return json_decode(file_get_contents('php://stdin') ?: '');
    }

    protected function getColors(): array // ✔ the PHPDoc is the one of the parent class
    {
        return [];
    }

    protected function getDoors(): array // ✔ the PHPDoc is the one of the parent class
    {
        return ['none'];
    }

    protected function start(mixed $key): void {} // ✔ PHP forbids a narrower type than the one of the parent class
}

final class Car extends AbstractVehicle
{
    public static function create(): self
    {
        new Bike('Rex');

        return new self();
    }

    public function run(AnimalInterface $animal): void // ✔ an interface is what is wanted for a parameter
    {
        $this->start('key');
        $animal->eat(new Meat());
    }
}

/** @implements \IteratorAggregate<int, int> */
final class VendorFixture implements \IteratorAggregate, \Countable, \JsonSerializable, \Stringable
{
    public function getIterator(): \Traversable // ✔ the type is imposed by PHP
    {
        return new \ArrayIterator([1]);
    }

    public function count(): int // ✔ the type is imposed by PHP
    {
        return strlen($this->__toString());
    }

    public function jsonSerialize(): mixed // ✔ the type is imposed by PHP
    {
        return 1;
    }

    public function __toString(): string // ✔ the type is imposed by PHP
    {
        return 'vendor ' . rand();
    }
}
