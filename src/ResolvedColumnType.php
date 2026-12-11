<?php

namespace MichaelKaefer\Table;

final class ResolvedColumnType
{
    /**
     * @var array<int, ResolvedColumnType>
     */
    private array $parents;

    /**
     * @var array<int, string>
     */
    private array $blockPrefixes;

    /**
     * @param array<ColumnTypeExtensionInterface> $extensions
     */
    public function __construct(private readonly ColumnTypeInterface $innerType, ?self $parent, private readonly array $extensions)
    {
        $this->parents = null !== $parent ? [$parent, ...$parent->getParents()] : [];

        $blockPrefix = $innerType->getBlockPrefix();
        $this->blockPrefixes = [...($blockPrefix ? [$blockPrefix] : []), ...($parent?->getBlockPrefixes() ?? [])];
    }

    public function getInnerType(): ColumnTypeInterface
    {
        return $this->innerType;
    }

    /**
     * @return array<int, ResolvedColumnType>
     */
    public function getParents(): array
    {
        return $this->parents;
    }

    /**
     * The block prefixes of the type and its parents, the most specific first.
     *
     * @return array<int, string>
     */
    public function getBlockPrefixes(): array
    {
        return $this->blockPrefixes;
    }

    public function getExtensions(): array
    {
        return $this->extensions;
    }
}
