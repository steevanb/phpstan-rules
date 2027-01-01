<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Receiver;

/** Every way to call a method counts. */
class ReceiverFixture
{
    public function call(Dog|Cat $animal, DogInvokable $invokable, ?Dog $nullable): void
    {
        $animal->feed(1);
        $nullable?->walk(1);
        $this->CASE(1);
        $this->case('a');
        static::lateStatic(1);
        self::lateStatic('a');
        $this::instanceStatic(1);
        $name = 'dynamic';
        $this->dynamicName(1);
        $this->$name(1);
        $invokable->__invoke(1);
        $invokable('a');
        (new Dog())->run(1);
        new Poodle()->run('a');
        Dog::create(1);
        Poodle::create('a');
        $this->shapeUnpack(...['value' => 1]);
        array_map([Dog::class, 'mapped'], ['a']);
        Dog::mapped(1);
        array_map([new Dog(), 'mappedInstance'], ['a']);
        new Dog()->mappedInstance(1);
        $this->recursive(1);
        $this->recursiveWithCaller(strlen($name . rand()));
        $this->recursiveWithInt(strlen($name . rand()));
        $this->variadicNamed(first: 1, second: 'a');
        $closure = function (): void {
            $this->inClosure(1);
        };
        $closure();
        $arrow = fn () => $this->inArrow('dog ' . rand());
        $arrow();
        $this->tooManyArguments(1, 'a');
        $this->namedVariadic(first: 1, other: 'a');
        $this->positionalVariadic(1, 'a', 1.5);
        self::$name(1);
        function_exists('a') && recursiveFunction(1);
    }

    private function case(mixed $value): void {} // ✘ parameterType.mixed: int|string

    private static function lateStatic(mixed $value): void {} // ✘ parameterType.mixed: int|string

    private static function instanceStatic(mixed $value): void {} // ✘ parameterType.mixed: int

    private function dynamicName(mixed $value): void {} // ✘ parameterType.mixed: int

    private function shapeUnpack(mixed $value): void {} // ✔ ...$values

    private function recursive(mixed $value): void // ✔ one of the calls gives mixed
    {
        $this->recursive($value);
    }

    private function onlyRecursive(int $value): void // ✔ nobody else calls it
    {
        $this->onlyRecursive(strlen('a' . $value));
    }

    private function recursiveWithCaller(int $value): void // ✘ parameterType.intRange: @param int<1, max> $value
    {
        $this->recursiveWithCaller(strlen('a' . $value));
    }

    private function recursiveWithInt(int $value): void // ✔ an int plus 1 is an int
    {
        $this->recursiveWithInt($value + 1);
    }

    private function variadicNamed(mixed ...$values): void {} // ✘ parameterType.mixed: int|string

    private function positionalVariadic(
        mixed $first, // ✘ parameterType.mixed: int
        mixed ...$others, // ✘ parameterType.mixed: float|string
    ): void {
    }

    private function namedVariadic(
        mixed $first, // ✘ parameterType.mixed: int
        mixed ...$others, // ✘ parameterType.mixed: string
    ): void {
    }

    private function inClosure(mixed $value): void {} // ✘ parameterType.mixed: int

    private function inArrow(string $value): void {} // ✘ parameterType.nonEmptyString: @param non-empty-string $value

    private function tooManyArguments(mixed $value): void {} // ✘ parameterType.mixed: int
}

class Dog
{
    public static function create(mixed $value): void {} // ✘ [closed] parameterType.mixed: int|string

    public static function mapped(mixed $value): void {} // ✔ [Dog::class, 'mapped']

    public function mappedInstance(mixed $value): void {} // ✔ [new Dog(), 'mappedInstance']

    public function feed(mixed $value): void {} // ✘ [closed] parameterType.mixed: int

    public function walk(mixed $value): void {} // ✘ [closed] parameterType.mixed: int

    public function run(mixed $value): void {} // ✘ [closed] parameterType.mixed: int|string
}

final class Poodle extends Dog
{
}

final class Cat
{
    public function feed(mixed $value): void {} // ✘ [closed] parameterType.mixed: int
}

final class DogInvokable
{
    public function __invoke(mixed $value): void {} // ✘ [closed] parameterType.mixed: int|string
}

function recursiveFunction(mixed $value): void // ✘ [closed] parameterType.mixed: int
{
    recursiveFunction(1);
}

function onlyRecursiveFunction(mixed $value): void // ✔ nobody else calls it
{
    onlyRecursiveFunction(1);
}
