<?php

namespace MichaelKaefer\Table\Exception;

/**
 * Wraps any error thrown while building a cell to tell which column and row
 * it belongs to. The original error is available via getPrevious(). Errors in
 * nested tables are wrapped again, so the message shows the whole path.
 */
final class CellException extends \RuntimeException implements ExceptionInterface
{
    /**
     * @param string|int|null $row The key of the row in the iterable, null for head and foot cells
     */
    public function __construct(
        public readonly string $column,
        public readonly string $columnType,
        public readonly string|int|null $row,
        \Throwable $previous,
    ) {
        parent::__construct(\sprintf(
            'Could not build the cell of column "%s" (%s) in %s: %s',
            $column,
            $columnType,
            null === $row ? 'the head or foot' : \sprintf('row "%s"', $row),
            $previous->getMessage(),
        ), 0, $previous);
    }
}
