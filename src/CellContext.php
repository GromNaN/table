<?php

namespace MichaelKaefer\Table;

/**
 * Allows column types to build nested views at runtime to prevent circular
 * dependencies which would appear if the factories would be injected via the
 * constructor of column types.
 */
final readonly class CellContext
{
    /**
     * @internal
     */
    public function __construct(
        private CellViewFactory $cellViewFactory,
        private TableFactoryInterface $tableFactory,
        private TableViewFactoryInterface $tableViewFactory,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     * @param iterable<mixed>      $items
     */
    public function createTableView(string $tableType, array $options, iterable $items): TableView
    {
        return $this->tableViewFactory->create($this->tableFactory->create($tableType, $options), $items);
    }

    /**
     * @param array<string, mixed> $options
     * @param iterable<mixed>      $items
     *
     * @return array<int, CellView>
     */
    public function createCellViews(string $columnType, array $options, iterable $items): array
    {
        $entry = $this->cellViewFactory->resolveColumn(null, $columnType, $options);

        $cellViews = [];
        foreach ($items as $item) {
            $cellViews[] = $this->cellViewFactory->createCell($entry, $item, $this);
        }

        return $cellViews;
    }
}
