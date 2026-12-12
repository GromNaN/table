<?php

namespace MichaelKaefer\Table;

use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @internal
 */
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

    private ?OptionsResolver $optionsResolver = null;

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

    /**
     * The resolver configured by the parents, the type and the extensions of
     * each of them. It is built once and reused, as OptionsResolver::resolve()
     * works on a clone and leaves the resolver unchanged.
     */
    public function getOptionsResolver(): OptionsResolver
    {
        if (null === $this->optionsResolver) {
            $resolver = $this->parents ? clone $this->parents[0]->getOptionsResolver() : new OptionsResolver();

            $this->innerType->configureOptions($resolver);

            foreach ($this->extensions as $extension) {
                $extension->configureOptions($resolver);
            }

            $this->optionsResolver = $resolver;
        }

        return $this->optionsResolver;
    }

    /**
     * @return array<ColumnTypeExtensionInterface>
     */
    public function getExtensions(): array
    {
        return $this->extensions;
    }
}
