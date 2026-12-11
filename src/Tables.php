<?php

namespace MichaelKaefer\Table;

/**
 * Entry point for using the component without a DI container.
 *
 *     $builder = Tables::createTableFactoryBuilder()
 *         ->addTableTypeExtension(new MyTableTypeExtension())
 *         ->addColumnType(new MyColumnType($dependency));
 *
 *     $table = $builder->getTableFactory()->create(MyTableType::class);
 *     $view = $builder->getTableViewFactory()->create($table, $iterable);
 *
 * Types without constructor arguments do not have to be registered.
 */
final class Tables
{
    public static function createTableFactoryBuilder(): TableFactoryBuilder
    {
        return new TableFactoryBuilder();
    }

    private function __construct()
    {
    }
}
