<?php

namespace MichaelKaefer\Table;

use Symfony\Component\OptionsResolver\OptionsResolver;

interface ColumnTypeExtensionInterface
{
    /**
     * Not static so that the extended types can depend on injected services.
     *
     * @return iterable<string>
     */
    public function getExtendedTypes(): iterable;

    public function configureOptions(OptionsResolver $resolver): void;

    public function transformData(mixed $data, array $options, CellContext $context): mixed;

    public function buildView(CellView $view, array $options): void;

    public function buildHeadView(CellView $view, array $options): void;

    public function buildFootView(CellView $view, array $options): void;
}
