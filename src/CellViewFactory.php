<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\LogicException;
use Symfony\Component\PropertyAccess\PropertyPath;
use Symfony\Component\PropertyAccess\PropertyPathInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class CellViewFactory
{
    public function __construct(private AccessorInterface $accessor, private TableRegistry $tableRegistry, private ?TranslatorInterface $translator = null)
    {
    }

    public function create(string|int $name, string $columnType, mixed $value, array $options, CellContext $context): CellView
    {
        return $this->createCell($this->resolveColumn($name, $columnType, $options), $value, $context);
    }

    /**
     * Resolves the options of a column once, so that the cells of all rows can
     * be built with createCell() without resolving them again.
     *
     * Without a name (e.g. entries of CollectionType) there is no implicit
     * property path, so the whole value is used unless "property_path" or
     * "getter" is set.
     */
    public function resolveColumn(string|int|null $name, string $columnType, array $options): ResolvedColumn
    {
        $resolvedType = $this->tableRegistry->getColumnType($columnType);

        $options = $resolvedType->getOptionsResolver()->resolve($options);

        return new ResolvedColumn($name, $columnType, $resolvedType, $options, $this->propertyPath($name, $options));
    }

    public function createCell(ResolvedColumn $column, mixed $value, CellContext $context): CellView
    {
        $columnType = $column->resolvedType;
        $options = $column->options;

        if (\is_object($value) || \is_array($value)) {
            $propertyPath = $column->propertyPath;

            // If neither the property path nor a getter is readable, the whole row is
            // passed on as the value. This is intentional and relied upon by columns
            // without a matching property (e.g. link, menu or delete columns that need
            // the whole object).
            // Downside: a typo in a column name silently yields the whole row instead
            // of an error. Throwing here would require 'property_path' => false on all
            // of those columns, which is why it is not done.
            if ($this->accessor->isReadable($value, $propertyPath, $options['getter'])) {
                $value = $this->accessor->getValue($value, $propertyPath, $options['getter']);
            }
        }

        $cellView = new CellView();

        $this->buildView($columnType, $cellView, $options);

        $cellView->vars['value'] = $this->transformData($columnType, $value, $options, $context);
        $cellView->vars['head'] = $options['head'];
        $cellView->vars['attr'] = $options['attr'];
        $cellView->vars['priority'] = $options['priority'];
        $cellView->vars['block_prefixes'] = $columnType->getBlockPrefixes();

        return $cellView;
    }

    public function createHeadOrFootCell(ResolvedColumn $column): CellView
    {
        return new CellView([
            'value' => $this->label($column),
            'head' => true,
            'attr' => $column->options['label_attr'],
            'priority' => $column->options['priority'],
            'block_prefixes' => ['text'],
        ]);
    }

    private function label(ResolvedColumn $column): string|int|null
    {
        $label = $column->options['label'] ?? $column->name;

        if (!$label instanceof TranslatableInterface) {
            return $label;
        }

        if (null === $this->translator) {
            throw new LogicException(\sprintf('The label of the column "%s" is translatable, but no translator is configured. Install "symfony/translation-contracts" and pass a translator to the "%s" (e.g. with "%s::setTranslator()").', $column->name, self::class, TableFactoryBuilder::class));
        }

        return $label->trans($this->translator);
    }

    private function propertyPath(string|int|null $name, array $options): ?PropertyPathInterface
    {
        // An explicit getter takes precedence over the property path
        if (null !== $options['getter']) {
            return null;
        }

        if ($options['property_path']) {
            return $options['property_path'];
        }

        if (false === $options['property_path'] || null === $name) {
            return null;
        }

        return new PropertyPath((string) $name);
    }

    private function transformData(ResolvedColumnType $type, mixed $value, array $options, CellContext $context): mixed
    {
        if (null !== $options['data']) {
            $value = $options['data'];
        }

        if ($options['transformer'] ?? false) {
            $value = ($options['transformer'])($value);
        }

        foreach (\array_reverse([$type, ...$type->getParents()]) as $type) {
            $value = $type->getInnerType()->transformData($value, $options, $context);

            foreach ($type->getExtensions() as $columnTypeExtension) {
                $value = $columnTypeExtension->transformData($value, $options, $context);
            }
        }

        return $value;
    }

    private function buildView(ResolvedColumnType $type, CellView $cellView, array $options): void
    {
        foreach (\array_reverse([$type, ...$type->getParents()]) as $type) {
            $type->getInnerType()->buildView($cellView, $options);

            foreach ($type->getExtensions() as $columnTypeExtension) {
                $columnTypeExtension->buildView($cellView, $options);
            }
        }
    }
}
