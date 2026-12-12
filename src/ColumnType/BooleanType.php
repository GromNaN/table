<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class BooleanType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'true_value' => 'y',
            'false_value' => 'n',
        ])
            ->setAllowedTypes('true_value', 'string')
            ->setAllowedTypes('false_value', 'string');
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    public function transformData(mixed $data, array $options, CellContext $context): string
    {
        return $data ? $options['true_value'] : $options['false_value'];
    }
}
