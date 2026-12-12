<?php

namespace MichaelKaefer\Table\Tests\Fixture;

class Room
{
    /**
     * @param array<int, RoomDesk> $desks
     */
    public function __construct(
        public ?int $id = null,
        public ?string $name = null,
        public array $desks = [],
    ) {
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
