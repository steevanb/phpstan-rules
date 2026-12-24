<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowAbsenceComparison;

final class AllowedFixture
{
    private const string EMPTY = '';

    /**
     * @param array<string> $lines
     * @param array<string> $otherLines
     */
    public function run(
        ?string $error,
        ?string $otherError,
        int|false $timestamp,
        array $lines,
        array $otherLines,
        bool $isActive,
        ?\DateTimeImmutable $date,
    ): void {
        var_dump($error === null);
        var_dump($timestamp === false);
        var_dump($lines === []);
        var_dump($error === '');
        var_dump($error == null);

        var_dump($error !== $otherError);
        var_dump(count($lines) !== count($otherLines));
        var_dump($lines !== $otherLines);
        var_dump($error != $otherError);

        var_dump($isActive !== true);
        var_dump($timestamp !== 0);
        var_dump($error !== '0');
        var_dump($error !== ' ');
        var_dump($lines !== ['']);
        var_dump($lines !== [null]);
        var_dump($error !== self::EMPTY);
        var_dump($timestamp !== PHP_INT_MAX);

        var_dump(is_string($error));
        var_dump(is_int($timestamp));
        var_dump(count($lines) > 0);
        var_dump($date instanceof \DateTimeImmutable);
        var_dump($date instanceof \DateTimeImmutable === false);
    }
}
