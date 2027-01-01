<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Mock;

use PHPUnit\Framework\TestCase;

interface AnimalInterface {}
class Dog implements AnimalInterface {}

/** A mock given by a test is the mocked class. */
final class MockFixture extends TestCase
{
    private object $property; // ✘ propertyType.object: Dog

    private Dog $dog; // ✔

    public function call(): void
    {
        $this->property = $this->createMock(Dog::class);
        $this->dog = $this->createMock(Dog::class);
        $this->feed($this->createMock(Dog::class), $this->createStub(Dog::class), $this->createMock(Dog::class));
    }

    private function feed(
        mixed $mixed, // ✘ parameterType.mixed: Dog
        object $object, // ✘ parameterType.object: Dog
        Dog $dog, // ✔
    ): void {
    }

    private function getDog(): Dog // ✔ the mock is a Dog
    {
        return $this->createMock(Dog::class);
    }

    private function getObject(): object // ✘ returnType.object: \PHPUnit\Framework\MockObject\MockObject&Dog
    {
        return $this->createMock(Dog::class);
    }

    private function getInterface(): AnimalInterface // ✘ returnType.concreteClass: \PHPUnit\Framework\MockObject\MockObject&Dog
    {
        return $this->createMock(Dog::class);
    }
}
