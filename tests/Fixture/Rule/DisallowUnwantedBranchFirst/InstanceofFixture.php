<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowUnwantedBranchFirst;

final class InstanceofFixture
{
    public function run(\DateTimeInterface $date): void
    {
        if ($date instanceof \DateTimeImmutable === false) {
            echo 'mutable';
        } else {
            echo 'immutable';
        }

        if (false === $date instanceof \DateTimeImmutable) {
            echo 'mutable';
        } else {
            echo 'immutable';
        }

        if (!$date instanceof \DateTimeImmutable) {
            echo 'mutable';
        } else {
            echo 'immutable';
        }

        echo $date instanceof \DateTimeImmutable === false ? 'mutable' : 'immutable';
        echo !$date instanceof \DateTimeImmutable ? 'mutable' : 'immutable';
        echo $date instanceof \DateTimeImmutable == false ? 'mutable' : 'immutable';
    }
}
