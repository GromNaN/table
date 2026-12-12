<?php

namespace MichaelKaefer\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyPath;
use Symfony\Component\PropertyAccess\PropertyPathInterface;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * The base of all column types.
 *
 * @phpstan-type ColumnOptions array{
 *     label: string|TranslatableInterface|null,
 *     label_attr: array<string, mixed>,
 *     head: bool,
 *     attr: array<string, mixed>,
 *     property_path: PropertyPathInterface|false|null,
 *     getter: callable|null,
 *     priority: int,
 *     data_class: string|null,
 *     data: mixed,
 *     transformer: callable|null,
 *     empty_value: string|TranslatableInterface|null,
 *     ...<string, mixed>
 * }
 */
final class ColumnType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'label' => null,
                'label_attr' => [],
                'head' => false,
                'attr' => [],
                'property_path' => null,
                'getter' => null,
                'priority' => 0,
                'data_class' => null,
                'data' => null,
                'transformer' => null,
                'empty_value' => null,
            ])
            ->setAllowedTypes('label', ['string', 'null', TranslatableInterface::class])
            ->setAllowedTypes('label_attr', 'array')
            ->setAllowedTypes('head', 'boolean')
            ->setAllowedTypes('attr', 'array')
            ->setAllowedTypes('property_path', ['boolean', 'null', 'string', PropertyPathInterface::class])
            ->setAllowedValues('property_path', static fn ($value): bool => true !== $value)
            ->setAllowedTypes('getter', ['null', 'callable'])
            ->setAllowedTypes('priority', 'int')
            ->setAllowedTypes('data_class', ['string', 'null'])
            ->setAllowedTypes('transformer', ['null', 'callable'])
            ->setAllowedTypes('empty_value', ['null', 'string', TranslatableInterface::class])
            ->setNormalizer('property_path', static function (Options $options, $value) {
                if (\is_string($value)) {
                    return new PropertyPath($value);
                }

                return $value;
            })
            ->setInfo('attr', 'The HTML attributes of the body cells.')
            ->setInfo('label_attr', 'The HTML attributes of the head and foot cells.')
            ->setInfo('data_class', 'The class of the rows. Can be used by extensions, for example to derive labels.')
            ->setInfo('empty_value', 'The value of body cells whose data is null. The column type does not transform it, but it is translated if it implements TranslatableInterface.')
            ->setInfo('priority', 'The column rendering priority (higher priorities will be rendered first).');
    }

    public function getParent(): ?string
    {
        return null;
    }
}
