<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowAbsenceComparison;

final class OperandsAndLooseFixture
{
    /** @param array<string> $lines */
    public function run(?string $error, int|false $timestamp, array $lines, string $line): void
    {
        var_dump(null !== $error);
        var_dump(false !== $timestamp);
        var_dump([] !== $lines);
        var_dump('' !== $line);

        var_dump($error != null);
        var_dump($timestamp != false);
        var_dump($lines != []);
        var_dump($line != '');
        var_dump(null != $error);
        var_dump($error <> null);
    }
}
