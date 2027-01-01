<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Property;

interface AnimalInterface {}
class Dog implements AnimalInterface {}
class Cat implements AnimalInterface {}

/** Each property is compared with its default value and all its assignments. */
final class PropertyFixture
{
    private mixed $mixed; // ✘ propertyType.mixed: int|string

    private mixed $withDefault = null; // ✘ propertyType.mixed: int|null

    private object $object; // ✘ propertyType.object: Dog

    private ?object $nullable = null; // ✘ propertyType.object: Dog|null

    private object $objects; // ✘ propertyType.object: AnimalInterface

    /** @var array<string> */
    private array $list = []; // ✘ propertyType.list: @var list<string>

    /** @var list<string> */
    private array $nonEmptyList; // ✘ propertyType.nonEmptyArray: @var non-empty-list<string>

    /** @var array<string, int|string> */
    private array $shape; // ✘ propertyType.arrayShape: @var array{id: int, name: string}

    private string $class; // ✘ propertyType.classString: @var class-string<Dog>

    private string $name; // ✘ propertyType.nonEmptyString: @var non-empty-string

    private string $age; // ✘ propertyType.numericString: @var numeric-string

    private int $length = 0; // ✘ propertyType.intRange: @var int<0, max>

    private int $uninitializedLength; // ✘ propertyType.intRange: @var int<0, max>

    private static mixed $static = 1; // ✘ propertyType.mixed: int

    private mixed $cloned = 1; // ✘ propertyType.mixed: int|string

    private mixed $incremented = 1; // ✘ propertyType.mixed: float|int

    private AnimalInterface $interface; // ✔ depending on the abstraction is what is wanted

    private mixed $decoded; // ✔ mixed is assigned

    private mixed $onlyDefault = 1; // ✔ no visible assignment

    private mixed $onlyNull = null; // ✔ only null: the type of the value is unknown

    private mixed $reference = 1; // ✔ what is written through the reference is unknown

    private $withoutType = 1; // ✔ missingType.property of PHPStan

    /** @var non-empty-list<string> */
    private array $precise = ['a']; // ✔

    private string $maybeEmpty = ''; // ✔ the default value is empty

    private mixed $hooked { // ✔ a property with hooks is not checked
        get => $this->hooked;
        set => $value;
    }

    public function __construct(
        string $name,
        Dog $dog,
        string $json,
        private mixed $promoted, // ✘ [closed] parameterType.mixed: int|string
        private mixed $promotedOnly, // ✘ [closed] parameterType.mixed: int
    ) {
        $this->mixed = 1;
        $this->mixed = 'a';
        $this->withDefault = 1;
        $this->object = $dog;
        $this->nullable = $dog;
        $this->objects = $dog;
        $this->objects = new Cat();
        $this->list = array_values(array_unique([$name, 'a']));
        $this->nonEmptyList = [$name];
        $this->shape = ['id' => 1, 'name' => $name];
        $this->class = Dog::class;
        $this->name = 'dog ' . $name;
        $this->age = (string) strlen($name);
        $this->length = strlen($name);
        $this->uninitializedLength = strlen($name);
        self::$static = 2;
        $this->incremented++;
        $this->interface = $dog;
        $this->decoded = json_decode($json);
        $this->onlyNull = null;
        $this->reference = 2;
        $reference = &$this->reference;
        $reference = $name;
        $this->withoutType = 2;
        $this->precise = [$name];
        $this->maybeEmpty = 'dog ' . $name;
        $this->hooked = 1;
        $this->promoted = 'a';
    }

    public function withCloned(): self
    {
        $this->cloned = 2;

        return clone($this, ['cloned' => 'a']);
    }

    public static function create(): self
    {
        return new self('a', new Dog(), '{}', 1, 1);
    }
}

class ParentFixture
{
    protected mixed $inherited = 1; // ✘ [closed] propertyType.mixed: int|string
}

final class ChildFixture extends ParentFixture
{
    protected mixed $inherited = 1; // ✔ PHP forbids another type than the one of the parent class

    public function write(ParentFixture $parent): void
    {
        $this->inherited = 2;
        $parent->inherited = 'a';
        $parent->inherited = 1;
    }
}
