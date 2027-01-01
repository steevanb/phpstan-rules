<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Parameter;

interface AnimalInterface {}
class Dog implements AnimalInterface {}
class Cat implements AnimalInterface {}
enum SizeEnum { case SMALL; case BIG; }

/** Each parameter is compared with what all its calls give. */
final class ParameterFixture
{
    public function call(string $name, int $age, Dog $dog, string $json): void
    {
        $this->mixedValue(1);
        $this->mixedValues(1);
        $this->mixedValues('a');
        $this->mixedValues(null);
        $this->mixedObject($dog);
        $this->object($dog);
        $this->objects($dog);
        $this->objects(new Cat());
        $this->objectOrNull(null);
        $this->objectOrNull($dog);
        $this->enum(SizeEnum::SMALL);
        $this->strings([$name]);
        $this->strings([]);
        $this->nonEmptyStrings([$name]);
        $this->shape(['id' => $age, 'name' => $name]);
        $this->shapes(['id' => $age]);
        $this->shapes(['name' => $name]);
        $this->keys([$name => 1]);
        $this->keys([]);
        $this->className(Dog::class);
        $this->nonEmptyString('dog ' . $name);
        $this->numericString((string) $age);
        $this->length(strlen($name));
        $this->several('dog ' . $name, strlen($name));
        $this->named(name: 'dog ' . $name, age: 1);
        $this->named(age: strlen($name), name: 'cat ' . $name);
        $this->defaultValue();
        $this->defaultValue($dog);
        $this->defaultString();
        $this->defaultString('dog ' . $name);
        $this->variadic($dog, $dog);
        $this->variadic();
        self::staticMethod(1);
        $this?->nullsafe(1);

        $this->interface($dog);
        $this->interfaces([$dog]);
        $this->decoded(json_decode($json));
        $this->oneDecoded(1);
        $this->oneDecoded(json_decode($json));
        $this->literal('dog');
        $this->onlyNull(null);
        $this->onlyNull();
        $this->precise([$name]);
        $reference = 1;
        $this->reference($reference);
        $this->withoutType(1);
        $this->callable(static fn (): int => 1);
        $this->iterable([1]);
    }

    private function mixedValue(mixed $value): void {} // ✘ parameterType.mixed: int

    private function mixedValues(mixed $value): void {} // ✘ parameterType.mixed: int|string|null

    private function mixedObject(mixed $value): void {} // ✘ parameterType.mixed: Dog

    private function object(object $dog): void {} // ✘ parameterType.object: Dog

    private function objects(object $animal): void {} // ✘ parameterType.object: AnimalInterface

    private function objectOrNull(?object $dog): void {} // ✘ parameterType.object: Dog|null

    private function enum(object $size): void {} // ✘ parameterType.object: SizeEnum

    /** @param array<string> $names */
    private function strings(array $names): void {} // ✘ parameterType.list: @param list<string> $names

    /** @param list<string> $names */
    private function nonEmptyStrings(array $names): void {} // ✘ parameterType.nonEmptyArray: @param non-empty-list<string> $names

    /** @param array<string, int|string> $dog */
    private function shape(array $dog): void {} // ✘ parameterType.arrayShape: @param array{id: int, name: string} $dog

    /** @param array<string, mixed> $dog */
    private function shapes(array $dog): void {} // ✘ parameterType.arrayShape: @param array{id: int}|array{name: string} $dog

    /** @param array<int> $ages */
    private function keys(array $ages): void {} // ✘ parameterType.arrayKey: @param array<string, int> $ages

    private function className(string $class): void {} // ✘ parameterType.classString: @param class-string<Dog> $class

    private function nonEmptyString(string $name): void {} // ✘ parameterType.nonEmptyString: @param non-empty-string $name

    private function numericString(string $age): void {} // ✘ parameterType.numericString: @param numeric-string $age

    private function length(int $length): void {} // ✘ parameterType.intRange: @param int<0, max> $length

    private function several(
        string $name, // ✘ parameterType.nonEmptyString: @param non-empty-string $name
        int $length, // ✘ parameterType.intRange: @param int<0, max> $length
    ): void {
    }

    private function named(
        int $age, // ✘ parameterType.intRange: @param int<0, max> $age
        string $name, // ✘ parameterType.nonEmptyString: @param non-empty-string $name
    ): void {
    }

    private function defaultValue(?object $dog = null): void {} // ✘ parameterType.object: Dog|null

    private function defaultString(string $name = ''): void {} // ✔ the default value is empty

    private function variadic(object ...$dogs): void {} // ✘ parameterType.object: Dog

    private static function staticMethod(mixed $value): void {} // ✘ parameterType.mixed: int

    private function nullsafe(mixed $value): void {} // ✘ parameterType.mixed: int

    private function interface(AnimalInterface $animal): void {} // ✔ depending on the abstraction is what is wanted

    /** @param non-empty-list<AnimalInterface> $animals */
    private function interfaces(array $animals): void {} // ✔ depending on the abstraction is what is wanted

    private function decoded(mixed $value): void {} // ✔ mixed is given

    private function oneDecoded(mixed $value): void {} // ✔ one of the calls gives mixed

    private function literal(string $name): void {} // ✔ a literal is a string

    private function onlyNull(mixed $value = null): void {} // ✔ only null: the type of the value is unknown

    private function notCalled(mixed $value): void {} // ✔ no visible call

    /** @param non-empty-list<string> $names */
    private function precise(array $names): void {} // ✔

    private function reference(mixed &$value): void {} // ✔ the type is also the one of what is written

    private function withoutType($value): void {} // ✔ missingType.parameter of PHPStan

    /** @param callable(): int $value */
    private function callable(callable $value): void {} // ✔ callable is not checked

    /** @param iterable<int> $values */
    private function iterable(iterable $values): void {} // ✔ iterable is not checked
}
