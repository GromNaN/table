<?php

namespace MichaelKaefer\Table;

use Symfony\Component\OptionsResolver\OptionsResolver;

interface TableTypeExtensionInterface
{
    public function configureOptions(OptionsResolver $resolver): void;

    /**
     * Not static so that the extended types can depend on injected services.
     *
     * @return iterable<string>
     */
    public function getExtendedTypes(): iterable;

    /**
     * @param array<string, mixed> $options The resolved options
     */
    public function buildTable(TableBuilder $builder, array $options): void;
}
