<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\PreciseType\CommonObjectType;

final class House implements \Stringable
{
    #[\Override]
    public function __toString(): string
    {
        return static::class;
    }
}
