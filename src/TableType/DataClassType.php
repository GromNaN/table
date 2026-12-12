<?php

namespace MichaelKaefer\Table\TableType;

use MichaelKaefer\Table\AbstractTableType;
use MichaelKaefer\Table\TableBuilder;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class DataClassType extends AbstractTableType
{
    /**
     * @param array<string, array{?string, array<string, mixed>}> $columns The type and the options of each column by name
     * @param array<string, mixed>                                $options The default options of the table
     */
    public function __construct(public string $dataClass, private readonly array $columns, private readonly array $options)
    {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults($this->options + ['data_class' => $this->dataClass]);
    }

    public function buildTable(TableBuilder $builder, array $options): void
    {
        foreach ($this->columns as $name => [$type, $options]) {
            if (!isset($options['data_class'])) {
                $options['data_class'] = $this->dataClass;
            }

            $builder->add($name, $type, $options);
        }
    }
}
