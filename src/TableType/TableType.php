<?php

namespace MichaelKaefer\Table\TableType;

use MichaelKaefer\Table\AbstractTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * The base of all table types.
 *
 * @phpstan-type TableOptions array{
 *     head: bool,
 *     foot: bool,
 *     attr: array<string, mixed>,
 *     head_attr: array<string, mixed>,
 *     body_attr: array<string, mixed>,
 *     foot_attr: array<string, mixed>,
 *     row_attr: array<string, mixed>|(callable(mixed, mixed): mixed),
 *     empty_message: string|TranslatableInterface|null,
 *     data_class: string|null,
 *     ...<string, mixed>
 * }
 */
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
                'empty_message' => null,
                'data_class' => null,
            ])
            ->setAllowedTypes('head', ['boolean'])
            ->setAllowedTypes('foot', ['boolean'])
            ->setAllowedTypes('attr', ['array'])
            ->setAllowedTypes('head_attr', ['array'])
            ->setAllowedTypes('body_attr', ['array'])
            ->setAllowedTypes('foot_attr', ['array'])
            ->setAllowedTypes('row_attr', ['array', 'callable'])
            ->setAllowedTypes('empty_message', ['null', 'string', TranslatableInterface::class])
            ->setAllowedTypes('data_class', ['null', 'string'])
            ->setInfo('row_attr', 'The HTML attributes of the body rows, or a callable(mixed $row, mixed $key): array returning them per row.')
            ->setInfo('empty_message', 'The message rendered if the table has no rows. It is translated if it implements TranslatableInterface.')
            ->setInfo('data_class', 'The class of the rows. Can be used by extensions, for example to derive labels.');
    }

    public function getParent(): ?string
    {
        return null;
    }
}
