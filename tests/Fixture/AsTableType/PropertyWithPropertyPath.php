<?php

namespace MichaelKaefer\Table\Tests\Fixture\AsTableType;

use MichaelKaefer\Table\Attribute\AsTableType;
use MichaelKaefer\Table\Attribute\TableColumn;

#[AsTableType]
final class PropertyWithPropertyPath
{
    #[TableColumn(options: ['property_path' => 'other'])]
    public string $name = '';
}
