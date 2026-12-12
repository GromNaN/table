<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Exception\ColumnNotFoundException;
use MichaelKaefer\Table\TableType\TableType;

/**
 * @phpstan-import-type TableOptions from TableType
 */
final class TableBuilder
{
    /**
     * @var array<string, ColumnConfig|array{?string, array<string, mixed>}>
     */
    private array $columns = [];

    /**
     * @param TableOptions $options The resolved options of the table
     */
    public function __construct(private readonly array $options, private readonly ?ColumnTypeGuesserInterface $typeGuesser = null)
    {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function add(string $name, ?string $type = null, array $options = []): self
    {
        $this->columns[$name] = [$type, $options];

        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->columns[$name]);
    }

    /**
     * @throws ColumnNotFoundException
     */
    public function get(string $name): ColumnConfig
    {
        if (!isset($this->columns[$name])) {
            throw new ColumnNotFoundException(\sprintf('The column "%s" does not exist.', $name));
        }

        return $this->resolveColumn($name);
    }

    public function remove(string $name): self
    {
        unset($this->columns[$name]);

        return $this;
    }

    public function getTable(): TableConfig
    {
        $columns = [];

        foreach (\array_keys($this->columns) as $name) {
            $columns[$name] = $this->resolveColumn($name);
        }

        return new TableConfig($this->options, $columns);
    }

    private function resolveColumn(string $name): ColumnConfig
    {
        if ($this->columns[$name] instanceof ColumnConfig) {
            return $this->columns[$name];
        }

        [$type, $options] = $this->columns[$name];

        if (null === $type) {
            [$type, $options] = $this->guessType($name, $options);
        }

        return $this->columns[$name] = new ColumnConfig($name, $type, $options);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array{string, array<string, mixed>}
     */
    private function guessType(string $name, array $options): array
    {
        $class = $this->options['data_class'] ?? null;

        // A getter reads the data from somewhere else than the property
        if (null === $class || null === $this->typeGuesser || isset($options['getter'])) {
            return [TextType::class, $options];
        }

        $guess = $this->typeGuesser->guessType($class, self::getProperty($name, $options));

        if (null === $guess) {
            return [TextType::class, $options];
        }

        return [$guess->getType(), \array_merge($guess->getOptions(), $options)];
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function getProperty(string $name, array $options): string
    {
        $propertyPath = $options['property_path'] ?? null;

        if (\is_string($propertyPath) && '' !== $propertyPath && !\preg_match('/[.\[]/', $propertyPath)) {
            return $propertyPath;
        }

        return $name;
    }
}
