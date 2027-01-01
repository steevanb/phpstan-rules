<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\UsedTrait;

interface AnimalInterface {}

/** A trait is analysed by each class using it, its types are reported once. */
trait NameTrait
{
    private mixed $name = null; // ✘ propertyType.mixed: int|string|null

    private function getName(): mixed // ✘ returnType.mixed: int
    {
        return 1;
    }

    private function setName(mixed $name): void // ✘ parameterType.mixed: int|string
    {
    }

    public function getPublic(): mixed // ✘ [overridable] returnType.mixed: int
    {
        return 1;
    }
}

final class DogFixture
{
    use NameTrait;

    public function call(): void
    {
        $this->name = 1;
        $this->setName(1);
        $this->getName();
    }
}

class CatFixture
{
    use NameTrait;

    public function call(): void
    {
        $this->name = 'a';
        $this->setName('a');
        $this->getName();
    }
}
