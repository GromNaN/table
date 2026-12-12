<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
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

    /**
     * @param array{
     *     table_type: string,
     *     table_options: array<string, mixed>,
     *     ...<string, mixed>
     * } $options
     */
    public function transformData(mixed $data, array $options, CellContext $context): TableView
    {
        if (!\is_iterable($data)) {
            throw new UnexpectedTypeException(\sprintf('Could not build cell view for value of type "%s". Expected an iterable of rows.', \get_debug_type($data)));
        }

        $table = $context->tableFactory->create($options['table_type'], $options['table_options']);

        return $context->tableViewFactory->create($table, $data);
    }
}
