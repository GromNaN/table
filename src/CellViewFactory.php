<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\ColumnType\ColumnType;
use MichaelKaefer\Table\Exception\LogicException;
use Symfony\Component\PropertyAccess\PropertyPath;
use Symfony\Component\PropertyAccess\PropertyPathInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @phpstan-import-type ColumnOptions from ColumnType
 *
 * @internal
 */
final readonly class CellViewFactory
{
    public function __construct(private AccessorInterface $accessor, private TableRegistry $tableRegistry, private ?TranslatorInterface $translator = null)
    {
    }

    /**
     * Resolves the options of a column once, so that the cells of all rows can
     * be built with createCell() without resolving them again.
     *
     * Without a name (e.g. entries of CollectionType) there is no implicit
     * property path, so the whole value is used unless "property_path" or
     * "getter" is set.
     *
     * @param array<string, mixed> $options
     */
    public function resolveColumn(string|int|null $name, string $columnType, array $options): ResolvedColumn
    {
        $resolvedType = $this->tableRegistry->getColumnType($columnType);

        // The resolver validated the options against the types of ColumnType and its children
        /** @var ColumnOptions $options */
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

        $value = self::applyDataOptions($value, $options);

        // The build methods can read the untransformed data, e.g. to add variables for themes
        $cellView = new CellView(['data' => $value]);

        self::callBuildMethods($columnType, 'buildView', $cellView, $options);

        if (null === $value) {
            $cellView->vars['value'] = $this->translate($options['empty_value'], \sprintf('The empty value of the column "%s"', $column->name));
            $cellView->vars['is_empty'] = true;
        } else {
            $cellView->vars['value'] = $this->translate($this->transformData($columnType, $value, $options, $context), \sprintf('A value of the column "%s"', $column->name));
            $cellView->vars['is_empty'] = false;
        }

        $cellView->vars['head'] = $options['head'];
        $cellView->vars['attr'] = $options['attr'];
        $cellView->vars['priority'] = $options['priority'];
        $cellView->vars['block_prefixes'] = $columnType->getBlockPrefixes();

        return $cellView;
    }

    public function createHeadCell(ResolvedColumn $column): CellView
    {
        return $this->createLabelCell($column, 'head', 'buildHeadView');
    }

    public function createFootCell(ResolvedColumn $column): CellView
    {
        return $this->createLabelCell($column, 'foot', 'buildFootView');
    }

    /**
     * @param 'head'|'foot'                   $blockSuffix
     * @param 'buildHeadView'|'buildFootView' $buildMethod
     */
    private function createLabelCell(ResolvedColumn $column, string $blockSuffix, string $buildMethod): CellView
    {
        // The build methods can read and change these variables
        $cellView = new CellView([
            'value' => $this->label($column),
            'head' => true,
            'attr' => $column->options['label_attr'],
            'priority' => $column->options['priority'],
            'block_prefixes' => $column->resolvedType->getBlockPrefixes(),
            'block_suffix' => $blockSuffix,
        ]);

        self::callBuildMethods($column->resolvedType, $buildMethod, $cellView, $column->options);

        return $cellView;
    }

    private function label(ResolvedColumn $column): string|int|null
    {
        return $this->translate($column->options['label'] ?? $column->name, \sprintf('The label of the column "%s"', $column->name));
    }

    /**
     * Translates labels and values implementing TranslatableInterface, e.g. the
     * "true_value" of BooleanType. Other values are returned unchanged.
     *
     * @template T
     *
     * @param T      $value
     * @param string $subject Describes the value in the exception message, e.g. 'The label of the column "name"'
     *
     * @return (T is TranslatableInterface ? string : T)
     */
    public function translate(mixed $value, string $subject): mixed
    {
        if (!$value instanceof TranslatableInterface) {
            return $value;
        }

        if (null === $this->translator) {
            throw new LogicException(\sprintf('%s is translatable, but no translator is configured. Install "symfony/translation-contracts" and pass a translator to the "%s" (e.g. with "%s::setTranslator()").', $subject, self::class, TableFactoryBuilder::class));
        }

        return $value->trans($this->translator);
    }

    /**
     * @param ColumnOptions $options
     */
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

    /**
     * Applies the "data" and "transformer" options, which run before the null
     * check, so that they can turn null into a value and vice versa.
     *
     * @param ColumnOptions $options
     */
    private static function applyDataOptions(mixed $value, array $options): mixed
    {
        if (null !== $options['data']) {
            $value = $options['data'];
        }

        if ($options['transformer'] ?? false) {
            $value = ($options['transformer'])($value);
        }

        return $value;
    }

    /**
     * @param ColumnOptions $options
     */
    private function transformData(ResolvedColumnType $type, mixed $value, array $options, CellContext $context): mixed
    {
        foreach (\array_reverse([$type, ...$type->getParents()]) as $type) {
            $value = $type->getInnerType()->transformData($value, $options, $context);

            foreach ($type->getExtensions() as $columnTypeExtension) {
                $value = $columnTypeExtension->transformData($value, $options, $context);
            }
        }

        return $value;
    }

    /**
     * @param 'buildView'|'buildHeadView'|'buildFootView' $method
     * @param ColumnOptions                               $options
     */
    private static function callBuildMethods(ResolvedColumnType $type, string $method, CellView $cellView, array $options): void
    {
        foreach (\array_reverse([$type, ...$type->getParents()]) as $type) {
            $type->getInnerType()->{$method}($cellView, $options);

            foreach ($type->getExtensions() as $columnTypeExtension) {
                $columnTypeExtension->{$method}($cellView, $options);
            }
        }
    }
}
