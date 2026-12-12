<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\TableType\TableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @phpstan-import-type TableOptions from TableType
 *
 * @internal
 */
final readonly class TableBuilderFactory
{
    public function __construct(private TableRegistry $tableRegistry)
    {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function create(string $type, array $options = []): TableBuilder
    {
        $options = $this->resolve($this->tableRegistry->getTableType($type), $options);

        $builder = new TableBuilder($options, $this->tableRegistry->getColumnTypeGuesser());

        $this->buildTable($builder, $this->tableRegistry->getTableType($type), $options);

        return $builder;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return TableOptions
     */
    private function resolve(ResolvedTableType $type, array $options): array
    {
        $resolver = new OptionsResolver();

        foreach (\array_reverse([$type, ...$type->getParents()]) as $type) {
            $type->getInnerType()->configureOptions($resolver);
            foreach ($type->getExtensions() as $extension) {
                $extension->configureOptions($resolver);
            }
        }

        // The resolver validated the options against the types of TableType and its children
        /** @var TableOptions $options */
        $options = $resolver->resolve($options);

        return $options;
    }

    /**
     * @param TableOptions $options
     */
    private function buildTable(TableBuilder $builder, ResolvedTableType $type, array $options): void
    {
        foreach (\array_reverse([$type, ...$type->getParents()]) as $type) {
            $innerType = $type->getInnerType();

            $innerType->buildTable($builder, $options);

            foreach ($type->getExtensions() as $extension) {
                $extension->buildTable($builder, $options);
            }
        }
    }
}
