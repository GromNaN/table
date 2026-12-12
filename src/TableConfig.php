<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\ColumnNotFoundException;
use MichaelKaefer\Table\TableType\TableType;

/**
 * @phpstan-import-type TableOptions from TableType
 */
final readonly class TableConfig
{
    /**
     * @param TableOptions                $options The resolved options of the table
     * @param array<string, ColumnConfig> $columns
     */
    public function __construct(public array $options, public array $columns = [])
    {
    }

    public function has(string $name): bool
    {
        return isset($this->columns[$name]);
    }

    /**
     * @throws ColumnNotFoundException
     */
    public function get(string $name): ColumnConfig
    {
        if (!isset($this->columns[$name])) {
            throw new ColumnNotFoundException(\sprintf('The column "%s" does not exist.', $name));
        }

        return $this->columns[$name];
    }
}
