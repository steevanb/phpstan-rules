<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\ParameterCallable;

/** What a callable receives is unknown: the parameters of the callee are not checked. */
final class ParameterCallableFixture
{
    /** @param array<mixed> $values */
    public function call(array $values, First|Second $object, First $first, CallableInterface $callable): void
    {
        $first->unionCallable(1);
        new Second()->unionCallable(1);
        array_map([$object, 'unionCallable'], $values);

        self::leadingSlash(1);
        array_map('\Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\ParameterCallable\ParameterCallableFixture::leadingSlash', $values);

        $callable->implementedCallable(1);
        array_map($first->implementedCallable(...), $values);

        $this->firstName(1);
        $this->secondName(1);
        array_map([$this, count($values) > 2 ? 'firstName' : 'secondName'], $values);

        array_map([$this, 'arrayOfThree', 'other'], $values);
        $this->arrayOfThree(1);
        $this->firstClassCallable(1);
        array_map($this->firstClassCallable(...), $values);

        $this->arrayCallable(1);
        array_map([$this, 'arrayCallable'], $values);

        self::staticCallable(1);
        array_map(self::staticCallable(...), $values);

        self::stringCallable(1);
        array_map('Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\ParameterCallable\ParameterCallableFixture::stringCallable', $values);

        $this->unpacked(1);
        $this->unpacked(...$values);

        $this->partial(1, 1);
        array_map($this->partial(1, ?), $values);

        $this->onlyCalled(1);
    }

    private function firstClassCallable(mixed $value): void {} // ✔ $this->firstClassCallable(...)

    private function arrayCallable(mixed $value): void {} // ✔ [$this, 'arrayCallable']

    private static function staticCallable(mixed $value): void {} // ✔ self::staticCallable(...)

    private static function stringCallable(mixed $value): void {} // ✔ 'ParameterCallableFixture::stringCallable'

    private function unpacked(mixed $value): void {} // ✔ ...$values

    private function partial(mixed $value, mixed $other): void {} // ✔ partial application of PHP 8.6

    private static function leadingSlash(mixed $value): void {} // ✔ '\ParameterCallableFixture::leadingSlash'

    private function firstName(mixed $value): void {} // ✔ [$this, 'firstName' or 'secondName']

    private function secondName(mixed $value): void {} // ✔ [$this, 'firstName' or 'secondName']

    private function arrayOfThree(mixed $value): void {} // ✘ parameterType.mixed: int

    private function onlyCalled(mixed $value): void {} // ✘ parameterType.mixed: int
}

interface CallableInterface
{
    public function implementedCallable(mixed $value): void; // ✔ an implementation is used as a callable
}

final class First implements CallableInterface
{
    public function unionCallable(mixed $value): void {} // ✔ [$object, 'unionCallable']

    public function implementedCallable(mixed $value): void {} // ✔ PHP forbids a narrower type than the one of the interface
}

final class Second
{
    public function unionCallable(mixed $value): void {} // ✔ [$object, 'unionCallable']
}
