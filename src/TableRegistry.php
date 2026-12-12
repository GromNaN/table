<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Exception\CircularReferenceException;
use MichaelKaefer\Table\Exception\TypeNotFoundException;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\Guesser\ColumnTypeGuesserChain;
use Psr\Container\ContainerInterface;

/**
 * @internal
 */
final class TableRegistry
{
    /**
     * @var array<string, ResolvedTableType>
     */
    private array $resolvedTableTypes = [];

    /**
     * @var array<string, ResolvedColumnType>
     */
    private array $resolvedColumnTypes = [];

    private ColumnTypeGuesserInterface|false|null $columnTypeGuesser = null;

    /**
     * @param iterable<ColumnTypeGuesserInterface> $columnTypeGuessers
     */
    public function __construct(private readonly ContainerInterface $tableTypes, private readonly iterable $tableTypeExtensions, private readonly ContainerInterface $columnTypes, private readonly iterable $columnTypeExtensions, private readonly iterable $columnTypeGuessers = [])
    {
    }

    public function getColumnTypeGuesser(): ?ColumnTypeGuesserInterface
    {
        if (null === $this->columnTypeGuesser) {
            $guessers = [...$this->columnTypeGuessers];

            $this->columnTypeGuesser = $guessers ? new ColumnTypeGuesserChain($guessers) : false;
        }

        return $this->columnTypeGuesser ?: null;
    }

    public function getTableType(string $class, array $checked = []): ResolvedTableType
    {
        if (isset($checked[$class])) {
            $types = \implode(' > ', [...\array_keys($checked), $class]);
            throw new CircularReferenceException(\sprintf('Circular reference detected for table type "%s".', $types));
        }

        if (isset($this->resolvedTableTypes[$class])) {
            return $this->resolvedTableTypes[$class];
        }

        $checked[$class] = true;

        $type = self::loadType($this->tableTypes, $class, TableTypeInterface::class, 'Table');
        $parent = $type->getParent();

        return $this->resolvedTableTypes[$class] = new ResolvedTableType(
            $type,
            $parent ? $this->getTableType($parent, $checked) : null,
            $this->getTableTypeExtensions($class),
        );
    }

    private function getTableTypeExtensions(string $type): array
    {
        $extensions = [];

        foreach ($this->tableTypeExtensions as $extension) {
            foreach ($extension->getExtendedTypes() as $extendedType) {
                if ($extendedType === $type) {
                    $extensions[] = $extension;
                }
            }
        }

        return $extensions;
    }

    public function getColumnType(string $class, array $checked = []): ResolvedColumnType
    {
        if (isset($checked[$class])) {
            $types = \implode(' > ', \array_merge(\array_keys($checked), [$class]));
            throw new CircularReferenceException(\sprintf('Circular reference detected for column type "%s".', $types));
        }

        if (isset($this->resolvedColumnTypes[$class])) {
            return $this->resolvedColumnTypes[$class];
        }

        $checked[$class] = true;

        $type = self::loadType($this->columnTypes, $class, ColumnTypeInterface::class, 'Column');
        $parent = $type->getParent();

        return $this->resolvedColumnTypes[$class] = new ResolvedColumnType(
            $type,
            $parent ? $this->getColumnType($parent, $checked) : null,
            $this->getColumnTypeExtensions($class),
        );
    }

    private function getColumnTypeExtensions(string $columnType): array
    {
        $extensions = [];

        foreach ($this->columnTypeExtensions as $extension) {
            foreach ($extension->getExtendedTypes() as $extendedType) {
                if ($extendedType === $columnType) {
                    $extensions[] = $extension;
                }
            }
        }

        return $extensions;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $interface
     *
     * @return T
     */
    private static function loadType(ContainerInterface $types, string $class, string $interface, string $kind): object
    {
        if ($types->has($class)) {
            $type = $types->get($class);

            if (!$type instanceof $interface) {
                throw new UnexpectedTypeException(\sprintf('%s type "%s" must implement "%s", got "%s".', $kind, $class, $interface, \get_debug_type($type)));
            }

            return $type;
        }

        if (\class_exists($class) && \is_subclass_of($class, $interface)) {
            return new $class();
        }

        throw new TypeNotFoundException(\sprintf('%s type "%s" could not be found', $kind, $class));
    }
}
