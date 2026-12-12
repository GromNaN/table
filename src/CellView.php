<?php

namespace MichaelKaefer\Table;

final class CellView
{
    /**
     * Column types and extensions may add further variables in buildView().
     *
     * @var array{
     *     value: mixed,
     *     data: mixed,
     *     attr: array<string, mixed>,
     *     is_empty: bool,
     *     head: bool,
     *     priority: int,
     *     block_prefixes: array<int, string>,
     *     block_suffix: string,
     *     ...<string, mixed>
     * }
     */
    public array $vars = [
        'value' => null,
        // The data of a body cell before the column type transformed it, e.g. the bool of a BooleanType cell
        'data' => null,
        'attr' => [],
        // True if the data of a body cell is null
        'is_empty' => false,
        'head' => false,
        'priority' => 0,
        'block_prefixes' => [],
        // Selects one of the three Twig blocks: {prefix}_cell, {prefix}_head, {prefix}_foot
        'block_suffix' => 'cell',
    ];

    /**
     * @param array{
     *     value?: mixed,
     *     data?: mixed,
     *     attr?: array<string, mixed>,
     *     is_empty?: bool,
     *     head?: bool,
     *     priority?: int,
     *     block_prefixes?: array<int, string>,
     *     block_suffix?: string,
     *     ...<string, mixed>
     * } $vars
     */
    public function __construct(array $vars = [])
    {
        $this->vars = $vars + $this->vars;
    }
}
