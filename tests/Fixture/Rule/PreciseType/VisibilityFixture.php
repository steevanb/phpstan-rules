<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Visibility;

/** A library can't know who calls, overrides or writes what is not private. */
class VisibilityFixture
{
    public mixed $publicProperty = 1; // ✘ [closed] propertyType.mixed: int

    protected mixed $protectedProperty = 1; // ✘ [closed] propertyType.mixed: int

    private mixed $privateProperty = 1; // ✘ propertyType.mixed: int

    public private(set) mixed $privateSetProperty = 1; // ✘ propertyType.mixed: int

    public protected(set) mixed $protectedSetProperty = 1; // ✘ [closed] propertyType.mixed: int

    public function call(): void
    {
        $this->publicProperty = 2;
        $this->protectedProperty = 2;
        $this->privateProperty = 2;
        $this->privateSetProperty = 2;
        $this->protectedSetProperty = 2;

        $this->publicParameter(1);
        $this->protectedParameter(1);
        $this->privateParameter(1);
        $this->finalParameter(1);
    }

    public function publicParameter(mixed $value): void {} // ✘ [closed] parameterType.mixed: int

    protected function protectedParameter(mixed $value): void {} // ✘ [closed] parameterType.mixed: int

    private function privateParameter(mixed $value): void {} // ✘ parameterType.mixed: int

    final public function finalParameter(mixed $value): void {} // ✘ [closed] parameterType.mixed: int

    public function getPublic(): mixed // ✘ [overridable] returnType.mixed: int
    {
        return 1;
    }

    protected function getProtected(): mixed // ✘ [overridable] returnType.mixed: int
    {
        return 1;
    }

    private function getPrivate(): mixed // ✘ returnType.mixed: int
    {
        return 1;
    }

    final public function getFinal(): mixed // ✘ returnType.mixed: int
    {
        return 1;
    }
}

final class FinalVisibilityFixture
{
    public function getPublic(): mixed // ✘ returnType.mixed: int
    {
        return 1;
    }

    protected function getProtected(): mixed // ✘ returnType.mixed: int
    {
        return 1;
    }
}

enum EnumVisibilityFixture
{
    case DOG;

    public function getPublic(): mixed // ✘ returnType.mixed: int
    {
        return 1;
    }
}
