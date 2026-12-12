<?php

namespace MichaelKaefer\Table;

final class CellView
{
    /**
     * Column types and extensions may add further variables in buildView().
     *
     * @var array{
     *     value: mixed,
     *     attr: array,
     *     head: bool,
     *     priority: int,
     *     block_prefixes: array<int, string>,
     *     block_suffix: string,
     *     ...<string, mixed>
     * }
     */
    public array $vars = [
        'value' => null,
        'attr' => [],
        'head' => false,
        'priority' => 0,
        'block_prefixes' => [],
        // Selects one of the three Twig blocks: "{prefix}_cell", "{prefix}_head" or "{prefix}_foot"
        'block_suffix' => 'cell',
    ];

    public function __construct(array $vars = [])
    {
        $this->vars = $vars + $this->vars;
    }
}
