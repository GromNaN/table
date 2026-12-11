<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\ColumnType\ColumnType;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;

final class ColumnTypeTest extends BaseColumnTypeTestCase
{
    public const string TESTED_TYPE = ColumnType::class;

    protected function getValidData(): string
    {
        return 'foo';
    }

    public function testBlockPrefixes(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, 'foo');

        $this->assertSame(['column'], $view->vars['block_prefixes']);
    }

    public function testValueIsPassedThrough(): void
    {
        $object = new \stdClass();

        $this->assertSame($object, $this->createCellView(self::TESTED_TYPE, $object)->vars['value']);
    }
}
