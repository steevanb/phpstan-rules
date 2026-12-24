<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Condition;

use PhpParser\Node\Expr;

final readonly class AbsenceComparison
{
    public function __construct(public Expr $expression, public AbsenceEnum $absence)
    {
    }
}
