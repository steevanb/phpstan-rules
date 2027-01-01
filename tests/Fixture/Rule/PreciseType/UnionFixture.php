<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Union;

class Dog {}

/** Each member of an union is compared with what it accepts. */
final class UnionFixture
{
    public const string TYPE = Dog::class;

    public function getFalse(string $value): string|false // ✘ returnType.nonEmptyString: @return non-empty-string|false
    {
        return $value === 'a' ? false : 'dog ' . $value;
    }

    public function getBoth(string $value): int|string // ✘ returnType.intRange: @return int<0, max>|non-empty-string ✘ returnType.nonEmptyString: @return int<0, max>|non-empty-string
    {
        if ($value === 'a') {
            return strlen(trim($value . $value));
        }

        return 'dog ' . $value;
    }

    /** @return array<string>|object|null */
    public function getThree(int $value, string $name): array|object|null // ✘ returnType.list: @return non-empty-list<string>|Dog|null ✘ returnType.nonEmptyArray: @return non-empty-list<string>|Dog|null ✘ returnType.object: @return non-empty-list<string>|Dog|null
    {
        return match ($value) {
            1 => null,
            2 => new Dog(),
            default => [$name],
        };
    }

    public function getIntOrFloat(int $value): int|float // ✔
    {
        return $value > 1 ? 1.5 : 1;
    }

    public function getClassConstant(): string // ✘ returnType.classString: @return class-string<Dog>
    {
        return self::TYPE;
    }

    /** @return array-key */
    public function getArrayKey(string $name): int|string // ✔ int is not used: return.unusedType of PHPStan
    {
        return $name;
    }

    /** @return scalar */
    public function getScalar(int $value): mixed // ✔ the other members are not used: return.unusedType of PHPStan
    {
        return $value;
    }

    /** @return array{'first name': mixed, 0: mixed} */
    public function getQuotedKeys(string $name): array // ✘ returnType.mixed: @return array{'first name': string, 0: int}
    {
        return ['first name' => $name, 0 => 1];
    }

    /** @return array<string, string> */
    public function getQuotedShape(string $name): array // ✘ returnType.arrayShape: @return array{'first name': string}
    {
        return ['first name' => $name];
    }

    /** @return list<array<string, mixed>> */
    public function getRows(string $name): array // ✘ returnType.arrayShape: @return non-empty-list<array{name: string, age: int}> ✘ returnType.nonEmptyArray: @return non-empty-list<array{name: string, age: int}>
    {
        return [['name' => $name, 'age' => 1], ['name' => 'a', 'age' => 2]];
    }

    /** @return array<string, array<string>> */
    public function getGroups(string $name): array // ✘ returnType.nonEmptyArray: @return non-empty-array<string, non-empty-list<string>> ✘ returnType.list: @return non-empty-array<string, non-empty-list<string>>
    {
        return [$name => [$name]];
    }

    private function withDefaultClass(string $class = Dog::class): void {} // ✘ parameterType.classString: @param class-string<Dog> $class

    /** @param array<string> $names */
    private function withDefaultArray(array $names = []): void {} // ✘ parameterType.list: @param list<string> $names

    private function withDefaultConstant(string $class = self::TYPE): void {} // ✘ parameterType.classString: @param class-string<Dog> $class

    public function call(string ...$names): void
    {
        $this->withDefaultClass();
        $this->withDefaultArray();
        $this->withDefaultArray(array_values($names));
        $this->withDefaultConstant();
    }
}
