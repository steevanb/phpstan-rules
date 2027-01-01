<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\ReturnMixed;

interface AnimalInterface {}
final class Dog implements AnimalInterface {}
final class Cat implements AnimalInterface {}
final class House {}
enum SizeEnum { case SMALL; case BIG; }

/** mixed is replaced by what PHPStan infers, and stays when nothing is known. */
final class ReturnMixedFixture
{
    public function getInt(int $value): mixed // ✘ returnType.mixed: int
    {
        return $value;
    }

    public function getLiteralInt(): mixed // ✘ returnType.mixed: int
    {
        return 1;
    }

    public function getFloat(): mixed // ✘ returnType.mixed: float
    {
        return 1.5;
    }

    public function getBool(int $value): mixed // ✘ returnType.mixed: bool
    {
        return $value > 1;
    }

    public function getTrue(): mixed // ✘ returnType.mixed: bool
    {
        return true;
    }

    public function getLiteralString(): mixed // ✘ returnType.mixed: string
    {
        return 'dog';
    }

    public function getLength(string $value): mixed // ✘ returnType.mixed: @return int<0, max>
    {
        return strlen($value);
    }

    public function getSeveralScalars(bool $isInt): mixed // ✘ returnType.mixed: int|string
    {
        if ($isInt) {
            return 1;
        }

        return 'a';
    }

    public function getNullable(bool $isNull): mixed // ✘ returnType.mixed: int|null
    {
        return $isNull ? null : 1;
    }

    public function getObject(): mixed // ✘ returnType.mixed: Dog
    {
        return new Dog();
    }

    public function getObjectsWithCommonInterface(bool $isDog): mixed // ✘ returnType.mixed: AnimalInterface
    {
        return $isDog ? new Dog() : new Cat();
    }

    public function getEnum(): mixed // ✘ returnType.mixed: SizeEnum
    {
        return SizeEnum::SMALL;
    }

    public function getThis(): mixed // ✘ returnType.mixed: ReturnMixedFixture
    {
        return $this;
    }

    public function getClosure(): mixed // ✘ returnType.mixed: @return \Closure(int): int
    {
        return static fn (int $value): int => $value;
    }

    public function getAnonymousClass(): mixed // ✘ returnType.mixed: object
    {
        return new class {};
    }

    public function getAnonymousAnimal(): mixed // ✘ returnType.mixed: AnimalInterface
    {
        return new class implements AnimalInterface {};
    }

    /** @param list<string> $names */
    public function getList(array $names): mixed // ✘ returnType.mixed: @return list<string>
    {
        return $names;
    }

    public function getUnknownArray(array $values): mixed // ✘ returnType.mixed: @return array<mixed>
    {
        return $values;
    }

    /** @return mixed */
    public function getPhpDoc() // ✘ returnType.mixed: int
    {
        return 1;
    }

    public function decode(string $json): mixed // ✔ json_decode() returns mixed
    {
        return json_decode($json);
    }

    public function decodeOrNull(string $json): mixed // ✔ mixed|null is mixed
    {
        return $json === '' ? null : unserialize($json);
    }

    public function getNull(): mixed // ✔ only null: the type of the value is unknown
    {
        return null;
    }

    public function throwException(): mixed // ✔ nothing is returned
    {
        throw new \LogicException();
    }

    public function yieldValues(): mixed // ✔ generators are not checked
    {
        yield 1;
    }

    public function getWithoutType() // ✔ missingType.return of PHPStan
    {
        return 1;
    }

    /**
     * @template T
     * @param T $value
     * @return T
     */
    public function getTemplate(mixed $value): mixed // ✔ T is more precise than mixed
    {
        return $value;
    }

    /** @return ($isInt is true ? int : string) */
    public function getConditional(bool $isInt): mixed // ✔ the conditional type is more precise than mixed
    {
        return $isInt ? 1 : 'a';
    }

    public function &getReference(): mixed // ✔ what is written through the reference is unknown
    {
        static $value = 1;

        return $value;
    }
}
