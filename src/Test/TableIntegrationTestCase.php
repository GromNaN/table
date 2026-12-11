<?php

namespace MichaelKaefer\Table\Test;

use MichaelKaefer\Table\ColumnTypeExtensionInterface;
use MichaelKaefer\Table\ColumnTypeInterface;
use MichaelKaefer\Table\TableFactory;
use MichaelKaefer\Table\Tables;
use MichaelKaefer\Table\TableTypeExtensionInterface;
use MichaelKaefer\Table\TableTypeInterface;
use MichaelKaefer\Table\TableView;
use MichaelKaefer\Table\TableViewFactory;
use PHPUnit\Framework\TestCase;

abstract class TableIntegrationTestCase extends TestCase
{
    protected TableFactory $tableFactory;

    protected TableViewFactory $tableViewFactory;

    protected function setUp(): void
    {
        $builder = Tables::createTableFactoryBuilder()
            ->addTableTypes($this->getTableTypes())
            ->addTableTypeExtensions($this->getTableTypeExtensions())
            ->addColumnTypes($this->getColumnTypes())
            ->addColumnTypeExtensions($this->getColumnTypeExtensions());

        $this->tableFactory = $builder->getTableFactory();
        $this->tableViewFactory = $builder->getTableViewFactory();
    }

    /**
     * @return array<int|string, TableTypeInterface> String keys are used as names
     */
    protected function getTableTypes(): array
    {
        return [];
    }

    /**
     * @return TableTypeExtensionInterface[]
     */
    protected function getTableTypeExtensions(): array
    {
        return [];
    }

    /**
     * @return ColumnTypeInterface[]
     */
    protected function getColumnTypes(): array
    {
        return [];
    }

    /**
     * @return ColumnTypeExtensionInterface[]
     */
    protected function getColumnTypeExtensions(): array
    {
        return [];
    }

    protected function createTableView(string $tableType, iterable $iterable, array $options = []): TableView
    {
        return $this->tableViewFactory->create($this->tableFactory->create($tableType, $options), $iterable);
    }
}
