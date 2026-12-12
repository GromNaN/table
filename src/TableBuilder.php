<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\ColumnNotFoundException;

final class TableBuilder
{
    /**
     * @var array<string, ColumnConfig>
     */
    private array $columns = [];

    public function __construct(private readonly array $options)
    {
    }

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
     * @throws ColumnNotFoundException
     */
    public function get(string $name): ColumnConfig
    {
        if (!isset($this->columns[$name])) {
            throw new ColumnNotFoundException(\sprintf('The column "%s" does not exist.', $name));
        }

        return $this->columns[$name];
    }

    public function remove(string $name): self
    {
        unset($this->columns[$name]);

        return $this;
    }

    public function getTable(): TableConfig
    {
        return new TableConfig($this->options, $this->columns);
    }
}
