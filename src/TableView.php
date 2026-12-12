<?php

namespace MichaelKaefer\Table;

final class TableView
{
    /**
     * @var array{
     *     attr: array,
     *     head_attr: array,
     *     body_attr: array,
     *     foot_attr: array,
     *     head: array<int, RowView>,
     *     body: array<int, RowView>,
     *     foot: array<int, RowView>,
     * }
     */
    public array $vars = [
        'attr' => [],
        'head_attr' => [],
        'body_attr' => [],
        'foot_attr' => [],
        'head' => [],
        'body' => [],
        'foot' => [],
    ];

    public function __construct(array $vars = [])
    {
        $this->vars = $vars + $this->vars;
    }
}
