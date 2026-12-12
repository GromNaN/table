<?php

namespace MichaelKaefer\Table\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
class AsTableType
{
    /**
     * @param array<string, mixed> $options The options of the table
     */
    public function __construct(
        public array $options = [],
        /**
         * @var array<int, TableColumn>
         */
        public array $columns = [],
    ) {
    }
}
