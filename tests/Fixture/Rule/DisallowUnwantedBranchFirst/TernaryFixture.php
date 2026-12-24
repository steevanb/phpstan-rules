<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowUnwantedBranchFirst;

final class TernaryFixture
{
    /** @param array<string> $lines */
    public function run(
        ?\DateTimeImmutable $date,
        ?string $error,
        string $value,
        array $lines,
        int|false $timestamp,
        mixed $mixed,
    ): void {
        var_dump($date === null ? null : $date->format('Y'));
        var_dump($error === null ? 'none' : $error);
        var_dump($value === '' ? null : $value);
        var_dump($lines === [] ? null : $lines);
        var_dump($timestamp === false ? null : $timestamp);
        var_dump($mixed === null ? 'none' : $mixed);
        var_dump(null === $date ? null : $date->format('Y'));
        var_dump('' === $value ? null : $value);
        var_dump($error == null ? 'none' : $error);
        var_dump(($error === null) ? 'none' : $error);
        var_dump($value === 'a' ? 'b' : ($error === null ? 'none' : $error));
        var_dump(
            $date === null
                ? null
                : $date->format('Y')
        );
    }
}
