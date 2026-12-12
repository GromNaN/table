<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\CellException;

final readonly class TableViewFactory
{
    public function __construct(private CellViewFactory $cellViewFactory, private TableFactory $tableFactory)
    {
    }

    public function create(TableConfig $table, iterable $iterable): TableView
    {
        $columns = $this->resolveColumns($table->columns);

        return new TableView([
            'attr' => $table->options['attr'],
            'head_attr' => $table->options['head_attr'],
            'body_attr' => $table->options['body_attr'],
            'foot_attr' => $table->options['foot_attr'],
            'head' => $table->options['head'] ? [$this->createLabelRow($columns, $this->cellViewFactory->createHeadCell(...))] : [],
            'body' => $this->createBodyRows($columns, $iterable, new CellContext($this->cellViewFactory, $this->tableFactory, $this)),
            'foot' => $table->options['foot'] ? [$this->createLabelRow($columns, $this->cellViewFactory->createFootCell(...))] : [],
        ]);
    }

    /**
     * Resolves the options of every column once and sorts the columns by
     * priority, as both are the same for all rows.
     *
     * @param array<string, ColumnConfig> $columns
     *
     * @return array<int, ResolvedColumn>
     */
    private function resolveColumns(array $columns): array
    {
        $resolvedColumns = [];

        foreach ($columns as $column) {
            try {
                $resolvedColumns[] = $this->cellViewFactory->resolveColumn($column->name, $column->type, $column->options);
            } catch (\Throwable $e) {
                throw new CellException($column->name, $column->type, null, $e);
            }
        }

        // Higher priorities first, otherwise in the order the columns were added (usort() is stable)
        \usort($resolvedColumns, static fn (ResolvedColumn $a, ResolvedColumn $b): int => $b->options['priority'] <=> $a->options['priority']);

        return $resolvedColumns;
    }

    /**
     * @param array<int, ResolvedColumn>          $columns
     * @param \Closure(ResolvedColumn): CellView $createCell
     *
     * @return array<int, CellView>
     */
    private function createLabelRow(array $columns, \Closure $createCell): array
    {
        $row = [];

        foreach ($columns as $column) {
            try {
                $row[] = $createCell($column);
            } catch (\Throwable $e) {
                throw new CellException((string) $column->name, $column->type, null, $e);
            }
        }

        return $row;
    }

    /**
     * @param array<int, ResolvedColumn> $columns
     *
     * @return array<int, array<int, CellView>>
     */
    private function createBodyRows(array $columns, iterable $iterable, CellContext $context): array
    {
        $rows = [];

        foreach ($iterable as $rowKey => $item) {
            $row = [];

            foreach ($columns as $column) {
                try {
                    $row[] = $this->cellViewFactory->createCell($column, $item, $context);
                } catch (\Throwable $e) {
                    throw new CellException((string) $column->name, $column->type, $rowKey, $e);
                }
            }

            $rows[] = $row;
        }

        return $rows;
    }
}
