<?php

namespace MichaelKaefer\Table\Tests\Fixture\ColumnType;

use MichaelKaefer\Table\AbstractColumnTypeExtension;
use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\ColumnType\BooleanType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class BooleanTypeExtension extends AbstractColumnTypeExtension
{
    public function getExtendedTypes(): iterable
    {
        yield BooleanType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'true_value' => 'Yes',
            'false_value' => 'No',
        ]);
    }

    public function buildView(CellView $view, array $options): void
    {
        $view->vars['checked'] = (bool) $view->vars['data'];
    }
}
