<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\PreciseType;

use PHPStan\Type\Type;

final readonly class NarrowedType
{
    /** @param list<RefinementEnum> $refinements empty when the declared type is precise enough */
    public function __construct(public Type $type, public array $refinements = [])
    {
    }
}
