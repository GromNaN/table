<?php

namespace MichaelKaefer\Table;

use Symfony\Component\PropertyAccess\PropertyPathInterface;

/**
 * A column whose options are resolved, so that it can be used to build the
 * cells of all rows without resolving the options again for every cell.
 *
 * @internal
 */
final readonly class ResolvedColumn
{
    /**
     * @param string|int|null $name The name of the column, null for entries of CollectionType
     * @param string          $type The column type as given when the column was added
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
