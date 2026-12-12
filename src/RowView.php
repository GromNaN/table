<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\LogicException;

/**
 * A row of cell views. Can be used like an array of its cells, e.g.
 * $row[0] or "for cell in row" in Twig.
 *
 * @implements \ArrayAccess<int, CellView>
 * @implements \IteratorAggregate<int, CellView>
 */
final class RowView implements \ArrayAccess, \IteratorAggregate, \Countable
{
    /**
     * @var array{
     *     attr: array<string, mixed>,
     *     ...<string, mixed>
     * }
     */
    public array $vars = [
        'attr' => [],
    ];

    /**
     * @param array<int, CellView>                                   $cells
     * @param array{attr?: array<string, mixed>, ...<string, mixed>} $vars
     */
    public function __construct(public array $cells = [], array $vars = [])
    {
        $this->vars = $vars + $this->vars;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->cells[$offset]);
    }

    public function offsetGet(mixed $offset): CellView
    {
        return $this->cells[$offset];
    }

    public function offsetSet(mixed $offset, mixed $value): never
    {
        throw new LogicException('Cells cannot be added to a RowView, use the "cells" property instead.');
    }

    public function offsetUnset(mixed $offset): never
    {
        throw new LogicException('Cells cannot be removed from a RowView, use the "cells" property instead.');
    }

    /**
     * @return \ArrayIterator<int, CellView>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->cells);
    }

    public function count(): int
    {
        return \count($this->cells);
    }
}
