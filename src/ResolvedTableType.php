<?php

namespace MichaelKaefer\Table;

/**
 * @internal
 */
final class ResolvedTableType
{
    /**
     * @var array<int, ResolvedTableType>
     */
    private array $parents;

    /**
     * @param array<TableTypeExtensionInterface> $extensions
     */
    public function __construct(private readonly TableTypeInterface $innerType, ?self $parent, private readonly array $extensions)
    {
        $this->parents = null !== $parent ? [$parent, ...$parent->getParents()] : [];
    }

    public function getInnerType(): TableTypeInterface
    {
        return $this->innerType;
    }

    /**
     * @return array<int, ResolvedTableType>
     */
    public function getParents(): array
    {
        return $this->parents;
    }

    /**
     * @return array<TableTypeExtensionInterface>
     */
    public function getExtensions(): array
    {
        return $this->extensions;
    }
}
