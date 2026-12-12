<?php

namespace MichaelKaefer\Table;

use Symfony\Component\OptionsResolver\OptionsResolver;

interface ColumnTypeInterface
{
    public function configureOptions(OptionsResolver $resolver): void;

    public function getBlockPrefix(): string;

    public function getParent(): ?string;

    public function transformData(mixed $data, array $options, CellContext $context): mixed;

    public function buildView(CellView $view, array $options): void;

    public function buildHeadView(CellView $view, array $options): void;

    public function buildFootView(CellView $view, array $options): void;
}
