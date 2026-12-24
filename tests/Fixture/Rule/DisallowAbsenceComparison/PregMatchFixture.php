<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowAbsenceComparison;

final class PregMatchFixture
{
    public function run(string $value): void
    {
        var_dump(preg_match('/a/', $value) !== 1);
        var_dump(\preg_match('/a/', $value, $matches) !== 1);
        var_dump(1 !== preg_match('/a/', $value));
        var_dump(preg_match('/a/', $value) != 1);

        var_dump(preg_match('/a/', $value) === 1);
        var_dump(preg_match('/a/', $value) === 0);
        var_dump(preg_match('/a/', $value) !== 0);
        var_dump(preg_match_all('/a/', $value) !== 1);
        var_dump(strlen($value) !== 1);
        var_dump($this->preg_match() !== 1);
    }

    private function preg_match(): int
    {
        return 2;
    }
}
