<?php

namespace MichaelKaefer\Table\Tests\Fixture;

class PersonCountry
{
    /**
     * @param array<int, PersonCountryTag> $tags
     */
    public function __construct(
        public ?int $id = null,
        public ?string $name = null,
        public ?PersonCountryCategory $category = null,
        public array $tags = [],
    ) {
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
