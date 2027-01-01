<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Write;

class Dog {}

/** Every way to write a property counts. */
class WriteFixture
{
    private mixed $destructured = null; // ✘ propertyType.mixed: int|null

    private mixed $keyDestructured = null; // ✘ propertyType.mixed: string|null

    private mixed $foreachValue = null; // ✘ propertyType.mixed: int|null

    private mixed $foreachKey = null; // ✘ propertyType.mixed: string|null

    private ?object $coalesced = null; // ✘ propertyType.object: Dog|null

    private string $concatenated = 'a'; // ✔ the default value is a literal

    private int $added = 0; // ✔ the sum is an int

    /** @var array<string> */
    private array $appended = []; // ✔ PHPStan does not know that it stays a list

    /** @var array<mixed> */
    private array $keyed = []; // ✔ PHPStan does not know the other keys

    /** @var mixed */
    private mixed $matches = []; // ✘ propertyType.mixed: @var list<non-empty-string>

    /** @var array<int, string> */
    private array $sorted = []; // ✘ propertyType.list: @var list<string>

    private readonly mixed $readonly; // ✘ propertyType.mixed: int

    /** @var mixed */
    private static mixed $static = null; // ✘ propertyType.mixed: int|string|null

    public mixed $public = null; // ✘ [closed] propertyType.mixed: int|string|null

    protected mixed $byChild = null; // ✘ [closed] propertyType.mixed: string|null

    private mixed $same = 1; // ✘ propertyType.mixed: int

    private mixed $dynamic = 1; // ✘ propertyType.mixed: int

    private mixed $inClosure = null; // ✘ propertyType.mixed: int|null

    private mixed $chained = null; // ✘ propertyType.mixed: int|null

    private mixed $otherInstance = null; // ✘ propertyType.mixed: int|null

    private static mixed $onInstance = null; // ✘ propertyType.mixed: int|null

    private mixed $dynamicName = null; // ✔ no visible assignment

    /** @var list<Dog|null> */
    private array $dogs; // ✘ propertyType.nonEmptyArray: @var non-empty-list<Dog|null>

    /** @param array<string, int> $values */
    public function __construct(array $values, string $text, int $number)
    {
        [$this->destructured] = [$number];
        ['key' => $this->keyDestructured] = ['key' => $text];
        foreach ($values as $this->foreachKey => $this->foreachValue) {
            echo 'a';
        }
        $this->coalesced ??= new Dog();
        $this->concatenated .= $text;
        $this->added += $number;
        $this->appended[] = $text;
        $this->keyed[$text] = 1;
        preg_match('/a/', $text, $this->matches);
        $this->sorted = array_values($values) === [] ? [] : [$text];
        sort($this->sorted);
        $this->readonly = $number;
        self::$static = 1;
        static::$static = 'a';
        $this->same = 2;
        $this->dynamic = 2;
        $closure = function () use ($number): void {
            $this->inClosure = $number;
        };
        $closure();
        $this->chained = $local = $number;
        $other = new self($values, $text, $local);
        $other->otherInstance = 1;
        $this->dogs = [new Dog()];
        $this::$onInstance = 1;
        $name = 'dynamic' . $text;
        $this->$name = 1;
    }
}

final class ChildFixture extends WriteFixture
{
    private mixed $same = 'a'; // ✘ propertyType.mixed: string

    public function write(WriteFixture $parent): void
    {
        $this->byChild = 'a';
        $this->same = 'b';
        $parent->public = 1;
        $this->public = 'a';
    }
}

final class First
{
    public mixed $value; // ✘ [closed] propertyType.mixed: int
}

final class Second
{
    public mixed $value; // ✘ [closed] propertyType.mixed: int|string
}

function write(First|Second $object, Second $second): void
{
    $object->value = 1;
    $second->value = 'a';
}
