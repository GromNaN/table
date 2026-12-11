<?php

namespace MichaelKaefer\Table;

final class CellView
{
    /**
     * @var array{
     *     value: mixed,
     *     attr: array,
     *     head: bool,
     *     priority: int,
     *     block_prefixes: array<int, string>,
     * }
     */
    public array $vars = [
        'value' => null,
        'attr' => [],
        'head' => false,
        'priority' => 0,
        'block_prefixes' => [],
    ];

    public function __construct(array $vars = [])
    {
        $this->vars = $vars + $this->vars;
    }
}
