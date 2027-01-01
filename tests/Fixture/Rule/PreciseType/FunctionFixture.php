<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Functions;

final class Dog {}

function getInt(): mixed // ✘ returnType.mixed: int
{
    return 1;
}

function getDog(): object // ✘ returnType.object: Dog
{
    return new Dog();
}

/** @return array<string> */
function getNames(string $name): array // ✘ returnType.list: @return non-empty-list<string> ✘ returnType.nonEmptyArray: @return non-empty-list<string>
{
    return [$name];
}

function decode(string $json): mixed // ✔ json_decode() returns mixed
{
    return json_decode($json);
}

/** @return iterable<int> */
function generate(): iterable // ✔ generators are not checked
{
    yield 1;
}

function feed(mixed $dog): void {} // ✘ [closed] parameterType.mixed: Dog

function callback(mixed $value): void {} // ✔ used as a callable

function callbackByName(mixed $value): void {} // ✔ used as a callable

function callbackByFullName(mixed $value): void {} // ✔ used as a callable

function call(): void
{
    callbackByFullName(1);
    array_map('\Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Functions\callbackByFullName', [1]);
    feed(new Dog());
    callback(1);
    array_map(callback(...), [1]);
    callbackByName(1);
    array_map('Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Functions\callbackByName', [1]);
}
