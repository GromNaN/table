<?php

namespace MichaelKaefer\Table;

final readonly class ColumnConfig
{
    /**
     * @param array<string, mixed> $options The unresolved options of the column
     */
    public function __construct(public string $name, public string $type, public array $options)
    {
    }
}
