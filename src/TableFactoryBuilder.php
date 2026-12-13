<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Accessor\CallbackAccessor;
use MichaelKaefer\Table\Accessor\ChainAccessor;
use MichaelKaefer\Table\Accessor\PropertyPathAccessor;
use MichaelKaefer\Table\Guesser\PropertyTypeGuesser;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Contracts\Translation\TranslatorInterface;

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

    /**
     * @var ColumnTypeGuesserInterface[]
     */
    private array $columnTypeGuessers = [];

    private ?AccessorInterface $accessor = null;

    private ?TranslatorInterface $translator = null;

    private ?TableRegistry $tableRegistry = null;

    private ?TableFactoryInterface $tableFactory = null;

    private ?TableViewFactoryInterface $tableViewFactory = null;

    public function addTableType(TableTypeInterface $type, ?string $name = null): self
    {
        $this->tableTypes[$name ?? $type::class] = $type;

        return $this->reset();
    }

    /**
     * @param array<int|string, TableTypeInterface> $types Types with a string key are registered under that name
     */
    public function addTableTypes(array $types): self
    {
        foreach ($types as $name => $type) {
            $this->addTableType($type, \is_string($name) ? $name : null);
        }

        return $this;
    }

    public function addTableTypeExtension(TableTypeExtensionInterface $extension): self
    {
        $this->tableTypeExtensions[] = $extension;

        return $this->reset();
    }

    /**
     * @param TableTypeExtensionInterface[] $extensions
     */
    public function addTableTypeExtensions(array $extensions): self
    {
        foreach ($extensions as $extension) {
            $this->addTableTypeExtension($extension);
        }

        return $this;
    }

    public function addColumnType(ColumnTypeInterface $type): self
    {
        $this->columnTypes[$type::class] = $type;

        return $this->reset();
    }

    /**
     * @param ColumnTypeInterface[] $types
     */
    public function addColumnTypes(array $types): self
    {
        foreach ($types as $type) {
            $this->addColumnType($type);
        }

        return $this;
    }

    public function addColumnTypeExtension(ColumnTypeExtensionInterface $extension): self
    {
        $this->columnTypeExtensions[] = $extension;

        return $this->reset();
    }

    /**
     * @param ColumnTypeExtensionInterface[] $extensions
     */
    public function addColumnTypeExtensions(array $extensions): self
    {
        foreach ($extensions as $extension) {
            $this->addColumnTypeExtension($extension);
        }

        return $this;
    }

    public function addColumnTypeGuesser(ColumnTypeGuesserInterface $guesser): self
    {
        $this->columnTypeGuessers[] = $guesser;

        return $this->reset();
    }

    /**
     * @param ColumnTypeGuesserInterface[] $guessers
     */
    public function addColumnTypeGuessers(array $guessers): self
    {
        foreach ($guessers as $guesser) {
            $this->addColumnTypeGuesser($guesser);
        }

        return $this;
    }

    public function setAccessor(AccessorInterface $accessor): self
    {
        $this->accessor = $accessor;

        return $this->reset();
    }

    public function setTranslator(?TranslatorInterface $translator): self
    {
        $this->translator = $translator;

        return $this->reset();
    }

    public function getTableFactory(): TableFactoryInterface
    {
        return $this->tableFactory ??= new TableFactory(new TableBuilderFactory($this->getTableRegistry()));
    }

    public function getTableViewFactory(): TableViewFactoryInterface
    {
        return $this->tableViewFactory ??= new TableViewFactory(
            new CellViewFactory($this->accessor ?? self::createDefaultAccessor(), $this->getTableRegistry(), $this->translator),
            $this->getTableFactory(),
        );
    }

    private static function createDefaultAccessor(): AccessorInterface
    {
        return new ChainAccessor([
            new PropertyPathAccessor(PropertyAccess::createPropertyAccessor()),
            new CallbackAccessor(),
        ]);
    }

    private function getTableRegistry(): TableRegistry
    {
        return $this->tableRegistry ??= new TableRegistry(
            new TypeContainer($this->tableTypes),
            $this->tableTypeExtensions,
            new TypeContainer($this->columnTypes),
            $this->columnTypeExtensions,
            [new PropertyTypeGuesser(), ...$this->columnTypeGuessers],
        );
    }

    private function reset(): self
    {
        $this->tableRegistry = null;
        $this->tableFactory = null;
        $this->tableViewFactory = null;

        return $this;
    }
}
