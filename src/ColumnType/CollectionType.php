<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CollectionType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'entry_type' => TextType::class,
                'entry_options' => [],
            ])
            ->setAllowedTypes('entry_type', ['string'])
            ->setAllowedTypes('entry_options', ['array']);
    }

    /**
     * @param array{
     *     entry_type: string,
     *     entry_options: array<string, mixed>,
     *     ...<string, mixed>
     * } $options
     *
     * @return array<int, CellView>
     */
    public function transformData(mixed $data, array $options, CellContext $context): array
    {
        if (!\is_iterable($data)) {
            throw new UnexpectedTypeException(\sprintf('The given value is not iterable. Value is of type %s.', \get_debug_type($data)));
        }

        // The options of the entries are resolved once for all entries. Entries
        // have no name, so each entry is used as a whole unless the entry
        // options set "property_path" or "getter".
        $entry = $context->cellViewFactory->resolveColumn(null, $options['entry_type'], $options['entry_options']);

        $cellViews = [];
        foreach ($data as $d) {
            $cellViews[] = $context->cellViewFactory->createCell($entry, $d, $context);
        }

        return $cellViews;
    }
}
