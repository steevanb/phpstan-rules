<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\ReturnArray;

interface AnimalInterface {}
final class Dog implements AnimalInterface {}
final class Cat implements AnimalInterface {}

/** Lists, keys, values and emptiness of the arrays. */
final class ReturnArrayFixture
{
    /** @return array<string> */
    public function getStrings(string $value): array // ✘ returnType.list: @return non-empty-list<string> ✘ returnType.nonEmptyArray: @return non-empty-list<string>
    {
        return [$value, 'b'];
    }

    /** @return string[] */
    public function getBrackets(string $value): array // ✘ returnType.list: @return non-empty-list<string> ✘ returnType.nonEmptyArray: @return non-empty-list<string>
    {
        return [$value];
    }

    /**
     * @param array<string, string> $values
     * @return array<string>
     */
    public function getValues(array $values): array // ✘ returnType.list: @return list<string>
    {
        return array_values($values);
    }

    /** @return array<int, string> */
    public function explode(string $value): array // ✘ returnType.list: @return non-empty-list<string> ✘ returnType.nonEmptyArray: @return non-empty-list<string>
    {
        return explode(',', $value);
    }

    /** @return list<string> */
    public function getNonEmptyList(string $value): array // ✘ returnType.nonEmptyArray: @return non-empty-list<string>
    {
        return [$value];
    }

    /** @return array<string, int> */
    public function getNonEmptyArray(string $key): array // ✘ returnType.nonEmptyArray: @return non-empty-array<string, int>
    {
        return [$key => 1];
    }

    /**
     * @param list<string> $values
     * @return list<mixed>
     */
    public function getMixedValues(array $values): array // ✘ returnType.mixed: @return list<string>
    {
        return $values;
    }

    /**
     * @param list<string> $values
     * @return array<mixed>
     */
    public function getMixedArray(array $values): array // ✘ returnType.mixed: @return list<string> ✘ returnType.list: @return list<string>
    {
        return $values;
    }

    /**
     * @param array<string, int> $values
     * @return array<int>
     */
    public function getStringKeys(array $values): array // ✘ returnType.arrayKey: @return array<string, int>
    {
        return $values;
    }

    /**
     * @param array<int, int> $values
     * @return array<int>
     */
    public function getIntKeys(array $values): array // ✘ returnType.arrayKey: @return array<int, int>
    {
        return $values;
    }

    /**
     * @param list<Dog> $dogs
     * @return list<object>
     */
    public function getObjects(array $dogs): array // ✘ returnType.object: @return list<Dog>
    {
        return $dogs;
    }

    /** @return list<object> */
    public function getSeveralObjects(): array // ✘ returnType.object: @return non-empty-list<AnimalInterface> ✘ returnType.nonEmptyArray: @return non-empty-list<AnimalInterface>
    {
        return [new Dog(), new Cat()];
    }

    /**
     * @param list<list<int>> $values
     * @return list<array<int>>
     */
    public function getNestedList(array $values): array // ✘ returnType.list: @return list<list<int>>
    {
        return $values;
    }

    /**
     * @param array<string, list<int>> $values
     * @return array<string, mixed>
     */
    public function getNestedMixed(array $values): array // ✘ returnType.mixed: @return array<string, list<int>>
    {
        return $values;
    }

    /**
     * @param list<string> $values
     * @return array<string>|null
     */
    public function getNullable(array $values, bool $isNull): ?array // ✘ returnType.list: @return list<string>|null
    {
        return $isNull ? null : $values;
    }

    /**
     * @param list<int> $values
     * @return array<int, int>
     */
    public function filter(array $values): array // ✔ array_filter() keeps the keys: it is no longer a list
    {
        return array_filter($values, static fn (int $value): bool => $value % 2 === 0);
    }

    /** @return list<string> */
    public function getMaybeEmpty(bool $isEmpty): array // ✔ it can be empty
    {
        return $isEmpty ? [] : ['a'];
    }

    /** @return list<string> */
    public function getEmpty(): array // ✔ an empty array says nothing of its values
    {
        return [];
    }

    /** @return list<AnimalInterface> */
    public function getSeveralClasses(bool $isEmpty): array // ✔ several classes can be in the list
    {
        return $isEmpty ? [] : [new Dog(), new Cat()];
    }

    /** @return list<int|string> */
    public function getUnused(int ...$values): array // ✔ nestedUnusedType of PHPStan
    {
        return array_values($values);
    }

    public function getWithoutPhpDoc(): array // ✔ missingType.iterableValue of PHPStan
    {
        return ['a', 'b'];
    }

    /** @return non-empty-list<string> */
    public function getPrecise(): array // ✔
    {
        return ['a', 'b'];
    }

    /** @return array<mixed> */
    public function decode(string $json): array // ✔ the values are unknown
    {
        $values = json_decode($json, true);

        return is_array($values) ? $values : [];
    }
}
