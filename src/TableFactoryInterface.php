<?php

namespace MichaelKaefer\Table;

interface TableFactoryInterface
{
    /**
     * @param array<string, mixed> $options
     */
    public function createBuilder(string $type, array $options = []): TableBuilder;

    /**
     * @param array<string, mixed> $options
     */
    public function create(string $type, array $options = []): TableConfig;
}
