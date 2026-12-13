<?php

namespace MichaelKaefer\Table;

final readonly class TableFactory implements TableFactoryInterface
{
    public function __construct(private TableBuilderFactory $tableBuilderFactory)
    {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function createBuilder(string $type, array $options = []): TableBuilder
    {
        return $this->tableBuilderFactory->create($type, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function create(string $type, array $options = []): TableConfig
    {
        return $this->createBuilder($type, $options)->getTable();
    }
}
