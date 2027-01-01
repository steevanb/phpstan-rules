<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Hierarchy;

class Dog {}

interface BaseInterface
{
    public function getSingle(): object; // ✘ [overridable] returnType.object: Dog

    public function getFromTrait(): mixed; // ✘ [overridable] returnType.mixed: int

    public function getFromEnum(): mixed; // ✘ [overridable] returnType.mixed: int|string

    public function getNotImplemented(): mixed; // ✔ no implementation

    public function getGenerated(): mixed; // ✔ an implementation is a generator
}

interface ChildInterface extends BaseInterface
{
}

trait ImplementationTrait
{
    public function getFromTrait(): mixed // ✔ the type is imposed by the interface
    {
        return 1;
    }
}

abstract class AbstractImplementation implements ChildInterface
{
    use ImplementationTrait;

    abstract protected function getAbstract(): mixed; // ✘ [overridable] returnType.mixed: int|string

    public function getFromEnum(): mixed // ✔ the type is imposed by the interface
    {
        return 'a';
    }

    protected function getFromGrandchild(): mixed // ✘ [overridable] returnType.mixed: int|string
    {
        return 1;
    }

    private function getPrivate(): mixed // ✘ returnType.mixed: int
    {
        return 1;
    }
}

abstract class AbstractMiddle extends AbstractImplementation
{
    public function getSingle(): object // ✔ the type is imposed by the interface
    {
        return new Dog();
    }

    protected function getAbstract(): mixed // ✔ the type is imposed by the parent class
    {
        return 1;
    }

    private function getPrivate(): mixed // ✘ returnType.mixed: string
    {
        return 'a';
    }
}

final class Grandchild extends AbstractMiddle
{
    protected function getAbstract(): string // ✔
    {
        return 'a';
    }

    protected function getFromGrandchild(): mixed // ✔ the type is imposed by the parent class
    {
        return 'a';
    }

    public function getGenerated(): mixed // ✔ the type is imposed by the interface
    {
        yield 1;
    }

    public function getNotImplemented(): mixed // ✔ the type is imposed by the interface
    {
        throw new \LogicException();
    }
}

abstract class AbstractNotExtended
{
    abstract protected function getWithoutImplementation(): mixed; // ✔ no implementation
}

enum EnumImplementation implements BaseInterface
{
    case DOG;

    public function getSingle(): Dog // ✔
    {
        return new Dog();
    }

    public function getFromTrait(): int // ✔
    {
        return 1;
    }

    public function getFromEnum(): int // ✔
    {
        return 1;
    }

    public function getGenerated(): int // ✔
    {
        return 1;
    }

    public function getNotImplemented(): never // ✔
    {
        throw new \LogicException();
    }
}

/** @template T of object */
abstract class AbstractRepository
{
    /** @return T */
    abstract public function find(): object; // ✔ T is more precise than object

    /** @return list<T> */
    public function findAll(): array // ✔ T is more precise than object
    {
        return [$this->find()];
    }
}

/** @extends AbstractRepository<Dog> */
final class DogRepository extends AbstractRepository
{
    public function find(): object // ✔ the PHPDoc of the parent class says Dog
    {
        return new Dog();
    }
}

class WideParent
{
    /**
     * @param list<int> $values
     * @return array<mixed>
     */
    public function getNarrowedByPhpDoc(array $values): array // ✘ [overridable] returnType.mixed: @return list<int|string> ✘ [overridable] returnType.list: @return list<int|string>
    {
        return $values;
    }

    public function accept(Dog $dog): void {} // ✔
}

final class NarrowChild extends WideParent
{
    /**
     * @param list<int> $values
     * @return array<string>
     */
    public function getNarrowedByPhpDoc(array $values): array // ✘ returnType.list: @return list<string>
    {
        return array_map(static fn (int $value): string => trim('a', (string) $value), $values);
    }

    public function accept(mixed $dog): void {} // ✔ wider than the parent class on purpose
}
