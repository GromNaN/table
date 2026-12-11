<?php

namespace MichaelKaefer\Table;

/**
 * Allows column types to access the factories at runtime to prevent circular
 * dependencies which would appear if the factories would be injected via the
 * constructor of column types.
 */
final readonly class CellContext
{
    public function __construct(
        public CellViewFactory $cellViewFactory,
        public TableFactory $tableFactory,
        public TableViewFactory $tableViewFactory,
    ) {
    }
}
