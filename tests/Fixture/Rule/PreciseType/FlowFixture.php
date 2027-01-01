<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Flow;

class Dog {}

/** Only what the method itself returns counts, whatever the way. */
final class FlowFixture
{
    public function withClosure(): mixed // ✘ returnType.mixed: int
    {
        $closure = function (): string {
            return 'a';
        };
        $closure();

        return 1;
    }

    public function withAnonymousClass(): mixed // ✘ returnType.mixed: int
    {
        $object = new class {
            public function getName(): string
            {
                return 'a';
            }
        };
        $object->getName();

        return 1;
    }

    public function withGeneratorInClosure(): mixed // ✘ returnType.mixed: int
    {
        $closure = static function (): iterable {
            yield 'a';
        };
        iterator_to_array($closure());

        return 1;
    }

    public function withTry(): mixed // ✘ returnType.mixed: int|string
    {
        try {
            return random_int(1, 2) + 5 > 6 ? 1 : 2;
        } catch (\Throwable) {
            return 'a';
        }
    }

    public function withThrow(bool $isInt): mixed // ✘ returnType.mixed: int
    {
        return $isInt ? 1 : throw new \LogicException();
    }

    public function withMatch(int $value): mixed // ✘ returnType.mixed: bool|int|string
    {
        return match ($value) {
            1 => 1,
            2 => 'a',
            default => false,
        };
    }

    public function withEmptyReturn(bool $isEmpty): ?object // ✘ returnType.object: Dog|null
    {
        if ($isEmpty) {
            return null;
        }

        return new Dog();
    }

    public function withInstanceof(object $object): object // ✔ the other class is unknown
    {
        if ($object instanceof Dog) {
            return $object;
        }

        return $object;
    }

    public function withInstanceofOnly(object $object): object // ✘ returnType.object: Dog
    {
        return $object instanceof Dog ? $object : throw new \LogicException();
    }

    public function withVarTag(string $json): mixed // ✘ returnType.mixed: @return list<int>
    {
        /** @var list<int> $values */
        $values = json_decode($json);

        return $values;
    }

    /** @phpstan-return array<string> */
    public function withPhpStanTag(string $value): array // ✘ returnType.list: @return non-empty-list<string> ✘ returnType.nonEmptyArray: @return non-empty-list<string>
    {
        return [$value];
    }

    public function recursive(int $value): mixed // ✔ the recursive call returns mixed
    {
        return $value > 1 ? $this->recursive($value - 1) : 1;
    }

    public function nothing(): void {} // ✔

    public function neverReturns(): never // ✔
    {
        throw new \LogicException();
    }

    /** @return array<int> */
    public function guarded(int ...$values): array // ✘ returnType.list: @return list<int>
    {
        $list = array_values($values);
        if ($list === []) {
            return [];
        }

        return $list;
    }

    public function anonymousMethod(): void
    {
        new class {
            public function call(): void
            {
                $this->getInt('dog ' . rand());
            }

            private function getInt(string $value): mixed // ✘ returnType.mixed: int ✘ parameterType.nonEmptyString: @param non-empty-string $value
            {
                return 1;
            }
        };
    }
}
