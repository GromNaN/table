<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;
use MichaelKaefer\Table\Tests\Fixture\TranslatableLabel;
use PHPUnit\Framework\Attributes\DataProvider;

final class TextTypeTest extends BaseColumnTypeTestCase
{
    public const string TESTED_TYPE = TextType::class;

    protected function getValidData(): string
    {
        return 'foo';
    }

    public function testBlockPrefixes(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, 'foo');

        $this->assertSame(['text', 'column'], $view->vars['block_prefixes']);
    }

    #[DataProvider('values')]
    public function testValueIsPassedThrough(mixed $value): void
    {
        $this->assertSame($value, $this->createCellView(self::TESTED_TYPE, $value)->vars['value']);
    }

    public static function values(): \Generator
    {
        yield [null];
        yield [''];
        yield ['foo'];
        yield [1];
    }

    public function testTranslatableValue(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, new TranslatableLabel('status.active', 'tables'));

        $this->assertSame('status.active (tables, en)', $view->vars['value']);
    }
}
