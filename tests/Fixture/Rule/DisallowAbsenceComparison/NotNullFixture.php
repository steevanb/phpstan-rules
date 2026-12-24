<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowAbsenceComparison;

final class NotNullFixture
{
    /**
     * @param array<string>|null $array
     * @param 'a'|'b'|null $literal
     * @param (\Countable&\Iterator)|null $intersection
     * @param iterable<string>|null $iterable
     */
    public function run(
        ?string $string,
        ?int $int,
        ?float $float,
        ?bool $bool,
        ?array $array,
        ?string $literal,
        ?\DateTimeImmutable $date,
        ?object $object,
        string|int|null $scalars,
        \DateTimeImmutable|string|null $dateOrString,
        ?\Iterator $intersection,
        ?iterable $iterable,
        mixed $mixed,
        ?self $self,
    ): void {
        var_dump($string !== null);
        var_dump($int !== null);
        var_dump($float !== null);
        var_dump($bool !== null);
        var_dump($array !== null);
        var_dump($literal !== null);
        var_dump($date !== null);
        var_dump($object !== null);
        var_dump($scalars !== null);
        var_dump($dateOrString !== null);
        var_dump($intersection !== null);
        var_dump($iterable !== null);
        var_dump($mixed !== null);
        var_dump($self?->find() !== null);
        var_dump(($string ?? $int) !== null);
        var_dump(($found = $this->find()) !== null, $found);
        var_dump($string !== NULL);
        var_dump($string !== \null);
        $anonymous = $int === 1 ? new class {} : null;
        var_dump($anonymous !== null);
    }

    private function find(): ?\ArrayObject
    {
        return null;
    }
}
