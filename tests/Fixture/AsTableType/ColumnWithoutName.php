<?php

namespace MichaelKaefer\Table\Tests\Fixture\AsTableType;

use MichaelKaefer\Table\Attribute\AsTableType;
use MichaelKaefer\Table\Attribute\TableColumn;

#[AsTableType(columns: [new TableColumn()])]
final class ColumnWithoutName
{
}
