<?php

namespace MichaelKaefer\Table;

use Symfony\Component\OptionsResolver\OptionsResolver;

interface ColumnTypeInterface
{
    public function configureOptions(OptionsResolver $resolver): void;

    public function getBlockPrefix(): string;

    public function getParent(): ?string;

    /**
     * @param array<string, mixed> $options The resolved options
     */
    public function transformData(mixed $data, array $options, CellContext $context): mixed;

    /**
     * @param array<string, mixed> $options The resolved options
     */
    public function buildView(CellView $view, array $options): void;

    /**
     * @param array<string, mixed> $options The resolved options
     */
    public function buildHeadView(CellView $view, array $options): void;

    /**
     * @param array<string, mixed> $options The resolved options
     */
    public function buildFootView(CellView $view, array $options): void;
}
