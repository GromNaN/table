<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\ColumnType\ColumnType;
use Symfony\Component\PropertyAccess\PropertyPathInterface;

/**
 * A column whose options are resolved, so that it can be used to build the
 * cells of all rows without resolving the options again for every cell.
 *
 * @phpstan-import-type ColumnOptions from ColumnType
 *
 * @internal
 */
final readonly class ResolvedColumn
{
    /**
     * @param string|int|null $name    The name of the column, null for entries of CollectionType
     * @param string          $type    The column type as given when the column was added
     * @param ColumnOptions   $options
     */
    public function __construct(
        public string|int|null $name,
        public string $type,
        public ResolvedColumnType $resolvedType,
        public array $options,
        public ?PropertyPathInterface $propertyPath,
    ) {
    }
}
