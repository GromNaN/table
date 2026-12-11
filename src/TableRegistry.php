<?php

namespace MichaelKaefer\Table;

use Psr\Container\ContainerInterface;

final class TableRegistry
{
    /**
     * @var array<class-string, ResolvedTableType>
     */
    private array $resolvedTableTypes = [];

    /**
     * @var array<class-string, ResolvedColumnType>
     */
    private array $resolvedColumnTypes = [];

    public function __construct(private readonly ContainerInterface $tableTypes, private readonly iterable $tableTypeExtensions, private readonly ContainerInterface $columnTypes, private readonly iterable $columnTypeExtensions)
    {
    }

    public function getTableType(string $class, array $checked = []): ResolvedTableType
    {
        if (isset($checked[$class])) {
            $types = \implode(' > ', [...\array_keys($checked), $class]);
            throw new \LogicException(\sprintf('Circular reference detected for table type "%s".', $types));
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
            throw new \LogicException(\sprintf('Circular reference detected for column type "%s".', $types));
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

    private static function loadType(ContainerInterface $types, string $class, string $interface, string $kind): object
    {
        if ($types->has($class)) {
            return $types->get($class);
        }

        if (\class_exists($class) && \is_subclass_of($class, $interface)) {
            return new $class();
        }

        throw new \InvalidArgumentException(\sprintf('%s type "%s" could not be found', $kind, $class));
    }
}
