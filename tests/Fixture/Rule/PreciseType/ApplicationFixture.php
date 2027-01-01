<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Application;

/*
 * Usual structures of an application: controllers, DTO, transformers, exceptions, mock helpers, ...
 */

enum SizeEnum: string { case SMALL = 'small'; case BIG = 'big'; }
interface IdInterface {}
interface FeedableInterface {}
final class Uuid { public function toString(): string { return 'dog-' . rand(); } } // ✘ returnType.nonEmptyString: @return non-empty-string

final class Dog implements IdInterface, FeedableInterface
{
    public \DateTimeImmutable $createdAt;

    public int|string $duration = 1;

    public SizeEnum $size = SizeEnum::SMALL;

    private ?Uuid $id = null;

    public function getId(): ?Uuid // ✔ null is the default value of the property
    {
        return $this->id;
    }

    public function setId(Uuid $id): static
    {
        $this->id = $id;

        return $this;
    }
}

final class Cat implements IdInterface, FeedableInterface {}
final class House {}

// A controller declares the parent class, and always returns the same child.

class Response
{
    /** @param array<string, list<string>> $headers */
    public function __construct(
        mixed $data = [], // ✘ [closed] parameterType.mixed: @param array{}|DogDto|null $data
        int $status = 200, // ✔ literals
        array $headers = [], // ✔ always empty
    ) {
    }
}

final class ApiResponse extends Response {}

final class DeleteDogController
{
    public function __invoke(Dog $dog): Response // ✘ returnType.concreteClass: ApiResponse
    {
        return new ApiResponse(status: 204);
    }
}

final class GetDogController
{
    public function __invoke(?Dog $dog): Response // ✔ two classes can be returned
    {
        return $dog instanceof Dog ? new ApiResponse(DogDtoTransformer::create($dog)) : new Response(null, 404);
    }
}

// A DTO receives what a transformer formats.

final readonly class DogDto
{
    /** @param array<array-key, string> $tags */
    public function __construct(
        public ?string $id, // ✘ [closed] parameterType.nonEmptyString: @param non-empty-string|null $id
        public string $createdAt, // ✘ [closed] parameterType.nonEmptyString: @param non-empty-string $createdAt
        public string $size, // ✔ the value of an enum is a literal
        public int $tagCount, // ✘ [closed] parameterType.intRange: @param int<0, max> $tagCount
        public array $tags, // ✘ [closed] parameterType.list: @param list<string> $tags
    ) {
    }
}

final class DogDtoTransformer
{
    /** @param list<string> $tags */
    public static function create(
        Dog $dog,
        array $tags = [], // ✔ an empty list is a list
    ): DogDto {
        return new DogDto(
            $dog->getId() instanceof Uuid ? 'id-' . $dog->getId()->toString() : null,
            $dog->createdAt->format(\DateTimeInterface::ATOM),
            $dog->size->value,
            count($tags),
            $tags,
        );
    }

    /**
     * @param list<array{rate: int, amount: int}> $items
     * @return array<array-key, House>
     */
    public static function createHouses(array $items): array // ✘ returnType.list: @return list<House>
    {
        return array_map(static fn (array $item): House => new House(), $items);
    }
}

// The interface says mixed, the implementation is already more precise: it can be still more.

interface TransformerInterface
{
    public function transform(mixed $value): mixed; // ✘ [overridable] returnType.mixed: @return array{}|array{label: string, value: string} ✘ [closed] parameterType.mixed: Attribute|null
}

final readonly class Attribute
{
    public function __construct(public string $label, public string $value) {}
}

final class AttributeTransformer implements TransformerInterface
{
    /** @return array<string, mixed> */
    public function transform(mixed $value): array // ✘ returnType.arrayShape: @return array{}|array{label: string, value: string}
    {
        if ($value === null) {
            return [];
        }

        if ($value instanceof Attribute === false) {
            throw new \InvalidArgumentException();
        }

        return ['label' => $value->label, 'value' => $value->value];
    }
}

// The values of an enum are used as keys: all of them are optional.

final class Grouper
{
    /**
     * @param array<array-key, Dog> $dogs
     * @return array<string, list<string>>
     */
    public function getIdsBySize(array $dogs): array // ✘ returnType.arrayShape: @return array{small?: non-empty-list<string>, big?: non-empty-list<string>}
    {
        $ids = [];
        foreach ($dogs as $dog) {
            if ($dog->getId() instanceof Uuid) {
                $ids[$dog->size->value][] = $dog->getId()->toString();
            }
        }

        return $ids;
    }

