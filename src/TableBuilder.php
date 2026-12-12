<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\ColumnNotFoundException;

final class TableBuilder
{
    private TableConfig $table;

    public function __construct(array $options)
    {
        $this->table = new TableConfig($options);
    }

    /**
     * Adds a column. A column with the same name is replaced at its position.
     */
    public function add(string $name, string $type, array $options = []): self
    {
        $this->table->add($name, $type, $options);

        return $this;
    }

    public function has(string $name): bool
    {
        return $this->table->has($name);
    }

    /**
     * @throws ColumnNotFoundException If the column does not exist
     */
    public function get(string $name): ColumnConfig
    {
        return $this->table->get($name);
    }

    /**
     * Removes a column. Nothing happens if the column does not exist.
     */
    public function remove(string $name): self
    {
        $this->table->remove($name);

        return $this;
    }

    public function getTable(): TableConfig
    {
        return $this->table;
    }
}
