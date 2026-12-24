<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowUnwantedBranchFirst;

final class IfFixture
{
    /** @param array<string> $lines */
    public function run(
        ?\DateTimeImmutable $date,
        ?string $error,
        string $value,
        array $lines,
        int|false $timestamp,
    ): void {
        if ($date === null) {
            echo 'none';
        } else {
            echo $date->format('Y');
        }

        if ($error == null) {
            echo 'none';
        } else {
            echo $error;
        }

        if ('' === $value) {
            echo 'none';
        } else {
            echo $value;
        }

        if ($lines === []) {
            echo 'none';
        } else {
            echo count($lines);
        }

        if ($timestamp === false) {
            echo 'none';
        } else {
            echo $timestamp;
        }

        if ($value === 'a') {
            if ($error === null) {
                echo 'none';
            } else {
                echo $error;
            }
        }

        if ($error === null) {
            echo 'none';
        } else {
            if ($value === 'a') {
                echo 'a';
            }

            echo $error;
        }

        if ($error === null) :
            echo 'none';
        else :
            echo $error;
        endif;
    }
}