    /**
     * @param list<Dog> $dogs
     * @return array<string, list<string>>
     */
    public function getIdsByName(array $dogs, string $name): array // ✘ returnType.nonEmptyArray: @return array<string, non-empty-list<string>>
    {
        $ids = [];
        foreach ($dogs as $dog) {
            $ids[$name . $dog->duration][] = $name;
        }

        return $ids;
    }
}

// Comparisons and guards give a range.

final class Ranges
{
    public int $deleted = 0; // ✘ [closed] propertyType.intRange: @var int<0, max>

    public function __construct(private int $maxAge) {} // ✔ any int is given

    private static function compare(Dog $left, Dog $right): int // ✘ returnType.intRange: @return int<-1, 1>
    {
        return $left->createdAt <=> $right->createdAt;
    }

    private function getMaxAge(): int // ✘ returnType.intRange: @return int<1, max>
    {
        if ($this->maxAge < 1) {
            throw new \InvalidArgumentException();
        }

        return $this->maxAge;
    }

    private function getCpuCount(): int // ✘ returnType.intRange: @return int<2, max>
    {
        $count = match (PHP_OS_FAMILY) {
            'Linux' => (int) shell_exec('nproc'),
            default => 0,
        };

        return max($count, 2);
    }

    /** @param list<Dog> $dogs */
    public function write(array $dogs): void
    {
        $this->deleted = count($dogs);
        foreach ($dogs as $index => $dog) {
            $this->writeDog($index, $dog);
        }
        $position = 0;
        foreach ($dogs as $dog) {
            $this->writePosition(++$position);
        }
    }

    private function writeDog(
        int $index, // ✘ parameterType.intRange: @param int<0, max> $index
        Dog $dog,
    ): void {
    }

    private function writePosition(int $position): void {} // ✘ parameterType.intRange: @param int<1, max> $position
}

// An exception is created from values which are not always of the same type.

final class InvalidTypeException extends \Exception
{
    public static function createShouldBeInteger(mixed $value): self // ✘ [closed] parameterType.mixed: string
    {
        return self::create($value, 'an int');
    }

    public static function createShouldBeFloat(mixed $value): self // ✘ [closed] parameterType.mixed: int|string
    {
        return self::create($value, 'a float');
    }

    private static function create(mixed $value, string $type): self // ✔ mixed is given
    {
        return new self(get_debug_type($value) . $type);
    }
}

final class NotFoundException extends \Exception
{
    public static function create(string $class): self // ✘ [closed] parameterType.classString: @param class-string<FeedableInterface&IdInterface> $class
    {
        return new self($class);
    }
}

#[\Attribute(\Attribute::TARGET_PARAMETER)]
final readonly class MapPayload
{
    /** @param class-string $payloadClass */
    public function __construct(public string $payloadClass) {} // ✘ [closed] parameterType.classString: @param class-string<Dog> $payloadClass
}

final class Accessors
{
    public function handle(#[MapPayload(Dog::class)] Dog $dog, string $value, int $age): void
    {
        $this->assertExists($dog::class);
        $this->getId($dog);
        $this->getId(new Cat());
        InvalidTypeException::createShouldBeInteger($value);
        InvalidTypeException::createShouldBeFloat($value);
        InvalidTypeException::createShouldBeFloat($age);
        NotFoundException::create(Dog::class);
        NotFoundException::create(Cat::class);
        new AttributeTransformer()->transform(null);
        new AttributeTransformer()->transform(new Attribute($value, $value));
        new Ranges($age);
    }

    private function assertExists(string $class): void {} // ✘ parameterType.classString: @param class-string<Dog> $class

    private function getId(object $entity): string // ✘ parameterType.object: FeedableInterface&IdInterface
    {
        if (method_exists($entity, 'getId') === false) {
            return '';
        }

        $id = $entity->getId();

        return $id instanceof Uuid ? $id->toString() : '';
    }
}

// A helper of the tests receives what each test overrides.

final class MockHelper
{
    public function call(Dog $dog): void
    {
        $this->getDog();
        $this->getDog(['id' => 1]);
        $this->getDog(['id' => 2, 'name' => 'Rex']);
        $this->assertGetter('a', 1);
        $this->assertGetter('b', $dog);
        $this->assertGetter('c', null);
    }

    /** @param array<string, mixed> $args */
    private function getDog(array $args = []): array // ✘ parameterType.arrayShape: @param array{}|array{id: int, name?: string} $args
    {
        return array_merge(['id' => 1, 'name' => 'Medor'], $args);
    }

    private function assertGetter(
        string $property, // ✔ literals
        mixed $expected, // ✘ parameterType.mixed: int|Dog|null
    ): void {
    }
}
