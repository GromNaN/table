<?php

namespace MichaelKaefer\Table\Test;

use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\ColumnTypeExtensionInterface;
use MichaelKaefer\Table\ColumnTypeInterface;
use MichaelKaefer\Table\RowView;
use MichaelKaefer\Table\TableFactoryInterface;
use MichaelKaefer\Table\Tables;
use MichaelKaefer\Table\TableTypeExtensionInterface;
use MichaelKaefer\Table\TableTypeInterface;
use MichaelKaefer\Table\TableView;
use MichaelKaefer\Table\TableViewFactoryInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

abstract class TableIntegrationTestCase extends TestCase
{
    protected TableFactoryInterface $tableFactory;

    protected TableViewFactoryInterface $tableViewFactory;

    protected function setUp(): void
    {
        $builder = Tables::createTableFactoryBuilder()
            ->addTableTypes($this->getTableTypes())
            ->addTableTypeExtensions($this->getTableTypeExtensions())
            ->addColumnTypes($this->getColumnTypes())
            ->addColumnTypeExtensions($this->getColumnTypeExtensions())
            ->setTranslator($this->getTranslator());

        $this->tableFactory = $builder->getTableFactory();
        $this->tableViewFactory = $builder->getTableViewFactory();
    }

    /**
     * @return array<int|string, TableTypeInterface>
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

    protected function getTranslator(): ?TranslatorInterface
    {
        return null;
    }

    /**
     * @param iterable<mixed>      $iterable The rows
     * @param array<string, mixed> $options
     */
    protected function createTableView(string $tableType, iterable $iterable, array $options = []): TableView
    {
        return $this->tableViewFactory->create($this->tableFactory->create($tableType, $options), $iterable);
    }

    /**
     * Asserts that a value is a row or a list of cell views (e.g. the value of
     * a CollectionType cell) and returns the cell views.
     *
     * @return array<int, CellView>
     */
    protected static function cells(mixed $cells): array
    {
        if ($cells instanceof RowView) {
            return $cells->cells;
        }

        self::assertIsList($cells);
        self::assertContainsOnlyInstancesOf(CellView::class, $cells);

        return $cells;
    }

    /**
     * Maps a row or a list of cell views to their values.
     *
     * @return array<int, mixed>
     */
    protected static function cellValues(mixed $cells): array
    {
        return \array_map(static fn (CellView $cell): mixed => $cell->vars['value'], self::cells($cells));
    }

    /**
     * Maps rows of cell views (e.g. TableView::$vars['body']) to their values.
     *
     * @param array<int, array<int, CellView>|RowView> $rows
     *
     * @return array<int, array<int, mixed>>
     */
    protected static function rowValues(array $rows): array
    {
        return \array_map(self::cellValues(...), $rows);
    }
}
