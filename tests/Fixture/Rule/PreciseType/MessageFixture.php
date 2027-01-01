<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Message;

final class MessageFixture
{
    private object $date;

    public function __construct()
    {
        $this->date = new \DateTimeImmutable();
    }

    /** @return array<string> */
    public function getNames(string $name): array
    {
        $this->setName('dog ' . $name);

        return [$name];
    }

    private function setName(string $name): void
    {
    }
}

function getAge(): mixed
{
    return 1;
}
