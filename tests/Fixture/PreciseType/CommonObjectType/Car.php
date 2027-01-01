<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\PreciseType\CommonObjectType;

final class Car implements \Stringable
{
    #[\Override]
    public function __toString(): string
    {
        return static::class;
    }
}
