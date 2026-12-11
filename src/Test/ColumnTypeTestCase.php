<?php

namespace MichaelKaefer\Table\Test;

use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\TableType\TableType;

abstract class ColumnTypeTestCase extends TableIntegrationTestCase
{
    protected function createCellView(string $columnType, mixed $data, array $options = []): CellView
    {
        return $this->createCellViewFromRow($columnType, $data, 'value', $options + ['property_path' => false]);
    }

    protected function createCellViewFromRow(string $columnType, mixed $row, string $name, array $options = []): CellView
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add($name, $columnType, $options)
            ->getTable();

        return $this->tableViewFactory->create($table, [$row])->vars['body'][0][0];
    }

    protected function createHeadCellView(string $columnType, string $name = 'value', array $options = []): CellView
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => true])
            ->add($name, $columnType, $options)
            ->getTable();

        return $this->tableViewFactory->create($table, [])->vars['head'][0][0];
    }
}
