<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\PreciseType;

/** The value is the end of the error identifier. */
enum RefinementEnum: string
{
    case MIXED = 'mixed';
    case OBJECT = 'object';
    case CONCRETE_CLASS = 'concreteClass';
    case ARRAY_SHAPE = 'arrayShape';
    case LIST = 'list';
    case ARRAY_KEY = 'arrayKey';
    case NON_EMPTY_ARRAY = 'nonEmptyArray';
    case CLASS_STRING = 'classString';
    case NUMERIC_STRING = 'numericString';
    case NON_EMPTY_STRING = 'nonEmptyString';
    case INT_RANGE = 'intRange';

    public function getReason(): string
    {
        return match ($this) {
            static::MIXED => 'the type behind mixed is known',
            static::OBJECT => 'the class behind object is known',
            static::CONCRETE_CLASS => 'it is always the same class',
            static::ARRAY_SHAPE => 'the keys of the array are known',
            static::LIST => 'the array is always a list',
            static::ARRAY_KEY => 'the type of the array keys is known',
            static::NON_EMPTY_ARRAY => 'the array is never empty',
            static::CLASS_STRING => 'the string is always the name of a class',
            static::NUMERIC_STRING => 'the string is always numeric',
            static::NON_EMPTY_STRING => 'the string is never empty',
            static::INT_RANGE => 'the range of the integer is known',
        };
    }
}
