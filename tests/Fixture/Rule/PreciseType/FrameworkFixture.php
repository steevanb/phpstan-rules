<?php

declare(strict_types=1);

namespace Steevanb\PhpStanRules\Tests\Fixture\Rule\PreciseType\Framework;

/** ReadWritePropertiesExtension is how an extension says that a framework reads or writes a property. */
final class FrameworkFixture
{
    private mixed $writtenByFramework = null; // ✔ the framework writes something else

    private mixed $readByFramework = null; // ✔ the framework writes something else

    private mixed $other = null; // ✘ propertyType.mixed: int|null

    public function write(): void
    {
        $this->writtenByFramework = 1;
        $this->readByFramework = 1;
        $this->other = 1;
    }
}
