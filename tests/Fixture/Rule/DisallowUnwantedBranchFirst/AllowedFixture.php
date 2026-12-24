<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\DisallowUnwantedBranchFirst;

final class AllowedFixture
{
    /** @param array<string> $lines */
    public function guard(?string $error, \DateTimeInterface $date, array $lines, int|false $timestamp): string
    {
        if ($date instanceof \DateTimeImmutable === false) {
            throw new \InvalidArgumentException();
        }

        if (!$date instanceof \DateTimeImmutable) {
            throw new \InvalidArgumentException();
        }

        if ($error === null) {
            return 'none';
        }

        if ($lines === []) {
            return 'none';
        }

        if ($timestamp === false) {
            return 'none';
        }

        return $error;
    }

    public function chain(?string $error, ?string $otherError): void
    {
        if ($error === null) {
            echo 'none';
        } elseif ($otherError === null) {
            echo $error;
        } else {
            echo $otherError;
        }

        if ($error === null) {
            echo 'none';
        } else if (is_string($otherError)) {
            echo $otherError;
        }
    }

    public function wantedFirst(?string $error, ?\DateTimeImmutable $date, int|false $timestamp): void
    {
        if ($date instanceof \DateTimeImmutable) {
            echo $date->format('Y');
        } else {
            echo 'none';
        }

        echo is_string($error) ? $error : 'none';
        echo is_int($timestamp) ? $timestamp : 'none';
    }

    /** @return array<bool> */
    public function value(?string $previous, ?string $next): array
    {
        return [$previous === null, $next === null];
    }

    public function boolean(bool $isActive, ?bool $isOptional, mixed $mixed, string $value): void
    {
        echo $isActive === false ? 'inactive' : 'active';
        echo $isOptional === false ? 'inactive' : 'active';
        echo $mixed === false ? 'false' : 'other';
        echo is_dir($value) === false ? 'missing' : 'found';
        echo !$isActive ? 'inactive' : 'active';

        if ($isActive === false) {
            echo 'inactive';
        } else {
            echo 'active';
        }
    }

    public function other(?string $error, ?string $otherError, string $value): void
    {
        echo $error === $otherError ? 'same' : 'different';
        echo $value === 'a' ? 'b' : 'c';
        echo $error === null || $otherError === null ? 'missing' : 'both';
        var_dump($error === null ?: $error);
        echo match (true) {
            $error === null => 'none',
            default => $error,
        };
    }
}
