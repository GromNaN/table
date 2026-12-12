<?php

namespace MichaelKaefer\Table;

use Symfony\Component\OptionsResolver\OptionsResolver;

abstract class AbstractColumnTypeExtension implements ColumnTypeExtensionInterface
{
    public function configureOptions(OptionsResolver $resolver): void
    {
    }

    public function transformData(mixed $data, array $options, CellContext $context): mixed
    {
        return $data;
    }

    public function buildView(CellView $view, array $options): void
    {
    }

    public function buildHeadView(CellView $view, array $options): void
    {
    }

    public function buildFootView(CellView $view, array $options): void
    {
    }
}
