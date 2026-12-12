<?php

namespace MichaelKaefer\Table\TableType;

use MichaelKaefer\Table\AbstractTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TableType extends AbstractTableType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'head' => true,
                'foot' => false,
                'attr' => [],
                'head_attr' => [],
                'body_attr' => [],
                'foot_attr' => [],
                'row_attr' => [],
                'data_class' => null,
            ])
            ->setAllowedTypes('head', ['boolean'])
            ->setAllowedTypes('foot', ['boolean'])
            ->setAllowedTypes('attr', ['array'])
            ->setAllowedTypes('head_attr', ['array'])
            ->setAllowedTypes('body_attr', ['array'])
            ->setAllowedTypes('foot_attr', ['array'])
            ->setAllowedTypes('row_attr', ['array', 'callable'])
            ->setAllowedTypes('data_class', ['null', 'string'])
            ->setInfo('row_attr', 'The HTML attributes of the body rows, or a callable(mixed $row, mixed $key): array returning them per row.')
            ->setInfo('data_class', 'The class of the rows. Can be used by extensions, for example to derive labels.');
    }

    public function getParent(): ?string
    {
        return null;
    }
}
