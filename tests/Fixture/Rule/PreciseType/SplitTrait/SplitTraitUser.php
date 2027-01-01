<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\SplitTrait;

final class SplitTraitUser
{
    use SplitTrait;

    public function write(): void
    {
        $this->value = $this->getValue() === 1 ? 1 : 2;
    }
}
