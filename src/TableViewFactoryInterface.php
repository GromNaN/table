<?php

namespace MichaelKaefer\Table;

interface TableViewFactoryInterface
{
    /**
     * @param iterable<mixed> $iterable
     */
    public function create(TableConfig $table, iterable $iterable): TableView;
}
