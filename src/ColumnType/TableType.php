<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\TableView;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TableType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setRequired('table_type')
            ->setDefault('table_options', [])
            ->setAllowedTypes('table_type', ['string'])
            ->setAllowedTypes('table_options', ['array']);
    }

    public function transformData(mixed $data, array $options, CellContext $context): TableView
    {
        $table = $context->tableFactory->create($options['table_type'], $options['table_options']);

        return $context->tableViewFactory->create($table, $data);
    }
}
