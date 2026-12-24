<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Condition;

enum AbsenceEnum
{
    case NULL;
    case FALSE;
    case EMPTY_ARRAY;
    case EMPTY_STRING;
}
