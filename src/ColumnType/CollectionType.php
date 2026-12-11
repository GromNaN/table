<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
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

    public function transformData(mixed $data, array $options, CellContext $context): array
    {
        if (!\is_iterable($data)) {
            throw new \LogicException(\sprintf('The given value is not iterable. Value is of type %s.', \get_debug_type($data)));
        }

        $cellViews = [];
        $count = 0;
        foreach ($data as $d) {
            $cellViews[] = $context->cellViewFactory->create(
                $count++,
                $options['entry_type'],
                $d,
                $options['entry_options'],
                $context,
            );
        }

        return $cellViews;
    }
}
