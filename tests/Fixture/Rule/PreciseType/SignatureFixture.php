<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Signature;

interface EaterInterface
{
    public function eat(mixed $food, mixed $quantity): void; // ✘ [closed] parameterType.mixed: int|string ✘ [closed] parameterType.mixed: int|null
}

/** PHP allows to rename a parameter: it is still the same one. */
final class Dog implements EaterInterface
{
    public function eat(mixed $meat, mixed $food): void {} // ✔ PHP forbids a narrower type than the one of the interface
}

interface RunnerInterface
{
    public function run(mixed $speed): mixed; // ✘ [overridable] returnType.mixed: int|string ✘ [closed] parameterType.mixed: int|string
}

interface WalkerInterface
{
    public function run(mixed $speed): mixed; // ✘ [overridable] returnType.mixed: int ✘ [closed] parameterType.mixed: int
}

/** It does not implement RunnerInterface, but its child does, with this method. */
class Engine
{
    public function run(mixed $speed): mixed // ✘ [overridable] returnType.mixed: int
    {
        return 1;
    }

    public function stop(mixed $speed): void {} // ✘ [closed] parameterType.mixed: int
}

final class Car extends Engine implements RunnerInterface, WalkerInterface
{
}

final class Bike implements RunnerInterface
{
    public function run(mixed $speed): mixed // ✔ the type is imposed by the interface
    {
        return 'a';
    }
}

abstract class AbstractCreated
{
    abstract public function __construct(mixed $value); // ✘ [closed] parameterType.mixed: int
}

final class Created extends AbstractCreated
{
    public function __construct(mixed $value) {} // ✔ PHP forbids a narrower type than the one of an abstract constructor
}

final class CreatedWithOtherCase extends ParentWithOtherCase
{
    public function __Construct(mixed $value) {} // ✘ [closed] parameterType.mixed: int
}

class ParentWithOtherCase
{
    public function __construct(mixed $value) {} // ✘ [closed] parameterType.mixed: string
}

interface PartlyImplementedInterface
{
    public function implementedLater(mixed $value): void; // ✘ [closed] parameterType.mixed: int
}

abstract class AbstractPartlyImplemented implements PartlyImplementedInterface {}

interface CreatedInterface
{
    public function __construct(mixed $value); // ✘ [closed] parameterType.mixed: string
}

final class CreatedByInterface implements CreatedInterface
{
    public function __construct(mixed $value) {} // ✔ PHP forbids a narrower type than the one of the interface
}

trait AbstractTrait
{
    abstract public function accept(mixed $value): mixed; // ✔ PHPStan only analyses the method of the class

    /** @return array<string> */
    abstract public function getNames(): array; // ✔ PHPStan only analyses the method of the class
}

final class Acceptor
{
    use AbstractTrait;

    public function accept(mixed $value): mixed // ✘ returnType.mixed: int
    {
        return 1;
    }

    public function getNames(): array // ✘ returnType.list: @return non-empty-list<string> ✘ returnType.nonEmptyArray: @return non-empty-list<string>
    {
        return explode(',', 'a,b') |> array_unique(...) |> array_values(...);
    }
}

/** The names of the methods are case-insensitive. */
interface StartableInterface
{
    public function START(): mixed; // ✘ [overridable] returnType.mixed: int

    public function getSpeed(): mixed; // ✘ [overridable] returnType.mixed: string
}

class Starter
{
    public function getSpeed(): mixed // ✘ [overridable] returnType.mixed: string
    {
        return 'a';
    }

    public function start(): mixed // ✘ [overridable] returnType.mixed: int
    {
        return 1;
    }
}

final class Startable extends Starter implements StartableInterface
{
}

final class NeverCreated
{
    public function __construct(private mixed $value) {} // ✔ no visible call

    public function write(): void
    {
        $this->value = 1;
    }
}

final class CreatedTwice
{
    public function __construct(private mixed $value) {} // ✘ [closed] parameterType.mixed: int|string|null

    public function write(): void
    {
        $this->value = null;
    }
}

final class PromotedFixture
{
    public static function create(): self
    {
        return new self(1, 1, 1, 1);
    }

    private function __construct(
        public mixed $public, // ✘ [closed] parameterType.mixed: int
        public readonly mixed $readonly, // ✘ parameterType.mixed: int
        public private(set) mixed $privateSet, // ✘ parameterType.mixed: int
        private mixed $private, // ✘ parameterType.mixed: int
    ) {
    }
}

final readonly class ReadonlyFixture
{
    public mixed $property; // ✘ [closed] propertyType.mixed: int

    public static function create(): self
    {
        return new self(1);
    }

    private function __construct(
        public mixed $public, // ✘ parameterType.mixed: int
    ) {
        $this->property = 1;
    }
}

function call(
    EaterInterface $eater,
    Dog $dog,
    Engine $engine,
    RunnerInterface $runner,
    PartlyImplementedInterface $partly,
): void {
    $eater->eat(1, null);
    $dog->eat('a', 1);
    $dog->eat(food: 1, meat: 'a');
    $engine->run(1);
    $engine->stop(1);
    $runner->run('a');
    new Created(1);
    new CreatedWithOtherCase(1);
    new ParentWithOtherCase('a');
    $partly->implementedLater(1);
    new CreatedTwice(1);
    new CreatedTwice('a');
    new CreatedByInterface('a');
    new Acceptor()->accept(1);
}
