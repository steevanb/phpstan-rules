<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowAbsenceComparison;

final class PositionFixture
{
    /** @param array<?string> $errors */
    public function run(?string $error, ?\DateTimeImmutable $date, int $created, array $errors, ?string $other): bool
    {
        if ($error !== null) {
            echo $error;
        } elseif ($date !== null) {
            echo $date->format('Y');
        }

        while ($error !== null) {
            $error = null;
        }

        echo match (true) {
            $date !== null => 'date',
            default => 'none',
        };

        echo $date !== null ? $date->format('Y') : 'none';
        var_dump(array_filter($errors, static fn(?string $item): bool => $item !== null));
        var_dump(!($date !== null));

        return $created > 0 || $other !== null;
    }
}
