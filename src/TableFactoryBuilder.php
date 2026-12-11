<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Accessor\CallbackAccessor;
use MichaelKaefer\Table\Accessor\ChainAccessor;
use MichaelKaefer\Table\Accessor\PropertyPathAccessor;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class TableFactoryBuilder
{
    /**
     * @var array<string, TableTypeInterface>
     */
    private array $tableTypes = [];

    /**
     * @var TableTypeExtensionInterface[]
     */
    private array $tableTypeExtensions = [];

    /**
     * @var array<string, ColumnTypeInterface>
     */
    private array $columnTypes = [];

    /**
     * @var ColumnTypeExtensionInterface[]
     */
    private array $columnTypeExtensions = [];

    private ?AccessorInterface $accessor = null;

    private ?TableFactory $tableFactory = null;

    private ?TableViewFactory $tableViewFactory = null;

    /**
     * Registers a table type instance. It is identified by its class unless
     * a name is given (for example the data class of a DataClassType).
     */
    public function addTableType(TableTypeInterface $type, ?string $name = null): TableFactoryBuilder
    {
        $this->tableTypes[$name ?? $type::class] = $type;

        return $this->reset();
    }

    /**
     * @param array<int|string, TableTypeInterface> $types String keys are used as names
     */
    public function addTableTypes(array $types): TableFactoryBuilder
    {
        foreach ($types as $name => $type) {
            $this->addTableType($type, \is_string($name) ? $name : null);
        }

        return $this;
    }

    public function addTableTypeExtension(TableTypeExtensionInterface $extension): TableFactoryBuilder
    {
        $this->tableTypeExtensions[] = $extension;

        return $this->reset();
    }

    /**
     * @param TableTypeExtensionInterface[] $extensions
     */
    public function addTableTypeExtensions(array $extensions): TableFactoryBuilder
    {
        foreach ($extensions as $extension) {
            $this->addTableTypeExtension($extension);
        }

        return $this;
    }

    public function addColumnType(ColumnTypeInterface $type): TableFactoryBuilder
    {
        $this->columnTypes[$type::class] = $type;

        return $this->reset();
    }

    /**
     * @param ColumnTypeInterface[] $types
     */
    public function addColumnTypes(array $types): TableFactoryBuilder
    {
        foreach ($types as $type) {
            $this->addColumnType($type);
        }

        return $this;
    }

    public function addColumnTypeExtension(ColumnTypeExtensionInterface $extension): TableFactoryBuilder
    {
        $this->columnTypeExtensions[] = $extension;

        return $this->reset();
    }

    /**
     * @param ColumnTypeExtensionInterface[] $extensions
     */
    public function addColumnTypeExtensions(array $extensions): TableFactoryBuilder
    {
        foreach ($extensions as $extension) {
            $this->addColumnTypeExtension($extension);
        }

        return $this;
    }

    public function setAccessor(AccessorInterface $accessor): TableFactoryBuilder
    {
        $this->accessor = $accessor;

        return $this->reset();
    }

    public function getTableFactory(): TableFactory
    {
        $this->build();

        return $this->tableFactory;
    }

    public function getTableViewFactory(): TableViewFactory
    {
        $this->build();

        return $this->tableViewFactory;
    }

    private function build(): void
    {
        if ($this->tableFactory && $this->tableViewFactory) {
            return;
        }

        $tableRegistry = new TableRegistry(
            new TypeContainer($this->tableTypes),
            $this->tableTypeExtensions,
            new TypeContainer($this->columnTypes),
            $this->columnTypeExtensions,
        );

        $accessor = $this->accessor ?? new ChainAccessor([
            new PropertyPathAccessor(PropertyAccess::createPropertyAccessor()),
            new CallbackAccessor(),
        ]);

        $this->tableFactory = new TableFactory(new TableBuilderFactory($tableRegistry));
        $this->tableViewFactory = new TableViewFactory(new CellViewFactory($accessor, $tableRegistry), $this->tableFactory);
    }

    private function reset(): TableFactoryBuilder
    {
        $this->tableFactory = null;
        $this->tableViewFactory = null;

        return $this;
    }
}
