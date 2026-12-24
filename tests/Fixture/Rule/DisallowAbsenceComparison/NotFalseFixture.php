<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowAbsenceComparison;

final class NotFalseFixture
{
    /** @param array<string> $lines */
    public function run(string $value, array $lines, bool $bool, \DateTimeImmutable|false $date, mixed $mixed): void
    {
        var_dump(strtotime($value) !== false);
        var_dump(strpos($value, 'a') !== false);
        var_dump(file_get_contents($value) !== false);
        var_dump(file($value) !== false);
        var_dump(array_search('a', $lines, true) !== false);
        var_dump($date !== false);
        var_dump($bool !== false);
        var_dump($date instanceof \DateTimeImmutable !== false);
        var_dump(preg_match('/a/', $value) !== false);
        var_dump($mixed !== false);
    }
}
