<?php

namespace MichaelKaefer\Table\Test;

use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\Exception\CellException;
use MichaelKaefer\Table\TableType\TableType;

abstract class ColumnTypeTestCase extends TableIntegrationTestCase
{
    /**
     * @param array<string, mixed> $options
     */
    protected function createCellView(string $columnType, mixed $data, array $options = []): CellView
    {
        return $this->createCellViewFromRow($columnType, $data, 'value', $options + ['property_path' => false]);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function createCellViewFromRow(string $columnType, mixed $row, string $name, array $options = []): CellView
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add($name, $columnType, $options)
            ->getTable();

        return $this->unwrap(fn () => $this->tableViewFactory->create($table, [$row]))->vars['body'][0][0];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function createHeadCellView(string $columnType, string $name = 'value', array $options = []): CellView
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => true])
            ->add($name, $columnType, $options)
            ->getTable();

        return $this->unwrap(fn () => $this->tableViewFactory->create($table, []))->vars['head'][0][0];
    }

    /**
     * Rethrows the original error of the tested column type instead of the
     * CellException added by TableViewFactory, which is irrelevant when testing
     * a single column type. Errors of nested tables stay wrapped.
     *
     * @template T
     *
     * @param \Closure(): T $callback
     *
     * @return T
     */
    private function unwrap(\Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (CellException $e) {
            throw $e->getPrevious() ?? $e;
        }
    }
}
