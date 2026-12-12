<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\ColumnNotFoundException;

final class TableConfig
{
    /**
     * The columns keyed by their name, in the order they were added.
     *
     * @var array<string, ColumnConfig>
     */
    public private(set) array $columns = [];

    public function __construct(public private(set) readonly array $options)
    {
    }

    /**
     * Adds a column. A column with the same name is replaced at its position.
     */
    public function add(string $name, string $type, array $options = []): self
    {
        $this->columns[$name] = new ColumnConfig($name, $type, $options);

        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->columns[$name]);
    }

    /**
     * @throws ColumnNotFoundException If the column does not exist
     */
    public function get(string $name): ColumnConfig
    {
        if (!isset($this->columns[$name])) {
            throw new ColumnNotFoundException(\sprintf('The column "%s" does not exist.', $name));
        }

        return $this->columns[$name];
    }

    /**
     * Removes a column. Nothing happens if the column does not exist.
     */
    public function remove(string $name): self
    {
        unset($this->columns[$name]);

        return $this;
    }
}
