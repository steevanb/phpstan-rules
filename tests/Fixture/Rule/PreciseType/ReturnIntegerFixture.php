<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\ReturnInteger;

/** Ranges of integers. */
final class ReturnIntegerFixture
{
    public function getLength(string $name): int // ✘ returnType.intRange: @return int<0, max>
    {
        return strlen($name);
    }

    /** @param list<string> $names */
    public function count(array $names): int // ✘ returnType.intRange: @return int<0, max>
    {
        return count($names);
    }

    public function getPositive(string $name): int // ✘ returnType.intRange: @return int<1, max>
    {
        return strlen($name) + 1;
    }

    public function compare(int $a, int $b): int // ✘ returnType.intRange: @return int<-1, 1>
    {
        return $a <=> $b;
    }

    public function getRandom(): int // ✘ returnType.intRange: @return int<1, 6>
    {
        return random_int(1, 6);
    }

    public function getLengthOrNull(?string $name): ?int // ✘ returnType.intRange: @return int<0, max>|null
    {
        return is_string($name) ? strlen($name) : null;
    }

    public function getLengthOrZero(?string $name): int // ✘ returnType.intRange: @return int<0, max>
    {
        if (is_string($name)) {
            return strlen($name);
        }

        return 0;
    }

    /** @return int<0, max> */
    public function getWiderRange(string $name): int // ✘ returnType.intRange: @return int<1, max>
    {
        return strlen($name) + 1;
    }

    /** @return list<int> */
    public function getLengths(string ...$names): array // ✘ returnType.intRange: @return list<int<0, max>>
    {
        return array_map(static fn (string $name): int => strlen($name), array_values($names));
    }

    public function getLiteral(): int // ✔ a literal is an int
    {
        return 1;
    }

    public function getLiterals(bool $isOne): int // ✔ literals are an int
    {
        return $isOne ? 1 : 2;
    }

    public function add(int $a, int $b): int // ✔ the range is unknown
    {
        return $a + $b;
    }

    public function getFloat(string $name): float // ✔ an int returned as a float
    {
        return strlen($name);
    }

    /** @return positive-int */
    public function getPrecise(string $name): int // ✔
    {
        return strlen($name) + 1;
    }

    /** @return 1|2 */
    public function getPreciseLiterals(bool $isOne): int // ✔ literals are more precise than int
    {
        return $isOne ? 1 : 2;
    }

    public function getUnused(): int|string // ✔ return.unusedType of PHPStan
    {
        return 1;
    }
}
