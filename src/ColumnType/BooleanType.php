<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatableInterface;

final class BooleanType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'true_value' => '1',
            'false_value' => '0',
        ])
            ->setAllowedTypes('true_value', ['string', TranslatableInterface::class])
            ->setAllowedTypes('false_value', ['string', TranslatableInterface::class])
            ->setInfo('true_value', 'The value of cells whose data is truthy. Translated if it implements TranslatableInterface.')
            ->setInfo('false_value', 'The value of cells whose data is falsy. Translated if it implements TranslatableInterface.');
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    /**
     * @param array{
     *     true_value: string|TranslatableInterface,
     *     false_value: string|TranslatableInterface,
     *     ...<string, mixed>
     * } $options
     */
    public function transformData(mixed $data, array $options, CellContext $context): string|TranslatableInterface
    {
        return $data ? $options['true_value'] : $options['false_value'];
    }
}
