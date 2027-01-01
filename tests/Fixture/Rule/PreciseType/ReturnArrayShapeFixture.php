<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\ReturnArrayShape;

final class Dog {}

/** A shape is always required when the keys are known, whatever their number. */
final class ReturnArrayShapeFixture
{
    /** @return array<string, int|string> */
    public function getShape(int $id, string $name): array // ✘ returnType.arrayShape: @return array{id: int, name: string}
    {
        return ['id' => $id, 'name' => $name];
    }

    /** @return array<string, int> */
    public function getSingleKey(int $id): array // ✘ returnType.arrayShape: @return array{id: int}
    {
        return ['id' => $id];
    }

    /** @return array<string, mixed> */
    public function getMixed(int $id): array // ✘ returnType.arrayShape: @return array{id: int, dog: Dog, isOld: bool}
    {
        return ['id' => $id, 'dog' => new Dog(), 'isOld' => true];
    }

    /** @return array<mixed> */
    public function getMixedArray(string $name): array // ✘ returnType.arrayShape: @return array{name: string}
    {
        return ['name' => $name];
    }

    /** @return array<int, string> */
    public function getIntKeys(string $name): array // ✘ returnType.arrayShape: @return array{5: string, 8: string}
    {
        return [5 => $name, 8 => 'a'];
    }

    /** @return array<string, array<string, mixed>> */
    public function getNested(int $id): array // ✘ returnType.arrayShape: @return array{dog: array{id: int, ages: non-empty-list<int>}}
    {
        return ['dog' => ['id' => $id, 'ages' => [$id, 2]]];
    }

    /** @return array<string, int> */
    public function getMaybeEmpty(bool $isEmpty): array // ✘ returnType.arrayShape: @return array{}|array{id: int}
    {
        return $isEmpty ? [] : ['id' => 1];
    }

    /** @return array<string, int|string> */
    public function getSeveralShapes(bool $isNamed): array // ✘ returnType.arrayShape: @return array{id: int}|array{name: string}
    {
        if ($isNamed) {
            return ['name' => 'Rex'];
        }

        return ['id' => 1];
    }

    /** @return array<string, int> */
    public function getOptionalKey(bool $hasAge): array // ✘ returnType.arrayShape: @return array{id: int, age?: int}
    {
        $dog = ['id' => 1];
        if ($hasAge) {
            $dog['age'] = 3;
        }

        return $dog;
    }

    /** @return list<array<string, int>> */
    public function getListOfShapes(int ...$ids): array // ✘ returnType.arrayShape: @return list<array{id: int}>
    {
        return array_map(static fn (int $id): array => ['id' => $id], array_values($ids));
    }

    /** @return array{id: mixed, name?: string} */
    public function getMixedInShape(int $id): array // ✘ returnType.mixed: @return array{id: int, name?: string}
    {
        return ['id' => $id];
    }

    /** @return array{ids: array<int>} */
    public function getListInShape(int ...$ids): array // ✘ returnType.list: @return array{ids: list<int>}
    {
        return ['ids' => array_values($ids)];
    }

    /** @return array{id: int} */
    public function getPrecise(): array // ✔
    {
        return ['id' => 1];
    }

    /** @return array<string, int> */
    public function getUnknownKey(string $key): array // ✘ returnType.nonEmptyArray: @return non-empty-array<string, int>
    {
        return [$key => 1, 'id' => 2];
    }

    /** @return non-empty-list<int|string> */
    public function getPositions(): array // ✔ the positions of a list are not keys
    {
        return [1, 'a'];
    }
}
