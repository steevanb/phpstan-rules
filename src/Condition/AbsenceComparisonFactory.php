<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Condition;

use PhpParser\Node\{
    Expr,
    Expr\Array_,
    Expr\BinaryOp,
    Expr\ConstFetch,
    Scalar\String_,
};

final readonly class AbsenceComparisonFactory
{
    /** Null when none of the operands is null, false, [] or '' */
    public function create(BinaryOp $comparison): ?AbsenceComparison
    {
        $rightAbsence = $this->getAbsence($comparison->right);
        if ($rightAbsence instanceof AbsenceEnum) {
            return new AbsenceComparison($comparison->left, $rightAbsence);
        }

        $leftAbsence = $this->getAbsence($comparison->left);

        return $leftAbsence instanceof AbsenceEnum
            ? new AbsenceComparison($comparison->right, $leftAbsence)
            : null;
    }

    private function getAbsence(Expr $operand): ?AbsenceEnum
    {
        return match (true) {
            $operand instanceof ConstFetch => match ($operand->name->toLowerString()) {
                'null' => AbsenceEnum::NULL,
                'false' => AbsenceEnum::FALSE,
                default => null,
            },
            $operand instanceof Array_ && count($operand->items) === 0 => AbsenceEnum::EMPTY_ARRAY,
            $operand instanceof String_ && $operand->value === '' => AbsenceEnum::EMPTY_STRING,
            default => null,
        };
    }
}
