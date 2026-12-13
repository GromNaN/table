<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\CellException;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\TableType\TableType;

/**
 * @phpstan-import-type TableOptions from TableType
 */
final readonly class TableViewFactory implements TableViewFactoryInterface
{
    public function __construct(private CellViewFactory $cellViewFactory, private TableFactoryInterface $tableFactory)
    {
    }

    /**
     * @param iterable<mixed> $iterable The rows
     */
    public function create(TableConfig $table, iterable $iterable): TableView
    {
        $columns = $this->resolveColumns($table->columns);

        return new TableView([
            'attr' => $table->options['attr'],
            'head_attr' => $table->options['head_attr'],
            'body_attr' => $table->options['body_attr'],
            'foot_attr' => $table->options['foot_attr'],
            'columns' => \count($columns),
            'empty_message' => $this->cellViewFactory->translate($table->options['empty_message'], 'The empty message of the table'),
            'head' => $table->options['head'] ? [$this->createLabelRow($columns, $this->cellViewFactory->createHeadCell(...))] : [],
            'body' => $this->createBodyRows($columns, $iterable, $table->options['row_attr'], new CellContext($this->cellViewFactory, $this->tableFactory, $this)),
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
     * @param array<int, ResolvedColumn>         $columns
     * @param \Closure(ResolvedColumn): CellView $createCell
     */
    private function createLabelRow(array $columns, \Closure $createCell): RowView
    {
        $row = [];

        foreach ($columns as $column) {
            try {
                $row[] = $createCell($column);
            } catch (\Throwable $e) {
                throw new CellException((string) $column->name, $column->type, null, $e);
            }
        }

        return new RowView($row);
    }

    /**
     * @param array<int, ResolvedColumn> $columns
     * @param iterable<mixed>            $iterable
     * @param TableOptions['row_attr']  $rowAttr
     *
     * @return array<int, RowView>
     */
    private function createBodyRows(array $columns, iterable $iterable, array|callable $rowAttr, CellContext $context): array
    {
        $rows = [];

        foreach ($iterable as $rowKey => $item) {
            $row = [];

            foreach ($columns as $column) {
                try {
                    $row[] = $this->cellViewFactory->createCell($column, $item, $context);
                } catch (\Throwable $e) {
                    throw new CellException((string) $column->name, $column->type, \is_int($rowKey) || \is_string($rowKey) ? $rowKey : \get_debug_type($rowKey), $e);
                }
            }

            $rows[] = new RowView($row, ['attr' => self::rowAttr($rowAttr, $item, $rowKey)]);
        }

        return $rows;
    }

    /**
     * @param TableOptions['row_attr'] $rowAttr
     *
     * @return array<string, mixed>
     */
    private static function rowAttr(array|callable $rowAttr, mixed $item, mixed $rowKey): array
    {
        // An array callable like [$object, 'method'] is an array as well
        if (!\is_callable($rowAttr)) {
            return $rowAttr;
        }

        $attr = $rowAttr($item, $rowKey);

        if (!\is_array($attr)) {
            throw new UnexpectedTypeException(\sprintf('The "row_attr" callable must return an array, "%s" returned for the row "%s".', \get_debug_type($attr), \is_scalar($rowKey) ? $rowKey : \get_debug_type($rowKey)));
        }

        /** @var array<string, mixed> $attr Like the "attr" options, the keys are attribute names */
        return $attr;
    }
}
