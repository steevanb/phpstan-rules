<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\SplitTrait;

trait SplitTrait
{
    private mixed $value = null;

    private function getValue(): mixed
    {
        return 1;
    }
}
