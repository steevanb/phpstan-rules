<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\ReturnString;

interface AnimalInterface {}
final class Dog implements AnimalInterface {}
final class Cat implements AnimalInterface {}
final class House {}

/** class-string, numeric-string and non-empty-string. */
final class ReturnStringFixture
{
    public function getClass(): string // ✘ returnType.classString: @return class-string<Dog>
    {
        return Dog::class;
    }

    public function getClassOrNull(bool $isNull): ?string // ✘ returnType.classString: @return class-string<Dog>|null
    {
        return $isNull ? null : Dog::class;
    }

    public function getClasses(bool $isDog): string // ✘ returnType.classString: @return class-string<AnimalInterface>
    {
        return $isDog ? Dog::class : Cat::class;
    }

    public function getClassOf(AnimalInterface $animal): string // ✘ returnType.classString: @return class-string<AnimalInterface>
    {
        return $animal::class;
    }

    public function getClassOfObject(object $object): string // ✘ returnType.classString: @return class-string
    {
        return get_class($object);
    }

    /** @return class-string */
    public function getBareClassString(): string // ✘ returnType.classString: @return class-string<Dog>
    {
        return Dog::class;
    }

    /** @return non-empty-string */
    public function getNonEmptyClass(): string // ✘ returnType.classString: @return class-string<Dog>
    {
        return Dog::class;
    }

    /** @return list<string> */
    public function getListOfClasses(): array // ✘ returnType.nonEmptyArray: @return non-empty-list<class-string<Dog>> ✘ returnType.classString: @return non-empty-list<class-string<Dog>>
    {
        return [Dog::class];
    }

    public function getPrefixed(string $name): string // ✘ returnType.nonEmptyString: @return non-empty-string
    {
        return 'dog ' . $name;
    }

    public function getNonFalsy(string $name): string // ✘ returnType.nonEmptyString: @return non-empty-string
    {
        return sprintf('dog %s', $name);
    }

    public function getPrefixedOrNull(?string $name): ?string // ✘ returnType.nonEmptyString: @return non-empty-string|null
    {
        return is_string($name) ? 'dog ' . $name : null;
    }

    public function getClassOrPrefixed(bool $isClass, string $name): string // ✘ returnType.nonEmptyString: @return non-empty-string
    {
        return $isClass ? Dog::class : 'dog ' . $name;
    }

    public function getNumeric(int $age): string // ✘ returnType.numericString: @return numeric-string
    {
        return (string) $age;
    }

    /** @return non-empty-string */
    public function getNonEmptyNumeric(int $age): string // ✘ returnType.numericString: @return numeric-string
    {
        return (string) $age;
    }

    public function getLiteral(): string // ✔ a literal is a string
    {
        return 'dog';
    }

    public function getLiterals(bool $isDog): string // ✔ literals are a string
    {
        return $isDog ? 'dog' : 'cat';
    }

    public function getErrorMessage(): string // ✔ 'Error' is not \Error::class
    {
        return 'Error';
    }

    public function getClassOrLiteral(bool $isClass): string // ✔ a literal is a string
    {
        return $isClass ? Dog::class : 'dog';
    }

    public function trim(string $name): string // ✔ it can be empty
    {
        return trim($name);
    }

    public function getUppercase(string $name): string // ✔ uppercase-string is not required
    {
        return strtoupper($name);
    }

    /** @return class-string<AnimalInterface> */
    public function getGenericClassString(): string // ✔ the class is already written
    {
        return Dog::class;
    }

    /** @return 'cat'|'dog' */
    public function getPreciseLiterals(bool $isDog): string // ✔ literals are more precise than string
    {
        return $isDog ? 'dog' : 'cat';
    }

    /** @return non-falsy-string */
    public function getPreciseNonFalsy(string $name): string // ✔ non-falsy-string is more precise than non-empty-string
    {
        return 'dog ' . $name;
    }
}
