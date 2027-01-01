<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Constructor;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class AttributeFixture
{
    public function __construct(
        mixed $value, // ✘ [closed] parameterType.mixed: int
        mixed $named = null, // ✘ [closed] parameterType.mixed: string|null
    ) {
    }
}

class ParentFixture
{
    public function __construct(mixed $value) {} // ✘ [closed] parameterType.mixed: @param int|non-empty-string $value
}

#[AttributeFixture(1)]
final class InheritingFixture extends ParentFixture {}

#[AttributeFixture(2, named: 'a')]
final class CallingFixture extends ParentFixture
{
    public function __construct(mixed $value) // ✘ [closed] parameterType.mixed: int
    {
        parent::__construct('value ' . $value);
    }
}

final class PrivateFixture
{
    public static function create(): self
    {
        return new self(1);
    }

    private function __construct(mixed $value) {} // ✘ parameterType.mixed: int
}

/** @param class-string<DynamicFixture> $class */
function create(string $class): void
{
    new InheritingFixture(1);
    new CallingFixture(1);
    new $class(1);
}

final class DynamicFixture
{
    public function __construct(mixed $value) {} // ✘ [closed] parameterType.mixed: int
}

final class NeverCreatedFixture
{
    public function __construct(mixed $value) {} // ✔ no visible call
}
