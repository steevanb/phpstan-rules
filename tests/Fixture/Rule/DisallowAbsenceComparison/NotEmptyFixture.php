<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowAbsenceComparison;

final class NotEmptyFixture
{
    /** @param array<string> $lines */
    public function run(array $lines, string $line): void
    {
        var_dump($lines !== []);
        var_dump($lines !== array());
        var_dump(array_filter($lines) !== []);
        var_dump($line !== '');
        var_dump($line !== "");
        var_dump(trim($line) !== '');
    }
}
