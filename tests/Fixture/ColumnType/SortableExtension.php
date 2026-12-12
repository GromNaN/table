<?php

namespace MichaelKaefer\Table\Tests\Fixture\ColumnType;

use MichaelKaefer\Table\AbstractColumnTypeExtension;
use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\ColumnType\ColumnType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class SortableExtension extends AbstractColumnTypeExtension
{
    public function getExtendedTypes(): iterable
    {
        yield ColumnType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('sortable', false)
            ->setAllowedTypes('sortable', 'bool');
    }

    public function buildHeadView(CellView $view, array $options): void
    {
        $view->vars['sort_url'] = $options['sortable'] && \is_string($view->vars['value']) ? '?sort='.$view->vars['value'] : null;
    }

    public function buildFootView(CellView $view, array $options): void
    {
        $view->vars['foot_note'] = $options['sortable'] ? 'sortable' : null;
    }
}
