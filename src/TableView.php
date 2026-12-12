<?php

namespace MichaelKaefer\Table;

final class TableView
{
    /**
     * @var array{
     *     attr: array<string, mixed>,
     *     head_attr: array<string, mixed>,
     *     body_attr: array<string, mixed>,
     *     foot_attr: array<string, mixed>,
     *     columns: int,
     *     empty_message: string|null,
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
        'columns' => 0,
        'empty_message' => null,
        'head' => [],
        'body' => [],
        'foot' => [],
    ];

    /**
     * @param array{
     *     attr?: array<string, mixed>,
     *     head_attr?: array<string, mixed>,
     *     body_attr?: array<string, mixed>,
     *     foot_attr?: array<string, mixed>,
     *     columns?: int,
     *     empty_message?: string|null,
     *     head?: array<int, RowView>,
     *     body?: array<int, RowView>,
     *     foot?: array<int, RowView>,
     * } $vars
     */
    public function __construct(array $vars = [])
    {
        $this->vars = $vars + $this->vars;
    }
}
